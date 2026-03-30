from fastapi import APIRouter

from app.schemas.common import StandardResponseEnvelope
from app.schemas.contracts import IngestValidationRequest
from app.services.payload_validator import PayloadValidator

router = APIRouter(prefix="/contracts/v1", tags=["contracts"])

validator = PayloadValidator()


@router.get("", response_model=StandardResponseEnvelope)
def contract_info() -> StandardResponseEnvelope:
    return StandardResponseEnvelope(
        status="ok",
        payload={
            "contract_version": "v1",
            "supported_endpoints": [
                "POST /contracts/v1/validate-ingest-payload",
                "GET /api/v1/features/health",
                "POST /api/v1/features/build",
                "POST /api/v1/features/validate-no-leakage",
                "GET /api/v1/training/health",
                "POST /api/v1/training/run",
                "POST /api/v1/training/validate-dataset",
                "GET /api/v1/backtest/health",
                "POST /api/v1/backtest/run",
                "POST /api/v1/backtest/validate-config",
                "POST /pipelines/features/health-check",
                "POST /pipelines/training/health-check",
                "POST /pipelines/backtest/health-check",
            ],
        },
    )


@router.post("/validate-ingest-payload", response_model=StandardResponseEnvelope)
def validate_ingest_payload(request: IngestValidationRequest) -> StandardResponseEnvelope:
    validation = validator.validate_ingest_payload(request.payload)

    return StandardResponseEnvelope(
        status="ok" if validation.valid else "invalid",
        request_id=request.request_id,
        payload=validation.model_dump(),
    )
