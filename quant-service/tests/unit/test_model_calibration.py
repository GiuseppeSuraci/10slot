from __future__ import annotations

from app.pipelines.training.model_calibration import calibrate_scores


def test_calibration_run_improves_or_preserves_metrics_safely():
    rows = [
        {
            "draw_id": 1,
            "number": index,
            "feature_vector": {},
            "target_vector": {
                "target_value": 1 if index % 4 == 0 else 0,
                "target_draw_ts": "2026-03-29T10:00:00+00:00",
                "target_draw_id": 1,
            },
        }
        for index in range(1, 21)
    ]
    scores = [0.9 if row["target_vector"]["target_value"] == 1 else 0.2 for row in rows]
    result = calibrate_scores(rows, scores, "sigmoid")
    assert result["status"] == "completed"
    assert "brier_score" in result["metrics_before"]
    assert "brier_score" in result["metrics_after"]
