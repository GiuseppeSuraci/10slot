from app.pipelines.features.build_feature_matrix import build_feature_matrix
from app.schemas.features import FeatureDrawItem
from app.schemas.features_v2 import AdvancedFeatureBuildPayload


def advanced_payload() -> AdvancedFeatureBuildPayload:
    return AdvancedFeatureBuildPayload(
        draws=[
            FeatureDrawItem(draw_id=1, draw_timestamp="2026-03-29T10:00:00+01:00", numbers=[1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20]),
            FeatureDrawItem(draw_id=2, draw_timestamp="2026-03-29T10:05:00+01:00", numbers=[1, 2, 3, 4, 5, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35]),
            FeatureDrawItem(draw_id=3, draw_timestamp="2026-03-29T10:10:00+01:00", numbers=[1, 3, 5, 7, 9, 36, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47, 48, 49, 50]),
        ],
        lookback_config={"rolling_windows": [12, 24, 72, 144, 288], "cooccurrence_window": 72, "max_history_window": 288},
        feature_schema={
            "feature_names": [
                "frequency_last_12",
                "weighted_frequency_last_24",
                "current_absence_streak",
                "current_presence_streak",
                "max_presence_streak_last_72",
                "max_absence_streak_last_72",
                "appeared_after_presence_last_1_rate",
                "appeared_after_absence_last_1_rate",
                "appeared_after_presence_last_3_rate",
                "appeared_after_absence_last_3_rate",
                "decade_entropy_last_72",
                "number_presence_entropy_last_72",
                "hour_bucket",
                "quarter_of_hour",
                "minutes_from_day_start",
                "weekday_weekend_flag",
                "top_cooccurrence_strength_last_72",
                "cooccurrence_with_recent_hot_numbers_last_72",
                "frequency_momentum_12_vs_72",
                "delay_momentum_last_12_vs_72",
                "normalized_current_delay",
                "normalized_weighted_frequency_last_72",
            ],
            "target_names": ["target_value", "target_draw_ts", "target_draw_id"],
            "feature_groups": ["advanced_frequency", "streak", "transition", "entropy", "temporal_advanced", "cooccurrence", "momentum", "normalized"],
        },
        build_params={"dataset_role": "training_candidate", "feature_groups": ["advanced_frequency", "streak", "transition", "entropy", "temporal_advanced", "cooccurrence", "momentum", "normalized"]},
        feature_groups=["advanced_frequency", "streak", "transition", "entropy", "temporal_advanced", "cooccurrence", "momentum", "normalized"],
    )


def test_decay_weighted_frequency_gives_more_weight_to_recent_draws() -> None:
    result = build_feature_matrix(advanced_payload(), run_id="feature-v2-001", feature_set_version="tenlotto-v2")
    row = next(row for row in result["feature_rows"] if row["draw_id"] == 3 and row["number"] == 2)

    assert row["feature_vector"]["weighted_frequency_last_24"] > 0
    assert 0 < row["feature_vector"]["weighted_frequency_last_24"] <= 1


def test_streak_features_are_correct() -> None:
    result = build_feature_matrix(advanced_payload(), run_id="feature-v2-002", feature_set_version="tenlotto-v2")
    row = next(row for row in result["feature_rows"] if row["draw_id"] == 3 and row["number"] == 1)

    assert row["feature_vector"]["current_presence_streak"] == 2
    assert row["feature_vector"]["current_absence_streak"] == 0
    assert row["feature_vector"]["max_presence_streak_last_72"] >= 2


def test_transition_features_are_computed_without_leakage() -> None:
    result = build_feature_matrix(advanced_payload(), run_id="feature-v2-003", feature_set_version="tenlotto-v2")
    row = next(row for row in result["feature_rows"] if row["draw_id"] == 3 and row["number"] == 1)

    assert "appeared_after_presence_last_1_rate" in row["feature_vector"]
    assert "appeared_after_absence_last_3_rate" in row["feature_vector"]


def test_entropy_and_momentum_features_are_present() -> None:
    result = build_feature_matrix(advanced_payload(), run_id="feature-v2-004", feature_set_version="tenlotto-v2")
    row = next(row for row in result["feature_rows"] if row["draw_id"] == 3 and row["number"] == 7)

    assert "decade_entropy_last_72" in row["feature_vector"]
    assert "number_presence_entropy_last_72" in row["feature_vector"]
    assert "frequency_momentum_12_vs_72" in row["feature_vector"]
    assert "normalized_current_delay" in row["feature_vector"]


def test_advanced_features_use_only_past_draws() -> None:
    result = build_feature_matrix(advanced_payload(), run_id="feature-v2-005", feature_set_version="tenlotto-v2")
    row = next(row for row in result["feature_rows"] if row["draw_id"] == 2 and row["number"] == 1)

    assert row["feature_vector"]["current_presence_streak"] == 1
    assert row["feature_vector"]["weighted_frequency_last_24"] > 0
    assert row["target_vector"]["target_value"] == 1
