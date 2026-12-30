<?php

use App\Models\User;
use App\Models\UserPlayList;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    Video::factory()->count(3)->sequence(['slug' => 'one'], ['slug' => 'two'], ['slug' => 'three'])->create();
    $this->user = User::factory()->create();
});

function library(string $list)
{
    return test()->getJson("/api/user/library/{$list}")->assertOk();
}

it('requires a login', function () {
    $this->getJson('/api/user/library/history')->assertUnauthorized();
});

it('has only the four lists', function () {
    Sanctum::actingAs($this->user);

    $this->getJson('/api/user/library/other')->assertNotFound();
});

it('lists liked and disliked videos, latest first', function () {
    Sanctum::actingAs($this->user);
    $this->postJson('/api/video/one/like');
    $this->travel(1)->minutes();
    $this->postJson('/api/video/two/like');
    $this->postJson('/api/video/three/dislike');

    library('liked')->assertJsonPath('figure.data.*.slug', ['two', 'one'])->assertJsonPath('figure.next_page', null);
    library('disliked')->assertJsonPath('figure.data.*.slug', ['three']);

    $this->postJson('/api/video/two/like');
    library('liked')->assertJsonPath('figure.data.*.slug', ['one']);
});

it('lists each saved video once', function () {
    Sanctum::actingAs($this->user);
    [$one, $two] = Video::orderBy('id')->pluck('id');
    $later = UserPlayList::create(['user_id' => $this->user->id, 'name' => 'Later']);
    $best = UserPlayList::create(['user_id' => $this->user->id, 'name' => 'Best']);
    foreach ([[$later, $one], [$later, $two], [$best, $one]] as [$playlist, $videoId]) {
        $this->postJson('/api/user/playlist/add-video', ['playlist_id' => $playlist->id, 'video_id' => $videoId])->assertOk();
    }

    library('saved')->assertJsonPath('figure.data.*.slug', ['one', 'two']);
});

it('lists the watch history, last watched first', function () {
    Sanctum::actingAs($this->user);
    foreach (['one', 'two', 'one'] as $slug) {
        $this->travel(1)->minutes();
        $this->postJson("/api/video/{$slug}/view")->assertOk();
    }

    library('history')->assertJsonPath('figure.data.*.slug', ['one', 'two']);
});

it('shows nobody elses lists, and no hidden videos', function () {
    Sanctum::actingAs($this->user);
    $this->postJson('/api/video/one/like');
    $this->postJson('/api/video/two/like');
    Video::where('slug', 'two')->first()->forceFill(['is_hidden' => true])->save();

    library('liked')->assertJsonPath('figure.data.*.slug', ['one']);

    Sanctum::actingAs(User::factory()->create());
    library('liked')->assertJsonPath('figure.data', []);
});

it('pages a list', function () {
    Sanctum::actingAs($this->user);
    foreach (Video::factory()->count(25)->sequence(fn ($sequence) => ['slug' => "extra-{$sequence->index}"])->create() as $video) {
        $this->postJson("/api/video/{$video->slug}/like");
    }

    library('liked')->assertJsonCount(24, 'figure.data')->assertJsonPath('figure.next_page', 2);
    library('liked?page=2')->assertJsonCount(1, 'figure.data')->assertJsonPath('figure.next_page', null);
});
