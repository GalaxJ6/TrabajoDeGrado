from __future__ import annotations

import numpy as np

import pytest
from fastapi.testclient import TestClient
from pydantic import ValidationError

import ml.serve_saber11_model as prediction_api
from ml.serve_saber11_model import (
    PREDICTION_KEYS,
    PredictionInput,
    RiasecScores,
    predict_riasec_affinity,
    predict_scores,
)
from ml.train_saber11_models import FEATURE_COLUMNS, TARGET_COLUMNS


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
        "riasec_scores": {"R": 50, "I": 50, "A": 50, "S": 50, "E": 50, "C": 50},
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


def test_riasec_classifier_uses_the_six_dimension_profile_and_returns_proxy_affinity() -> None:
    model = FixedClassifier()
    scores = RiasecScores(R=10, I=20, A=30, S=40, E=50, C=60)

    result = predict_riasec_affinity(model, scores)

    assert model.features.to_dict(orient="records") == [scores.model_dump()]
    assert model.features.columns.tolist() == ["R", "I", "A", "S", "E", "C"]
    assert result == {
        "model": "Random Forest",
        "label": "STEM",
        "stem_probability": 0.8,
        "is_proxy": True,
    }


def test_prediction_input_rejects_missing_or_out_of_scale_riasec_scores() -> None:
    with pytest.raises(ValidationError):
        _prediction_input(riasec_scores={"R": 50})

    with pytest.raises(ValidationError):
        _prediction_input(riasec_scores={"R": 101, "I": 50, "A": 50, "S": 50, "E": 50, "C": 50})


def test_predict_endpoint_returns_academic_and_riasec_results_together(monkeypatch) -> None:
    monkeypatch.setattr(prediction_api, "load_model", FixedModel)
    monkeypatch.setattr(prediction_api, "load_riasec_model", FixedClassifier)

    response = TestClient(prediction_api.app).post("/predict", json=_prediction_input().model_dump())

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
