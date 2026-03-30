from __future__ import annotations

import math
from collections import defaultdict
from statistics import mean, pstdev
from typing import Any


def analyze_feature_usefulness(
    feature_rows: list[dict[str, Any]],
    feature_schema: dict[str, Any],
    method: str = "variance_redundancy_v1",
) -> dict[str, Any]:
    feature_names = feature_schema.get("feature_names", [])
    vectors = [row.get("feature_vector", {}) for row in feature_rows]
    series_by_feature = {feature: [vector.get(feature) for vector in vectors] for feature in feature_names}
    numeric_series = {feature: to_numeric_series(values) for feature, values in series_by_feature.items()}

    items: list[dict[str, Any]] = []
    recommendations = defaultdict(int)

    for feature_name in feature_names:
        values = numeric_series[feature_name]
        null_ratio = compute_null_ratio(series_by_feature[feature_name])
        usefulness_score = compute_usefulness_score(values, null_ratio)
        stability_score = compute_stability_score(values)
        redundancy_score = compute_redundancy_score(feature_name, numeric_series)
        recommendation = recommend_feature(usefulness_score, stability_score, redundancy_score, null_ratio)
        recommendations[recommendation] += 1

        items.append(
            {
                "feature_name": feature_name,
                "feature_group": feature_group_for(feature_name),
                "usefulness_score": usefulness_score,
                "stability_score": stability_score,
                "redundancy_score": redundancy_score,
                "null_ratio": null_ratio,
                "recommendation": recommendation,
                "summary_json": {
                    "method": method,
                    "variance_proxy": round(feature_variance(values), 6),
                    "value_count": len(values),
                },
            }
        )

    summary = {
        "method": method,
        "feature_count": len(feature_names),
        "recommendation_counts": dict(recommendations),
        "average_usefulness_score": round(mean(item["usefulness_score"] for item in items), 6) if items else 0.0,
        "average_stability_score": round(mean(item["stability_score"] for item in items), 6) if items else 0.0,
        "average_redundancy_score": round(mean(item["redundancy_score"] for item in items), 6) if items else 0.0,
    }

    return {
        "status": "completed",
        "method": method,
        "summary": summary,
        "items": items,
    }


def feature_group_for(feature_name: str) -> str:
    if feature_name.startswith("weighted_") or "momentum" in feature_name or feature_name.startswith("normalized_"):
        return "advanced_frequency"
    if "streak" in feature_name:
        return "streak"
    if "appeared_after" in feature_name:
        return "transition"
    if "entropy" in feature_name:
        return "entropy"
    if feature_name in {"hour_bucket", "quarter_of_hour", "minutes_from_day_start", "weekday_weekend_flag"}:
        return "temporal_advanced"
    if "cooccurrence" in feature_name:
        return "cooccurrence"
    if "delay" in feature_name:
        return "delay"
    if "frequency" in feature_name:
        return "frequency"
    return "other"


def to_numeric_series(values: list[Any]) -> list[float]:
    numeric_values: list[float] = []
    for value in values:
        if value is None:
            continue
        if isinstance(value, bool):
            numeric_values.append(1.0 if value else 0.0)
        else:
            numeric_values.append(float(value))
    return numeric_values


def compute_null_ratio(values: list[Any]) -> float:
    if not values:
        return 1.0
    return round(sum(1 for value in values if value is None) / len(values), 6)


def feature_variance(values: list[float]) -> float:
    if len(values) <= 1:
        return 0.0
    return float(pstdev(values) ** 2)


def compute_usefulness_score(values: list[float], null_ratio: float) -> float:
    if len(values) <= 1:
        return 0.0
    variance_proxy = min(1.0, pstdev(values))
    return round(max(0.0, variance_proxy * (1.0 - null_ratio)), 6)


def compute_stability_score(values: list[float]) -> float:
    if len(values) <= 3:
        return 0.5
    midpoint = len(values) // 2
    first_half = values[:midpoint]
    second_half = values[midpoint:]
    baseline_std = pstdev(values) if len(values) > 1 else 0.0

    if baseline_std == 0:
        return 1.0

    drift = abs(mean(first_half) - mean(second_half))
    score = 1.0 - min(1.0, drift / (baseline_std + 1e-6))
    return round(max(0.0, score), 6)


def compute_redundancy_score(feature_name: str, numeric_series: dict[str, list[float]]) -> float:
    target = numeric_series.get(feature_name, [])
    if len(target) <= 2:
        return 0.0

    best = 0.0
    for other_name, other in numeric_series.items():
        if other_name == feature_name:
            continue
        aligned = min(len(target), len(other))
        if aligned <= 2:
            continue
        correlation = abs(pearson(target[:aligned], other[:aligned]))
        best = max(best, correlation)

    return round(best, 6)


def pearson(left: list[float], right: list[float]) -> float:
    if len(left) != len(right) or len(left) <= 1:
        return 0.0
    left_mean = mean(left)
    right_mean = mean(right)
    numerator = sum((l - left_mean) * (r - right_mean) for l, r in zip(left, right, strict=False))
    left_denominator = math.sqrt(sum((l - left_mean) ** 2 for l in left))
    right_denominator = math.sqrt(sum((r - right_mean) ** 2 for r in right))
    denominator = left_denominator * right_denominator
    if denominator == 0:
        return 0.0
    return float(numerator / denominator)


def recommend_feature(usefulness_score: float, stability_score: float, redundancy_score: float, null_ratio: float) -> str:
    if redundancy_score >= 0.95:
        return "redundant"
    if null_ratio >= 0.40:
        return "review"
    if usefulness_score >= 0.60 and stability_score >= 0.60:
        return "strong"
    if usefulness_score >= 0.35:
        return "useful"
    return "weak"
