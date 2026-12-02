# ===========================================================================
#  Smart Dustbin — USB bridge (Windows PowerShell)
# ===========================================================================
#  Reads the Arduino over USB and forwards every line to the dashboard, so the
#  dashboard works WITHOUT the browser connecting to the USB port.
#
#  - Finds the Arduino by itself (Arduino Uno / CH340 / USB-SERIAL), or use -Port COM3
#  - Reconnects by itself when the cable is unplugged and plugged back in
#  - Passes the website's buttons (Tilt left / right, Self-test, Recalibrate)
#    to the Arduino
#
#  Start it with start_bridge.bat (same folder). Close the Arduino IDE first:
#  only one program can use the USB port at a time.
# ===========================================================================
param(
    [string]$Port = "auto",
    [string]$Url  = "http://127.0.0.1/IT-114-PROJECT/api/arduino/bridge.php",
    [string]$Key  = "SMARTDUSTBIN2026"
)

$ErrorActionPreference = "Stop"

# Only one bridge at a time (double-clicking start_bridge.bat twice must not clash)
$mutex = New-Object System.Threading.Mutex($false, "Global\SmartDustbinUsbBridge")
if (-not $mutex.WaitOne(0)) { Write-Host "The Smart Dustbin bridge is already running."; exit }

function Log($msg) { Write-Host ("[{0}] {1}" -f (Get-Date -Format "HH:mm:ss"), $msg) }

function Find-ArduinoPort {
    if ($Port -ne "auto") { return $Port }
    $dev = Get-CimInstance Win32_PnPEntity -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -match "\((COM\d+)\)" -and $_.Name -match "Arduino|CH340|CH341|USB-SERIAL|USB Serial|FTDI|CP210" } |
        Select-Object -First 1
    if ($dev -and $dev.Name -match "\((COM\d+)\)") { return $Matches[1] }
    return $null
}

function Send($body) {
    $body.key = $Key
    try {
        $r = Invoke-RestMethod -Uri $Url -Method Post -ContentType "application/json" `
             -Body ($body | ConvertTo-Json -Compress) -TimeoutSec 5
        return [string]$r.command
    } catch {
        Log ("Website not reachable: " + $_.Exception.Message)
        return ""
    }
}

Log "Smart Dustbin USB bridge started. Website: $Url"

while ($true) {
    $name = Find-ArduinoPort
    if (-not $name) { [void](Send @{ idle = $true; waiting = $true }); Start-Sleep -Seconds 2; continue }

    $sp = New-Object System.IO.Ports.SerialPort $name, 9600, "None", 8, "One"
    $sp.NewLine = "`n"
    $sp.ReadTimeout = 500
    $sp.DtrEnable = $true
    try {
        $sp.Open()
    } catch {
        Log "$name is busy (Arduino IDE / browser?) - retrying..."
        [void](Send @{ idle = $true; waiting = $true })
        Start-Sleep -Seconds 3
        continue
    }
    Log "Connected to the Arduino on $name"

    $lastIdle = Get-Date
    try {
        while ($sp.IsOpen) {
            $cmd = ""
            try {
                $line = $sp.ReadLine().Trim()
                if ($line) {
                    if ($line.StartsWith("#")) { Log $line }
                    $cmd = Send @{ line = $line }
                }
            } catch [System.TimeoutException] {
                if (((Get-Date) - $lastIdle).TotalMilliseconds -ge 1000) {
                    $cmd = Send @{ idle = $true }
                    $lastIdle = Get-Date
                }
            }
            if ($cmd) {
                Log "> $cmd"
                $sp.WriteLine($cmd)
            }
        }
    } catch {
        Log "Arduino disconnected ($($_.Exception.Message))"
    } finally {
        try { $sp.Close() } catch {}
        [void](Send @{ disconnect = $true })
    }
    Start-Sleep -Seconds 2
}
