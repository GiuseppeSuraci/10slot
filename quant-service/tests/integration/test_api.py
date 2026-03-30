from fastapi.testclient import TestClient

from app.main import app

client = TestClient(app)


def test_health_endpoint() -> None:
    response = client.get("/health")

    assert response.status_code == 200
    assert response.json()["status"] == "ok"


def test_contracts_info_endpoint() -> None:
    response = client.get("/contracts/v1")

    assert response.status_code == 200
    assert response.json()["payload"]["contract_version"] == "v1"


def test_validate_ingest_payload_valid() -> None:
    payload = {
        "contract_version": "v1",
        "request_id": "py-test-001",
        "run_id": None,
        "feature_set_version": None,
        "dataset_range": None,
        "payload": {
            "source_code": "local_demo_json",
            "draws": [
                {
                    "draw_timestamp": "2026-03-29T10:00:00+01:00",
                    "numbers": [1, 4, 7, 9, 11, 13, 16, 18, 22, 27, 31, 35, 39, 44, 48, 53, 61, 70, 79, 88],
                }
            ],
        },
        "meta": {},
    }

    response = client.post("/contracts/v1/validate-ingest-payload", json=payload)

    assert response.status_code == 200
    assert response.json()["payload"]["valid"] is True


def test_validate_ingest_payload_invalid() -> None:
    payload = {
        "contract_version": "v1",
        "request_id": "py-test-002",
        "payload": {
            "source_code": "local_demo_json",
            "draws": [
                {
                    "draw_timestamp": "invalid",
                    "numbers": [1, 1, 2],
                }
            ],
        },
        "meta": {},
    }

    response = client.post("/contracts/v1/validate-ingest-payload", json=payload)

    assert response.status_code == 200
    assert response.json()["status"] == "invalid"
    assert response.json()["payload"]["invalid_items"] == 1
