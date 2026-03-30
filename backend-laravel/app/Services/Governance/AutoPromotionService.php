<?php

namespace App\Services\Governance;

use App\DTOs\Governance\AutoPromotionDecisionData;
use App\DTOs\Governance\PromoteCandidateRequestData;
use App\Enums\AutoActionType;
use App\Models\CandidateEvaluation;
use App\Models\DriftAlert;

class AutoPromotionService
{
    public function __construct(
        private readonly SystemModeService $systemModeService,
        private readonly PolicyCenterService $policyCenterService,
        private readonly PromotionService $promotionService,
        private readonly AutoActionService $autoActionService,
    ) {
    }

    public function decide(CandidateEvaluation $evaluation): AutoPromotionDecisionData
    {
        $mode = $this->systemModeService->current();
        $workflowPolicies = $this->policyCenterService->group('workflow');
        $summary = $evaluation->summary_json ?? [];
        $criticalHealthFlags = array_intersect($summary['health_flags'] ?? [], ['regression_warning', 'benchmark_weakness']);
        $shadowRun = $evaluation->modelRegistry?->shadowRuns()->latest('shadow_start_ts')->first();
        $currentActive = \App\Models\ActiveModelRegistry::query()->where('state', 'active')->first();
        $criticalDrift = $currentActive !== null
            ? DriftAlert::query()
                ->where('active_model_registry_id', $currentActive->id)
                ->where('alert_level', 'critical')
                ->where('status', 'open')
                ->exists()
            : false;

        $guardRails = [
            'mode_is_auto' => $mode['active_mode'] === 'auto',
            'auto_promote_when_ready' => (bool) ($workflowPolicies['auto_promote_when_ready'] ?? false),
            'require_approval_for_promotion' => (bool) ($workflowPolicies['require_approval_for_promotion'] ?? true) === false,
            'evaluation_promotable' => $evaluation->evaluation_status === 'promotable',
            'governance_score' => (float) ($evaluation->governance_score ?? 0) >= (float) ($workflowPolicies['auto_promotion_min_governance_score'] ?? 0.85),
            'shadow_success' => ! (bool) ($workflowPolicies['auto_promotion_requires_shadow_success'] ?? true)
                || $shadowRun?->decision_hint === 'ready_for_approval',
            'critical_drift_block' => ! ((bool) ($workflowPolicies['auto_promotion_block_on_critical_drift'] ?? true) && $criticalDrift),
            'critical_health_flags' => empty($criticalHealthFlags),
        ];

        $allowed = ! in_array(false, $guardRails, true);
        $reason = $allowed
            ? 'All auto-promotion guard rails passed.'
            : 'One or more auto-promotion guard rails failed.';

        return new AutoPromotionDecisionData(
            allowed: $allowed,
            reason: $reason,
            guardRailResults: $guardRails,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function attempt(?\App\Models\OrchestrationRun $orchestrationRun = null): array
    {
        $evaluation = CandidateEvaluation::query()
            ->where('evaluation_status', 'promotable')
            ->orderByDesc('governance_score')
            ->orderByDesc('evaluated_at')
            ->first();

        if ($evaluation === null) {
            $this->autoActionService->skipped(
                AutoActionType::AutoPromotionAttempt->value,
                'No promotable candidate available.',
                orchestrationRun: $orchestrationRun,
            );

            return ['status' => 'skipped', 'reason' => 'No promotable candidate available.'];
        }

        $decision = $this->decide($evaluation);

        if (! $decision->allowed) {
            $this->autoActionService->skipped(
                AutoActionType::AutoPromotionAttempt->value,
                $decision->reason,
                $evaluation->modelRegistry,
                $evaluation,
                orchestrationRun: $orchestrationRun,
                context: $decision->guardRailResults,
            );

            return [
                'status' => 'skipped',
                'reason' => $decision->reason,
                'guard_rails' => $decision->guardRailResults,
            ];
        }

        $promotion = $this->promotionService->promote(new PromoteCandidateRequestData(
            modelRegistryId: $evaluation->model_registry_id,
            force: false,
            reason: 'Auto promotion triggered by controlled orchestration.',
        ));

        $this->autoActionService->completed(
            AutoActionType::AutoPromotionCompleted->value,
            'Candidate promoted automatically after all guard rails passed.',
            $evaluation->modelRegistry,
            $evaluation,
            orchestrationRun: $orchestrationRun,
            context: $decision->guardRailResults,
        );

        return [
            'status' => 'completed',
            'reason' => $decision->reason,
            'guard_rails' => $decision->guardRailResults,
            'promotion' => $promotion,
        ];
    }
}
