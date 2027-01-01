<?php

namespace App\Utils;

use App\Models\Video;
use App\Models\YoutubeChannel;
use App\Models\YoutubePlayList;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Reads the YouTube Data API and stores playlists and videos.
 * Failures are thrown as RuntimeException, so nothing half-read gets marked as finished.
 */
class YoutubeImporter
{
    private const FALLBACK_THUMBNAIL = 'http://admin.programmingwithrakib.com/files/675834a784299.png';

    /**
     * Find a channel by its ID (UC...) or handle (@name).
     *
     * @return array{channel_id: string, name: string}
     */
    public function findChannel(string $idOrHandle): array
    {
        $filter = str_starts_with($idOrHandle, '@') ? 'forHandle' : 'id';
        $channel = $this->request('channels', [$filter => $idOrHandle, 'part' => 'snippet'])['items'][0] ?? null;

        if (! $channel) {
            throw new RuntimeException('No YouTube channel found for "'.$idOrHandle.'".');
        }

        return ['channel_id' => $channel['id'], 'name' => $channel['snippet']['title']];
    }

    /**
     * Store how the channel currently looks on YouTube.
     */
    public function refreshChannel(YoutubeChannel $channel): void
    {
        $item = $this->request('channels', ['id' => $channel->channel_id, 'part' => 'snippet,brandingSettings'])['items'][0] ?? null;

        if (! $item) {
            throw new RuntimeException('YouTube no longer has this channel.');
        }

        $banner = $item['brandingSettings']['image']['bannerExternalUrl'] ?? null;

        $channel->update([
            'name' => $item['snippet']['title'],
            'description' => $item['snippet']['description'] ?? null,
            'thumbnail' => $item['snippet']['thumbnails']['medium']['url'] ?? null,
            // The bare address serves a small image; this asks for a wide one.
            'banner' => $banner ? $banner.'=w1280' : null,
        ]);
    }

    /**
     * What YouTube currently says about one video, or null when it is gone or private.
     *
     * @return array<string, string|null>|null
     */
    public function videoDetails(string $videoId): ?array
    {
        $snippet = $this->videoSnippet($videoId);

        if (! $snippet) {
            return null;
        }

        return array_filter([
            'title' => $snippet['title'],
            'long_description' => $snippet['description'] ?? null,
        ]) + [
            'thumbnail' => $snippet['thumbnails']['maxres']['url'] ?? $snippet['thumbnails']['high']['url'] ?? self::FALLBACK_THUMBNAIL,
            'thumbnail_md' => $snippet['thumbnails']['standard']['url'] ?? null,
            'thumbnail_sm' => $snippet['thumbnails']['medium']['url'] ?? null,
        ];
    }

    /**
     * Store every playlist of a channel and return how many were new.
     */
    public function importPlaylists(YoutubeChannel $channel): int
    {
        $added = 0;
        $pageToken = null;

        do {
            $result = $this->request('playlists', [
                'channelId' => $channel->channel_id,
                'part' => 'snippet',
                'maxResults' => 50,
                'pageToken' => $pageToken,
            ]);

            foreach ($result['items'] ?? [] as $item) {
                $playlist = YoutubePlayList::firstOrNew(
                    ['playlist_id' => $item['id']],
                    ['youtube_channel_id' => $channel->id],
                );
                $added += (int) ! $playlist->exists;

                // Saved on every sync, so renamed playlists and rows stored without a name catch up.
                $playlist->fill(['title' => $item['snippet']['title'] ?? $playlist->title])->save();
            }

            $pageToken = $result['nextPageToken'] ?? null;
        } while ($pageToken);

        $channel->update(['is_finished' => true]);

        return $added;
    }

    /**
     * Store every video of a playlist, filing them under the category when one is given.
     *
     * Videos that are already stored only move if they have no category, or are still
     * in the one this playlist was imported into before.
     *
     * @return array{added: int, categorised: int} new videos, and stored videos given the category
     */
    public function importVideos(YoutubePlayList $playlist, ?int $categoryId = null): array
    {
        $added = 0;
        $categorised = 0;
        $pageToken = null;
        $previousCategoryId = $playlist->category_id;

        // Saved first, so a retry after a half finished import knows where the videos went.
        if ($categoryId) {
            $playlist->update(['category_id' => $categoryId]);
        }

        do {
            $page = $this->playlistItems($playlist->playlist_id, $pageToken);

            foreach ($page['videos'] as $video) {
                $stored = Video::where(['provider' => 'youtube', 'video_id' => $video['video_id']]);
                $storedIds = $stored->clone()->pluck('id');

                if ($storedIds->isNotEmpty()) {
                    $playlist->videos()->syncWithoutDetaching($storedIds);
                    $stored->clone()->whereNull('youtube_channel_id')->update(['youtube_channel_id' => $playlist->youtube_channel_id]);

                    if ($categoryId) {
                        $categorised += $stored
                            ->where(fn ($query) => $query->whereNull('category_id')
                                ->when($previousCategoryId, fn ($query) => $query->orWhere('category_id', $previousCategoryId)))
                            ->where(fn ($query) => $query->whereNull('category_id')->orWhere('category_id', '!=', $categoryId))
                            ->update(['category_id' => $categoryId]);
                    }

                    continue;
                }

                $slug = $this->freeSlug($video['title'], $video['video_id']);

                $id = Video::insertGetId([...$video, 'youtube_channel_id' => $playlist->youtube_channel_id, 'slug' => $slug, 'category_id' => $categoryId, 'created_at' => now(), 'updated_at' => now()]);
                $playlist->videos()->attach($id);
                $added++;
            }

            $pageToken = $page['next_page_token'];
        } while ($pageToken);

        $playlist->update(['is_finished' => true]);

        return ['added' => $added, 'categorised' => $categorised];
    }

