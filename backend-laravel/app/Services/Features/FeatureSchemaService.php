<?php

namespace App\Services\Features;

class FeatureSchemaService
{
    /**
     * @return array<string, mixed>
     */
    public function defaultV1Schema(): array
    {
        return [
            'name' => 'tenlotto_5m_feature_set_v1',
            'feature_names' => [
                'frequency_last_12',
                'frequency_last_24',
                'frequency_last_72',
                'frequency_last_144',
                'frequency_last_288',
                'current_delay',
                'average_delay_last_72',
                'average_delay_last_144',
                'delay_zscore_last_144',
                'appeared_in_previous_draw',
                'appeared_in_last_3_draws',
                'appeared_in_last_5_draws',
                'appeared_in_last_10_draws',
                'decade_index',
                'low_high_bucket',
                'draw_hour',
                'draw_minute',
                'weekday_index',
                'cooccurrence_strength_last_72',
                'local_presence_ratio_last_72',
                'local_presence_ratio_last_144',
            ],
            'target_names' => [
                'target_value',
                'target_draw_ts',
                'target_draw_id',
            ],
            'nullable_features' => [
                'delay_zscore_last_144',
            ],
            'notes' => [
                'All features are built using only draws with timestamp strictly lower than the target draw.',
                'Rows are generated even when history is incomplete; completeness_ratio captures historical coverage.',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultLookbackConfig(): array
    {
        return [
            'rolling_windows' => [12, 24, 72, 144, 288],
            'cooccurrence_window' => 72,
            'max_history_window' => 288,
            'generate_with_incomplete_history' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultBuildParams(): array
    {
        return [
            'dataset_role' => 'training_candidate',
            'point_in_time_safe' => true,
            'cooccurrence_top_k' => 10,
        ];
    }
}
