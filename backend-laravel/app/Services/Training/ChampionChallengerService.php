<?php

namespace App\Services\Training;

use App\Models\TrainingRun;
use Illuminate\Support\Collection;

class ChampionChallengerService
{
    public function score(TrainingRun $run): float
    {
        $metrics = $run->metrics ?? [];

        return (float) (
            (($metrics['top_20_hit_rate'] ?? 0) * 0.45)
            + (($metrics['top_10_hit_rate'] ?? 0) * 0.2)
            + (($metrics['benchmark_avg_delta_top_20'] ?? 0) * 0.25)
            - (($metrics['brier_score'] ?? 0) * 0.1)
        );
    }

    /**
     * @param  Collection<int, TrainingRun>  $runs
     */
    public function rank(Collection $runs): array
    {
        $ranked = $runs
            ->map(fn (TrainingRun $run) => [
                'training_run_id' => $run->id,
                'algorithm_family' => $run->algorithm_family,
                'feature_set_version_id' => $run->feature_set_version_id,
                'score' => $this->score($run),
                'metrics' => $run->metrics,
            ])
            ->sortByDesc('score')
            ->values();

        return [
            'champion_training_run_id' => $ranked->first()['training_run_id'] ?? null,
            'ranked_runs' => $ranked->all(),
            'challengers' => $ranked->slice(1)->values()->all(),
        ];
    }
}
