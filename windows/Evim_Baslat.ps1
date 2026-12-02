$ErrorActionPreference = 'Stop'
$Host.UI.RawUI.WindowTitle = 'Evim - Başlatıcı'
$settingsPath = Join-Path $env:LOCALAPPDATA 'Evim\settings.json'

try {
    if (-not (Test-Path $settingsPath)) {
        throw 'Önce ZIP içindeki windows\Evim_Kur.bat dosyasını çalıştırın.'
    }
    $settings = [IO.File]::ReadAllText($settingsPath) | ConvertFrom-Json
    if (-not (Test-Path (Join-Path $settings.WampRoot 'wampmanager.exe'))) {
        throw 'Kaydedilen WampServer yolu bulunamadı. WampServer yeniden kurulduysa Evim_Kur.bat dosyasını tekrar çalıştırın.'
    }
    if (-not (Get-Process -Name 'wampmanager' -ErrorAction SilentlyContinue)) {
        Start-Process -FilePath (Join-Path $settings.WampRoot 'wampmanager.exe') -WorkingDirectory $settings.WampRoot
    }
    Write-Host 'WampServer servisleri bekleniyor...' -ForegroundColor Cyan
    $ready = $false
    for ($attempt = 0; $attempt -lt 60; $attempt++) {
        try {
            Invoke-WebRequest -Uri $settings.HealthUrl -UseBasicParsing -TimeoutSec 2 | Out-Null
            $ready = $true
            break
        } catch { Start-Sleep -Seconds 1 }
    }
    if (-not $ready) {
        Write-Host 'WampServer hazır değil. Saatin yanındaki Wamp simgesine sağ tıklayıp Start All Services seçin ve simge yeşil olunca yeniden deneyin.' -ForegroundColor Yellow
        Read-Host 'Kapatmak için Enter'
        exit 1
    }
    $edgePaths = @(
        "${env:ProgramFiles(x86)}\Microsoft\Edge\Application\msedge.exe",
        "$env:ProgramFiles\Microsoft\Edge\Application\msedge.exe"
    )
    $edge = $edgePaths | Where-Object { $_ -and (Test-Path $_) } | Select-Object -First 1
    if ($edge) {
        Start-Process -FilePath $edge -ArgumentList @("--app=$($settings.AppUrl)")
    } else {
        Start-Process -FilePath $settings.AppUrl
    }
} catch {
    Write-Host "Evim başlatılamadı: $($_.Exception.Message)" -ForegroundColor Red
    Read-Host 'Kapatmak için Enter'
    exit 1
}
