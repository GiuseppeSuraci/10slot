<?php

namespace App\Services\Backtest;

use App\Enums\BacktestRunStatus;
use App\Models\BacktestRun;
use App\Models\BacktestRunAudit;
use App\Models\FeatureBuildRun;

class BacktestRunService
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function start(FeatureBuildRun $featureBuildRun, string $windowStrategy, array $config): BacktestRun
    {
        $run = BacktestRun::query()->create([
            'feature_set_version_id' => $featureBuildRun->feature_set_version_id,
            'feature_build_run_id' => $featureBuildRun->id,
            'run_scope' => 'full_feature_build',
            'window_strategy' => $windowStrategy,
            'config' => $config,
            'status' => BacktestRunStatus::Running->value,
            'started_at' => now(),
        ]);

        $this->audit($run, 'backtest.started', [
            'feature_build_run_id' => $featureBuildRun->id,
            'window_strategy' => $windowStrategy,
        ]);

        return $run;
    }

    /**
     * @param  array<string, mixed>  $aggregateMetrics
     * @param  array<string, mixed>  $benchmarkComparison
     */
    public function complete(BacktestRun $run, array $aggregateMetrics, array $benchmarkComparison): BacktestRun
    {
        $run->forceFill([
            'status' => BacktestRunStatus::Completed->value,
            'aggregate_metrics' => $aggregateMetrics,
            'benchmark_comparison' => $benchmarkComparison,
            'finished_at' => now(),
        ])->save();

        $this->audit($run, 'backtest.completed', [
            'aggregate_metrics' => $aggregateMetrics,
        ]);

        return $run->refresh();
    }

    public function fail(BacktestRun $run, string $message): BacktestRun
    {
        $run->forceFill([
            'status' => BacktestRunStatus::Failed->value,
            'aggregate_metrics' => ['error' => $message],
            'finished_at' => now(),
        ])->save();

        $this->audit($run, 'backtest.failed', ['error' => $message]);

        return $run->refresh();
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    public function audit(BacktestRun $run, string $action, ?array $payload = null): BacktestRunAudit
    {
        return BacktestRunAudit::query()->create([
            'backtest_run_id' => $run->id,
            'action' => $action,
            'payload_json' => $payload,
        ]);
    }
}
