<?php

use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Video::factory()->count(3)->sequence(['slug' => 'one'], ['slug' => 'two'], ['slug' => 'three'])->create();
    $this->device = ['X-Device-Id' => str_repeat('a', 32)];
});

it('lists what a guest watched, latest first, with how far they got', function () {
    foreach (['one', 'two', 'one'] as $slug) {
        $this->travel(1)->minutes();
        $this->postJson("/api/video/{$slug}/view", [], $this->device)->assertOk();
    }
    $this->postJson('/api/video/two/progress', ['watched' => 30, 'duration' => 120], $this->device)->assertOk();

    $this->getJson('/api/recent', $this->device)
        ->assertOk()
        ->assertJsonPath('figure.data.*.slug', ['one', 'two'])
        ->assertJsonPath('figure.data.0.progress', null)
        ->assertJsonPath('figure.data.1.progress', 0.25);
});

it('has nothing for a stranger, and no hidden videos', function () {
    $this->postJson('/api/video/one/view', [], $this->device);
    $this->getJson('/api/recent')->assertJsonPath('figure.data', []);

    Video::where('slug', 'one')->first()->forceFill(['is_hidden' => true])->save();

    $this->getJson('/api/recent', $this->device)->assertJsonPath('figure.data', []);
});
