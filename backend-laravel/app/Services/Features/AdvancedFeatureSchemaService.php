<?php

namespace App\Services\Features;

class AdvancedFeatureSchemaService
{
    /**
     * @return array<string, mixed>
     */
    public function defaultV2Schema(): array
    {
        return [
            'name' => 'tenlotto_5m_feature_set_v2',
            'feature_groups' => [
                'frequency',
                'delay',
                'recency',
                'static_buckets',
                'temporal_base',
                'cooccurrence_v1',
                'presence_ratio',
                'advanced_frequency',
                'streak',
                'transition',
                'entropy',
                'temporal_advanced',
                'cooccurrence_v2',
                'momentum',
                'normalized',
            ],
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
                'weighted_frequency_last_24',
                'weighted_frequency_last_72',
                'weighted_frequency_last_144',
                'current_absence_streak',
                'current_presence_streak',
                'max_presence_streak_last_72',
                'max_absence_streak_last_72',
                'appeared_after_presence_last_1_rate',
                'appeared_after_absence_last_1_rate',
                'appeared_after_presence_last_3_rate',
                'appeared_after_absence_last_3_rate',
                'decade_entropy_last_72',
                'decade_entropy_last_144',
                'number_presence_entropy_last_72',
                'hour_bucket',
                'quarter_of_hour',
                'minutes_from_day_start',
                'weekday_weekend_flag',
                'top_cooccurrence_strength_last_72',
                'top_cooccurrence_strength_last_144',
                'cooccurrence_with_recent_hot_numbers_last_72',
                'frequency_momentum_12_vs_72',
                'frequency_momentum_24_vs_144',
                'delay_momentum_last_12_vs_72',
                'normalized_current_delay',
                'normalized_frequency_last_72',
                'normalized_weighted_frequency_last_72',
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
                'Decay-weighted frequencies use exponential decay with factor 0.9, giving more weight to recent draws.',
                'All transition and streak features use only history strictly earlier than the target draw.',
                'Entropy features are normalized in [0,1] for interpretability and comparability across windows.',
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
            'cooccurrence_window' => 144,
            'max_history_window' => 288,
            'generate_with_incomplete_history' => true,
            'decay_factor' => 0.9,
            'entropy_windows' => [72, 144],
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
            'schema_version' => 'v2',
            'feature_groups' => $this->defaultV2Schema()['feature_groups'],
        ];
    }
}
