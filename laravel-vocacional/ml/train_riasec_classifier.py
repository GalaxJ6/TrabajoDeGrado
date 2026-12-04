from __future__ import annotations

import argparse
import json
import re
from pathlib import Path
from typing import Any

import joblib
import numpy as np
import pandas as pd
from imblearn.over_sampling import SMOTE
from imblearn.pipeline import Pipeline
from sklearn.dummy import DummyClassifier
from sklearn.ensemble import RandomForestClassifier
from sklearn.metrics import (
    accuracy_score,
    confusion_matrix,
    precision_recall_fscore_support,
)
from sklearn.model_selection import GridSearchCV, StratifiedKFold, train_test_split
from sklearn.neighbors import KNeighborsClassifier
from sklearn.preprocessing import StandardScaler


PROJECT_ROOT = Path(__file__).resolve().parents[1]
DEFAULT_DATASET = PROJECT_ROOT.parent / "RIASEC_data12Dec2018" / "data.csv"
RIASEC_DIMENSIONS = ("R", "I", "A", "S", "E", "C")
RIASEC_ITEM_COLUMNS = [f"{dimension}{item}" for dimension in RIASEC_DIMENSIONS for item in range(1, 9)]
CLASS_NAMES = ("No STEM", "STEM")
DEFAULT_MAX_SAMPLES = 12_000
STEM_MAJOR_PATTERN = re.compile(
    r"\b(engineer(?:ing)?|computer|computing|software|programming|information technolog(?:y|ies)|"
    r"data science|mathematics?|maths?|statistics?|physics|chemistry|biology|biological|biochemistry|"
    r"microbiology|geology|geoscience|astronomy|neuroscience|environmental science|natural science|"
    r"health science|medical|medicine|nurs(?:e|ing)|pharmacy|pharmacology|veterinary|dentistry|"
    r"architecture|actuarial|biotechnology|robotics|cybersecurity)\b",
    re.IGNORECASE,
)
NON_STEM_MAJOR_PATTERN = re.compile(
    r"\b(business|account(?:ing|ancy)?|finance|marketing|management|econom(?:y|ics)?|"
    r"psycholog(?:y|ical)|sociolog(?:y|ical)|social work|political science|social sciences?|"
    r"law|history|english|literature|language|education|teaching|teacher|arts?|music|theatre|"
    r"dance|journalism|communications?|criminal justice|philosoph(?:y|ical)|religion|theology|"
    r"humanities|graphic design|fashion|culinary|hospitality|public relations|international relations|"
    r"human resources|liberal arts|library science|military science|exercise science)\b",
    re.IGNORECASE,
)


def proxy_label(major: Any) -> str | None:
    if not isinstance(major, str):
        return None

    normalized = major.strip()
    if not normalized or normalized.casefold() in {
        "-",
        "n/a",
        "na",
        "no",
        "none",
        "not applicable",
        "undecided",
        "undeclared",
        "unknown",
    }:
        return None

    is_stem = STEM_MAJOR_PATTERN.search(normalized) is not None
    is_non_stem = NON_STEM_MAJOR_PATTERN.search(normalized) is not None

    if is_stem == is_non_stem:
        return None

    return "STEM" if is_stem else "No STEM"


