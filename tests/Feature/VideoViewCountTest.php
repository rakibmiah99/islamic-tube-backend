<?php

use App\Models\User;
use App\Models\UserVideoWatchHistory;
use App\Models\Video;
use App\Models\VideoWatchCount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->video = Video::factory()->create(['slug' => 'surah-mulk']);
});

function viewFrom(string $ip)
{
    return test()->withServerVariables(['REMOTE_ADDR' => $ip])->postJson('/api/video/surah-mulk/view')->assertOk();
}

it('counts a viewer once a day', function () {
    viewFrom('10.0.0.1');
    viewFrom('10.0.0.1');
    viewFrom('10.0.0.2');

    expect($this->video->refresh()->views_count)->toBe(2);

    $this->travel(1)->days();
    viewFrom('10.0.0.1');

    expect($this->video->refresh()->views_count)->toBe(3)
        ->and(VideoWatchCount::count())->toBe(3);
});

it('tells logged in users apart on one network, and keeps their history', function () {
    foreach (User::factory()->count(2)->create() as $user) {
        Sanctum::actingAs($user);
        viewFrom('10.0.0.1');
        viewFrom('10.0.0.1');
    }

    expect($this->video->refresh()->views_count)->toBe(2)
        ->and(UserVideoWatchHistory::count())->toBe(2);
});

it('shows the total in the feed', function () {
    viewFrom('10.0.0.1');

    $this->getJson('/api/feed')->assertJsonPath('figure.data.0.watch_count', 1);
});

it('counts nothing for a hidden video', function () {
    $this->video->forceFill(['is_hidden' => true])->save();

    $this->postJson('/api/video/surah-mulk/view')->assertNotFound();

    expect(VideoWatchCount::count())->toBe(0);
});
