<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChannelVideosRequest;
use App\Http\Resources\FeedVideoResource;
use App\Models\Video;
use App\Models\YoutubeChannel;
use App\Models\YoutubePlayList;
use App\Utils\Helper;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Http\JsonResponse;

/**
 * The public channel pages: a channel, its videos and its playlists.
 */
class ChannelController extends Controller
{
    public function show(YoutubeChannel $channel): JsonResponse
    {
        return Helper::ApiResponse('', [
            'id' => $channel->id,
            'name' => $channel->name,
            'thumbnail' => $channel->thumbnail,
            'banner' => $channel->banner,
            'description' => $channel->description,
            'videos_count' => Video::visible()->where('youtube_channel_id', $channel->id)->count(),
            'playlists_count' => $this->playlistsOf($channel)->count(),
            'subscribers_count' => $channel->subscribers()->count(),
            'subscribed' => $channel->subscribers()->whereKey(Helper::GetUser()?->id)->exists(),
        ]);
    }

    /**
     * Sorted by "latest" (the default), "popular" or "oldest", and optionally
     * narrowed to titles containing "search".
     */
    public function videos(YoutubeChannel $channel, ChannelVideosRequest $request): JsonResponse
    {
        $query = Video::visible()->with(['category', 'channel'])->where('youtube_channel_id', $channel->id);

        if ($search = $request->validated('search')) {
            $query->whereLike('title', '%'.$search.'%');
        }

        match ($request->validated('sort')) {
            'popular' => $query->orderByDesc('views_count')->orderByDesc('published_at')->orderByDesc('id'),
            'oldest' => $query->orderBy('published_at')->orderBy('id'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        return $this->videoPage($query->simplePaginate(24));
    }

    public function playlists(YoutubeChannel $channel): JsonResponse
    {
        $cover = Video::visible()
            ->selectRaw('coalesce(videos.thumbnail_md, videos.thumbnail)')
            ->join('youtube_play_list_video', 'youtube_play_list_video.video_id', '=', 'videos.id')
            ->whereColumn('youtube_play_list_video.youtube_play_list_id', 'youtube_play_lists.id')
            ->orderByDesc('videos.published_at')
            ->limit(1);

        $playlists = $this->playlistsOf($channel)
            ->select('youtube_play_lists.*')
            ->addSelect(['cover' => $cover])
            ->withCount(['videos' => fn ($query) => $query->visible()])
            ->orderBy('id')
            ->simplePaginate(24);

        return Helper::ApiResponse('', [
            'data' => collect($playlists->items())->map(fn (YoutubePlayList $playlist) => [
                'id' => $playlist->id,
                'title' => $playlist->title ?? $channel->name,
                'thumbnail' => $playlist->cover,
                'videos_count' => (int) $playlist->videos_count,
            ]),
            'next_page' => $playlists->hasMorePages() ? $playlists->currentPage() + 1 : null,
        ]);
    }

    public function playlistVideos(YoutubePlayList $playlist): JsonResponse
    {
        return $this->videoPage(
            $playlist->videos()->visible()->with(['category', 'channel'])
                ->orderByDesc('published_at')->orderByDesc('videos.id')
                ->simplePaginate(24)
        );
    }

    /**
     * Playlists with at least one video the app may show.
     */
    private function playlistsOf(YoutubeChannel $channel)
    {
        return YoutubePlayList::where('youtube_channel_id', $channel->id)
            ->whereHas('videos', fn ($query) => $query->visible());
    }

    private function videoPage(Paginator $videos): JsonResponse
    {
        return Helper::ApiResponse('', [
            'data' => FeedVideoResource::collection($videos->items()),
            'next_page' => $videos->hasMorePages() ? $videos->currentPage() + 1 : null,
        ]);
    }
}
