#!/usr/bin/env python3
"""
cleanup_archives.py
-------------------
Removes archived model folders older than a defined age (default 30 days)
from the /archive directory inside the ML API project.

Safe design:
  • Only deletes timestamped subfolders under /archive
  • Skips current-day or malformed directories
  • Logs what was deleted / retained
"""

import os
import time
from datetime import datetime, timedelta

# === CONFIGURATION ===
ROOT = os.path.dirname(os.path.abspath(__file__))
ARCHIVE_DIR = os.path.join(ROOT, "archive")
DAYS_TO_KEEP = 30   # ← adjust retention period here

print("🧹 Cleaning old model archives...")
print(f"Target folder: {ARCHIVE_DIR}")
print(f"Retention: {DAYS_TO_KEEP} days\n")

if not os.path.exists(ARCHIVE_DIR):
    print("No archive directory found. Nothing to clean.")
    exit(0)

now = time.time()
deleted = 0
kept = 0

for entry in os.listdir(ARCHIVE_DIR):
    folder_path = os.path.join(ARCHIVE_DIR, entry)
    if not os.path.isdir(folder_path):
        continue

    # Expect folder names like 2025-10-11_1715
    try:
        folder_time = datetime.strptime(entry, "%Y-%m-%d_%H%M")
    except ValueError:
        print(f"⏭️ Skipping non-timestamped folder: {entry}")
        kept += 1
        continue

    folder_age_days = (datetime.now() - folder_time).days
    if folder_age_days > DAYS_TO_KEEP:
        try:
            import shutil
            shutil.rmtree(folder_path)
            print(f"🗑️ Deleted old archive ({folder_age_days}d): {entry}")
            deleted += 1
        except Exception as e:
            print(f"⚠️ Error deleting {entry}: {e}")
    else:
        kept += 1

print(f"\n✅ Cleanup complete. Deleted: {deleted}, Kept: {kept}")
