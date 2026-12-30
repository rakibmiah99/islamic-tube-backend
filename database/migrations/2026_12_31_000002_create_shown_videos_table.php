<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One row for each video an IP address has been shown, so the database can
 * leave those out by index. Replaces reading the JSON lists in
 * user_watch_controls, which is left as it was.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shown_videos', function (Blueprint $table) {
            $table->string('ip_address');
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->primary(['ip_address', 'video_id']);
            $table->index('video_id');
        });

        $this->copyShownLists();
    }

    public function down(): void
    {
        Schema::dropIfExists('shown_videos');
    }

    private function copyShownLists(): void
    {
        $videoIds = DB::table('videos')->pluck('id', 'id');

        DB::table('user_watch_controls')->whereNotNull('ip_address')->chunkById(500, function ($lists) use ($videoIds) {
            $rows = [];
            foreach ($lists as $list) {
                foreach ((array) json_decode($list->video_ids) as $videoId) {
                    // Deleted videos are still named in old lists.
                    if ($videoIds->has($videoId)) {
                        $rows["{$list->ip_address}|{$videoId}"] = ['ip_address' => $list->ip_address, 'video_id' => $videoId];
                    }
                }
            }

            foreach (array_chunk(array_values($rows), 1000) as $chunk) {
                DB::table('shown_videos')->insertOrIgnore($chunk);
            }
        });
    }
};
