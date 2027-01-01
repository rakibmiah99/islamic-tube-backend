<?php

use App\Models\Category;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->quran = Category::factory()->create(['name' => 'Quran', 'slug' => 'quran']);
    $this->tafsir = Category::factory()->create(['name' => 'Tafsir', 'slug' => 'tafsir', 'parent_id' => $this->quran->id]);
    $this->talk = Category::factory()->create(['name' => 'Talk', 'slug' => 'talk']);

    foreach (['recitation' => $this->quran, 'explained' => $this->tafsir, 'lecture' => $this->talk, 'loose' => null] as $slug => $category) {
        Video::factory()->create(['slug' => $slug, 'title' => "video {$slug}"])
            ->forceFill(['category_id' => $category?->id])->save();
    }
    $this->user = User::factory()->create();
});

function slugs(string $url): array
{
    return collect(test()->getJson($url)->assertOk()->json('figure.data.*.slug'))->sort()->values()->all();
}

function choose(int ...$ids)
{
    return test()->postJson('/api/user/interests', ['category_ids' => $ids])->assertOk();
}

it('shows everything until categories are chosen', function () {
    Sanctum::actingAs($this->user);

    $this->getJson('/api/user/interests')->assertJsonPath('figure.category_ids', []);
    expect(slugs('/api/feed?seed=1'))->toBe(['explained', 'lecture', 'loose', 'recitation']);
});

it('keeps the feed, search and related videos to the chosen categories', function () {
    Sanctum::actingAs($this->user);
    choose($this->quran->id)->assertJsonPath('figure.category_ids', [$this->quran->id]);

    // A category brings its sub categories.
    expect(slugs('/api/feed?seed=2'))->toBe(['explained', 'recitation'])
        ->and(slugs('/api/feed'))->toBe(['explained', 'recitation'])
        ->and(slugs('/api/feed?search=video'))->toBe(['explained', 'recitation'])
        ->and(slugs('/api/feed?seed=3&category=talk'))->toBe([])
        ->and(slugs('/api/video/lecture/related'))->toBe(['explained', 'recitation']);

    choose();
    expect(slugs('/api/feed?seed=4'))->toHaveCount(4);
});

it('applies a new choice to an order already made', function () {
    Sanctum::actingAs($this->user);
    slugs('/api/feed?seed=5');
    choose($this->talk->id);

    expect(slugs('/api/feed?seed=5'))->toBe(['lecture']);
});

it('offers only chosen categories as chips', function () {
    Sanctum::actingAs($this->user);
    choose($this->tafsir->id);

    $this->getJson('/api/categories?mine=1')
        ->assertJsonPath('figure.*.slug', ['quran'])
        ->assertJsonPath('figure.0.children.*.slug', ['tafsir']);
    $this->getJson('/api/categories')->assertJsonCount(2, 'figure');
});

it('leaves guests seeing everything, and needs a login to choose', function () {
    $this->postJson('/api/user/interests', ['category_ids' => []])->assertUnauthorized();

    expect(slugs('/api/feed?seed=1'))->toHaveCount(4);
});

it('rejects unknown categories', function () {
    Sanctum::actingAs($this->user);

    $this->postJson('/api/user/interests', ['category_ids' => [999]])->assertUnprocessable();
    $this->postJson('/api/user/interests')->assertUnprocessable();
});
