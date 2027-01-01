<?php

use App\Http\Controllers\AlQuranController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\InterestController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\QuranController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\UserPlayListController;
use App\Http\Controllers\VideoController;
use Illuminate\Support\Facades\Route;

Route::get('/videos', [VideoController::class, 'allVideos'])->name('all-videos');
Route::get('/feed', [VideoController::class, 'feed']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/recent', [VideoController::class, 'recent']);
Route::get('/channels/{channel}', [ChannelController::class, 'show'])->whereNumber('channel');
Route::get('/channels/{channel}/videos', [ChannelController::class, 'videos'])->whereNumber('channel');
Route::get('/channels/{channel}/playlists', [ChannelController::class, 'playlists'])->whereNumber('channel');
Route::get('/playlists/{playlist}/videos', [ChannelController::class, 'playlistVideos'])->whereNumber('playlist');
Route::post('/search/{text}', [VideoController::class, 'search'])->name('search');
Route::get('/video/{slug}', [VideoController::class, 'videoDetail'])->name('video-detail');
Route::get('/video/{slug}/engagement', [VideoController::class, 'engagement']);
Route::post('/video/{slug}/view', [VideoController::class, 'view']);
Route::post('/video/{slug}/progress', [VideoController::class, 'progress']);
Route::get('/video/{slug}/related', [VideoController::class, 'related']);
Route::get('/video/{token}/more-related', [VideoController::class, 'moreRelatedVideos']);
Route::get('/video/{token}/more-comments', [VideoController::class, 'loadMoreComment']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/video/{slug}/comment', [VideoController::class, 'comment']);
    Route::post('/video/{slug}/comment/{id}/update', [VideoController::class, 'updateComment'])->whereNumber('id');
    Route::post('/video/{slug}/comment/{id}/delete', [VideoController::class, 'deleteComment'])->whereNumber('id');
    Route::post('/video/{slug}/like', [VideoController::class, 'like']);
    Route::post('/video/{slug}/dislike', [VideoController::class, 'dislike']);

    Route::prefix('user')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/subscriptions', [SubscriptionController::class, 'index']);
        Route::get('/subscriptions/videos', [SubscriptionController::class, 'videos']);
        Route::post('/channels/{channel}/subscribe', [SubscriptionController::class, 'store'])->whereNumber('channel');
        Route::post('/channels/{channel}/unsubscribe', [SubscriptionController::class, 'destroy'])->whereNumber('channel');
        Route::get('/interests', [InterestController::class, 'show']);
        Route::post('/interests', [InterestController::class, 'update']);

        Route::get('/library/playlists/{id}', [LibraryController::class, 'playlist'])->whereNumber('id');
        Route::post('/library/playlists/{id}/remove/{slug}', [LibraryController::class, 'removeFromPlaylist'])->whereNumber('id');
        Route::get('/library/{list}', [LibraryController::class, 'index'])->whereIn('list', ['history', 'liked', 'saved', 'disliked']);

        Route::get('/playlist', [UserPlayListController::class, 'get']);
        Route::post('/playlist/create', [UserPlayListController::class, 'create']);
        Route::post('/playlist/{id}/delete', [UserPlayListController::class, 'delete'])->whereNumber('id');
        Route::post('/playlist/{id}/update', [UserPlayListController::class, 'update'])->whereNumber('id');
        Route::post('/playlist/{id}/get-video', [UserPlayListController::class, 'getVideos'])->whereNumber('id');

        Route::post('/playlist/add-video', [UserPlayListController::class, 'addVideoInPlayList']);
    });
});

Route::prefix('user')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1,register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1,login');
    Route::post('/password/forgot', [PasswordResetController::class, 'sendCode'])->middleware('throttle:5,1,password-forgot');
    Route::post('/password/reset', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1,password-reset');
    Route::post('/by-token/{token}', [AuthController::class, 'getUserByToken']);
});

// for testing
Route::prefix('/al-quran')->group(function () {
    Route::get('/audio', [AlQuranController::class, 'audio']);
    Route::get('/bangla', [AlQuranController::class, 'bangla']);
    Route::get('/english', [AlQuranController::class, 'english']);
    Route::get('/edition', [AlQuranController::class, 'index']);
    Route::get('/surah', [AlQuranController::class, 'getAllSurah']);
    Route::get('/surah/{surah_number}/ayahs', [AlQuranController::class, 'getSurahAyahs']);
});

Route::prefix('quran')->group(function () {
    Route::get('/surah', [QuranController::class, 'getSurahs']);
    Route::get('/surah/{id}/details', [QuranController::class, 'surahDetails'])->whereNumber('id');

    Route::get('/juz', [QuranController::class, 'getJuzs']);
    Route::get('/juz/{number}', [QuranController::class, 'juzAyahs'])->whereNumber('number');
    Route::get('/page/{number}', [QuranController::class, 'pageAyahs'])->whereNumber('number');
});
