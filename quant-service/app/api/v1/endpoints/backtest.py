from fastapi import APIRouter

from app.schemas.backtest import BacktestRunRequest
from app.schemas.common import StandardResponseEnvelope
from app.services.backtest_service import BacktestService

router = APIRouter(prefix="/api/v1/backtest", tags=["backtest"])
service = BacktestService()


@router.get("/health", response_model=StandardResponseEnvelope)
def health() -> StandardResponseEnvelope:
    return StandardResponseEnvelope(
        status="ok",
        payload={"pipeline": "backtest-v1", "window_strategies": ["expanding", "rolling"]},
    )


@router.post("/validate-config", response_model=StandardResponseEnvelope)
def validate_config(request: BacktestRunRequest) -> StandardResponseEnvelope:
    validation = service.validate_config(request)
    return StandardResponseEnvelope(
        status="ok" if validation.valid else "invalid",
        request_id=request.request_id,
        payload=validation.model_dump(),
        meta=request.meta,
    )


@router.post("/run", response_model=StandardResponseEnvelope)
def run_backtest_endpoint(request: BacktestRunRequest) -> StandardResponseEnvelope:
    payload = service.run(request)
    return StandardResponseEnvelope(
        status="ok",
        request_id=request.request_id,
        payload=payload,
        meta=request.meta,
    )
