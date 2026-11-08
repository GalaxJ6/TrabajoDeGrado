from __future__ import annotations

import pandas as pd

from ml.train_riasec_classifier import (
    RIASEC_ITEM_COLUMNS,
    RIASEC_SCORE_COLUMNS,
    build_classifier_searches,
    proxy_label,
    read_openpsych_sample,
    train_and_evaluate,
)


def _riasec_row(index: int, major: str) -> dict[str, int | str]:
    row: dict[str, int | str] = {
        feature: (index + question_number) % 5 + 1
        for question_number, feature in enumerate(RIASEC_ITEM_COLUMNS)
    }
    row["major"] = major
    return row


def test_proxy_labels_keep_ambiguous_and_unknown_majors_unlabeled() -> None:
    assert proxy_label("Computer Science") == "STEM"
    assert proxy_label("Psychology") == "No STEM"
    assert proxy_label("computer science and psychology") is None
    assert proxy_label("undecided") is None
    assert proxy_label(None) is None


def test_openpsych_reader_filters_invalid_responses_and_unmapped_majors(tmp_path) -> None:
    rows = [
        _riasec_row(index, "Computer Science" if index % 2 == 0 else "Psychology")
        for index in range(20)
    ]
    rows[0]["R1"] = 0
    rows[1]["major"] = "Undecided"
    rows[2].update({feature: 5 for feature in RIASEC_ITEM_COLUMNS})
    rows[3].update({feature: 1 for feature in RIASEC_ITEM_COLUMNS})
    path = tmp_path / "openpsych.tsv"
    pd.DataFrame(rows).to_csv(path, sep="\t", index=False)

    features, labels, exclusions = read_openpsych_sample(path)

    assert features.shape == (18, 6)
    assert features.columns.tolist() == RIASEC_SCORE_COLUMNS
    assert features.iloc[0].eq(100).all()
    assert features.iloc[1].eq(0).all()
    assert labels.value_counts().to_dict() == {"No STEM": 9, "STEM": 9}
    assert exclusions == {
        "total_rows": 20,
        "invalid_or_incomplete_riasec_rows": 1,
        "unmapped_or_missing_major_rows": 1,
        "available_labeled_rows": 18,
        "sampled_rows": 18,
    }


def test_classifier_searches_apply_smote_inside_each_training_pipeline() -> None:
    for pipeline, parameter_grid in build_classifier_searches().values():
        assert [step for step, _ in pipeline.steps] == ["scale", "smote", "model"]
        assert "model__n_estimators" in parameter_grid or "model__n_neighbors" in parameter_grid


def test_classifier_training_reports_holdout_metrics_and_saves_selected_model(tmp_path) -> None:
    rows = [
        _riasec_row(index, "Computer Science" if index % 2 == 0 else "Psychology")
        for index in range(60)
    ]
    frame = pd.DataFrame(rows)
    labels = frame["major"].map(proxy_label)
    features = pd.DataFrame(
        {
            dimension: (
                (frame[[f"{dimension}{item}" for item in range(1, 9)]].sum(axis=1) - 8)
                / 32
                * 100
            ).round()
            for dimension in "RIASEC"
        }
    ).astype("float32")

    results = train_and_evaluate(features, labels, tmp_path, cross_validation_folds=2)

    assert results["train_size"] == 48
    assert results["test_size"] == 12
    assert results["cross_validation_folds"] == 2
    assert results["available_labeled_rows"] == 60
    assert results["selected_model"] in {"Random Forest", "KNN"}
    assert results["features"] == RIASEC_SCORE_COLUMNS
    assert results["models"][results["selected_model"]]["test"]["confusion_matrix"]
    assert "majority_baseline_accuracy" in results["models"][results["selected_model"]]["test"]
    assert (tmp_path / "riasec_stem_classifier.joblib").is_file()
