# run_api_supervisor.ps1
# Launches ml_api.py in a new PowerShell window and restarts if it exits unexpectedly.

$project = "C:\xampp\htdocs\PhishBait\ml-api"
$python = Join-Path $project ".venv\Scripts\python.exe"
$script = Join-Path $project "ml_api.py"
$log = Join-Path $project "ml_api_child_launcher.log"

# Build the command string executed inside the child window:
# This inner loop will attempt to run the API, and on non-zero exit will wait 5s then restart.
$inner = @'
while ($true) {
    Write-Host "=== Starting ml_api.py ==="
    & "{0}" "{1}"
    $exitcode = $LASTEXITCODE
    Write-Host "ml_api.py exited with code $exitcode. Restarting in 5 seconds..."
    Start-Sleep -Seconds 5
}
'@ -f $python,$script

# Start child PowerShell window that runs the inner loop
Start-Process -FilePath "powershell.exe" -ArgumentList "-NoExit","-Command",$inner -RedirectStandardOutput $log -RedirectStandardError $log
Write-Host "Supervisor started: new window will auto-restart ml_api.py if it exits. Logs -> $log"
