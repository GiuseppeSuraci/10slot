from __future__ import annotations

import random
from typing import Any


def run_benchmarks(
    validation_rows: list[dict[str, Any]],
    benchmarks: list[dict[str, Any]],
) -> dict[str, Any]:
    results: dict[str, Any] = {}
    for benchmark in benchmarks:
        code = benchmark["code"]
        if code == "random_baseline":
            scores = _random_scores(validation_rows, int(benchmark.get("params", {}).get("seed", 42)))
        elif code == "frequency_baseline":
            scores = _frequency_scores(validation_rows, benchmark.get("params", {}).get("weights", {}))
        elif code == "delay_baseline":
            scores = _delay_scores(validation_rows)
        else:
            continue

        metrics = compute_classification_and_ranking_metrics(validation_rows, scores)
        results[code] = {
            "benchmark_name": benchmark["name"],
            "metrics": metrics,
            "score_summary": {
                "min": min(scores) if scores else 0.0,
                "max": max(scores) if scores else 0.0,
                "mean": sum(scores) / len(scores) if scores else 0.0,
            },
        }
    return results


def compute_classification_and_ranking_metrics(rows: list[dict[str, Any]], scores: list[float]) -> dict[str, float | None]:
    if not rows:
        return {
            "precision": 0.0,
            "recall": 0.0,
            "f1": 0.0,
            "accuracy": 0.0,
            "brier_score": 0.0,
            "top_10_hit_rate": 0.0,
            "top_20_hit_rate": 0.0,
            "average_rank_of_hits": None,
        }

    actuals = [int(row["target_vector"]["target_value"]) for row in rows]
    predictions = [1 if score >= 0.5 else 0 for score in scores]

    tp = sum(1 for actual, predicted in zip(actuals, predictions) if actual == 1 and predicted == 1)
    fp = sum(1 for actual, predicted in zip(actuals, predictions) if actual == 0 and predicted == 1)
    tn = sum(1 for actual, predicted in zip(actuals, predictions) if actual == 0 and predicted == 0)
    fn = sum(1 for actual, predicted in zip(actuals, predictions) if actual == 1 and predicted == 0)

    precision = tp / (tp + fp) if (tp + fp) > 0 else 0.0
    recall = tp / (tp + fn) if (tp + fn) > 0 else 0.0
    f1 = 2 * precision * recall / (precision + recall) if (precision + recall) > 0 else 0.0
    accuracy = (tp + tn) / len(rows) if rows else 0.0
    brier = sum((score - actual) ** 2 for score, actual in zip(scores, actuals)) / len(rows) if rows else 0.0

    top_10, top_20, avg_rank = compute_ranking_metrics(rows, scores)

    return {
        "precision": float(precision),
        "recall": float(recall),
        "f1": float(f1),
        "accuracy": float(accuracy),
        "brier_score": float(brier),
        "top_10_hit_rate": float(top_10),
        "top_20_hit_rate": float(top_20),
        "average_rank_of_hits": avg_rank,
    }


def compute_ranking_metrics(rows: list[dict[str, Any]], scores: list[float]) -> tuple[float, float, float | None]:
    grouped: dict[str, list[tuple[dict[str, Any], float]]] = {}
    for row, score in zip(rows, scores):
        target_ts = row["target_vector"]["target_draw_ts"]
        grouped.setdefault(target_ts, []).append((row, score))

    top_10_hits = 0
    top_20_hits = 0
    total_possible_hits = 0
    hit_ranks: list[int] = []

    for items in grouped.values():
        ranked = sorted(items, key=lambda item: item[1], reverse=True)
        top_10_hits += sum(1 for index, (row, _) in enumerate(ranked[:10], start=1) if row["target_vector"]["target_value"] == 1)
        top_20_hits += sum(1 for index, (row, _) in enumerate(ranked[:20], start=1) if row["target_vector"]["target_value"] == 1)
        total_possible_hits += sum(int(row["target_vector"]["target_value"]) for row, _ in ranked)

        for index, (row, _) in enumerate(ranked, start=1):
            if row["target_vector"]["target_value"] == 1:
                hit_ranks.append(index)

    denominator = total_possible_hits if total_possible_hits > 0 else 1
    average_rank = (sum(hit_ranks) / len(hit_ranks)) if hit_ranks else None

    return top_10_hits / denominator, top_20_hits / denominator, average_rank


def _random_scores(rows: list[dict[str, Any]], seed: int) -> list[float]:
    generator = random.Random(seed)
    return [generator.random() for _ in rows]


def _frequency_scores(rows: list[dict[str, Any]], weights: dict[str, float]) -> list[float]:
    w12 = float(weights.get("frequency_last_12", 0.5))
    w24 = float(weights.get("frequency_last_24", 0.3))
    w72 = float(weights.get("frequency_last_72", 0.2))

    return [
        (
            float(row["feature_vector"].get("frequency_last_12", 0)) * w12
            + float(row["feature_vector"].get("frequency_last_24", 0)) * w24
            + float(row["feature_vector"].get("frequency_last_72", 0)) * w72
        )
        for row in rows
    ]


def _delay_scores(rows: list[dict[str, Any]]) -> list[float]:
    return [
        1.0 / (1.0 + float(row["feature_vector"].get("current_delay", 0)))
        for row in rows
    ]
