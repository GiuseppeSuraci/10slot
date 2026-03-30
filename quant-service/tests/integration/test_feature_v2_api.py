from fastapi.testclient import TestClient

from app.main import app

client = TestClient(app)


def advanced_feature_request_payload() -> dict:
    return {
        "contract_version": "v1",
        "request_id": "feature-v2-api-001",
        "run_id": "run-feature-v2-api-001",
        "feature_set_version": "tenlotto-5m-feature-v2-default",
        "dataset_range": {
            "start_ts": "2026-03-29T10:00:00+01:00",
            "end_ts": "2026-03-29T10:10:00+01:00",
        },
        "payload": {
            "draws": [
                {"draw_id": 1, "draw_timestamp": "2026-03-29T10:00:00+01:00", "numbers": [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20]},
                {"draw_id": 2, "draw_timestamp": "2026-03-29T10:05:00+01:00", "numbers": [1, 2, 3, 4, 5, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35]},
            ],
            "lookback_config": {"rolling_windows": [12, 24, 72, 144, 288], "cooccurrence_window": 72, "max_history_window": 288},
            "feature_schema": {
                "feature_names": ["frequency_last_12", "weighted_frequency_last_72", "current_presence_streak", "decade_entropy_last_72"],
                "target_names": ["target_value", "target_draw_ts", "target_draw_id"],
                "feature_groups": ["advanced_frequency", "streak", "entropy"],
            },
            "build_params": {"dataset_role": "training_candidate", "feature_groups": ["advanced_frequency", "streak", "entropy"]},
            "feature_groups": ["advanced_frequency", "streak", "entropy"],
        },
        "meta": {},
    }


def test_feature_build_advanced_endpoint() -> None:
    response = client.post("/api/v1/features/build-advanced", json=advanced_feature_request_payload())

    assert response.status_code == 200
    assert response.json()["payload"]["feature_metadata_summary"]["total_feature_count"] == 4


def test_feature_usefulness_endpoint() -> None:
    build_response = client.post("/api/v1/features/build-advanced", json=advanced_feature_request_payload()).json()["payload"]
    response = client.post(
        "/api/v1/features/analyze-usefulness",
        json={
            "contract_version": "v1",
            "request_id": "usefulness-api-001",
            "feature_set_version": "tenlotto-v2",
            "payload": {
                "feature_rows": build_response["feature_rows"],
                "feature_schema": build_response["schema_summary"],
                "method": "variance_redundancy_v1",
            },
            "meta": {},
        },
    )

    assert response.status_code == 200
    assert response.json()["payload"]["summary"]["feature_count"] >= 1


def test_compare_feature_sets_endpoint() -> None:
    response = client.post(
        "/api/v1/features/compare-feature-sets",
        json={
            "contract_version": "v1",
            "request_id": "feature-compare-api-001",
            "payload": {
                "comparison_scope": "schema_metadata",
                "primary": {
                    "feature_schema": {"feature_names": ["a", "b", "c"]},
                    "feature_groups": ["advanced_frequency", "streak"],
                    "feature_metadata_summary": {"global_null_ratio": 0.1, "global_sparsity_ratio": 0.2},
                    "build_completeness": 0.9,
                },
                "secondary": {
                    "feature_schema": {"feature_names": ["a", "b"]},
                    "feature_groups": ["advanced_frequency"],
                    "feature_metadata_summary": {"global_null_ratio": 0.2, "global_sparsity_ratio": 0.3},
                    "build_completeness": 0.8,
                },
            },
            "meta": {},
        },
    )

    assert response.status_code == 200
    assert response.json()["payload"]["comparison"]["primary_feature_count"] == 3
