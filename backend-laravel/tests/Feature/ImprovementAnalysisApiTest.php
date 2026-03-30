<?php

namespace Tests\Feature;

use App\Enums\ComparisonScopeType;
use App\Models\BacktestRun;
use App\Models\BacktestWindow;
use App\Models\FeatureBuildRun;
use App\Models\FeatureSetVersion;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImprovementAnalysisApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_previous_comparable_run_is_resolved_correctly(): void
    {
        [$previousRun, $currentRun] = $this->createComparableRuns([
            $this->makeRunPreset(0.30, 0.32, 0.25, 0.27, [0.30, 0.34, 0.32]),
            $this->makeRunPreset(0.36, 0.40, 0.31, 0.34, [0.38, 0.41, 0.40]),
        ]);

        $response = $this->postJson('/api/run-comparisons', [
            'primary_run_id' => $currentRun->id,
            'comparison_scope' => ComparisonScopeType::PreviousComparable->value,
        ]);

        $response->assertCreated()
            ->assertJsonPath('secondary_run_id', $previousRun->id);
    }

    public function test_stable_improvement_requires_positive_delta_and_stability(): void
    {
        [, $currentRun] = $this->createComparableRuns([
            $this->makeRunPreset(0.30, 0.34, 0.26, 0.28, [0.31, 0.34, 0.33]),
            $this->makeRunPreset(0.36, 0.42, 0.32, 0.36, [0.40, 0.42, 0.44]),
        ]);

        $comparison = $this->postJson('/api/run-comparisons', [
            'primary_run_id' => $currentRun->id,
            'comparison_scope' => 'previous_comparable',
        ])->assertCreated();

        $comparison->assertJsonPath('comparison_json.classification', 'stable_improvement');
        $this->assertDatabaseHas('run_comparisons', [
            'primary_run_id' => $currentRun->id,
            'comparison_scope' => 'previous_comparable',
        ]);
    }

    public function test_noisy_improvement_detects_high_variance(): void
    {
        [, $currentRun] = $this->createComparableRuns([
            $this->makeRunPreset(0.30, 0.34, 0.26, 0.28, [0.31, 0.33, 0.34]),
            $this->makeRunPreset(0.33, 0.37, 0.27, 0.30, [0.12, 0.58, 0.41]),
        ]);

        $this->postJson('/api/run-comparisons', [
            'primary_run_id' => $currentRun->id,
            'comparison_scope' => 'previous_comparable',
        ])->assertCreated()
            ->assertJsonPath('comparison_json.classification', 'noisy_improvement');
    }

    public function test_regression_detects_negative_delta(): void
    {
        [, $currentRun] = $this->createComparableRuns([
            $this->makeRunPreset(0.36, 0.41, 0.30, 0.34, [0.39, 0.42, 0.42]),
            $this->makeRunPreset(0.28, 0.30, 0.21, 0.23, [0.27, 0.29, 0.31]),
        ]);

        $this->postJson('/api/run-comparisons', [
            'primary_run_id' => $currentRun->id,
            'comparison_scope' => 'previous_comparable',
        ])->assertCreated()
            ->assertJsonPath('comparison_json.classification', 'regression');
    }

    public function test_no_meaningful_change_detects_small_delta(): void
    {
        [, $currentRun] = $this->createComparableRuns([
            $this->makeRunPreset(0.34, 0.37, 0.28, 0.30, [0.35, 0.37, 0.39]),
            $this->makeRunPreset(0.341, 0.372, 0.281, 0.301, [0.36, 0.37, 0.386]),
        ]);

        $this->postJson('/api/run-comparisons', [
            'primary_run_id' => $currentRun->id,
            'comparison_scope' => 'previous_comparable',
        ])->assertCreated()
            ->assertJsonPath('comparison_json.classification', 'no_meaningful_change');
    }

    public function test_dashboard_returns_latest_summary_and_counts(): void
    {
        [, $currentRun] = $this->createComparableRuns([
            $this->makeRunPreset(0.30, 0.34, 0.26, 0.28, [0.31, 0.33, 0.34]),
            $this->makeRunPreset(0.36, 0.42, 0.32, 0.36, [0.40, 0.42, 0.44]),
        ]);

        $this->getJson('/api/backtest-runs/'.$currentRun->id.'/report')->assertOk();

        $this->getJson('/api/improvement-dashboard')
            ->assertOk()
            ->assertJsonPath('total_backtest_runs', 2)
            ->assertJsonStructure([
                'latest_run_summary',
                'best_historical_run_summary',
                'classification_counts',
                'trend_last_runs',
                'latest_health_flags',
            ]);

        $this->getJson('/api/improvement-events')
            ->assertOk()
            ->assertJsonPath('total', 1);
    }

    public function test_missing_comparable_baseline_is_classified_safely(): void
    {
        [$onlyRun] = $this->createComparableRuns([
            $this->makeRunPreset(0.36, 0.42, 0.32, 0.36, [0.40, 0.42, 0.44]),
            $this->makeRunPreset(0.36, 0.42, 0.32, 0.36, [0.40, 0.42, 0.44]),
        ]);

        BacktestRun::query()->where('id', '!=', $onlyRun->id)->delete();

        $this->postJson('/api/run-comparisons', [
            'primary_run_id' => $onlyRun->id,
            'comparison_scope' => 'previous_comparable',
        ])->assertCreated()
            ->assertJsonPath('comparison_json.classification', 'no_meaningful_change')
            ->assertJsonPath('comparison_json.significance', 'low');
    }

    public function test_report_is_generated_and_saved(): void
    {
        [, $currentRun] = $this->createComparableRuns([
            $this->makeRunPreset(0.30, 0.34, 0.26, 0.28, [0.31, 0.33, 0.34]),
            $this->makeRunPreset(0.36, 0.42, 0.32, 0.36, [0.40, 0.42, 0.44]),
        ]);

        $response = $this->getJson('/api/backtest-runs/'.$currentRun->id.'/report')
            ->assertOk()
            ->assertJsonPath('run_type', 'backtest');

        $reportId = $response->json('id');

        $this->assertDatabaseHas('run_reports', [
            'id' => $reportId,
            'run_id' => $currentRun->id,
        ]);
        $this->assertDatabaseHas('improvement_events', [
            'current_run_id' => $currentRun->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'improvement.analysis.generated',
            'entity_id' => $currentRun->id,
        ]);

        $this->getJson('/api/run-reports')
            ->assertOk()
            ->assertJsonPath('total', 1);

        $this->getJson('/api/run-reports/'.$reportId)
            ->assertOk()
            ->assertJsonPath('id', $reportId);
    }

    /**
     * @param  array<int, array<string, mixed>>  $presets
     * @return array{0:BacktestRun,1:BacktestRun}
     */
    private function createComparableRuns(array $presets): array
    {
        $featureSet = FeatureSetVersion::query()->create([
            'code' => 'feature-set-'.$this->fakerId('fs'),
            'name' => 'Feature Set',
            'version' => 'v1',
            'status' => 'active',
            'lookback_config' => [],
            'feature_schema' => ['feature_names' => [], 'target_names' => []],
            'build_params' => [],
            'point_in_time_safe' => true,
        ]);

        $featureBuildRun = FeatureBuildRun::query()->create([
            'feature_set_version_id' => $featureSet->id,
            'started_at' => now()->subHour(),
            'finished_at' => now()->subHour(),
            'status' => 'completed',
            'total_draws_processed' => 10,
            'total_rows_generated' => 900,
            'contract_version' => 'v1',
        ]);

        $runs = [];
        foreach ($presets as $index => $preset) {
            $startedAt = CarbonImmutable::parse('2026-03-29 10:00:00+01:00')->addHour($index);
            $run = BacktestRun::query()->create([
                'feature_set_version_id' => $featureSet->id,
                'feature_build_run_id' => $featureBuildRun->id,
                'run_scope' => 'full_feature_build',
                'window_strategy' => 'expanding',
                'config' => ['model_config' => ['algorithm' => 'logistic_regression']],
                'status' => 'completed',
                'aggregate_metrics' => [
                    'total_windows' => 3,
                    'total_predictions' => 270,
                    'avg_hit_rate_top_10' => $preset['avg_hit_rate_top_10'],
                    'avg_hit_rate_top_20' => $preset['avg_hit_rate_top_20'],
                    'avg_precision_top_10' => $preset['avg_precision_top_10'],
                    'avg_precision_top_20' => $preset['avg_precision_top_20'],
                    'benchmark_avg_delta_top_10' => $preset['benchmark_avg_delta_top_10'],
                    'benchmark_avg_delta_top_20' => $preset['benchmark_avg_delta_top_20'],
                ],
                'benchmark_comparison' => [
                    'random_baseline' => ['avg_top_20_hit_rate' => 0.20],
                    'frequency_baseline' => ['avg_top_20_hit_rate' => 0.28],
                    'delay_baseline' => ['avg_top_20_hit_rate' => 0.24],
                ],
                'started_at' => $startedAt,
                'finished_at' => $startedAt->addMinute(),
                'created_at' => $startedAt,
                'updated_at' => $startedAt->addMinute(),
            ]);

            foreach ($preset['window_rates'] as $windowIndex => $windowRate) {
                BacktestWindow::query()->create([
                    'backtest_run_id' => $run->id,
                    'window_index' => $windowIndex + 1,
                    'train_start_ts' => $startedAt->subHours(5),
                    'train_end_ts' => $startedAt->subMinutes(5),
                    'test_start_ts' => $startedAt,
                    'test_end_ts' => $startedAt,
                    'train_draw_count' => 50,
                    'test_draw_count' => 1,
                    'metrics' => [
                        'hit_rate_top_20' => $windowRate,
                        'benchmark_delta_top_20' => $windowRate - 0.28,
                    ],
                    'benchmark_metrics' => [
                        'frequency_baseline' => ['metrics' => ['top_20_hit_rate' => 0.28]],
                    ],
                    'created_at' => $startedAt,
                    'updated_at' => $startedAt,
                ]);
            }

            $runs[] = $run->refresh();
        }

        return [$runs[0], $runs[1]];
    }

    /**
     * @param  array<float>  $windowRates
     * @return array<string, mixed>
     */
    private function makeRunPreset(float $avgTop10, float $avgTop20, float $precisionTop10, float $precisionTop20, array $windowRates): array
    {
        return [
            'avg_hit_rate_top_10' => $avgTop10,
            'avg_hit_rate_top_20' => $avgTop20,
            'avg_precision_top_10' => $precisionTop10,
            'avg_precision_top_20' => $precisionTop20,
            'benchmark_avg_delta_top_10' => $avgTop10 - 0.20,
            'benchmark_avg_delta_top_20' => $avgTop20 - 0.28,
            'window_rates' => $windowRates,
        ];
    }

    private function fakerId(string $prefix): string
    {
        return $prefix.'-'.substr((string) \Illuminate\Support\Str::uuid(), 0, 8);
    }
}
