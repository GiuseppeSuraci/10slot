<?php

namespace Tests\Feature;

use App\Models\FeatureUsefulnessItem;
use Database\Seeders\DataSourceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FeatureAdvancedApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DataSourceSeeder::class);

        Http::fake(function ($request) {
            $payload = $request->data();

            if (str_contains($request->url(), '/api/v1/features/build-advanced')) {
                return Http::response([
                    'status' => 'ok',
                    'request_id' => $payload['request_id'] ?? 'feature-v2-request',
                    'payload' => $this->fakeAdvancedFeatureBuildPayload($payload),
                    'meta' => [],
                ], 200);
            }

            if (str_contains($request->url(), '/api/v1/features/build')) {
                return Http::response([
                    'status' => 'ok',
                    'request_id' => $payload['request_id'] ?? 'feature-v1-request',
                    'payload' => $this->fakeV1FeatureBuildPayload($payload),
                    'meta' => [],
                ], 200);
            }

            if (str_contains($request->url(), '/api/v1/features/analyze-usefulness')) {
                return Http::response([
                    'status' => 'ok',
                    'request_id' => $payload['request_id'] ?? 'feature-usefulness-request',
                    'payload' => [
                        'status' => 'completed',
                        'method' => 'variance_redundancy_v1',
                        'summary' => [
                            'feature_count' => 4,
                            'average_usefulness_score' => 0.51,
                        ],
                        'items' => [
                            [
                                'feature_name' => 'weighted_frequency_last_72',
                                'feature_group' => 'advanced_frequency',
                                'usefulness_score' => 0.8,
                                'stability_score' => 0.7,
                                'redundancy_score' => 0.2,
                                'null_ratio' => 0.0,
                                'recommendation' => 'strong',
                                'summary_json' => ['value_count' => 180],
                            ],
                            [
                                'feature_name' => 'normalized_weighted_frequency_last_72',
                                'feature_group' => 'normalized',
                                'usefulness_score' => 0.4,
                                'stability_score' => 0.6,
                                'redundancy_score' => 0.97,
                                'null_ratio' => 0.0,
                                'recommendation' => 'redundant',
                                'summary_json' => ['value_count' => 180],
                            ],
                        ],
                    ],
                    'meta' => [],
                ], 200);
            }

            if (str_contains($request->url(), '/api/v1/features/compare-feature-sets')) {
                return Http::response([
                    'status' => 'ok',
                    'request_id' => $payload['request_id'] ?? 'feature-compare-request',
                    'payload' => [
                        'status' => 'completed',
                        'comparison_scope' => 'schema_metadata',
                        'comparison' => [
                            'primary_feature_count' => 48,
                            'secondary_feature_count' => 21,
                            'added_features' => ['weighted_frequency_last_72'],
                            'removed_features' => [],
                            'shared_feature_count' => 21,
                            'primary_group_coverage' => ['advanced_frequency', 'streak'],
                            'secondary_group_coverage' => ['frequency'],
                            'group_delta' => ['added_groups' => ['advanced_frequency', 'streak'], 'removed_groups' => []],
                            'null_ratio_delta' => -0.02,
                            'sparsity_delta' => 0.11,
                            'build_completeness_delta' => 0.05,
                        ],
                    ],
                    'meta' => [],
                ], 200);
            }

            return Http::response([
                'status' => 'ok',
                'payload' => ['valid' => true],
            ], 200);
        });
    }

    public function test_create_advanced_default_feature_set(): void
    {
        $this->postJson('/api/feature-sets/advanced-default')
            ->assertCreated()
            ->assertJsonPath('code', 'tenlotto-5m-feature-v2-default')
            ->assertJsonPath('version', 'v2');
    }

    public function test_build_advanced_feature_run_has_metadata_summary(): void
    {
        $featureSet = $this->postJson('/api/feature-sets/advanced-default')->assertCreated()->json();
        $this->ingestFixtureDraws();

        $response = $this->postJson('/api/feature-build-runs', [
            'feature_set_version_id' => $featureSet['id'],
        ]);

        $response->assertCreated()
            ->assertJsonPath('status', 'completed')
            ->assertJsonPath('meta.feature_metadata_summary.total_feature_count', 48);
    }

    public function test_create_feature_usefulness_run_and_persist_items(): void
    {
        $featureSet = $this->postJson('/api/feature-sets/advanced-default')->assertCreated()->json();
        $this->ingestFixtureDraws();
        $this->postJson('/api/feature-build-runs', ['feature_set_version_id' => $featureSet['id']])->assertCreated();

        $response = $this->postJson('/api/feature-usefulness-runs', [
            'feature_set_version_id' => $featureSet['id'],
        ]);

        $response->assertCreated()
            ->assertJsonPath('status', 'completed')
            ->assertJsonPath('items.0.recommendation', 'strong');

        $this->assertDatabaseCount('feature_usefulness_items', 2);
        $this->assertSame(2, FeatureUsefulnessItem::query()->count());
    }

    public function test_create_feature_set_comparison_and_show_it(): void
    {
        $v1 = $this->postJson('/api/feature-sets')->assertCreated()->json();
        $v2 = $this->postJson('/api/feature-sets/advanced-default')->assertCreated()->json();
        $this->ingestFixtureDraws();
        $this->postJson('/api/feature-build-runs', ['feature_set_version_id' => $v1['id']])->assertCreated();
        $this->postJson('/api/feature-build-runs', ['feature_set_version_id' => $v2['id']])->assertCreated();

        $response = $this->postJson('/api/feature-set-comparisons', [
            'primary_feature_set_version_id' => $v2['id'],
            'secondary_feature_set_version_id' => $v1['id'],
            'comparison_scope' => 'schema_metadata',
        ]);

        $comparisonId = $response->assertCreated()->json('id');

        $this->getJson('/api/feature-set-comparisons/'.$comparisonId)
            ->assertOk()
            ->assertJsonPath('comparison_json.primary_feature_count', 48);

        $this->getJson('/api/feature-sets/'.$v2['id'].'/comparison/'.$v1['id'])
            ->assertOk()
            ->assertJsonPath('comparison_json.shared_feature_count', 21);
    }

    public function test_get_feature_usefulness_run_returns_metadata(): void
    {
        $featureSet = $this->postJson('/api/feature-sets/advanced-default')->assertCreated()->json();
        $this->ingestFixtureDraws();
        $this->postJson('/api/feature-build-runs', ['feature_set_version_id' => $featureSet['id']])->assertCreated();
        $runId = $this->postJson('/api/feature-usefulness-runs', [
            'feature_set_version_id' => $featureSet['id'],
        ])->assertCreated()->json('id');

        $this->getJson('/api/feature-usefulness-runs/'.$runId)
            ->assertOk()
            ->assertJsonPath('summary_json.feature_count', 4);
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
    private function fakeAdvancedFeatureBuildPayload(array $requestEnvelope): array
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
                        'frequency_last_12' => $drawIndex > 0 ? 1 : 0,
                        'weighted_frequency_last_24' => $drawIndex > 0 ? 0.75 : 0.0,
                        'weighted_frequency_last_72' => $drawIndex > 0 ? 0.65 : 0.0,
                        'current_absence_streak' => $drawIndex === 0 ? 0 : 1,
                        'current_presence_streak' => $drawIndex > 0 ? 1 : 0,
                        'appeared_after_presence_last_1_rate' => 0.5,
                        'decade_entropy_last_72' => 0.8,
                        'hour_bucket' => 1,
                        'top_cooccurrence_strength_last_72' => 0.3,
                        'frequency_momentum_12_vs_72' => 0.2,
                        'normalized_current_delay' => 0.1,
                        'normalized_weighted_frequency_last_72' => 0.65,
                    ],
                    'target_vector' => [
                        'target_value' => $targetValue,
                        'target_draw_ts' => $draw['draw_timestamp'],
                        'target_draw_id' => $draw['draw_id'],
                    ],
                    'checksum' => hash('sha256', sprintf('%s-%d-v2', $draw['draw_id'], $number)),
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
            'completeness_ratio' => 0.42,
            'feature_rows' => $rows,
            'schema_summary' => [
                'feature_count' => 48,
                'target_count' => 3,
                'feature_names' => array_keys($rows[0]['feature_vector']),
                'target_names' => array_keys($rows[0]['target_vector']),
                'point_in_time_safe' => true,
                'feature_groups' => ['advanced_frequency', 'streak', 'transition', 'entropy', 'temporal_advanced', 'cooccurrence_v2', 'momentum', 'normalized'],
            ],
            'feature_metadata_summary' => [
                'total_feature_count' => 48,
                'null_ratio_per_feature' => ['delay_zscore_last_144' => 0.5],
                'sparsity_summary' => ['global_sparsity_ratio' => 0.61],
                'feature_groups_present' => ['advanced_frequency', 'streak', 'transition'],
                'global_null_ratio' => 0.03,
                'global_sparsity_ratio' => 0.61,
            ],
            'warnings' => ['Incomplete history detected for the first draws.'],
            'checksum' => hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR)),
            'meta' => [
                'dataset_role' => 'training_candidate',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $requestEnvelope
     * @return array<string, mixed>
     */
    private function fakeV1FeatureBuildPayload(array $requestEnvelope): array
    {
        $draws = $requestEnvelope['payload']['draws'] ?? [];
        $rows = [];

        foreach ($draws as $draw) {
            for ($number = 1; $number <= 90; $number++) {
                $rows[] = [
                    'draw_id' => $draw['draw_id'],
                    'target_draw_ts' => $draw['draw_timestamp'],
                    'number' => $number,
                    'feature_vector' => [
                        'frequency_last_12' => 0,
                        'current_delay' => 0,
                        'cooccurrence_strength_last_72' => 0,
                    ],
                    'target_vector' => [
                        'target_value' => in_array($number, $draw['numbers'], true) ? 1 : 0,
                        'target_draw_ts' => $draw['draw_timestamp'],
                        'target_draw_id' => $draw['draw_id'],
                    ],
                    'checksum' => hash('sha256', sprintf('%s-%d-v1', $draw['draw_id'], $number)),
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
            'completeness_ratio' => 0.30,
            'feature_rows' => $rows,
            'schema_summary' => [
                'feature_count' => 21,
                'target_count' => 3,
                'feature_names' => array_keys($rows[0]['feature_vector']),
                'target_names' => array_keys($rows[0]['target_vector']),
                'point_in_time_safe' => true,
                'feature_groups' => ['frequency', 'delay', 'cooccurrence_v1'],
            ],
            'feature_metadata_summary' => [
                'total_feature_count' => 21,
                'null_ratio_per_feature' => [],
                'sparsity_summary' => ['global_sparsity_ratio' => 0.52],
                'feature_groups_present' => ['frequency', 'delay', 'cooccurrence_v1'],
                'global_null_ratio' => 0.01,
                'global_sparsity_ratio' => 0.52,
            ],
            'warnings' => [],
            'checksum' => hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR)),
            'meta' => [
                'dataset_role' => 'training_candidate',
            ],
        ];
    }
}
