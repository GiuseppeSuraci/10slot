from fastapi import FastAPI

from app.api.v1.endpoints.contracts import router as contracts_router
from app.api.v1.endpoints.backtest import router as backtest_router
from app.api.v1.endpoints.features import router as features_router
from app.api.v1.endpoints.health import router as health_router
from app.api.v1.endpoints.pipelines import router as pipelines_router
from app.api.v1.endpoints.training import router as training_router
from app.core.config import settings

app = FastAPI(title="TenLotto Quant Service", version="0.1.0")

app.include_router(health_router)
app.include_router(contracts_router)
app.include_router(pipelines_router)
app.include_router(features_router)
app.include_router(training_router)
app.include_router(backtest_router)


@app.get("/")
def root() -> dict[str, str]:
    return {"service": settings.app_name, "status": "ok"}
