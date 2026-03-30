from fastapi.testclient import TestClient

from app.main import app

client = TestClient(app)


def training_payload() -> dict:
    feature_rows = []
    for draw_index, draw_ts in enumerate(
        [
            "2026-03-29T10:00:00+01:00",
            "2026-03-29T10:05:00+01:00",
            "2026-03-29T10:10:00+01:00",
            "2026-03-29T10:15:00+01:00",
            "2026-03-29T10:20:00+01:00",
        ],
        start=1,
    ):
        for number in range(1, 91):
            target = 1 if number <= 20 else 0
            feature_rows.append(
                {
                    "draw_id": draw_index,
                    "number": number,
                    "feature_vector": {
                        "frequency_last_12": 5 if target else 0,
                        "frequency_last_24": 6 if target else 1,
                        "frequency_last_72": 9 if target else 2,
                        "current_delay": 0 if target else 6,
                        "appeared_in_previous_draw": bool(target),
                        "draw_hour": 10,
                        "draw_minute": (draw_index - 1) * 5,
                    },
                    "target_vector": {
                        "target_value": target,
                        "target_draw_ts": draw_ts,
                        "target_draw_id": draw_index,
                    },
                }
            )

    return {
        "contract_version": "v1",
        "request_id": "training-api-001",
        "run_id": "training-api-run-001",
        "feature_set_version": "tenlotto-5m-feature-v1-default",
        "dataset_range": None,
        "payload": {
            "feature_rows": feature_rows,
            "benchmark_config": {
                "benchmarks": [
                    {"code": "random_baseline", "name": "Random Baseline", "benchmark_type": "random", "params": {"seed": 42}},
                    {"code": "frequency_baseline", "name": "Frequency Baseline", "benchmark_type": "frequency", "params": {"weights": {"frequency_last_12": 0.5, "frequency_last_24": 0.3, "frequency_last_72": 0.2}}},
                    {"code": "delay_baseline", "name": "Delay Baseline", "benchmark_type": "delay", "params": {}},
                ]
            },
            "training_config": {"validation_holdout_fraction": 0.2, "random_seed": 42},
            "model_config": {"algorithm": "logistic_regression", "max_iter": 200, "random_seed": 42},
        },
        "meta": {},
    }


def test_validate_dataset_endpoint() -> None:
    response = client.post("/api/v1/training/validate-dataset", json=training_payload())

    assert response.status_code == 200
    assert response.json()["payload"]["valid"] is True


def test_training_run_endpoint() -> None:
    response = client.post("/api/v1/training/run", json=training_payload())

    assert response.status_code == 200
    payload = response.json()["payload"]
    assert payload["algorithm"] == "logistic_regression"
    assert "frequency_baseline" in payload["benchmark_metrics"]


def test_mlflow_failure_does_not_break_training(monkeypatch) -> None:
    from app.services.training_service import TrainingService

    def explode(*args, **kwargs):
        raise RuntimeError("mlflow down")

    monkeypatch.setattr(TrainingService, "_track_with_mlflow", explode)

    response = client.post("/api/v1/training/run", json=training_payload())

    assert response.status_code == 200
    assert "MLflow unavailable" in response.json()["payload"]["warnings"][0]
