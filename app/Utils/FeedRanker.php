<?php

namespace App\Utils;

use App\Models\Video;
use App\Models\VideoReaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Orders the home feed for one viewer.
 *
 * Unwatched videos come first: three in four lean towards the playlists,
 * titles, categories and channels of what the viewer watches and likes, the
 * longer watched the more, and the fourth is
 * picked regardless, so the feed does not narrow to one thing. Videos shown
 * lately sink, watched ones go to the end, and disliked ones are left out.
 * The seed makes one order per refresh, which its later pages share.
 */
class FeedRanker
{
    /** How many of the latest watched videos say what the viewer is into now. */
    private const RECENT_WATCHES = 50;

    private const LIKE_WEIGHT = 3;

    private const REMEMBERED_SHOWN = 200;

    /**
     * Video ids in the order to show them.
     *
     * @param  Builder<Video>  $candidates
     * @param  list<string>  $viewerKeys
     * @return list<int>
     */
    public function order(Builder $candidates, array $viewerKeys, int $seed, string $filter = ''): array
    {
        $viewer = $viewerKeys[0] ?? 'nobody';

        return Cache::remember(
            "feed:{$viewer}:{$seed}:{$filter}",
            now()->addHour(),
            fn () => $this->rank($candidates, $viewerKeys, $seed),
        );
    }

    /**
     * Note that the viewer has had these videos in front of them.
     *
     * @param  list<string>  $viewerKeys
     * @param  list<int>  $videoIds
     */
    public function markShown(array $viewerKeys, array $videoIds): void
    {
        if (! $viewerKeys) {
            return;
        }

        $key = "feed-shown:{$viewerKeys[0]}";
        $shown = array_unique([...Cache::get($key, []), ...$videoIds]);

        Cache::put($key, array_slice($shown, -self::REMEMBERED_SHOWN), now()->addHours(6));
    }

    /**
     * Videos to offer next to this one, the closest first: a like title, a
     * shared playlist, then what the viewer is into. Watched ones drop down.
     *
     * @param  list<string>  $viewerKeys
     * @param  Builder<Video>  $candidates  what may be offered
     * @return list<int>
     */
    public function related(Video $current, array $viewerKeys, Builder $candidates, int $limit = 20): array
    {
        $catalogue = $this->catalogue($candidates);
        $viewer = $this->viewer($viewerKeys, $catalogue);
        $alike = $catalogue['titles']->to([$current->id => 1]);
        $currentPlaylists = $catalogue['playlists']->get($current->id, []);

        $scores = [];
        foreach ($catalogue['videos'] as $id => $video) {
            if ($id === $current->id || $viewer['disliked']->has($id)) {
                continue;
            }

            $scores[$id] = ($alike[$id] ?? 0)
                + (array_intersect($currentPlaylists, $catalogue['playlists']->get($id, [])) ? 0.8 : 0)
                + ($current->category_id && $video->category_id === $current->category_id ? 0.4 : 0)
                + ($video->youtube_channel_id === $current->youtube_channel_id ? 0.1 : 0)
                + 0.3 * $this->affinity($video, $viewer['interests'], $catalogue)
                - ($viewer['watched']->contains($id) ? 1 : 0);
        }

        arsort($scores);

        return array_slice(array_keys($scores), 0, $limit);
    }

    /**
     * @param  Builder<Video>  $candidates
     * @param  list<string>  $viewerKeys
     * @return list<int>
     */
    private function rank(Builder $candidates, array $viewerKeys, int $seed): array
    {
        $catalogue = $this->catalogue($candidates);
        ['watched' => $watched, 'disliked' => $isDisliked, 'interests' => $interests] = $this->viewer($viewerKeys, $catalogue);
        $videos = $catalogue['videos'];
        $isWatched = $watched->flip();
        $isShown = array_flip($viewerKeys ? Cache::get("feed-shown:{$viewerKeys[0]}", []) : []);

        $interesting = [];
        $any = [];
        foreach ($videos as $id => $video) {
            if ($isWatched->has($id) || $isDisliked->has($id)) {
                continue;
            }

            $penalty = isset($isShown[$id]) ? 2 : 0;
            $ageInDays = $video->published_at ? abs(now()->diffInDays(Carbon::parse($video->published_at))) : 3650;

            $interesting[$id] = $this->random($seed, $id) + 1.5 * $this->affinity($video, $interests, $catalogue) + 0.3 * exp(-$ageInDays / 180) - $penalty;
            $any[$id] = $this->random($seed + 1, $id) - $penalty;
        }

        $seenBefore = $watched->filter(fn ($id) => $videos->has($id) && ! $isDisliked->has($id));

        return [...$this->mix($interesting, $any), ...$seenBefore->values()->all()];
    }

    /**
     * Everything about the videos that ranking reads, fetched once.
     *
     * @param  Builder<Video>  $candidates  what may be offered; titles and
     *                                      interests are read from all videos
     * @return array{videos: Collection<int, object>, playlists: Collection<int, list<int>>, all: Collection<int, object>, titles: TitleSimilarity}
     */
    private function catalogue(Builder $candidates): array
    {
        $all = DB::table('videos')->get(['id', 'title', 'category_id', 'youtube_channel_id', 'published_at'])->keyBy('id');

        return [
            'all' => $all,
            'videos' => $all->only($candidates->toBase()->pluck('videos.id')->all()),
            'playlists' => DB::table('youtube_play_list_video')->get()->groupBy('video_id')
                ->map(fn (Collection $rows) => $rows->pluck('youtube_play_list_id')->all()),
            'titles' => new TitleSimilarity($all->map(fn (object $video) => $video->title)),
        ];
    }

