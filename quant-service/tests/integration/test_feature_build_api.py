from fastapi.testclient import TestClient

from app.main import app

client = TestClient(app)


def feature_request_payload() -> dict:
    return {
        "contract_version": "v1",
        "request_id": "feature-api-001",
        "run_id": "run-feature-api-001",
        "feature_set_version": "tenlotto-5m-feature-v1-default",
        "dataset_range": {
            "start_ts": "2026-03-29T10:00:00+01:00",
            "end_ts": "2026-03-29T10:10:00+01:00",
        },
        "payload": {
            "draws": [
                {
                    "draw_id": 1,
                    "draw_timestamp": "2026-03-29T10:00:00+01:00",
                    "numbers": [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20],
                },
                {
                    "draw_id": 2,
                    "draw_timestamp": "2026-03-29T10:05:00+01:00",
                    "numbers": [1, 3, 5, 7, 9, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35],
                },
            ],
            "lookback_config": {
                "rolling_windows": [12, 24, 72, 144, 288],
                "cooccurrence_window": 72,
                "max_history_window": 288,
            },
            "feature_schema": {
                "feature_names": [
                    "frequency_last_12",
                    "current_delay",
                    "cooccurrence_strength_last_72",
                ],
                "target_names": ["target_value", "target_draw_ts", "target_draw_id"],
            },
            "build_params": {"dataset_role": "training_candidate", "cooccurrence_top_k": 10},
        },
        "meta": {},
    }


def test_feature_health_endpoint() -> None:
    response = client.get("/api/v1/features/health")

    assert response.status_code == 200
    assert response.json()["payload"]["point_in_time_safe"] is True


def test_feature_build_endpoint() -> None:
    response = client.post("/api/v1/features/build", json=feature_request_payload())

    assert response.status_code == 200
    assert response.json()["payload"]["total_rows_generated"] == 180


def test_validate_no_leakage_endpoint() -> None:
    response = client.post("/api/v1/features/validate-no-leakage", json=feature_request_payload())

    assert response.status_code == 200
    assert response.json()["payload"]["passed"] is True
