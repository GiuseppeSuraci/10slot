from __future__ import annotations

import math
from collections import Counter
from collections.abc import Sequence
from datetime import datetime
from statistics import mean, pstdev

from app.pipelines.features.history_window import (
    appeared_in_last,
    count_appearances,
    current_delay,
    delay_series,
    last_n,
)


def build_feature_vector(
    history: Sequence[set[int]],
    target_draw_ts: datetime,
    number: int,
    lookback_config: dict,
    build_params: dict,
) -> dict[str, float | int | bool | None]:
    cooccurrence_window = int(lookback_config.get("cooccurrence_window", 72))

    return {
        "frequency_last_12": count_appearances(history, number, 12),
        "frequency_last_24": count_appearances(history, number, 24),
        "frequency_last_72": count_appearances(history, number, 72),
        "frequency_last_144": count_appearances(history, number, 144),
        "frequency_last_288": count_appearances(history, number, 288),
        "current_delay": current_delay(history, number),
        "average_delay_last_72": average_delay(history, number, 72),
        "average_delay_last_144": average_delay(history, number, 144),
        "delay_zscore_last_144": delay_zscore(history, number, 144),
        "appeared_in_previous_draw": appeared_in_last(history, number, 1),
        "appeared_in_last_3_draws": appeared_in_last(history, number, 3),
        "appeared_in_last_5_draws": appeared_in_last(history, number, 5),
        "appeared_in_last_10_draws": appeared_in_last(history, number, 10),
        "decade_index": (number - 1) // 10,
        "low_high_bucket": 0 if number <= 45 else 1,
        "draw_hour": target_draw_ts.hour,
        "draw_minute": target_draw_ts.minute,
        "weekday_index": target_draw_ts.weekday(),
        "cooccurrence_strength_last_72": cooccurrence_strength(
            history,
            number,
            cooccurrence_window,
            int(build_params.get("cooccurrence_top_k", 10)),
        ),
        "local_presence_ratio_last_72": presence_ratio(history, number, 72),
        "local_presence_ratio_last_144": presence_ratio(history, number, 144),
    }


def average_delay(history: Sequence[set[int]], number: int, window_size: int) -> float:
    delays = delay_series(history, number, window_size)
    if not delays:
        return 0.0
    return float(mean(delays))


def delay_zscore(history: Sequence[set[int]], number: int, window_size: int) -> float | None:
    delays = delay_series(history, number, window_size)
    if len(delays) < 2:
        return None

    std = pstdev(delays)
    if math.isclose(std, 0.0):
        return None

    current = delays[-1]
    return float((current - mean(delays)) / std)


def presence_ratio(history: Sequence[set[int]], number: int, window_size: int) -> float:
    window = last_n(history, window_size)
    if not window:
        return 0.0
    return float(count_appearances(history, number, window_size) / len(window))


def cooccurrence_strength(
    history: Sequence[set[int]],
    number: int,
    window_size: int,
    top_k: int,
) -> float:
    window = last_n(history, window_size)
    if not window:
        return 0.0

    frequencies: Counter[int] = Counter()
    for draw in window:
        frequencies.update(draw)

    top_peers = [
        candidate
        for candidate, _ in frequencies.most_common(top_k + 1)
        if candidate != number
    ][:top_k]

    if not top_peers:
        return 0.0

    paired_hits = sum(
        1
        for draw in window
        if number in draw and any(peer in draw for peer in top_peers)
    )

    return float(paired_hits / len(window))
