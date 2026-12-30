<?php

use App\Models\Admin;
use App\Models\Category;
use App\Models\Video;
use App\Models\YoutubeChannel;
use App\Models\YoutubePlayList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.youtube.key' => 'test-key']);
    Http::preventStrayRequests();
    $this->actingAs(Admin::factory()->create(), 'admin');
});

function youtubeItem(string $videoId, string $title): array
{
    return ['snippet' => [
        'title' => $title,
        'resourceId' => ['videoId' => $videoId],
        'publishedAt' => '2025-01-01T00:00:00Z',
        'thumbnails' => ['medium' => ['url' => 'https://img.test/m.jpg']],
    ]];
}

function channelWithPlaylist(): YoutubePlayList
{
    $channel = YoutubeChannel::create(['name' => 'Rose TV', 'channel_id' => 'UC123']);

    return YoutubePlayList::create(['youtube_channel_id' => $channel->id, 'playlist_id' => 'PL1']);
}

it('keeps the youtube tools away from guests and the api', function () {
    auth('admin')->logout();

    $this->get('/admin/youtube')->assertRedirect(route('admin.login'));
    $this->post('/admin/youtube/channels/1/import-pending')->assertRedirect(route('admin.login'));
    $this->getJson('/api/youtube/run')->assertNotFound();
});

it('adds a channel using the name YouTube reports', function () {
    Http::fake(['*/channels*' => Http::response(['items' => [['id' => 'UC123', 'snippet' => ['title' => 'Rose TV']]]])]);

    $this->post(route('admin.youtube.channels.store'), ['channel' => '@rosetv'])->assertSessionHas('success');

    expect(YoutubeChannel::sole()->name)->toBe('Rose TV');
    $this->get(route('admin.youtube.index'))->assertOk()->assertSee('Rose TV');
});

it('syncs playlists across pages without duplicates', function () {
    $playlist = channelWithPlaylist();
    Http::fake(['*/playlists*' => Http::sequence()
        ->push(['items' => [['id' => 'PL1']], 'nextPageToken' => 'two'])
        ->push(['items' => [['id' => 'PL2']]])]);

    $this->post(route('admin.youtube.channels.sync', $playlist->youtube_channel_id))->assertSessionHas('success');

    expect(YoutubePlayList::pluck('playlist_id')->all())->toBe(['PL1', 'PL2']);
});

it('saves playlist names, including for rows stored without one', function () {
    $playlist = channelWithPlaylist();
    Http::fake(['*/playlists*' => Http::response(['items' => [
        ['id' => 'PL1', 'snippet' => ['title' => 'জীবনের গল্প']],
        ['id' => 'PL2', 'snippet' => ['title' => 'Tafsir']],
    ]])]);

    $this->post(route('admin.youtube.channels.sync', $playlist->youtube_channel_id))
        ->assertSessionHas('success', '1 new playlist(s) found for Rose TV.');

    $this->get(route('admin.youtube.channels.playlists', $playlist->youtube_channel_id))
        ->assertSee('জীবনের গল্প')
        ->assertSee('Tafsir');
    Http::assertSent(fn ($request) => $request['part'] === 'snippet');
});

it('imports videos, keeping same titles and skipping private ones', function () {
    $playlist = channelWithPlaylist();
    Http::fake(['*/playlistItems*' => Http::response(['items' => [
        youtubeItem('aaa', 'Surah Mulk'),
        youtubeItem('bbb', 'Surah Mulk'),
        youtubeItem('ccc', 'Private video'),
    ]])]);

    $this->post(route('admin.youtube.playlists.import', $playlist));
    $this->post(route('admin.youtube.playlists.import', $playlist));

    expect(Video::pluck('slug')->all())->toBe(['surah-mulk', 'surah-mulk-bbb'])
        ->and($playlist->refresh()->is_finished)->toBeTruthy();
});

