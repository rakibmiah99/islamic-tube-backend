<?php

use App\Models\Admin;
use App\Models\Category;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Admin::factory()->create(), 'admin');

    $this->quran = Category::factory()->create(['name' => 'Quran']);
    $tafsir = Category::factory()->create(['name' => 'Tafsir', 'parent_id' => $this->quran->id]);

    Video::factory()->create(['title' => 'In Quran', 'category_id' => $this->quran->id]);
    Video::factory()->create(['title' => 'In Tafsir', 'category_id' => $tafsir->id]);
    $this->loose = Video::factory()->create(['title' => 'Loose Video']);
});

it('keeps guests out', function () {
    auth('admin')->logout();

    $this->get('/admin/videos')->assertRedirect(route('admin.login'));
});

it('lists every video', function () {
    $this->get(route('admin.videos.index'))->assertOk()->assertSee(['In Quran', 'In Tafsir', 'Loose Video']);
});

it('filters by category, including its sub categories', function () {
    $this->get(route('admin.videos.index', ['category' => $this->quran->id]))
        ->assertOk()
        ->assertSee(['In Quran', 'In Tafsir'])
        ->assertDontSee('Loose Video')
        ->assertSee('value="'.$this->quran->id.'" selected', false);

    $this->get(route('admin.videos.index', ['category' => 'none']))
        ->assertSee('Loose Video')
        ->assertDontSee('In Quran');

    $this->get(route('admin.videos.index', ['category' => 999]))->assertNotFound();
});

it('searches titles, ignoring case, together with the category filter', function () {
    $this->get(route('admin.videos.index', ['search' => ' tafsir ']))
        ->assertOk()
        ->assertSee('In Tafsir')
        ->assertDontSee(['In Quran', 'Loose Video']);

    $this->get(route('admin.videos.index', ['search' => 'loose', 'category' => $this->quran->id]))
        ->assertSee('No videos found.');

    Video::factory()->create(['title' => 'সূরা আল মুলক']);

    $this->get(route('admin.videos.index', ['search' => 'মুলক']))->assertSee('সূরা আল মুলক')->assertDontSee('In Quran');
});

it('keeps the filter across pages', function () {
    Video::factory()->count(20)->create(['category_id' => $this->quran->id]);

    $this->get(route('admin.videos.index', ['category' => $this->quran->id]))
        ->assertSee('category='.$this->quran->id.'&amp;page=2', false);
});

it('changes the category of a video', function () {
    $this->patch(route('admin.videos.category', $this->loose->id), ['category_id' => $this->quran->id])
        ->assertSessionHas('success');
    expect($this->loose->refresh()->category_id)->toEqual($this->quran->id);

    $this->patch(route('admin.videos.category', $this->loose->id), ['category_id' => '']);
    expect($this->loose->refresh()->category_id)->toBeNull();
});

it('links each category to its videos', function () {
    $this->get(route('admin.categories.index'))
        ->assertSee(route('admin.videos.index', ['category' => $this->quran->id]));
});
