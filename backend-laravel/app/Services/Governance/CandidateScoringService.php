<?php

namespace App\Services\Governance;

use App\DTOs\Governance\CandidateEvaluationResultData;
use App\Enums\CandidateEvaluationStatus;
use App\Enums\DecisionHintType;

class CandidateScoringService
{
    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $settings
     */
    public function score(array $payload, array $settings): CandidateEvaluationResultData
    {
        $classification = (string) ($payload['latest_classification'] ?? 'no_meaningful_change');
        $benchmarkDelta = (float) ($payload['avg_benchmark_delta_top_20'] ?? 0.0);
        $stabilityScore = round((float) ($payload['stability_score'] ?? 0.0), 4);
        $confidenceScore = round((float) ($payload['confidence_score'] ?? 0.0), 4);
        $healthFlags = $payload['health_flags'] ?? [];
        $totalWindows = (int) ($payload['total_windows'] ?? 0);

        $classificationScore = match ($classification) {
            'stable_improvement' => 1.0,
            'noisy_improvement' => 0.65,
            'no_meaningful_change' => 0.35,
            'regression' => 0.0,
            default => 0.25,
        };

        $benchmarkScore = round(max(0.0, min(1.0, ($benchmarkDelta + 0.10) / 0.20)), 4);
        $promotableScore = round(
            ($classificationScore * 0.40)
            + ($benchmarkScore * 0.25)
            + ($stabilityScore * 0.20)
            + ($confidenceScore * 0.15),
            4
        );
        $governanceScore = round(
            ($promotableScore * 0.35)
            + ($stabilityScore * 0.25)
            + ($benchmarkScore * 0.20)
            + ($confidenceScore * 0.20),
            4
        );

        $criticalFlags = collect($healthFlags)->intersect(['regression_warning', 'unstable_run', 'benchmark_weakness'])->count();

        $eligibility = [
            'has_completed_backtest' => (bool) ($payload['has_completed_backtest'] ?? false),
            'has_run_report' => (bool) ($payload['has_run_report'] ?? false),
            'has_candidate_signals' => (bool) ($payload['has_candidate_signals'] ?? false),
        ];

        $allEligibilityPassed = collect($eligibility)->every(static fn ($value) => $value === true);

        if (
            $classification === 'regression'
            || $benchmarkDelta <= (float) $settings['reject_benchmark_delta_threshold']
            || $criticalFlags >= 2
        ) {
            return new CandidateEvaluationResultData(
                CandidateEvaluationStatus::Rejected->value,
                $governanceScore,
                $promotableScore,
                $stabilityScore,
                $benchmarkScore,
                $confidenceScore,
                DecisionHintType::RejectCandidate->value,
                'Latest candidate signal is regressive or benchmark position is materially weak.',
                [
                    'eligibility' => $eligibility,
                    'metrics' => $this->metricGateSummary($stabilityScore, $confidenceScore, $benchmarkScore, $governanceScore, $settings),
                ],
                [
                    'classification' => $classification,
                    'health_flags' => $healthFlags,
                    'critical_flags_count' => $criticalFlags,
                ],
            );
        }

        if (
            $allEligibilityPassed
            && $classification === 'stable_improvement'
            && $stabilityScore >= (float) $settings['minimum_stability_score']
            && $confidenceScore >= (float) $settings['minimum_confidence_score']
            && $benchmarkScore >= (float) $settings['minimum_benchmark_score']
            && $governanceScore >= (float) $settings['promotable_governance_score']
            && $criticalFlags === 0
        ) {
            return new CandidateEvaluationResultData(
                CandidateEvaluationStatus::Promotable->value,
                $governanceScore,
                $promotableScore,
                $stabilityScore,
                $benchmarkScore,
                $confidenceScore,
                DecisionHintType::PromoteManually->value,
                'Candidate passes eligibility, benchmark and stability gates.',
                [
                    'eligibility' => $eligibility,
                    'metrics' => $this->metricGateSummary($stabilityScore, $confidenceScore, $benchmarkScore, $governanceScore, $settings),
                ],
                [
                    'classification' => $classification,
                    'health_flags' => $healthFlags,
                    'total_windows' => $totalWindows,
                ],
            );
        }

        if (
            $classification === 'noisy_improvement'
            || $classification === 'stable_improvement'
            || in_array('insufficient_windows', $healthFlags, true)
            || in_array('comparable_baseline_missing', $healthFlags, true)
            || $totalWindows < (int) $settings['watchlist_window_threshold']
        ) {
            return new CandidateEvaluationResultData(
                CandidateEvaluationStatus::Watchlist->value,
                $governanceScore,
                $promotableScore,
                $stabilityScore,
                $benchmarkScore,
                $confidenceScore,
                DecisionHintType::NeedsMoreData->value,
                'Candidate shows some promise but still lacks enough stability or evidence.',
                [
                    'eligibility' => $eligibility,
                    'metrics' => $this->metricGateSummary($stabilityScore, $confidenceScore, $benchmarkScore, $governanceScore, $settings),
                ],
                [
                    'classification' => $classification,
                    'health_flags' => $healthFlags,
                    'total_windows' => $totalWindows,
                ],
            );
        }

        return new CandidateEvaluationResultData(
            CandidateEvaluationStatus::NotPromotable->value,
            $governanceScore,
            $promotableScore,
            $stabilityScore,
            $benchmarkScore,
            $confidenceScore,
            DecisionHintType::ContinueTesting->value,
            'Candidate does not currently pass the governance gates for promotion.',
            [
                'eligibility' => $eligibility,
                'metrics' => $this->metricGateSummary($stabilityScore, $confidenceScore, $benchmarkScore, $governanceScore, $settings),
            ],
            [
                'classification' => $classification,
                'health_flags' => $healthFlags,
                'total_windows' => $totalWindows,
            ],
        );
    }

    /**
     * @return array<string, bool|float>
     */
    private function metricGateSummary(float $stabilityScore, float $confidenceScore, float $benchmarkScore, float $governanceScore, array $settings): array
    {
        return [
            'passes_stability_gate' => $stabilityScore >= (float) $settings['minimum_stability_score'],
            'passes_confidence_gate' => $confidenceScore >= (float) $settings['minimum_confidence_score'],
            'passes_benchmark_gate' => $benchmarkScore >= (float) $settings['minimum_benchmark_score'],
            'passes_governance_gate' => $governanceScore >= (float) $settings['promotable_governance_score'],
            'minimum_stability_score' => (float) $settings['minimum_stability_score'],
            'minimum_confidence_score' => (float) $settings['minimum_confidence_score'],
            'minimum_benchmark_score' => (float) $settings['minimum_benchmark_score'],
            'promotable_governance_score' => (float) $settings['promotable_governance_score'],
        ];
    }
}
