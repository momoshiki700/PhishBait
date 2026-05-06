# run_api.ps1 (simple)
# Opens a new PowerShell window and runs the Flask API using the venv python.

$project = "C:\xampp\htdocs\PhishBait\ml-api"
$python = Join-Path $project ".venv\Scripts\python.exe"
$script = Join-Path $project "ml_api.py"

# Command to run inside the new window
$cmd = "& `"$python`" `"$script`""
# Start new PowerShell window (non-blocking)
Start-Process -FilePath "powershell.exe" -ArgumentList "-NoExit","-Command",$cmd
Write-Host "Started ml_api.py in a new PowerShell window."
