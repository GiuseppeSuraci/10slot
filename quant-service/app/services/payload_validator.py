from datetime import datetime
from typing import Any

from app.schemas.contracts import IngestValidationResponse


class PayloadValidator:
    def validate_ingest_payload(self, payload: dict[str, Any]) -> IngestValidationResponse:
        draws = payload.get("draws", [])
        errors: list[dict[str, Any]] = []
        valid_items = 0

        for index, item in enumerate(draws):
            item_errors: list[str] = []

            draw_timestamp = item.get("draw_timestamp") or item.get("draw_ts") or item.get("timestamp")
            if not draw_timestamp:
                item_errors.append("draw_timestamp is required")
            else:
                try:
                    datetime.fromisoformat(str(draw_timestamp).replace("Z", "+00:00"))
                except ValueError:
                    item_errors.append("draw_timestamp must be a valid ISO timestamp")

            numbers = item.get("numbers", [])
            if not isinstance(numbers, list):
                item_errors.append("numbers must be a list")
                numbers = []

            if len(numbers) != 20:
                item_errors.append("numbers must contain exactly 20 items")

            normalized_numbers: list[int] = []
            for number in numbers:
                if not isinstance(number, int):
                    item_errors.append("numbers must contain integers")
                    continue
                normalized_numbers.append(number)

            if normalized_numbers and any(number < 1 or number > 90 for number in normalized_numbers):
                item_errors.append("numbers must be between 1 and 90")

            if len(normalized_numbers) != len(set(normalized_numbers)):
                item_errors.append("numbers must be unique")

            if item_errors:
                errors.append({"index": index, "draw_timestamp": draw_timestamp, "errors": item_errors})
            else:
                valid_items += 1

        total_items = len(draws)

        return IngestValidationResponse(
            valid=len(errors) == 0,
            total_items=total_items,
            valid_items=valid_items,
            invalid_items=total_items - valid_items,
            errors=errors,
        )
