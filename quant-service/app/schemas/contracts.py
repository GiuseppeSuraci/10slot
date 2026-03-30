from typing import Any

from pydantic import BaseModel, Field, model_validator


class DrawPayloadItem(BaseModel):
    draw_timestamp: str
    numbers: list[int]
    source_payload: dict[str, Any] = Field(default_factory=dict)
    source_name: str | None = None
    row_checksum: str | None = None


class StandardRequestEnvelope(BaseModel):
    contract_version: str = "v1"
    request_id: str | None = None
    run_id: str | None = None
    feature_set_version: str | None = None
    dataset_range: dict[str, Any] | None = None
    payload: dict[str, Any] = Field(default_factory=dict)
    meta: dict[str, Any] = Field(default_factory=dict)


class IngestValidationRequest(StandardRequestEnvelope):
    payload: dict[str, Any]


class IngestValidationResponse(BaseModel):
    valid: bool
    total_items: int
    valid_items: int
    invalid_items: int
    errors: list[dict[str, Any]] = Field(default_factory=list)


class PipelineHealthCheckRequest(StandardRequestEnvelope):
    @model_validator(mode="after")
    def validate_contract(self) -> "PipelineHealthCheckRequest":
        if not self.contract_version:
            raise ValueError("contract_version is required")
        return self
