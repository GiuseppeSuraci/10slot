from __future__ import annotations

from statistics import mean
from typing import Any


def compute_window_metrics(predictions: list[dict[str, Any]], benchmark_metrics: dict[str, Any]) -> dict[str, Any]:
    grouped: dict[int, list[dict[str, Any]]] = {}
    for prediction in predictions:
        grouped.setdefault(prediction["draw_id"], []).append(prediction)

    hit_count_top_10 = 0
    hit_count_top_20 = 0
    precision_top_10_values: list[float] = []
    precision_top_20_values: list[float] = []
    hit_ranks: list[int] = []
    brier_parts: list[float] = []
    hit_scores: list[float] = []
    miss_scores: list[float] = []
    total_hits = 0

    for draw_predictions in grouped.values():
        ranked = sorted(draw_predictions, key=lambda row: row["rank"])
        top10 = ranked[:10]
        top20 = ranked[:20]
        draw_hits = sum(1 for row in ranked if row["is_hit"])
        total_hits += draw_hits
        hit_count_top_10 += sum(1 for row in top10 if row["is_hit"])
        hit_count_top_20 += sum(1 for row in top20 if row["is_hit"])
        precision_top_10_values.append(sum(1 for row in top10 if row["is_hit"]) / 10)
        precision_top_20_values.append(sum(1 for row in top20 if row["is_hit"]) / 20)

        for row in ranked:
            brier_parts.append((float(row["score"]) - int(row["target_value"])) ** 2)
            if row["is_hit"]:
                hit_ranks.append(int(row["rank"]))
                hit_scores.append(float(row["score"]))
            else:
                miss_scores.append(float(row["score"]))

    denominator = total_hits if total_hits > 0 else 1
    benchmark_top10 = benchmark_metrics.get("frequency_baseline", {}).get("metrics", {}).get("top_10_hit_rate", 0.0)
    benchmark_top20 = benchmark_metrics.get("frequency_baseline", {}).get("metrics", {}).get("top_20_hit_rate", 0.0)

    return {
        "hit_count_top_10": hit_count_top_10,
        "hit_count_top_20": hit_count_top_20,
        "hit_rate_top_10": hit_count_top_10 / denominator,
        "hit_rate_top_20": hit_count_top_20 / denominator,
        "average_rank_of_hits": (sum(hit_ranks) / len(hit_ranks)) if hit_ranks else None,
        "precision_top_10": mean(precision_top_10_values) if precision_top_10_values else 0.0,
        "precision_top_20": mean(precision_top_20_values) if precision_top_20_values else 0.0,
        "benchmark_delta_top_10": (hit_count_top_10 / denominator) - float(benchmark_top10),
        "benchmark_delta_top_20": (hit_count_top_20 / denominator) - float(benchmark_top20),
        "brier_score_window": mean(brier_parts) if brier_parts else 0.0,
        "mean_score_hits": mean(hit_scores) if hit_scores else 0.0,
        "mean_score_non_hits": mean(miss_scores) if miss_scores else 0.0,
    }


def compute_aggregate_metrics(windows: list[dict[str, Any]]) -> dict[str, Any]:
    if not windows:
        return {
            "total_windows": 0,
            "total_predictions": 0,
            "avg_hit_rate_top_10": 0.0,
            "avg_hit_rate_top_20": 0.0,
            "avg_precision_top_10": 0.0,
            "avg_precision_top_20": 0.0,
            "avg_rank_of_hits": None,
            "benchmark_avg_delta_top_10": 0.0,
            "benchmark_avg_delta_top_20": 0.0,
            "best_window_top_20": None,
            "worst_window_top_20": None,
        }

    metric_rows = [window["metrics"] for window in windows]
    total_predictions = sum(len(window["predictions"]) for window in windows)
    top20_values = [float(metrics["hit_rate_top_20"]) for metrics in metric_rows]

    return {
        "total_windows": len(windows),
        "total_predictions": total_predictions,
        "avg_hit_rate_top_10": mean(float(metrics["hit_rate_top_10"]) for metrics in metric_rows),
        "avg_hit_rate_top_20": mean(top20_values),
        "avg_precision_top_10": mean(float(metrics["precision_top_10"]) for metrics in metric_rows),
        "avg_precision_top_20": mean(float(metrics["precision_top_20"]) for metrics in metric_rows),
        "avg_rank_of_hits": mean(float(metrics["average_rank_of_hits"]) for metrics in metric_rows if metrics["average_rank_of_hits"] is not None) if any(metrics["average_rank_of_hits"] is not None for metrics in metric_rows) else None,
        "benchmark_avg_delta_top_10": mean(float(metrics["benchmark_delta_top_10"]) for metrics in metric_rows),
        "benchmark_avg_delta_top_20": mean(float(metrics["benchmark_delta_top_20"]) for metrics in metric_rows),
        "best_window_top_20": windows[top20_values.index(max(top20_values))]["window_index"],
        "worst_window_top_20": windows[top20_values.index(min(top20_values))]["window_index"],
    }


def compute_aggregate_benchmark_comparison(windows: list[dict[str, Any]]) -> dict[str, Any]:
    comparison: dict[str, Any] = {}
    if not windows:
        return comparison

    benchmark_codes = windows[0]["benchmark_metrics"].keys()
    for code in benchmark_codes:
        top10_values = [float(window["benchmark_metrics"][code]["metrics"]["top_10_hit_rate"]) for window in windows]
        top20_values = [float(window["benchmark_metrics"][code]["metrics"]["top_20_hit_rate"]) for window in windows]
        comparison[code] = {
            "avg_top_10_hit_rate": mean(top10_values),
            "avg_top_20_hit_rate": mean(top20_values),
        }
    return comparison
