#!/usr/bin/env python3
"""
preprocess.py
-------------
Reads email_dataset.csv → cleans text → writes cleaned_dataset.csv
Columns:
    filename,label,cleaned_text,domains

Key operations:
- Normalize Unicode
- Replace URLs with <URL>, emails with <EMAIL>, numbers with <NUM>
- Extract domains from URLs (tokenized as domain:example)
- Remove punctuation, lowercase
- Remove English + Malay stopwords (uses nltk stopwords or fallback)
- Preserve tokens like "pa55word" (no aggressive stemming)
"""

import os
import re
import csv
import sys
import unicodedata
import string
import pandas as pd

from nltk.corpus import stopwords as nltk_stop
from nltk import download as nltk_download

ROOT = os.path.dirname(os.path.abspath(__file__))
IN_CSV = os.path.join(ROOT, "email_dataset.csv")
OUT_CSV = os.path.join(ROOT, "cleaned_dataset.csv")

# Fallback Malay + English stopwords (minimal if nltk unavailable)
FALLBACK_STOPWORDS = set("""
yang dan di ke dari untuk dengan kepada itu ini itu ini
the a an and is are was were of to from for in on at by this that these those
you your yours he she it they them their my me our we us not no yes
""".split())

def load_stopwords():
    try:
        nltk_download("stopwords", quiet=True)
        eng = set(nltk_stop.words("english"))
        try:
            malay = set(nltk_stop.words("malay"))
        except:
            malay = set()
        return eng.union(malay)
    except Exception:
        return FALLBACK_STOPWORDS

STOPWORDS = load_stopwords()

def normalize_text(text):
    # Unicode normalization
    text = unicodedata.normalize("NFKC", text)
    # Replace URLs and extract domains
    url_pattern = re.compile(r'https?://[^\s]+', re.IGNORECASE)
    domains = []
    def repl_url(m):
        url = m.group(0)
        domain_match = re.findall(r'https?://(?:www\.)?([^/\s]+)', url)
        if domain_match:
            domains.append(domain_match[0].lower())
        return " <URL> "

    text = url_pattern.sub(repl_url, text)

    # Replace emails
    email_pattern = re.compile(r'\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b', re.I)
    text = email_pattern.sub(" <EMAIL> ", text)

    # Replace numbers
    text = re.sub(r'\d+', " <NUM> ", text)

    # Lowercase
    text = text.lower()

    # Remove punctuation (but keep <URL> etc.)
    punct_to_remove = string.punctuation.replace("<", "").replace(">", "")
    text = text.translate(str.maketrans("", "", punct_to_remove))

    # Tokenize simply by spaces
    tokens = text.split()

    # Remove stopwords
    filtered = [t for t in tokens if t not in STOPWORDS and len(t) > 1]

    # Reconstruct cleaned text
    cleaned_text = " ".join(filtered)

    # Domains as domain:example
    domain_tokens = [f"domain:{d}" for d in set(domains)]
    return cleaned_text.strip(), ",".join(domain_tokens)

def main():
    if not os.path.exists(IN_CSV):
        print(f"ERROR: {IN_CSV} not found. Run build_dataset.py first.")
        sys.exit(2)

    df = pd.read_csv(IN_CSV)
    if "body" not in df.columns or "label" not in df.columns:
        print("Invalid CSV format — expecting 'body' and 'label' columns.")
        sys.exit(1)

    cleaned_rows = []
    print("Starting preprocessing...")

    for idx, row in df.iterrows():
        body = str(row.get("body", ""))
        cleaned_text, domains = normalize_text(body)
        cleaned_rows.append({
            "filename": row.get("filename", ""),
            "label": row.get("label", ""),
            "cleaned_text": cleaned_text,
            "domains": domains
        })
        if (idx + 1) % 100 == 0:
            print(f"Processed {idx+1} emails...")

    out_df = pd.DataFrame(cleaned_rows)
    out_df.to_csv(OUT_CSV, index=False, encoding="utf-8")
    print(f"✅ Saved cleaned dataset → {OUT_CSV}")
    print(f"Total records: {len(out_df)}")

if __name__ == "__main__":
    main()
