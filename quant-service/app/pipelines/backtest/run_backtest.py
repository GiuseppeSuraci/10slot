from __future__ import annotations

import hashlib
import json
from typing import Any

from sklearn.linear_model import LogisticRegression

from app.pipelines.backtest.metrics import (
    compute_aggregate_benchmark_comparison,
    compute_aggregate_metrics,
    compute_window_metrics,
)
from app.pipelines.backtest.window_builder import build_windows
from app.pipelines.training.benchmark_runner import run_benchmarks
from app.pipelines.training.build_training_dataset import validate_training_dataset


def run_backtest(payload: dict[str, Any], run_id: str | None, feature_set_version: str) -> dict[str, Any]:
    feature_rows = sorted(payload["feature_rows"], key=lambda row: (row["target_vector"]["target_draw_ts"], row["number"]))
    errors = validate_training_dataset(feature_rows)
    if errors:
        raise RuntimeError("; ".join(errors))

    draw_ts_map = {
        row["draw_id"]: row["target_vector"]["target_draw_ts"]
        for row in feature_rows
    }
    ordered_draw_ids = list(dict.fromkeys(row["draw_id"] for row in feature_rows))
    windows = build_windows(ordered_draw_ids, draw_ts_map, payload["backtest_config"])
    feature_keys = sorted(feature_rows[0]["feature_vector"].keys()) if feature_rows else []

    window_results: list[dict[str, Any]] = []
    warnings: list[str] = []

    for window in windows:
        train_rows = [row for row in feature_rows if row["draw_id"] in set(window["train_draw_ids"])]
        test_rows = [row for row in feature_rows if row["draw_id"] in set(window["test_draw_ids"])]
        if not train_rows or not test_rows:
            continue

        model = _train_model(train_rows, feature_keys, payload["model_config"])
        scores = _score_rows(model, test_rows, feature_keys)
        benchmark_metrics, benchmark_scores = _run_benchmarks_for_test_rows(test_rows, payload["benchmark_config"]["benchmarks"])
        predictions = _build_predictions(
            test_rows=test_rows,
            scores=scores,
            benchmark_scores=benchmark_scores,
        )
        metrics = compute_window_metrics(predictions, benchmark_metrics)

        window_results.append({
            "window_index": window["window_index"],
            "train_start_ts": window["train_start_ts"],
            "train_end_ts": window["train_end_ts"],
            "test_start_ts": window["test_start_ts"],
            "test_end_ts": window["test_end_ts"],
            "train_draw_count": window["train_draw_count"],
            "test_draw_count": window["test_draw_count"],
            "metrics": metrics,
            "benchmark_metrics": benchmark_metrics,
            "predictions": predictions,
        })

    if not window_results:
        warnings.append("No backtest windows were generated with the current configuration.")

    aggregate_metrics = compute_aggregate_metrics(window_results)
    benchmark_comparison = compute_aggregate_benchmark_comparison(window_results)
    checksum = hashlib.sha256(
        json.dumps(
            {
                "run_id": run_id,
                "window_strategy": payload["backtest_config"]["window_strategy"],
                "aggregate_metrics": aggregate_metrics,
                "windows": [
                    {
                        "window_index": window["window_index"],
                        "prediction_count": len(window["predictions"]),
                    }
                    for window in window_results
                ],
            },
            sort_keys=True,
            default=str,
        ).encode("utf-8")
    ).hexdigest()

    return {
        "status": "completed",
        "run_id": run_id,
        "feature_set_version": feature_set_version,
        "window_strategy": payload["backtest_config"]["window_strategy"],
        "total_windows": len(window_results),
        "aggregate_metrics": aggregate_metrics,
        "benchmark_comparison": benchmark_comparison,
        "windows": window_results,
        "warnings": warnings,
        "checksum": checksum,
        "meta": {
            "feature_keys": feature_keys,
            "config": payload["backtest_config"],
        },
    }


def _train_model(train_rows: list[dict[str, Any]], feature_keys: list[str], model_config: dict[str, Any]) -> LogisticRegression:
    X = [_row_to_features(row, feature_keys) for row in train_rows]
    y = [int(row["target_vector"]["target_value"]) for row in train_rows]
    model = LogisticRegression(
        max_iter=int(model_config.get("max_iter", 1000)),
        solver=str(model_config.get("solver", "lbfgs")),
        random_state=int(model_config.get("random_seed", 42)),
    )
    model.fit(X, y)
    return model


def _score_rows(model: LogisticRegression, rows: list[dict[str, Any]], feature_keys: list[str]) -> list[float]:
    X = [_row_to_features(row, feature_keys) for row in rows]
    return model.predict_proba(X)[:, 1].tolist()


def _row_to_features(row: dict[str, Any], feature_keys: list[str]) -> list[float]:
    values: list[float] = []
    for key in feature_keys:
        value = row["feature_vector"].get(key)
        if value is None:
            values.append(0.0)
        elif isinstance(value, bool):
            values.append(float(int(value)))
        else:
            values.append(float(value))
    return values


def _run_benchmarks_for_test_rows(test_rows: list[dict[str, Any]], benchmarks: list[dict[str, Any]]) -> tuple[dict[str, Any], dict[str, list[float]]]:
    metrics = run_benchmarks(test_rows, benchmarks)
    benchmark_scores: dict[str, list[float]] = {}

    for benchmark in benchmarks:
        code = benchmark["code"]
        if code == "random_baseline":
            from app.pipelines.training.benchmark_runner import _random_scores
            benchmark_scores[code] = _random_scores(test_rows, int(benchmark.get("params", {}).get("seed", 42)))
        elif code == "frequency_baseline":
            from app.pipelines.training.benchmark_runner import _frequency_scores
            benchmark_scores[code] = _frequency_scores(test_rows, benchmark.get("params", {}).get("weights", {}))
        elif code == "delay_baseline":
            from app.pipelines.training.benchmark_runner import _delay_scores
            benchmark_scores[code] = _delay_scores(test_rows)

    return metrics, benchmark_scores


def _build_predictions(test_rows: list[dict[str, Any]], scores: list[float], benchmark_scores: dict[str, list[float]]) -> list[dict[str, Any]]:
    grouped: dict[int, list[dict[str, Any]]] = {}
    for row, score_index in zip(test_rows, range(len(test_rows))):
        grouped.setdefault(row["draw_id"], []).append({
            "row": row,
            "score": float(scores[score_index]),
            "benchmark_scores": {code: float(values[score_index]) for code, values in benchmark_scores.items()},
        })

    predictions: list[dict[str, Any]] = []
    for draw_id, items in grouped.items():
        ranked = sorted(items, key=lambda item: item["score"], reverse=True)
        for rank, item in enumerate(ranked, start=1):
            row = item["row"]
            primary_benchmark_score = item["benchmark_scores"].get("frequency_baseline")
            if primary_benchmark_score is None and item["benchmark_scores"]:
                primary_benchmark_score = next(iter(item["benchmark_scores"].values()))

            predictions.append({
                "draw_id": draw_id,
                "draw_ts": row["target_vector"]["target_draw_ts"],
                "number": row["number"],
                "score": item["score"],
                "rank": rank,
                "in_shortlist": rank <= 20,
                "is_hit": int(row["target_vector"]["target_value"]) == 1,
                "target_value": int(row["target_vector"]["target_value"]),
                "benchmark_score": primary_benchmark_score,
                "prediction_meta": {
                    "is_top_10": rank <= 10,
                    "is_top_20": rank <= 20,
                    "benchmark_scores": item["benchmark_scores"],
                },
            })
    return predictions
