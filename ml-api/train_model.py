#!/usr/bin/env python3
"""
train_model.py  — FINAL VERSION (with auto-archive)
---------------------------------------------------
Automatically detects cleaned_dataset_updated.csv (feedback-enhanced),
trains models, and archives previous artifacts before saving new ones.
"""

import os, json, sys, time, joblib, shutil, numpy as np, pandas as pd
from datetime import datetime
from sklearn.model_selection import train_test_split, GridSearchCV, StratifiedKFold, RandomizedSearchCV
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.pipeline import FeatureUnion
from sklearn.preprocessing import StandardScaler
from sklearn.linear_model import LogisticRegression
from sklearn.ensemble import RandomForestClassifier, GradientBoostingClassifier
from sklearn.calibration import CalibratedClassifierCV
from sklearn.metrics import classification_report, confusion_matrix, accuracy_score, roc_auc_score
from sklearn.base import BaseEstimator, TransformerMixin
from scipy import sparse

# --- Try XGBoost import ---
try:
    from xgboost import XGBClassifier
    XGBOOST_AVAILABLE = True
except Exception:
    XGBOOST_AVAILABLE = False

# --- Paths ---
ROOT = os.path.dirname(os.path.abspath(__file__))
UPDATED_CSV = os.path.join(ROOT, "cleaned_dataset_updated.csv")
BASE_CSV = os.path.join(ROOT, "cleaned_dataset.csv")
DOMAIN_LISTS = os.path.join(ROOT, "domain_lists.json")
OUT_MODEL = os.path.join(ROOT, "phishing_model.pkl")
REPORT_TXT = os.path.join(ROOT, "training_report.txt")
EXPLAIN_JSON = os.path.join(ROOT, "explain_info.json")
ARCHIVE_DIR = os.path.join(ROOT, "archive")
RANDOM_SEED = 42

# --- Create archive folder ---
os.makedirs(ARCHIVE_DIR, exist_ok=True)

# --- Auto-archive old files ---
timestamp = datetime.now().strftime("%Y-%m-%d_%H%M")
archive_path = os.path.join(ARCHIVE_DIR, timestamp)
os.makedirs(archive_path, exist_ok=True)

def safe_copy(src, dst_dir):
    if os.path.exists(src):
        shutil.copy2(src, os.path.join(dst_dir, os.path.basename(src)))

print("🚀 Starting training run...")

# Backup old artifacts if exist
safe_copy(OUT_MODEL, archive_path)
safe_copy(REPORT_TXT, archive_path)
safe_copy(EXPLAIN_JSON, archive_path)
print(f"📦 Archived previous artifacts to {archive_path}")

# --- Load dataset ---
if os.path.exists(UPDATED_CSV):
    CLEANED_CSV = UPDATED_CSV
    print(f"💡 Using feedback-enhanced dataset: {CLEANED_CSV}")
else:
    CLEANED_CSV = BASE_CSV
    print(f"Using base dataset: {CLEANED_CSV}")

if not os.path.exists(CLEANED_CSV):
    print("❌ ERROR: cleaned dataset not found. Run preprocess.py first.")
    sys.exit(2)

# Archive the dataset used
safe_copy(CLEANED_CSV, archive_path)

df = pd.read_csv(CLEANED_CSV, dtype=str).fillna("")
if not {"cleaned_text", "label", "domains"}.issubset(df.columns):
    print("❌ Invalid CSV format — expected columns: cleaned_text,label,domains")
    sys.exit(1)

y = df["label"].apply(lambda x: 1 if str(x).lower() == "phishing" else 0).values
texts = df["cleaned_text"].astype(str).values
domains_col = df["domains"].astype(str).values

# --- Load domain lists ---
domain_lists = {"trusted": [], "suspicious": []}
if os.path.exists(DOMAIN_LISTS):
    try:
        with open(DOMAIN_LISTS, "r", encoding="utf-8") as fh:
            domain_lists = json.load(fh)
    except Exception as e:
        print("⚠️ Warning: failed to load domain_lists.json:", e)
else:
    print("⚠️ domain_lists.json not found; continuing with empty lists.")

