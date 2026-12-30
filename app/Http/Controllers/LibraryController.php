<?php

namespace App\Http\Controllers;

use App\Http\Resources\FeedVideoResource;
use App\Models\Video;
use App\Utils\Helper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * The logged in user's own lists of videos, the latest first.
 */
class LibraryController extends Controller
{
    public function index(string $list): JsonResponse
    {
        $query = Video::visible()->with(['category', 'channel'])->select('videos.*');
        $userId = auth()->id();

        match ($list) {
            'liked' => $this->reacted($query, $userId, 'l'),
            'disliked' => $this->reacted($query, $userId, 'd'),
            'saved' => $this->saved($query, $userId),
            'history' => $this->watched($query, $userId),
        };

        $videos = $query->simplePaginate(24);

        return Helper::ApiResponse('', [
            'data' => FeedVideoResource::collection($videos->items()),
            'next_page' => $videos->hasMorePages() ? $videos->currentPage() + 1 : null,
        ]);
    }

    /**
     * @param  'l'|'d'  $reaction
     */
    private function reacted(Builder $query, int $userId, string $reaction): void
    {
        $query->join('video_reactions', 'video_reactions.video_id', '=', 'videos.id')
            ->where('video_reactions.user_id', $userId)
            ->where('video_reactions.reaction', $reaction)
            ->orderByDesc('video_reactions.updated_at')
            ->orderByDesc('video_reactions.id');
    }

    /**
     * Videos in any of the user's playlists, each once, however many have it.
     */
    private function saved(Builder $query, int $userId): void
    {
        $latest = DB::table('user_play_list_videos')
            ->select('video_id')
            ->selectRaw('max(id) as saved_id')
            ->where('user_id', $userId)
            ->groupBy('video_id');

        $query->joinSub($latest, 'saved', 'saved.video_id', '=', 'videos.id')
            ->orderByDesc('saved.saved_id');
    }

    private function watched(Builder $query, int $userId): void
    {
        $query->join('user_video_watch_histories as history', 'history.video_id', '=', 'videos.id')
            ->where('history.user_id', $userId)
            ->orderByDesc('history.watched_at')
            ->orderByDesc('history.id');
    }
}
