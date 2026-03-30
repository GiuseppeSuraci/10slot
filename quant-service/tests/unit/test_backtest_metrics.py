from app.pipelines.backtest.metrics import compute_aggregate_metrics, compute_window_metrics


def sample_predictions() -> list[dict]:
    predictions = []
    for rank in range(1, 91):
        predictions.append({
            "draw_id": 1,
            "number": rank,
            "score": 1 - (rank / 100),
            "rank": rank,
            "in_shortlist": rank <= 20,
            "is_hit": rank <= 20,
            "target_value": 1 if rank <= 20 else 0,
            "benchmark_score": 0.5,
            "prediction_meta": {"is_top_10": rank <= 10, "is_top_20": rank <= 20},
        })
    return predictions


def test_window_metrics_are_correct() -> None:
    benchmark_metrics = {
        "frequency_baseline": {
            "metrics": {
                "top_10_hit_rate": 0.2,
                "top_20_hit_rate": 0.4,
            }
        }
    }
    metrics = compute_window_metrics(sample_predictions(), benchmark_metrics)

    assert metrics["hit_count_top_10"] == 10
    assert metrics["hit_count_top_20"] == 20
    assert metrics["precision_top_10"] == 1.0
    assert metrics["precision_top_20"] == 1.0


def test_aggregate_metrics_are_correct() -> None:
    windows = [
        {"window_index": 1, "metrics": {"hit_rate_top_10": 0.5, "hit_rate_top_20": 1.0, "precision_top_10": 0.5, "precision_top_20": 0.5, "average_rank_of_hits": 10.0, "benchmark_delta_top_10": 0.1, "benchmark_delta_top_20": 0.2}, "predictions": [1] * 90, "benchmark_metrics": {"frequency_baseline": {"metrics": {"top_10_hit_rate": 0.4, "top_20_hit_rate": 0.8}}}},
        {"window_index": 2, "metrics": {"hit_rate_top_10": 0.4, "hit_rate_top_20": 0.9, "precision_top_10": 0.4, "precision_top_20": 0.45, "average_rank_of_hits": 12.0, "benchmark_delta_top_10": 0.05, "benchmark_delta_top_20": 0.1}, "predictions": [1] * 90, "benchmark_metrics": {"frequency_baseline": {"metrics": {"top_10_hit_rate": 0.35, "top_20_hit_rate": 0.75}}}},
    ]

    metrics = compute_aggregate_metrics(windows)

    assert metrics["total_windows"] == 2
    assert metrics["total_predictions"] == 180
    assert metrics["best_window_top_20"] == 1
    assert metrics["worst_window_top_20"] == 2
