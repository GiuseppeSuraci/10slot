<?php

namespace App\Repositories;

use App\Models\BacktestRun;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BacktestRunRepository
{
    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return BacktestRun::query()
            ->with(['featureSetVersion', 'featureBuildRun', 'improvementEvents'])
            ->latest('started_at')
            ->paginate($perPage);
    }

    public function findOrFail(string $id): BacktestRun
    {
        return BacktestRun::query()
            ->with(['featureSetVersion', 'featureBuildRun', 'windows', 'audits'])
            ->findOrFail($id);
    }

    public function findForAnalysis(string $id): BacktestRun
    {
        return BacktestRun::query()
            ->with(['featureSetVersion', 'featureBuildRun', 'windows', 'predictions', 'audits', 'improvementEvents'])
            ->findOrFail($id);
    }

    public function previousComparableRun(BacktestRun $primaryRun): ?BacktestRun
    {
        return BacktestRun::query()
            ->with(['featureSetVersion', 'featureBuildRun', 'windows', 'improvementEvents'])
            ->where('feature_set_version_id', $primaryRun->feature_set_version_id)
            ->where('window_strategy', $primaryRun->window_strategy)
            ->where('status', 'completed')
            ->where('id', '!=', $primaryRun->id)
            ->where('started_at', '<', $primaryRun->started_at)
            ->latest('started_at')
            ->first();
    }

    public function bestHistoricalComparableRun(BacktestRun $primaryRun): ?BacktestRun
    {
        return BacktestRun::query()
            ->with(['featureSetVersion', 'featureBuildRun', 'windows', 'improvementEvents'])
            ->where('feature_set_version_id', $primaryRun->feature_set_version_id)
            ->where('window_strategy', $primaryRun->window_strategy)
            ->where('status', 'completed')
            ->where('id', '!=', $primaryRun->id)
            ->get()
            ->sortByDesc(static fn (BacktestRun $run) => (float) (($run->aggregate_metrics['avg_hit_rate_top_20'] ?? 0) + ($run->aggregate_metrics['benchmark_avg_delta_top_20'] ?? 0)))
            ->first();
    }

    public function bestHistorical(): ?BacktestRun
    {
        return BacktestRun::query()
            ->with(['featureSetVersion', 'featureBuildRun', 'improvementEvents'])
            ->where('status', 'completed')
            ->get()
            ->sortByDesc(static fn (BacktestRun $run) => (float) (($run->aggregate_metrics['avg_hit_rate_top_20'] ?? 0) + ($run->aggregate_metrics['benchmark_avg_delta_top_20'] ?? 0)))
            ->first();
    }

    public function latest(): ?BacktestRun
    {
        return BacktestRun::query()
            ->with(['featureSetVersion', 'featureBuildRun', 'improvementEvents'])
            ->latest('started_at')
            ->first();
    }

    public function latestWithComparisons(int $limit = 8)
    {
        return BacktestRun::query()
            ->with(['featureSetVersion', 'featureBuildRun', 'improvementEvents'])
            ->latest('started_at')
            ->limit($limit)
            ->get();
    }

    public function count(): int
    {
        return BacktestRun::query()->count();
    }

    /**
     * @return array<string, mixed>
     */
    public function summarizeForDashboard(BacktestRun $run): array
    {
        $latestEvent = $run->improvementEvents->sortByDesc('created_at')->first();

        return [
            'id' => $run->id,
            'feature_set_version_id' => $run->feature_set_version_id,
            'window_strategy' => $run->window_strategy,
            'status' => $run->status,
            'created_at' => $run->created_at?->toIso8601String(),
            'aggregate_metrics' => $run->aggregate_metrics ?? [],
            'classification' => $latestEvent?->event_type,
            'significance' => $latestEvent?->significance,
            'health_flags' => $latestEvent?->summary_json['health_flags'] ?? [],
            'report_url' => url('/api/backtest-runs/'.$run->id.'/report'),
        ];
    }
}
