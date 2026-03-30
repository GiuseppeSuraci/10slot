from __future__ import annotations

from collections.abc import Sequence
from datetime import datetime
from typing import Any

import numpy as np


def build_training_dataset(
    feature_rows: Sequence[dict[str, Any]],
    validation_holdout_fraction: float = 0.2,
) -> dict[str, Any]:
    sorted_rows = sorted(
        feature_rows,
        key=lambda row: (row["target_vector"]["target_draw_ts"], row["number"]),
    )

    feature_keys = sorted(sorted_rows[0]["feature_vector"].keys()) if sorted_rows else []
    ordered_draw_ts = list(dict.fromkeys(row["target_vector"]["target_draw_ts"] for row in sorted_rows))

    validation_draw_count = max(1, int(np.ceil(len(ordered_draw_ts) * validation_holdout_fraction))) if ordered_draw_ts else 0
    validation_draws = set(ordered_draw_ts[-validation_draw_count:])

    train_rows = [row for row in sorted_rows if row["target_vector"]["target_draw_ts"] not in validation_draws]
    validation_rows = [row for row in sorted_rows if row["target_vector"]["target_draw_ts"] in validation_draws]

    def row_to_features(row: dict[str, Any]) -> list[float]:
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

    def enrich(rows: list[dict[str, Any]], dataset_role: str) -> list[dict[str, Any]]:
        enriched: list[dict[str, Any]] = []
        for row in rows:
            enriched.append(row | {"dataset_role": dataset_role})
        return enriched

    train_rows = enrich(train_rows, "train")
    validation_rows = enrich(validation_rows, "validation")

    return {
        "feature_keys": feature_keys,
        "train_rows": train_rows,
        "validation_rows": validation_rows,
        "X_train": np.array([row_to_features(row) for row in train_rows], dtype=float),
        "y_train": np.array([int(row["target_vector"]["target_value"]) for row in train_rows], dtype=int),
        "X_validation": np.array([row_to_features(row) for row in validation_rows], dtype=float),
        "y_validation": np.array([int(row["target_vector"]["target_value"]) for row in validation_rows], dtype=int),
        "dataset_range": {
            "start_ts": sorted_rows[0]["target_vector"]["target_draw_ts"] if sorted_rows else None,
            "end_ts": sorted_rows[-1]["target_vector"]["target_draw_ts"] if sorted_rows else None,
        },
    }


def validate_training_dataset(feature_rows: Sequence[dict[str, Any]]) -> list[str]:
    errors: list[str] = []
    if not feature_rows:
        errors.append("feature_rows is empty")
        return errors

    feature_keys = set(feature_rows[0]["feature_vector"].keys())
    for row in feature_rows:
        if set(row["feature_vector"].keys()) != feature_keys:
            errors.append("feature_vector keys are not consistent across rows")
            break
        target_value = row["target_vector"].get("target_value")
        if target_value not in (0, 1):
            errors.append("target_value must be binary 0/1")
            break
        target_draw_ts = row["target_vector"].get("target_draw_ts")
        if target_draw_ts is None:
            errors.append("target_draw_ts is required")
            break
        try:
            datetime.fromisoformat(str(target_draw_ts).replace("Z", "+00:00"))
        except ValueError:
            errors.append("target_draw_ts must be a valid ISO timestamp")
            break

    return errors
