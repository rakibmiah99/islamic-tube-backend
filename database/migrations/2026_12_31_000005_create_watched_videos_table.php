<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What each viewer has watched, guests included, for recommending the feed.
 * A viewer is "user:{id}" or "device:{id the app made up}".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('watched_videos', function (Blueprint $table) {
            $table->string('viewer', 80);
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->dateTime('watched_at');
            $table->primary(['viewer', 'video_id']);
            $table->index(['viewer', 'watched_at']);
            $table->index('video_id');
        });

        DB::table('user_video_watch_histories')
            ->whereIn('video_id', DB::table('videos')->select('id'))
            ->orderBy('id')
            ->chunk(1000, fn ($rows) => DB::table('watched_videos')->insertOrIgnore($rows->map(fn ($row) => [
                'viewer' => "user:{$row->user_id}",
                'video_id' => $row->video_id,
                'watched_at' => $row->watched_at,
            ])->all()));
    }

    public function down(): void
    {
        Schema::dropIfExists('watched_videos');
    }
};
