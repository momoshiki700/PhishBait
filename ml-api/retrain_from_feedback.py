#!/usr/bin/env python3
"""
retrain_from_feedback.py
------------------------
This script merges user feedback logs into the existing dataset and retrains the phishing model.

Steps:
1. Load cleaned_dataset.csv and feedback_logs.csv.
2. For each feedback row:
   - Match by scanner_id (if known) or append new corrected samples if user added comment text.
   - Update the label ('phishing' or 'safe') accordingly.
3. Save updated dataset to cleaned_dataset_updated.csv.
4. Retrain model (using the same training procedure as train_model.py).
5. Save new phishing_model.pkl and training_report.txt.

Run manually or via Task Scheduler / cron.
"""

import os
import sys
import json
import pandas as pd
import joblib
import subprocess

ROOT = os.path.dirname(os.path.abspath(__file__))
CLEANED_PATH = os.path.join(ROOT, "cleaned_dataset.csv")
UPDATED_PATH = os.path.join(ROOT, "cleaned_dataset_updated.csv")
FEEDBACK_PATH = os.path.join(ROOT, "feedback_logs.csv")
TRAIN_SCRIPT = os.path.join(ROOT, "train_model.py")

print("=== Retrain from Feedback Started ===")

if not os.path.exists(CLEANED_PATH):
    print("❌ Missing cleaned_dataset.csv. Run preprocess.py first.")
    sys.exit(1)

if not os.path.exists(FEEDBACK_PATH):
    print("⚠️ No feedback_logs.csv found. Nothing to merge.")
    sys.exit(0)

# Load datasets
df = pd.read_csv(CLEANED_PATH)
fb = pd.read_csv(FEEDBACK_PATH)

if fb.empty:
    print("⚠️ Feedback log is empty. Skipping retraining.")
    sys.exit(0)

print(f"Loaded {len(fb)} feedback records.")

# Normalize label column in feedback
fb["corrected_label"] = fb["corrected_label"].str.lower().str.strip()

# Prepare for merging by scanner_id (if you store that link)
if "scanner_id" in fb.columns and "scanner_id" in df.columns:
    merged = df.copy()
    updated_count = 0
    for _, row in fb.iterrows():
        sid = row.get("scanner_id", None)
        label = row.get("corrected_label", None)
        if sid in merged.index:
            merged.loc[sid, "label"] = label
            updated_count += 1
    print(f"Updated {updated_count} existing samples based on scanner_id.")
else:
    merged = df.copy()

# Optionally append entirely new rows if comment is long enough
new_rows = []
for _, row in fb.iterrows():
    comment = row.get("comment", "")
    label = row.get("corrected_label", "")
    if isinstance(comment, str) and len(comment.strip()) > 20:  # minimal text threshold
        new_rows.append({
            "filename": f"feedback_{row.name}",
            "label": label,
            "cleaned_text": comment,
            "domains": ""
        })
if new_rows:
    print(f"Appending {len(new_rows)} new rows from detailed comments.")
    merged = pd.concat([merged, pd.DataFrame(new_rows)], ignore_index=True)

# Save updated dataset
merged.to_csv(UPDATED_PATH, index=False)
print(f"✅ Saved updated dataset → {UPDATED_PATH}")

# Call training script
print("🚀 Retraining model using updated dataset...")
try:
    result = subprocess.run(
        [sys.executable, TRAIN_SCRIPT],
        cwd=ROOT,
        capture_output=True,
        text=True,
        timeout=600  # 10 minutes max
    )
    print(result.stdout)
    if result.returncode != 0:
        print("❌ Retraining failed:")
        print(result.stderr)
        sys.exit(result.returncode)
except Exception as e:
    print("❌ Error running train_model.py:", e)
    sys.exit(1)

print("✅ Retraining completed successfully.")
print("New phishing_model.pkl is ready.")
