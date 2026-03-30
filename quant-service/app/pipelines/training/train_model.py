from __future__ import annotations

import time
from typing import Any

import lightgbm as lgb
import numpy as np
import xgboost as xgb
from sklearn import __version__ as sklearn_version
from sklearn.ensemble import RandomForestClassifier
from sklearn.linear_model import LogisticRegression

from app.pipelines.training.benchmark_runner import compute_classification_and_ranking_metrics
from app.pipelines.training.model_calibration import compute_calibration_error


def train_model(dataset: dict[str, Any], model_config: dict[str, Any]) -> dict[str, Any]:
    algorithm_family = str(model_config.get("algorithm_family") or model_config.get("algorithm") or "logistic_regression")
    model, resolved_hyperparams, algorithm_version = _build_model(algorithm_family, model_config)

    training_started = time.perf_counter()
    model.fit(dataset["X_train"], dataset["y_train"])
    training_duration_seconds = time.perf_counter() - training_started

    inference_started = time.perf_counter()
    validation_scores = _predict_scores(model, dataset["X_validation"])
    inference_duration_seconds = time.perf_counter() - inference_started

    metrics = compute_classification_and_ranking_metrics(dataset["validation_rows"], validation_scores)
    metrics["calibration_error"] = compute_calibration_error(dataset["y_validation"].tolist(), validation_scores)
    metrics["training_duration_seconds"] = float(training_duration_seconds)
    metrics["inference_duration_seconds"] = float(inference_duration_seconds)

    signature = {
        "feature_keys": dataset["feature_keys"],
        "target_name": "target_value",
        "algorithm": algorithm_family,
        "algorithm_family": algorithm_family,
        "algorithm_version": algorithm_version,
        "training_shape": list(dataset["X_train"].shape),
        "validation_shape": list(dataset["X_validation"].shape),
    }

    return {
        "model": model,
        "algorithm": algorithm_family,
        "algorithm_family": algorithm_family,
        "algorithm_name": algorithm_family,
        "algorithm_version": algorithm_version,
        "validation_scores": validation_scores,
        "metrics": metrics,
        "signature": signature,
        "resolved_hyperparams": resolved_hyperparams,
    }


def _build_model(algorithm_family: str, model_config: dict[str, Any]) -> tuple[Any, dict[str, Any], str]:
    random_seed = int(model_config.get("random_seed", 42))

    if algorithm_family == "logistic_regression":
        hyperparams = {
            "max_iter": int(model_config.get("max_iter", 1000)),
            "solver": str(model_config.get("solver", "lbfgs")),
            "random_state": random_seed,
        }
        return LogisticRegression(**hyperparams), hyperparams, sklearn_version

    if algorithm_family == "random_forest":
        hyperparams = {
            "n_estimators": int(model_config.get("n_estimators", 200)),
            "max_depth": None if model_config.get("max_depth") in (None, "none") else int(model_config["max_depth"]),
            "min_samples_leaf": int(model_config.get("min_samples_leaf", 1)),
            "random_state": random_seed,
            "n_jobs": int(model_config.get("n_jobs", -1)),
        }
        return RandomForestClassifier(**hyperparams), hyperparams, sklearn_version

    if algorithm_family == "lightgbm":
        hyperparams = {
            "n_estimators": int(model_config.get("n_estimators", 200)),
            "learning_rate": float(model_config.get("learning_rate", 0.05)),
            "num_leaves": int(model_config.get("num_leaves", 31)),
            "max_depth": int(model_config.get("max_depth", -1)),
            "random_state": random_seed,
            "verbosity": -1,
        }
        return lgb.LGBMClassifier(**hyperparams), hyperparams, lgb.__version__

    if algorithm_family == "xgboost":
        hyperparams = {
            "n_estimators": int(model_config.get("n_estimators", 200)),
            "learning_rate": float(model_config.get("learning_rate", 0.05)),
            "max_depth": int(model_config.get("max_depth", 6)),
            "subsample": float(model_config.get("subsample", 1.0)),
            "colsample_bytree": float(model_config.get("colsample_bytree", 1.0)),
            "random_state": random_seed,
            "n_jobs": int(model_config.get("n_jobs", 1)),
            "eval_metric": "logloss",
        }
        return xgb.XGBClassifier(**hyperparams), hyperparams, xgb.__version__

    raise ValueError(f"Unsupported algorithm_family: {algorithm_family}")


def _predict_scores(model: Any, X_validation: np.ndarray) -> list[float]:
    if hasattr(model, "predict_proba"):
        return model.predict_proba(X_validation)[:, 1].tolist()
    if hasattr(model, "decision_function"):
        raw_scores = model.decision_function(X_validation)
        scores = 1.0 / (1.0 + np.exp(-raw_scores))
        return scores.tolist()

    raise ValueError("Model does not expose predict_proba or decision_function")
