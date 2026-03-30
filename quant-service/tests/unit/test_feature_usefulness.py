from app.pipelines.features.feature_set_comparison import compare_feature_sets
from app.pipelines.features.feature_usefulness import analyze_feature_usefulness


def sample_feature_rows() -> list[dict]:
    rows = []
    for index in range(20):
        rows.append(
            {
                "feature_vector": {
                    "weighted_frequency_last_72": 0.8 if index % 2 == 0 else 0.1,
                    "normalized_weighted_frequency_last_72": 0.8 if index % 2 == 0 else 0.1,
                    "current_presence_streak": 3 if index % 2 == 0 else 0,
                    "review_feature": None if index < 12 else 0.2,
                }
            }
        )
    return rows


def test_feature_usefulness_marks_redundant_or_weak_features() -> None:
    result = analyze_feature_usefulness(
        feature_rows=sample_feature_rows(),
        feature_schema={
            "feature_names": [
                "weighted_frequency_last_72",
                "normalized_weighted_frequency_last_72",
                "current_presence_streak",
                "review_feature",
            ]
        },
    )

    items = {item["feature_name"]: item for item in result["items"]}
    assert items["normalized_weighted_frequency_last_72"]["recommendation"] == "redundant"
    assert items["review_feature"]["null_ratio"] > 0.4


def test_feature_set_comparison_detects_schema_differences() -> None:
    result = compare_feature_sets(
        {
            "comparison_scope": "schema_metadata",
            "primary": {
                "feature_schema": {"feature_names": ["a", "b", "c"]},
                "feature_groups": ["frequency", "streak"],
                "feature_metadata_summary": {"global_null_ratio": 0.1, "global_sparsity_ratio": 0.3},
                "build_completeness": 0.8,
            },
            "secondary": {
                "feature_schema": {"feature_names": ["a", "b"]},
                "feature_groups": ["frequency"],
                "feature_metadata_summary": {"global_null_ratio": 0.2, "global_sparsity_ratio": 0.35},
                "build_completeness": 0.7,
            },
        }
    )

    assert result["comparison"]["primary_feature_count"] == 3
    assert "c" in result["comparison"]["added_features"]
    assert result["comparison"]["build_completeness_delta"] > 0
