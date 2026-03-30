from __future__ import annotations

import hashlib
import json
from datetime import datetime, timezone
from typing import Any

from app.pipelines.features.feature_definitions import build_feature_vector
from app.pipelines.features.feature_definitions_v2 import build_feature_vector as build_feature_vector_v2
from app.schemas.features import FeatureBuildPayload


def build_feature_matrix(payload: FeatureBuildPayload, run_id: str | None, feature_set_version: str) -> dict[str, Any]:
    draws = sorted(payload.draws, key=lambda item: item.draw_timestamp)
    history: list[set[int]] = []
    feature_rows: list[dict[str, Any]] = []
    max_history_window = int(payload.lookback_config.get("max_history_window", 288))
    dataset_role = payload.build_params.get("dataset_role")

    for draw in draws:
        target_numbers = set(draw.numbers)

        for number in range(1, 91):
            feature_vector = _build_feature_vector(payload, history, draw.draw_timestamp, number)
            target_vector = {
                "target_value": 1 if number in target_numbers else 0,
                "target_draw_ts": draw.draw_timestamp.isoformat(),
                "target_draw_id": draw.draw_id,
            }
            checksum = hashlib.sha256(
                json.dumps(
                    {
                        "draw_id": draw.draw_id,
                        "number": number,
                        "feature_vector": feature_vector,
                        "target_vector": target_vector,
                    },
                    sort_keys=True,
                    default=str,
                ).encode("utf-8")
            ).hexdigest()

            feature_rows.append(
                {
                    "draw_id": draw.draw_id,
                    "target_draw_ts": draw.draw_timestamp,
                    "number": number,
                    "feature_vector": feature_vector,
                    "target_vector": target_vector,
                    "checksum": checksum,
                    "generated_at": datetime.now(timezone.utc),
                }
            )

        history.append(target_numbers)

    completeness_ratio = _compute_completeness(len(draws), max_history_window)
    warnings = _build_warnings(draws_count=len(draws), max_history_window=max_history_window)
    schema_summary = {
        "feature_count": len(payload.feature_schema.get("feature_names", [])),
        "target_count": len(payload.feature_schema.get("target_names", [])),
        "feature_names": payload.feature_schema.get("feature_names", []),
        "target_names": payload.feature_schema.get("target_names", []),
        "point_in_time_safe": True,
        "dataset_role": dataset_role,
        "feature_groups": payload.build_params.get("feature_groups", payload.feature_schema.get("feature_groups", [])),
    }
    feature_metadata_summary = _build_feature_metadata_summary(feature_rows, payload.feature_schema)
    run_checksum = hashlib.sha256(
        json.dumps(
            {
                "run_id": run_id,
                "feature_set_version": feature_set_version,
                "row_checksums": [row["checksum"] for row in feature_rows],
            },
            sort_keys=True,
        ).encode("utf-8")
    ).hexdigest()

    return {
        "status": "completed",
        "run_id": run_id,
        "feature_set_version": feature_set_version,
        "total_draws_processed": len(draws),
        "total_rows_generated": len(feature_rows),
        "completeness_ratio": completeness_ratio,
        "feature_rows": feature_rows,
        "schema_summary": schema_summary,
        "feature_metadata_summary": feature_metadata_summary,
        "warnings": warnings,
        "checksum": run_checksum,
        "meta": {
            "dataset_role": dataset_role,
            "max_history_window": max_history_window,
        },
    }


def _compute_completeness(draws_count: int, max_history_window: int) -> float:
    if draws_count <= 0 or max_history_window <= 0:
        return 0.0

    ratios = [min(index, max_history_window) / max_history_window for index in range(draws_count)]
    return float(sum(ratios) / len(ratios))


def _build_warnings(draws_count: int, max_history_window: int) -> list[str]:
    warnings: list[str] = []
    if draws_count < max_history_window:
        warnings.append(
            f"Incomplete history detected: only {draws_count} draws available for a maximum lookback of {max_history_window}."
        )
    if draws_count == 0:
        warnings.append("No draws were provided; feature matrix is empty.")
    return warnings


def _build_feature_vector(payload: FeatureBuildPayload, history: list[set[int]], target_draw_ts: datetime, number: int) -> dict[str, Any]:
    feature_names = set(payload.feature_schema.get("feature_names", []))
    advanced_features = {
        "weighted_frequency_last_24",
        "weighted_frequency_last_72",
        "weighted_frequency_last_144",
        "current_absence_streak",
        "current_presence_streak",
        "max_presence_streak_last_72",
        "max_absence_streak_last_72",
        "appeared_after_presence_last_1_rate",
        "appeared_after_absence_last_1_rate",
        "appeared_after_presence_last_3_rate",
        "appeared_after_absence_last_3_rate",
        "decade_entropy_last_72",
        "decade_entropy_last_144",
        "number_presence_entropy_last_72",
        "hour_bucket",
        "quarter_of_hour",
        "minutes_from_day_start",
        "weekday_weekend_flag",
        "top_cooccurrence_strength_last_72",
        "top_cooccurrence_strength_last_144",
        "cooccurrence_with_recent_hot_numbers_last_72",
        "frequency_momentum_12_vs_72",
        "frequency_momentum_24_vs_144",
        "delay_momentum_last_12_vs_72",
        "normalized_current_delay",
        "normalized_frequency_last_72",
        "normalized_weighted_frequency_last_72",
    }

    builder = build_feature_vector_v2 if feature_names & advanced_features else build_feature_vector
    return builder(
        history=history,
        target_draw_ts=target_draw_ts,
        number=number,
        lookback_config=payload.lookback_config,
        build_params=payload.build_params,
    )


def _build_feature_metadata_summary(feature_rows: list[dict[str, Any]], feature_schema: dict[str, Any]) -> dict[str, Any]:
    feature_names = feature_schema.get("feature_names", [])
    if not feature_rows or not feature_names:
        return {
            "total_feature_count": len(feature_names),
            "null_ratio_per_feature": {},
            "sparsity_summary": {"global_sparsity_ratio": 0.0},
            "feature_groups_present": feature_schema.get("feature_groups", []),
            "global_null_ratio": 0.0,
            "global_sparsity_ratio": 0.0,
        }

    null_ratios: dict[str, float] = {}
    non_zero = 0
    total_values = 0

    for feature_name in feature_names:
        values = [row["feature_vector"].get(feature_name) for row in feature_rows]
        null_count = sum(1 for value in values if value is None)
        null_ratios[feature_name] = round(null_count / len(values), 6)
        for value in values:
            if value is None:
                continue
            total_values += 1
            if value not in (0, 0.0, False):
                non_zero += 1

    global_null_ratio = round(sum(null_ratios.values()) / len(null_ratios), 6)
    global_sparsity_ratio = round(1.0 - (non_zero / total_values), 6) if total_values else 0.0

    return {
        "total_feature_count": len(feature_names),
        "null_ratio_per_feature": null_ratios,
        "sparsity_summary": {
            "global_sparsity_ratio": global_sparsity_ratio,
            "non_zero_values": non_zero,
            "total_non_null_values": total_values,
        },
        "feature_groups_present": feature_schema.get("feature_groups", []),
        "global_null_ratio": global_null_ratio,
        "global_sparsity_ratio": global_sparsity_ratio,
    }
