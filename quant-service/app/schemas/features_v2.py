from __future__ import annotations

from typing import Any

from pydantic import BaseModel, Field

from app.schemas.features import FeatureBuildPayload, FeatureBuildRequest, FeatureBuildResponsePayload, FeatureRow


class AdvancedFeatureBuildPayload(FeatureBuildPayload):
    feature_groups: list[str] = Field(default_factory=list)


class AdvancedFeatureBuildRequest(FeatureBuildRequest):
    payload: AdvancedFeatureBuildPayload


class AdvancedFeatureBuildResponsePayload(FeatureBuildResponsePayload):
    feature_metadata_summary: dict[str, Any] = Field(default_factory=dict)


class FeatureUsefulnessPayload(BaseModel):
    feature_rows: list[dict[str, Any]] = Field(default_factory=list)
    feature_schema: dict[str, Any] = Field(default_factory=dict)
    method: str = "variance_redundancy_v1"


class FeatureUsefulnessRequest(BaseModel):
    contract_version: str = "v1"
    request_id: str | None = None
    run_id: str | None = None
    feature_set_version: str | None = None
    dataset_range: dict[str, Any] | None = None
    payload: FeatureUsefulnessPayload
    meta: dict[str, Any] = Field(default_factory=dict)


class FeatureSetComparisonPayload(BaseModel):
    primary: dict[str, Any]
    secondary: dict[str, Any]
    comparison_scope: str = "schema_metadata"


class FeatureSetComparisonRequest(BaseModel):
    contract_version: str = "v1"
    request_id: str | None = None
    run_id: str | None = None
    feature_set_version: str | None = None
    dataset_range: dict[str, Any] | None = None
    payload: FeatureSetComparisonPayload
    meta: dict[str, Any] = Field(default_factory=dict)
