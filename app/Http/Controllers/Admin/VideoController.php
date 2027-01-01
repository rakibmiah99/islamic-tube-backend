<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VideoCategoryRequest;
use App\Http\Requests\Admin\VideoChannelRequest;
use App\Http\Requests\Admin\VideoLinkRequest;
use App\Http\Requests\Admin\VideoRequest;
use App\Models\Category;
use App\Models\Video;
use App\Models\YoutubeChannel;
use App\Models\YoutubePlayList;
use App\Utils\YoutubeImporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class VideoController extends Controller
{
    /**
     * The "category" query is a category ID, "none" for videos without one, or empty for all.
     * The "search" query matches any part of the title. "channel" and "playlist" are IDs.
     */
    public function index(Request $request): View
    {
        $categories = Category::tree();
        [$query, $filters] = $this->filtered($request, $categories);

        return view('admin.videos.index', [
            ...$filters,
            'categories' => $categories,
            'channels' => YoutubeChannel::orderBy('name')->get(),
            'videos' => $query->with('channel')->paginate(20)->withQueryString(),
        ]);
    }

    public function updateChannel(VideoChannelRequest $request): RedirectResponse
    {
        $channelId = $request->integer('channel_id') ?: null;

        $query = $request->boolean('all_matching')
            ? $this->filtered($request, Category::tree())[0]->reorder()
            : Video::whereKey($request->validated('video_ids'));

        $moved = $query->update(['youtube_channel_id' => $channelId]);
        $name = YoutubeChannel::find($channelId)?->name;

        return back()->with('success', $name
            ? "{$moved} video(s) moved to {$name}."
            : "{$moved} video(s) taken out of their channel.");
    }

    /**
     * The videos the list's filters pick, and the filters as they were understood.
     * The channel filter is sent as "channel".
     *
     * @param  Collection<int, Category>  $categories
     * @return array{0: Builder<Video>, 1: array<string, mixed>}
     */
    private function filtered(Request $request, Collection $categories): array
    {
        $filter = $request->string('category')->value();
        $search = $request->string('search')->trim()->value();
        $query = Video::latest('id');

        if ($search !== '') {
            $query->whereLike('title', "%{$search}%");
        }

        $channelId = $request->integer('channel') ?: null;
        $playlists = YoutubePlayList::when($channelId, fn ($playlists) => $playlists->where('youtube_channel_id', $channelId))
            ->orderBy('title')
            ->orderBy('id')
            ->get();

        // A playlist left over from another channel is dropped when the channel changes.
        $playlistId = $playlists->find($request->integer('playlist'))?->id;

        if ($playlistId) {
            $query->whereHas('youtubePlayLists', fn ($query) => $query->where('youtube_play_lists.id', $playlistId));
        } elseif ($channelId) {
            $query->where('youtube_channel_id', $channelId);
        }

        if ($filter === 'none') {
            $query->whereNull('category_id');
        } elseif ($filter !== '') {
            $category = $categories->find((int) $filter);
            abort_unless($category, 404);

            $query->whereIn('category_id', $category->selfAndDescendantIds($categories));
        }

        return [$query, compact('filter', 'search', 'channelId', 'playlists', 'playlistId')];
    }

    public function import(VideoLinkRequest $request, YoutubeImporter $youtube): RedirectResponse
    {
        try {
            $result = $youtube->importVideo($request->videoId(), $request->categoryId());
        } catch (RuntimeException $e) {
            return back()->withErrors(['youtube_url' => $e->getMessage()])->withInput();
        }

        $title = $result['video']->title;

        return back()->with('success', match (true) {
            $result['created'] => "Imported: {$title}",
            $request->categoryId() !== null => "Already imported, category updated: {$title}",
            default => "Already imported: {$title}",
        });
    }

    public function updateCategory(VideoCategoryRequest $request, Video $video): RedirectResponse
    {
        $video->category_id = $request->categoryId();
        $video->save();

        return back()->with('success', 'Video category updated.');
    }

    public function edit(Video $video): View
    {
        return view('admin.videos.edit', [
            'video' => $video,
            'categories' => Category::tree(),
            'channels' => YoutubeChannel::orderBy('name')->get(),
        ]);
    }

    public function update(VideoRequest $request, Video $video): RedirectResponse
    {
        $data = $request->validated();
        $data['published_at'] = isset($data['published_at']) ? date('Y-m-d H:i:s', strtotime($data['published_at'])) : null;

        // The smaller sizes belong to the old image, so the app falls back to the new one.
        if ($data['thumbnail'] !== $video->thumbnail) {
            $data['thumbnail_md'] = $data['thumbnail_sm'] = null;
        }

        $video->forceFill($data)->save();

        return redirect()->route('admin.videos.index')->with('success', 'Video updated.');
    }

    /**
     * Refresh the title and thumbnails from YouTube. The slug stays, so links keep working.
     */
    public function sync(Video $video, YoutubeImporter $youtube): RedirectResponse
    {
        abort_unless($video->provider === 'youtube' && $video->video_id, 404);

        try {
            $latest = $youtube->videoDetails($video->video_id);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if (! $latest) {
            return back()->with('error', 'This video is no longer available on YouTube. You can hide or remove it.');
        }

        $video->forceFill($latest)->save();

        return back()->with('success', 'Video synced from YouTube.');
    }

    public function toggleVisibility(Video $video): RedirectResponse
    {
        $video->forceFill(['is_hidden' => ! $video->is_hidden])->save();

        return back()->with('success', $video->is_hidden ? 'Video hidden from the app.' : 'Video is visible in the app.');
    }

    public function destroy(Video $video): RedirectResponse
    {
        $video->deleteWithRelated();

        return back()->with('success', 'Video removed.');
    }

    public function comments(Video $video): View
    {
        return view('admin.videos.comments', [
            'video' => $video,
            'comments' => $video->comments()->with('user')->paginate(20),
        ]);
    }

    public function destroyComment(Video $video, int $comment): RedirectResponse
    {
        $video->comments()->findOrFail($comment)->delete();

        return back()->with('success', 'Comment deleted.');
    }
}
