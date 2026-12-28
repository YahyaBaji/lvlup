# Starts LvlUp (backend + frontend) and a public Cloudflare Tunnel link to share with friends.
# Usage: Right-click -> Run with PowerShell, or run: powershell -ExecutionPolicy Bypass -File scripts\start-share.ps1

$ErrorActionPreference = 'SilentlyContinue'
$root = Split-Path -Parent $PSScriptRoot
$phpExe = 'C:\XAMP\php\php.exe'
if (-not (Test-Path $phpExe)) { $phpExe = (Get-Command php).Source }

# 1. Backend on 127.0.0.1:8000
$backendUp = Get-NetTCPConnection -State Listen -LocalPort 8000
if (-not $backendUp) {
    Start-Process -FilePath $phpExe -ArgumentList '-S 127.0.0.1:8000 -t public' -WorkingDirectory (Join-Path $root 'backend') -WindowStyle Hidden
    Write-Host "Started backend on http://127.0.0.1:8000"
}

# 2. Frontend on localhost:5173
$frontendUp = Get-NetTCPConnection -State Listen -LocalPort 5173
if (-not $frontendUp) {
    Start-Process -FilePath 'cmd.exe' -ArgumentList '/c npm run dev' -WorkingDirectory (Join-Path $root 'frontend') -WindowStyle Hidden
    Write-Host "Started frontend on http://localhost:5173"
}

# Wait for frontend
for ($i = 0; $i -lt 30; $i++) {
    try {
        $r = Invoke-WebRequest -Uri 'http://localhost:5173/' -UseBasicParsing -TimeoutSec 2
        if ($r.StatusCode -eq 200) { break }
    } catch { Start-Sleep -Seconds 1 }
}

# 3. Cloudflare Tunnel
$cloudflared = Join-Path $env:USERPROFILE 'cloudflared\cloudflared.exe'
if (-not (Test-Path $cloudflared)) {
    New-Item -ItemType Directory -Force -Path (Split-Path $cloudflared) | Out-Null
    Write-Host "Downloading cloudflared..."
    Invoke-WebRequest -Uri 'https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-windows-amd64.exe' -OutFile $cloudflared -UseBasicParsing
}

$running = Get-CimInstance Win32_Process -Filter "Name = 'cloudflared.exe'" | Where-Object { $_.CommandLine -match 'localhost:5173' }
if (-not $running) {
    $logDir = Join-Path $env:USERPROFILE 'cloudflared'
    $errLog = Join-Path $logDir 'tunnel.err.log'
    $outLog = Join-Path $logDir 'tunnel.out.log'
    if (Test-Path $errLog) { Remove-Item $errLog -Force }
    Start-Process -FilePath $cloudflared -ArgumentList 'tunnel --url http://localhost:5173 --no-autoupdate' -WindowStyle Hidden -RedirectStandardOutput $outLog -RedirectStandardError $errLog
}

Write-Host "Waiting for public tunnel URL..."
$publicUrl = $null
for ($i = 0; $i -lt 30; $i++) {
    Start-Sleep -Seconds 2
    $logPath = Join-Path $env:USERPROFILE 'cloudflared\tunnel.err.log'
    if (Test-Path $logPath) {
        $match = Select-String -Path $logPath -Pattern 'https://[a-z0-9\-]+\.trycloudflare\.com' | Select-Object -First 1
        if ($match) {
            $publicUrl = $match.Matches[0].Value
            break
        }
    }
}

if ($publicUrl) {
    Set-Content -Path (Join-Path $root 'share-link.txt') -Value $publicUrl -Encoding ASCII
    Write-Host ""
    Write-Host "======================================================" -ForegroundColor Green
    Write-Host " Public link to share with your friends (open now):" -ForegroundColor Green
    Write-Host " $publicUrl" -ForegroundColor Cyan
    Write-Host " Saved to: $(Join-Path $root 'share-link.txt')"
    Write-Host "======================================================" -ForegroundColor Green
    Write-Host "Keep this PC on while your friends use the link."
} else {
    Write-Host "Could not read tunnel URL yet — check $env:USERPROFILE\cloudflared\tunnel.err.log" -ForegroundColor Yellow
}
