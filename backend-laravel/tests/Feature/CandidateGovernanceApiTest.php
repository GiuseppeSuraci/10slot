<?php

namespace Tests\Feature;

use App\Models\BacktestRun;
use App\Models\BacktestWindow;
use App\Models\FeatureBuildRun;
use App\Models\FeatureSetVersion;
use App\Models\ImprovementEvent;
use App\Models\ModelRegistry;
use App\Models\RunReport;
use App\Models\TrainingRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CandidateGovernanceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_is_promotable_only_if_gates_pass(): void
    {
        $model = $this->createCandidate('stable_improvement', 0.38, 0.72, 0.78, []);

        $response = $this->postJson('/api/candidates/'.$model->id.'/evaluate');

        $response->assertOk()
            ->assertJsonPath('evaluation_status', 'promotable');

        $this->assertDatabaseHas('candidate_evaluations', [
            'model_registry_id' => $model->id,
            'evaluation_status' => 'promotable',
        ]);
    }

    public function test_watchlist_is_assigned_when_signal_is_promising_but_weak(): void
    {
        $model = $this->createCandidate('noisy_improvement', 0.12, 0.55, 0.52, ['insufficient_windows']);

        $this->postJson('/api/candidates/'.$model->id.'/evaluate')
            ->assertOk()
            ->assertJsonPath('evaluation_status', 'watchlist');
    }

    public function test_not_promotable_is_assigned_when_signal_is_flat(): void
    {
        $model = $this->createCandidate('no_meaningful_change', 0.01, 0.62, 0.42, []);

        $this->postJson('/api/candidates/'.$model->id.'/evaluate')
            ->assertOk()
            ->assertJsonPath('evaluation_status', 'not_promotable');
    }

    public function test_rejected_when_latest_classification_is_regression(): void
    {
        $model = $this->createCandidate('regression', -0.08, 0.30, 0.25, ['regression_warning', 'benchmark_weakness']);

        $this->postJson('/api/candidates/'.$model->id.'/evaluate')
            ->assertOk()
            ->assertJsonPath('evaluation_status', 'rejected');
    }

    public function test_get_candidates_and_detail_include_latest_report_and_health_flags(): void
    {
        $model = $this->createCandidate('stable_improvement', 0.38, 0.72, 0.78, ['strong_signal']);
        $this->postJson('/api/candidates/'.$model->id.'/evaluate')->assertOk();

        $this->getJson('/api/candidates')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.model_registry_id', $model->id);

        $this->getJson('/api/candidates/'.$model->id)
            ->assertOk()
            ->assertJsonPath('model_registry.id', $model->id)
            ->assertJsonPath('health_flags.0', 'strong_signal')
            ->assertJsonStructure(['latest_report', 'candidate_evaluation', 'gates_json', 'summary_json']);
    }

    public function test_promotable_candidate_can_be_promoted_and_previous_active_is_retired(): void
    {
        $first = $this->createCandidate('stable_improvement', 0.38, 0.72, 0.78, []);
        $second = $this->createCandidate('stable_improvement', 0.40, 0.80, 0.82, []);

        $this->postJson('/api/candidates/'.$first->id.'/evaluate')->assertOk();
        $this->postJson('/api/candidates/'.$second->id.'/evaluate')->assertOk();

        $firstPromotion = $this->postJson('/api/active-model/promote', [
            'model_registry_id' => $first->id,
        ])->assertOk();

        $firstPromotion->assertJsonPath('active_model.model_registry_id', $first->id);

        $this->postJson('/api/active-model/promote', [
            'model_registry_id' => $second->id,
        ])->assertOk()
            ->assertJsonPath('active_model.model_registry_id', $second->id);

        $this->assertDatabaseHas('active_model_registry', [
            'model_registry_id' => $first->id,
            'state' => 'retired',
        ]);
        $this->assertDatabaseHas('active_model_registry', [
            'model_registry_id' => $second->id,
            'state' => 'active',
        ]);
        $this->assertSame(1, \App\Models\ActiveModelRegistry::query()->where('state', 'active')->count());
    }

    public function test_force_promotion_requires_reason(): void
    {
        $model = $this->createCandidate('no_meaningful_change', 0.01, 0.40, 0.35, ['benchmark_weakness']);
        $this->postJson('/api/candidates/'.$model->id.'/evaluate')->assertOk();

        $this->postJson('/api/active-model/promote', [
            'model_registry_id' => $model->id,
            'force' => true,
        ])->assertStatus(422);

        $this->postJson('/api/active-model/promote', [
            'model_registry_id' => $model->id,
            'force' => true,
            'reason' => 'Manual override for validation campaign.',
        ])->assertOk()
            ->assertJsonPath('promotion.forced', true);
    }

    public function test_governance_actions_and_active_model_endpoints_return_data(): void
    {
        $model = $this->createCandidate('stable_improvement', 0.38, 0.72, 0.78, []);
        $this->postJson('/api/candidates/'.$model->id.'/evaluate')->assertOk();
        $this->postJson('/api/active-model/promote', [
            'model_registry_id' => $model->id,
        ])->assertOk();

        $this->getJson('/api/active-model')
            ->assertOk()
            ->assertJsonPath('model_registry_id', $model->id);

        $this->getJson('/api/active-model/history')
            ->assertOk()
            ->assertJsonPath('total', 1);

        $this->getJson('/api/governance/actions')
            ->assertOk()
            ->assertJsonPath('total', 2);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'active_model.promoted',
            'entity_id' => $model->id,
        ]);
    }

    public function test_governance_settings_can_be_read_and_updated(): void
    {
        $this->getJson('/api/governance/settings')
            ->assertOk()
            ->assertJsonStructure(['settings']);

        $this->putJson('/api/governance/settings', [
            'settings' => [
                'minimum_stability_score' => 0.7,
            ],
        ])->assertOk()
            ->assertJsonPath('settings.minimum_stability_score', 0.7);
    }

    private function createCandidate(string $classification, float $benchmarkDeltaTop20, float $stabilityScore, float $confidenceScore, array $healthFlags): ModelRegistry
    {
        $featureSet = FeatureSetVersion::query()->create([
            'code' => 'fs-'.Str::uuid(),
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
            'started_at' => now(),
            'finished_at' => now(),
            'status' => 'completed',
            'total_draws_processed' => 10,
            'total_rows_generated' => 900,
            'contract_version' => 'v1',
        ]);

        $trainingRun = TrainingRun::query()->create([
            'feature_set_version_id' => $featureSet->id,
            'feature_build_run_id' => $featureBuildRun->id,
            'train_rows' => 700,
            'validation_rows' => 200,
            'algorithm' => 'logistic_regression',
            'algorithm_version' => '1.7.1',
            'hyperparams' => ['max_iter' => 1000],
            'status' => 'completed',
            'metrics' => ['top_20_hit_rate' => 0.35],
            'benchmark_metrics' => ['frequency_baseline' => ['metrics' => ['top_20_hit_rate' => 0.2]]],
            'ranking_policy' => [],
            'started_at' => now()->subHour(),
            'finished_at' => now()->subMinutes(50),
        ]);

        $model = ModelRegistry::query()->create([
            'training_run_id' => $trainingRun->id,
            'model_name' => 'candidate-'.Str::uuid(),
            'model_version' => 'v1',
            'stage' => 'candidate',
            'is_active' => false,
            'storage_uri' => 'local://model',
            'signature_json' => ['feature_keys' => ['frequency_last_12']],
            'training_metrics' => ['top_20_hit_rate' => 0.35],
            'benchmark_metrics' => ['frequency_baseline' => ['top_20_hit_rate' => 0.2]],
        ]);

        $backtestRun = BacktestRun::query()->create([
            'model_registry_id' => $model->id,
            'feature_set_version_id' => $featureSet->id,
            'feature_build_run_id' => $featureBuildRun->id,
            'run_scope' => 'full_feature_build',
            'window_strategy' => 'expanding',
            'config' => ['model_config' => ['algorithm' => 'logistic_regression']],
            'status' => 'completed',
            'aggregate_metrics' => [
                'total_windows' => 4,
                'avg_hit_rate_top_20' => 0.35,
                'avg_precision_top_20' => 0.32,
                'benchmark_avg_delta_top_20' => $benchmarkDeltaTop20,
            ],
            'benchmark_comparison' => [
                'frequency_baseline' => ['avg_top_20_hit_rate' => 0.2],
            ],
            'started_at' => now()->subMinutes(40),
            'finished_at' => now()->subMinutes(30),
        ]);

        BacktestWindow::query()->create([
            'backtest_run_id' => $backtestRun->id,
            'window_index' => 1,
            'train_start_ts' => now()->subDays(1),
            'train_end_ts' => now()->subMinutes(50),
            'test_start_ts' => now()->subMinutes(45),
            'test_end_ts' => now()->subMinutes(40),
            'train_draw_count' => 50,
            'test_draw_count' => 4,
            'metrics' => [
                'hit_rate_top_20' => 0.35,
                'benchmark_delta_top_20' => $benchmarkDeltaTop20,
            ],
            'benchmark_metrics' => [],
        ]);

        $event = ImprovementEvent::query()->create([
            'previous_run_id' => null,
            'current_run_id' => $backtestRun->id,
            'event_type' => $classification,
            'significance' => 'medium',
            'summary_json' => [
                'classification' => $classification,
                'confidence_score' => $confidenceScore,
                'health_flags' => $healthFlags,
            ],
        ]);

        RunReport::query()->create([
            'run_type' => 'backtest',
            'run_id' => $backtestRun->id,
            'report_kind' => 'technical_summary',
            'summary_json' => [
                'comparison' => [
                    'classification' => $classification,
                    'confidence_score' => $confidenceScore,
                ],
                'window_stability' => [
                    'stability_score' => $stabilityScore,
                ],
                'health_flags' => $healthFlags,
            ],
            'llm_summary_json' => null,
        ]);

        return $model->refresh();
    }
}
