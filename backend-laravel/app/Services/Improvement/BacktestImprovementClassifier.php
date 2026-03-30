<?php

namespace App\Services\Improvement;

use App\Enums\ImprovementClassification;
use App\Enums\ImprovementSignificance;

class BacktestImprovementClassifier
{
    /**
     * @param  array<string, mixed>  $comparison
     * @return array{classification:string,significance:string,decision_hint:string}
     */
    public function classify(array $comparison): array
    {
        $deltas = $comparison['delta_metrics'] ?? [];
        $stability = $comparison['stability'] ?? [];
        if (($comparison['comparison_reference'] ?? 'resolved') === 'missing') {
            return [
                'classification' => ImprovementClassification::NoMeaningfulChange->value,
                'significance' => ImprovementSignificance::Low->value,
                'decision_hint' => 'needs_more_data',
            ];
        }

        $deltaHit20 = (float) ($deltas['delta_avg_hit_rate_top_20'] ?? 0.0);
        $deltaPrecision20 = (float) ($deltas['delta_avg_precision_top_20'] ?? 0.0);
        $deltaBenchmark20 = (float) ($deltas['delta_benchmark_avg_top_20'] ?? 0.0);
        $stabilityScore = (float) ($stability['stability_score'] ?? 0.0);
        $consistencyRatio = (float) ($stability['window_consistency_ratio'] ?? 0.0);
        $confidence = (float) ($comparison['confidence_score'] ?? 0.0);

        if (
            $deltaHit20 >= 0.03
            && $deltaBenchmark20 > 0.00
            && $deltaPrecision20 >= -0.01
            && $stabilityScore >= 0.65
            && $consistencyRatio >= 0.60
        ) {
            return [
                'classification' => ImprovementClassification::StableImprovement->value,
                'significance' => $confidence >= 0.75 || $deltaHit20 >= 0.06
                    ? ImprovementSignificance::High->value
                    : ImprovementSignificance::Medium->value,
                'decision_hint' => 'promising_candidate',
            ];
        }

        if (
            $deltaHit20 > 0.01
            && ($deltaBenchmark20 > -0.01 || $deltaPrecision20 >= 0)
        ) {
            return [
                'classification' => ImprovementClassification::NoisyImprovement->value,
                'significance' => $confidence >= 0.55
                    ? ImprovementSignificance::Medium->value
                    : ImprovementSignificance::Low->value,
                'decision_hint' => 'continue_testing',
            ];
        }

        if (
            $deltaHit20 < -0.02
            || $deltaBenchmark20 < -0.02
            || ($deltaPrecision20 < -0.02 && $stabilityScore < 0.55)
        ) {
            return [
                'classification' => ImprovementClassification::Regression->value,
                'significance' => abs($deltaHit20) >= 0.05 || abs($deltaBenchmark20) >= 0.05
                    ? ImprovementSignificance::High->value
                    : ImprovementSignificance::Medium->value,
                'decision_hint' => 'regression_warning',
            ];
        }

        return [
            'classification' => ImprovementClassification::NoMeaningfulChange->value,
            'significance' => ImprovementSignificance::Low->value,
            'decision_hint' => ($comparison['comparison_reference'] ?? 'resolved') === 'missing'
                ? 'needs_more_data'
                : 'continue_testing',
        ];
    }
}
