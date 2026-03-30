from fastapi.testclient import TestClient

from app.main import app

client = TestClient(app)


def backtest_payload() -> dict:
    feature_rows = []
    draw_times = [
        "2026-03-29T10:00:00+01:00",
        "2026-03-29T10:05:00+01:00",
        "2026-03-29T10:10:00+01:00",
        "2026-03-29T10:15:00+01:00",
        "2026-03-29T10:20:00+01:00",
        "2026-03-29T10:25:00+01:00",
    ]
    for draw_index, draw_ts in enumerate(draw_times, start=1):
        for number in range(1, 91):
            target = 1 if number <= 20 else 0
            feature_rows.append({
                "draw_id": draw_index,
                "number": number,
                "feature_vector": {
                    "frequency_last_12": 5 if target else 0,
                    "frequency_last_24": 8 if target else 1,
                    "frequency_last_72": 11 if target else 2,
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
            })

    return {
        "contract_version": "v1",
        "request_id": "backtest-api-001",
        "run_id": "backtest-api-run-001",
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
            "training_config": {"random_seed": 42},
            "backtest_config": {
                "minimum_train_draws": 3,
                "test_draws_per_window": 1,
                "step_draws": 1,
                "window_strategy": "expanding",
            },
            "model_config": {"max_iter": 200, "random_seed": 42},
        },
        "meta": {},
    }


def test_backtest_health_endpoint() -> None:
    response = client.get("/api/v1/backtest/health")
    assert response.status_code == 200
    assert response.json()["payload"]["pipeline"] == "backtest-v1"


def test_validate_backtest_config_endpoint() -> None:
    response = client.post("/api/v1/backtest/validate-config", json=backtest_payload())
    assert response.status_code == 200
    assert response.json()["payload"]["valid"] is True


def test_backtest_run_endpoint() -> None:
    response = client.post("/api/v1/backtest/run", json=backtest_payload())
    assert response.status_code == 200
    payload = response.json()["payload"]
    assert payload["total_windows"] == 3
    assert len(payload["windows"]) == 3
