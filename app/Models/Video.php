<?php

namespace App\Models;

use App\Utils\Helper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

class Video extends Model
{
    use HasFactory;

    /**
     * Videos the app may show.
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('videos.is_hidden', false);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(YoutubeChannel::class, 'youtube_channel_id');
    }

    public function youtubePlayLists()
    {
        return $this->belongsToMany(YoutubePlayList::class, 'youtube_play_list_video');
    }

    /**
     * Delete the video together with every row that points at it.
     */
    public function deleteWithRelated(): void
    {
        DB::transaction(function () {
            foreach ([VideoTags::class, UserPlayListVideo::class, Comment::class, VideoReaction::class, VideoWatchCount::class, UserVideoWatchHistory::class] as $model) {
                $model::where('video_id', $this->id)->delete();
            }

            $this->delete();
        });
    }

    /**
     * Count a view of this video, once a day for each viewer: the user when
     * logged in, otherwise the IP address. Also notes it in the user's history,
     * and under $watcher for recommending the feed.
     */
    public function recordView(?int $userId, string $ip, ?string $watcher = null): void
    {
        $viewer = $userId ? "user:{$userId}" : $ip;

        DB::transaction(function () use ($viewer, $ip) {
            // The unique index turns a repeat view into no row at all.
            $isNew = VideoWatchCount::insertOrIgnore([
                'video_id' => $this->id,
                'viewer' => $viewer,
                'ip' => $ip,
                'watch_date' => now()->toDateString(),
                'watch_count' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($isNew) {
                // Not through Eloquent: a view is not an edit of the video.
                DB::table('videos')->where('id', $this->id)->increment('views_count');
            }
        });

        if ($watcher) {
            DB::table('watched_videos')->upsert(
                ['viewer' => $watcher, 'video_id' => $this->id, 'watched_at' => now()],
                ['viewer', 'video_id'],
                ['watched_at'],
            );
        }

        if ($userId) {
            UserVideoWatchHistory::updateOrCreate(
                ['user_id' => $userId, 'video_id' => $this->id],
                ['watched_at' => now()]
            );
        }
    }

    /**
     * Leave out videos this IP address has already been shown.
     */
    /**
     * Keep the longest time this viewer has played the video in one sitting.
     */
    public function recordProgress(string $watcher, int $watched, int $duration): void
    {
        $key = ['viewer' => $watcher, 'video_id' => $this->id];
        DB::table('watched_videos')->insertOrIgnore([...$key, 'watched_at' => now()]);

        DB::table('watched_videos')->where($key)
            ->where(fn (QueryBuilder $query) => $query->whereNull('watched_seconds')->orWhere('watched_seconds', '<', $watched))
            ->update(['watched_seconds' => $watched, 'duration_seconds' => $duration]);
    }

    public function scopeWatchControl(Builder $query): Builder
    {
        $ip = request()->ip();

        return $query->whereNotExists(fn (QueryBuilder $shown) => $shown->from('shown_videos')
            ->whereColumn('shown_videos.video_id', 'videos.id')
            ->where('shown_videos.ip_address', $ip));
    }

    /**
     * Note that an IP address has been shown these videos.
     *
     * @param  array<int, int>  $videoIds
     */
    public static function markShown(string $ip, array $videoIds): void
    {
        DB::table('shown_videos')->insertOrIgnore(
            array_map(fn (int $videoId) => ['ip_address' => $ip, 'video_id' => $videoId], $videoIds)
        );
    }

    public function watch_counts()
    {
        return $this->hasMany(VideoWatchCount::class);
    }

    public function likes()
    {
        return $this->hasMany(VideoReaction::class)->where('reaction', '=', 'l');
    }

    public function user_reaction()
    {
        return $this->belongsTo(VideoReaction::class, 'id', 'video_id')->where('user_id', '=', auth('sanctum')->id());
    }

    public function dislikes()
    {
        return $this->hasMany(VideoReaction::class)->where('reaction', 'd');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class)->orderBy('id', 'desc');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'video_tags', 'video_id', 'tag_id', 'id', 'id')->select('tags.id', 'tags.name');
    }

    public static function relatedVideosData($tag_ids, $skip_video_id, $offset = 0, $limit = 15)
    {
        $videos = Video::visible()->watchControl()
            ->where('id', '!=', $skip_video_id)
            ->whereHas('tags', function ($query) use ($tag_ids) {
                $query->whereIn('tags.id', $tag_ids);
            })->orderBy('id')->limit($limit)->offset($offset)->get();

        return [
            'data' => $videos,
            'token' => self::RelatedVideoTokenPack($tag_ids, $limit + $offset, $skip_video_id),
        ];
    }

    public static function RelatedVideoTokenPack($tag_ids, $next_offset, $video_id)
    {
        $tags = json_encode($tag_ids);
        $meta_data = $tags.'@'.$next_offset.'@'.$video_id;
        // make token
        $token = Helper::OpenSSLEncrypt($meta_data);

        // Replace /  with `--`
        $token = str_replace('/', '--', $token);

        return $token;
    }

    // generate token for next load related videos
    public static function RelatedVideoTokenUnPack($token)
    {
        // replace -- with for base form of token/
        $token = str_replace('--', '/', $token);

        $token = Helper::OpenSSLDecrypt($token);
        $meta_data = explode('@', $token);

        return (object) [
            'tags' => json_decode($meta_data[0]),
            'next_offset' => (int) $meta_data[1],
            'video_id' => (int) $meta_data[2],
        ];
    }

    // decrypt token for next load related videos
    public static function LoadMoreCommentPack($video_id, $offset = 0)
    {
        $limit = 15;
        $next_offset = $limit + $offset;

        $meta_data = $video_id.'@'.$next_offset.'@'.$limit;
        // make token
        $token = Helper::OpenSSLEncrypt($meta_data);

        // Replace /  with `--`
        return $token = str_replace('/', '--', $token);
    }

    // encrypt token for next load comments
    public static function LoadMoreCommentUnPack($token)
    {
        $token = str_replace('--', '/', $token);

        $token = Helper::OpenSSLDecrypt($token);
        $meta_data = explode('@', $token);

        return (object) [
            'video_id' => json_decode($meta_data[0]),
            'next_offset' => (int) $meta_data[1],
            'limit' => (int) $meta_data[2],
        ];
    }

    // decrypt token for next load related videos
    public static function LoadMoreSearchPack($text, $offset = 0)
    {
        $limit = 15;
        $next_offset = $limit + $offset;

        $meta_data = $text.'@'.$next_offset.'@'.$limit;

        // make token
        $token = Helper::OpenSSLEncrypt($meta_data);

        // Replace /  with `bikar`
        $token = str_replace('/', 'bikar', $token);

        return $token = str_replace('+', 'sulp', $token);

    }

    // encrypt token for next load comments
    public static function LoadMoreSearchUnPack($token)
    {
        $token = str_replace('sulp', '+', $token);
        $token = str_replace('bikar', '/', $token);

        $token = Helper::OpenSSLDecrypt($token);

        $meta_data = explode('@', $token);

        return (object) [
            'text' => $meta_data[0],
            'next_offset' => (int) $meta_data[1],
            'limit' => (int) $meta_data[2],
        ];
    }
}
