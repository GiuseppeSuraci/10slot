from __future__ import annotations

from collections.abc import Sequence


def last_n(history: Sequence[set[int]], window_size: int) -> list[set[int]]:
    if window_size <= 0:
        return []
    return list(history[-window_size:])


def count_appearances(history: Sequence[set[int]], number: int, window_size: int) -> int:
    window = last_n(history, window_size)
    return sum(1 for draw in window if number in draw)


def appeared_in_last(history: Sequence[set[int]], number: int, window_size: int) -> bool:
    return any(number in draw for draw in last_n(history, window_size))


def current_delay(history: Sequence[set[int]], number: int) -> int:
    delay = 0
    for draw in reversed(history):
        if number in draw:
            return delay
        delay += 1
    return delay


def delay_series(history: Sequence[set[int]], number: int, window_size: int) -> list[int]:
    window = last_n(history, window_size)
    if not window:
        return []

    positions = [index for index, draw in enumerate(window) if number in draw]
    if not positions:
        return [len(window)]

    delays: list[int] = [positions[0]]
    for previous, current in zip(positions, positions[1:]):
        delays.append(current - previous - 1)
    delays.append(len(window) - positions[-1] - 1)

    return delays
