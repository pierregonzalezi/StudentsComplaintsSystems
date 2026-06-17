from __future__ import annotations

import argparse
import json
from pathlib import Path
from typing import Any, Dict, Tuple

import joblib
import numpy as np


ROOT = Path(__file__).resolve().parent.parent
MODELS_DIR = ROOT / "models"
CATEGORY_MODEL = MODELS_DIR / "category_model.joblib"
URGENCY_MODEL = MODELS_DIR / "urgency_model.joblib"
METADATA_FILE = MODELS_DIR / "model_metadata.json"


CATEGORY_KEYWORDS = {
    "Finance": ["fee", "payment", "refund", "invoice", "billing", "scholarship", "clearance", "tuition", "receipt", "balance"],
    "Academics and Research": ["grade", "marks", "assignment", "exam", "lecture", "course", "syllabus", "research", "project", "timetable"],
    "Hostel and Restaurant": ["hostel", "dormitory", "cafeteria", "restaurant", "meal", "food", "kitchen", "bedding", "toilet", "water"],
    "ICT": ["wifi", "wi-fi", "internet", "network", "portal", "software", "computer", "lab", "printer", "login", "system"],
    "Facilities and Maintenance": ["broken", "leak", "electricity", "pipe", "roof", "window", "chair", "desk", "toilet", "pothole", "repair"],
}

URGENCY_KEYWORDS = {
    "critical": ["emergency", "unsafe", "danger", "risk", "injured", "fire", "collapse", "serious", "immediate", "urgent"],
    "high": ["urgent", "blocking", "many students", "cannot continue", "major disruption", "as soon as possible", "repeatedly", "quickly"],
    "medium": ["attention", "review", "inconvenience", "issue", "problem", "delay", "time", "check", "moderate"],
    "low": ["minor", "suggestion", "improvement", "comfortable", "convenience", "small", "simple", "future"],
}


def score_keywords(text: str, keywords: list[str]) -> int:
    t = text.lower()
    return sum(1 for kw in keywords if kw in t)


def rule_based_category(text: str) -> tuple[str, float]:
    scores = {category: score_keywords(text, keywords) for category, keywords in CATEGORY_KEYWORDS.items()}
    best_category = max(scores, key=scores.get)
    best_score = scores[best_category]
    total = sum(scores.values()) or 1
    confidence = round(min(0.98, 0.45 + (best_score / total) * 0.55), 4) if best_score > 0 else 0.5
    return best_category, confidence


def rule_based_urgency(text: str) -> tuple[str, float]:
    scores = {urgency: score_keywords(text, keywords) for urgency, keywords in URGENCY_KEYWORDS.items()}
    best_urgency = max(scores, key=scores.get)
    best_score = scores[best_urgency]
    total = sum(scores.values()) or 1
    confidence = round(min(0.98, 0.45 + (best_score / total) * 0.55), 4) if best_score > 0 else 0.5
    return best_urgency, confidence


def load_model(path: Path):
    if not path.exists():
        raise FileNotFoundError(f"Missing model file: {path}")
    return joblib.load(path)


def safe_predict_proba(model, text: str) -> Tuple[str, float]:
    predicted = model.predict([text])[0]
    confidence = 0.5

    if hasattr(model, "predict_proba"):
        probs = model.predict_proba([text])[0]
        confidence = float(np.max(probs))
    return str(predicted), round(confidence, 4)


def classify(text: str) -> Dict[str, Any]:
    category_model = load_model(CATEGORY_MODEL)
    urgency_model = load_model(URGENCY_MODEL)

    model_category, category_confidence = safe_predict_proba(category_model, text)
    model_urgency, urgency_confidence = safe_predict_proba(urgency_model, text)

    rule_category, rule_category_confidence = rule_based_category(text)
    rule_urgency, rule_urgency_confidence = rule_based_urgency(text)

    # Use hybrid logic: keep model prediction, but let strong keyword matches override.
    category = rule_category if rule_category_confidence >= 0.72 else model_category
    urgency = rule_urgency if rule_urgency_confidence >= 0.72 else model_urgency

    category_confidence = max(category_confidence, rule_category_confidence)
    urgency_confidence = max(urgency_confidence, rule_urgency_confidence)

    combined = round((category_confidence + urgency_confidence) / 2, 4)

    model_version = "v1"
    if METADATA_FILE.exists():
        try:
            meta = json.loads(METADATA_FILE.read_text(encoding="utf-8"))
            model_version = str(meta.get("model_version", model_version))
        except Exception:
            pass

    return {
        "category": category,
        "urgency": urgency,
        "confidence": combined,
        "category_confidence": category_confidence,
        "urgency_confidence": urgency_confidence,
        "model_version": model_version,
        "source": "hybrid",
    }


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--text", required=True, help="Complaint text to classify")
    args = parser.parse_args()

    result = classify(args.text.strip())
    print(json.dumps(result, ensure_ascii=False))


if __name__ == "__main__":
    main()
