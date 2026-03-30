<?php

namespace App\Services\Draws;

use App\Models\Draw;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class DrawAnalyticsService
{
    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $draws = Draw::query()
            ->where('is_valid', true)
            ->orderBy('draw_ts')
            ->get(['id', 'draw_ts', 'numbers_json']);

        $allFrequencies = array_fill(1, 90, 0);
        $recentFrequencies = array_fill(1, 90, 0);
        $lastSeenIndex = array_fill(1, 90, null);
        $pairCounts = [];
        $recentWindow = $draws->take(-72)->values();

        foreach ($draws as $index => $draw) {
            $numbers = collect($draw->numbers_json ?? [])->map(fn ($number) => (int) $number)->values();

            foreach ($numbers as $number) {
                $allFrequencies[$number]++;
                $lastSeenIndex[$number] = $index;
            }
        }

        foreach ($recentWindow as $draw) {
            $numbers = collect($draw->numbers_json ?? [])->map(fn ($number) => (int) $number)->sort()->values();

            foreach ($numbers as $number) {
                $recentFrequencies[$number]++;
            }

            $count = $numbers->count();
            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    $key = $numbers[$i].'-'.$numbers[$j];
                    $pairCounts[$key] = ($pairCounts[$key] ?? 0) + 1;
                }
            }
        }

        $mostFrequentAllTime = $this->topNumberStats($allFrequencies, 10, 'desc');
        $mostFrequentRecent = $this->topNumberStats($recentFrequencies, 10, 'desc');
        $mostDelayed = $this->buildDelayStats($draws, $lastSeenIndex);
        $topPairs = $this->topPairStats($pairCounts, 10);
        $candidateCombinations = $this->buildCandidateCombinations(
            $allFrequencies,
            $recentFrequencies,
            $lastSeenIndex,
            $pairCounts,
            $draws->count(),
        );

        return [
            'draws_count' => $draws->count(),
            'analysis_generated_at' => now()->toIso8601String(),
            'window_sizes' => [
                'recent_frequency_draws' => min(72, $draws->count()),
                'pair_frequency_draws' => min(72, $draws->count()),
            ],
            'most_frequent_all_time' => $mostFrequentAllTime,
            'most_frequent_last_72' => $mostFrequentRecent,
            'most_delayed_numbers' => $mostDelayed,
            'top_pairs_last_72' => $topPairs,
            'candidate_combinations' => $candidateCombinations,
        ];
    }

    /**
     * @param  array<int, int>  $frequencies
     * @return array<int, array<string, int>>
     */
    private function topNumberStats(array $frequencies, int $limit, string $direction): array
    {
        $items = collect($frequencies)
            ->map(fn (int $count, int $number) => [
                'number' => $number,
                'count' => $count,
            ]);

        $sorted = $direction === 'asc'
            ? $items->sortBy([['count', 'asc'], ['number', 'asc']])
            : $items->sortBy([['count', 'desc'], ['number', 'asc']]);

        return $sorted->take($limit)->values()->all();
    }

    /**
     * @param  Collection<int, Draw>  $draws
     * @param  array<int, int|null>  $lastSeenIndex
     * @return array<int, array<string, int|string|null>>
     */
    private function buildDelayStats(Collection $draws, array $lastSeenIndex): array
    {
        $lastDraw = $draws->last();
        $lastDrawTs = $lastDraw?->draw_ts?->toIso8601String();
        $totalDraws = $draws->count();

        $items = collect(range(1, 90))
            ->map(function (int $number) use ($lastSeenIndex, $totalDraws, $lastDrawTs): array {
                $index = $lastSeenIndex[$number];
                $delay = $index === null ? $totalDraws : max(0, $totalDraws - $index - 1);

                return [
                    'number' => $number,
                    'current_delay_draws' => $delay,
                    'last_seen_draw_ts' => $index === null ? null : $lastDrawTs,
                ];
            })
            ->sortBy([['current_delay_draws', 'desc'], ['number', 'asc']])
            ->take(10)
            ->values();

        if ($lastDraw === null) {
            return $items->all();
        }

        return $items
            ->map(function (array $item) use ($draws, $lastSeenIndex): array {
                $number = (int) $item['number'];
                $draw = $draws->get($lastSeenIndex[$number] ?? -1);
                $item['last_seen_draw_ts'] = $draw?->draw_ts?->toIso8601String();

                return $item;
            })
            ->all();
    }

    /**
     * @param  array<string, int>  $pairCounts
     * @return array<int, array<string, int|array<int,int>>>
     */
    private function topPairStats(array $pairCounts, int $limit): array
    {
        return collect($pairCounts)
            ->map(function (int $count, string $pair): array {
                [$left, $right] = array_map('intval', explode('-', $pair));

                return [
                    'pair' => [$left, $right],
                    'count' => $count,
                ];
            })
            ->sortBy([['count', 'desc'], ['pair.0', 'asc'], ['pair.1', 'asc']])
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * @param  array<int, int>  $allFrequencies
     * @param  array<int, int>  $recentFrequencies
     * @param  array<int, int|null>  $lastSeenIndex
     * @param  array<string, int>  $pairCounts
     * @return array<int, array<string, mixed>>
     */
    private function buildCandidateCombinations(
        array $allFrequencies,
        array $recentFrequencies,
        array $lastSeenIndex,
        array $pairCounts,
        int $totalDraws,
    ): array {
        $hotFocus = collect($this->topNumberStats($recentFrequencies, 10, 'desc'))
            ->pluck('number')
            ->map(fn ($number) => (int) $number)
            ->sort()
            ->values()
            ->all();

        $delayedRebound = collect(range(1, 90))
            ->map(function (int $number) use ($lastSeenIndex, $totalDraws): array {
                $index = $lastSeenIndex[$number];
                $delay = $index === null ? $totalDraws : max(0, $totalDraws - $index - 1);

                return [
                    'number' => $number,
                    'delay' => $delay,
                ];
            })
            ->sortBy([['delay', 'desc'], ['number', 'asc']])
            ->take(10)
            ->pluck('number')
            ->map(fn ($number) => (int) $number)
            ->sort()
            ->values()
            ->all();

        $pairStrengthByNumber = array_fill(1, 90, 0);
        foreach ($pairCounts as $pair => $count) {
            [$left, $right] = array_map('intval', explode('-', $pair));
            $pairStrengthByNumber[$left] += $count;
            $pairStrengthByNumber[$right] += $count;
        }

        $maxRecent = max($recentFrequencies) ?: 1;
        $maxAllTime = max($allFrequencies) ?: 1;
        $maxDelay = max(array_map(
            fn ($index) => $index === null ? $totalDraws : max(0, $totalDraws - $index - 1),
            $lastSeenIndex
        )) ?: 1;
        $maxPairStrength = max($pairStrengthByNumber) ?: 1;

        $balanced = collect(range(1, 90))
            ->map(function (int $number) use ($recentFrequencies, $allFrequencies, $lastSeenIndex, $pairStrengthByNumber, $totalDraws, $maxRecent, $maxAllTime, $maxDelay, $maxPairStrength): array {
                $index = $lastSeenIndex[$number];
                $delay = $index === null ? $totalDraws : max(0, $totalDraws - $index - 1);
                $score = (
                    (($recentFrequencies[$number] ?? 0) / $maxRecent) * 0.45
                    + (($allFrequencies[$number] ?? 0) / $maxAllTime) * 0.15
                    + ($delay / $maxDelay) * 0.20
                    + (($pairStrengthByNumber[$number] ?? 0) / $maxPairStrength) * 0.20
                );

                return [
                    'number' => $number,
                    'score' => round($score, 4),
                ];
            })
            ->sortBy([['score', 'desc'], ['number', 'asc']])
            ->take(10)
            ->pluck('number')
            ->map(fn ($number) => (int) $number)
            ->sort()
            ->values()
            ->all();

        return [
            [
                'key' => 'hot_focus_10',
                'label' => 'Hot Focus 10',
                'numbers' => $hotFocus,
                'rationale' => 'Top 10 numeri più presenti nelle ultime 72 estrazioni.',
            ],
            [
                'key' => 'delayed_rebound_10',
                'label' => 'Delayed Rebound 10',
                'numbers' => $delayedRebound,
                'rationale' => 'Top 10 numeri più ritardatari sullo storico corrente.',
            ],
            [
                'key' => 'balanced_signal_10',
                'label' => 'Balanced Signal 10',
                'numbers' => $balanced,
                'rationale' => 'Mix interpretabile di hot numbers, ritardo corrente e forza di co-occorrenza recente.',
            ],
        ];
    }
}
