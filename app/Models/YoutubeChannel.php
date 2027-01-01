<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A channel. One without a "channel_id" was made in the admin panel; the rest
 * mirror a YouTube channel.
 */
class YoutubeChannel extends Model
{
    protected $guarded = [];

    public function isCustom(): bool
    {
        return $this->channel_id === null;
    }

    public function scopeFromYoutube(Builder $query): void
    {
        $query->whereNotNull('channel_id');
    }

    /**
     * @return HasMany<Video, $this>
     */
    public function videos(): HasMany
    {
        return $this->hasMany(Video::class, 'youtube_channel_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function subscribers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'channel_subscriptions');
    }
}
