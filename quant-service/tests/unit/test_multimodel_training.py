from __future__ import annotations

from app.pipelines.training.model_comparison import build_ranking_summary, compare_training_runs
from app.pipelines.training.train_model import train_model


def build_dataset() -> dict:
    validation_rows = []
    train_rows = []
    for idx in range(60):
        row = {
            "draw_id": idx // 10,
            "number": (idx % 10) + 1,
            "feature_vector": {
                "frequency_last_12": float(idx % 5),
                "frequency_last_72": float((idx % 5) + 1),
                "current_delay": float(idx % 3),
                "weighted_frequency_last_72": float((idx % 7) / 7),
            },
            "target_vector": {
                "target_value": 1 if idx % 4 == 0 else 0,
                "target_draw_ts": f"2026-03-29T10:{idx:02d}:00+00:00",
                "target_draw_id": idx // 10,
            },
            "dataset_role": "train" if idx < 40 else "validation",
        }
        (train_rows if idx < 40 else validation_rows).append(row)

    import numpy as np

    feature_keys = sorted(train_rows[0]["feature_vector"].keys())
    return {
        "feature_keys": feature_keys,
        "train_rows": train_rows,
        "validation_rows": validation_rows,
        "X_train": np.array([[row["feature_vector"][key] for key in feature_keys] for row in train_rows], dtype=float),
        "y_train": np.array([row["target_vector"]["target_value"] for row in train_rows], dtype=int),
        "X_validation": np.array([[row["feature_vector"][key] for key in feature_keys] for row in validation_rows], dtype=float),
        "y_validation": np.array([row["target_vector"]["target_value"] for row in validation_rows], dtype=int),
        "dataset_range": {"start_ts": train_rows[0]["target_vector"]["target_draw_ts"], "end_ts": validation_rows[-1]["target_vector"]["target_draw_ts"]},
    }


def test_training_logistic_regression():
    result = train_model(build_dataset(), {"algorithm_family": "logistic_regression"})
    assert result["algorithm_family"] == "logistic_regression"
    assert "brier_score" in result["metrics"]


def test_training_random_forest():
    result = train_model(build_dataset(), {"algorithm_family": "random_forest", "n_estimators": 10})
    assert result["algorithm_family"] == "random_forest"
    assert len(result["validation_scores"]) == len(build_dataset()["validation_rows"])


def test_training_lightgbm():
    result = train_model(build_dataset(), {"algorithm_family": "lightgbm", "n_estimators": 10})
    assert result["algorithm_family"] == "lightgbm"
    assert result["algorithm_version"]


def test_training_xgboost():
    result = train_model(build_dataset(), {"algorithm_family": "xgboost", "n_estimators": 10, "n_jobs": 1})
    assert result["algorithm_family"] == "xgboost"
    assert result["algorithm_version"]


def test_compare_runs_output_valid():
    comparison = compare_training_runs(
        {
            "training_run_id": "run-1",
            "algorithm_family": "random_forest",
            "feature_set_version_id": 1,
            "metrics": {"top_20_hit_rate": 0.4, "top_10_hit_rate": 0.2, "benchmark_avg_delta_top_20": 0.1, "brier_score": 0.15},
        },
        {
            "training_run_id": "run-2",
            "algorithm_family": "logistic_regression",
            "feature_set_version_id": 1,
            "metrics": {"top_20_hit_rate": 0.3, "top_10_hit_rate": 0.15, "benchmark_avg_delta_top_20": 0.05, "brier_score": 0.18},
        },
    )
    assert comparison["champion_side"] == "primary"
    assert "delta_top_20_hit_rate" in comparison["delta_metrics"]


def test_ranking_selection_output_valid():
    ranking = build_ranking_summary(
        [
            {"training_run_id": "run-1", "algorithm_family": "random_forest", "feature_set_version_id": 1, "metrics": {"top_20_hit_rate": 0.4, "top_10_hit_rate": 0.2, "benchmark_avg_delta_top_20": 0.1, "brier_score": 0.15}},
            {"training_run_id": "run-2", "algorithm_family": "logistic_regression", "feature_set_version_id": 1, "metrics": {"top_20_hit_rate": 0.3, "top_10_hit_rate": 0.15, "benchmark_avg_delta_top_20": 0.05, "brier_score": 0.18}},
        ]
    )
    assert ranking["champion_training_run_id"] == "run-1"
    assert len(ranking["challengers"]) == 1
