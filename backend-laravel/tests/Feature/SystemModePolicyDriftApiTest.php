<?php

namespace Tests\Feature;

use App\Models\ActiveModelRegistry;
use App\Models\BacktestRun;
use App\Models\BacktestWindow;
use App\Models\FeatureBuildRun;
use App\Models\FeatureSetVersion;
use App\Models\ImprovementEvent;
use App\Models\ModelRegistry;
use App\Models\PerformanceSnapshot;
use App\Models\RunReport;
use App\Models\TrainingRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SystemModePolicyDriftApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_one_system_mode_is_active(): void
    {
        $this->getJson('/api/system/mode')
            ->assertOk()
            ->assertJsonPath('active_mode', 'governed');

        $this->putJson('/api/system/mode', ['mode_name' => 'auto'])
            ->assertOk()
            ->assertJsonPath('active_mode', 'auto');

        $this->assertDatabaseCount('system_modes', 2);
        $this->assertSame(1, \App\Models\SystemMode::query()->where('is_active', true)->count());
    }

    public function test_policy_update_is_audited(): void
    {
        $this->putJson('/api/policies', [
            'updates' => [
                [
                    'policy_group' => 'monitoring',
                    'policy_key' => 'drift_warning_delta_top20',
                    'policy_value' => -0.02,
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('policies.monitoring.drift_warning_delta_top20', -0.02);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'policy.updated',
            'entity_type' => 'policy_rule',
        ]);
    }

    public function test_workflow_timeline_includes_shadow_approval_and_promotion_events(): void
    {
        $model = $this->createCandidate('stable_improvement', 0.18, 0.78, 0.84, []);

        $this->postJson('/api/candidates/'.$model->id.'/evaluate')->assertOk();

        $shadowRun = $this->postJson('/api/shadow-runs', [
            'model_registry_id' => $model->id,
            'reason' => 'Shadow validation',
        ])->assertCreated();

        $shadowRunId = $shadowRun->json('id');

        foreach ([[0.10, 0.22], [0.11, 0.25], [0.09, 0.24]] as [$active, $candidate]) {
            $this->postJson('/api/shadow-runs/'.$shadowRunId.'/observe', [
                'active_payload_json' => ['score' => $active],
                'candidate_payload_json' => ['score' => $candidate],
            ])->assertOk();
        }

        $approvalRequest = $this->postJson('/api/approval-requests', [
            'model_registry_id' => $model->id,
            'request_type' => 'promotion',
        ])->assertCreated();

        $approvalId = $approvalRequest->json('id');

        $this->postJson('/api/approval-requests/'.$approvalId.'/approve', [
            'reason' => 'Promotion approved after workflow review.',
            'promote_now' => true,
        ])->assertOk();

        $timelineResponse = $this->getJson('/api/promotion-workflow/'.$model->id)
            ->assertOk()
            ->assertJsonPath('system_mode.active_mode', 'governed');

        $eventTypes = collect($timelineResponse->json('events'))->pluck('event_type')->all();

        $this->assertContains('marked_promotion_ready', $eventTypes);
        $this->assertContains('entered_shadow', $eventTypes);
        $this->assertContains('shadow_became_ready', $eventTypes);
        $this->assertContains('approval_requested', $eventTypes);
        $this->assertContains('approval_approved', $eventTypes);
        $this->assertContains('promoted_to_active', $eventTypes);
    }

    public function test_drift_warning_triggered_on_negative_recent_delta(): void
    {
        $active = $this->promoteCandidate(
            $this->createCandidate('stable_improvement', 0.16, 0.75, 0.73, ['weak_signal'])
        );

        $this->createSnapshot($active->model_registry_id, -2, 0.31, 0.10);
        $this->createSnapshot($active->model_registry_id, -1, 0.30, 0.09);
        $this->createSnapshot($active->model_registry_id, 0, 0.29, 0.08);

        $this->postJson('/api/drift-alerts/analyze-active')
            ->assertOk()
            ->assertJsonPath('drift_alert.alert_level', 'warning');
    }

    public function test_drift_critical_triggered_on_persistent_regression_signal(): void
    {
        $active = $this->promoteCandidate(
            $this->createCandidate('regression', 0.05, 0.66, 0.22, ['regression_warning']),
            true
        );

        $this->createSnapshot($active->model_registry_id, -2, 0.16, -0.04);
        $this->createSnapshot($active->model_registry_id, -1, 0.15, -0.05);
        $this->createSnapshot($active->model_registry_id, 0, 0.14, -0.06);

        $this->postJson('/api/drift-alerts/analyze-active')
            ->assertOk()
            ->assertJsonPath('drift_alert.alert_level', 'critical')
            ->assertJsonPath('drift_alert.alert_type', 'persistent_regression');
    }

    public function test_drift_analysis_without_active_model_is_handled(): void
    {
        $this->postJson('/api/drift-alerts/analyze-active')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['active_model']);
    }

    public function test_auto_mode_marks_promotion_ready_and_auto_opens_approval_request(): void
    {
        $this->putJson('/api/system/mode', ['mode_name' => 'auto'])->assertOk();

        $model = $this->createCandidate('stable_improvement', 0.20, 0.82, 0.86, []);

        $response = $this->postJson('/api/candidates/'.$model->id.'/evaluate')
            ->assertOk()
            ->assertJsonPath('evaluation_status', 'promotable')
            ->assertJsonPath('promotion_readiness.promotion_ready', true);

        $this->assertDatabaseHas('approval_requests', [
            'model_registry_id' => $model->id,
            'status' => 'open',
        ]);
        $this->assertDatabaseHas('promotion_workflow_events', [
            'model_registry_id' => $model->id,
            'event_type' => 'approval_requested',
        ]);

        $this->assertNull($response->json('auto_promotion'));
    }

    public function test_governed_mode_blocks_direct_auto_promotion(): void
    {
        $this->putJson('/api/system/mode', ['mode_name' => 'governed'])->assertOk();

        $model = $this->createCandidate('stable_improvement', 0.20, 0.82, 0.86, []);

        $this->postJson('/api/candidates/'.$model->id.'/evaluate')
            ->assertOk()
            ->assertJsonPath('promotion_readiness.promotion_ready', true);

        $this->assertDatabaseMissing('approval_requests', [
            'model_registry_id' => $model->id,
            'status' => 'open',
        ]);
        $this->assertDatabaseMissing('model_registry', [
            'id' => $model->id,
            'is_active' => true,
        ]);
    }

    public function test_auto_promote_when_ready_remains_disabled_by_default(): void
    {
        $this->putJson('/api/system/mode', ['mode_name' => 'auto'])->assertOk();

        $mode = $this->getJson('/api/system/mode')
            ->assertOk()
            ->assertJsonPath('flags.auto_promote_when_ready', false);

        $this->assertFalse((bool) $mode->json('flags.auto_promote_when_ready'));
    }

    private function promoteCandidate(ModelRegistry $model, bool $force = false): ActiveModelRegistry
    {
        $this->postJson('/api/candidates/'.$model->id.'/evaluate')->assertOk();

        $payload = [
            'model_registry_id' => $model->id,
        ];

        if ($force) {
            $payload['force'] = true;
            $payload['reason'] = 'Forced promotion for controlled monitoring validation.';
        }

        $this->postJson('/api/active-model/promote', $payload)->assertOk();

        return ActiveModelRegistry::query()->where('model_registry_id', $model->id)->where('state', 'active')->firstOrFail();
    }

    private function createSnapshot(string $modelRegistryId, int $dayOffset, float $top20, float $benchmarkDelta): void
    {
        PerformanceSnapshot::query()->create([
            'id' => (string) Str::uuid(),
            'candidate_id' => null,
            'active_candidate_id' => $modelRegistryId,
            'source_run_type' => 'backtest',
            'source_run_id' => (string) Str::uuid(),
            'snapshot_date' => now()->addDays($dayOffset)->toDateString(),
            'key_metrics_json' => [
                'avg_hit_rate_top_20' => $top20,
                'benchmark_avg_delta_top_20' => $benchmarkDelta,
            ],
            'stability_json' => [],
            'benchmark_position_json' => [],
        ]);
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
