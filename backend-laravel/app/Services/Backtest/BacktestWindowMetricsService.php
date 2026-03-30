<?php

namespace App\Services\Backtest;

use App\Models\BacktestRun;

class BacktestWindowMetricsService
{
    /**
     * @return array<string, mixed>
     */
    public function samplePredictions(BacktestRun $run, int $limit = 20): array
    {
        return $run->predictions()
            ->orderBy('draw_id')
            ->orderBy('rank')
            ->limit($limit)
            ->get()
            ->toArray();
    }
}
