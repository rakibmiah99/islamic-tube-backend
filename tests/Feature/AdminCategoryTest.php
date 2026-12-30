<?php

use App\Models\Admin;
use App\Models\Category;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Admin::factory()->create(), 'admin');
});

it('keeps guests out', function () {
    auth('admin')->logout();

    $this->get('/admin/categories')->assertRedirect(route('admin.login'));
    $this->post('/admin/categories', ['name' => 'X'])->assertRedirect(route('admin.login'));
});

it('creates a category, filling in a bangla slug and the next position', function () {
    Category::factory()->create(['position' => 4]);

    $this->post(route('admin.categories.store'), ['name' => 'কুরআন তেলাওয়াত'])
        ->assertRedirect(route('admin.categories.index'));

    $this->assertDatabaseHas('categories', ['name' => 'কুরআন তেলাওয়াত', 'slug' => 'কুরআন-তেলাওয়াত', 'position' => 5]);
});

it('numbers a generated slug when the name repeats, but rejects a typed duplicate', function () {
    $this->post(route('admin.categories.store'), ['name' => 'Waz']);
    $this->post(route('admin.categories.store'), ['name' => 'Waz']);

    expect(Category::pluck('slug')->all())->toBe(['waz', 'waz-2']);

    $this->post(route('admin.categories.store'), ['name' => 'Other', 'slug' => 'waz'])->assertSessionHasErrors('slug');
});

it('requires a name and a valid position', function () {
    $this->post(route('admin.categories.store'), ['position' => -1])->assertSessionHasErrors(['name', 'position']);

    expect(Category::count())->toBe(0);
});

it('lists categories by position', function () {
    Category::factory()->create(['name' => 'Second', 'position' => 2]);
    Category::factory()->create(['name' => 'First', 'position' => 1]);

    $this->get(route('admin.categories.index'))->assertOk()->assertSeeInOrder(['First', 'Second']);
});

it('updates a category and keeps its own slug and position', function () {
    $category = Category::factory()->create(['name' => 'Old', 'slug' => 'old', 'position' => 3]);

    $this->get(route('admin.categories.edit', $category))->assertOk()->assertSee('Old');
    $this->put(route('admin.categories.update', $category), ['name' => 'New', 'slug' => 'old'])
        ->assertRedirect(route('admin.categories.index'));

    expect($category->refresh()->only('name', 'slug', 'position'))->toBe(['name' => 'New', 'slug' => 'old', 'position' => 3]);
});

it('deletes a category', function () {
    $category = Category::factory()->create();

    $this->delete(route('admin.categories.destroy', $category))->assertSessionHas('success');

    expect(Category::count())->toBe(0);
});

it('shows sub categories under their parent', function () {
    $quran = Category::factory()->create(['name' => 'Quran', 'position' => 1]);
    Category::factory()->create(['name' => 'Waz', 'position' => 2]);
    $recitation = Category::factory()->create(['name' => 'Recitation', 'parent_id' => $quran->id, 'position' => 9]);
    Category::factory()->create(['name' => 'Mishary', 'parent_id' => $recitation->id]);

    expect(Category::tree()->pluck('depth', 'name')->all())->toBe(['Quran' => 0, 'Recitation' => 1, 'Mishary' => 2, 'Waz' => 0]);

    $this->get(route('admin.categories.index'))->assertOk()->assertSeeInOrder(['Recitation', 'Mishary']);
    $this->get(route('admin.categories.create'))->assertOk()->assertSee('— Recitation');
});

it('creates a sub category positioned after its siblings', function () {
    $parent = Category::factory()->create(['position' => 7]);

    $this->post(route('admin.categories.store'), ['name' => 'Child', 'parent_id' => $parent->id])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('categories', ['name' => 'Child', 'parent_id' => $parent->id, 'position' => 1]);
});

it('changes the parent from the edit form and from the list', function () {
    $first = Category::factory()->create();
    $second = Category::factory()->create(['name' => 'Second']);

    $this->put(route('admin.categories.update', $second), ['name' => 'Second', 'parent_id' => $first->id]);
    expect($second->refresh()->parent_id)->toBe($first->id);

    $this->patch(route('admin.categories.parent', $second), ['parent_id' => ''])->assertSessionHas('success');
    expect($second->refresh()->parent_id)->toBeNull();
});

it('refuses a parent that would create a loop', function () {
    $parent = Category::factory()->create();
    $child = Category::factory()->create(['parent_id' => $parent->id]);
    $grandchild = Category::factory()->create(['parent_id' => $child->id]);

    foreach ([$parent->id, $grandchild->id, 999] as $invalid) {
        $this->patch(route('admin.categories.parent', $parent), ['parent_id' => $invalid])->assertSessionHasErrors('parent_id');
        $this->put(route('admin.categories.update', $parent), ['name' => 'X', 'parent_id' => $invalid])->assertSessionHasErrors('parent_id');
    }

    expect($parent->refresh()->parent_id)->toBeNull();
});

it('moves sub categories up a level when their parent is deleted', function () {
    $top = Category::factory()->create();
    $middle = Category::factory()->create(['parent_id' => $top->id]);
    $bottom = Category::factory()->create(['parent_id' => $middle->id]);
    $video = Video::factory()->create(['category_id' => $middle->id]);

    $this->delete(route('admin.categories.destroy', $middle));

    expect($bottom->refresh()->parent_id)->toBe($top->id)
        ->and($video->refresh()->category_id)->toBe($top->id);
});
