#!/usr/bin/env python3
"""
ml_api.py — PhishBait ML Inference API (Final Fixed Version)
------------------------------------------------------------
Handles model compatibility for both dict-based and pipeline-based .pkl files.
Endpoints:
  POST /predict  ->  {"email_text": "..."}
  POST /feedback ->  {"scanner_id":..., "user_id":..., "corrected_label":"safe|phishing", "comment":""}
"""

import os
import json
import time
import logging
from datetime import datetime
from flask import Flask, request, jsonify
from flask_cors import CORS
import joblib
import numpy as np

# ---------- Paths & Config ----------
ROOT = os.path.dirname(os.path.abspath(__file__))
MODEL_PATH = os.path.join(ROOT, "phishing_model.pkl")
FEEDBACK_CSV = os.path.join(ROOT, "feedback_logs.csv")
LOG_PATH = os.path.join(ROOT, "ml_api.log")
EXPLAIN_INFO = os.path.join(ROOT, "explain_info.json")

# ---------- Logging ----------
logging.basicConfig(
    filename=LOG_PATH,
    level=logging.INFO,
    format="%(asctime)s | %(levelname)s | %(message)s",
)

# ---------- Load model safely ----------
print(f"[ML-API] Loading model from {MODEL_PATH} ...")

bundle = joblib.load(MODEL_PATH)

# Handle both dict-based (our design) and older direct pipeline formats
if isinstance(bundle, dict):
    combined = bundle.get("combined_features")
    clf = bundle.get("classifier")
    domain_lists = bundle.get("domain_lists", {"trusted": [], "suspicious": []})
else:
    combined = None
    clf = bundle
    domain_lists = {"trusted": [], "suspicious": []}

trusted_domains = set(d.lower() for d in domain_lists.get("trusted", []))
suspicious_domains = set(d.lower() for d in domain_lists.get("suspicious", []))

# Load explain info if available
explain_info = {}
if os.path.exists(EXPLAIN_INFO):
    with open(EXPLAIN_INFO, "r", encoding="utf-8") as ef:
        explain_info = json.load(ef)

print("[ML-API] Model loaded successfully.")

# ---------- Flask setup ----------
app = Flask(__name__)
CORS(app)

# ---------- Helper Functions ----------
def extract_domains(text):
    import re
    pattern = re.compile(r'https?://(?:www\.)?([^/\s]+)', re.I)
    return [d.lower() for d in pattern.findall(text)]

def extract_features(email_text):
    import re, string
    text = email_text.lower()
    text = re.sub(r'https?://[^\s]+', '<url>', text)
    text = re.sub(r'\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b', '<email>', text, flags=re.I)
    text = re.sub(r'\d+', '<num>', text)
    text = text.translate(str.maketrans("", "", string.punctuation.replace("<", "").replace(">", "")))
    domains = extract_domains(email_text)
    domain_tokens = [f"domain:{d}" for d in domains]
    domains_str = ",".join(domain_tokens)
    return text, domains_str, domains

def hybrid_decision(prob, domains, text):
    """Hybrid rule adjustment around base ML probability."""
    score = prob
    reasons = []

    # Domain-based adjustments
    if any(d in trusted_domains for d in domains):
        score = max(0.0, score - 0.20)
        reasons.append("Trusted domain detected")
    if any(d in suspicious_domains for d in domains):
        score = min(1.0, score + 0.15)
        reasons.append("Suspicious domain detected")

    # Simple text heuristics
    link_count = text.count("<url>")
    suspicious_keywords = sum(1 for k in ["verify", "login", "update", "password", "bank", "click", "urgent"] if k in text)
    if link_count == 0 and suspicious_keywords <= 1:
        score = max(0.0, score - 0.10)
        reasons.append("No suspicious content found")
    elif link_count > 0 and suspicious_keywords > 1:
        reasons.append("Contains links, Contains suspicious words")
    elif link_count > 0:
        reasons.append("Contains links")
    elif suspicious_keywords > 1:
        reasons.append("Contains suspicious words")

    score = max(0.0, min(1.0, score))
    result = "Phishing" if score >= 0.70 else "Safe"
    reason_text = ", ".join(sorted(set(reasons))) or "No suspicious content found"
    return result, score, reason_text

def explain_prediction():
    if not explain_info:
        return []
    if "top_positive_tokens" in explain_info:
        return explain_info["top_positive_tokens"][:10]
    if "top_features" in explain_info:
        return explain_info["top_features"][:10]
    return []

# ---------- Routes ----------
@app.route("/predict", methods=["POST"])
def predict():
    data = request.get_json(force=True)
    email_text = data.get("email_text", "")
    if not email_text.strip():
        return jsonify({"error": "Missing email_text"}), 400

    cleaned_text, domains_str, domains = extract_features(email_text)

    # Transform based on available structure
    try:
        if combined is not None:
            X_vec = combined.transform(([cleaned_text], [domains_str]))
        elif hasattr(clf, "named_steps") and "combined_features" in clf.named_steps:
            X_vec = clf.named_steps["combined_features"].transform(([cleaned_text], [domains_str]))
        else:
            # fallback: simple text-only model
            X_vec = [cleaned_text]
    except Exception as e:
        logging.error(f"Vectorization error: {e}")
        return jsonify({"error": f"Vectorization failed: {e}"}), 500

    try:
        prob = clf.predict_proba(X_vec)[0, 1]
    except Exception as e:
        logging.error(f"Prediction error: {e}")
        return jsonify({"error": f"Prediction failed: {e}"}), 500

    result, score, reason = hybrid_decision(prob, domains, cleaned_text)
    explain = explain_prediction()

    response = {
        "result": result,
        "confidence": round(float(score), 4),
        "reason": reason,
        "explain": explain
    }

    snippet = email_text[:200].replace("\n", " ")
    logging.info(f"Prediction: {result} | Conf: {score:.3f} | Reason: {reason} | Text: {snippet}")
    return jsonify(response)

@app.route("/feedback", methods=["POST"])
def feedback():
    data = request.get_json(force=True)
    row = {
        "scanner_id": data.get("scanner_id", ""),
        "user_id": data.get("user_id", ""),
        "corrected_label": data.get("corrected_label", ""),
        "comment": data.get("comment", ""),
        "created_at": datetime.utcnow().isoformat()
    }
    header = ["scanner_id","user_id","corrected_label","comment","created_at"]
    file_exists = os.path.exists(FEEDBACK_CSV)

    import csv
    with open(FEEDBACK_CSV, "a", newline="", encoding="utf-8") as f:
        writer = csv.DictWriter(f, fieldnames=header)
        if not file_exists:
            writer.writeheader()
        writer.writerow(row)

    logging.info(f"Feedback received: {row}")
    return jsonify({"status": "ok", "message": "Feedback logged."})

# ---------- Main ----------
if __name__ == "__main__":
    port = int(os.environ.get("PORT", 5000))
    print(f"[ML-API] Running Flask app on http://127.0.0.1:{port}")
    app.run(host="0.0.0.0", port=port)
