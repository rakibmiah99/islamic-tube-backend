<?php

use App\Models\Admin;
use App\Models\User;
use App\Models\Video;
use App\Models\YoutubeChannel;
use App\Models\YoutubePlayList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->youtube = YoutubeChannel::create(['name' => 'Rose TV', 'channel_id' => 'UC1']);
    $this->own = YoutubeChannel::create(['name' => 'Our Picks']);
    $playlist = YoutubePlayList::create(['youtube_channel_id' => $this->youtube->id, 'playlist_id' => 'PL1']);

    foreach (['imported' => '2025-01-01', 'other' => '2026-01-01'] as $slug => $date) {
        $video = Video::factory()->create(['slug' => $slug, 'title' => "title {$slug}", 'published_at' => $date]);
        $video->forceFill(['youtube_channel_id' => $this->youtube->id])->save();
        $playlist->videos()->attach($video);
    }
    $this->user = User::factory()->create();
});

it('subscribes and unsubscribes, however often it is asked', function () {
    Sanctum::actingAs($this->user);
    $url = "/api/user/channels/{$this->own->id}";

    $this->postJson("{$url}/subscribe")->assertOk();
    $this->postJson("{$url}/subscribe")->assertJsonPath('figure.subscribers_count', 1);
    $this->getJson("/api/channels/{$this->own->id}")
        ->assertJsonPath('figure.subscribed', true)
        ->assertJsonPath('figure.subscribers_count', 1);
    $this->getJson('/api/user/subscriptions')->assertJsonPath('figure.*.name', ['Our Picks']);

    $this->postJson("{$url}/unsubscribe")->assertJsonPath('figure.subscribers_count', 0);
    $this->getJson('/api/user/subscriptions')->assertJsonPath('figure', []);
});

it('lists the latest videos of subscribed channels only', function () {
    Sanctum::actingAs($this->user);
    $this->getJson('/api/user/subscriptions/videos')->assertJsonPath('figure.data', []);

    $this->postJson("/api/user/channels/{$this->youtube->id}/subscribe");
    $this->getJson('/api/user/subscriptions/videos')->assertJsonPath('figure.data.*.slug', ['other', 'imported']);
    $this->getJson("/api/user/subscriptions/videos?channel={$this->own->id}")->assertJsonPath('figure.data', []);
});

it('needs a login to subscribe', function () {
    $this->postJson("/api/user/channels/{$this->own->id}/subscribe")->assertUnauthorized();
    $this->getJson("/api/channels/{$this->own->id}")->assertJsonPath('figure.subscribed', false);
});

it('lets the admin create a channel and move videos into it', function () {
    $this->actingAs(Admin::factory()->create(), 'admin');

    $this->post(route('admin.channels.store'), ['name' => 'Kids'])->assertSessionHasNoErrors();
    $kids = YoutubeChannel::where('name', 'Kids')->sole();
    $video = Video::where('slug', 'imported')->sole();

    $this->patch(route('admin.videos.channel'), ['channel_id' => $kids->id, 'video_ids' => [$video->id]])
        ->assertSessionHas('success');

    expect($kids->videos()->pluck('slug')->all())->toBe(['imported']);
    $this->get(route('admin.channels.index'))->assertSee('Kids');
    $this->get(route('admin.videos.index', ['channel' => $kids->id]))
        ->assertSee('title imported')->assertDontSee('title other');
});

it('moves every video matching the filters at once', function () {
    $this->actingAs(Admin::factory()->create(), 'admin');

    $this->patch(route('admin.videos.channel'), ['channel_id' => $this->own->id, 'all_matching' => 1, 'search' => 'other']);
    expect($this->own->videos()->pluck('slug')->all())->toBe(['other']);

    $this->patch(route('admin.videos.channel'), ['video_ids' => []])->assertSessionHasErrors('video_ids');
});

it('gives imported videos back when an own channel is deleted', function () {
    $this->actingAs(Admin::factory()->create(), 'admin');
    Video::query()->update(['youtube_channel_id' => $this->own->id]);

    $this->delete(route('admin.channels.destroy', $this->own))->assertSessionHas('success');

    expect($this->youtube->videos()->count())->toBe(2);
    $this->assertDatabaseCount('youtube_channels', 1);
});

it('keeps YouTube and own channels to their own screens', function () {
    $this->actingAs(Admin::factory()->create(), 'admin');

    $this->delete(route('admin.channels.destroy', $this->youtube))->assertNotFound();
    $this->get(route('admin.channels.edit', $this->youtube))->assertNotFound();
    $this->get(route('admin.youtube.index'))->assertDontSee('Our Picks');
    $this->post(route('admin.youtube.channels.sync', $this->own))->assertNotFound();
    $this->delete(route('admin.youtube.channels.destroy', $this->own))->assertNotFound();
});
