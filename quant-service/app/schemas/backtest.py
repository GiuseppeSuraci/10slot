from __future__ import annotations

from typing import Any

from pydantic import BaseModel, Field, model_validator

from app.schemas.contracts import StandardRequestEnvelope
from app.schemas.training import BenchmarkConfig, TrainingFeatureRow


class BacktestPayload(BaseModel):
    feature_rows: list[TrainingFeatureRow]
    benchmark_config: BenchmarkConfig
    training_config: dict[str, Any] = Field(default_factory=dict)
    backtest_config: dict[str, Any] = Field(default_factory=dict)
    model_payload: dict[str, Any] = Field(default_factory=dict, alias="model_config")


class BacktestRunRequest(StandardRequestEnvelope):
    payload: BacktestPayload

    @model_validator(mode="after")
    def validate_contract(self) -> "BacktestRunRequest":
        if not self.contract_version:
            raise ValueError("contract_version is required")
        return self


class BacktestConfigValidationPayload(BaseModel):
    valid: bool
    errors: list[str] = Field(default_factory=list)
    normalized_config: dict[str, Any] = Field(default_factory=dict)
