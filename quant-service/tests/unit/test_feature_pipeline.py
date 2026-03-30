from app.pipelines.features.build_feature_matrix import build_feature_matrix
from app.schemas.features import FeatureBuildPayload, FeatureDrawItem


def sample_payload() -> FeatureBuildPayload:
    return FeatureBuildPayload(
        draws=[
            FeatureDrawItem(
                draw_id=1,
                draw_timestamp="2026-03-29T10:00:00+01:00",
                numbers=[1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20],
            ),
            FeatureDrawItem(
                draw_id=2,
                draw_timestamp="2026-03-29T10:05:00+01:00",
                numbers=[1, 3, 5, 7, 9, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35],
            ),
            FeatureDrawItem(
                draw_id=3,
                draw_timestamp="2026-03-29T10:10:00+01:00",
                numbers=[2, 4, 6, 8, 10, 36, 37, 38, 39, 40, 41, 42, 43, 44, 45, 46, 47, 48, 49, 50],
            ),
        ],
        lookback_config={
            "rolling_windows": [12, 24, 72, 144, 288],
            "cooccurrence_window": 72,
            "max_history_window": 288,
        },
        feature_schema={
            "feature_names": [
                "frequency_last_12",
                "frequency_last_24",
                "frequency_last_72",
                "frequency_last_144",
                "frequency_last_288",
                "current_delay",
                "average_delay_last_72",
                "average_delay_last_144",
                "delay_zscore_last_144",
                "appeared_in_previous_draw",
                "appeared_in_last_3_draws",
                "appeared_in_last_5_draws",
                "appeared_in_last_10_draws",
                "decade_index",
                "low_high_bucket",
                "draw_hour",
                "draw_minute",
                "weekday_index",
                "cooccurrence_strength_last_72",
                "local_presence_ratio_last_72",
                "local_presence_ratio_last_144",
            ],
            "target_names": ["target_value", "target_draw_ts", "target_draw_id"],
        },
        build_params={"dataset_role": "training_candidate", "cooccurrence_top_k": 10},
    )


def test_build_feature_matrix_generates_expected_rows() -> None:
    result = build_feature_matrix(sample_payload(), run_id="feature-run-001", feature_set_version="tenlotto-v1")

    assert result["status"] == "completed"
    assert result["total_draws_processed"] == 3
    assert result["total_rows_generated"] == 270
    assert len(result["feature_rows"]) == 270


def test_feature_vector_contains_required_fields_and_targets() -> None:
    result = build_feature_matrix(sample_payload(), run_id="feature-run-002", feature_set_version="tenlotto-v1")
    row = next(row for row in result["feature_rows"] if row["draw_id"] == 2 and row["number"] == 1)

    assert "frequency_last_12" in row["feature_vector"]
    assert "cooccurrence_strength_last_72" in row["feature_vector"]
    assert row["target_vector"]["target_value"] == 1


def test_first_rows_handle_incomplete_history_safely() -> None:
    result = build_feature_matrix(sample_payload(), run_id="feature-run-003", feature_set_version="tenlotto-v1")
    row = next(row for row in result["feature_rows"] if row["draw_id"] == 1 and row["number"] == 1)

    assert row["feature_vector"]["frequency_last_12"] == 0
    assert row["feature_vector"]["current_delay"] == 0
    assert row["feature_vector"]["delay_zscore_last_144"] is None
    assert result["completeness_ratio"] is not None
