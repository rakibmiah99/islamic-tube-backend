<?php

use App\Models\Admin;
use App\Models\Comment;
use App\Models\Tag;
use App\Models\User;
use App\Models\UserPlayList;
use App\Models\UserPlayListVideo;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->video = Video::factory()->create(['title' => 'Old Title', 'slug' => 'old', 'video_id' => 'abc']);
    $this->actingAs(Admin::factory()->create(), 'admin');
});

it('keeps guests away from every action', function () {
    auth('admin')->logout();

    $this->delete(route('admin.videos.destroy', $this->video->id))->assertRedirect(route('admin.login'));
    $this->patch(route('admin.videos.visibility', $this->video->id))->assertRedirect(route('admin.login'));

    expect(Video::count())->toBe(1);
});

it('offers to play a youtube video in a modal', function () {
    $this->get(route('admin.videos.index'))
        ->assertOk()
        ->assertSee('data-target="#play-modal"', false)
        ->assertSee('data-video="abc"', false)
        ->assertSee('id="play-modal"', false);
});

it('edits a video', function () {
    $this->get(route('admin.videos.edit', $this->video->id))->assertOk()->assertSee('Old Title');

    $this->put(route('admin.videos.update', $this->video->id), [
        'title' => 'New Title', 'slug' => 'New Slug', 'thumbnail' => 'https://img.test/new.jpg', 'published_at' => '2025-03-04T10:30',
    ])->assertRedirect(route('admin.videos.index'));

    expect($this->video->refresh())
        ->title->toBe('New Title')
        ->slug->toBe('new-slug')
        ->published_at->toBe('2025-03-04 10:30:00')
        ->thumbnail_sm->toBeNull();
});

it('rejects a taken slug and a thumbnail that is not a web address', function () {
    Video::factory()->create(['slug' => 'taken']);

    $this->put(route('admin.videos.update', $this->video->id), ['title' => 'X', 'slug' => 'taken', 'thumbnail' => 'javascript:alert(1)'])
        ->assertSessionHasErrors(['slug', 'thumbnail']);
});

it('syncs from youtube without changing the slug', function () {
    config(['services.youtube.key' => 'test-key']);
    Http::fake(['*/videos*' => Http::sequence()
        ->push(['items' => [['snippet' => ['title' => 'Fresh Title', 'thumbnails' => ['high' => ['url' => 'https://img.test/h.jpg']]]]]])
        ->push(['items' => []])]);

    $this->post(route('admin.videos.sync', $this->video->id))->assertSessionHas('success');
    expect($this->video->refresh())->title->toBe('Fresh Title')->slug->toBe('old')->thumbnail->toBe('https://img.test/h.jpg');

    $this->post(route('admin.videos.sync', $this->video->id))->assertSessionHas('error');
});

it('hides a video from the app and shows it again', function () {
    $user = User::factory()->create();
    $playlist = UserPlayList::create(['user_id' => $user->id, 'name' => 'Mine']);
    UserPlayListVideo::insert(['user_id' => $user->id, 'user_play_list_id' => $playlist->id, 'video_id' => $this->video->id]);

    $this->patch(route('admin.videos.visibility', $this->video->id));

    $this->getJson('/api/videos')->assertJsonCount(0, 'figure.data');
    $this->postJson('/api/search/Old')->assertJsonPath('figure.total_data', 0);
    $this->getJson('/api/video/old')->assertNotFound();
    Sanctum::actingAs($user);
    $this->postJson('/api/video/old/like')->assertNotFound();
    $this->getJson('/api/user/playlist')->assertJsonPath('figure.0.total_videos', 0)->assertJsonPath('figure.0.thumbnail', null);
    $this->postJson("/api/user/playlist/{$playlist->id}/get-video")->assertJsonCount(0, 'data.videos');

    $this->actingAs(Admin::first(), 'admin')->patch(route('admin.videos.visibility', $this->video->id));
    $this->getJson('/api/video/old')->assertOk();
});

it('lists and deletes comments', function () {
    $comment = Comment::create(['user_id' => User::factory()->create()->id, 'video_id' => $this->video->id, 'body' => 'Rude words']);

    $this->get(route('admin.videos.comments', $this->video->id))->assertOk()->assertSee('Rude words');

    $other = Video::factory()->create();
    $this->delete(route('admin.videos.comments.destroy', [$other->id, $comment->id]))->assertNotFound();
    $this->delete(route('admin.videos.comments.destroy', [$this->video->id, $comment->id]))->assertSessionHas('success');

    expect(Comment::count())->toBe(0);
});

it('removes a video with everything attached to it', function () {
    $user = User::factory()->create();
    $playlist = UserPlayList::create(['user_id' => $user->id, 'name' => 'Mine']);
    UserPlayListVideo::insert(['user_id' => $user->id, 'user_play_list_id' => $playlist->id, 'video_id' => $this->video->id]);
    Comment::create(['user_id' => $user->id, 'video_id' => $this->video->id, 'body' => 'Hi']);
    $this->video->tags()->attach(Tag::factory()->create());

    $this->delete(route('admin.videos.destroy', $this->video->id))->assertSessionHas('success');

    $this->assertDatabaseCount('videos', 0);
    $this->assertDatabaseCount('comments', 0);
    $this->assertDatabaseCount('video_tags', 0);
    $this->assertDatabaseCount('user_play_list_videos', 0);
});
