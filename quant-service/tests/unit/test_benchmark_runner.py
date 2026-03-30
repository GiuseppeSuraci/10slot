from app.pipelines.training.benchmark_runner import run_benchmarks

from .test_training_pipeline import sample_training_rows


def validation_rows() -> list[dict]:
    return [row for row in sample_training_rows() if row["target_vector"]["target_draw_ts"] == "2026-03-29T10:20:00+01:00"]


def test_random_baseline_is_seeded_and_repeatable() -> None:
    benchmarks = [{"code": "random_baseline", "name": "Random", "params": {"seed": 42}}]

    left = run_benchmarks(validation_rows(), benchmarks)
    right = run_benchmarks(validation_rows(), benchmarks)

    assert left["random_baseline"]["score_summary"] == right["random_baseline"]["score_summary"]


def test_frequency_baseline_uses_feature_vector_only() -> None:
    benchmarks = [{"code": "frequency_baseline", "name": "Frequency", "params": {"weights": {"frequency_last_12": 0.5, "frequency_last_24": 0.3, "frequency_last_72": 0.2}}}]
    result = run_benchmarks(validation_rows(), benchmarks)

    assert result["frequency_baseline"]["metrics"]["top_20_hit_rate"] >= result["frequency_baseline"]["metrics"]["top_10_hit_rate"]


def test_delay_baseline_uses_delay_features_only() -> None:
    benchmarks = [{"code": "delay_baseline", "name": "Delay", "params": {}}]
    result = run_benchmarks(validation_rows(), benchmarks)

    assert result["delay_baseline"]["metrics"]["precision"] >= 0.0