def read_openpsych_sample(
    dataset_path: Path,
    max_samples: int = DEFAULT_MAX_SAMPLES,
    random_state: int = 42,
) -> tuple[pd.DataFrame, pd.Series, dict[str, int]]:
    dtypes: dict[str, Any] = {feature: "int8" for feature in RIASEC_ITEM_COLUMNS}
    dtypes["major"] = "string"
    try:
        dataset = pd.read_csv(
            dataset_path,
            sep="\t",
            usecols=[*RIASEC_ITEM_COLUMNS, "major"],
            dtype=dtypes,
            low_memory=False,
        )
    except (OSError, ValueError, UnicodeError) as error:
        raise ValueError(f"No se pudo leer el CSV tabulado de OpenPsychometrics: {error}") from error

    valid_answers = dataset[RIASEC_ITEM_COLUMNS].apply(lambda column: column.between(1, 5)).all(axis=1)
    labels = dataset["major"].map(proxy_label)
    included = valid_answers & labels.notna()
    features = dataset.loc[included, RIASEC_ITEM_COLUMNS].astype("float32")
    targets = labels.loc[included].astype(str)
    exclusions = {
        "total_rows": int(len(dataset)),
        "invalid_or_incomplete_riasec_rows": int((~valid_answers).sum()),
        "unmapped_or_missing_major_rows": int((valid_answers & labels.isna()).sum()),
        "available_labeled_rows": int(included.sum()),
    }

    if targets.nunique() != 2 or targets.value_counts().min() < 5:
        raise ValueError("Se requieren al menos cinco respuestas válidas en cada clase proxy.")

    if max_samples < 10:
        raise ValueError("La muestra máxima debe permitir separar y validar ambas clases.")

    if len(features) > max_samples:
        features, _, targets, _ = train_test_split(
            features,
            targets,
            train_size=max_samples,
            stratify=targets,
            random_state=random_state,
        )

    exclusions["sampled_rows"] = int(len(features))

    return features, targets, exclusions


def build_classifier_searches(random_state: int = 42) -> dict[str, tuple[Pipeline, dict[str, list[Any]]]]:
    shared_steps = [
        ("scale", StandardScaler()),
        ("smote", SMOTE(random_state=random_state)),
    ]

    return {
        "Random Forest": (
            Pipeline(
                steps=[
                    *shared_steps,
                    (
                        "model",
                        RandomForestClassifier(
                            random_state=random_state,
                            n_jobs=1,
                            class_weight=None,
                        ),
                    ),
                ]
            ),
            {
                "model__n_estimators": [120],
                "model__max_depth": [20],
                "model__min_samples_leaf": [3, 5],
            },
        ),
        "KNN": (
            Pipeline(
                steps=[
                    *shared_steps,
                    ("model", KNeighborsClassifier(n_jobs=1)),
                ]
            ),
            {
                "model__n_neighbors": [5, 15],
                "model__weights": ["distance"],
            },
        ),
    }


def _rounded(value: float) -> float:
    return round(float(value), 4)