trusted_set = set(d.lower() for d in domain_lists.get("trusted", []))
susp_set = set(d.lower() for d in domain_lists.get("suspicious", []))

# --- Feature Extractors ---
class NumericFeatures(BaseEstimator, TransformerMixin):
    def __init__(self, trusted_list=None, suspicious_list=None):
        self.trusted_list = set(trusted_list or [])
        self.suspicious_list = set(suspicious_list or [])
    def fit(self, X, y=None): return self
    def _upper_ratio(self, text):
        toks = text.split()
        return 0 if not toks else sum(t.isupper() for t in toks)/len(toks)
    def transform(self, X):
        texts, domains = X
        out=[]
        for t,d in zip(texts,domains):
            length=len(t)
            links=t.count("<url>")
            emails=t.count("<email>")
            doms=[p.split("domain:")[-1].lower() for p in d.split(",") if p.strip()]
            num_dom=len(doms)
            trusted=int(any(dd in self.trusted_list for dd in doms))
            suspicious=int(any(dd in self.suspicious_list for dd in doms))
            out.append([links,emails,num_dom,length,self._upper_ratio(t),trusted,suspicious])
        return np.array(out,float)

word_tfidf=TfidfVectorizer(ngram_range=(1,3),analyzer="word",max_features=20000)
char_tfidf=TfidfVectorizer(ngram_range=(3,5),analyzer="char",max_features=10000)
text_union=FeatureUnion([("word",word_tfidf),("char",char_tfidf)],n_jobs=-1)

class CombinedFeatures(BaseEstimator,TransformerMixin):
    def __init__(self,text_union,numeric_extractor):
        self.text_union=text_union; self.numeric_extractor=numeric_extractor
    def fit(self,X,y=None):
        tx,dm=X; self.text_union.fit(tx,y); self.numeric_extractor.fit((tx,dm),y); return self
    def transform(self,X):
        tx,dm=X
        X_text=self.text_union.transform(tx)
        X_num=self.numeric_extractor.transform((tx,dm))
        X_num=StandardScaler().fit_transform(X_num)
        return sparse.hstack([X_text,sparse.csr_matrix(X_num)],format="csr")

combined=CombinedFeatures(text_union=text_union,numeric_extractor=NumericFeatures(trusted_set,susp_set))

# --- Split ---
print("🧩 Splitting train/test (80/20)...")
X_train_t,X_test_t,X_train_d,X_test_d,y_train,y_test=train_test_split(
    texts,domains_col,y,test_size=0.2,stratify=y,random_state=RANDOM_SEED)

print("⚙️ Building features...")
t0=time.time(); combined.fit((X_train_t,X_train_d),y_train); print(f"Feature building: {time.time()-t0:.1f}s")
X_train=combined.transform((X_train_t,X_train_d)); X_test=combined.transform((X_test_t,X_test_d))
print("Train shape:",X_train.shape," Test shape:",X_test.shape)

# --- Models ---
models={}; grids={}
models["lr"]=LogisticRegression(max_iter=2000,random_state=RANDOM_SEED,solver="saga")
grids["lr"]={"C":[0.01,0.1,1.0,5.0],"penalty":["l2"]}
models["rf"]=RandomForestClassifier(n_jobs=-1,random_state=RANDOM_SEED)
grids["rf"]={"n_estimators":[100,200],"max_depth":[None,10,20],"min_samples_split":[2,5]}

if XGBOOST_AVAILABLE:
    print("🧠 XGBoost available.")
    models["xgb"]=XGBClassifier(use_label_encoder=False,eval_metric="logloss",random_state=RANDOM_SEED,n_jobs=1)
    grids["xgb"]={"n_estimators":[100,200],"max_depth":[3,6],"learning_rate":[0.1,0.01]}
else:
    print("🪶 Using GradientBoosting fallback.")
    models["gb"]=GradientBoostingClassifier(random_state=RANDOM_SEED)
    grids["gb"]={"n_estimators":[100,200],"max_depth":[3,5],"learning_rate":[0.1,0.05]}

cv=StratifiedKFold(n_splits=5,shuffle=True,random_state=RANDOM_SEED)
results=[]; best_estimators={}

