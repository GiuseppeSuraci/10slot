from typing import Any

from pydantic import BaseModel, Field


class DependencyHealthItem(BaseModel):
    name: str
    status: str
    detail: str | None = None


class StandardResponseEnvelope(BaseModel):
    status: str
    contract_version: str = "v1"
    request_id: str | None = None
    payload: dict[str, Any] = Field(default_factory=dict)
    meta: dict[str, Any] = Field(default_factory=dict)
