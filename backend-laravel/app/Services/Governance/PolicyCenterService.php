<?php

namespace App\Services\Governance;

use App\DTOs\Governance\UpdatePolicyRuleData;
use App\Repositories\PolicyRuleRepository;
use App\Services\AuditLogService;
use Illuminate\Support\Str;

class PolicyCenterService
{
    public function __construct(
        private readonly PolicyRuleRepository $policyRuleRepository,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function defaults(): array
    {
        return [
            'governance' => [
                'minimum_stability_score' => 0.65,
                'minimum_confidence_score' => 0.60,
                'minimum_benchmark_score' => 0.55,
                'promotable_governance_score' => 0.70,
                'reject_benchmark_delta_threshold' => -0.05,
                'watchlist_window_threshold' => 3,
            ],
            'shadow' => [
                'minimum_shadow_observations' => 3,
                'shadow_ready_confidence_threshold' => 0.10,
            ],
            'monitoring' => [
                'active_monitor_warning_threshold' => 0.50,
                'active_monitor_critical_threshold' => 0.20,
                'drift_warning_delta_top20' => -0.03,
                'drift_critical_delta_top20' => -0.08,
                'drift_minimum_recent_snapshots' => 3,
            ],
            'workflow' => [
                'auto_open_approval_request' => true,
                'auto_promote_when_ready' => false,
                'approval_request_expiry_hours' => 48,
                'require_approval_for_promotion' => true,
                'auto_promotion_min_governance_score' => 0.85,
                'auto_promotion_requires_shadow_success' => true,
                'auto_promotion_block_on_critical_drift' => true,
            ],
            'housekeeping' => [
                'retention_days_orchestration_logs' => 30,
                'retention_days_monitor_events' => 30,
                'retention_days_run_reports_noncritical' => 30,
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        $defaults = $this->defaults();

        foreach ($defaults as $group => $rules) {
            foreach ($rules as $key => $value) {
                $existing = $this->policyRuleRepository->find($group, $key);

                if ($existing === null) {
                    $this->policyRuleRepository->upsert($group, $key, [
                        'id' => (string) Str::uuid(),
                        'policy_value' => ['value' => $value],
                        'value_type' => is_bool($value) ? 'boolean' : (is_int($value) ? 'integer' : 'float'),
                        'description' => 'Policy rule for '.$group.'.'.$key,
                        'is_active' => true,
                    ]);
                    continue;
                }

                if (! $existing->is_active) {
                    $existing->forceFill(['is_active' => true])->save();
                }
            }
        }

        return $this->policyRuleRepository->grouped()
            ->mapWithKeys(static fn ($rules, $group) => [
                $group => $rules->mapWithKeys(static fn ($rule) => [
                    $rule->policy_key => $rule->policy_value['value'] ?? null,
                ])->all(),
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function group(string $group): array
    {
        $all = $this->all();

        return $all[$group] ?? [];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function update(UpdatePolicyRuleData $data): array
    {
        foreach ($data->updates as $update) {
            $group = (string) $update['policy_group'];
            $key = (string) $update['policy_key'];
            $value = $update['policy_value'];

            $before = $this->group($group)[$key] ?? null;

            $rule = $this->policyRuleRepository->upsert($group, $key, [
                'policy_value' => ['value' => $value],
                'value_type' => is_bool($value) ? 'boolean' : (is_int($value) ? 'integer' : 'float'),
                'description' => isset($update['description']) ? (string) $update['description'] : 'Policy rule for '.$group.'.'.$key,
                'is_active' => true,
            ]);

            $this->auditLogService->log(
                action: 'policy.updated',
                entityType: 'policy_rule',
                entityId: $rule->id,
                before: ['value' => $before],
                after: ['value' => $value],
                context: ['policy_group' => $group, 'policy_key' => $key],
            );
        }

        return $this->all();
    }
}
