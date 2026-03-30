from app.pipelines.backtest.run_backtest import run_backtest
from app.pipelines.backtest.window_builder import build_windows


def sample_feature_rows() -> list[dict]:
    rows: list[dict] = []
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
            rows.append(
                {
                    "draw_id": draw_index,
                    "number": number,
                    "feature_vector": {
                        "frequency_last_12": 6 if target else 0,
                        "frequency_last_24": 8 if target else 1,
                        "frequency_last_72": 12 if target else 2,
                        "current_delay": 0 if target else 7,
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
    return rows


def benchmark_config() -> list[dict]:
    return [
        {"code": "random_baseline", "name": "Random Baseline", "params": {"seed": 42}},
        {"code": "frequency_baseline", "name": "Frequency Baseline", "params": {"weights": {"frequency_last_12": 0.5, "frequency_last_24": 0.3, "frequency_last_72": 0.2}}},
        {"code": "delay_baseline", "name": "Delay Baseline", "params": {}},
    ]


def test_expanding_window_grows_monotonically() -> None:
    draw_ids = [1, 2, 3, 4, 5, 6]
    draw_ts_map = {draw_id: f"2026-03-29T10:{(draw_id - 1) * 5:02d}:00+01:00" for draw_id in draw_ids}
    windows = build_windows(draw_ids, draw_ts_map, {
        "minimum_train_draws": 3,
        "test_draws_per_window": 1,
        "step_draws": 1,
        "window_strategy": "expanding",
    })

    assert [window["train_draw_count"] for window in windows] == [3, 4, 5]


def test_rolling_window_keeps_fixed_train_size() -> None:
    draw_ids = [1, 2, 3, 4, 5, 6]
    draw_ts_map = {draw_id: f"2026-03-29T10:{(draw_id - 1) * 5:02d}:00+01:00" for draw_id in draw_ids}
    windows = build_windows(draw_ids, draw_ts_map, {
        "minimum_train_draws": 3,
        "test_draws_per_window": 1,
        "step_draws": 1,
        "window_strategy": "rolling",
        "rolling_train_draws": 3,
    })

    assert all(window["train_draw_count"] == 3 for window in windows)


def test_backtest_windows_are_temporally_valid() -> None:
    payload = {
        "feature_rows": sample_feature_rows(),
        "benchmark_config": {"benchmarks": benchmark_config()},
        "training_config": {"random_seed": 42},
        "backtest_config": {
            "minimum_train_draws": 3,
            "test_draws_per_window": 1,
            "step_draws": 1,
            "window_strategy": "expanding",
            "rolling_train_draws": None,
        },
        "model_config": {"max_iter": 200, "random_seed": 42},
    }

    result = run_backtest(payload, run_id="backtest-run-001", feature_set_version="tenlotto-v1")

    assert result["total_windows"] == 3
    for window in result["windows"]:
        assert window["train_end_ts"] < window["test_start_ts"]


def test_predictions_have_unique_rank_per_draw() -> None:
    payload = {
        "feature_rows": sample_feature_rows(),
        "benchmark_config": {"benchmarks": benchmark_config()},
        "training_config": {"random_seed": 42},
        "backtest_config": {
            "minimum_train_draws": 3,
            "test_draws_per_window": 1,
            "step_draws": 1,
            "window_strategy": "expanding",
            "rolling_train_draws": None,
        },
        "model_config": {"max_iter": 200, "random_seed": 42},
    }

    result = run_backtest(payload, run_id="backtest-run-002", feature_set_version="tenlotto-v1")
    for window in result["windows"]:
        grouped = {}
        for prediction in window["predictions"]:
            grouped.setdefault(prediction["draw_id"], []).append(prediction["rank"])
        for ranks in grouped.values():
            assert len(ranks) == len(set(ranks))
            assert min(ranks) == 1
            assert max(ranks) == 90


def test_benchmark_metrics_exist_for_every_window() -> None:
    payload = {
        "feature_rows": sample_feature_rows(),
        "benchmark_config": {"benchmarks": benchmark_config()},
        "training_config": {"random_seed": 42},
        "backtest_config": {
            "minimum_train_draws": 3,
            "test_draws_per_window": 1,
            "step_draws": 1,
            "window_strategy": "expanding",
            "rolling_train_draws": None,
        },
        "model_config": {"max_iter": 200, "random_seed": 42},
    }

    result = run_backtest(payload, run_id="backtest-run-003", feature_set_version="tenlotto-v1")
    for window in result["windows"]:
        assert "random_baseline" in window["benchmark_metrics"]
        assert "frequency_baseline" in window["benchmark_metrics"]
        assert "delay_baseline" in window["benchmark_metrics"]
