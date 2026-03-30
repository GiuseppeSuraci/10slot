from __future__ import annotations

from app.pipelines.backtest.run_backtest import run_backtest
from app.pipelines.backtest.window_builder import validate_backtest_config
from app.schemas.backtest import BacktestConfigValidationPayload, BacktestRunRequest
from app.pipelines.training.build_training_dataset import validate_training_dataset


class BacktestService:
    def validate_config(self, request: BacktestRunRequest) -> BacktestConfigValidationPayload:
        errors, normalized = validate_backtest_config(request.payload.backtest_config)
        dataset_errors = validate_training_dataset([row.model_dump() for row in request.payload.feature_rows])
        errors.extend(dataset_errors)

        return BacktestConfigValidationPayload(
            valid=len(errors) == 0,
            errors=errors,
            normalized_config=normalized,
        )

    def run(self, request: BacktestRunRequest) -> dict:
        errors, normalized = validate_backtest_config(request.payload.backtest_config)
        if errors:
            raise RuntimeError("; ".join(errors))

        payload = request.payload.model_dump(by_alias=True)
        payload["backtest_config"] = normalized

        return run_backtest(
            payload=payload,
            run_id=request.run_id,
            feature_set_version=request.feature_set_version or "unknown",
        )
