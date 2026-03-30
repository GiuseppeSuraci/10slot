from __future__ import annotations

import hashlib
import json
import pickle
from pathlib import Path
from typing import Any

import mlflow
from app.core.config import settings
from app.pipelines.training.benchmark_runner import run_benchmarks
from app.pipelines.training.build_training_dataset import build_training_dataset, validate_training_dataset
from app.pipelines.training.model_calibration import calibrate_scores
from app.pipelines.training.model_comparison import compare_training_runs
from app.pipelines.training.train_model import train_model
from app.schemas.training import (
    CalibrationRequest,
    DatasetValidationPayload,
    MultiModelTrainingRunRequest,
    TrainingComparisonRequest,
    TrainingRunRequest,
)


class TrainingService:
    def validate_dataset(self, request: TrainingRunRequest) -> DatasetValidationPayload:
        errors = validate_training_dataset([row.model_dump() for row in request.payload.feature_rows])
        return DatasetValidationPayload(valid=len(errors) == 0, total_rows=len(request.payload.feature_rows), errors=errors)

    def run(self, request: TrainingRunRequest) -> dict[str, Any]:
        model_payload = dict(request.payload.model_payload)
        model_payload["algorithm_family"] = str(model_payload.get("algorithm_family") or model_payload.get("algorithm") or "logistic_regression")
        return self._run_single(request, model_payload)

    def run_multimodel(self, request: MultiModelTrainingRunRequest) -> dict[str, Any]:
        algorithms = request.payload.algorithms or [str(request.payload.model_payload.get("algorithm_family", "logistic_regression"))]
        runs: list[dict[str, Any]] = []

        for algorithm_family in algorithms:
            run_request = TrainingRunRequest(
                contract_version=request.contract_version,
                request_id=request.request_id,
                run_id=f"{request.run_id}-{algorithm_family}" if request.run_id else None,
                feature_set_version=request.feature_set_version,
                dataset_range=request.dataset_range,
                payload=request.payload,
                meta=request.meta,
            )
            model_payload = dict(request.payload.model_payload)
            model_payload["algorithm_family"] = algorithm_family
            model_payload["algorithm"] = algorithm_family
            model_payload["calibration_enabled"] = request.payload.calibration_enabled
            model_payload["calibration_method"] = request.payload.calibration_method
            runs.append(self._run_single(run_request, model_payload))

        champion = max(runs, key=lambda item: self._score_training_result(item)) if runs else None

        return {
            "status": "completed",
            "run_id": request.run_id,
            "feature_set_version": request.feature_set_version or "unknown",
            "runs": runs,
            "champion_algorithm_family": champion["algorithm_family"] if champion else None,
            "champion_run_id": champion["run_id"] if champion else None,
            "summary": {
                "total_runs": len(runs),
                "algorithms": [run["algorithm_family"] for run in runs],
                "champion_score": self._score_training_result(champion) if champion else None,
            },
        }

    def compare_runs(self, request: TrainingComparisonRequest) -> dict[str, Any]:
        comparison = compare_training_runs(
            request.payload.primary_run,
            request.payload.secondary_run,
        )
        return {
            "status": "completed",
            "comparison_scope": request.payload.comparison_scope,
            "comparison": comparison,
        }

    def calibrate_model(self, request: CalibrationRequest) -> dict[str, Any]:
        validation_rows = [row.model_dump() for row in request.payload.validation_rows]
        calibration = calibrate_scores(
            validation_rows=validation_rows,
            validation_scores=request.payload.validation_scores,
            calibration_method=request.payload.calibration_method,
        )

        artifact_uri = self._persist_calibration_artifact(calibration["artifact_payload"], request.run_id or "calibration-run")
        return {
            "status": "completed",
            "run_id": request.run_id,
            "calibration_method": calibration["calibration_method"],
            "metrics_before_json": calibration["metrics_before"],
            "metrics_after_json": calibration["metrics_after"],
            "calibration_gain": calibration["calibration_gain"],
            "artifact_uri": artifact_uri,
            "checksum": calibration["checksum"],
        }

    def _run_single(self, request: TrainingRunRequest, model_payload: dict[str, Any]) -> dict[str, Any]:
        feature_rows = [row.model_dump() for row in request.payload.feature_rows]
        dataset = build_training_dataset(
            feature_rows,
            validation_holdout_fraction=float(request.payload.training_config.get("validation_holdout_fraction", 0.2)),
        )
        if len(dataset["train_rows"]) == 0 or len(dataset["validation_rows"]) == 0:
            raise RuntimeError("training dataset must contain both train and validation rows after temporal split")

        training_result = train_model(dataset, model_payload)
        benchmark_metrics = run_benchmarks(
            dataset["validation_rows"],
            [benchmark.model_dump() for benchmark in request.payload.benchmark_config.benchmarks],
        )
        benchmark_avg_delta_top_20 = self._compute_benchmark_delta_top_20(training_result["metrics"], benchmark_metrics)
        training_result["metrics"]["benchmark_avg_delta_top_20"] = benchmark_avg_delta_top_20

        calibration_result: dict[str, Any] | None = None
        if bool(model_payload.get("calibration_enabled", False)):
            calibration_result = calibrate_scores(
                validation_rows=dataset["validation_rows"],
                validation_scores=training_result["validation_scores"],
                calibration_method=str(model_payload.get("calibration_method") or "sigmoid"),
            )
            if calibration_result["metrics_after"]["brier_score"] <= calibration_result["metrics_before"]["brier_score"]:
                previous_metrics = dict(training_result["metrics"])
                training_result["validation_scores"] = calibration_result["scores"]
                training_result["metrics"] = dict(calibration_result["metrics_after"])
                training_result["metrics"]["training_duration_seconds"] = previous_metrics.get("training_duration_seconds", 0.0)
                training_result["metrics"]["inference_duration_seconds"] = previous_metrics.get("inference_duration_seconds", 0.0)
                training_result["metrics"]["benchmark_avg_delta_top_20"] = benchmark_avg_delta_top_20

        artifact_uri, local_artifact_uri = self._persist_model(
            training_result["model"],
            request.run_id or "training-run",
            training_result["algorithm_family"],
        )

        warnings: list[str] = []
        mlflow_run_id: str | None = None
        mlflow_artifact_uri: str | None = None
        try:
            mlflow_run_id, mlflow_artifact_uri = self._track_with_mlflow(
                request=request,
                training_result=training_result,
                benchmark_metrics=benchmark_metrics,
                local_artifact_uri=local_artifact_uri,
                dataset=dataset,
            )
        except Exception as exc:  # pragma: no cover
            warnings.append(f"MLflow unavailable: {exc}")

        checksum = hashlib.sha256(
            json.dumps(
                {
                    "run_id": request.run_id,
                    "metrics": training_result["metrics"],
                    "benchmark_metrics": benchmark_metrics,
                    "signature": training_result["signature"],
                    "algorithm_family": training_result["algorithm_family"],
                },
                sort_keys=True,
                default=str,
            ).encode("utf-8")
        ).hexdigest()

        return {
            "status": "completed",
            "run_id": request.run_id,
            "feature_set_version": request.feature_set_version or "unknown",
            "train_rows": len(dataset["train_rows"]),
            "validation_rows": len(dataset["validation_rows"]),
            "algorithm": training_result["algorithm"],
            "algorithm_family": training_result["algorithm_family"],
            "algorithm_name": training_result["algorithm_name"],
            "algorithm_version": training_result["algorithm_version"],
            "training_mode": "single_model",
            "calibration_enabled": calibration_result is not None,
            "calibration_method": calibration_result["calibration_method"] if calibration_result else None,
            "metrics": training_result["metrics"],
            "benchmark_metrics": benchmark_metrics,
            "model_signature": training_result["signature"],
            "artifact_uri": mlflow_artifact_uri or artifact_uri,
            "mlflow_run_id": mlflow_run_id,
            "warnings": warnings,
            "checksum": checksum,
            "meta": {
                "resolved_hyperparams": training_result["resolved_hyperparams"],
                "dataset_range": dataset["dataset_range"],
                "local_artifact_uri": local_artifact_uri,
                "calibration": calibration_result,
            },
        }

    def _compute_benchmark_delta_top_20(self, metrics: dict[str, Any], benchmark_metrics: dict[str, Any]) -> float:
        benchmark_top_20 = [
            float(payload["metrics"].get("top_20_hit_rate", 0.0))
            for payload in benchmark_metrics.values()
            if payload.get("metrics") is not None
        ]
        if not benchmark_top_20:
            return 0.0
        return float(metrics.get("top_20_hit_rate", 0.0)) - (sum(benchmark_top_20) / len(benchmark_top_20))

    def _persist_model(self, model: Any, run_id: str, algorithm_family: str) -> tuple[str, str]:
        artifact_dir = Path("/app/artifacts/training") / run_id
        artifact_dir.mkdir(parents=True, exist_ok=True)
        model_path = artifact_dir / f"{algorithm_family}.pkl"

        with model_path.open("wb") as handle:
            pickle.dump(model, handle)

        return str(model_path), str(model_path)

    def _persist_calibration_artifact(self, payload: dict[str, Any], run_id: str) -> str:
        artifact_dir = Path("/app/artifacts/calibration") / run_id
        artifact_dir.mkdir(parents=True, exist_ok=True)
        calibration_path = artifact_dir / "calibration.json"
        calibration_path.write_text(json.dumps(payload, sort_keys=True), encoding="utf-8")
        return str(calibration_path)

    def _track_with_mlflow(
        self,
        request: TrainingRunRequest,
        training_result: dict[str, Any],
        benchmark_metrics: dict[str, Any],
        local_artifact_uri: str,
        dataset: dict[str, Any],
    ) -> tuple[str, str]:
        mlflow.set_tracking_uri(settings.mlflow_tracking_uri)
        mlflow.set_experiment("tenlotto-training-v2")

        with mlflow.start_run(run_name=f"training-{request.run_id}") as active_run:
            mlflow.log_params(
                {
                    "feature_set_version": request.feature_set_version or "unknown",
                    "algorithm": training_result["algorithm"],
                    "algorithm_family": training_result["algorithm_family"],
                    "contract_version": request.contract_version,
                    "training_run_id": request.run_id or "",
                    "train_rows": len(dataset["train_rows"]),
                    "validation_rows": len(dataset["validation_rows"]),
                    **training_result["resolved_hyperparams"],
                }
            )
            mlflow.log_metrics({key: float(value) for key, value in training_result["metrics"].items() if value is not None})
            for benchmark_code, benchmark_payload in benchmark_metrics.items():
                for metric_key, metric_value in benchmark_payload["metrics"].items():
                    if metric_value is not None:
                        mlflow.log_metric(f"{benchmark_code}.{metric_key}", float(metric_value))
            mlflow.set_tags(
                {
                    "feature_set_version": request.feature_set_version or "unknown",
                    "algorithm": training_result["algorithm"],
                    "algorithm_family": training_result["algorithm_family"],
                    "contract_version": request.contract_version,
                    "training_run_id": request.run_id or "",
                }
            )
            mlflow.log_artifact(local_artifact_uri, artifact_path="model")
            return active_run.info.run_id, active_run.info.artifact_uri

    def _score_training_result(self, result: dict[str, Any] | None) -> float:
        if not result:
            return 0.0
        metrics = result.get("metrics", {})
        return (
            float(metrics.get("top_20_hit_rate", 0.0)) * 0.45
            + float(metrics.get("top_10_hit_rate", 0.0)) * 0.2
            + float(metrics.get("benchmark_avg_delta_top_20", 0.0)) * 0.25
            - float(metrics.get("brier_score", 0.0)) * 0.1
        )
