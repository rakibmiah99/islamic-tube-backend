<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class YoutubePlayList extends Model
{
    protected $guarded = [];

    /**
     * Videos that were imported from this playlist.
     */
    public function videos(): BelongsToMany
    {
        return $this->belongsToMany(Video::class, 'youtube_play_list_video');
    }
}
