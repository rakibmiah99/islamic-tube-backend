<?php

use App\Models\Video;
use App\Models\YoutubeChannel;
use App\Models\YoutubePlayList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->channel = YoutubeChannel::create(['name' => 'Rose TV', 'channel_id' => 'UC1', 'thumbnail' => 'https://img.test/a.jpg']);
    $this->playlist = YoutubePlayList::create(['youtube_channel_id' => $this->channel->id, 'playlist_id' => 'PL1', 'title' => 'Tafsir']);
    YoutubePlayList::create(['youtube_channel_id' => $this->channel->id, 'playlist_id' => 'PL2', 'title' => 'Empty']);

    foreach ([['old', '2024-01-01', 9, false], ['new', '2026-01-01', 1, false], ['hidden', '2026-02-01', 99, true]] as [$slug, $date, $views, $hidden]) {
        $video = Video::factory()->create(['slug' => $slug, 'title' => $slug, 'published_at' => $date]);
        $video->forceFill(['youtube_channel_id' => $this->channel->id, 'views_count' => $views, 'is_hidden' => $hidden])->save();
        $this->playlist->videos()->attach($video);
    }
    Video::factory()->create(['slug' => 'elsewhere']);
    $this->url = "/api/channels/{$this->channel->id}";
});

it('describes a channel, counting only what the app shows', function () {
    $this->getJson($this->url)
        ->assertOk()
        ->assertJsonPath('figure.name', 'Rose TV')
        ->assertJsonPath('figure.videos_count', 2)
        ->assertJsonPath('figure.playlists_count', 1);

    $this->getJson('/api/channels/999')->assertNotFound();
});

it('sorts and searches the videos of a channel', function () {
    $this->getJson("{$this->url}/videos")->assertJsonPath('figure.data.*.slug', ['new', 'old']);
    $this->getJson("{$this->url}/videos?sort=oldest")->assertJsonPath('figure.data.*.slug', ['old', 'new']);
    $this->getJson("{$this->url}/videos?sort=popular")->assertJsonPath('figure.data.*.slug', ['old', 'new']);
    $this->getJson("{$this->url}/videos?search=NE")->assertJsonPath('figure.data.*.slug', ['new']);
    $this->getJson("{$this->url}/videos?sort=other")->assertUnprocessable();
});

it('lists playlists and their videos', function () {
    $this->getJson("{$this->url}/playlists")
        ->assertJsonCount(1, 'figure.data')
        ->assertJsonPath('figure.data.0.title', 'Tafsir')
        ->assertJsonPath('figure.data.0.videos_count', 2);

    $this->getJson("/api/playlists/{$this->playlist->id}/videos")->assertJsonPath('figure.data.*.slug', ['new', 'old']);
});

it('says which channel a feed video is from', function () {
    $this->getJson('/api/feed?search=new')->assertJsonPath('figure.data.0.channel', [
        'id' => $this->channel->id,
        'name' => 'Rose TV',
        'thumbnail' => 'https://img.test/a.jpg',
    ]);

    $this->getJson('/api/feed?search=elsewhere')->assertJsonPath('figure.data.0.channel', null);
});

it('fetches how channels look from YouTube', function () {
    config(['services.youtube.key' => 'test-key']);
    Http::fake(['*/channels*' => Http::response(['items' => [[
        'snippet' => ['title' => 'Rose TV 24', 'description' => 'About', 'thumbnails' => ['medium' => ['url' => 'https://img.test/new.jpg']]],
        'brandingSettings' => ['image' => ['bannerExternalUrl' => 'https://img.test/banner']],
    ]]])]);

    $this->artisan('youtube:refresh-channels')->assertSuccessful();

    expect($this->channel->refresh()->only('name', 'thumbnail', 'banner', 'description'))->toBe([
        'name' => 'Rose TV 24',
        'thumbnail' => 'https://img.test/new.jpg',
        'banner' => 'https://img.test/banner=w1280',
        'description' => 'About',
    ]);
});
