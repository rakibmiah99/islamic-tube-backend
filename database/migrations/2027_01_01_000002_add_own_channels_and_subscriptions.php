<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Channels made in the admin panel have no YouTube channel behind them, and
 * users can subscribe to any channel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('youtube_channels', function (Blueprint $table) {
            $table->string('channel_id')->nullable()->change();
        });

        Schema::create('channel_subscriptions', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('youtube_channel_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['user_id', 'youtube_channel_id']);
            $table->index('youtube_channel_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('channel_subscriptions');
        DB::table('youtube_channels')->whereNull('channel_id')->delete();

        Schema::table('youtube_channels', function (Blueprint $table) {
            $table->string('channel_id')->nullable(false)->change();
        });
    }
};
