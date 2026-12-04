from __future__ import annotations

import numpy as np

import pytest
from fastapi.testclient import TestClient
from pydantic import ValidationError

import ml.serve_saber11_model as prediction_api
from ml.serve_saber11_model import (
    PREDICTION_KEYS,
    PredictionInput,
    predict_riasec_affinity,
    predict_scores,
)
from ml.train_saber11_models import FEATURE_COLUMNS, TARGET_COLUMNS
from ml.train_riasec_classifier import RIASEC_ITEM_COLUMNS


class FixedModel:
    def __init__(self) -> None:
        self.features = None

    def predict(self, features):
        self.features = features
        return np.array([[45.0, 250.0, 55.0, 60.0, 70.0, 65.0]])


class FixedClassifier:
    classes_ = ["No STEM", "STEM"]

    def __init__(self) -> None:
        self.named_steps = {"model": type("RandomForestClassifier", (), {})()}
        self.features = None

    def predict_proba(self, features):
        self.features = features
        return np.array([[0.2, 0.8]])


def _prediction_input(**overrides) -> PredictionInput:
    values = {
        "periodo": 20252,
        "cole_area_ubicacion": "URBANA",
        "cole_bilingue": "N",
        "cole_depto_ubicacion": "BOGOTA",
        "cole_genero": "MIXTO",
        "cole_mcpio_ubicacion": "BOGOTA",
        "cole_sede_principal": "S",
        "estu_depto_reside": "BOGOTA",
        "estu_nacionalidad": "COLOMBIA",
        "riasec_answers": [3] * 48,
    }
    return PredictionInput(**(values | overrides))


def test_prediction_api_uses_the_trained_feature_order_and_returns_named_scores() -> None:
    model = FixedModel()
    data = _prediction_input()

    result = predict_scores(model, data)

    assert list(model.features.columns) == FEATURE_COLUMNS
    assert result == {
        "model": "Random Forest",
        "scores": {
            PREDICTION_KEYS[column]: score
            for column, score in zip(TARGET_COLUMNS, [45.0, 250.0, 55.0, 60.0, 70.0, 65.0], strict=True)
        },
    }


def test_riasec_classifier_uses_item_level_answers_and_returns_proxy_affinity() -> None:
    model = FixedClassifier()
    answers = [index % 5 + 1 for index in range(48)]

    result = predict_riasec_affinity(model, answers)

    assert model.features.iloc[0].tolist() == answers
    assert model.features.columns.tolist() == RIASEC_ITEM_COLUMNS
    assert result == {
        "model": "Random Forest",
        "label": "STEM",
        "stem_probability": 0.8,
        "is_proxy": True,
    }


def test_prediction_input_rejects_missing_or_out_of_scale_riasec_answers() -> None:
    with pytest.raises(ValidationError):
        _prediction_input(riasec_answers=[3] * 47)

    with pytest.raises(ValidationError):
        _prediction_input(riasec_answers=[6] * 48)


def test_predict_endpoint_returns_academic_and_riasec_results_together(monkeypatch) -> None:
    monkeypatch.setenv("VOCATIONAL_ML_TOKEN", "test-token")
    monkeypatch.setattr(prediction_api, "load_model", FixedModel)
    monkeypatch.setattr(prediction_api, "load_riasec_model", FixedClassifier)

    response = TestClient(prediction_api.app).post(
        "/predict",
        json=_prediction_input().model_dump(),
        headers={"Authorization": "Bearer test-token"},
    )

    assert response.status_code == 200
    result = response.json()
    assert result["model"] == "Random Forest"
    assert result["scores"]["mathematics"] == 70.0
    assert result["riasec_classification"]["stem_probability"] == 0.8
    assert result["riasec_classification"] == {
        "model": "Random Forest",
        "label": "STEM",
        "stem_probability": 0.8,
        "is_proxy": True,
    }


def test_predict_endpoint_rejects_missing_or_invalid_bearer_token(monkeypatch) -> None:
    monkeypatch.setenv("VOCATIONAL_ML_TOKEN", "expected-token")
    client = TestClient(prediction_api.app)
    payload = _prediction_input().model_dump()

    assert client.post("/predict", json=payload).status_code == 401
    assert client.post(
        "/predict",
        json=payload,
        headers={"Authorization": "Bearer wrong-token"},
    ).status_code == 401


def test_predict_endpoint_fails_closed_when_token_is_not_configured(monkeypatch) -> None:
    monkeypatch.delenv("VOCATIONAL_ML_TOKEN", raising=False)

    response = TestClient(prediction_api.app).post(
        "/predict",
        json=_prediction_input().model_dump(),
        headers={"Authorization": "Bearer any-token"},
    )

    assert response.status_code == 503


def test_health_endpoint_reports_unavailable_when_a_model_artifact_is_missing(monkeypatch, tmp_path) -> None:
    monkeypatch.setattr(prediction_api, "model_path", lambda: tmp_path / "missing-model.joblib")
    monkeypatch.setattr(prediction_api, "riasec_model_path", lambda: tmp_path / "missing-riasec.joblib")

    response = TestClient(prediction_api.app).get("/health")

    assert response.status_code == 503
