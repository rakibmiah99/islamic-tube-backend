<?php

use App\Models\User;
use App\Models\UserPlayList;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    Video::factory()->count(3)->sequence(
        ['slug' => 'one', 'thumbnail' => 'one.jpg'],
        ['slug' => 'two', 'thumbnail' => 'two.jpg'],
        ['slug' => 'three', 'thumbnail' => 'three.jpg'],
    )->create();
    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user);
    $this->playlist = UserPlayList::create(['user_id' => $this->user->id, 'name' => 'Later']);
    foreach (Video::orderBy('id')->limit(2)->pluck('id') as $videoId) {
        $this->postJson('/api/user/playlist/add-video', ['playlist_id' => $this->playlist->id, 'video_id' => $videoId]);
    }
    $this->url = "/api/user/library/playlists/{$this->playlist->id}";
});

it('lists playlists with the latest saved video as the cover', function () {
    UserPlayList::create(['user_id' => $this->user->id, 'name' => 'Empty']);

    $this->getJson('/api/user/playlist')
        ->assertJsonPath('figure.0.thumbnail', 'two.jpg')
        ->assertJsonPath('figure.0.total_videos', 2)
        ->assertJsonPath('figure.1.thumbnail', null)
        ->assertJsonPath('figure.1.total_videos', 0);
});

it('lists the videos of one playlist, last saved first', function () {
    $this->getJson($this->url)
        ->assertOk()
        ->assertJsonPath('figure.data.*.slug', ['two', 'one'])
        ->assertJsonPath('figure.next_page', null);
});

it('removes a video, however often it is asked', function () {
    $this->postJson("{$this->url}/remove/two")->assertOk();
    $this->postJson("{$this->url}/remove/two")->assertOk();

    $this->getJson($this->url)->assertJsonPath('figure.data.*.slug', ['one']);
});

it('keeps a playlist to its owner', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson($this->url)->assertNotFound();
    $this->postJson("{$this->url}/remove/two")->assertNotFound();
    $this->assertDatabaseCount('user_play_list_videos', 2);
});
