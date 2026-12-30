<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What a channel page needs: how the channel looks, and each video's channel on
 * the video itself, so it need not be traced through playlists on every read.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('youtube_channels', function (Blueprint $table) {
            $table->string('thumbnail', 2000)->nullable();
            $table->string('banner', 2000)->nullable();
            $table->text('description')->nullable();
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->foreignId('youtube_channel_id')->nullable()->constrained('youtube_channels')->nullOnDelete();
            $table->index(['youtube_channel_id', 'published_at']);
        });

        DB::update('update videos set youtube_channel_id = (
            select min(youtube_play_lists.youtube_channel_id)
            from youtube_play_list_video
            join youtube_play_lists on youtube_play_lists.id = youtube_play_list_video.youtube_play_list_id
            where youtube_play_list_video.video_id = videos.id
        )');
    }

    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropIndex(['youtube_channel_id', 'published_at']);
            $table->dropConstrainedForeignId('youtube_channel_id');
        });

        Schema::table('youtube_channels', function (Blueprint $table) {
            $table->dropColumn(['thumbnail', 'banner', 'description']);
        });
    }
};
