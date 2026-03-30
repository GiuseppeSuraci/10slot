<?php

namespace App\Services\Governance;

class DriftRecommendationService
{
    /**
     * @param array<string, mixed> $delta
     * @return array<string, mixed>
     */
    public function recommend(string $level, array $delta): array
    {
        return match ($level) {
            'critical' => [
                'action' => 'consider_rollback_review',
                'details' => ['schedule_retraining', 'investigate_candidate_pool'],
                'delta_top20' => $delta['delta_top20'] ?? null,
            ],
            'warning' => [
                'action' => 'schedule_retraining',
                'details' => ['continue_monitoring', 'keep_current_active'],
                'delta_top20' => $delta['delta_top20'] ?? null,
            ],
            default => [
                'action' => 'continue_monitoring',
                'details' => ['keep_current_active'],
                'delta_top20' => $delta['delta_top20'] ?? null,
            ],
        };
    }
}
