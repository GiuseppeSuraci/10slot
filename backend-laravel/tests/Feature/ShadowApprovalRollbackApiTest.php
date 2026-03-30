<?php

namespace Tests\Feature;

use App\Models\ActiveModelRegistry;
use App\Models\BacktestRun;
use App\Models\BacktestWindow;
use App\Models\FeatureBuildRun;
use App\Models\FeatureSetVersion;
use App\Models\ModelRegistry;
use App\Models\RunReport;
use App\Models\TrainingRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ShadowApprovalRollbackApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_shadow_run_requires_candidate_with_valid_evaluation(): void
    {
        $model = $this->createCandidate('regression', -0.12, 0.30, 0.20, ['regression_warning']);
        $this->postJson('/api/candidates/'.$model->id.'/evaluate')->assertOk();

        $this->postJson('/api/shadow-runs', [
            'model_registry_id' => $model->id,
        ])->assertStatus(422);
    }

    public function test_can_create_shadow_run_for_watchlist_candidate(): void
    {
        $model = $this->createCandidate('noisy_improvement', 0.03, 0.55, 0.52, ['insufficient_windows']);
        $this->postJson('/api/candidates/'.$model->id.'/evaluate')->assertOk();

        $response = $this->postJson('/api/shadow-runs', [
            'model_registry_id' => $model->id,
            'reason' => 'Observe candidate in parallel.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('model_registry_id', $model->id)
            ->assertJsonPath('status', 'active');

        $this->assertDatabaseHas('shadow_runs', [
            'model_registry_id' => $model->id,
            'status' => 'active',
        ]);
    }

    public function test_shadow_observation_updates_decision_hint(): void
    {
        $active = $this->createCandidate('stable_improvement', 0.32, 0.72, 0.74, []);
        $candidate = $this->createCandidate('stable_improvement', 0.35, 0.72, 0.74, []);

        $this->postJson('/api/candidates/'.$active->id.'/evaluate')->assertOk();
        $this->postJson('/api/candidates/'.$candidate->id.'/evaluate')->assertOk();
        $this->postJson('/api/active-model/promote', ['model_registry_id' => $active->id])->assertOk();

        $shadow = $this->postJson('/api/shadow-runs', [
            'model_registry_id' => $candidate->id,
        ])->assertCreated()->json();

        foreach ([0.22, 0.24, 0.21] as $score) {
            $this->postJson('/api/shadow-runs/'.$shadow['id'].'/observe', [
                'active_payload_json' => ['score' => 0.10],
                'candidate_payload_json' => ['score' => $score],
            ])->assertOk();
        }

        $this->getJson('/api/shadow-runs/'.$shadow['id'])
            ->assertOk()
            ->assertJsonPath('observations_count', 3)
            ->assertJsonPath('decision_hint', 'ready_for_approval');
    }

    public function test_can_create_and_approve_approval_request(): void
    {
        $model = $this->createCandidate('stable_improvement', 0.30, 0.75, 0.80, []);
        $evaluation = $this->postJson('/api/candidates/'.$model->id.'/evaluate')->assertOk()->json();

        $request = $this->postJson('/api/approval-requests', [
            'model_registry_id' => $model->id,
            'candidate_evaluation_id' => $evaluation['id'],
            'request_type' => 'promotion',
            'context_json' => ['origin' => 'manual'],
        ])->assertCreated()->json();

        $this->postJson('/api/approval-requests/'.$request['id'].'/approve', [
            'reason' => 'Approved after governance review.',
            'promote_now' => true,
        ])->assertOk()
            ->assertJsonPath('approval_request.status', 'approved')
            ->assertJsonPath('promotion.active_model.model_registry_id', $model->id);
    }

    public function test_approval_reject_requires_reason(): void
    {
        $model = $this->createCandidate('stable_improvement', 0.30, 0.75, 0.80, []);
        $evaluation = $this->postJson('/api/candidates/'.$model->id.'/evaluate')->assertOk()->json();
        $request = $this->postJson('/api/approval-requests', [
            'model_registry_id' => $model->id,
            'candidate_evaluation_id' => $evaluation['id'],
            'request_type' => 'promotion',
        ])->assertCreated()->json();

        $this->postJson('/api/approval-requests/'.$request['id'].'/reject', [])
            ->assertStatus(422);
    }

    public function test_rollback_uses_previous_active_if_target_missing(): void
    {
        $first = $this->createCandidate('stable_improvement', 0.25, 0.74, 0.76, []);
        $second = $this->createCandidate('stable_improvement', 0.28, 0.78, 0.81, []);

        $this->postJson('/api/candidates/'.$first->id.'/evaluate')->assertOk();
        $this->postJson('/api/candidates/'.$second->id.'/evaluate')->assertOk();
        $this->postJson('/api/active-model/promote', ['model_registry_id' => $first->id])->assertOk();
        $this->postJson('/api/active-model/promote', ['model_registry_id' => $second->id])->assertOk();

        $this->postJson('/api/rollback', [
            'reason' => 'Restore previous active after review.',
        ])->assertOk()
            ->assertJsonPath('active_model.model_registry_id', $first->id);

        $this->assertSame(1, ActiveModelRegistry::query()->where('state', 'active')->count());
    }

    public function test_active_monitoring_generates_warning_or_critical_when_expected(): void
    {
        $model = $this->createCandidate('regression', -0.20, 0.20, 0.10, ['weak_signal', 'benchmark_weakness']);
        $this->postJson('/api/candidates/'.$model->id.'/evaluate')->assertOk();
        $this->postJson('/api/active-model/promote', [
            'model_registry_id' => $model->id,
            'force' => true,
            'reason' => 'Force active for controlled monitoring.',
        ])->assertOk();

        $this->getJson('/api/active-monitoring')
            ->assertOk()
            ->assertJsonPath('latest_monitor_event.severity', 'critical');

        $this->assertDatabaseHas('active_monitor_events', [
            'severity' => 'critical',
        ]);
    }

    public function test_shadow_approval_rollback_and_monitoring_endpoints_return_data(): void
    {
        $active = $this->createCandidate('stable_improvement', 0.22, 0.72, 0.74, []);
        $candidate = $this->createCandidate('stable_improvement', 0.26, 0.77, 0.81, []);

        $activeEvaluation = $this->postJson('/api/candidates/'.$active->id.'/evaluate')->assertOk()->json();
        $candidateEvaluation = $this->postJson('/api/candidates/'.$candidate->id.'/evaluate')->assertOk()->json();

        $this->postJson('/api/active-model/promote', ['model_registry_id' => $active->id])->assertOk();

        $shadow = $this->postJson('/api/shadow-runs', [
            'model_registry_id' => $candidate->id,
        ])->assertCreated()->json();

        $this->postJson('/api/shadow-runs/'.$shadow['id'].'/observe', [
            'active_payload_json' => ['score' => 0.11],
            'candidate_payload_json' => ['score' => 0.16],
        ])->assertOk();

        $approval = $this->postJson('/api/approval-requests', [
            'model_registry_id' => $candidate->id,
            'candidate_evaluation_id' => $candidateEvaluation['id'],
            'request_type' => 'promotion',
        ])->assertCreated()->json();

        $this->getJson('/api/shadow-runs')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/api/shadow-runs/'.$shadow['id'].'/observations')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/api/approval-requests')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/api/approval-requests/'.$approval['id'])->assertOk()->assertJsonPath('id', $approval['id']);
        $this->getJson('/api/active-monitoring')->assertOk();
        $this->getJson('/api/active-monitoring/events')->assertOk();
        $this->getJson('/api/rollback-events')->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'shadow_run.created',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'approval_request.created',
        ]);

        $this->assertNotNull($activeEvaluation);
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

        \App\Models\ImprovementEvent::query()->create([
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
