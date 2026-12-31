<?php

namespace App\Utils;

/**
 * How alike video titles are, by the words they share. A word found in few
 * titles says more than one found in most, so common words need no list.
 */
class TitleSimilarity
{
    /** @var array<int, list<string>> */
    private array $words = [];

    /** @var array<string, float> */
    private array $rarity = [];

    /**
     * @param  iterable<int, string>  $titles  by video id
     */
    public function __construct(iterable $titles)
    {
        $counts = [];
        foreach ($titles as $id => $title) {
            $this->words[$id] = $this->split($title);
            foreach ($this->words[$id] as $word) {
                $counts[$word] = ($counts[$word] ?? 0) + 1;
            }
        }

        foreach ($counts as $word => $count) {
            $this->rarity[$word] = log(count($this->words) / $count);
        }
    }

    /**
     * How close every title is to the given videos, from 0 to 1 for the closest.
     *
     * @param  array<int, float>  $weights  video id => how much it matters
     * @return array<int, float>
     */
    public function to(array $weights): array
    {
        $profile = [];
        foreach ($weights as $id => $weight) {
            foreach ($this->words[$id] ?? [] as $word) {
                $profile[$word] = ($profile[$word] ?? 0) + $weight * $this->rarity[$word];
            }
        }

        if (! $profile) {
            return [];
        }

        $scores = [];
        foreach ($this->words as $id => $words) {
            // The square root keeps long titles from winning by length alone.
            $scores[$id] = array_sum(array_map(fn (string $word) => $profile[$word] ?? 0, $words)) / sqrt(max(1, count($words)));
        }

        // A video is left out of the scale so that itself does not set it.
        $others = array_diff_key($scores, $weights);
        $highest = $others ? max($others) : 0;

        return $highest > 0 ? array_map(fn (float $score) => min(1, $score / $highest), $scores) : [];
    }

    /**
     * Marks are kept with their letters, or Bangla words would fall apart.
     *
     * @return list<string>
     */
    private function split(string $title): array
    {
        $words = preg_split('/[^\p{L}\p{M}\p{N}]+/u', mb_strtolower($title), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter($words, fn (string $word) => mb_strlen($word) > 1)));
    }
}
