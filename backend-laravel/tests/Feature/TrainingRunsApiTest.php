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

class TrainingRunsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DataSourceSeeder::class);
        Http::fake(function ($request) {
            if (str_contains($request->url(), '/api/v1/training/run')) {
                $payload = $request->data();

                return Http::response([
                    'status' => 'ok',
                    'request_id' => $payload['request_id'] ?? 'training-test-request',
                    'payload' => $this->fakeTrainingPayload($payload),
                ], 200);
            }

            return Http::response(['status' => 'ok'], 200);
        });
    }

    public function test_can_seed_default_benchmarks(): void
    {
        $this->postJson('/api/benchmarks/seed-defaults')
            ->assertCreated()
            ->assertJsonPath('status', 'ok');

        $this->assertDatabaseCount('benchmarks', 3);
    }

    public function test_can_create_training_run_and_register_model(): void
    {
        $this->seed(BenchmarkSeeder::class);
        $featureBuildRun = $this->createFeatureDataset();

        $response = $this->postJson('/api/training-runs', [
            'feature_build_run_id' => $featureBuildRun->id,
            'meta' => ['origin' => 'phpunit'],
        ]);

        $response->assertCreated()
            ->assertJsonPath('status', 'completed')
            ->assertJsonPath('algorithm', 'logistic_regression');

        $trainingRunId = $response->json('id');

        $this->assertDatabaseHas('training_runs', [
            'id' => $trainingRunId,
            'status' => 'completed',
            'feature_build_run_id' => $featureBuildRun->id,
        ]);
        $this->assertDatabaseHas('model_registry', [
            'training_run_id' => $trainingRunId,
            'stage' => 'candidate',
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'training.run.completed',
            'entity_id' => $trainingRunId,
        ]);
    }

    public function test_training_run_fails_for_missing_feature_build_run(): void
    {
        $this->postJson('/api/training-runs', [
            'feature_build_run_id' => '00000000-0000-0000-0000-000000000001',
        ])->assertStatus(422);
    }

    public function test_training_run_endpoints_return_data(): void
    {
        $this->seed(BenchmarkSeeder::class);
        $featureBuildRun = $this->createFeatureDataset();

        $trainingRunId = $this->postJson('/api/training-runs', [
            'feature_build_run_id' => $featureBuildRun->id,
        ])->assertCreated()->json('id');

        $this->getJson('/api/training-runs')
            ->assertOk()
            ->assertJsonPath('total', 1);

        $this->getJson('/api/training-runs/'.$trainingRunId)
            ->assertOk()
            ->assertJsonPath('id', $trainingRunId)
            ->assertJsonStructure(['metrics', 'benchmark_metrics', 'model_registry', 'mlflow_url']);
    }

    public function test_model_registry_endpoints_return_data(): void
    {
        $this->seed(BenchmarkSeeder::class);
        $featureBuildRun = $this->createFeatureDataset();
        $trainingRunId = $this->postJson('/api/training-runs', [
            'feature_build_run_id' => $featureBuildRun->id,
        ])->assertCreated()->json('id');

        $modelId = $this->getJson('/api/training-runs/'.$trainingRunId)
            ->assertOk()
            ->json('model_registry.id');

        $this->getJson('/api/models')
            ->assertOk()
            ->assertJsonPath('total', 1);

        $this->getJson('/api/models/'.$modelId)
            ->assertOk()
            ->assertJsonPath('id', $modelId);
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
            'total_draws_processed' => 5,
            'total_rows_generated' => 450,
            'contract_version' => 'v1',
            'meta' => ['warnings' => []],
        ]);

        $dataSource = DataSource::query()->firstOrFail();

        foreach (range(0, 4) as $drawOffset) {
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
                'row_checksum' => hash('sha256', 'draw-'.$drawOffset),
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
    private function fakeTrainingPayload(array $requestEnvelope): array
    {
        return [
            'status' => 'completed',
            'run_id' => $requestEnvelope['run_id'],
            'feature_set_version' => $requestEnvelope['feature_set_version'],
            'train_rows' => 360,
            'validation_rows' => 90,
            'algorithm' => 'logistic_regression',
            'algorithm_version' => '1.7.1',
            'metrics' => [
                'precision' => 0.9,
                'recall' => 0.85,
                'f1' => 0.875,
                'accuracy' => 0.92,
                'brier_score' => 0.08,
                'top_10_hit_rate' => 0.5,
                'top_20_hit_rate' => 1.0,
                'average_rank_of_hits' => 10.5,
            ],
            'benchmark_metrics' => [
                'random_baseline' => ['metrics' => ['top_10_hit_rate' => 0.1, 'top_20_hit_rate' => 0.2]],
                'frequency_baseline' => ['metrics' => ['top_10_hit_rate' => 0.4, 'top_20_hit_rate' => 0.8]],
                'delay_baseline' => ['metrics' => ['top_10_hit_rate' => 0.3, 'top_20_hit_rate' => 0.7]],
            ],
            'model_signature' => [
                'feature_keys' => ['frequency_last_12', 'frequency_last_24', 'frequency_last_72', 'current_delay'],
                'target_name' => 'target_value',
                'algorithm' => 'logistic_regression',
                'algorithm_version' => '1.7.1',
                'training_shape' => [360, 4],
                'validation_shape' => [90, 4],
            ],
            'artifact_uri' => 'file:///tmp/model.pkl',
            'mlflow_run_id' => 'mlflow-run-001',
            'warnings' => [],
            'checksum' => hash('sha256', 'training-run'),
            'meta' => [
                'resolved_hyperparams' => ['max_iter' => 1000, 'solver' => 'lbfgs'],
            ],
        ];
    }
}
