<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * A video in the app's feed, with what is needed to play it without a second request.
 */
class FeedVideoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'thumbnail' => $this->thumbnail_md ?? $this->thumbnail,
            'provider' => $this->provider,
            'video_id' => $this->video_id,
            'category' => $this->category?->name,
            'channel' => $this->channel?->only('id', 'name', 'thumbnail'),
            'watch_count' => (int) $this->views_count,
            'published_at' => $this->published_at ? Carbon::parse($this->published_at)->toIso8601String() : null,
        ];
    }
}