it('files imported videos under the chosen category, including ones stored before', function () {
    $playlist = channelWithPlaylist();
    [$first, $second] = Category::factory()->count(2)->create();
    $elsewhere = Video::factory()->create(['video_id' => 'ccc', 'category_id' => $second->id]);
    Video::factory()->create(['video_id' => 'bbb']);
    Http::fake(['*/playlistItems*' => Http::response(['items' => [
        youtubeItem('aaa', 'One'), youtubeItem('bbb', 'Two'), youtubeItem('ccc', 'Three'),
    ]])]);

    $this->post(route('admin.youtube.playlists.import', $playlist), ['category_id' => $first->id])
        ->assertSessionHas('success', '1 new video(s) imported, 1 existing video(s) moved to the category.');

    expect(Video::where('category_id', $first->id)->pluck('video_id')->sort()->values()->all())->toBe(['aaa', 'bbb'])
        ->and($elsewhere->refresh()->category_id)->toBe($second->id)
        ->and($playlist->refresh()->category_id)->toBe($first->id);

    $this->post(route('admin.youtube.playlists.import', $playlist), ['category_id' => $second->id]);

    expect(Video::where('category_id', $second->id)->count())->toBe(3);
});

it('applies the chosen category to a batch import', function () {
    $playlist = channelWithPlaylist();
    $category = Category::factory()->create(['name' => 'Tafsir']);
    Http::fake(['*/playlistItems*' => Http::response(['items' => [youtubeItem('aaa', 'One')]])]);

    $this->get(route('admin.youtube.channels.playlists', $playlist->youtube_channel_id))->assertSee('Tafsir');
    $this->post(route('admin.youtube.channels.import-pending', $playlist->youtube_channel_id), ['category_id' => $category->id]);

    expect(Video::sole()->category_id)->toBe($category->id);
});

it('rejects a category that does not exist', function () {
    $playlist = channelWithPlaylist();

    $this->post(route('admin.youtube.playlists.import', $playlist), ['category_id' => 999])
        ->assertSessionHasErrors('category_id');

    expect(Video::count())->toBe(0);
});

it('leaves a playlist pending when YouTube returns an error', function () {
    $playlist = channelWithPlaylist();
    Http::fake(['*' => Http::response(['error' => ['message' => 'quota exceeded']], 403)]);

    $this->post(route('admin.youtube.channels.import-pending', $playlist->youtube_channel_id))->assertSessionHas('error', 'PL1: YouTube error: quota exceeded');

    expect($playlist->refresh()->is_finished)->toBeFalsy();
    $this->get(route('admin.youtube.playlists.show', $playlist))->assertOk()->assertSee('quota exceeded');
});

it('previews a playlist without saving anything', function () {
    $playlist = channelWithPlaylist();
    Http::fake(['*/playlistItems*' => Http::response(['items' => [youtubeItem('aaa', 'Surah Mulk')], 'nextPageToken' => 'two'])]);

    $this->get(route('admin.youtube.playlists.show', $playlist))->assertOk()->assertSee('Surah Mulk')->assertSee('Next Page');

    expect(Video::count())->toBe(0);
});

it('shows only the chosen channels playlists', function () {
    $playlist = channelWithPlaylist();
    $other = YoutubeChannel::create(['name' => 'Other', 'channel_id' => 'UC999']);
    YoutubePlayList::create(['youtube_channel_id' => $other->id, 'playlist_id' => 'PLother']);

    $this->get(route('admin.youtube.index'))
        ->assertSee(route('admin.youtube.channels.playlists', $playlist->youtube_channel_id))
        ->assertDontSee('PL1');

    $this->get(route('admin.youtube.channels.playlists', $playlist->youtube_channel_id))
        ->assertOk()
        ->assertSee('PL1')
        ->assertDontSee('PLother');
});

it('removes a channel with its playlists', function () {
    $playlist = channelWithPlaylist();

    $this->delete(route('admin.youtube.channels.destroy', $playlist->youtube_channel_id))->assertSessionHas('success');

    $this->assertDatabaseCount('youtube_channels', 0);
    $this->assertDatabaseCount('youtube_play_lists', 0);
});
