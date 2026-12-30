<?php

use App\Models\Tag;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->videos = Video::factory()->count(3)->sequence(['slug' => 'one'], ['slug' => 'two'], ['slug' => 'three'])->create();
});

function listFrom(string $ip)
{
    return test()->withServerVariables(['REMOTE_ADDR' => $ip])->getJson('/api/videos?limit=2');
}

it('does not show an address the same video twice', function () {
    listFrom('10.0.0.1')->assertJsonPath('figure.data.*.slug', ['one', 'two']);
    listFrom('10.0.0.1')->assertJsonPath('figure.data.*.slug', ['three']);
    listFrom('10.0.0.1')->assertJsonPath('figure.data', []);
    listFrom('10.0.0.2')->assertJsonPath('figure.data.*.slug', ['one', 'two']);

    expect(DB::table('shown_videos')->count())->toBe(5);
});

it('leaves shown videos out of related videos', function () {
    $tag = Tag::factory()->create();
    $this->videos->each(fn (Video $video) => $video->tags()->attach($tag));
    listFrom('10.0.0.1');

    $this->getJson('/api/video/one')->assertJsonPath('figure.related_videos.data.*.slug', ['three']);
});

it('forgets a deleted video', function () {
    listFrom('10.0.0.1');
    $this->videos->first()->deleteWithRelated();

    expect(DB::table('shown_videos')->count())->toBe(1);
});

it('copies the old lists into the new table', function () {
    [$one, $two] = $this->videos->pluck('id');
    foreach ([[$one, $two], [$two, 999]] as $ids) {
        DB::table('user_watch_controls')->insert(['ip_address' => '10.0.0.1', 'video_ids' => json_encode($ids)]);
    }
    $migration = require database_path('migrations/2026_12_31_000002_create_shown_videos_table.php');

    $migration->down();
    $migration->up();

    expect(DB::table('shown_videos')->orderBy('video_id')->pluck('video_id')->all())->toBe([$one, $two]);
});
