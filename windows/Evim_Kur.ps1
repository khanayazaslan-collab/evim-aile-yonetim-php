$ErrorActionPreference = 'Stop'
$Host.UI.RawUI.WindowTitle = 'Evim - Windows Kurulum'

function Write-Step([string]$Text) {
    Write-Host "`n$Text" -ForegroundColor Cyan
}

function Invoke-MySql {
    param(
        [Parameter(Mandatory=$true)][string]$Client,
        [Parameter(Mandatory=$true)][int]$Port,
        [Parameter(Mandatory=$true)][string]$User,
        [Parameter(Mandatory=$true)][AllowEmptyString()][string]$Password,
        [Parameter(Mandatory=$true)][string]$SqlText,
        [string]$Database = ''
    )
    $psi = New-Object System.Diagnostics.ProcessStartInfo
    $psi.FileName = $Client
    $psi.Arguments = "--protocol=TCP --host=127.0.0.1 --port=$Port --user=$User --connect-timeout=3 --default-character-set=utf8mb4 --batch --skip-column-names"
    if (-not [string]::IsNullOrWhiteSpace($Database)) { $psi.Arguments += " --database=$Database" }
    $psi.UseShellExecute = $false
    $psi.RedirectStandardInput = $true
    $psi.RedirectStandardOutput = $true
    $psi.RedirectStandardError = $true
    if ($Password.Length -gt 0) {
        $psi.EnvironmentVariables['MYSQL_PWD'] = $Password
    } else {
        $psi.EnvironmentVariables.Remove('MYSQL_PWD')
    }
    $process = New-Object System.Diagnostics.Process
    $process.StartInfo = $psi
    if (-not $process.Start()) { throw 'MySQL/MariaDB istemcisi başlatılamadı.' }
    $process.StandardInput.Write($SqlText)
    $process.StandardInput.Close()
    $stdout = $process.StandardOutput.ReadToEnd()
    $stderr = $process.StandardError.ReadToEnd()
    $process.WaitForExit()
    if ($process.ExitCode -ne 0) {
        # Client errors can echo SQL containing credentials: show only the code.
        $code = [regex]::Match($stderr, 'ERROR\s+(\d+)').Groups[1].Value
        if ([string]::IsNullOrWhiteSpace($code)) { $code = [string]$process.ExitCode }
        throw "Veritabanı işlemi başarısız (kod $code). Servis, port, hesap yetkisi ve parola bilgilerini kontrol edin."
    }
    return $stdout.Trim()
}

