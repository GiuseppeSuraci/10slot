from fastapi import APIRouter

from app.schemas.common import StandardResponseEnvelope
from app.schemas.features import FeatureBuildRequest
from app.schemas.features_v2 import AdvancedFeatureBuildRequest, FeatureSetComparisonRequest, FeatureUsefulnessRequest
from app.services.feature_builder_service import FeatureBuilderService

router = APIRouter(prefix="/api/v1/features", tags=["features"])
service = FeatureBuilderService()


@router.get("/health", response_model=StandardResponseEnvelope)
def health() -> StandardResponseEnvelope:
    return StandardResponseEnvelope(
        status="ok",
        payload={
            "pipeline": "feature-engineering-v2",
            "point_in_time_safe": True,
        },
    )


@router.post("/build", response_model=StandardResponseEnvelope)
def build(request: FeatureBuildRequest) -> StandardResponseEnvelope:
    payload = service.build(request)

    return StandardResponseEnvelope(
        status="ok",
        request_id=request.request_id,
        payload=payload,
        meta=request.meta,
    )


@router.post("/build-advanced", response_model=StandardResponseEnvelope)
def build_advanced(request: AdvancedFeatureBuildRequest) -> StandardResponseEnvelope:
    payload = service.build_advanced(request)

    return StandardResponseEnvelope(
        status="ok",
        request_id=request.request_id,
        payload=payload,
        meta=request.meta,
    )


@router.post("/validate-no-leakage", response_model=StandardResponseEnvelope)
def validate_no_leakage(request: FeatureBuildRequest) -> StandardResponseEnvelope:
    validation = service.validate_no_leakage(request)

    return StandardResponseEnvelope(
        status="ok" if validation.passed else "invalid",
        request_id=request.request_id,
        payload=validation.model_dump(),
        meta=request.meta,
    )


@router.post("/analyze-usefulness", response_model=StandardResponseEnvelope)
def analyze_usefulness(request: FeatureUsefulnessRequest) -> StandardResponseEnvelope:
    payload = service.analyze_usefulness(request)

    return StandardResponseEnvelope(
        status="ok",
        request_id=request.request_id,
        payload=payload,
        meta=request.meta,
    )


@router.post("/compare-feature-sets", response_model=StandardResponseEnvelope)
def compare_feature_sets(request: FeatureSetComparisonRequest) -> StandardResponseEnvelope:
    payload = service.compare_feature_sets(request)

    return StandardResponseEnvelope(
        status="ok",
        request_id=request.request_id,
        payload=payload,
        meta=request.meta,
    )
