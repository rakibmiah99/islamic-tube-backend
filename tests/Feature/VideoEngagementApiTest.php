<?php

use App\Models\User;
use App\Models\UserPlayList;
use App\Models\Video;
use App\Models\VideoReaction;
use App\Models\VideoWatchCount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->video = Video::factory()->create(['slug' => 'surah-mulk']);
});

it('shows a guest the like count and no personal state', function () {
    VideoReaction::create(['user_id' => User::factory()->create()->id, 'video_id' => $this->video->id, 'reaction' => 'l']);

    $this->getJson('/api/video/surah-mulk/engagement')
        ->assertOk()
        ->assertExactJson(['status' => 'success', 'message' => '', 'figure' => [
            'id' => $this->video->id,
            'like' => false,
            'dislike' => false,
            'video_likes_count' => 1,
            'saved' => false,
        ]]);

    expect(VideoWatchCount::count())->toBe(0);
});

it('requires a login to react', function () {
    $this->postJson('/api/video/surah-mulk/like')->assertUnauthorized();
    $this->postJson('/api/video/surah-mulk/dislike')->assertUnauthorized();
});

it('toggles likes and dislikes, one at a time', function () {
    Sanctum::actingAs(User::factory()->create());
    $expect = fn (string $action, bool $like, bool $dislike, int $count) => $this->postJson("/api/video/surah-mulk/{$action}")
        ->assertOk()
        ->assertJsonPath('figure', ['like' => $like, 'dislike' => $dislike, 'video_likes_count' => $count]);

    $expect('like', true, false, 1);
    $expect('dislike', false, true, 0);
    $expect('dislike', false, false, 0);
    $expect('like', true, false, 1);
    $this->getJson('/api/video/surah-mulk/engagement')->assertJsonPath('figure.like', true);
    $expect('like', false, false, 0);
});

it('reports whether the video is saved as it moves in and out of a playlist', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);
    $playlist = UserPlayList::create(['user_id' => $user->id, 'name' => 'Later']);
    $body = ['playlist_id' => $playlist->id, 'video_id' => $this->video->id];

    $this->postJson('/api/user/playlist/add-video', $body)->assertJsonPath('figure.video_in_list', true);
    $this->getJson('/api/video/surah-mulk/engagement')->assertJsonPath('figure.saved', true);
    $this->getJson("/api/user/playlist?video_id={$this->video->id}")->assertJsonPath('figure.0.video_in_list', true);

    $this->postJson('/api/user/playlist/add-video', $body)->assertJsonPath('figure.video_in_list', false);
    $this->getJson('/api/video/surah-mulk/engagement')->assertJsonPath('figure.saved', false);
});

it('hides hidden videos', function () {
    $this->video->forceFill(['is_hidden' => true])->save();

    $this->getJson('/api/video/surah-mulk/engagement')->assertNotFound();
});
