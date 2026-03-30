from __future__ import annotations

from typing import Any


def compare_feature_sets(payload: dict[str, Any]) -> dict[str, Any]:
    primary = payload["primary"]
    secondary = payload["secondary"]

    primary_features = set(primary.get("feature_schema", {}).get("feature_names", []))
    secondary_features = set(secondary.get("feature_schema", {}).get("feature_names", []))
    primary_groups = set(primary.get("feature_groups", []))
    secondary_groups = set(secondary.get("feature_groups", []))

    primary_metadata = primary.get("feature_metadata_summary", {})
    secondary_metadata = secondary.get("feature_metadata_summary", {})

    comparison = {
        "primary_feature_count": len(primary_features),
        "secondary_feature_count": len(secondary_features),
        "added_features": sorted(list(primary_features - secondary_features)),
        "removed_features": sorted(list(secondary_features - primary_features)),
        "shared_feature_count": len(primary_features & secondary_features),
        "primary_group_coverage": sorted(primary_groups),
        "secondary_group_coverage": sorted(secondary_groups),
        "group_delta": {
            "added_groups": sorted(list(primary_groups - secondary_groups)),
            "removed_groups": sorted(list(secondary_groups - primary_groups)),
        },
        "null_ratio_delta": round(
            float(primary_metadata.get("global_null_ratio", 0.0)) - float(secondary_metadata.get("global_null_ratio", 0.0)),
            6,
        ),
        "sparsity_delta": round(
            float(primary_metadata.get("global_sparsity_ratio", 0.0)) - float(secondary_metadata.get("global_sparsity_ratio", 0.0)),
            6,
        ),
        "build_completeness_delta": round(
            float(primary.get("build_completeness", 0.0)) - float(secondary.get("build_completeness", 0.0)),
            6,
        ),
    }

    return {
        "status": "completed",
        "comparison_scope": payload.get("comparison_scope", "schema_metadata"),
        "comparison": comparison,
    }
