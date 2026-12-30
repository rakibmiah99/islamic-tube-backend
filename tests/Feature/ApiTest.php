<?php

use App\Models\QuranAyah;
use App\Models\QuranSurah;
use App\Models\Tag;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/**
 * @return array{0: Video, 1: Video}
 */
function taggedVideos(): array
{
    $tag = Tag::factory()->create();
    [$first, $second] = [
        Video::factory()->create(['title' => 'Surah Mulk', 'slug' => 'surah-mulk']),
        Video::factory()->create(['title' => 'Surah Kahf', 'slug' => 'surah-kahf']),
    ];
    $first->tags()->attach($tag);
    $second->tags()->attach($tag);

    return [$first, $second];
}

it('lists videos and hides the ones this visitor has already been shown', function () {
    taggedVideos();

    $this->getJson('/api/videos')
        ->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertJsonCount(2, 'figure.data')
        ->assertJsonPath('figure.query.next_offset', 24);

    $this->getJson('/api/videos')->assertOk()->assertJsonCount(0, 'figure.data');
});

it('searches titles regardless of letter case and pages with a token', function () {
    taggedVideos();

    $response = $this->postJson('/api/search/surah')
        ->assertOk()
        ->assertJsonPath('figure.total_data', 2);

    $this->postJson('/api/search/ignored', ['next_load_token' => $response->json('figure.next_load_token')])
        ->assertOk()
        ->assertJsonPath('figure.total_data', 2)
        ->assertJsonCount(0, 'figure.data');
});

it('shows video details and loads more related videos and comments', function () {
    [$video] = taggedVideos();

    $response = $this->getJson("/api/video/{$video->slug}")
        ->assertOk()
        ->assertJsonPath('figure.watch_count', 0)
        ->assertJsonPath('figure.video_id', $video->video_id)
        ->assertJsonPath('figure.like', false)
        ->assertJsonCount(1, 'figure.related_videos.data');

    $this->getJson("/api/video/{$video->slug}")->assertJsonPath('figure.watch_count', 1);

    $this->getJson('/api/video/'.$response->json('figure.related_videos.token').'/more-related')
        ->assertOk()
        ->assertJsonCount(0, 'figure.data');

    $this->getJson('/api/video/'.$response->json('figure.comments.token').'/more-comments')
        ->assertOk()
        ->assertJsonCount(0, 'figure.data');
});

it('returns the api error shape for missing data and missing login', function () {
    $this->getJson('/api/video/missing')->assertNotFound()->assertJsonPath('status', 'error');

    $this->post('/api/video/missing/like')->assertUnauthorized();
});

it('logs in and resolves the user from the token', function () {
    $user = User::factory()->create();

    $token = $this->postJson('/api/user/login', ['phone' => $user->phone, 'password' => 'password'])
        ->assertOk()
        ->assertJsonMissingPath('figure.password')
        ->json('figure.token');

    $this->postJson("/api/user/by-token/{$token}")->assertOk()->assertJsonPath('figure.phone', $user->phone);

    $this->postJson('/api/user/login', [])->assertUnprocessable()->assertJsonPath('status', 'error');
});

it('comments, likes and dislikes a video', function () {
    [$video] = taggedVideos();
    Sanctum::actingAs(User::factory()->create());

    $this->postJson("/api/video/{$video->slug}/comment", ['body' => 'MashaAllah'])
        ->assertOk()
        ->assertJsonPath('figure.total_comment', 1);

    $this->postJson("/api/video/{$video->slug}/like")
        ->assertJsonPath('figure.like', true)
        ->assertJsonPath('figure.video_likes_count', 1);

    $this->postJson("/api/video/{$video->slug}/dislike")
        ->assertJsonPath('figure.dislike', true)
        ->assertJsonPath('figure.video_likes_count', 0);
});

it('manages playlists', function () {
    [$video] = taggedVideos();
    Sanctum::actingAs(User::factory()->create());

    $id = $this->postJson('/api/user/playlist/create', ['name' => 'Favourites'])->assertOk()->json('figure.id');
    $this->postJson('/api/user/playlist/create', ['name' => 'Favourites'])->assertConflict();

    $payload = ['playlist_id' => $id, 'video_id' => $video->id];
    $this->postJson('/api/user/playlist/add-video', $payload)->assertOk();

    $this->getJson('/api/user/playlist')
        ->assertJsonPath('figure.0.total_videos', 1)
        ->assertJsonPath('figure.0.thumbnail', $video->thumbnail);
    $this->getJson("/api/user/playlist?video_id={$video->id}")->assertJsonPath('figure.0.video_in_list', true);
    $this->postJson("/api/user/playlist/{$id}/get-video")->assertOk()->assertJsonPath('data.videos.0.slug', $video->slug);
    $this->postJson("/api/user/playlist/{$id}/update", ['name' => 'Renamed'])->assertJsonPath('figure.name', 'Renamed');

    $this->postJson('/api/user/playlist/add-video', $payload)
        ->assertJsonPath('message', 'video removed from list successfully!');
    $this->postJson('/api/user/playlist/add-video', ['playlist_id' => 'x', 'video_id' => 'y'])->assertUnprocessable();
    $this->postJson("/api/user/playlist/{$id}/delete")->assertOk();
    $this->postJson('/api/user/playlist/abc/delete')->assertNotFound();
});

it('serves the stored quran', function () {
    QuranSurah::insert([
        'number' => 1, 'number_of_ayahs' => 7, 'revelation_type' => 'Meccan',
        'name_in_ar' => 'الفاتحة', 'name_in_bn' => 'আল-ফাতিহা', 'name_in_en' => 'Al-Faatiha',
        'translate_in_bn' => 'সূচনা',
    ]);
    QuranAyah::insert([
        'surah_number' => 1, 'number' => 1, 'number_in_surah' => 1, 'juz' => 1, 'manzil' => 1,
        'page' => 1, 'ruku' => 1, 'hizb_quarter' => 1, 'sajda' => json_encode(false),
    ]);
    $id = QuranSurah::value('id');

    $this->getJson('/api/quran/surah')->assertOk()->assertJsonPath('figure.0.name_in_bn', 'আল-ফাতিহা');
    $this->getJson("/api/quran/surah/{$id}/details")->assertOk()->assertJsonCount(1, 'figure.ayahs');
});

it('serves the alquran.cloud proxies from a serializing cache', function () {
    config(['cache.default' => 'database']);
    $ayah = ['number' => 1, 'numberInSurah' => 1, 'text' => 'text', 'audio' => 'a.mp3', 'audioSecondary' => []];
    $edition = ['number' => 1, 'ayahs' => [$ayah]];
    Http::fake([
        '*/quran/*' => Http::response(['data' => ['surahs' => [$edition]]]),
        '*/surah/1/editions/*' => Http::response(['data' => [$edition, $edition]]),
    ]);

    foreach (['/api/al-quran/bangla', '/api/al-quran/english', '/api/al-quran/audio', '/api/al-quran/surah/1/ayahs'] as $url) {
        $first = $this->getJson($url)->assertOk()->json();
        $cached = $this->getJson($url)->assertOk()->json();

        expect($cached)->toBe($first)->not->toBeEmpty();
    }

    Http::assertSentCount(4);
});
