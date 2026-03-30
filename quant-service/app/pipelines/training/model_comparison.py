from __future__ import annotations

from typing import Any


COMPARISON_METRICS = [
    "top_20_hit_rate",
    "top_10_hit_rate",
    "brier_score",
    "precision",
    "recall",
    "f1",
    "accuracy",
    "benchmark_avg_delta_top_20",
    "training_duration_seconds",
]


def compare_training_runs(primary_run: dict[str, Any], secondary_run: dict[str, Any]) -> dict[str, Any]:
    primary_metrics = primary_run.get("metrics", {})
    secondary_metrics = secondary_run.get("metrics", {})
    delta_metrics = {
        f"delta_{metric}": _safe_metric(primary_metrics.get(metric)) - _safe_metric(secondary_metrics.get(metric))
        for metric in COMPARISON_METRICS
    }

    primary_score = _ranking_score(primary_metrics)
    secondary_score = _ranking_score(secondary_metrics)
    champion = "primary" if primary_score >= secondary_score else "secondary"

    return {
        "primary_summary": {
            "training_run_id": primary_run.get("training_run_id"),
            "algorithm_family": primary_run.get("algorithm_family"),
            "feature_set_version_id": primary_run.get("feature_set_version_id"),
            "score": primary_score,
        },
        "secondary_summary": {
            "training_run_id": secondary_run.get("training_run_id"),
            "algorithm_family": secondary_run.get("algorithm_family"),
            "feature_set_version_id": secondary_run.get("feature_set_version_id"),
            "score": secondary_score,
        },
        "delta_metrics": delta_metrics,
        "champion_side": champion,
        "summary": {
            "primary_score": primary_score,
            "secondary_score": secondary_score,
            "score_gap": primary_score - secondary_score,
        },
    }


def build_ranking_summary(training_runs: list[dict[str, Any]]) -> dict[str, Any]:
    ranked = sorted(
        [
            {
                "training_run_id": run.get("training_run_id"),
                "algorithm_family": run.get("algorithm_family"),
                "feature_set_version_id": run.get("feature_set_version_id"),
                "score": _ranking_score(run.get("metrics", {})),
                "metrics": run.get("metrics", {}),
            }
            for run in training_runs
        ],
        key=lambda item: item["score"],
        reverse=True,
    )

    return {
        "champion_training_run_id": ranked[0]["training_run_id"] if ranked else None,
        "ranked_runs": ranked,
        "challengers": ranked[1:],
    }


def _ranking_score(metrics: dict[str, Any]) -> float:
    return (
        float(metrics.get("top_20_hit_rate", 0.0)) * 0.45
        + float(metrics.get("top_10_hit_rate", 0.0)) * 0.2
        + float(metrics.get("benchmark_avg_delta_top_20", 0.0)) * 0.25
        - float(metrics.get("brier_score", 0.0)) * 0.1
    )


def _safe_metric(value: Any) -> float:
    if value is None:
        return 0.0
    return float(value)
