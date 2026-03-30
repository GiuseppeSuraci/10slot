from __future__ import annotations

import hashlib
import json
from typing import Any

import numpy as np
from sklearn.linear_model import LogisticRegression

from app.pipelines.training.benchmark_runner import compute_classification_and_ranking_metrics


def compute_calibration_error(actuals: list[int], scores: list[float], bins: int = 10) -> float:
    if not actuals or not scores:
        return 0.0

    scores_np = np.array(scores, dtype=float)
    actuals_np = np.array(actuals, dtype=float)
    edges = np.linspace(0.0, 1.0, bins + 1)
    error = 0.0

    for index in range(bins):
        lower = edges[index]
        upper = edges[index + 1]
        mask = (scores_np >= lower) & (scores_np < upper if index < bins - 1 else scores_np <= upper)
        if not mask.any():
            continue
        bucket_scores = scores_np[mask]
        bucket_actuals = actuals_np[mask]
        error += abs(bucket_scores.mean() - bucket_actuals.mean()) * (len(bucket_scores) / len(scores_np))

    return float(error)


def calibrate_scores(
    validation_rows: list[dict[str, Any]],
    validation_scores: list[float],
    calibration_method: str = "sigmoid",
) -> dict[str, Any]:
    if calibration_method != "sigmoid":
        raise ValueError(f"Unsupported calibration method: {calibration_method}")

    actuals = [int(row["target_vector"]["target_value"]) for row in validation_rows]
    before_metrics = compute_classification_and_ranking_metrics(validation_rows, validation_scores)
    before_metrics["calibration_error"] = compute_calibration_error(actuals, validation_scores)

    model = LogisticRegression(random_state=42)
    model.fit(np.array(validation_scores, dtype=float).reshape(-1, 1), np.array(actuals, dtype=int))
    calibrated_scores = model.predict_proba(np.array(validation_scores, dtype=float).reshape(-1, 1))[:, 1].tolist()

    after_metrics = compute_classification_and_ranking_metrics(validation_rows, calibrated_scores)
    after_metrics["calibration_error"] = compute_calibration_error(actuals, calibrated_scores)

    artifact_payload = {
        "method": calibration_method,
        "coef": model.coef_.tolist(),
        "intercept": model.intercept_.tolist(),
    }

    return {
        "status": "completed",
        "calibration_method": calibration_method,
        "scores": calibrated_scores,
        "metrics_before": before_metrics,
        "metrics_after": after_metrics,
        "calibration_gain": {
            "brier_score": float(before_metrics["brier_score"]) - float(after_metrics["brier_score"]),
            "calibration_error": float(before_metrics["calibration_error"]) - float(after_metrics["calibration_error"]),
        },
        "artifact_payload": artifact_payload,
        "checksum": hashlib.sha256(json.dumps(artifact_payload, sort_keys=True).encode("utf-8")).hexdigest(),
    }