    /**
     * Store a single video. One that is already stored only takes the category, when one is given.
     *
     * @return array{video: Video, created: bool}
     */
    public function importVideo(string $videoId, ?int $categoryId = null): array
    {
        $video = Video::where(['provider' => 'youtube', 'video_id' => $videoId])->first();

        if ($video) {
            if ($categoryId) {
                $video->forceFill(['category_id' => $categoryId])->save();
            }

            return ['video' => $video, 'created' => false];
        }

        $details = $this->videoDetails($videoId);

        if (! $details) {
            throw new RuntimeException('This video is private or no longer available on YouTube.');
        }

        $video = new Video;
        $video->forceFill([
            ...$details,
            'slug' => $this->freeSlug($details['title'], $videoId),
            'video_id' => $videoId,
            'provider' => 'youtube',
            'published_at' => date('Y-m-d H:i:s', strtotime($this->videoSnippet($videoId)['publishedAt'])),
            'category_id' => $categoryId,
            // Never null here: that would match a channel made in the admin panel.
            'youtube_channel_id' => YoutubeChannel::where('channel_id', $this->videoSnippet($videoId)['channelId'] ?? '')->value('id'),
        ])->save();

        return ['video' => $video, 'created' => true];
    }

    /**
     * One page of the public videos in a playlist.
     *
     * @return array{videos: list<array<string, string|null>>, next_page_token: string|null}
     */
    public function playlistItems(string $playlistId, ?string $pageToken = null): array
    {
        $result = $this->request('playlistItems', [
            'playlistId' => $playlistId,
            'maxResults' => 50,
            'part' => 'snippet',
            'pageToken' => $pageToken,
        ]);

        $videos = collect($result['items'] ?? [])
            ->pluck('snippet')
            ->reject(fn (array $snippet): bool => in_array($snippet['title'], ['Private video', 'Deleted video'], true))
            ->map(fn (array $snippet): array => [
                'title' => $snippet['title'],
                'video_id' => $snippet['resourceId']['videoId'],
                'published_at' => date('Y-m-d H:i:s', strtotime($snippet['publishedAt'])),
                'thumbnail' => $snippet['thumbnails']['maxres']['url'] ?? $snippet['thumbnails']['high']['url'] ?? self::FALLBACK_THUMBNAIL,
                'thumbnail_md' => $snippet['thumbnails']['standard']['url'] ?? null,
                'thumbnail_sm' => $snippet['thumbnails']['medium']['url'] ?? null,
                'provider' => 'youtube',
            ])
            ->values()
            ->all();

        return ['videos' => $videos, 'next_page_token' => $result['nextPageToken'] ?? null];
    }

    /** @var array<string, array<string, mixed>|null> */
    private array $snippets = [];

    /**
     * @return array<string, mixed>|null
     */
    private function videoSnippet(string $videoId): ?array
    {
        return $this->snippets[$videoId] ??= $this->request('videos', ['id' => $videoId, 'part' => 'snippet'])['items'][0]['snippet'] ?? null;
    }

    /**
     * Different videos can share a title, and some titles produce no slug at all.
     */
    private function freeSlug(string $title, string $videoId): string
    {
        $slug = Str::slug($title) ?: Str::lower($videoId);

        return Video::where('slug', $slug)->exists() ? $slug.'-'.Str::lower($videoId) : $slug;
    }

    /**
     * @param  array<string, string|int|null>  $query
     * @return array<string, mixed>
     */
    private function request(string $resource, array $query): array
    {
        $key = config('services.youtube.key');

        if (! $key) {
            throw new RuntimeException('YOUTUBE_API_KEY is not set in .env.');
        }

        try {
            $response = Http::get("https://www.googleapis.com/youtube/v3/{$resource}", [...array_filter($query), 'key' => $key]);
        } catch (ConnectionException) {
            // The original message contains the request URL, which includes the API key.
            throw new RuntimeException('Could not connect to YouTube.');
        }

        if (! $response->successful()) {
            throw new RuntimeException('YouTube error: '.strip_tags((string) $response->json('error.message', 'HTTP '.$response->status())));
        }

        return $response->json();
    }
}
