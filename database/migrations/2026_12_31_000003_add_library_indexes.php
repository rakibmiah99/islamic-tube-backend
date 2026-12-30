<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets a user's liked videos and watch history be read newest first by index.
 * The existing unique indexes do not start with what these lists filter by.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('video_reactions', function (Blueprint $table) {
            $table->index(['user_id', 'reaction', 'updated_at']);
        });

        Schema::table('user_video_watch_histories', function (Blueprint $table) {
            $table->index(['user_id', 'watched_at']);
        });
    }

    public function down(): void
    {
        Schema::table('video_reactions', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'reaction', 'updated_at']);
        });

        Schema::table('user_video_watch_histories', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'watched_at']);
        });
    }
};
