from redis import Redis
from sqlalchemy import create_engine, text

from fastapi import APIRouter

from app.core.config import settings
from app.schemas.common import DependencyHealthItem, StandardResponseEnvelope

router = APIRouter(tags=["health"])


@router.get("/health", response_model=StandardResponseEnvelope)
def health() -> StandardResponseEnvelope:
    return StandardResponseEnvelope(
        status="ok",
        payload={
            "service": settings.app_name,
            "environment": settings.app_env,
        },
    )


@router.get("/health/dependencies", response_model=StandardResponseEnvelope)
def dependency_health() -> StandardResponseEnvelope:
    dependencies = [
        _check_database(),
        _check_redis(),
    ]

    overall_status = "ok" if all(item.status == "ok" for item in dependencies) else "degraded"

    return StandardResponseEnvelope(
        status=overall_status,
        payload={"dependencies": [item.model_dump() for item in dependencies]},
    )


def _check_database() -> DependencyHealthItem:
    try:
        engine = create_engine(settings.database_url, pool_pre_ping=True)
        with engine.connect() as connection:
            connection.execute(text("SELECT 1"))

        return DependencyHealthItem(name="database", status="ok")
    except Exception as exc:  # pragma: no cover
        return DependencyHealthItem(name="database", status="error", detail=str(exc))


def _check_redis() -> DependencyHealthItem:
    try:
        client = Redis.from_url(settings.redis_url)
        client.ping()
        return DependencyHealthItem(name="redis", status="ok")
    except Exception as exc:  # pragma: no cover
        return DependencyHealthItem(name="redis", status="error", detail=str(exc))
