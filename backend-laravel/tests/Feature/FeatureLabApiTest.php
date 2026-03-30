<?php

namespace Tests\Feature;

use App\Models\FeatureBuildRun;
use Database\Seeders\DataSourceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FeatureLabApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DataSourceSeeder::class);

        Http::fake(function ($request) {
            if (str_contains($request->url(), '/api/v1/features/build')) {
                $payload = $request->data();

                return Http::response([
                    'status' => 'ok',
                    'request_id' => $payload['request_id'] ?? 'feature-test-request',
                    'payload' => $this->fakeFeatureBuildPayload($payload),
                    'meta' => [],
                ], 200);
            }

            return Http::response([
                'status' => 'ok',
                'payload' => ['valid' => true],
            ], 200);
        });
    }

    public function test_can_create_default_feature_set(): void
    {
        $this->postJson('/api/feature-sets')
            ->assertCreated()
            ->assertJsonPath('code', 'tenlotto-5m-feature-v1-default');

        $this->assertDatabaseHas('feature_set_versions', [
            'code' => 'tenlotto-5m-feature-v1-default',
            'status' => 'active',
        ]);
    }

    public function test_can_create_feature_build_run_and_persist_feature_values(): void
    {
        $featureSet = $this->postJson('/api/feature-sets')->assertCreated()->json();
        $this->ingestFixtureDraws();

        $response = $this->postJson('/api/feature-build-runs', [
            'feature_set_version_id' => $featureSet['id'],
            'meta' => ['origin' => 'phpunit'],
        ]);

        $response->assertCreated()
            ->assertJsonPath('status', 'completed')
            ->assertJsonPath('total_draws_processed', 2)
            ->assertJsonPath('total_rows_generated', 180);

        $runId = $response->json('id');

        $this->assertDatabaseHas('feature_build_runs', [
            'id' => $runId,
            'status' => 'completed',
        ]);
        $this->assertDatabaseCount('feature_values', 180);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'feature_build.run.completed',
            'entity_id' => $runId,
        ]);
        $this->assertDatabaseHas('feature_build_audits', [
            'feature_build_run_id' => $runId,
            'action' => 'feature_values.persisted',
        ]);
    }

    public function test_feature_build_runs_endpoints_return_data(): void
    {
        $featureSet = $this->postJson('/api/feature-sets')->assertCreated()->json();
        $this->ingestFixtureDraws();

        $runResponse = $this->postJson('/api/feature-build-runs', [
            'feature_set_version_id' => $featureSet['id'],
        ])->assertCreated();

        $runId = $runResponse->json('id');
        $run = FeatureBuildRun::query()->findOrFail($runId);

        $this->getJson('/api/feature-build-runs')
            ->assertOk()
            ->assertJsonPath('total', 1);

        $this->getJson('/api/feature-build-runs/'.$runId)
            ->assertOk()
            ->assertJsonPath('id', $runId)
            ->assertJsonPath('feature_set_version.id', $run->feature_set_version_id);

        $this->getJson('/api/feature-build-runs/'.$runId.'/values?number=1')
            ->assertOk()
            ->assertJsonPath('total', 2);
    }

    public function test_feature_values_endpoints_return_data(): void
    {
        $featureSet = $this->postJson('/api/feature-sets')->assertCreated()->json();
        $this->ingestFixtureDraws();

        $runId = $this->postJson('/api/feature-build-runs', [
            'feature_set_version_id' => $featureSet['id'],
        ])->assertCreated()->json('id');

        $valuesResponse = $this->getJson('/api/feature-values?feature_build_run_id='.$runId.'&number=1')
            ->assertOk()
            ->assertJsonPath('total', 2);

        $valueId = $valuesResponse->json('data.0.id');

        $this->getJson('/api/feature-values/'.$valueId)
            ->assertOk()
            ->assertJsonStructure(['id', 'feature_vector', 'target_vector', 'draw']);
    }

    public function test_feature_build_fails_for_missing_feature_set(): void
    {
        $response = $this->postJson('/api/feature-build-runs', [
            'feature_set_version_id' => 9999,
        ]);

        $response->assertStatus(422);
    }

    private function ingestFixtureDraws(): void
    {
        $payload = json_decode(file_get_contents(base_path('tests/Fixtures/draws_batch.json')), true, 512, JSON_THROW_ON_ERROR);
        $this->postJson('/api/ingest/draws/local-json', $payload)->assertStatus(202);
    }

    /**
     * @param  array<string, mixed>  $requestEnvelope
     * @return array<string, mixed>
     */
    private function fakeFeatureBuildPayload(array $requestEnvelope): array
    {
        $draws = $requestEnvelope['payload']['draws'] ?? [];
        $rows = [];

        foreach ($draws as $drawIndex => $draw) {
            for ($number = 1; $number <= 90; $number++) {
                $targetValue = in_array($number, $draw['numbers'], true) ? 1 : 0;
                $rows[] = [
                    'draw_id' => $draw['draw_id'],
                    'target_draw_ts' => $draw['draw_timestamp'],
                    'number' => $number,
                    'feature_vector' => [
                        'frequency_last_12' => $drawIndex > 0 && $number <= 20 ? 1 : 0,
                        'frequency_last_24' => $drawIndex > 0 && $number <= 20 ? 1 : 0,
                        'frequency_last_72' => $drawIndex > 0 && $number <= 20 ? 1 : 0,
                        'frequency_last_144' => $drawIndex > 0 && $number <= 20 ? 1 : 0,
                        'frequency_last_288' => $drawIndex > 0 && $number <= 20 ? 1 : 0,
                        'current_delay' => $drawIndex === 0 ? 0 : ($number <= 20 ? 0 : 1),
                        'average_delay_last_72' => 0.0,
                        'average_delay_last_144' => 0.0,
                        'delay_zscore_last_144' => null,
                        'appeared_in_previous_draw' => $drawIndex > 0 && $number <= 20,
                        'appeared_in_last_3_draws' => $drawIndex > 0 && $number <= 20,
                        'appeared_in_last_5_draws' => $drawIndex > 0 && $number <= 20,
                        'appeared_in_last_10_draws' => $drawIndex > 0 && $number <= 20,
                        'decade_index' => intdiv($number - 1, 10),
                        'low_high_bucket' => $number <= 45 ? 0 : 1,
                        'draw_hour' => 10,
                        'draw_minute' => $drawIndex * 5,
                        'weekday_index' => 6,
                        'cooccurrence_strength_last_72' => 0.0,
                        'local_presence_ratio_last_72' => 0.0,
                        'local_presence_ratio_last_144' => 0.0,
                    ],
                    'target_vector' => [
                        'target_value' => $targetValue,
                        'target_draw_ts' => $draw['draw_timestamp'],
                        'target_draw_id' => $draw['draw_id'],
                    ],
                    'checksum' => hash('sha256', sprintf('%s-%d', $draw['draw_id'], $number)),
                    'generated_at' => now()->toIso8601String(),
                ];
            }
        }

        return [
            'status' => 'completed',
            'run_id' => $requestEnvelope['run_id'],
            'feature_set_version' => $requestEnvelope['feature_set_version'],
            'total_draws_processed' => count($draws),
            'total_rows_generated' => count($rows),
            'completeness_ratio' => 0.35,
            'feature_rows' => $rows,
            'schema_summary' => [
                'feature_count' => 21,
                'target_count' => 3,
                'feature_names' => array_keys($rows[0]['feature_vector']),
                'target_names' => array_keys($rows[0]['target_vector']),
                'point_in_time_safe' => true,
            ],
            'warnings' => ['Incomplete history detected for the first draws.'],
            'checksum' => hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR)),
            'meta' => [
                'dataset_role' => 'training_candidate',
            ],
        ];
    }
}
