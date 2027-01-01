<?php

use App\Models\Admin;
use App\Models\Video;
use App\Models\YoutubeChannel;
use App\Models\YoutubePlayList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Admin::factory()->create(), 'admin');

    $playlist = function (string $channel, string $name): YoutubePlayList {
        $channel = YoutubeChannel::firstOrCreate(['channel_id' => $channel], ['name' => $channel]);

        return YoutubePlayList::create(['youtube_channel_id' => $channel->id, 'playlist_id' => $name, 'title' => $name]);
    };

    $this->first = $playlist('Alpha', 'Tafsir');
    $this->second = $playlist('Alpha', 'Waz');
    $this->third = $playlist('Beta', 'Stories');

    foreach (['first', 'second', 'third'] as $key) {
        $video = Video::factory()->create(['title' => "Video in {$key}"]);
        $video->forceFill(['youtube_channel_id' => $this->{$key}->youtube_channel_id])->save();
        $this->{$key}->videos()->attach($video);
    }

    Video::factory()->create(['title' => 'Single Video']);
});

it('filters by channel and offers only its playlists', function () {
    $this->get(route('admin.videos.index', ['channel' => $this->first->youtube_channel_id]))
        ->assertSee(['Video in first', 'Video in second', 'Tafsir', 'Waz'])
        ->assertDontSee(['Video in third', 'Single Video', 'Stories']);
});

it('filters by playlist', function () {
    $this->get(route('admin.videos.index', ['playlist' => $this->second->id]))
        ->assertSee('Video in second')
        ->assertDontSee(['Video in first', 'Video in third', 'Single Video']);
});

it('ignores a playlist that belongs to another channel', function () {
    $this->get(route('admin.videos.index', ['channel' => $this->third->youtube_channel_id, 'playlist' => $this->first->id]))
        ->assertSee('Video in third')
        ->assertDontSee('Video in first');
});

it('links new and already stored videos when a playlist is imported', function () {
    config(['services.youtube.key' => 'test-key']);
    $stored = Video::factory()->create(['video_id' => 'old']);
    Http::fake(['*/playlistItems*' => Http::response(['items' => collect(['old', 'new'])->map(fn (string $id): array => ['snippet' => [
        'title' => $id, 'resourceId' => ['videoId' => $id], 'publishedAt' => '2025-01-01T00:00:00Z', 'thumbnails' => [],
    ]])->all()])]);

    $this->post(route('admin.youtube.playlists.import', $this->third));
    $this->post(route('admin.youtube.playlists.import', $this->third));

    expect($this->third->videos()->pluck('videos.video_id')->all())->toContain('old', 'new')->toHaveCount(3)
        ->and($stored->youtubePlayLists()->count())->toBe(1);
});
