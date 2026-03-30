<?php

namespace App\Services\Backtest;

use App\DTOs\Backtest\BacktestRunResultData;
use App\Models\BacktestPrediction;
use App\Models\BacktestRun;
use App\Models\BacktestWindow;
use Illuminate\Support\Facades\DB;

class BacktestResultPersistenceService
{
    public function persist(BacktestRun $run, BacktestRunResultData $result): array
    {
        $persistedWindows = [];
        $persistedPredictionCount = 0;

        DB::transaction(function () use ($run, $result, &$persistedWindows, &$persistedPredictionCount): void {
            foreach ($result->windows as $windowResult) {
                $window = BacktestWindow::query()->create([
                    'backtest_run_id' => $run->id,
                    'window_index' => $windowResult->windowIndex,
                    'train_start_ts' => $windowResult->trainStartTs,
                    'train_end_ts' => $windowResult->trainEndTs,
                    'test_start_ts' => $windowResult->testStartTs,
                    'test_end_ts' => $windowResult->testEndTs,
                    'train_draw_count' => $windowResult->trainDrawCount,
                    'test_draw_count' => $windowResult->testDrawCount,
                    'metrics' => $windowResult->metrics,
                    'benchmark_metrics' => $windowResult->benchmarkMetrics,
                ]);

                $persistedWindows[] = $window;

                $rows = [];
                foreach ($windowResult->predictions as $prediction) {
                    $rows[] = [
                        'backtest_run_id' => $run->id,
                        'backtest_window_id' => $window->id,
                        'draw_id' => $prediction['draw_id'],
                        'number' => $prediction['number'],
                        'score' => $prediction['score'],
                        'rank' => $prediction['rank'],
                        'in_shortlist' => $prediction['in_shortlist'],
                        'is_hit' => $prediction['is_hit'],
                        'target_value' => $prediction['target_value'],
                        'benchmark_score' => $prediction['benchmark_score'] ?? null,
                        'prediction_meta' => json_encode($prediction['prediction_meta'] ?? [], JSON_THROW_ON_ERROR),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                foreach (array_chunk($rows, 1000) as $chunk) {
                    BacktestPrediction::query()->upsert(
                        $chunk,
                        ['backtest_run_id', 'draw_id', 'number'],
                        ['backtest_window_id', 'score', 'rank', 'in_shortlist', 'is_hit', 'target_value', 'benchmark_score', 'prediction_meta', 'updated_at'],
                    );
                }

                $persistedPredictionCount += count($rows);
            }
        });

        return [
            'windows' => $persistedWindows,
            'predictions_count' => $persistedPredictionCount,
        ];
    }
}
