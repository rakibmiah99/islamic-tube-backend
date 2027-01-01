<?php

namespace App\Http\Controllers;

use App\Http\Resources\FeedVideoResource;
use App\Models\UserPlayList;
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

        return $this->videoPage($query);
    }

    /**
     * The videos of one of the user's playlists, last saved first.
     */
    public function playlist(int $id): JsonResponse
    {
        $playlist = $this->ownPlaylist($id);

        $query = Video::visible()->with(['category', 'channel'])->select('videos.*')
            ->join('user_play_list_videos as saved', 'saved.video_id', '=', 'videos.id')
            ->where('saved.user_play_list_id', $playlist->id)
            ->orderByDesc('saved.id');

        return $this->videoPage($query);
    }

    /**
     * Unlike the add-video toggle this only ever removes, so asking twice
     * cannot put the video back.
     */
    public function removeFromPlaylist(int $id, string $slug): JsonResponse
    {
        $playlist = $this->ownPlaylist($id);
        $video = Video::where('slug', $slug)->firstOrFail();
        $playlist->play_list_videos()->where('video_id', $video->id)->delete();

        return Helper::ApiResponse('video removed from list successfully!');
    }

    private function ownPlaylist(int $id): UserPlayList
    {
        return UserPlayList::where('user_id', auth()->id())->findOrFail($id);
    }

    private function videoPage(Builder $query): JsonResponse
    {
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
