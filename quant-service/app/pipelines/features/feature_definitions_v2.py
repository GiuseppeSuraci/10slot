from __future__ import annotations

import math
from collections import Counter
from collections.abc import Sequence
from statistics import mean

from app.pipelines.features.feature_definitions import (
    average_delay,
    build_feature_vector as build_feature_vector_v1,
    cooccurrence_strength,
    presence_ratio,
)
from app.pipelines.features.history_window import appeared_in_last, count_appearances, current_delay, last_n


def build_feature_vector(
    history: Sequence[set[int]],
    target_draw_ts,
    number: int,
    lookback_config: dict,
    build_params: dict,
) -> dict[str, float | int | bool | None]:
    feature_vector = build_feature_vector_v1(history, target_draw_ts, number, lookback_config, build_params)

    feature_vector.update(
        {
            "weighted_frequency_last_24": weighted_frequency(history, number, 24),
            "weighted_frequency_last_72": weighted_frequency(history, number, 72),
            "weighted_frequency_last_144": weighted_frequency(history, number, 144),
            "current_absence_streak": current_absence_streak(history, number),
            "current_presence_streak": current_presence_streak(history, number),
            "max_presence_streak_last_72": max_presence_streak(history, number, 72),
            "max_absence_streak_last_72": max_absence_streak(history, number, 72),
            "appeared_after_presence_last_1_rate": transition_rate(history, number, condition_window=1, condition="presence"),
            "appeared_after_absence_last_1_rate": transition_rate(history, number, condition_window=1, condition="absence"),
            "appeared_after_presence_last_3_rate": transition_rate(history, number, condition_window=3, condition="presence"),
            "appeared_after_absence_last_3_rate": transition_rate(history, number, condition_window=3, condition="absence"),
            "decade_entropy_last_72": decade_entropy(history, 72),
            "decade_entropy_last_144": decade_entropy(history, 144),
            "number_presence_entropy_last_72": number_presence_entropy(history, number, 72),
            "hour_bucket": target_draw_ts.hour // 6,
            "quarter_of_hour": target_draw_ts.minute // 15,
            "minutes_from_day_start": target_draw_ts.hour * 60 + target_draw_ts.minute,
            "weekday_weekend_flag": 1 if target_draw_ts.weekday() >= 5 else 0,
            "top_cooccurrence_strength_last_72": top_cooccurrence_strength(history, number, 72),
            "top_cooccurrence_strength_last_144": top_cooccurrence_strength(history, number, 144),
            "cooccurrence_with_recent_hot_numbers_last_72": cooccurrence_with_recent_hot_numbers(history, number, 72),
            "frequency_momentum_12_vs_72": presence_ratio(history, number, 12) - presence_ratio(history, number, 72),
            "frequency_momentum_24_vs_144": presence_ratio(history, number, 24) - presence_ratio(history, number, 144),
            "delay_momentum_last_12_vs_72": average_delay(history, number, 12) - average_delay(history, number, 72),
            "normalized_current_delay": normalized_current_delay(history, number, 144),
            "normalized_frequency_last_72": presence_ratio(history, number, 72),
            "normalized_weighted_frequency_last_72": weighted_frequency(history, number, 72),
        }
    )

    return feature_vector


def weighted_frequency(history: Sequence[set[int]], number: int, window_size: int, decay: float = 0.9) -> float:
    window = last_n(history, window_size)
    if not window:
        return 0.0

    weights = [decay**distance for distance in reversed(range(len(window)))]
    weighted_sum = sum(weight for weight, draw in zip(weights, window, strict=False) if number in draw)
    return float(weighted_sum / sum(weights))


def current_absence_streak(history: Sequence[set[int]], number: int) -> int:
    return current_delay(history, number)


def current_presence_streak(history: Sequence[set[int]], number: int) -> int:
    streak = 0
    for draw in reversed(history):
        if number in draw:
            streak += 1
        else:
            break
    return streak


def max_presence_streak(history: Sequence[set[int]], number: int, window_size: int) -> int:
    return _max_binary_streak(last_n(history, window_size), number, present=True)


def max_absence_streak(history: Sequence[set[int]], number: int, window_size: int) -> int:
    return _max_binary_streak(last_n(history, window_size), number, present=False)


def transition_rate(history: Sequence[set[int]], number: int, condition_window: int, condition: str) -> float:
    window = list(history)
    if len(window) <= condition_window:
        return 0.0

    conditioned_count = 0
    positive_count = 0

    for index in range(condition_window, len(window)):
        previous_slice = window[index - condition_window:index]
        previous_condition = any(number in draw for draw in previous_slice)
        if condition == "absence":
            previous_condition = not previous_condition

        if previous_condition:
            conditioned_count += 1
            if number in window[index]:
                positive_count += 1

    if conditioned_count == 0:
        return 0.0

    return float(positive_count / conditioned_count)


def decade_entropy(history: Sequence[set[int]], window_size: int) -> float:
    window = last_n(history, window_size)
    if not window:
        return 0.0

    counts: Counter[int] = Counter()
    for draw in window:
        for number in draw:
            counts[(number - 1) // 10] += 1

    return normalized_entropy(list(counts.values()), max_bins=9)


def number_presence_entropy(history: Sequence[set[int]], number: int, window_size: int) -> float:
    window = last_n(history, window_size)
    if not window:
        return 0.0

    presence = count_appearances(history, number, window_size)
    absence = len(window) - presence
    return normalized_entropy([presence, absence], max_bins=2)


def top_cooccurrence_strength(history: Sequence[set[int]], number: int, window_size: int) -> float:
    window = last_n(history, window_size)
    if not window:
        return 0.0

    pair_counts: Counter[int] = Counter()
    for draw in window:
        if number in draw:
            pair_counts.update(peer for peer in draw if peer != number)

    if not pair_counts:
        return 0.0

    top_peer, _ = pair_counts.most_common(1)[0]
    paired_hits = sum(1 for draw in window if number in draw and top_peer in draw)
    return float(paired_hits / len(window))


def cooccurrence_with_recent_hot_numbers(history: Sequence[set[int]], number: int, window_size: int, hot_k: int = 5) -> float:
    window = last_n(history, window_size)
    if not window:
        return 0.0

    frequencies: Counter[int] = Counter()
    for draw in window:
        frequencies.update(draw)

    hot_numbers = [candidate for candidate, _ in frequencies.most_common(hot_k + 1) if candidate != number][:hot_k]
    if not hot_numbers:
        return 0.0

    paired_hits = sum(1 for draw in window if number in draw and any(peer in draw for peer in hot_numbers))
    return float(paired_hits / len(window))


def normalized_current_delay(history: Sequence[set[int]], number: int, normalization_window: int) -> float:
    denominator = max(1, min(len(history), normalization_window))
    return float(current_delay(history, number) / denominator)


def normalized_entropy(counts: list[int], max_bins: int) -> float:
    total = sum(counts)
    if total <= 0 or max_bins <= 1:
        return 0.0

    entropy = 0.0
    for count in counts:
        if count <= 0:
            continue
        probability = count / total
        entropy -= probability * math.log2(probability)

    return float(entropy / math.log2(max_bins))


def _max_binary_streak(window: Sequence[set[int]], number: int, present: bool) -> int:
    best = 0
    current = 0

    for draw in window:
        condition = number in draw
        if present:
            if condition:
                current += 1
                best = max(best, current)
            else:
                current = 0
        else:
            if not condition:
                current += 1
                best = max(best, current)
            else:
                current = 0

    return best