def train_and_evaluate(
    features: pd.DataFrame,
    labels: pd.Series,
    output_directory: Path,
    cross_validation_folds: int = 5,
    random_state: int = 42,
) -> dict[str, Any]:
    features_train, features_test, labels_train, labels_test = train_test_split(
        features,
        labels,
        test_size=0.2,
        random_state=random_state,
        stratify=labels,
    )
    splitter = StratifiedKFold(n_splits=cross_validation_folds, shuffle=True, random_state=random_state)
    output_directory.mkdir(parents=True, exist_ok=True)
    results: dict[str, Any] = {}
    trained_models: dict[str, Pipeline] = {}
    baseline = DummyClassifier(strategy="most_frequent")
    baseline.fit(features_train, labels_train)
    baseline_predictions = baseline.predict(features_test)
    baseline_accuracy = float(accuracy_score(labels_test, baseline_predictions))

    for model_name, (pipeline, parameter_grid) in build_classifier_searches(random_state).items():
        search = GridSearchCV(
            pipeline,
            parameter_grid,
            scoring={"accuracy": "accuracy", "f1_macro": "f1_macro"},
            cv=splitter,
            n_jobs=1,
            refit="accuracy",
        )
        search.fit(features_train, labels_train)
        best_model = search.best_estimator_
        predictions = best_model.predict(features_test)
        precision, recall, f1, _ = precision_recall_fscore_support(
            labels_test,
            predictions,
            labels=list(CLASS_NAMES),
            average="binary",
            pos_label="STEM",
            zero_division=0,
        )
        best_index = search.best_index_
        cv_accuracy_scores = [
            float(search.cv_results_[f"split{fold}_test_accuracy"][best_index])
            for fold in range(cross_validation_folds)
        ]
        cv_scores = [
            float(search.cv_results_[f"split{fold}_test_f1_macro"][best_index])
            for fold in range(cross_validation_folds)
        ]
        accuracy = float(accuracy_score(labels_test, predictions))
        results[model_name] = {
            "cross_validation": {
                "accuracy_mean": _rounded(float(np.mean(cv_accuracy_scores))),
                "accuracy_std": _rounded(float(np.std(cv_accuracy_scores))),
                "f1_macro_mean": _rounded(float(np.mean(cv_scores))),
                "f1_macro_std": _rounded(float(np.std(cv_scores))),
            },
            "best_params": search.best_params_,
            "test": {
                "accuracy": _rounded(accuracy),
                "majority_baseline_accuracy": _rounded(baseline_accuracy),
                "precision_stem": _rounded(float(precision)),
                "recall_stem": _rounded(float(recall)),
                "f1_stem": _rounded(float(f1)),
                "confusion_matrix": confusion_matrix(
                    labels_test,
                    predictions,
                    labels=list(CLASS_NAMES),
                ).tolist(),
                "confusion_matrix_labels": list(CLASS_NAMES),
                "exceeds_75_percent_accuracy": accuracy > 0.75,
            },
        }
        trained_models[model_name] = best_model

    selected_name = max(results, key=lambda name: results[name]["cross_validation"]["accuracy_mean"])
    model_path = output_directory / "riasec_stem_classifier.joblib"
    joblib.dump(trained_models[selected_name], model_path, compress=3)

    return {
        "dataset": "OpenPsychometrics RIASEC_data12Dec2018",
        "target": "STEM/no-STEM proxy derived from self-reported major",
        "labeling": {
            "method": "Conservative keyword rules; ambiguous, missing and mixed majors excluded",
            "classes": list(CLASS_NAMES),
        },
        "total_rows": len(features),
        "available_labeled_rows": len(features),
        "train_size": len(features_train),
        "test_size": len(features_test),
        "cross_validation_folds": cross_validation_folds,
        "split": "80/20 stratified by proxy class",
        "features": RIASEC_ITEM_COLUMNS,
        "selection_metric": f"Accuracy en validación cruzada estratificada de {cross_validation_folds} pliegues",
        "class_counts": labels.value_counts().reindex(CLASS_NAMES).astype(int).to_dict(),
        "selected_model": selected_name,
        "model_artifact": model_path.name,
        "models": results,
    }


def main() -> None:
    parser = argparse.ArgumentParser(
        description="Entrena clasificadores exploratorios de afinidad STEM con RIASEC y majors proxy."
    )
    parser.add_argument("--dataset", type=Path, default=DEFAULT_DATASET)
    parser.add_argument(
        "--output",
        type=Path,
        default=PROJECT_ROOT / "storage" / "app" / "private" / "ml",
    )
    parser.add_argument("--folds", type=int, default=5)
    parser.add_argument("--max-samples", type=int, default=DEFAULT_MAX_SAMPLES)
    args = parser.parse_args()

    features, labels, exclusions = read_openpsych_sample(args.dataset, max_samples=args.max_samples)
    results = train_and_evaluate(features, labels, args.output, cross_validation_folds=args.folds)
    results["excluded_rows"] = exclusions
    results["available_labeled_rows"] = exclusions["available_labeled_rows"]
    results["sample_size"] = exclusions["sampled_rows"]
    results["generated_at"] = pd.Timestamp.now(tz="UTC").isoformat()
    metrics_path = args.output / "riasec_classifier_metrics.json"
    metrics_path.write_text(json.dumps(results, ensure_ascii=False, indent=2), encoding="utf-8")

    print(f"Filas clasificables en la muestra: {results['total_rows']:,}")
    print(f"Filas clasificables disponibles: {exclusions['available_labeled_rows']:,}")
    print(f"Filas excluidas por respuestas/etiquetas: {exclusions['total_rows'] - exclusions['available_labeled_rows']:,}")
    print(f"Clasificador seleccionado por Accuracy CV: {results['selected_model']}")
    for model_name, metrics in results["models"].items():
        test = metrics["test"]
        print(
            f"{model_name}: accuracy={test['accuracy']:.1%}, "
            f"precision STEM={test['precision_stem']:.1%}, "
            f"recall STEM={test['recall_stem']:.1%}, F1 STEM={test['f1_stem']:.1%}"
        )
    print(f"Métricas guardadas en: {metrics_path}")


if __name__ == "__main__":
    main()
