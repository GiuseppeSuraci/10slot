<?php

namespace App\Services\Governance;

use Illuminate\Support\Collection;

class ShadowComparisonService
{
    /**
     * @param array<string, mixed> $activePayload
     * @param array<string, mixed> $candidatePayload
     * @param array<string, mixed>|null $comparisonPayload
     * @return array<string, mixed>
     */
    public function compare(array $activePayload, array $candidatePayload, ?array $comparisonPayload = null): array
    {
        $activeScore = $this->extractComparableScore($activePayload);
        $candidateScore = $this->extractComparableScore($candidatePayload);

        return array_merge([
            'active_score' => $activeScore,
            'candidate_score' => $candidateScore,
            'delta' => $candidateScore - $activeScore,
            'winner' => $candidateScore > $activeScore ? 'candidate' : ($candidateScore < $activeScore ? 'active' : 'tie'),
        ], $comparisonPayload ?? []);
    }

    /**
     * @param Collection<int, \App\Models\ShadowObservation> $observations
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    public function summarize(Collection $observations, array $settings): array
    {
        $minimumObservations = (int) ($settings['minimum_shadow_observations'] ?? 3);
        $readyThreshold = (float) ($settings['shadow_ready_confidence_threshold'] ?? 0.10);

        $comparisons = $observations->map(fn ($observation) => $observation->comparison_json ?? []);
        $candidateAdvantageCount = $comparisons->where('winner', 'candidate')->count();
        $activeAdvantageCount = $comparisons->where('winner', 'active')->count();
        $tieCount = $comparisons->where('winner', 'tie')->count();
        $averageDelta = (float) round((float) $comparisons->avg('delta'), 4);
        $confidenceTrend = (float) round(min(1, abs($averageDelta) + (($candidateAdvantageCount - $activeAdvantageCount) / max(1, $observations->count()))), 4);

        $decisionHint = 'continue_shadow';
        if ($observations->count() < $minimumObservations) {
            $decisionHint = 'insufficient_observations';
        } elseif ($averageDelta >= $readyThreshold && $candidateAdvantageCount > $activeAdvantageCount) {
            $decisionHint = 'ready_for_approval';
        } elseif ($averageDelta < 0 && $activeAdvantageCount >= $candidateAdvantageCount) {
            $decisionHint = 'shadow_failed';
        }

        return [
            'observations_count' => $observations->count(),
            'candidate_advantage_count' => $candidateAdvantageCount,
            'active_advantage_count' => $activeAdvantageCount,
            'tie_count' => $tieCount,
            'avg_candidate_delta' => $averageDelta,
            'confidence_trend' => $confidenceTrend,
            'decision_hint' => $decisionHint,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function extractComparableScore(array $payload): float
    {
        foreach (['score', 'avg_hit_rate_top_20', 'top_20_hit_rate', 'value'] as $key) {
            if (isset($payload[$key]) && is_numeric($payload[$key])) {
                return (float) $payload[$key];
            }
        }

        return 0.0;
    }
}
