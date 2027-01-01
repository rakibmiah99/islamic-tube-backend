<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ChannelController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\QuranController;
use App\Http\Controllers\Admin\RegisterController;
use App\Http\Controllers\Admin\VideoController;
use App\Http\Controllers\Admin\YoutubeController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [AuthController::class, 'create'])->name('login');
        Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
        Route::get('/register', [RegisterController::class, 'create'])->name('register');
        Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

        Route::prefix('quran')->name('quran.')->controller(QuranController::class)->group(function () {
            Route::post('/import', 'importAll')->name('import');
            Route::get('/surahs', 'surahs')->name('surahs.index');
            Route::get('/surahs/{surah}', 'show')->whereNumber('surah')->name('surahs.show');
            Route::get('/surahs/{surah}/edit', 'editSurah')->whereNumber('surah')->name('surahs.edit');
            Route::put('/surahs/{surah}', 'updateSurah')->whereNumber('surah')->name('surahs.update');
            Route::post('/surahs/{surah}/sync', 'syncSurah')->whereNumber('surah')->name('surahs.sync');
            Route::get('/paras', 'paras')->name('paras');
            Route::get('/ayahs', 'ayahs')->name('ayahs.index');
            Route::get('/ayahs/{ayah}/edit', 'editAyah')->whereNumber('ayah')->name('ayahs.edit');
            Route::put('/ayahs/{ayah}', 'updateAyah')->whereNumber('ayah')->name('ayahs.update');
            Route::get('/ayahs/{ayah}/download', 'downloadAudio')->whereNumber('ayah')->name('ayahs.download');
        });

        Route::get('/videos', [VideoController::class, 'index'])->name('videos.index');
        Route::post('/videos/import', [VideoController::class, 'import'])->name('videos.import');
        Route::patch('/videos/{video}/category', [VideoController::class, 'updateCategory'])->whereNumber('video')->name('videos.category');

        Route::controller(VideoController::class)->prefix('videos/{video}')->whereNumber(['video', 'comment'])->name('videos.')->group(function () {
            Route::get('/edit', 'edit')->name('edit');
            Route::put('/', 'update')->name('update');
            Route::delete('/', 'destroy')->name('destroy');
            Route::post('/sync', 'sync')->name('sync');
            Route::patch('/visibility', 'toggleVisibility')->name('visibility');
            Route::get('/comments', 'comments')->name('comments');
            Route::delete('/comments/{comment}', 'destroyComment')->name('comments.destroy');
        });
        Route::resource('channels', ChannelController::class)->except('show')->whereNumber('channel');
        Route::patch('/videos/channel', [VideoController::class, 'updateChannel'])->name('videos.channel');
        Route::resource('categories', CategoryController::class)->except('show')->whereNumber('category');
        Route::patch('/categories/{category}/parent', [CategoryController::class, 'updateParent'])->whereNumber('category')->name('categories.parent');

        Route::prefix('youtube')->name('youtube.')->controller(YoutubeController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/channels', 'storeChannel')->name('channels.store');
            Route::post('/channels/{channel}/sync', 'syncChannel')->whereNumber('channel')->name('channels.sync');
            Route::delete('/channels/{channel}', 'destroyChannel')->whereNumber('channel')->name('channels.destroy');
            Route::get('/channels/{channel}/playlists', 'showChannel')->whereNumber('channel')->name('channels.playlists');
            Route::post('/channels/{channel}/import-pending', 'importPending')->whereNumber('channel')->name('channels.import-pending');
            Route::get('/playlists/{playlist}', 'showPlaylist')->whereNumber('playlist')->name('playlists.show');
            Route::post('/playlists/{playlist}/import', 'importPlaylist')->whereNumber('playlist')->name('playlists.import');
        });
    });
});
