<?php

use App\Models\Admin;
use App\Models\Category;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.youtube.key' => 'test-key']);
    Http::preventStrayRequests();
    $this->actingAs(Admin::factory()->create(), 'admin');
});

function fakeYoutubeVideo(): void
{
    Http::fake(['*/videos*' => Http::response(['items' => [['snippet' => [
        'title' => 'Surah Mulk',
        'description' => 'Recitation',
        'publishedAt' => '2024-05-06T07:08:09Z',
        'thumbnails' => ['high' => ['url' => 'https://img.test/h.jpg']],
    ]]]])]);
}

it('imports a video from any kind of link into the chosen category', function (string $link) {
    fakeYoutubeVideo();
    $category = Category::factory()->create();

    $this->post(route('admin.videos.import'), ['youtube_url' => $link, 'category_id' => $category->id])
        ->assertSessionHas('success', 'Imported: Surah Mulk');

    expect(Video::sole())
        ->video_id->toBe('dQw4w9WgXcQ')
        ->slug->toBe('surah-mulk')
        ->long_description->toBe('Recitation')
        ->published_at->toBe('2024-05-06 07:08:09')
        ->category_id->toEqual($category->id);
    Http::assertSentCount(1);
})->with([
    'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
    'https://youtube.com/watch?list=PL1&v=dQw4w9WgXcQ&t=10s',
    'https://youtu.be/dQw4w9WgXcQ?si=abc',
    'https://m.youtube.com/shorts/dQw4w9WgXcQ',
    'youtube.com/live/dQw4w9WgXcQ',
    'dQw4w9WgXcQ',
]);

it('does not duplicate a stored video, only moves it', function () {
    Video::factory()->create(['video_id' => 'dQw4w9WgXcQ']);
    $category = Category::factory()->create();

    $this->post(route('admin.videos.import'), ['youtube_url' => 'dQw4w9WgXcQ', 'category_id' => $category->id])
        ->assertSessionHas('success');

    expect(Video::sole()->category_id)->toEqual($category->id);
});

it('rejects links that are not youtube videos', function (string $link) {
    $this->post(route('admin.videos.import'), ['youtube_url' => $link])->assertSessionHasErrors('youtube_url');

    expect(Video::count())->toBe(0);
})->with(['https://vimeo.com/123456789', 'https://www.youtube.com/playlist?list=PL1', 'https://evil.test/watch?v=dQw4w9WgXcQ']);

it('reports a video youtube cannot show and reopens the modal', function () {
    Http::fake(['*/videos*' => Http::response(['items' => []])]);

    $this->followingRedirects()
        ->from(route('admin.videos.index'))
        ->post(route('admin.videos.import'), ['youtube_url' => 'dQw4w9WgXcQ'])
        ->assertSee("modal('show')", false)
        ->assertSee('private or no longer available');

    expect(Video::count())->toBe(0);
});
