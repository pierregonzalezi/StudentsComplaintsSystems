from __future__ import annotations

import json
from pathlib import Path
from typing import Dict, Any

import joblib
import pandas as pd
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import accuracy_score, classification_report
from sklearn.model_selection import train_test_split
from sklearn.pipeline import Pipeline


ROOT = Path(__file__).resolve().parent.parent
DATASET = ROOT / "data" / "training_complaints_5class.csv"
MODELS_DIR = ROOT / "models"
MODELS_DIR.mkdir(exist_ok=True)


def make_pipeline() -> Pipeline:
    return Pipeline([
        ("tfidf", TfidfVectorizer(
            lowercase=True,
            ngram_range=(1, 2),
            min_df=1,
            max_features=5000,
            stop_words="english",
        )),
        ("clf", LogisticRegression(
            max_iter=2500,
            class_weight="balanced",
        )),
    ])


def train_one(df: pd.DataFrame, target: str) -> Dict[str, Any]:
    X = df["complaint_text"].astype(str)
    y = df[target].astype(str)

    X_train, X_test, y_train, y_test = train_test_split(
        X, y, test_size=0.2, random_state=42, stratify=y
    )

    pipe = make_pipeline()
    pipe.fit(X_train, y_train)

    predictions = pipe.predict(X_test)
    acc = float(accuracy_score(y_test, predictions))
    report = classification_report(y_test, predictions, output_dict=True, zero_division=0)

    return {
        "pipeline": pipe,
        "accuracy": acc,
        "report": report,
        "classes": list(pipe.named_steps["clf"].classes_),
    }


def main() -> None:
    if not DATASET.exists():
        raise FileNotFoundError(f"Dataset not found: {DATASET}")

    df = pd.read_csv(DATASET)
    expected = {"complaint_text", "category", "urgency_level"}
    missing = expected - set(df.columns)
    if missing:
        raise ValueError(f"CSV is missing required columns: {sorted(missing)}")

    category_result = train_one(df, "category")
    urgency_result = train_one(df, "urgency_level")

    joblib.dump(category_result["pipeline"], MODELS_DIR / "category_model.joblib")
    joblib.dump(urgency_result["pipeline"], MODELS_DIR / "urgency_model.joblib")

    metadata = {
        "model_version": "v1",
        "dataset": str(DATASET.relative_to(ROOT)),
        "category_accuracy": category_result["accuracy"],
        "urgency_accuracy": urgency_result["accuracy"],
        "category_classes": category_result["classes"],
        "urgency_classes": urgency_result["classes"],
    }
    (MODELS_DIR / "model_metadata.json").write_text(json.dumps(metadata, indent=2), encoding="utf-8")

    print(json.dumps(metadata, indent=2))


if __name__ == "__main__":
    main()
