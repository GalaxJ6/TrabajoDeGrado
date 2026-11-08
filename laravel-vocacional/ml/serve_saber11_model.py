from __future__ import annotations

import os
from functools import lru_cache
from pathlib import Path
from typing import Any

import joblib
import pandas as pd
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, ConfigDict, Field

from ml.train_saber11_models import FEATURE_COLUMNS, TARGET_COLUMNS
from ml.train_riasec_classifier import RIASEC_SCORE_COLUMNS


PROJECT_ROOT = Path(__file__).resolve().parents[1]
DEFAULT_MODEL_PATH = PROJECT_ROOT / "storage" / "app" / "private" / "ml" / "random_forest.joblib"
DEFAULT_RIASEC_MODEL_PATH = PROJECT_ROOT / "storage" / "app" / "private" / "ml" / "riasec_stem_classifier.joblib"
PREDICTION_KEYS = {
    "punt_c_naturales": "natural_sciences",
    "punt_global": "global",
    "punt_ingles": "english",
    "punt_lectura_critica": "critical_reading",
    "punt_matematicas": "mathematics",
    "punt_sociales_ciudadanas": "social_studies",
}


class RiasecScores(BaseModel):
    model_config = ConfigDict(extra="forbid")

    R: int = Field(ge=0, le=100)
    I: int = Field(ge=0, le=100)
    A: int = Field(ge=0, le=100)
    S: int = Field(ge=0, le=100)
    E: int = Field(ge=0, le=100)
    C: int = Field(ge=0, le=100)


class PredictionInput(BaseModel):
    model_config = ConfigDict(extra="forbid")

    riasec_scores: RiasecScores
    periodo: int = Field(ge=20000, le=20999)
    cole_area_ubicacion: str = Field(min_length=1, max_length=100)
    cole_bilingue: str = Field(min_length=1, max_length=100)
    cole_depto_ubicacion: str = Field(min_length=1, max_length=100)
    cole_genero: str = Field(min_length=1, max_length=100)
    cole_mcpio_ubicacion: str = Field(min_length=1, max_length=100)
    cole_sede_principal: str = Field(min_length=1, max_length=100)
    estu_depto_reside: str = Field(min_length=1, max_length=100)
    estu_nacionalidad: str = Field(min_length=1, max_length=100)

app = FastAPI(title="RIASEC and Saber 11 experimental predictions", version="2.0.0")


def model_path() -> Path:
    return Path(os.environ.get("SABER11_MODEL_PATH", str(DEFAULT_MODEL_PATH)))


def riasec_model_path() -> Path:
    return Path(os.environ.get("RIASEC_MODEL_PATH", str(DEFAULT_RIASEC_MODEL_PATH)))


@lru_cache(maxsize=1)
def load_model() -> Any:
    path = model_path()
    if not path.is_file():
        raise HTTPException(
            status_code=503,
            detail=f"Random Forest model artifact was not found at {path}. Train the model first.",
        )

    return joblib.load(path)


@lru_cache(maxsize=1)
def load_riasec_model() -> Any:
    path = riasec_model_path()
    if not path.is_file():
        raise HTTPException(
            status_code=503,
            detail=f"RIASEC classifier artifact was not found at {path}. Train the classifier first.",
        )

    return joblib.load(path)


def predict_scores(model: Any, data: PredictionInput) -> dict[str, Any]:
    features = pd.DataFrame(
        [data.model_dump(exclude={"riasec_scores"})],
        columns=FEATURE_COLUMNS,
    )
    prediction = model.predict(features)[0]
    scores = {
        PREDICTION_KEYS[column]: round(float(value), 1)
        for column, value in zip(TARGET_COLUMNS, prediction, strict=True)
    }

    return {"model": "Random Forest", "scores": scores}


def predict_riasec_affinity(model: Any, scores: RiasecScores) -> dict[str, Any]:
    features = pd.DataFrame([scores.model_dump()], columns=RIASEC_SCORE_COLUMNS)
    probabilities = model.predict_proba(features)[0]
    classes = list(model.classes_)
    stem_probability = float(probabilities[classes.index("STEM")])
    model_name = "Random Forest" if "forest" in type(model.named_steps["model"]).__name__.casefold() else "KNN"

    return {
        "model": model_name,
        "label": "STEM" if stem_probability >= 0.5 else "No STEM",
        "stem_probability": round(stem_probability, 4),
        "is_proxy": True,
    }


@app.get("/health")
def health() -> dict[str, str | bool]:
    return {
        "status": "ok",
        "model_available": model_path().is_file(),
        "riasec_classifier_available": riasec_model_path().is_file(),
    }


@app.post("/predict")
def predict(data: PredictionInput) -> dict[str, Any]:
    academic_result = predict_scores(load_model(), data)
    riasec_result = predict_riasec_affinity(load_riasec_model(), data.riasec_scores)

    if set(academic_result["scores"]) != set(PREDICTION_KEYS.values()):
        raise HTTPException(status_code=500, detail="The model returned an incomplete set of score predictions.")

    return {
        **academic_result,
        "riasec_classification": riasec_result,
    }
