from __future__ import annotations

from datetime import datetime
from typing import Any

from pydantic import BaseModel, Field, field_validator, model_validator

from app.schemas.contracts import StandardRequestEnvelope


class FeatureDrawItem(BaseModel):
    draw_id: int
    draw_timestamp: datetime
    numbers: list[int]
    source_name: str | None = None
    row_checksum: str | None = None

    @field_validator("numbers")
    @classmethod
    def validate_numbers(cls, numbers: list[int]) -> list[int]:
        if len(numbers) != 20:
            raise ValueError("numbers must contain exactly 20 items")
        if any(number < 1 or number > 90 for number in numbers):
            raise ValueError("numbers must be between 1 and 90")
        if len(set(numbers)) != len(numbers):
            raise ValueError("numbers must be unique")
        return numbers


class FeatureBuildPayload(BaseModel):
    draws: list[FeatureDrawItem]
    lookback_config: dict[str, Any] = Field(default_factory=dict)
    feature_schema: dict[str, Any] = Field(default_factory=dict)
    build_params: dict[str, Any] = Field(default_factory=dict)


class FeatureBuildRequest(StandardRequestEnvelope):
    payload: FeatureBuildPayload

    @model_validator(mode="after")
    def validate_contract(self) -> "FeatureBuildRequest":
        if not self.contract_version:
            raise ValueError("contract_version is required")
        return self


class FeatureRow(BaseModel):
    draw_id: int
    target_draw_ts: datetime
    number: int
    feature_vector: dict[str, Any]
    target_vector: dict[str, Any]
    checksum: str
    generated_at: datetime


class FeatureBuildResponsePayload(BaseModel):
    status: str
    run_id: str | None = None
    feature_set_version: str
    total_draws_processed: int
    total_rows_generated: int
    completeness_ratio: float | None = None
    feature_rows: list[FeatureRow] = Field(default_factory=list)
    schema_summary: dict[str, Any] = Field(default_factory=dict)
    warnings: list[str] = Field(default_factory=list)
    checksum: str | None = None
    meta: dict[str, Any] = Field(default_factory=dict)


class LeakageValidationPayload(BaseModel):
    passed: bool
    checked_draws: int
    checked_rows: int
    differing_rows: int
    details: list[str] = Field(default_factory=list)
