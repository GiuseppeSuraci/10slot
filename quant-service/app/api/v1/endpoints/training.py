from fastapi import APIRouter

from app.schemas.common import StandardResponseEnvelope
from app.schemas.training import CalibrationRequest, MultiModelTrainingRunRequest, TrainingComparisonRequest, TrainingRunRequest
from app.services.training_service import TrainingService

router = APIRouter(prefix="/api/v1/training", tags=["training"])
service = TrainingService()


@router.get("/health", response_model=StandardResponseEnvelope)
def health() -> StandardResponseEnvelope:
    return StandardResponseEnvelope(
        status="ok",
        payload={"pipeline": "training-v2", "algorithms": ["logistic_regression", "random_forest", "lightgbm", "xgboost"]},
    )


@router.post("/validate-dataset", response_model=StandardResponseEnvelope)
def validate_dataset(request: TrainingRunRequest) -> StandardResponseEnvelope:
    validation = service.validate_dataset(request)
    return StandardResponseEnvelope(
        status="ok" if validation.valid else "invalid",
        request_id=request.request_id,
        payload=validation.model_dump(),
        meta=request.meta,
    )


@router.post("/run", response_model=StandardResponseEnvelope)
def run_training(request: TrainingRunRequest) -> StandardResponseEnvelope:
    payload = service.run(request)
    return StandardResponseEnvelope(
        status="ok",
        request_id=request.request_id,
        payload=payload,
        meta=request.meta,
    )


@router.post("/run-multimodel", response_model=StandardResponseEnvelope)
def run_multimodel_training(request: MultiModelTrainingRunRequest) -> StandardResponseEnvelope:
    payload = service.run_multimodel(request)
    return StandardResponseEnvelope(
        status="ok",
        request_id=request.request_id,
        payload=payload,
        meta=request.meta,
    )


@router.post("/compare-runs", response_model=StandardResponseEnvelope)
def compare_runs(request: TrainingComparisonRequest) -> StandardResponseEnvelope:
    payload = service.compare_runs(request)
    return StandardResponseEnvelope(
        status="ok",
        request_id=request.request_id,
        payload=payload,
        meta=request.meta,
    )


@router.post("/calibrate-model", response_model=StandardResponseEnvelope)
def calibrate_model(request: CalibrationRequest) -> StandardResponseEnvelope:
    payload = service.calibrate_model(request)
    return StandardResponseEnvelope(
        status="ok",
        request_id=request.request_id,
        payload=payload,
        meta=request.meta,
    )
