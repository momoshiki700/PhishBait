<#
setup_and_run.ps1
One-click installer + runner for PhishBait ML pipeline
#>

Write-Host "=== PhishBait ML Pipeline Setup ===" -ForegroundColor Cyan
$ErrorActionPreference = "Stop"
$root = "C:\xampp\htdocs\PhishBait\ml-api"
$python = "$root\.venv\Scripts\python.exe"

# Ensure venv exists
if (!(Test-Path "$root\.venv")) {
    Write-Host "Creating Python virtual environment..." -ForegroundColor Yellow
    python -m venv "$root\.venv"
}

# Install requirements
Write-Host "Installing dependencies..." -ForegroundColor Yellow
& $python -m pip install --upgrade pip setuptools wheel
& $python -m pip install nltk pandas scikit-learn joblib flask flask-cors xgboost shap

# Handle SHAP failure gracefully
if ($LASTEXITCODE -ne 0) {
    Write-Host "SHAP failed to install (optional). Continuing..." -ForegroundColor DarkYellow
    & $python -m pip install nltk pandas scikit-learn joblib flask flask-cors xgboost
}

# Download NLTK stopwords
Write-Host "Downloading NLTK stopwords..." -ForegroundColor Yellow
& $python -m nltk.downloader stopwords

# Run pipeline
Write-Host "Building dataset..." -ForegroundColor Yellow
& $python "$root\build_dataset.py"

Write-Host "Preprocessing dataset..." -ForegroundColor Yellow
& $python "$root\preprocess.py"

Write-Host "Training model..." -ForegroundColor Yellow
& $python "$root\train_model.py"

if (Test-Path "$root\phishing_model.pkl") {
    Write-Host "✅ Training completed successfully!" -ForegroundColor Green
    Write-Host "Model saved at phishing_model.pkl"
} else {
    Write-Host "❌ Training failed. Check console errors." -ForegroundColor Red
}

Write-Host "`nTo run the Flask API: "
Write-Host "    & $python $root\ml_api.py" -ForegroundColor Cyan
