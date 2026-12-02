# Stops the Smart Dustbin USB bridge so the Arduino IDE can upload to the board.
$procs = Get-CimInstance Win32_Process -Filter "Name='powershell.exe'" |
    Where-Object { $_.CommandLine -like "*smart_dustbin_bridge.ps1*" -and $_.ProcessId -ne $PID }
if ($procs) {
    $procs | ForEach-Object { Stop-Process -Id $_.ProcessId -Force }
    Write-Host "Bridge stopped. The Arduino IDE can upload now."
} else {
    Write-Host "The bridge was not running."
}
Write-Host "After uploading, double-click start_bridge_hidden.vbs to reconnect the dashboard."
