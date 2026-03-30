<?php

namespace Tests\Feature;

use App\Models\ActiveModelRegistry;
use App\Models\BacktestRun;
use App\Models\BacktestWindow;
use App\Models\DriftAlert;
use App\Models\FeatureBuildRun;
use App\Models\FeatureSetVersion;
use App\Models\ImprovementEvent;
use App\Models\ModelRegistry;
use App\Models\RunReport;
use App\Models\TrainingRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Tests\TestCase;

class ContinuousOrchestrationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_orchestration_cycle_creates_steps_and_summary(): void
    {
        $this->createCandidate('stable_improvement', 0.18, 0.78, 0.84, []);

        $response = $this->postJson('/api/orchestration/run-cycle', []);

        $response->assertOk()
            ->assertJsonPath('run.orchestration_type', 'continuous_evaluation_cycle')
            ->assertJsonPath('summary.step_count', 7);

        $runId = $response->json('run.id');

        $this->assertDatabaseHas('orchestration_runs', [
            'id' => $runId,
        ]);
        $this->assertSame(7, \App\Models\OrchestrationStep::query()->where('orchestration_run_id', $runId)->count());
    }

    public function test_auto_mode_can_open_approval_request_when_ready(): void
    {
        $this->putJson('/api/system/mode', ['mode_name' => 'auto'])->assertOk();
        $model = $this->createCandidate('stable_improvement', 0.40, 0.90, 0.95, []);

        $this->postJson('/api/orchestration/run-cycle', [])->assertOk();

        $this->assertDatabaseHas('approval_requests', [
            'model_registry_id' => $model->id,
            'status' => 'open',
        ]);
        $this->assertDatabaseHas('auto_action_events', [
            'action_type' => 'auto_open_approval_request',
            'action_status' => 'completed',
        ]);
    }

    public function test_governed_mode_does_not_auto_promote(): void
    {
        $this->putJson('/api/system/mode', ['mode_name' => 'governed'])->assertOk();
        $this->putJson('/api/policies', [
            'updates' => [
                ['policy_group' => 'workflow', 'policy_key' => 'auto_promote_when_ready', 'policy_value' => true],
                ['policy_group' => 'workflow', 'policy_key' => 'require_approval_for_promotion', 'policy_value' => false],
            ],
        ])->assertOk();

        $model = $this->createCandidate('stable_improvement', 0.40, 0.90, 0.95, []);

        $this->postJson('/api/orchestration/run-cycle', [])->assertOk();

        $this->assertDatabaseMissing('model_registry', [
            'id' => $model->id,
            'is_active' => true,
        ]);
    }

    public function test_auto_promote_requires_all_guard_rails(): void
    {
        $this->putJson('/api/system/mode', ['mode_name' => 'auto'])->assertOk();
        $this->putJson('/api/policies', [
            'updates' => [
                ['policy_group' => 'workflow', 'policy_key' => 'auto_promote_when_ready', 'policy_value' => true],
                ['policy_group' => 'workflow', 'policy_key' => 'require_approval_for_promotion', 'policy_value' => false],
                ['policy_group' => 'workflow', 'policy_key' => 'auto_promotion_requires_shadow_success', 'policy_value' => false],
                ['policy_group' => 'workflow', 'policy_key' => 'auto_promotion_min_governance_score', 'policy_value' => 0.70],
            ],
        ])->assertOk();

        $model = $this->createCandidate('stable_improvement', 0.50, 0.95, 0.95, []);

        $this->postJson('/api/orchestration/run-cycle', [])->assertOk();

        $this->assertDatabaseHas('model_registry', [
            'id' => $model->id,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('auto_action_events', [
            'action_type' => 'auto_promotion_completed',
            'action_status' => 'completed',
        ]);
    }

    public function test_critical_drift_blocks_auto_promotion(): void
    {
        $this->putJson('/api/system/mode', ['mode_name' => 'auto'])->assertOk();
        $this->putJson('/api/policies', [
            'updates' => [
                ['policy_group' => 'workflow', 'policy_key' => 'auto_promote_when_ready', 'policy_value' => true],
                ['policy_group' => 'workflow', 'policy_key' => 'require_approval_for_promotion', 'policy_value' => false],
                ['policy_group' => 'workflow', 'policy_key' => 'auto_promotion_requires_shadow_success', 'policy_value' => false],
                ['policy_group' => 'workflow', 'policy_key' => 'auto_promotion_min_governance_score', 'policy_value' => 0.70],
            ],
        ])->assertOk();

        $activeModel = $this->promoteCandidate(
            $this->createCandidate('stable_improvement', 0.30, 0.82, 0.84, []),
            true
        );

        DriftAlert::query()->create([
            'id' => (string) Str::uuid(),
            'active_model_registry_id' => $activeModel->id,
            'alert_level' => 'critical',
            'alert_type' => 'persistent_regression',
            'observed_metrics_json' => ['recent_avg_hit_rate_top_20' => 0.10],
            'baseline_metrics_json' => ['baseline_avg_hit_rate_top_20' => 0.30],
            'delta_json' => ['delta_top20' => -0.20],
            'recommendation_json' => ['primary_action' => 'consider_rollback_review'],
            'status' => 'open',
        ]);

        $candidate = $this->createCandidate('stable_improvement', 0.50, 0.95, 0.95, []);

        $this->postJson('/api/orchestration/run-cycle', [])->assertOk();

        $this->assertDatabaseMissing('model_registry', [
            'id' => $candidate->id,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('auto_action_events', [
            'action_type' => 'auto_promotion_attempt',
            'action_status' => 'skipped',
        ]);
    }

    public function test_scheduled_job_can_be_disabled_and_not_run_implicitly(): void
    {
        $this->getJson('/api/scheduled-jobs')
            ->assertOk()
            ->assertJsonPath('data.0.job_key', 'active_drift_analysis');

        $this->putJson('/api/scheduled-jobs/candidate_evaluation_refresh', [
            'is_enabled' => false,
        ])->assertOk()
            ->assertJsonPath('job_key', 'candidate_evaluation_refresh')
            ->assertJsonPath('is_enabled', false);

        Artisan::call('tenlotto:evaluate-candidates');

        $this->assertSame(0, \App\Models\CandidateEvaluation::query()->count());
    }

    public function test_housekeeping_run_is_logged_and_status_summary_is_available(): void
    {
        $this->postJson('/api/housekeeping/run-now', [])->assertOk();

        $this->assertDatabaseCount('housekeeping_runs', 1);

        $this->getJson('/api/orchestration/status')
            ->assertOk()
            ->assertJsonStructure([
                'system_mode',
                'enabled_jobs',
                'latest_orchestration_run',
                'latest_auto_actions',
                'active_model',
                'latest_drift_alert',
            ]);
    }

    public function test_run_now_for_scheduled_job_returns_summary_and_auto_actions_endpoint_returns_data(): void
    {
        $this->createCandidate('stable_improvement', 0.18, 0.78, 0.84, []);

        $this->postJson('/api/scheduled-jobs/candidate_evaluation_refresh/run-now')
            ->assertOk()
            ->assertJsonPath('job.job_key', 'candidate_evaluation_refresh');

        $this->getJson('/api/auto-actions')
            ->assertOk()
            ->assertJsonStructure(['data']);
    }

    private function promoteCandidate(ModelRegistry $model, bool $force = false): ActiveModelRegistry
    {
        $this->postJson('/api/candidates/'.$model->id.'/evaluate')->assertOk();

        $payload = ['model_registry_id' => $model->id];
        if ($force) {
            $payload['force'] = true;
            $payload['reason'] = 'Forced promotion for orchestration tests.';
        }

        $this->postJson('/api/active-model/promote', $payload)->assertOk();

        return ActiveModelRegistry::query()->where('model_registry_id', $model->id)->where('state', 'active')->firstOrFail();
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

        ImprovementEvent::query()->create([
            'previous_run_id' => null,
            'current_run_id' => $backtestRun->id,
            'event_type' => $classification,
            'significance' => 'high',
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
