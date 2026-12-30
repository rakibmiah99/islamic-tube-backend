<?php

use App\Models\Comment;
use App\Models\User;
use App\Models\UserPlayList;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->video = Video::factory()->create(['slug' => 'surah-mulk']);
    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user);
});

it('lets the author update and delete a comment', function () {
    $id = $this->postJson('/api/video/surah-mulk/comment', ['body' => 'First'])
        ->assertOk()
        ->assertJsonPath('figure.comment.is_mine', true)
        ->json('figure.comment.id');

    $this->postJson("/api/video/surah-mulk/comment/{$id}/update", ['body' => 'Edited'])
        ->assertOk()
        ->assertJsonPath('figure.comment.body', 'Edited');

    $this->postJson("/api/video/surah-mulk/comment/{$id}/delete")
        ->assertOk()
        ->assertJsonPath('figure.total_comment', 0);

    expect(Comment::count())->toBe(0);
});

it('does not let anyone else change a comment', function () {
    $comment = Comment::create(['user_id' => User::factory()->create()->id, 'video_id' => $this->video->id, 'body' => 'Theirs']);

    $this->postJson("/api/video/surah-mulk/comment/{$comment->id}/update", ['body' => 'Mine'])->assertNotFound();
    $this->postJson("/api/video/surah-mulk/comment/{$comment->id}/delete")->assertNotFound();

    expect($comment->refresh()->body)->toBe('Theirs');
});

it('validates comment and playlist input', function () {
    $this->postJson('/api/video/surah-mulk/comment', ['body' => str_repeat('a', 2001)])->assertUnprocessable();
    $this->postJson('/api/user/playlist/create')->assertUnprocessable();

    $playlist = UserPlayList::create(['user_id' => $this->user->id, 'name' => 'One']);
    $this->postJson("/api/user/playlist/{$playlist->id}/update")->assertUnprocessable();
});

it('refuses to rename a playlist to a name already in use', function () {
    UserPlayList::create(['user_id' => $this->user->id, 'name' => 'One']);
    $second = UserPlayList::create(['user_id' => $this->user->id, 'name' => 'Two']);

    $this->postJson("/api/user/playlist/{$second->id}/update", ['name' => 'One'])->assertConflict();
    $this->postJson("/api/user/playlist/{$second->id}/update", ['name' => 'Two'])->assertOk();
});

it('deletes a playlist that still has videos', function () {
    $playlist = UserPlayList::create(['user_id' => $this->user->id, 'name' => 'One']);
    $this->postJson('/api/user/playlist/add-video', ['playlist_id' => $playlist->id, 'video_id' => $this->video->id])->assertOk();

    $this->postJson("/api/user/playlist/{$playlist->id}/delete")->assertOk();

    $this->assertDatabaseCount('user_play_lists', 0);
    $this->assertDatabaseCount('user_play_list_videos', 0);
});

it('does not let a user add videos to another users playlist', function () {
    $playlist = UserPlayList::create(['user_id' => User::factory()->create()->id, 'name' => 'Theirs']);

    $this->postJson('/api/user/playlist/add-video', ['playlist_id' => $playlist->id, 'video_id' => $this->video->id])
        ->assertUnprocessable();

    $this->assertDatabaseCount('user_play_list_videos', 0);
});

it('reports watch counts for the videos in a playlist', function () {
    $playlist = UserPlayList::create(['user_id' => $this->user->id, 'name' => 'One']);
    $this->video->watch_counts()->forceCreate(['watch_date' => now(), 'watch_count' => 3, 'ip' => '127.0.0.1']);
    $this->postJson('/api/user/playlist/add-video', ['playlist_id' => $playlist->id, 'video_id' => $this->video->id])->assertOk();

    $this->postJson("/api/user/playlist/{$playlist->id}/get-video")->assertJsonPath('data.videos.0.watch_count', 3);
});
