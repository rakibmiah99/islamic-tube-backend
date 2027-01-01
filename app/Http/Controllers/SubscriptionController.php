<?php

namespace App\Http\Controllers;

use App\Http\Resources\FeedVideoResource;
use App\Models\Video;
use App\Models\YoutubeChannel;
use App\Utils\Helper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The channels the logged in user follows. These are the user's own choice, so
 * the chosen categories do not narrow them.
 */
class SubscriptionController extends Controller
{
    public function index(): JsonResponse
    {
        return Helper::ApiResponse('', auth()->user()->subscriptions()->orderBy('name')->get()
            ->map(fn (YoutubeChannel $channel): array => [
                'id' => $channel->id,
                'name' => $channel->name,
                'thumbnail' => $channel->thumbnail,
            ]));
    }

    /**
     * The latest videos of the subscribed channels, or of one of them.
     */
    public function videos(Request $request): JsonResponse
    {
        $channels = auth()->user()->subscriptions()->pluck('youtube_channels.id');

        if ($id = $request->integer('channel')) {
            $channels = $channels->intersect([$id]);
        }

        $videos = Video::visible()->with(['category', 'channel'])
            ->whereIn('youtube_channel_id', $channels->all())
            ->orderByDesc('published_at')->orderByDesc('id')
            ->simplePaginate(24);

        return Helper::ApiResponse('', [
            'data' => FeedVideoResource::collection($videos->items()),
            'next_page' => $videos->hasMorePages() ? $videos->currentPage() + 1 : null,
        ]);
    }

    public function store(YoutubeChannel $channel): JsonResponse
    {
        auth()->user()->subscriptions()->syncWithoutDetaching([$channel->id]);

        return $this->state($channel, true);
    }

    public function destroy(YoutubeChannel $channel): JsonResponse
    {
        auth()->user()->subscriptions()->detach($channel->id);

        return $this->state($channel, false);
    }

    private function state(YoutubeChannel $channel, bool $subscribed): JsonResponse
    {
        return Helper::ApiResponse('', [
            'subscribed' => $subscribed,
            'subscribers_count' => $channel->subscribers()->count(),
        ]);
    }
}
