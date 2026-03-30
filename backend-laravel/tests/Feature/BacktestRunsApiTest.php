<?php

namespace Tests\Feature;

use App\Models\DataSource;
use App\Models\Draw;
use App\Models\FeatureBuildRun;
use App\Models\FeatureSetVersion;
use App\Models\FeatureValue;
use Carbon\CarbonImmutable;
use Database\Seeders\BenchmarkSeeder;
use Database\Seeders\DataSourceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BacktestRunsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DataSourceSeeder::class);
        Http::fake(function ($request) {
            if (str_contains($request->url(), '/api/v1/backtest/run')) {
                $payload = $request->data();

                return Http::response([
                    'status' => 'ok',
                    'request_id' => $payload['request_id'] ?? 'backtest-test-request',
                    'payload' => $this->fakeBacktestPayload($payload),
                ], 200);
            }

            return Http::response(['status' => 'ok'], 200);
        });
    }

    public function test_can_create_backtest_run_and_persist_results(): void
    {
        $this->seed(BenchmarkSeeder::class);
        $featureBuildRun = $this->createFeatureDataset();
        $thirdDrawId = Draw::query()->orderBy('local_progressive_index')->skip(2)->value('id');

        $response = $this->postJson('/api/backtest-runs', [
            'feature_build_run_id' => $featureBuildRun->id,
            'backtest_config' => [
                'minimum_train_draws' => 3,
                'test_draws_per_window' => 1,
                'step_draws' => 1,
                'window_strategy' => 'expanding',
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('status', 'completed')
            ->assertJsonPath('aggregate_metrics.total_windows', 2);

        $runId = $response->json('id');

        $this->assertDatabaseHas('backtest_runs', [
            'id' => $runId,
            'status' => 'completed',
        ]);
        $this->assertDatabaseCount('backtest_windows', 2);
        $this->assertDatabaseCount('backtest_predictions', 180);
        $this->assertDatabaseHas('backtest_predictions', [
            'backtest_run_id' => $runId,
            'draw_id' => $thirdDrawId,
            'number' => 1,
            'rank' => 1,
            'is_hit' => true,
            'target_value' => 1,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'backtest.run.completed',
            'entity_id' => $runId,
        ]);
    }

    public function test_backtest_run_fails_for_missing_feature_build_run(): void
    {
        $this->postJson('/api/backtest-runs', [
            'feature_build_run_id' => '00000000-0000-0000-0000-000000000001',
        ])->assertStatus(422);
    }

    public function test_backtest_endpoints_return_data(): void
    {
        $this->seed(BenchmarkSeeder::class);
        $featureBuildRun = $this->createFeatureDataset();

        $runId = $this->postJson('/api/backtest-runs', [
            'feature_build_run_id' => $featureBuildRun->id,
            'backtest_config' => [
                'minimum_train_draws' => 3,
                'test_draws_per_window' => 1,
                'step_draws' => 1,
                'window_strategy' => 'expanding',
            ],
        ])->assertCreated()->json('id');

        $this->getJson('/api/backtest-runs')
            ->assertOk()
            ->assertJsonPath('total', 1);

        $this->getJson('/api/backtest-runs/'.$runId)
            ->assertOk()
            ->assertJsonStructure(['aggregate_metrics', 'benchmark_comparison', 'summary', 'sample_predictions']);

        $this->getJson('/api/backtest-runs/'.$runId.'/windows')
            ->assertOk()
            ->assertJsonPath('total', 2);

        $this->getJson('/api/backtest-runs/'.$runId.'/predictions?number=1')
            ->assertOk()
            ->assertJsonPath('total', 2);
    }

    private function createFeatureDataset(): FeatureBuildRun
    {
        $featureSet = FeatureSetVersion::query()->create([
            'code' => 'tenlotto-5m-feature-v1-default',
            'name' => 'TenLotto 5M Feature Set v1',
            'version' => 'v1',
            'status' => 'active',
            'lookback_config' => ['max_history_window' => 288],
            'feature_schema' => ['feature_names' => ['frequency_last_12', 'frequency_last_24', 'frequency_last_72', 'current_delay'], 'target_names' => ['target_value', 'target_draw_ts', 'target_draw_id']],
            'build_params' => ['dataset_role' => 'training_candidate'],
            'point_in_time_safe' => true,
        ]);

        $featureBuildRun = FeatureBuildRun::query()->create([
            'feature_set_version_id' => $featureSet->id,
            'started_at' => now(),
            'finished_at' => now(),
            'status' => 'completed',
            'total_draws_processed' => 4,
            'total_rows_generated' => 360,
            'contract_version' => 'v1',
            'meta' => ['warnings' => []],
        ]);

        $dataSource = DataSource::query()->firstOrFail();
        foreach (range(0, 3) as $drawOffset) {
            $drawAt = CarbonImmutable::parse('2026-03-29 10:00:00+01:00')->addMinutes($drawOffset * 5);
            $numbers = range(1, 20);
            $draw = Draw::query()->create([
                'data_source_id' => $dataSource->id,
                'draw_ts' => $drawAt,
                'draw_date' => $drawAt->toDateString(),
                'draw_time' => $drawAt->format('H:i:s'),
                'official_progressivo_giornaliero' => $drawOffset + 1,
                'local_progressive_index' => $drawOffset + 1,
                'numbers_json' => $numbers,
                'numbers_sorted_json' => $numbers,
                'overtime_numbers_json' => null,
                'overtime_numbers_count' => null,
                'numbers_count' => 20,
                'special_number' => null,
                'double_special_number' => null,
                'gong_number' => null,
                'is_special_contest' => false,
                'row_checksum' => hash('sha256', 'backtest-draw-'.$drawOffset),
                'source_name' => 'phpunit',
                'source_payload_json' => ['fixture' => true, 'official_progressivo_giornaliero' => $drawOffset + 1],
                'ingest_status' => 'completed',
                'validation_status' => 'valid',
                'is_valid' => true,
            ]);

            foreach (range(1, 90) as $number) {
                FeatureValue::query()->create([
                    'feature_set_version_id' => $featureSet->id,
                    'feature_build_run_id' => $featureBuildRun->id,
                    'draw_id' => $draw->id,
                    'number' => $number,
                    'feature_vector' => [
                        'frequency_last_12' => $number <= 20 ? 5 : 0,
                        'frequency_last_24' => $number <= 20 ? 8 : 1,
                        'frequency_last_72' => $number <= 20 ? 12 : 2,
                        'current_delay' => $number <= 20 ? 0 : 6,
                        'appeared_in_previous_draw' => $number <= 20,
                        'draw_hour' => 10,
                        'draw_minute' => $drawOffset * 5,
                    ],
                    'target_vector' => [
                        'target_value' => $number <= 20 ? 1 : 0,
                        'target_draw_ts' => $drawAt->toIso8601String(),
                        'target_draw_id' => $draw->id,
                    ],
                    'generated_at' => now(),
                    'checksum' => hash('sha256', sprintf('%s-%d', $draw->id, $number)),
                ]);
            }
        }

        return $featureBuildRun->refresh();
    }

    /**
     * @param  array<string, mixed>  $requestEnvelope
     * @return array<string, mixed>
     */
    private function fakeBacktestPayload(array $requestEnvelope): array
    {
        $drawIds = collect($requestEnvelope['payload']['feature_rows'] ?? [])
            ->pluck('draw_id')
            ->unique()
            ->sort()
            ->slice(-2)
            ->values()
            ->all();
        $windows = [];
        foreach ($drawIds as $index => $drawId) {
            $predictions = [];
            foreach (range(1, 90) as $number) {
                $rank = $number;
                $predictions[] = [
                    'draw_id' => $drawId,
                    'draw_ts' => sprintf('2026-03-29T10:%02d:00+01:00', ($drawId - 1) * 5),
                    'number' => $number,
                    'score' => round(1 - ($rank / 100), 8),
                    'rank' => $rank,
                    'in_shortlist' => $rank <= 20,
                    'is_hit' => $rank <= 20,
                    'target_value' => $rank <= 20 ? 1 : 0,
                    'benchmark_score' => round(0.5 - ($rank / 200), 8),
                    'prediction_meta' => [
                        'is_top_10' => $rank <= 10,
                        'is_top_20' => $rank <= 20,
                        'benchmark_scores' => [
                            'frequency_baseline' => round(0.5 - ($rank / 200), 8),
                        ],
                    ],
                ];
            }

            $windows[] = [
                'window_index' => $index + 1,
                'train_start_ts' => '2026-03-29T10:00:00+01:00',
                'train_end_ts' => sprintf('2026-03-29T10:%02d:00+01:00', ($index + 1) * 5),
                'test_start_ts' => sprintf('2026-03-29T10:%02d:00+01:00', ($index + 2) * 5),
                'test_end_ts' => sprintf('2026-03-29T10:%02d:00+01:00', ($index + 2) * 5),
                'train_draw_count' => $index + 2,
                'test_draw_count' => 1,
                'metrics' => [
                    'hit_count_top_10' => 10,
                    'hit_count_top_20' => 20,
                    'hit_rate_top_10' => 0.5,
                    'hit_rate_top_20' => 1.0,
                    'average_rank_of_hits' => 10.5,
                    'precision_top_10' => 1.0,
                    'precision_top_20' => 1.0,
                    'benchmark_delta_top_10' => 0.1,
                    'benchmark_delta_top_20' => 0.2,
                ],
                'benchmark_metrics' => [
                    'random_baseline' => ['metrics' => ['top_10_hit_rate' => 0.1, 'top_20_hit_rate' => 0.2]],
                    'frequency_baseline' => ['metrics' => ['top_10_hit_rate' => 0.4, 'top_20_hit_rate' => 0.8]],
                    'delay_baseline' => ['metrics' => ['top_10_hit_rate' => 0.3, 'top_20_hit_rate' => 0.7]],
                ],
                'predictions' => $predictions,
            ];
        }

        return [
            'status' => 'completed',
            'run_id' => $requestEnvelope['run_id'],
            'feature_set_version' => $requestEnvelope['feature_set_version'],
            'window_strategy' => $requestEnvelope['payload']['backtest_config']['window_strategy'],
            'total_windows' => 2,
            'aggregate_metrics' => [
                'total_windows' => 2,
                'total_predictions' => 180,
                'avg_hit_rate_top_10' => 0.5,
                'avg_hit_rate_top_20' => 1.0,
                'avg_precision_top_10' => 1.0,
                'avg_precision_top_20' => 1.0,
                'avg_rank_of_hits' => 10.5,
                'benchmark_avg_delta_top_10' => 0.1,
                'benchmark_avg_delta_top_20' => 0.2,
                'best_window_top_20' => 1,
                'worst_window_top_20' => 2,
            ],
            'benchmark_comparison' => [
                'frequency_baseline' => ['avg_top_10_hit_rate' => 0.4, 'avg_top_20_hit_rate' => 0.8],
            ],
            'windows' => $windows,
            'warnings' => [],
            'checksum' => hash('sha256', 'backtest-run'),
            'meta' => ['config' => $requestEnvelope['payload']['backtest_config']],
        ];
    }
}
