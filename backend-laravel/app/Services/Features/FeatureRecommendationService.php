<?php

namespace App\Services\Features;

class FeatureRecommendationService
{
    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    public function summarize(array $items): array
    {
        $counts = [];
        foreach ($items as $item) {
            $recommendation = (string) ($item['recommendation'] ?? 'review');
            $counts[$recommendation] = ($counts[$recommendation] ?? 0) + 1;
        }

        return [
            'recommendation_counts' => $counts,
            'strong_features' => array_values(array_map(
                static fn (array $item) => $item['feature_name'],
                array_filter($items, static fn (array $item) => ($item['recommendation'] ?? null) === 'strong')
            )),
        ];
    }
}