try {
    $identity = [System.Security.Principal.WindowsIdentity]::GetCurrent()
    $principal = New-Object System.Security.Principal.WindowsPrincipal -ArgumentList $identity
    if (-not $principal.IsInRole([System.Security.Principal.WindowsBuiltInRole]::Administrator)) {
        Write-Host 'WampServer klasörüne dosya kopyalamak için Windows yönetici izni gerekiyor.' -ForegroundColor Yellow
        $arguments = "-NoProfile -ExecutionPolicy Bypass -File `"$PSCommandPath`""
        $child = Start-Process -FilePath 'powershell.exe' -Verb RunAs -ArgumentList $arguments -Wait -PassThru
        exit $child.ExitCode
    }

    $source = Join-Path (Split-Path -Parent $PSScriptRoot) 'ev'
    if (-not (Test-Path (Join-Path $source 'index.php'))) {
        throw 'ZIP eksik çıkarılmış. windows klasörüyle ev klasörü aynı ana klasörde olmalı.'
    }

    Write-Step '1/6 — WampServer klasörünü bulma'
    $wampRoot = @('C:\wamp64', 'C:\wamp') | Where-Object {
        (Test-Path (Join-Path $_ 'wampmanager.exe')) -and (Test-Path (Join-Path $_ 'www'))
    } | Select-Object -First 1
    if (-not $wampRoot) {
        $wampRoot = (Read-Host 'WampServer ana klasörünün tam yolu (ör. C:\wamp64)').Trim().Trim('"')
    }
    if (-not (Test-Path (Join-Path $wampRoot 'wampmanager.exe')) -or -not (Test-Path (Join-Path $wampRoot 'www'))) {
        throw 'Bu yolda wampmanager.exe ve www klasörü bulunamadı. WampServer ana klasörünü girin.'
    }
    $wampRoot = (Resolve-Path $wampRoot).Path
    $destination = Join-Path $wampRoot 'www\ev'
    $configPath = Join-Path $destination 'config\config.php'
    if (Test-Path $configPath) {
        throw "Bu uygulamada zaten config.php var: $destination. Mevcut ayarları korumak için tekrar kurulum yapmadım. Masaüstündeki Evim başlatıcısını kullanın veya rehberi okuyun."
    }
    if (Test-Path $destination) {
        $answer = Read-Host "$destination klasörü zaten var. Web dosyaları güncellenecek; config/kurulum kilidi ve veritabanı verileri silinmeyecek. Devam? (E/H)"
        if ($answer -notin @('E','e','EVET','evet','Y','y','YES','yes')) { throw 'Kurulum kullanıcı tarafından durduruldu.' }
    }

    Write-Step '2/6 — PHP uygulamasını WampServer www klasörüne kopyalama'
    New-Item -ItemType Directory -Force -Path $destination | Out-Null
    $robocopy = Join-Path $env:WINDIR 'System32\robocopy.exe'
    & $robocopy $source $destination /E /COPY:DAT /DCOPY:DAT /R:1 /W:1 /NFL /NDL /NJH /NJS /NP /XF config.php installed.lock setup.guard | Out-Null
    if ($LASTEXITCODE -ge 8) { throw "Uygulama dosyaları kopyalanamadı (robocopy kodu $LASTEXITCODE)." }

    Write-Step '3/6 — WampServer veritabanı servisini açma'
    $manager = Join-Path $wampRoot 'wampmanager.exe'
    if (-not (Get-Process -Name 'wampmanager' -ErrorAction SilentlyContinue)) {
        Start-Process -FilePath $manager -WorkingDirectory $wampRoot
    }
    $client = Get-ChildItem -LiteralPath (Join-Path $wampRoot 'bin') -Filter 'mariadb.exe' -File -Recurse -ErrorAction SilentlyContinue | Select-Object -First 1
    if (-not $client) {
        $client = Get-ChildItem -LiteralPath (Join-Path $wampRoot 'bin') -Filter 'mysql.exe' -File -Recurse -ErrorAction SilentlyContinue | Select-Object -First 1
    }
    if (-not $client) { throw 'WampServer içindeki mariadb.exe veya mysql.exe bulunamadı.' }

    $dbPortText = Read-Host 'MySQL/MariaDB portu [3306]'
    if ([string]::IsNullOrWhiteSpace($dbPortText)) { $dbPort = 3306 }
    elseif ($dbPortText -match '^\d{1,5}$' -and [int]$dbPortText -ge 1 -and [int]$dbPortText -le 65535) { $dbPort = [int]$dbPortText }
    else { throw 'Veritabanı portu 1–65535 arasında bir sayı olmalıdır.' }

    $rootSecure = Read-Host 'MySQL/MariaDB root parolası (yeni Wamp kurulumunda boş olabilir)' -AsSecureString
    $rootPtr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($rootSecure)
    try { $rootPassword = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($rootPtr) }
    finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($rootPtr) }

    $sitePortText = Read-Host 'Apache portu [80]'
    if ([string]::IsNullOrWhiteSpace($sitePortText)) { $sitePort = 80 }
    elseif ($sitePortText -match '^\d{1,5}$' -and [int]$sitePortText -ge 1 -and [int]$sitePortText -le 65535) { $sitePort = [int]$sitePortText }
    else { throw 'Apache portu 1–65535 arasında bir sayı olmalıdır.' }
    $origin = if ($sitePort -eq 80) { 'http://localhost' } else { "http://localhost:$sitePort" }

    Write-Host 'Veritabanına bağlanılıyor; Wamp ilk kez açılıyorsa birkaç saniye bekleyin.'
    $connected = $false
    for ($attempt = 0; $attempt -lt 24; $attempt++) {
        try {
            $version = Invoke-MySql -Client $client.FullName -Port $dbPort -User 'root' -Password $rootPassword -SqlText "SELECT VERSION();`n"
            $connected = $true
            break
        } catch {
            Start-Sleep -Seconds 2
        }
    }
    if (-not $connected) {
        throw "Veritabanına bağlanılamadı. Wamp simgesinden Start All Services seçin; portun ($dbPort) ve root parolasının doğru olduğunu kontrol edip kurulumu yeniden çalıştırın."
    }
    Write-Host "Veritabanı bağlantısı hazır ($version). Root parolası ekranda gösterilmez." -ForegroundColor Green

    Write-Step '4/6 — Uygulama veritabanı ve en az yetkili hesap'
    $expectedTables = @('users','inventory','tasks','expenses','budgets','shopping','meals','events','bills','maintenance','audit_logs','login_attempts')
    $existingTableText = Invoke-MySql -Client $client.FullName -Port $dbPort -User 'root' -Password $rootPassword -SqlText "SELECT TABLE_NAME FROM information_schema.tables WHERE TABLE_SCHEMA='ev_yonetim';`n"
    $existingTables = @($existingTableText -split "`r?`n" | Where-Object { -not [string]::IsNullOrWhiteSpace($_) })
    $matchingTables = @($expectedTables | Where-Object { $existingTables -contains $_ })
    if ($existingTables.Count -gt 0 -and $matchingTables.Count -ne $expectedTables.Count) {
        $answer = Read-Host 'ev_yonetim içinde mevcut tablolar var ve tam Evim şeması değil. Hiçbir veri silinmeyecek; eksik tablolar eklenecek. Devam? (E/H)'
        if ($answer -notin @('E','e','EVET','evet','Y','y','YES','yes')) { throw 'Mevcut veritabanı kullanıcı tarafından korunmak üzere bırakıldı.' }
    }
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    $randomBytes = New-Object byte[] 20
    $rng.GetBytes($randomBytes)
    $suffix = ([BitConverter]::ToString($randomBytes)).Replace('-', '').Substring(0, 10).ToLowerInvariant()
    $appDbUser = 'evim_' + $suffix
    $appDbPassword = ([BitConverter]::ToString($randomBytes)).Replace('-', '').ToLowerInvariant()
    $setupSql = @"
