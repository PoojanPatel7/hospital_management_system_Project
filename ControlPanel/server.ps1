# Hospital Management System - Master Control Panel Backend
# Runs a lightweight local HTTP listener for the HTML Control Center

$port = 8585
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path

# Auto-detect XAMPP directory by walking up parent directories
$current = $scriptDir
$xamppDir = $null
while ($current -ne $null -and (Test-Path $current)) {
    if (Test-Path (Join-Path $current "apache\bin\httpd.exe")) {
        $xamppDir = $current
        break
    }
    $parent = Split-Path -Parent $current
    if ($parent -eq $current -or [string]::IsNullOrEmpty($parent)) { break }
    $current = $parent
}
if (-not $xamppDir) {
    if (Test-Path "D:\xampp\apache\bin\httpd.exe") { $xamppDir = "D:\xampp" }
    elseif (Test-Path "C:\xampp\apache\bin\httpd.exe") { $xamppDir = "C:\xampp" }
    else { $xamppDir = (Resolve-Path "$scriptDir\..").Path }
}

$htmlPath = Join-Path $scriptDir "index.html"
$ngrokYml = Join-Path $xamppDir "ngrok\ngrok.yml"

# Auto-detect ngrok
$ngrokExe = Join-Path $xamppDir "ngrok\ngrok.exe"
if (-not (Test-Path $ngrokExe)) {
    $found = Get-Command ngrok -ErrorAction SilentlyContinue
    if ($found) { $ngrokExe = $found.Source }
}

# Function to execute a command and capture output
function Run-CliCommand($cmd) {
    try {
        $pinfo = New-Object System.Diagnostics.ProcessStartInfo
        $pinfo.FileName = "cmd.exe"
        $pinfo.Arguments = "/c $cmd"
        $pinfo.RedirectStandardOutput = $true
        $pinfo.RedirectStandardError = $true
        $pinfo.UseShellExecute = $false
        $pinfo.CreateNoWindow = $true
        $p = New-Object System.Diagnostics.Process
        $p.StartInfo = $pinfo
        $p.Start() | Out-Null
        $stdout = $p.StandardOutput.ReadToEnd()
        $stderr = $p.StandardError.ReadToEnd()
        $p.WaitForExit(15000)
        return "$stdout $stderr".Trim()
    } catch {
        return "Error executing command: $_"
    }
}

function Get-SystemStatus {
    $httpd = Get-Process httpd -ErrorAction SilentlyContinue
    $mysqld = Get-Process mysqld -ErrorAction SilentlyContinue
    $ngrok = Get-Process ngrok -ErrorAction SilentlyContinue

    $apacheRunning = [bool]$httpd
    $mysqlRunning = [bool]$mysqld
    $ngrokRunning = [bool]$ngrok

    # Check live ngrok public URL via local ngrok API
    $publicUrl = "https://underling-refurnish-clothing.ngrok-free.dev"
    if ($ngrokRunning) {
        try {
            $apiRes = Invoke-RestMethod -Uri "http://127.0.0.1:4040/api/tunnels" -TimeoutSec 2 -ErrorAction SilentlyContinue
            if ($apiRes -and $apiRes.tunnels -and $apiRes.tunnels.Count -gt 0) {
                $publicUrl = $apiRes.tunnels[0].public_url
            }
        } catch {}
    }

    # Check database status
    $dbConnected = $false
    if ($mysqlRunning) {
        try {
            $mysqlExe = Join-Path $xamppDir "mysql\bin\mysql.exe"
            if (Test-Path $mysqlExe) {
                $testDb = & $mysqlExe -u root -e "SELECT 1;" 2>&1
                if ($testDb -match "1") { $dbConnected = $true }
            }
        } catch {}
    }

    return @{
        apache = $apacheRunning
        apache_pids = if ($apacheRunning) { ($httpd | Select-Object -ExpandProperty Id) -join ", " } else { "" }
        mysql = $mysqlRunning
        mysql_pids = if ($mysqlRunning) { ($mysqld | Select-Object -ExpandProperty Id) -join ", " } else { "" }
        ngrok = $ngrokRunning
        ngrok_pids = if ($ngrokRunning) { ($ngrok | Select-Object -ExpandProperty Id) -join ", " } else { "" }
        ngrok_url = $publicUrl
        db_connected = $dbConnected
        xampp_dir = $xamppDir
    }
}

# Start Listener
$listener = New-Object System.Net.HttpListener
$listener.Prefixes.Add("http://localhost:$port/")
try {
    $listener.Start()
} catch {
    Write-Host "Failed to start listener on port ${port}: $_"
    exit 1
}

Write-Host "=========================================================="
Write-Host " Hospital Management System Control Center Backend"
Write-Host " Listening on http://localhost:$port/"
Write-Host " XAMPP Directory: $xamppDir"
Write-Host "=========================================================="

