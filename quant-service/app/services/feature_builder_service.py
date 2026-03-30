from __future__ import annotations

from copy import deepcopy

from app.pipelines.features.build_feature_matrix import build_feature_matrix
from app.pipelines.features.feature_set_comparison import compare_feature_sets
from app.pipelines.features.feature_usefulness import analyze_feature_usefulness
from app.schemas.features import FeatureBuildRequest, LeakageValidationPayload
from app.schemas.features_v2 import (
    AdvancedFeatureBuildRequest,
    FeatureSetComparisonRequest,
    FeatureUsefulnessRequest,
)


class FeatureBuilderService:
    def build(self, request: FeatureBuildRequest) -> dict:
        return build_feature_matrix(
            payload=request.payload,
            run_id=request.run_id,
            feature_set_version=request.feature_set_version or "unknown",
        )

    def build_advanced(self, request: AdvancedFeatureBuildRequest) -> dict:
        return build_feature_matrix(
            payload=request.payload,
            run_id=request.run_id,
            feature_set_version=request.feature_set_version or "unknown",
        )

    def analyze_usefulness(self, request: FeatureUsefulnessRequest) -> dict:
        return analyze_feature_usefulness(
            feature_rows=request.payload.feature_rows,
            feature_schema=request.payload.feature_schema,
            method=request.payload.method,
        )

    def compare_feature_sets(self, request: FeatureSetComparisonRequest) -> dict:
        return compare_feature_sets(request.payload.model_dump())

    def validate_no_leakage(self, request: FeatureBuildRequest) -> LeakageValidationPayload:
        draws = sorted(request.payload.draws, key=lambda item: item.draw_timestamp)
        if len(draws) <= 1:
            return LeakageValidationPayload(
                passed=True,
                checked_draws=len(draws),
                checked_rows=len(draws) * 90,
                differing_rows=0,
                details=[],
            )

        original = self.build(request)
        mutated_request = request.model_copy(deep=True)
        mutated_request.payload.draws = deepcopy(draws)
        last_draw = mutated_request.payload.draws[-1]
        last_draw.numbers = _mutated_numbers(last_draw.numbers)
        mutated = self.build(mutated_request)

        original_rows = {
            (row["draw_id"], row["number"]): row
            for row in original["feature_rows"]
            if row["draw_id"] != draws[-1].draw_id
        }
        mutated_rows = {
            (row["draw_id"], row["number"]): row
            for row in mutated["feature_rows"]
            if row["draw_id"] != draws[-1].draw_id
        }

        differing_rows = sum(
            1
            for key, original_row in original_rows.items()
            if original_row["checksum"] != mutated_rows[key]["checksum"]
        )

        return LeakageValidationPayload(
            passed=differing_rows == 0,
            checked_draws=max(len(draws) - 1, 0),
            checked_rows=len(original_rows),
            differing_rows=differing_rows,
            details=[] if differing_rows == 0 else ["Past feature rows changed after mutating a future draw."],
        )


def _mutated_numbers(numbers: list[int]) -> list[int]:
    current = set(numbers)
    replacement = [number for number in range(1, 91) if number not in current][:20]
    if len(replacement) == 20:
        return replacement
    return list(reversed(numbers))
