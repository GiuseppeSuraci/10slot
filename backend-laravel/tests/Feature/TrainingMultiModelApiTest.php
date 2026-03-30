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

class TrainingMultiModelApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DataSourceSeeder::class);
        $this->seed(BenchmarkSeeder::class);

        Http::fake(function ($request) {
            $payload = $request->data();

            if (str_contains($request->url(), '/api/v1/training/compare-runs')) {
                return Http::response([
                    'status' => 'ok',
                    'payload' => [
                        'status' => 'completed',
                        'comparison_scope' => $payload['payload']['comparison_scope'],
                        'comparison' => [
                            'champion_side' => 'primary',
                            'delta_metrics' => ['delta_top_20_hit_rate' => 0.1],
                        ],
                    ],
                ], 200);
            }

            if (str_contains($request->url(), '/api/v1/training/run')) {
                return Http::response([
                    'status' => 'ok',
                    'payload' => $this->fakeTrainingPayload($payload),
                ], 200);
            }

            return Http::response(['status' => 'ok'], 200);
        });
    }

    public function test_multimodel_training_runs_all_requested_algorithms(): void
    {
        $featureBuildRun = $this->createFeatureDataset();

        $response = $this->postJson('/api/training-runs/multimodel', [
            'feature_build_run_id' => $featureBuildRun->id,
            'algorithms' => ['random_forest', 'lightgbm', 'xgboost'],
            'calibration_enabled' => false,
        ]);

        $response->assertCreated()
            ->assertJsonCount(3, 'runs');

        $this->assertDatabaseHas('training_runs', ['algorithm_family' => 'random_forest']);
        $this->assertDatabaseHas('training_runs', ['algorithm_family' => 'lightgbm']);
        $this->assertDatabaseHas('training_runs', ['algorithm_family' => 'xgboost']);
        $this->assertDatabaseHas('model_registry', ['algorithm_family' => 'xgboost']);
        $this->assertDatabaseCount('training_model_rankings', 1);
    }

    public function test_champion_is_selected_by_scope_and_comparison_works(): void
    {
        $featureBuildRun = $this->createFeatureDataset();

        $this->postJson('/api/training-runs/multimodel', [
            'feature_build_run_id' => $featureBuildRun->id,
            'algorithms' => ['logistic_regression', 'xgboost'],
        ])->assertCreated();

        $primary = \App\Models\TrainingRun::query()->where('algorithm_family', 'xgboost')->firstOrFail();

        $comparisonId = $this->postJson('/api/training-comparisons', [
            'primary_training_run_id' => $primary->id,
            'comparison_scope' => 'same_feature_set_multi_model',
        ])->assertCreated()->json('id');

        $this->getJson('/api/training-comparisons/'.$comparisonId)
            ->assertOk()
            ->assertJsonPath('champion_training_run_id', $primary->id);

        $this->getJson('/api/training-rankings')
            ->assertOk()
            ->assertJsonPath('total', 1);
    }

    public function test_calibration_run_is_created(): void
    {
        $featureBuildRun = $this->createFeatureDataset();

        $trainingRunId = $this->postJson('/api/training-runs', [
            'feature_build_run_id' => $featureBuildRun->id,
            'model_config' => ['algorithm_family' => 'logistic_regression'],
        ])->assertCreated()->json('id');

        $calibrationId = $this->postJson('/api/calibration-runs', [
            'training_run_id' => $trainingRunId,
            'calibration_method' => 'sigmoid',
        ])->assertCreated()->json('id');

        $this->getJson('/api/calibration-runs/'.$calibrationId)
            ->assertOk()
            ->assertJsonPath('status', 'completed');
    }

    public function test_same_model_multi_feature_set_comparison_works(): void
    {
        $featureBuildRunV1 = $this->createFeatureDataset('tenlotto-5m-feature-v1-default', 'v1', 0);
        $featureBuildRunV2 = $this->createFeatureDataset('tenlotto-5m-feature-v2-default', 'v2', 60);

        $primaryTrainingRunId = $this->postJson('/api/training-runs', [
            'feature_build_run_id' => $featureBuildRunV2->id,
            'model_config' => ['algorithm_family' => 'xgboost'],
        ])->assertCreated()->json('id');

        $this->postJson('/api/training-runs', [
            'feature_build_run_id' => $featureBuildRunV1->id,
            'model_config' => ['algorithm_family' => 'xgboost'],
        ])->assertCreated();

        $comparisonId = $this->postJson('/api/training-comparisons', [
            'primary_training_run_id' => $primaryTrainingRunId,
            'comparison_scope' => 'same_model_multi_feature_set',
        ])->assertCreated()->json('id');

        $this->getJson('/api/training-comparisons/'.$comparisonId)
            ->assertOk()
            ->assertJsonPath('comparison_scope', 'same_model_multi_feature_set')
            ->assertJsonPath('primary_training_run.algorithm_family', 'xgboost')
            ->assertJsonPath('secondary_training_run.algorithm_family', 'xgboost');
    }

    private function createFeatureDataset(
        string $code = 'tenlotto-5m-feature-v2-default',
        string $version = 'v2',
        int $baseMinuteOffset = 0,
    ): FeatureBuildRun
    {
        $featureSet = FeatureSetVersion::query()->create([
            'code' => $code,
            'name' => 'TenLotto 5M Feature Set '.strtoupper($version),
            'version' => $version,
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
            'total_draws_processed' => 6,
            'total_rows_generated' => 540,
            'contract_version' => 'v1',
            'meta' => ['warnings' => []],
        ]);

        $dataSource = DataSource::query()->firstOrFail();

        foreach (range(0, 5) as $drawOffset) {
            $drawAt = CarbonImmutable::parse('2026-03-29 10:00:00+01:00')
                ->addMinutes($baseMinuteOffset + ($drawOffset * 5));
            $numbers = range(1, 20);
            $draw = Draw::query()->create([
                'data_source_id' => $dataSource->id,
                'draw_ts' => $drawAt,
                'draw_date' => $drawAt->toDateString(),
                'draw_time' => $drawAt->format('H:i:s'),
                'official_progressivo_giornaliero' => $baseMinuteOffset + $drawOffset + 1,
                'local_progressive_index' => $baseMinuteOffset + $drawOffset + 1,
                'numbers_json' => $numbers,
                'numbers_sorted_json' => $numbers,
                'overtime_numbers_json' => null,
                'overtime_numbers_count' => null,
                'numbers_count' => 20,
                'special_number' => null,
                'double_special_number' => null,
                'gong_number' => null,
                'is_special_contest' => false,
                'row_checksum' => hash('sha256', sprintf('draw-%s-%d', $code, $drawOffset)),
                'source_name' => 'phpunit',
                'source_payload_json' => ['fixture' => true, 'official_progressivo_giornaliero' => $baseMinuteOffset + $drawOffset + 1],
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
    private function fakeTrainingPayload(array $requestEnvelope): array
    {
        $algorithm = (string) ($requestEnvelope['payload']['model_config']['algorithm_family'] ?? 'logistic_regression');
        $top20 = match ($algorithm) {
            'xgboost' => 0.92,
            'lightgbm' => 0.88,
            'random_forest' => 0.82,
            default => 0.75,
        };
        $brier = match ($algorithm) {
            'xgboost' => 0.06,
            'lightgbm' => 0.07,
            'random_forest' => 0.09,
            default => 0.11,
        };

        return [
            'status' => 'completed',
            'run_id' => $requestEnvelope['run_id'],
            'feature_set_version' => $requestEnvelope['feature_set_version'],
            'train_rows' => 450,
            'validation_rows' => 90,
            'algorithm' => $algorithm,
            'algorithm_family' => $algorithm,
            'algorithm_name' => $algorithm,
            'algorithm_version' => 'test-1.0',
            'training_mode' => 'single_model',
            'calibration_enabled' => (bool) ($requestEnvelope['payload']['model_config']['calibration_enabled'] ?? false),
            'calibration_method' => $requestEnvelope['payload']['model_config']['calibration_method'] ?? null,
            'metrics' => [
                'precision' => 0.8,
                'recall' => 0.78,
                'f1' => 0.79,
                'accuracy' => 0.85,
                'brier_score' => $brier,
                'top_10_hit_rate' => $top20 - 0.2,
                'top_20_hit_rate' => $top20,
                'average_rank_of_hits' => 9.2,
                'benchmark_avg_delta_top_20' => $top20 - 0.6,
                'calibration_error' => 0.04,
                'training_duration_seconds' => 0.12,
                'inference_duration_seconds' => 0.01,
            ],
            'benchmark_metrics' => [
                'random_baseline' => ['metrics' => ['top_20_hit_rate' => 0.2]],
                'frequency_baseline' => ['metrics' => ['top_20_hit_rate' => 0.7]],
                'delay_baseline' => ['metrics' => ['top_20_hit_rate' => 0.6]],
            ],
            'model_signature' => [
                'feature_keys' => ['frequency_last_12', 'frequency_last_24', 'frequency_last_72', 'current_delay'],
                'target_name' => 'target_value',
                'algorithm' => $algorithm,
                'algorithm_family' => $algorithm,
                'algorithm_version' => 'test-1.0',
            ],
            'artifact_uri' => 'file:///tmp/model.pkl',
            'mlflow_run_id' => 'mlflow-run-'.$algorithm,
            'warnings' => [],
            'checksum' => hash('sha256', 'training-run-'.$algorithm),
            'meta' => [
                'resolved_hyperparams' => ['algorithm_family' => $algorithm],
                'calibration' => ($requestEnvelope['payload']['model_config']['calibration_enabled'] ?? false)
                    ? [
                        'metrics_before' => ['brier_score' => 0.11, 'calibration_error' => 0.06],
                        'metrics_after' => ['brier_score' => 0.09, 'calibration_error' => 0.04],
                      ]
                    : null,
            ],
        ];
    }
}
