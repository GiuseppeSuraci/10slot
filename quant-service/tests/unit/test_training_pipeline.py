from app.pipelines.training.build_training_dataset import build_training_dataset
from app.pipelines.training.train_model import train_logistic_regression


def sample_training_rows() -> list[dict]:
    rows: list[dict] = []
    for draw_index, draw_ts in enumerate(
        [
            "2026-03-29T10:00:00+01:00",
            "2026-03-29T10:05:00+01:00",
            "2026-03-29T10:10:00+01:00",
            "2026-03-29T10:15:00+01:00",
            "2026-03-29T10:20:00+01:00",
        ],
        start=1,
    ):
        for number in range(1, 91):
            target = 1 if number <= 20 else 0
            rows.append(
                {
                    "draw_id": draw_index,
                    "number": number,
                    "feature_vector": {
                        "frequency_last_12": 4 if target else 0,
                        "frequency_last_24": 6 if target else 1,
                        "frequency_last_72": 10 if target else 2,
                        "current_delay": 0 if target else 8,
                        "appeared_in_previous_draw": bool(target),
                        "draw_hour": 10,
                        "draw_minute": (draw_index - 1) * 5,
                    },
                    "target_vector": {
                        "target_value": target,
                        "target_draw_ts": draw_ts,
                        "target_draw_id": draw_index,
                    },
                }
            )
    return rows


def test_training_split_is_temporal_not_random() -> None:
    dataset = build_training_dataset(sample_training_rows(), validation_holdout_fraction=0.2)

    assert len({row["target_vector"]["target_draw_ts"] for row in dataset["validation_rows"]}) == 1
    assert dataset["validation_rows"][0]["target_vector"]["target_draw_ts"] == "2026-03-29T10:20:00+01:00"


def test_logistic_regression_training_returns_metrics() -> None:
    dataset = build_training_dataset(sample_training_rows(), validation_holdout_fraction=0.2)
    result = train_logistic_regression(dataset, {"max_iter": 200, "random_seed": 42})

    assert result["algorithm"] == "logistic_regression"
    assert "top_10_hit_rate" in result["metrics"]
    assert "feature_keys" in result["signature"]
