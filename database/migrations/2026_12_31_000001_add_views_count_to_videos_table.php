<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps each video's view total on the video, so lists need not add it up, and
 * lets a viewer's view be counted only once a day.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->unsignedBigInteger('views_count')->default(0);
        });

        Schema::table('video_watch_counts', function (Blueprint $table) {
            $table->string('viewer')->nullable()->after('video_id');
        });

        DB::table('video_watch_counts')->update(['viewer' => DB::raw('ip')]);
        $this->mergeDuplicates();

        Schema::table('video_watch_counts', function (Blueprint $table) {
            $table->unique(['video_id', 'viewer', 'watch_date']);
        });

        DB::update('update videos set views_count = coalesce((select sum(watch_count) from video_watch_counts where video_watch_counts.video_id = videos.id), 0)');
    }

    public function down(): void
    {
        Schema::table('video_watch_counts', function (Blueprint $table) {
            $table->dropUnique(['video_id', 'viewer', 'watch_date']);
            $table->dropColumn('viewer');
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn('views_count');
        });
    }

    /**
     * Fold rows for the same video, viewer and day into one, keeping the total.
     */
    private function mergeDuplicates(): void
    {
        $duplicates = DB::table('video_watch_counts')
            ->select('video_id', 'viewer', 'watch_date')
            ->selectRaw('min(id) as keep_id, sum(watch_count) as total')
            ->groupBy('video_id', 'viewer', 'watch_date')
            ->havingRaw('count(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            DB::table('video_watch_counts')->where('id', $duplicate->keep_id)->update(['watch_count' => $duplicate->total]);
            DB::table('video_watch_counts')
                ->where('video_id', $duplicate->video_id)
                ->where('viewer', $duplicate->viewer)
                ->where('watch_date', $duplicate->watch_date)
                ->where('id', '!=', $duplicate->keep_id)
                ->delete();
        }
    }
};
