<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChannelRequest;
use App\Models\YoutubeChannel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Every channel the app shows. Only the ones made here can be edited: a YouTube
 * channel takes its look from YouTube.
 */
class ChannelController extends Controller
{
    public function index(): View
    {
        return view('admin.channels.index', [
            'channels' => YoutubeChannel::withCount(['videos', 'subscribers'])->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.channels.form', ['channel' => new YoutubeChannel]);
    }

    public function store(ChannelRequest $request): RedirectResponse
    {
        $channel = YoutubeChannel::create($request->validated());

        return redirect()->route('admin.channels.index')
            ->with('success', "{$channel->name} created. Add videos to it from the Videos page.");
    }

    public function edit(YoutubeChannel $channel): View
    {
        abort_unless($channel->isCustom(), 404);

        return view('admin.channels.form', ['channel' => $channel]);
    }

    public function update(ChannelRequest $request, YoutubeChannel $channel): RedirectResponse
    {
        abort_unless($channel->isCustom(), 404);
        $channel->update($request->validated());

        return redirect()->route('admin.channels.index')->with('success', "{$channel->name} updated.");
    }

    public function destroy(YoutubeChannel $channel): RedirectResponse
    {
        abort_unless($channel->isCustom(), 404);

        DB::transaction(function () use ($channel) {
            // A video that came from YouTube goes back to the channel it was imported from.
            DB::update('update videos set youtube_channel_id = (
                select min(youtube_play_lists.youtube_channel_id)
                from youtube_play_list_video
                join youtube_play_lists on youtube_play_lists.id = youtube_play_list_video.youtube_play_list_id
                where youtube_play_list_video.video_id = videos.id
            ) where youtube_channel_id = ?', [$channel->id]);
            $channel->delete();
        });

        return back()->with('success', "{$channel->name} deleted. Its videos were kept.");
    }
}
