from fastapi import APIRouter

from app.schemas.common import StandardResponseEnvelope
from app.schemas.contracts import PipelineHealthCheckRequest

router = APIRouter(prefix="/pipelines", tags=["pipelines"])


@router.post("/features/health-check", response_model=StandardResponseEnvelope)
def features_health_check(request: PipelineHealthCheckRequest) -> StandardResponseEnvelope:
    return _pipeline_response("features", request)


@router.post("/training/health-check", response_model=StandardResponseEnvelope)
def training_health_check(request: PipelineHealthCheckRequest) -> StandardResponseEnvelope:
    return _pipeline_response("training", request)


@router.post("/backtest/health-check", response_model=StandardResponseEnvelope)
def backtest_health_check(request: PipelineHealthCheckRequest) -> StandardResponseEnvelope:
    return _pipeline_response("backtest", request)


def _pipeline_response(name: str, request: PipelineHealthCheckRequest) -> StandardResponseEnvelope:
    return StandardResponseEnvelope(
        status="ok",
        request_id=request.request_id,
        payload={
            "pipeline": name,
            "ready": True,
            "mode": "skeleton",
        },
    )
