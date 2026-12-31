<?php

use App\Models\User;
use App\Models\Video;
use App\Models\YoutubeChannel;
use App\Models\YoutubePlayList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

const DEVICE = 'abcdef0123456789abcdef0123456789';

/** Two playlists of forty videos each, all equally old. */
beforeEach(function () {
    $channel = YoutubeChannel::create(['name' => 'Rose TV', 'channel_id' => 'UC1']);
    foreach (['quran', 'talk'] as $topic) {
        $playlist = YoutubePlayList::create(['youtube_channel_id' => $channel->id, 'playlist_id' => $topic]);
        $playlist->videos()->attach(Video::factory()->count(40)
            ->sequence(fn ($sequence) => ['slug' => "{$topic}-{$sequence->index}", 'title' => "{$topic} পর্ব{$sequence->index}", 'published_at' => '2020-01-01'])
            ->create()->pluck('id'));
    }
});

function feed(int $seed, int $page = 1, string $device = DEVICE): array
{
    return test()->withHeader('X-Device-Id', $device)->getJson("/api/feed?seed={$seed}&page={$page}")
        ->assertOk()->json('figure.data.*.slug');
}

function watch(string $slug): void
{
    test()->withHeader('X-Device-Id', DEVICE)->postJson("/api/video/{$slug}/view")->assertOk();
}

it('gives each refresh its own order, shared by its pages', function () {
    $pages = [...feed(1), ...feed(1, 2), ...feed(1, 3), ...feed(1, 4)];

    expect($pages)->toHaveCount(80)->and(array_unique($pages))->toHaveCount(80);
    expect(feed(1))->toBe(array_slice($pages, 0, 24));
    expect(feed(2))->not->toBe(array_slice($pages, 0, 24));
});

it('brings other videos on the next refresh', function () {
    $first = feed(1);
    $second = feed(2);

    expect(array_intersect($first, $second))->toBeEmpty();
});

it('moves watched videos to the end', function () {
    watch('quran-1');
    watch('quran-2');

    $all = [...feed(1), ...feed(1, 2), ...feed(1, 3), ...feed(1, 4)];

    expect(array_slice($all, -2))->toBe(['quran-1', 'quran-2'])->and($all)->toHaveCount(80);
});

it('suggests more of what the viewer watches, with some variety', function () {
    foreach (range(0, 4) as $number) {
        watch("quran-{$number}");
    }

    $quran = count(array_filter(feed(1), fn ($slug) => str_starts_with($slug, 'quran')));

    expect($quran)->toBeGreaterThanOrEqual(18)->toBeLessThan(24);
});

it('leaves out what a user disliked', function () {
    Sanctum::actingAs(User::factory()->create());
    $this->postJson('/api/video/talk-3/dislike')->assertOk();

    $all = [...feed(1), ...feed(1, 2), ...feed(1, 3), ...feed(1, 4)];

    expect($all)->toHaveCount(79)->not->toContain('talk-3');
});

it('keeps one viewers watching out of anothers feed', function () {
    watch('quran-1');
    $other = str_repeat('f', 32);

    $all = [...feed(1, 1, $other), ...feed(1, 2, $other), ...feed(1, 3, $other), ...feed(1, 4, $other)];

    expect(array_slice($all, -1))->not->toBe(['quran-1']);
});

it('still searches newest first', function () {
    Video::where('slug', 'quran-39')->update(['title' => 'Unmistakable']);

    $this->getJson('/api/feed?seed=1&search=Unmistakable')->assertJsonPath('figure.data.*.slug', ['quran-39']);
});

function progress(string $slug, int $watched, int $duration = 600): void
{
    test()->withHeader('X-Device-Id', DEVICE)->postJson("/api/video/{$slug}/progress", compact('watched', 'duration'))->assertOk();
}

it('keeps the longest watch of a video', function () {
    progress('quran-1', 100);
    progress('quran-1', 40);
    progress('quran-1', 900);

    expect((array) DB::table('watched_videos')->first(['watched_seconds', 'duration_seconds']))
        ->toBe(['watched_seconds' => 600, 'duration_seconds' => 600]);
    $this->postJson('/api/video/quran-1/progress', ['watched' => 0])->assertUnprocessable();
});

it('learns more from a video watched through than from one left at once', function () {
    foreach (range(0, 2) as $number) {
        watch("quran-{$number}");
        progress("quran-{$number}", 5);
        watch("talk-{$number}");
        progress("talk-{$number}", 600);
    }

    $talks = count(array_filter(feed(1), fn ($slug) => str_starts_with($slug, 'talk')));

    expect($talks)->toBeGreaterThanOrEqual(16);
});

it('offers videos with like titles and playlists under a video', function () {
    Video::where('slug', 'talk-7')->update(['title' => 'নামাজের ফজিলত']);
    Video::where('slug', 'quran-3')->update(['title' => 'নামাজের গুরুত্ব ও ফজিলত']);
    watch('quran-5');

    $related = $this->withHeader('X-Device-Id', DEVICE)->getJson('/api/video/quran-3/related')
        ->assertOk()->json('figure.data.*.slug');

    expect($related)->toHaveCount(20)->not->toContain('quran-3', 'quran-5')
        ->and($related[0])->toBe('talk-7')
        ->and(array_filter(array_slice($related, 1), fn ($slug) => str_starts_with($slug, 'talk')))->toBeEmpty();
});
