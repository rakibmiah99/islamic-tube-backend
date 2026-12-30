<?php

use App\Models\Category;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function videoIn(?Category $category, string $slug, array $attributes = []): Video
{
    $video = Video::factory()->create(['slug' => $slug, 'title' => $slug, ...$attributes]);
    $video->forceFill(['category_id' => $category?->id])->save();

    return $video;
}

beforeEach(function () {
    $this->islam = Category::factory()->create(['name' => 'Islam', 'slug' => 'islam', 'position' => 1]);
    $this->quran = Category::factory()->create(['name' => 'Quran', 'slug' => 'quran', 'parent_id' => $this->islam->id]);
    videoIn($this->islam, 'older', ['published_at' => '2025-01-01 00:00:00']);
    videoIn($this->quran, 'newer', ['published_at' => '2026-01-01 00:00:00']);
    videoIn(null, 'uncategorised', ['published_at' => '2024-01-01 00:00:00']);
    videoIn($this->islam, 'hidden')->forceFill(['is_hidden' => true])->save();
});

it('lists the category tree with visible video totals', function () {
    $this->getJson('/api/categories')
        ->assertOk()
        ->assertJsonCount(1, 'figure')
        ->assertJsonPath('figure.0.slug', 'islam')
        ->assertJsonPath('figure.0.total_videos', 2)
        ->assertJsonPath('figure.0.children.0.slug', 'quran')
        ->assertJsonPath('figure.0.children.0.total_videos', 1);
});

it('lists visible videos newest first, again on every request', function () {
    foreach (range(1, 2) as $request) {
        $this->getJson('/api/feed')
            ->assertOk()
            ->assertJsonPath('figure.data.*.slug', ['newer', 'older', 'uncategorised'])
            ->assertJsonPath('figure.data.0.category', 'Quran')
            ->assertJsonPath('figure.data.0.provider', 'youtube')
            ->assertJsonPath('figure.next_page', null);
    }
});

it('includes sub category videos and searches within a category', function () {
    $this->getJson('/api/feed?category=islam')->assertJsonPath('figure.data.*.slug', ['newer', 'older']);
    $this->getJson('/api/feed?category=quran')->assertJsonPath('figure.data.*.slug', ['newer']);
    $this->getJson('/api/feed?category=islam&search=OLD')->assertJsonPath('figure.data.*.slug', ['older']);
    $this->getJson('/api/feed?category=nope')->assertNotFound();
});

it('pages the feed', function () {
    foreach (range(1, 24) as $number) {
        videoIn(null, "extra-{$number}");
    }

    $this->getJson('/api/feed')->assertJsonCount(24, 'figure.data')->assertJsonPath('figure.next_page', 2);
    $this->getJson('/api/feed?page=2')->assertJsonCount(3, 'figure.data')->assertJsonPath('figure.next_page', null);
});