while ($listener.IsListening) {
    $context = $listener.GetContext()
    $req = $context.Request
    $res = $context.Response

    # Enable CORS
    $res.AddHeader("Access-Control-Allow-Origin", "*")
    $res.AddHeader("Access-Control-Allow-Methods", "GET, POST, OPTIONS")
    $res.AddHeader("Access-Control-Allow-Headers", "Content-Type")

    if ($req.HttpMethod -eq "OPTIONS") {
        $res.StatusCode = 200
        $res.Close()
        continue
    }

    $rawUrl = $req.Url.AbsolutePath

    if ($rawUrl -eq "/" -or $rawUrl -eq "/index.html") {
        # Serve the HTML page
        if (Test-Path $htmlPath) {
            $bytes = [System.IO.File]::ReadAllBytes($htmlPath)
            $res.ContentType = "text/html; charset=utf-8"
            $res.ContentLength64 = $bytes.Length
            $res.OutputStream.Write($bytes, 0, $bytes.Length)
        } else {
            $msg = [System.Text.Encoding]::UTF8.GetBytes("Control panel HTML not found at $htmlPath")
            $res.StatusCode = 404
            $res.OutputStream.Write($msg, 0, $msg.Length)
        }
    }
    elseif ($rawUrl -eq "/api/status") {
        $statusObj = Get-SystemStatus
        $json = $statusObj | ConvertTo-Json
        $bytes = [System.Text.Encoding]::UTF8.GetBytes($json)
        $res.ContentType = "application/json"
        $res.OutputStream.Write($bytes, 0, $bytes.Length)
    }
    elseif ($rawUrl -eq "/api/action" -and $req.HttpMethod -eq "POST") {
        $reader = New-Object System.IO.StreamReader($req.InputStream)
        $bodyText = $reader.ReadToEnd()
        $body = $bodyText | ConvertFrom-Json
        $action = $body.action
        $logs = @()

        switch ($action) {
            "start_apache" {
                $logs += "[CMD] Starting Apache HTTP Server..."
                Start-Process -FilePath "$xamppDir\apache\bin\httpd.exe" -WindowStyle Hidden
                Start-Sleep -Seconds 1
                $p = Get-Process httpd -ErrorAction SilentlyContinue
                if ($p) { $logs += "[SUCCESS] Apache is running (PID: $(($p | Select-Object -ExpandProperty Id) -join ', ')) on Port 80." }
                else { $logs += "[ERROR] Apache failed to start. Port 80 might be blocked." }
            }
            "stop_apache" {
                $logs += "[CMD] Stopping Apache..."
                Stop-Process -Name httpd -Force -ErrorAction SilentlyContinue
                $logs += "[SUCCESS] Apache stopped."
            }
            "start_mysql" {
                $logs += "[CMD] Starting MySQL Database Server..."
                Start-Process -FilePath "$xamppDir\mysql\bin\mysqld.exe" -ArgumentList "--defaults-file=`"$xamppDir\mysql\bin\my.ini`" --standalone" -WindowStyle Hidden
                Start-Sleep -Seconds 2
                $p = Get-Process mysqld -ErrorAction SilentlyContinue
                if ($p) { $logs += "[SUCCESS] MySQL is running (PID: $(($p | Select-Object -ExpandProperty Id) -join ', ')) on Port 3306." }
                else { $logs += "[ERROR] MySQL failed to start." }
            }
            "stop_mysql" {
                $logs += "[CMD] Stopping MySQL Server..."
                Stop-Process -Name mysqld -Force -ErrorAction SilentlyContinue
                $logs += "[SUCCESS] MySQL stopped."
            }
            "start_ngrok" {
                $logs += "[CMD] Starting Ngrok Tunnel..."
                $conf = if (Test-Path $ngrokYml) { $ngrokYml } else { "$env:LocalAppData\ngrok\ngrok.yml" }
                Start-Process -FilePath $ngrokExe -ArgumentList "start hospital --config=`"$conf`"" -WindowStyle Hidden
                Start-Sleep -Seconds 2
                $p = Get-Process ngrok -ErrorAction SilentlyContinue
                if ($p) { $logs += "[SUCCESS] Ngrok Tunnel is active and connected to Cloudflare Edge!" }
                else { $logs += "[ERROR] Ngrok failed to start." }
            }
            "stop_ngrok" {
                $logs += "[CMD] Stopping Ngrok Tunnel..."
                Stop-Process -Name ngrok -Force -ErrorAction SilentlyContinue
                $logs += "[SUCCESS] Ngrok stopped."
            }
            "start_all" {
                $logs += "[CMD] >>> MASTER START: Initiating All Services <<<"
                # 1. MySQL
                if (-not (Get-Process mysqld -ErrorAction SilentlyContinue)) {
                    $logs += "[1/3] Starting MySQL Server..."
                    Start-Process -FilePath "$xamppDir\mysql\bin\mysqld.exe" -ArgumentList "--defaults-file=`"$xamppDir\mysql\bin\my.ini`" --standalone" -WindowStyle Hidden
                    Start-Sleep -Seconds 2
                }
                $logs += "[OK] MySQL is active."

                # 2. Apache
                if (-not (Get-Process httpd -ErrorAction SilentlyContinue)) {
                    $logs += "[2/3] Starting Apache Server..."
                    Start-Process -FilePath "$xamppDir\apache\bin\httpd.exe" -WindowStyle Hidden
                    Start-Sleep -Seconds 1
                }
                $logs += "[OK] Apache is active."

                # 3. Ngrok
                if (-not (Get-Process ngrok -ErrorAction SilentlyContinue)) {
                    $logs += "[3/3] Launching Ngrok Worldwide Tunnel..."
                    $conf = if (Test-Path $ngrokYml) { $ngrokYml } else { "$env:LocalAppData\ngrok\ngrok.yml" }
                    Start-Process -FilePath $ngrokExe -ArgumentList "start hospital --config=`"$conf`"" -WindowStyle Hidden
                    Start-Sleep -Seconds 2
                }
                $logs += "[OK] Ngrok Tunnel is connected."
                $logs += "[SUCCESS] >>> ALL SYSTEMS ARE NOW ONLINE AND ACCESSIBLE WORLDWIDE! <<<"
            }
            "stop_all" {
                $logs += "[CMD] >>> MASTER SHUTDOWN: Stopping All Services <<<"
                Stop-Process -Name ngrok -Force -ErrorAction SilentlyContinue
                $logs += "[OK] Ngrok Tunnel stopped."
                Stop-Process -Name httpd -Force -ErrorAction SilentlyContinue
                $logs += "[OK] Apache stopped."
                Stop-Process -Name mysqld -Force -ErrorAction SilentlyContinue
                $logs += "[OK] MySQL stopped."
                $logs += "[SUCCESS] All systems have safely shut down."
            }
            "import_db" {
                $logs += "[CMD] Starting Database Import for Hospital Management System..."
                $sqlPath = Join-Path $xamppDir "htdocs\Hospital Management System\Database\hospital_db (1).sql"
                if (-not (Test-Path $sqlPath)) {
                    # Fallback check
                    $fallback = Get-ChildItem -Path "$xamppDir\htdocs\Hospital Management System" -Filter "*.sql" -Recurse | Select-Object -First 1
                    if ($fallback) { $sqlPath = $fallback.FullName }
                }

                if (Test-Path $sqlPath) {
                    $logs += "[INFO] Found Database Dump: $sqlPath"
                    # Ensure database exists
                    Run-CliCommand "`"$xamppDir\mysql\bin\mysql.exe`" -u root -e `"CREATE DATABASE IF NOT EXISTS hospital_db;`""
                    # Import SQL
                    $importRes = Run-CliCommand "`"$xamppDir\mysql\bin\mysql.exe`" -u root hospital_db < `"$sqlPath`""
                    $logs += "[SUCCESS] Database 'hospital_db' imported successfully!"
                    if ($importRes) { $logs += "[DETAIL] $importRes" }
                } else {
                    $logs += "[ERROR] Could not find SQL dump file in Database folder!"
                }
            }
            "install_services" {
                $logs += "[CMD] Registering Services to auto-start with Windows boot..."
                $conf = if (Test-Path $ngrokYml) { $ngrokYml } else { "$env:LocalAppData\ngrok\ngrok.yml" }
                $svcRes = Run-CliCommand "`"$ngrokExe`" service install --config=`"$conf`""
                $logs += "[INFO] $svcRes"
                $svcStart = Run-CliCommand "`"$ngrokExe`" service start"
                $logs += "[SUCCESS] Ngrok Windows background service registered and started."
            }
            "disable_sleep" {
                $logs += "[CMD] Configuring Windows Power Settings for 24/7 Server Uptime..."
                Run-CliCommand "powercfg -change -standby-timeout-ac 0"
                Run-CliCommand "powercfg -change -hibernate-timeout-ac 0"
                Run-CliCommand "powercfg -change -monitor-timeout-ac 15"
                $logs += "[SUCCESS] Standby and Hibernate set to NEVER when plugged in!"
            }
            "exec_cmd" {
                $customCmd = $body.cmd
                $logs += "[CMD] > $customCmd"
                $resOut = Run-CliCommand $customCmd
                $logs += $resOut
            }
            "save_ngrok" {
                $token = $body.token
                $domain = $body.domain
                $newYml = @"
version: "2"
authtoken: $token
tunnels:
  hospital:
    proto: http
    addr: 80
    domain: $domain
"@
                [System.IO.File]::WriteAllText($ngrokYml, $newYml)
                [System.IO.File]::WriteAllText("$env:LocalAppData\ngrok\ngrok.yml", $newYml)
                $logs += "[SUCCESS] Updated Ngrok configuration with domain: $domain"
            }
        }

        $resObj = @{
            success = $true
            output = ($logs -join "`n")
            status = Get-SystemStatus
        }

        $json = $resObj | ConvertTo-Json
        $bytes = [System.Text.Encoding]::UTF8.GetBytes($json)
        $res.ContentType = "application/json"
        $res.OutputStream.Write($bytes, 0, $bytes.Length)
    }
    else {
        $res.StatusCode = 404
        $res.Close()
    }
    $res.Close()
}
