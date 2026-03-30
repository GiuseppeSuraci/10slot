from __future__ import annotations

from typing import Any


def build_windows(draw_ids: list[int], draw_ts_map: dict[int, str], config: dict[str, Any]) -> list[dict[str, Any]]:
    strategy = config.get("window_strategy", "expanding")
    minimum_train_draws = int(config.get("minimum_train_draws", 50))
    test_draws_per_window = int(config.get("test_draws_per_window", 1))
    step_draws = int(config.get("step_draws", 1))
    rolling_train_draws = config.get("rolling_train_draws")
    rolling_train_draws = int(rolling_train_draws) if rolling_train_draws is not None else None

    windows: list[dict[str, Any]] = []
    window_index = 1
    cursor = minimum_train_draws

    while cursor + test_draws_per_window <= len(draw_ids):
        if strategy == "rolling":
            train_start_index = max(0, cursor - (rolling_train_draws or minimum_train_draws))
        else:
            train_start_index = 0

        train_ids = draw_ids[train_start_index:cursor]
        test_ids = draw_ids[cursor:cursor + test_draws_per_window]

        if len(train_ids) < minimum_train_draws or len(test_ids) == 0:
            cursor += step_draws
            continue

        windows.append({
            "window_index": window_index,
            "train_draw_ids": train_ids,
            "test_draw_ids": test_ids,
            "train_start_ts": draw_ts_map[train_ids[0]] if train_ids else None,
            "train_end_ts": draw_ts_map[train_ids[-1]] if train_ids else None,
            "test_start_ts": draw_ts_map[test_ids[0]],
            "test_end_ts": draw_ts_map[test_ids[-1]],
            "train_draw_count": len(train_ids),
            "test_draw_count": len(test_ids),
        })

        window_index += 1
        cursor += step_draws

    return windows


def validate_backtest_config(config: dict[str, Any]) -> tuple[list[str], dict[str, Any]]:
    normalized = {
        "minimum_train_draws": int(config.get("minimum_train_draws", 50)),
        "test_draws_per_window": int(config.get("test_draws_per_window", 1)),
        "step_draws": int(config.get("step_draws", 1)),
        "window_strategy": str(config.get("window_strategy", "expanding")),
        "rolling_train_draws": config.get("rolling_train_draws"),
    }
    errors: list[str] = []
    if normalized["minimum_train_draws"] <= 0:
        errors.append("minimum_train_draws must be > 0")
    if normalized["test_draws_per_window"] <= 0:
        errors.append("test_draws_per_window must be > 0")
    if normalized["step_draws"] <= 0:
        errors.append("step_draws must be > 0")
    if normalized["window_strategy"] not in {"expanding", "rolling"}:
        errors.append("window_strategy must be expanding or rolling")
    if normalized["window_strategy"] == "rolling" and normalized["rolling_train_draws"] is None:
        errors.append("rolling_train_draws is required for rolling strategy")
    if normalized["rolling_train_draws"] is not None:
        normalized["rolling_train_draws"] = int(normalized["rolling_train_draws"])
        if normalized["rolling_train_draws"] <= 0:
            errors.append("rolling_train_draws must be > 0")

    return errors, normalized
