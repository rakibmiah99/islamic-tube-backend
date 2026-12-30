<?php

namespace App\Models;

use App\Utils\Helper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    public function scopeWatchControl(Builder $query): Builder
    {
        $video_ids = UserWatchControl::where('ip_address', request()->ip())
            ->pluck('video_ids')->map(function ($ids) {
                return json_decode($ids);
            })
            ->flatten()
            ->unique()
            ->values()
            ->all();

        return $query->whereNotIn('id', $video_ids);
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
        $videos = Video::visible()->watchControl()->withSum('watch_counts', 'watch_count')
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
