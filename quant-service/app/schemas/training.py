from __future__ import annotations

from typing import Any

from pydantic import BaseModel, Field, model_validator

from app.schemas.contracts import StandardRequestEnvelope


class TrainingFeatureRow(BaseModel):
    id: int | None = None
    draw_id: int
    number: int
    feature_vector: dict[str, Any]
    target_vector: dict[str, Any]
    generated_at: str | None = None


class BenchmarkDefinition(BaseModel):
    id: int | None = None
    code: str
    name: str
    benchmark_type: str
    description: str | None = None
    params: dict[str, Any] = Field(default_factory=dict)


class BenchmarkConfig(BaseModel):
    benchmarks: list[BenchmarkDefinition] = Field(default_factory=list)


class TrainingPayload(BaseModel):
    feature_rows: list[TrainingFeatureRow]
    benchmark_config: BenchmarkConfig
    training_config: dict[str, Any] = Field(default_factory=dict)
    model_payload: dict[str, Any] = Field(default_factory=dict, alias="model_config")


class MultiModelTrainingPayload(TrainingPayload):
    algorithms: list[str] = Field(default_factory=list)
    calibration_enabled: bool = False
    calibration_method: str | None = None


class MultiModelTrainingRunRequest(StandardRequestEnvelope):
    payload: MultiModelTrainingPayload


class TrainingComparisonPayload(BaseModel):
    primary_run: dict[str, Any]
    secondary_run: dict[str, Any]
    comparison_scope: str = "same_feature_set_multi_model"


class TrainingComparisonRequest(StandardRequestEnvelope):
    payload: TrainingComparisonPayload


class CalibrationPayload(BaseModel):
    validation_rows: list[TrainingFeatureRow]
    validation_scores: list[float]
    calibration_method: str = "sigmoid"


class CalibrationRequest(StandardRequestEnvelope):
    payload: CalibrationPayload


class TrainingRunRequest(StandardRequestEnvelope):
    payload: TrainingPayload

    @model_validator(mode="after")
    def validate_contract(self) -> "TrainingRunRequest":
        if not self.contract_version:
            raise ValueError("contract_version is required")
        return self


class DatasetValidationPayload(BaseModel):
    valid: bool
    total_rows: int
    errors: list[str] = Field(default_factory=list)
