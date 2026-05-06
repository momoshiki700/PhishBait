#!/usr/bin/env python3
"""
build_dataset.py

Scan the folder `emails_dataset/` (only top-level files), parse each .eml/.txt file,
and write a combined CSV `email_dataset.csv` with columns:

filename,label,subject,from,to,date,body

Label heuristic:
 - If filename contains 'phish' or 'phishing' (case-insensitive) -> label 'phishing'
 - Else -> label 'safe'

Notes:
 - Only reads files directly under emails_dataset/ (no subfolders).
 - Attempts to extract plain-text body; if only HTML body present, a simple tag-strip is used.
 - Ensures output is UTF-8 and quotes fields.
"""

import os
import csv
import re
import sys
from email import policy
from email.parser import BytesParser

ROOT = os.path.dirname(os.path.abspath(__file__))
EMAILS_DIR = os.path.join(ROOT, "emails_dataset")
OUT_CSV = os.path.join(ROOT, "email_dataset.csv")

def detect_label(filename):
    fname = filename.lower()
    if "phish" in fname or "phishing" in fname or "malicious" in fname:
        return "phishing"
    # allow other heuristics (sender domains etc) later if needed
    return "safe"

def extract_body(msg):
    # Prefer text/plain, else fallback to decode HTML-ish payload and strip tags
    if msg.is_multipart():
        # Walk and find first text/plain
        for part in msg.walk():
            ctype = part.get_content_type()
            if ctype == "text/plain":
                try:
                    return part.get_content().strip()
                except Exception:
                    payload = part.get_payload(decode=True)
                    if payload:
                        try:
                            return payload.decode(errors="replace").strip()
                        except Exception:
                            continue
        # if no text/plain, try first text/html
        for part in msg.walk():
            if part.get_content_type() == "text/html":
                try:
                    html = part.get_content()
                except Exception:
                    payload = part.get_payload(decode=True)
                    html = payload.decode(errors="replace") if payload else ""
                return strip_html(html).strip()
    else:
        ctype = msg.get_content_type()
        try:
            text = msg.get_content()
        except Exception:
            payload = msg.get_payload(decode=True)
            text = payload.decode(errors="replace") if payload else ""
        if ctype == "text/plain":
            return text.strip()
        elif ctype == "text/html":
            return strip_html(text).strip()
        else:
            return text.strip()
    return ""

def strip_html(html):
    # Very small, dependency-free HTML stripper
    # Replace newlines and remove tags
    text = re.sub(r'(?is)<(script|style).*?>.*?(</\1>)', '', html)  # remove script/style
    text = re.sub(r'(?s)<.*?>', ' ', text)  # remove tags
    text = re.sub(r'\s+', ' ', text)
    return text

def safe_header_get(msg, header_name):
    val = msg.get(header_name)
    if val is None:
        return ""
    # email library may return Header objects — convert to string
    try:
        return str(val)
    except Exception:
        return val

def parse_single_file(path, filename):
    # Read as bytes and parse with email policy
    with open(path, "rb") as f:
        raw = f.read()
    try:
        msg = BytesParser(policy=policy.default).parsebytes(raw)
    except Exception:
        # fallback simple decode then parse
        try:
            raw_txt = raw.decode('utf-8', errors='replace')
            from email import message_from_string
            msg = message_from_string(raw_txt)
        except Exception:
            raise
    subject = safe_header_get(msg, "Subject")
    frm = safe_header_get(msg, "From")
    to = safe_header_get(msg, "To")
    date = safe_header_get(msg, "Date")
    body = extract_body(msg)
    return {
        "filename": filename,
        "subject": subject,
        "from": frm,
        "to": to,
        "date": date,
        "body": body
    }

def main():
    if not os.path.isdir(EMAILS_DIR):
        print(f"ERROR: emails_dataset folder not found at expected path: {EMAILS_DIR}")
        sys.exit(2)

    files = [f for f in os.listdir(EMAILS_DIR)
             if os.path.isfile(os.path.join(EMAILS_DIR, f))]
    if not files:
        print("No files found in emails_dataset/. Nothing to do.")
        sys.exit(0)

    rows = []
    errors = []
    for i, fname in enumerate(sorted(files), 1):
        path = os.path.join(EMAILS_DIR, fname)
        try:
            parsed = parse_single_file(path, fname)
            label = detect_label(fname)
            parsed["label"] = label
            rows.append(parsed)
            if i % 100 == 0:
                print(f"Processed {i} files...")
        except Exception as e:
            errors.append((fname, str(e)))
            print(f"Warning: failed to parse {fname}: {e}")

    # Write CSV with exact columns: filename,label,subject,from,to,date,body
    with open(OUT_CSV, "w", newline="", encoding="utf-8") as csvfile:
        writer = csv.writer(csvfile, quoting=csv.QUOTE_MINIMAL)
        writer.writerow(["filename", "label", "subject", "from", "to", "date", "body"])
        for r in rows:
            writer.writerow([
                r.get("filename", ""),
                r.get("label", ""),
                r.get("subject", ""),
                r.get("from", ""),
                r.get("to", ""),
                r.get("date", ""),
                r.get("body", "")
            ])

    print(f"Done. Parsed {len(rows)} files. Wrote combined CSV: {OUT_CSV}")
    if errors:
        print(f"Completed with {len(errors)} parse errors (see below):")
        for fname, err in errors[:10]:
            print(f" - {fname}: {err}")
        if len(errors) > 10:
            print(f" ... and {len(errors)-10} more.")
    # Quick label counts
    from collections import Counter
    cnt = Counter([r["label"] for r in rows])
    print("Label counts:", dict(cnt))

if __name__ == "__main__":
    main()
