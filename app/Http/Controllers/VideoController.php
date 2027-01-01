<?php

namespace App\Http\Controllers;

use App\Http\Requests\VideoCommentRequest;
use App\Http\Requests\VideoFeedRequest;
use App\Http\Resources\CommentResource;
use App\Http\Resources\FeedVideoResource;
use App\Http\Resources\VideoDetailsResource;
use App\Http\Resources\VideoResource;
use App\Models\Category;
use App\Models\Comment;
use App\Models\UserPlayListVideo;
use App\Models\Video;
use App\Models\VideoReaction;
use App\Utils\FeedRanker;
use App\Utils\Helper;
use App\Utils\Viewer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VideoController extends Controller
{
    public function allVideos(Request $request)
    {

        $limit = $request->input('limit', 24);
        $offset = $request->input('offset', 0);

        $videos = Video::visible()->watchControl()
            ->orderBy('id')
            ->limit($limit)
            ->offset($offset)
            ->get();

        $ip = $request->ip();
        $videoIds = $videos->pluck('id')->all();
        defer(fn () => Video::markShown($ip, $videoIds));

        $next_load = $offset + $limit;
        $next_load_url = route('all-videos', ['offset' => $next_load]);

        return Helper::ApiResponse('', [
            'next_load' => $next_load_url,
            'query' => [
                'limit' => $limit,
                'current_offset' => $offset,
                'next_offset' => $next_load,

            ],
            'data' => VideoResource::collection($videos),
        ]);
    }

    private const FEED_PAGE_SIZE = 24;

    /**
     * The app's feed. With a "seed" it is recommended for the viewer, a new
     * order for each seed; without one, or when searching, it is newest first.
     */
    public function feed(VideoFeedRequest $request, FeedRanker $ranker): JsonResponse
    {
        $query = Video::visible();
        $interests = Helper::GetUser()?->interestCategoryIds();

        if ($interests !== null) {
            $query->whereIn('category_id', $interests);
        }

        if ($slug = $request->validated('category')) {
            $category = Category::where('slug', $slug)->firstOrFail();
            $query->whereIn('category_id', $category->selfAndDescendantIds());
        }

        $seed = $request->validated('seed');

        if ($search = $request->validated('search')) {
            $query->whereLike('title', '%'.$search.'%');
        } elseif ($seed !== null) {
            // Part of the cache key, so a new choice is not served an old order.
            $filter = $request->validated('category').':'.implode(',', $interests ?? []);

            return $this->recommendedFeed($request, $ranker, $query, (int) $seed, $filter);
        }

        $videos = $query->with(['category', 'channel'])
            ->orderByDesc('published_at')->orderByDesc('id')
            ->simplePaginate(self::FEED_PAGE_SIZE);

        return Helper::ApiResponse('', [
            'data' => FeedVideoResource::collection($videos->items()),
            'next_page' => $videos->hasMorePages() ? $videos->currentPage() + 1 : null,
        ]);
    }

    /**
     * @param  Builder<Video>  $candidates
     */
    private function recommendedFeed(VideoFeedRequest $request, FeedRanker $ranker, Builder $candidates, int $seed, string $filter): JsonResponse
    {
        $viewerKeys = Viewer::keys($request);
        $page = (int) ($request->validated('page') ?? 1);
        $order = $ranker->order($candidates, $viewerKeys, $seed, $filter);
        $ids = array_slice($order, ($page - 1) * self::FEED_PAGE_SIZE, self::FEED_PAGE_SIZE);

        $videos = Video::visible()->with(['category', 'channel'])->whereIn('id', $ids)->get()
            ->sortBy(fn (Video $video) => array_search($video->id, $ids))
            ->values();

        defer(fn () => $ranker->markShown($viewerKeys, $ids));

        return Helper::ApiResponse('', [
            'data' => FeedVideoResource::collection($videos),
            'next_page' => count($order) > $page * self::FEED_PAGE_SIZE ? $page + 1 : null,
        ]);
    }

    public function search($text, Request $request)
    {
        $limit = 15;
        $offset = 0;

        try {
            $token = $request->next_load_token;
            $meta_data = Video::LoadMoreSearchUnPack($token);
            $text = $meta_data->text;
            $limit = $meta_data->limit;
            $offset = $meta_data->next_offset;
        } catch (\Exception $e) {
            // skip unpack error
        }

        $videos = Video::visible()->whereLike('title', '%'.$text.'%');
        $total_data = $videos->count('id');

        $videos = $videos->orderBy('id')->limit($limit)->offset($offset)->get();

        return Helper::ApiResponse('', [
            'next_load_token' => $videos->count() == 0 ? false : Video::LoadMoreSearchPack($text, $offset),
            'total_data' => $total_data,
            'data' => VideoResource::collection($videos),
        ]);
    }

    public function videoDetail($slug)
    {
        $video = Video::visible()->where('slug', $slug)
            ->withCount('likes')
            ->withCount('comments')
            ->firstOrFail();

        $this->countView($video);

        $video_details = VideoDetailsResource::make($video);

        return Helper::ApiResponse('', $video_details);
    }

    public function moreRelatedVideos($token)
    {
        $meta_data = Video::RelatedVideoTokenUnPack($token);
        $related_videos_data = Video::relatedVideosData(
            tag_ids: $meta_data->tags,
            skip_video_id: $meta_data->video_id,
            offset: $meta_data->next_offset,
        );
        $data = [
            'token' => $related_videos_data['token'],
            'data' => VideoResource::collection($related_videos_data['data']),
        ];

        return Helper::ApiResponse('', $data);
    }

    public function loadMoreComment($token)
    {
        $meta_data = Video::LoadMoreCommentUnPack($token);
        Video::visible()->findOrFail($meta_data->video_id);

        $comments = Comment::where('video_id', $meta_data->video_id)
            ->orderByDesc('id')
            ->skip($meta_data->next_offset)
            ->take($meta_data->limit)
            ->get();

        return Helper::ApiResponse('', [
            'token' => Video::LoadMoreCommentPack(video_id: $meta_data->video_id, offset: $meta_data->next_offset),
            'data' => CommentResource::collection($comments),
        ]);
    }

    public function comment($slug, VideoCommentRequest $request)
    {

        $video_query = Video::visible()->where('slug', $slug)->select('id');
        $video = $video_query->firstOrFail();

        $video_id = $video->id;
        $user_id = auth()->id();
        $body = $request->input('body');
        $comment = Comment::create([
            'user_id' => $user_id,
            'video_id' => $video_id,
            'body' => $body,
        ]);

        $comment = CommentResource::make($comment);

        return Helper::ApiResponse('Comment created!', [
            'comment' => $comment,
            'total_comment' => $video->comments()->count('id'),
        ]);
    }

    public function updateComment($slug, $id, VideoCommentRequest $request)
    {
        $video = Video::visible()->where('slug', $slug)->firstOrFail();
        $comment = $video->comments()->where('user_id', auth()->id())->findOrFail($id);
        $comment->update(['body' => $request->validated('body')]);

        return Helper::ApiResponse('Comment updated!', [
            'comment' => CommentResource::make($comment),
            'total_comment' => $video->comments()->count('id'),
        ]);
    }

    public function deleteComment($slug, $id)
    {
        $video = Video::visible()->where('slug', $slug)->firstOrFail();
        $video->comments()->where('user_id', auth()->id())->findOrFail($id)->delete();

        return Helper::ApiResponse('Comment deleted!', [
            'total_comment' => $video->comments()->count('id'),
        ]);
    }

    /**
     * Sent by the app once a video has been watched for a moment.
     */
    public function view(string $slug): JsonResponse
    {
        $this->countView(Video::visible()->where('slug', $slug)->select('id')->firstOrFail());

        return Helper::ApiResponse('');
    }

    /**
     * Sent by the app as a video plays: how long it has played, of how long.
     */
    public function progress(string $slug, Request $request): JsonResponse
    {
        $data = $request->validate([
            'watched' => ['required', 'integer', 'min:1', 'max:86400'],
            'duration' => ['required', 'integer', 'min:1', 'max:86400'],
        ]);
        $video = Video::visible()->where('slug', $slug)->select('id')->firstOrFail();
        $viewer = Viewer::keys($request)[0] ?? null;

        if ($viewer) {
            $watched = min((int) $data['watched'], (int) $data['duration']);
            defer(fn () => $video->recordProgress($viewer, $watched, (int) $data['duration']));
        }

        return Helper::ApiResponse('');
    }

    /**
     * The viewer's last watched videos, guests included, each with the share
     * of it that was played, when known.
     */
    public function recent(Request $request): JsonResponse
    {
        // One viewer can be a user and a device, so a video may be there twice.
        $latest = DB::table('watched_videos')
            ->select('video_id')
            ->selectRaw('max(watched_at) as last_watched_at')
            ->selectRaw('max(watched_seconds * 1.0 / nullif(duration_seconds, 0)) as progress')
            ->whereIn('viewer', Viewer::keys($request))
            ->groupBy('video_id');

        $videos = Video::visible()->with(['category', 'channel'])
            ->select('videos.*', 'recent.progress')
            ->joinSub($latest, 'recent', 'recent.video_id', '=', 'videos.id')
            ->orderByDesc('recent.last_watched_at')
            ->orderByDesc('videos.id')
            ->limit(15)
            ->get();

        return Helper::ApiResponse('', [
            'data' => $videos->map(fn (Video $video) => [
                ...FeedVideoResource::make($video)->resolve($request),
                'progress' => $video->progress === null ? null : round((float) $video->progress, 3),
            ]),
        ]);
    }

    /**
     * What to offer under the video that is playing.
     */
    public function related(string $slug, Request $request, FeedRanker $ranker): JsonResponse
    {
        $video = Video::visible()->where('slug', $slug)->firstOrFail();
        $candidates = Video::visible();
        $interests = Helper::GetUser()?->interestCategoryIds();

        if ($interests !== null) {
            $candidates->whereIn('category_id', $interests);
        }

        $ids = $ranker->related($video, Viewer::keys($request), $candidates);

        $videos = Video::visible()->with(['category', 'channel'])->whereIn('id', $ids)->get()
            ->sortBy(fn (Video $video) => array_search($video->id, $ids))
            ->values();

        return Helper::ApiResponse('', ['data' => FeedVideoResource::collection($videos)]);
    }

    /**
     * Record the view after the response has gone out, so nobody waits for it.
     */
    private function countView(Video $video): void
    {
        $userId = Helper::GetUserID();
        $ip = request()->ip();
        $viewer = Viewer::keys(request())[0] ?? null;

        defer(fn () => $video->recordView($userId, $ip, $viewer));
    }

    /**
     * The viewer's own state for a video. Open to guests, and unlike
     * videoDetail() it does not count a view.
     */
    public function engagement(string $slug): JsonResponse
    {
        $video = Video::visible()->where('slug', $slug)->withCount('likes')->firstOrFail();
        $userId = Helper::GetUserID();

        $reaction = null;
        $isSaved = false;
        if ($userId) {
            $reaction = VideoReaction::where(['user_id' => $userId, 'video_id' => $video->id])->value('reaction');
            $isSaved = UserPlayListVideo::where(['user_id' => $userId, 'video_id' => $video->id])->exists();
        }

        return Helper::ApiResponse('', [
            'id' => $video->id,
            'like' => $reaction === 'l',
            'dislike' => $reaction === 'd',
            'video_likes_count' => (int) $video->likes_count,
            'saved' => $isSaved,
        ]);
    }

    public function like(string $slug): JsonResponse
    {
        return $this->toggleReaction($slug, 'l');
    }

    public function dislike(string $slug): JsonResponse
    {
        return $this->toggleReaction($slug, 'd');
    }

    /**
     * Give the video the reaction, or take it back if the user already gave it.
     *
     * @param  'l'|'d'  $reaction
     */
    private function toggleReaction(string $slug, string $reaction): JsonResponse
    {
        $video = Video::visible()->where('slug', $slug)->firstOrFail();
        $condition = ['user_id' => auth()->id(), 'video_id' => $video->id];

        $current = VideoReaction::where($condition)->value('reaction');
        $new = $current === $reaction ? 'n' : $reaction; // n = none

        VideoReaction::updateOrCreate($condition, ['reaction' => $new]);

        return Helper::ApiResponse('', [
            'like' => $new === 'l',
            'dislike' => $new === 'd',
            'video_likes_count' => $video->likes()->count(),
        ]);
    }
}
