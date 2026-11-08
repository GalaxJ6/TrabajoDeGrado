from __future__ import annotations

import argparse
import json
from pathlib import Path
from typing import Any

import joblib
import pandas as pd
from sklearn.compose import ColumnTransformer
from sklearn.ensemble import RandomForestRegressor
from sklearn.impute import SimpleImputer
from sklearn.metrics import mean_absolute_error, r2_score
from sklearn.model_selection import GridSearchCV, StratifiedKFold, train_test_split
from sklearn.neighbors import KNeighborsRegressor
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import OneHotEncoder, StandardScaler


PROJECT_ROOT = Path(__file__).resolve().parents[1]
DEFAULT_DATASET = PROJECT_ROOT.parent / "DatasetTit.csv"
NUMERIC_FEATURES = ["periodo"]
CATEGORICAL_FEATURES = [
    "cole_area_ubicacion",
    "cole_bilingue",
    "cole_depto_ubicacion",
    "cole_genero",
    "cole_mcpio_ubicacion",
    "cole_sede_principal",
    "estu_depto_reside",
    "estu_nacionalidad",
]
FEATURE_COLUMNS = NUMERIC_FEATURES + CATEGORICAL_FEATURES
TARGET_LABELS = {
    "punt_c_naturales": "Ciencias naturales",
    "punt_global": "Puntaje global",
    "punt_ingles": "Inglés",
    "punt_lectura_critica": "Lectura crítica",
    "punt_matematicas": "Matemáticas",
    "punt_sociales_ciudadanas": "Sociales y ciudadanas",
}
TARGET_COLUMNS = list(TARGET_LABELS)
CSV_COLUMNS = FEATURE_COLUMNS + ["estu_genero"] + TARGET_COLUMNS
SCORE_MAXIMUMS = {column: 500 if column == "punt_global" else 100 for column in TARGET_COLUMNS}


def read_stratified_sample(
    dataset_path: Path,
    sample_per_gender_per_chunk: int = 500,
    chunk_size: int = 50_000,
    random_state: int = 42,
) -> pd.DataFrame:
    """Carga una muestra acotada y reproducible de archivos CSV estándar o solo CR."""
    samples: list[pd.DataFrame] = []

    try:
        chunks = pd.read_csv(
            dataset_path,
            usecols=CSV_COLUMNS,
            encoding="latin-1",
            chunksize=chunk_size,
        )
        for chunk_number, chunk in enumerate(chunks):
            for column in TARGET_COLUMNS:
                chunk[column] = pd.to_numeric(chunk[column], errors="coerce")

            valid_scores = chunk[TARGET_COLUMNS].notna().all(axis=1)
            for column, maximum in SCORE_MAXIMUMS.items():
                valid_scores &= chunk[column].between(0, maximum)

            chunk["estu_genero"] = chunk["estu_genero"].astype("string").str.strip().str.upper()
            chunk = chunk.loc[valid_scores & chunk["estu_genero"].isin(["F", "M"])].copy()

            for gender in ("F", "M"):
                group = chunk.loc[chunk["estu_genero"] == gender]
                if not group.empty:
                    samples.append(
                        group.sample(
                            n=min(sample_per_gender_per_chunk, len(group)),
                            random_state=random_state + chunk_number,
                        )
                    )
    except ValueError as error:
        raise ValueError(f"No se pudieron leer las columnas requeridas del CSV: {error}") from error

    if not samples:
        raise ValueError("No se encontraron registros válidos con género F/M y seis puntajes completos.")

    sample = pd.concat(samples, ignore_index=True)
    sample["periodo"] = pd.to_numeric(sample["periodo"], errors="coerce")

    for column in CATEGORICAL_FEATURES:
        sample[column] = sample[column].astype("object").where(sample[column].notna(), "SIN_DATO")

    gender_counts = sample["estu_genero"].value_counts()
    if len(gender_counts) != 2 or gender_counts.min() < 5:
        raise ValueError("Se requieren al menos cinco registros de cada género para el split y la CV estratificados.")

    return sample


def build_preprocessor() -> ColumnTransformer:
    numeric_pipeline = Pipeline(
        steps=[
            ("imputer", SimpleImputer(strategy="median")),
            ("scaler", StandardScaler()),
        ]
    )
    categorical_pipeline = Pipeline(
        steps=[
            ("imputer", SimpleImputer(strategy="most_frequent")),
            ("one_hot", OneHotEncoder(handle_unknown="ignore", min_frequency=10)),
        ]
    )

    return ColumnTransformer(
        transformers=[
            ("numeric", numeric_pipeline, NUMERIC_FEATURES),
            ("categorical", categorical_pipeline, CATEGORICAL_FEATURES),
        ],
        sparse_threshold=0.3,
    )


def build_model_pipelines() -> dict[str, Pipeline]:
    return {
        "Random Forest": Pipeline(
            steps=[
                ("preprocess", build_preprocessor()),
                (
                    "model",
                    RandomForestRegressor(
                        n_estimators=60,
                        max_depth=14,
                        min_samples_leaf=3,
                        random_state=42,
                        n_jobs=-1,
                    ),
                ),
            ]
        ),
        "KNN": Pipeline(
            steps=[
                ("preprocess", build_preprocessor()),
                ("model", KNeighborsRegressor(n_neighbors=15, weights="distance", n_jobs=-1)),
            ]
        ),
    }


def build_model_parameter_grids() -> dict[str, dict[str, list[Any]]]:
    return {
        "Random Forest": {
            "model__n_estimators": [60, 120],
            "model__max_depth": [10, None],
        },
        "KNN": {
            "model__n_neighbors": [9, 15],
            "model__weights": ["uniform", "distance"],
        },
    }


def _rounded(value: float) -> float:
    return round(float(value), 3)


