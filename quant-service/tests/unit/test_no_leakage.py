from copy import deepcopy

from app.pipelines.features.build_feature_matrix import build_feature_matrix

from .test_feature_pipeline import sample_payload


def _rows_by_key(result: dict, draw_ids: set[int]) -> dict[tuple[int, int], dict]:
    return {
        (row["draw_id"], row["number"]): row
        for row in result["feature_rows"]
        if row["draw_id"] in draw_ids
    }


def test_features_use_only_past_draws() -> None:
    payload = sample_payload()
    result = build_feature_matrix(payload, run_id="leak-001", feature_set_version="tenlotto-v1")
    row = next(row for row in result["feature_rows"] if row["draw_id"] == 2 and row["number"] == 1)

    assert row["feature_vector"]["frequency_last_12"] == 1
    assert row["feature_vector"]["appeared_in_previous_draw"] is True
    assert row["target_vector"]["target_value"] == 1


def test_future_draw_change_does_not_change_past_features() -> None:
    baseline_payload = sample_payload()
    changed_payload = deepcopy(baseline_payload)
    changed_payload.draws[-1].numbers = [51, 52, 53, 54, 55, 56, 57, 58, 59, 60, 61, 62, 63, 64, 65, 66, 67, 68, 69, 70]

    baseline = build_feature_matrix(baseline_payload, run_id="leak-002", feature_set_version="tenlotto-v1")
    changed = build_feature_matrix(changed_payload, run_id="leak-003", feature_set_version="tenlotto-v1")

    baseline_rows = _rows_by_key(baseline, {1, 2})
    changed_rows = _rows_by_key(changed, {1, 2})

    assert baseline_rows.keys() == changed_rows.keys()
    assert all(baseline_rows[key]["checksum"] == changed_rows[key]["checksum"] for key in baseline_rows)


def test_target_is_current_draw_only() -> None:
    payload = sample_payload()
    result = build_feature_matrix(payload, run_id="leak-004", feature_set_version="tenlotto-v1")

    positive_row = next(row for row in result["feature_rows"] if row["draw_id"] == 3 and row["number"] == 46)
    negative_row = next(row for row in result["feature_rows"] if row["draw_id"] == 3 and row["number"] == 1)

    assert positive_row["target_vector"]["target_value"] == 1
    assert negative_row["target_vector"]["target_value"] == 0
