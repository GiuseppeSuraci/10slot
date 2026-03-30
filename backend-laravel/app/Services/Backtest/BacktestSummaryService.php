<?php

namespace App\Services\Backtest;

use App\Models\BacktestRun;

class BacktestSummaryService
{
    /**
     * @return array<string, mixed>
     */
    public function summarize(BacktestRun $run): array
    {
        return [
            'id' => $run->id,
            'status' => $run->status,
            'window_strategy' => $run->window_strategy,
            'windows_count' => $run->windows()->count(),
            'predictions_count' => $run->predictions()->count(),
            'aggregate_metrics' => $run->aggregate_metrics,
            'benchmark_comparison' => $run->benchmark_comparison,
        ];
    }
}