    /**
     * @param  list<string>  $viewerKeys
     * @param  array<string, mixed>  $catalogue
     * @return array{watched: Collection<int, int>, disliked: Collection<int, int>, interests: array<string, array<int, float>>}
     *                                                                                                                           watched is oldest first; disliked is keyed by video id
     */
    private function viewer(array $viewerKeys, array $catalogue): array
    {
        $history = DB::table('watched_videos')->whereIn('viewer', $viewerKeys)->orderBy('watched_at')
            ->get(['video_id', 'watched_seconds', 'duration_seconds']);
        [$liked, $disliked] = $this->reactions($viewerKeys);

        $weights = [];
        foreach ($history->take(-self::RECENT_WATCHES) as $watch) {
            $weights[$watch->video_id] = max($weights[$watch->video_id] ?? 0, $this->watchWeight($watch));
        }
        foreach ($liked as $id) {
            $weights[$id] = self::LIKE_WEIGHT;
        }
        foreach ($disliked as $id) {
            unset($weights[$id]);
        }

        return [
            'watched' => $history->pluck('video_id')->unique()->values(),
            'disliked' => $disliked->flip(),
            'interests' => [...$this->interests($weights, $catalogue), 'title' => $catalogue['titles']->to($weights)],
        ];
    }

    /**
     * How much one watch says. Leaving at once says little; watching it
     * through, or ten minutes of a long one, says twice as much as a watch of
     * unknown length.
     */
    private function watchWeight(object $watch): float
    {
        if (! $watch->duration_seconds) {
            return 1;
        }

        $share = $watch->watched_seconds / $watch->duration_seconds;

        if ($watch->watched_seconds < 30 && $share < 0.2) {
            return 0.2;
        }

        return 0.5 + 1.5 * min(1, max($share, $watch->watched_seconds / 600));
    }

    /**
     * How well a video suits the viewer, from 0 to 1.
     *
     * @param  array<string, array<int, float>>  $interests
     * @param  array<string, mixed>  $catalogue
     */
    private function affinity(object $video, array $interests, array $catalogue): float
    {
        $playlists = array_map(fn ($playlist) => $interests['playlist'][$playlist] ?? 0, $catalogue['playlists']->get($video->id, []));

        return 0.45 * max([0, ...$playlists])
            + 0.3 * ($interests['title'][$video->id] ?? 0)
            + 0.15 * ($interests['category'][$video->category_id] ?? 0)
            + 0.1 * ($interests['channel'][$video->youtube_channel_id] ?? 0);
    }

    /**
     * Three from the viewer's interests, then one from anywhere, and so on.
     *
     * @param  array<int, float>  $interesting
     * @param  array<int, float>  $any
     * @return list<int>
     */
    private function mix(array $interesting, array $any): array
    {
        arsort($interesting);
        arsort($any);
        $queues = [array_keys($interesting), array_keys($any)];
        $next = [0, 0];
        $mixed = [];

        while (count($mixed) < count($interesting)) {
            $queue = count($mixed) % 4 === 3 ? 1 : 0;
            while (isset($mixed[$queues[$queue][$next[$queue]]])) {
                $next[$queue]++;
            }
            $mixed[$queues[$queue][$next[$queue]]] = true;
        }

        return array_keys($mixed);
    }

    /**
     * How much the viewer is into each playlist, category and channel, from 0 to 1.
     *
     * @param  array<int, float>  $weights  video id => how much it says
     * @param  array<string, mixed>  $catalogue
     * @return array{playlist: array<int, float>, category: array<int, float>, channel: array<int, float>}
     */
    private function interests(array $weights, array $catalogue): array
    {
        $totals = ['playlist' => [], 'category' => [], 'channel' => []];
        foreach ($catalogue['all']->only(array_keys($weights)) as $video) {
            $groups = ['playlist' => $catalogue['playlists']->get($video->id, []), 'category' => [$video->category_id], 'channel' => [$video->youtube_channel_id]];
            foreach ($groups as $kind => $ids) {
                foreach (array_filter($ids) as $groupId) {
                    $totals[$kind][$groupId] = ($totals[$kind][$groupId] ?? 0) + $weights[$video->id];
                }
            }
        }

        // Never divided by less than 1, so a few quick exits stay a weak sign.
        return array_map(
            fn (array $group) => $group ? array_map(fn ($total) => $total / max(1, max($group)), $group) : [],
            $totals,
        );
    }

    /**
     * @param  list<string>  $viewerKeys
     * @return array{Collection<int, int>, Collection<int, int>} liked and disliked video ids
     */
    private function reactions(array $viewerKeys): array
    {
        $userId = str_starts_with($viewerKeys[0] ?? '', 'user:') ? (int) substr($viewerKeys[0], 5) : null;
        $reactions = $userId ? VideoReaction::where('user_id', $userId)->pluck('reaction', 'video_id') : collect();

        return [
            $reactions->filter(fn ($reaction) => $reaction === 'l')->keys(),
            $reactions->filter(fn ($reaction) => $reaction === 'd')->keys(),
        ];
    }

    /**
     * A number from 0 to 1 that depends only on the seed and the video.
     */
    private function random(int $seed, int $id): float
    {
        return hexdec(hash('xxh32', "{$seed}:{$id}")) / 0xFFFFFFFF;
    }
}