# --- Training loop ---
for key,model in models.items():
    print(f"\n🔍 Grid search for {key} ...")
    grid=grids[key]
    try: gs=GridSearchCV(model,grid,cv=cv,scoring="f1",n_jobs=-1,verbose=1)
    except: gs=RandomizedSearchCV(model,grid,cv=cv,scoring="f1",n_jobs=-1,n_iter=8,random_state=RANDOM_SEED,verbose=1)
    gs.fit(X_train,y_train)
    best=gs.best_estimator_
    y_pred=gs.predict(X_test)
    try: auc=roc_auc_score(y_test,gs.predict_proba(X_test)[:,1])
    except: auc=None
    acc=accuracy_score(y_test,y_pred)
    rep=classification_report(y_test,y_pred,digits=4)
    cm=confusion_matrix(y_test,y_pred)
    print(f"Best params: {gs.best_params_}\nAcc={acc:.4f} AUC={auc}\n",rep)
    results.append({"model_key":key,"best_estimator":best,"accuracy":acc,"auc":auc,"report":rep,"cm":cm,"best_params":gs.best_params_})
    best_estimators[key]=best

# --- Select + calibrate ---
best_key=max(results,key=lambda r:(r["accuracy"],r["auc"] or 0))["model_key"]
best_model=best_estimators[best_key]
print(f"\n🏆 Selected best model: {best_key}")
final_clf=CalibratedClassifierCV(best_model,cv=3,method="sigmoid").fit(X_train,y_train)

# --- Evaluate ---
y_prob=final_clf.predict_proba(X_test)[:,1]
y_pred=(y_prob>=0.5).astype(int)
final_acc=accuracy_score(y_test,y_pred)
final_auc=roc_auc_score(y_test,y_prob)
final_report=classification_report(y_test,y_pred,digits=4)
final_cm=confusion_matrix(y_test,y_pred)
print("\n✅ Final performance:")
print(f"Accuracy={final_acc:.4f}  AUC={final_auc:.4f}\n",final_report)

# --- Save model ---
joblib.dump({"combined_features":combined,"classifier":final_clf,"domain_lists":domain_lists},OUT_MODEL)
print(f"💾 Saved model → {OUT_MODEL}")

# --- Save report ---
with open(REPORT_TXT,"w",encoding="utf-8") as f:
    f.write("Training Report\n=================\n")
    f.write(f"Dataset used: {os.path.basename(CLEANED_CSV)}\nArchived in: {archive_path}\n")
    f.write(f"Selected Model: {best_key}\n\n")
    for r in results:
        f.write(f"Model: {r['model_key']}\nParams: {r['best_params']}\nAcc:{r['accuracy']}\nAUC:{r['auc']}\n")
        f.write(np.array2string(r['cm'])+"\n"+r['report']+"\n\n")
    f.write("Final Calibrated Performance\n----------------------------\n")
    f.write(f"Accuracy={final_acc}\nAUC={final_auc}\nCM:\n{np.array2string(final_cm)}\n\n{final_report}\n")
print(f"📝 Report saved → {REPORT_TXT}")

# --- Explainability ---
explain={"model_key":best_key}
try:
    if best_key=="lr":
        names=list(text_union.transformer_list[0][1].get_feature_names_out())+\
              list(text_union.transformer_list[1][1].get_feature_names_out())+\
              ["num_links","num_emails","num_domains","length","uppercase_ratio","trusted_flag","suspicious_flag"]
        coefs=best_model.coef_.ravel()
        explain["top_positive_tokens"]=[names[i] for i in np.argsort(coefs)[-10:][::-1]]
        explain["top_negative_tokens"]=[names[i] for i in np.argsort(coefs)[:10]]
    else:
        imp=getattr(best_model,"feature_importances_",[])
        names=[f"f{i}" for i in range(len(imp))]
        explain["top_features"]=[names[i] for i in np.argsort(imp)[-10:][::-1]]
except Exception as e:
    explain["warning"]=str(e)

with open(EXPLAIN_JSON,"w",encoding="utf-8") as ef: json.dump(explain,ef,indent=2)
print("🔍 Explainability info saved → explain_info.json")
print("🎯 Training pipeline completed successfully.")
print(f"📦 All current artifacts archived to: {archive_path}")
