<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('youtube_play_list_video', function (Blueprint $table) {
            $table->foreignId('youtube_play_list_id')->constrained('youtube_play_lists')->cascadeOnDelete();
            $table->foreignId('video_id')->constrained('videos')->cascadeOnDelete();
            $table->primary(['youtube_play_list_id', 'video_id']);
            $table->index('video_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youtube_play_list_video');
    }
};