def _normalized_mean_absolute_error(y_true: Any, y_predicted: Any) -> float:
    per_target_mae = mean_absolute_error(y_true, y_predicted, multioutput="raw_values")
    scales = [SCORE_MAXIMUMS[column] for column in TARGET_COLUMNS]

    return float(sum(error / scale for error, scale in zip(per_target_mae, scales, strict=True)) / len(scales) * 100)


def _negative_normalized_mae(estimator: Any, features: pd.DataFrame, targets: pd.DataFrame) -> float:
    return -_normalized_mean_absolute_error(targets, estimator.predict(features))


def train_and_evaluate(
    sample: pd.DataFrame,
    output_directory: Path,
    cross_validation_folds: int = 5,
    random_state: int = 42,
) -> dict[str, Any]:
    features = sample[FEATURE_COLUMNS]
    targets = sample[TARGET_COLUMNS]
    genders = sample["estu_genero"]
    (
        features_train,
        features_test,
        targets_train,
        targets_test,
        gender_train,
        gender_test,
    ) = train_test_split(
        features,
        targets,
        genders,
        test_size=0.2,
        random_state=random_state,
        stratify=genders,
    )

    splitter = StratifiedKFold(n_splits=cross_validation_folds, shuffle=True, random_state=random_state)
    folds = list(splitter.split(features_train, gender_train))
    output_directory.mkdir(parents=True, exist_ok=True)
    model_results: dict[str, Any] = {}

    parameter_grids = build_model_parameter_grids()

    for model_name, pipeline in build_model_pipelines().items():
        search = GridSearchCV(
            pipeline,
            parameter_grids[model_name],
            cv=folds,
            scoring=_negative_normalized_mae,
            n_jobs=1,
            refit=True,
        )
        search.fit(features_train, targets_train)
        pipeline = search.best_estimator_
        predictions = pipeline.predict(features_test)
        per_target_mae = mean_absolute_error(targets_test, predictions, multioutput="raw_values")
        per_target_r2 = r2_score(targets_test, predictions, multioutput="raw_values")
        gender_metrics: dict[str, Any] = {}
        best_index = search.best_index_
        cross_validation_errors = [
            -float(search.cv_results_[f"split{fold}_test_score"][best_index])
            for fold in range(cross_validation_folds)
        ]

        for gender in ("F", "M"):
            mask = gender_test.to_numpy() == gender
            if mask.any():
                gender_metrics[gender] = {
                    "students": int(mask.sum()),
                    "nmae_percent": _rounded(
                        _normalized_mean_absolute_error(targets_test.loc[mask], predictions[mask])
                    ),
                }

        model_results[model_name] = {
            "cross_validation": {
                "nmae_percent_mean": _rounded(sum(cross_validation_errors) / len(cross_validation_errors)),
                "nmae_percent_std": _rounded(float(pd.Series(cross_validation_errors).std(ddof=0))),
            },
            "best_params": search.best_params_,
            "test": {
                "nmae_percent": _rounded(_normalized_mean_absolute_error(targets_test, predictions)),
                "r2_mean": _rounded(r2_score(targets_test, predictions, multioutput="uniform_average")),
                "mae_by_target": {
                    label: _rounded(score)
                    for label, score in zip(TARGET_LABELS.values(), per_target_mae, strict=True)
                },
                "r2_by_target": {
                    label: _rounded(score)
                    for label, score in zip(TARGET_LABELS.values(), per_target_r2, strict=True)
                },
                "mae_by_gender": gender_metrics,
            },
        }

        model_filename = "random_forest.joblib" if model_name == "Random Forest" else "knn.joblib"
        joblib.dump(pipeline, output_directory / model_filename, compress=3)

    return {
        "dataset": "DatasetTit.csv",
        "sample_size": len(sample),
        "train_size": len(features_train),
        "test_size": len(features_test),
        "cross_validation_folds": cross_validation_folds,
        "split": "80/20 estratificado por género",
        "hyperparameter_search": "GridSearchCV con objetivo de error absoluto medio normalizado",
        "features": FEATURE_COLUMNS,
        "stratification_and_audit_field": "estu_genero",
        "targets": TARGET_LABELS,
        "models": model_results,
    }


def main() -> None:
    parser = argparse.ArgumentParser(description="Entrena Random Forest y KNN para puntajes Saber 11.")
    parser.add_argument("--dataset", type=Path, default=DEFAULT_DATASET)
    parser.add_argument(
        "--output",
        type=Path,
        default=PROJECT_ROOT / "storage" / "app" / "private" / "ml",
    )
    parser.add_argument("--sample-per-gender-per-chunk", type=int, default=500)
    parser.add_argument("--chunk-size", type=int, default=50_000)
    parser.add_argument("--folds", type=int, default=5)
    args = parser.parse_args()

    sample = read_stratified_sample(
        args.dataset,
        sample_per_gender_per_chunk=args.sample_per_gender_per_chunk,
        chunk_size=args.chunk_size,
    )
    results = train_and_evaluate(sample, args.output, cross_validation_folds=args.folds)
    results["generated_at"] = pd.Timestamp.now(tz="UTC").isoformat()
    metrics_path = args.output / "model_metrics.json"
    metrics_path.write_text(json.dumps(results, ensure_ascii=False, indent=2), encoding="utf-8")

    print(f"Muestra balanceada: {results['sample_size']:,} registros")
    print(f"Métricas guardadas en: {metrics_path}")
    for model_name, metrics in results["models"].items():
        print(
            f"{model_name}: NMAE CV={metrics['cross_validation']['nmae_percent_mean']}%; "
            f"NMAE test={metrics['test']['nmae_percent']}%; R² test={metrics['test']['r2_mean']}"
        )


if __name__ == "__main__":
    main()