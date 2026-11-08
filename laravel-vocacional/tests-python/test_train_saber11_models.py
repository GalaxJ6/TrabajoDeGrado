from __future__ import annotations

import pandas as pd
import pytest

from ml.train_saber11_models import (
    CATEGORICAL_FEATURES,
    FEATURE_COLUMNS,
    NUMERIC_FEATURES,
    TARGET_COLUMNS,
    build_model_pipelines,
    build_model_parameter_grids,
    read_stratified_sample,
    train_and_evaluate,
    _normalized_mean_absolute_error,
)


def _csv_row(index: int, gender: str) -> dict[str, object]:
    row: dict[str, object] = {
        "periodo": 20252,
        "estu_genero": gender,
        "cole_area_ubicacion": "URBANA" if index % 2 == 0 else "RURAL",
        "cole_bilingue": "N",
        "cole_depto_ubicacion": "BOGOTA",
        "cole_genero": "MIXTO",
        "cole_mcpio_ubicacion": "BOGOTA",
        "cole_sede_principal": "S",
        "estu_depto_reside": "BOGOTA",
        "estu_nacionalidad": "COLOMBIA",
    }
    row.update({column: 30 + index for column in TARGET_COLUMNS if column != "punt_global"})
    row["punt_global"] = 200 + index
    return row


def test_reads_a_sample_from_a_cr_only_csv(tmp_path) -> None:
    records = [_csv_row(index, "F" if index % 2 == 0 else "M") for index in range(12)]
    path = tmp_path / "saber11.csv"
    pd.DataFrame(records, columns=FEATURE_COLUMNS + ["estu_genero"] + TARGET_COLUMNS).to_csv(
        path,
        index=False,
        sep=",",
        lineterminator="\r",
        encoding="latin-1",
    )

    sample = read_stratified_sample(path, sample_per_gender_per_chunk=2, chunk_size=4)

    assert len(sample) == 12
    assert set(sample["estu_genero"]) == {"F", "M"}
    assert sample["punt_global"].max() == 211


@pytest.mark.parametrize("model_name", ["Random Forest", "KNN"])
def test_models_predict_all_six_score_targets(model_name: str) -> None:
    rows = [_csv_row(index, "F" if index % 2 == 0 else "M") for index in range(30)]
    frame = pd.DataFrame(rows)
    features = frame[FEATURE_COLUMNS]
    targets = frame[TARGET_COLUMNS]
    pipeline = build_model_pipelines()[model_name]

    pipeline.fit(features.iloc[:24], targets.iloc[:24])
    predictions = pipeline.predict(features.iloc[24:])

    assert predictions.shape == (6, len(TARGET_COLUMNS))
    assert len(NUMERIC_FEATURES) == 1
    assert len(CATEGORICAL_FEATURES) == 8
    assert "estu_genero" not in FEATURE_COLUMNS


def test_normalized_mae_accounts_for_the_different_score_scales() -> None:
    expected_scores = [[50, 250, 50, 50, 50, 50]]
    predicted_scores = [[60, 300, 55, 55, 55, 55]]

    assert _normalized_mean_absolute_error(expected_scores, predicted_scores) == pytest.approx(6.667, abs=0.001)


def test_training_searches_hyperparameters_and_keeps_a_reserved_test_set(tmp_path) -> None:
    frame = pd.DataFrame(
        [_csv_row(index, "F" if index % 2 == 0 else "M") for index in range(60)]
    )

    assert set(build_model_parameter_grids()) == {"Random Forest", "KNN"}
    results = train_and_evaluate(frame, tmp_path, cross_validation_folds=2)

    assert results["train_size"] == 48
    assert results["test_size"] == 12
    assert results["hyperparameter_search"].startswith("GridSearchCV")
    assert results["models"]["Random Forest"]["best_params"]
    assert results["models"]["KNN"]["best_params"]