CREATE DATABASE IF NOT EXISTS ev_yonetim CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER '$appDbUser'@'localhost' IDENTIFIED BY '$appDbPassword';
CREATE USER '$appDbUser'@'127.0.0.1' IDENTIFIED BY '$appDbPassword';
GRANT SELECT, INSERT, UPDATE, DELETE ON ev_yonetim.* TO '$appDbUser'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON ev_yonetim.* TO '$appDbUser'@'127.0.0.1';
FLUSH PRIVILEGES;
"@
    Invoke-MySql -Client $client.FullName -Port $dbPort -User 'root' -Password $rootPassword -SqlText $setupSql | Out-Null

    Write-Step '5/6 — Veritabanı tablolarını yükleme ve yerel ayar dosyasını hazırlama'
    $schemaPath = Join-Path $destination 'database\schema.sql'
    $schemaSql = [IO.File]::ReadAllText($schemaPath, [Text.Encoding]::UTF8)
    Invoke-MySql -Client $client.FullName -Port $dbPort -User 'root' -Password $rootPassword -Database 'ev_yonetim' -SqlText $schemaSql | Out-Null
    $tableCount = Invoke-MySql -Client $client.FullName -Port $dbPort -User 'root' -Password $rootPassword -SqlText "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='ev_yonetim';`n"
    if ([int]$tableCount -lt 12) { throw 'Veritabanı şeması yüklenemedi. Kurulum rehberindeki sorun giderme bölümüne bakın.' }
    Invoke-MySql -Client $client.FullName -Port $dbPort -User $appDbUser -Password $appDbPassword -Database 'ev_yonetim' -SqlText "SELECT COUNT(*) FROM users;`n" | Out-Null

    $appData = Join-Path $env:LOCALAPPDATA 'Evim'
    New-Item -ItemType Directory -Force -Path $appData | Out-Null
    $utf8NoBom = [System.Text.UTF8Encoding]::new($false)
    $settings = [ordered]@{ WampRoot = $wampRoot; AppUrl = "$origin/ev/"; HealthUrl = "$origin/" }
    [IO.File]::WriteAllText((Join-Path $appData 'settings.json'), ($settings | ConvertTo-Json), $utf8NoBom)
    Copy-Item -LiteralPath (Join-Path $PSScriptRoot 'Evim_Baslat.ps1') -Destination (Join-Path $appData 'Evim_Baslat.ps1') -Force

    try {
        $desktop = [Environment]::GetFolderPath('Desktop')
        $shell = New-Object -ComObject WScript.Shell
        $shortcut = $shell.CreateShortcut((Join-Path $desktop 'Evim.lnk'))
        $shortcut.TargetPath = Join-Path $env:WINDIR 'System32\WindowsPowerShell\v1.0\powershell.exe'
        $shortcut.Arguments = "-NoProfile -ExecutionPolicy Bypass -File `"$(Join-Path $appData 'Evim_Baslat.ps1')`""
        $shortcut.WorkingDirectory = $appData
        $shortcut.Description = 'Evim aile ev yönetim sistemini başlat'
        $shortcut.Save()
    } catch {
        Write-Warning 'Masaüstü kısayolu otomatik oluşturulamadı. ZIP içindeki windows\Evim_Baslat.bat dosyasını kullanabilirsiniz.'
    }

    $phpConfig = @"
<?php
declare(strict_types=1);
return [
    'db_host' => 'localhost',
    'db_port' => $dbPort,
    'db_name' => 'ev_yonetim',
    'db_user' => '$appDbUser',
    'db_pass' => '$appDbPassword',
    'timezone' => 'Europe/Istanbul',
];
"@
    $configFolder = Join-Path $destination 'config'
    New-Item -ItemType Directory -Force -Path $configFolder | Out-Null
    [IO.File]::WriteAllText($configPath, $phpConfig, $utf8NoBom)

    $rootPassword = ''
    $appDbPassword = ''
    $rootSecure = $null
    Write-Step '6/6 — İlk yönetici hesabını oluşturma'
    Write-Host "Kurulum tamamlandı. Veritabanı: ev_yonetim. Uygulama DB hesabı: $appDbUser (parola ekrana veya ZIP'e yazılmadı)." -ForegroundColor Green
    Write-Host 'Tarayıcıda açılacak formda ilk yönetici kullanıcı adınızı ve parolanızı kendiniz oluşturun.'

    $managerUrl = "$origin/ev/install.php"
    $httpReady = $false
    for ($attempt = 0; $attempt -lt 45; $attempt++) {
        try {
            Invoke-WebRequest -Uri $managerUrl -UseBasicParsing -TimeoutSec 2 | Out-Null
            $httpReady = $true
            break
        } catch { Start-Sleep -Seconds 1 }
    }
    if ($httpReady) {
        try { Start-Process -FilePath $managerUrl }
        catch { Write-Warning "Tarayıcı otomatik açılamadı. Bu adresi kendiniz açın: $managerUrl" }
        Write-Host 'İlk yönetici hesabını oluşturduktan sonra install.php dosyasını silin ve masaüstündeki Evim kısayolunu kullanın.' -ForegroundColor Yellow
    } else {
        Write-Warning "Kurulum sayfası henüz yanıt vermiyor. Wamp simgesi yeşile dönünce bu adresi tarayıcıda açın: $managerUrl"
    }
    Read-Host 'Kurulum penceresini kapatmak için Enter'
    exit 0
} catch {
    Write-Host "`nKurulum tamamlanamadı: $($_.Exception.Message)" -ForegroundColor Red
    Write-Host 'Veritabanında DROP veya DELETE çalıştırılmadı. Sorunu düzelttikten sonra tekrar deneyebilirsiniz.' -ForegroundColor Yellow
    Read-Host 'Çıkmak için Enter'
    exit 1
}
