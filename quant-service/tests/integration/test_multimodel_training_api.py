from __future__ import annotations

from fastapi.testclient import TestClient

from app.main import app


client = TestClient(app)


def _feature_rows() -> list[dict]:
    rows = []
    for draw_index in range(5):
        draw_ts = f"2026-03-29T10:{draw_index * 5:02d}:00+00:00"
        for number in range(1, 11):
            rows.append(
                {
                    "draw_id": draw_index + 1,
                    "number": number,
                    "feature_vector": {
                        "frequency_last_12": 1.0 if number <= 3 else 0.0,
                        "frequency_last_72": 2.0 if number <= 3 else 1.0,
                        "current_delay": 0.0 if number <= 3 else 4.0,
                    },
                    "target_vector": {
                        "target_value": 1 if number <= 3 else 0,
                        "target_draw_ts": draw_ts,
                        "target_draw_id": draw_index + 1,
                    },
                }
            )
    return rows


def test_multimodel_training_runs_all_requested_algorithms():
    response = client.post(
        "/api/v1/training/run-multimodel",
        json={
            "contract_version": "v1",
            "request_id": "test-multimodel",
            "run_id": "test-multimodel",
            "feature_set_version": "tenlotto-v2",
            "dataset_range": {},
            "payload": {
                "feature_rows": _feature_rows(),
                "benchmark_config": {"benchmarks": []},
                "training_config": {"validation_holdout_fraction": 0.2},
                "model_config": {"n_estimators": 10, "n_jobs": 1},
                "algorithms": ["logistic_regression", "random_forest", "lightgbm", "xgboost"],
                "calibration_enabled": False,
            },
            "meta": {},
        },
    )
    assert response.status_code == 200
    payload = response.json()["payload"]
    assert payload["summary"]["total_runs"] == 4


def test_compare_runs_endpoint():
    response = client.post(
        "/api/v1/training/compare-runs",
        json={
            "contract_version": "v1",
            "request_id": "compare-runs",
            "run_id": "compare-runs",
            "feature_set_version": "tenlotto-v2",
            "dataset_range": {},
            "payload": {
                "comparison_scope": "same_feature_set_multi_model",
                "primary_run": {
                    "training_run_id": "run-1",
                    "algorithm_family": "xgboost",
                    "feature_set_version_id": 2,
                    "metrics": {"top_20_hit_rate": 0.4, "top_10_hit_rate": 0.2, "benchmark_avg_delta_top_20": 0.1, "brier_score": 0.12},
                },
                "secondary_run": {
                    "training_run_id": "run-2",
                    "algorithm_family": "logistic_regression",
                    "feature_set_version_id": 2,
                    "metrics": {"top_20_hit_rate": 0.3, "top_10_hit_rate": 0.15, "benchmark_avg_delta_top_20": 0.05, "brier_score": 0.18},
                },
            },
            "meta": {},
        },
    )
    assert response.status_code == 200
    assert response.json()["payload"]["comparison"]["champion_side"] == "primary"


def test_calibrate_model_endpoint():
    response = client.post(
        "/api/v1/training/calibrate-model",
        json={
            "contract_version": "v1",
            "request_id": "calibration-run",
            "run_id": "calibration-run",
            "feature_set_version": "tenlotto-v2",
            "dataset_range": {},
            "payload": {
                "validation_rows": _feature_rows()[:20],
                "validation_scores": [0.8 if index < 5 else 0.2 for index in range(20)],
                "calibration_method": "sigmoid",
            },
            "meta": {},
        },
    )
    assert response.status_code == 200
    assert response.json()["payload"]["status"] == "completed"
