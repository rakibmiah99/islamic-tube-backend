<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VideoCategoryRequest;
use App\Http\Requests\Admin\YoutubeChannelRequest;
use App\Models\Category;
use App\Models\Video;
use App\Models\YoutubeChannel;
use App\Models\YoutubePlayList;
use App\Utils\YoutubeImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class YoutubeController extends Controller
{
    /** Playlists handled by one "import pending" click, so the request finishes in time. */
    private const BATCH_SIZE = 5;

    public function __construct(private YoutubeImporter $youtube) {}

    public function index(): View
    {
        $playlistTotals = YoutubePlayList::selectRaw('youtube_channel_id, count(*) as total')
            ->groupBy('youtube_channel_id')
            ->pluck('total', 'youtube_channel_id');

        return view('admin.youtube.index', [
            'channels' => YoutubeChannel::fromYoutube()->orderBy('name')->get(),
            'playlistTotals' => $playlistTotals,
            'videoCount' => Video::where('provider', 'youtube')->count(),
        ]);
    }

    public function showChannel(YoutubeChannel $channel): View
    {
        abort_if($channel->isCustom(), 404);

        $playlists = YoutubePlayList::where('youtube_channel_id', $channel->id);

        return view('admin.youtube.channel', [
            'channel' => $channel,
            'categories' => Category::tree(),
            'pendingCount' => (clone $playlists)->where('is_finished', false)->count(),
            'playlists' => $playlists->orderBy('is_finished')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function storeChannel(YoutubeChannelRequest $request): RedirectResponse
    {
        try {
            $channel = $this->youtube->findChannel(trim($request->validated('channel')));
        } catch (RuntimeException $e) {
            return back()->withErrors(['channel' => $e->getMessage()])->withInput();
        }

        $model = YoutubeChannel::firstOrCreate(['channel_id' => $channel['channel_id']], ['name' => $channel['name']]);

        $this->refreshLook($model);

        return back()->with('success', $model->wasRecentlyCreated
            ? "{$model->name} added."
            : "{$model->name} is already in the list.");
    }

    public function destroyChannel(YoutubeChannel $channel): RedirectResponse
    {
        abort_if($channel->isCustom(), 404);

        DB::transaction(function () use ($channel) {
            YoutubePlayList::where('youtube_channel_id', $channel->id)->delete();
            $channel->delete();
        });

        return back()->with('success', "{$channel->name} removed. Imported videos were kept.");
    }

    public function syncChannel(YoutubeChannel $channel): RedirectResponse
    {
        abort_if($channel->isCustom(), 404);

        set_time_limit(300);

        try {
            $added = $this->youtube->importPlaylists($channel);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->refreshLook($channel);

        return back()->with('success', "{$added} new playlist(s) found for {$channel->name}.");
    }

    /**
     * The picture and banner are extras, so failing to get them stops nothing.
     */
    private function refreshLook(YoutubeChannel $channel): void
    {
        try {
            $this->youtube->refreshChannel($channel);
        } catch (RuntimeException $e) {
            report($e);
        }
    }

    public function importPlaylist(VideoCategoryRequest $request, YoutubePlayList $playlist): RedirectResponse
    {
        set_time_limit(300);

        try {
            $result = $this->youtube->importVideos($playlist, $request->categoryId());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "{$result['added']} new video(s) imported, {$result['categorised']} existing video(s) moved to the category.");
    }

    public function importPending(VideoCategoryRequest $request, YoutubeChannel $channel): RedirectResponse
    {
        abort_if($channel->isCustom(), 404);

        set_time_limit(300);

        $added = 0;
        $done = 0;
        $errors = [];

        foreach (YoutubePlayList::where(['youtube_channel_id' => $channel->id, 'is_finished' => false])->orderBy('id')->limit(self::BATCH_SIZE)->get() as $playlist) {
            try {
                $added += $this->youtube->importVideos($playlist, $request->categoryId() ?? $playlist->category_id)['added'];
                $done++;
            } catch (RuntimeException $e) {
                $errors[] = ($playlist->title ?? $playlist->playlist_id).": {$e->getMessage()}";
            }
        }

        return back()
            ->with('success', "{$added} new video(s) imported from {$done} playlist(s).")
            ->with('error', implode(' ', $errors));
    }

    public function showPlaylist(YoutubePlayList $playlist, Request $request): View
    {
        try {
            $page = $this->youtube->playlistItems($playlist->playlist_id, $request->string('page_token')->value() ?: null);
            $error = null;
        } catch (RuntimeException $e) {
            $page = ['videos' => [], 'next_page_token' => null];
            $error = $e->getMessage();
        }

        return view('admin.youtube.playlist', [
            'playlist' => $playlist,
            'categories' => Category::tree(),
            'videos' => $page['videos'],
            'nextPageToken' => $page['next_page_token'],
            'loadError' => $error,
        ]);
    }
}
