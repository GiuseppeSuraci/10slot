<?php

namespace App\Services\Improvement;

class RunHealthService
{
    /**
     * @param  array<string, mixed>  $comparison
     * @return array<int, string>
     */
    public function determineFlags(array $comparison): array
    {
        $flags = [];
        $primary = $comparison['primary_metrics'] ?? [];
        $secondary = $comparison['secondary_metrics'] ?? [];
        $deltas = $comparison['delta_metrics'] ?? [];
        $stability = $comparison['stability'] ?? [];
        $confidence = (float) ($comparison['confidence_score'] ?? 0.0);

        if (($primary['total_windows'] ?? 0) < 3) {
            $flags[] = 'insufficient_windows';
        }

        if (($comparison['comparison_reference'] ?? 'resolved') === 'missing') {
            $flags[] = 'comparable_baseline_missing';
        }

        if (($stability['stability_score'] ?? 0) < 0.55 || ($stability['window_spread'] ?? 0) > 0.30) {
            $flags[] = 'unstable_run';
        }

        if (($primary['benchmark_avg_delta_top_20'] ?? 0) <= 0.02) {
            $flags[] = 'benchmark_weakness';
        }

        if ($confidence < 0.55) {
            $flags[] = 'weak_signal';
        }

        if (
            ($comparison['classification'] ?? null) === 'stable_improvement'
            && $confidence >= 0.70
            && ($deltas['delta_benchmark_avg_top_20'] ?? 0) > 0.03
        ) {
            $flags[] = 'strong_signal';
        }

        if (
            ($comparison['classification'] ?? null) === 'regression'
            || (($deltas['delta_avg_hit_rate_top_20'] ?? 0) < 0 && ($secondary['avg_hit_rate_top_20'] ?? 0) > 0)
        ) {
            $flags[] = 'regression_warning';
        }

        return array_values(array_unique($flags));
    }
}
