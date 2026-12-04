[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)] [string] $Archive,
    [string] $DisposableDatabase = 'touba_phase2_test'
)

$ErrorActionPreference = 'Stop'
if ($DisposableDatabase -ne 'touba_phase2_test') {
    throw 'The installer verification is restricted to the configured disposable MySQL test database.'
}
$repo = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$archivePath = (Resolve-Path -LiteralPath $Archive).Path
$testEnvPath = Join-Path $repo '.env.testing'
if (-not (Test-Path -LiteralPath $testEnvPath)) { throw 'A local MySQL testing configuration is required.' }
$settings = @{}
foreach ($line in (Get-Content -Encoding utf8 -LiteralPath $testEnvPath)) {
    if ($line -match '^DB_(HOST|PORT|DATABASE|USERNAME|PASSWORD)=(.*)$') {
        $settings[$Matches[1]] = $Matches[2].Trim().Trim('"').Trim("'")
    }
}
if ($settings['DATABASE'] -ne $DisposableDatabase -or -not $settings['HOST'] -or -not $settings['USERNAME']) {
    throw 'Testing database configuration is not the expected disposable local database.'
}

Add-Type -AssemblyName System.IO.Compression.FileSystem
$tempRoot = Join-Path ([IO.Path]::GetTempPath()) ('touba-installer-check-' + [guid]::NewGuid().ToString('N'))
$oldPath = $env:PATH
$oldEnvironment = $env:APP_ENV
$server = $null
try {
    New-Item -ItemType Directory -Path $tempRoot -Force | Out-Null
    [IO.Compression.ZipFile]::ExtractToDirectory($archivePath, $tempRoot)
    $applicationRoot = $tempRoot
    foreach ($directory in @('storage/app/private', 'storage/framework', 'storage/logs', 'bootstrap/cache')) {
        New-Item -ItemType Directory -Path (Join-Path $applicationRoot $directory) -Force | Out-Null
    }
    if (Test-Path (Join-Path $applicationRoot '.env')) { throw 'Extracted release unexpectedly contains .env.' }
    if (Test-Path (Join-Path $applicationRoot 'storage/framework/installed.lock')) { throw 'Extracted release unexpectedly contains an installation lock.' }

    $tokenBytes = New-Object byte[] 32
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    $rng.GetBytes($tokenBytes)
    $token = [BitConverter]::ToString($tokenBytes).Replace('-', '').ToLowerInvariant()
    $rng.Dispose()
    [IO.File]::WriteAllText((Join-Path $applicationRoot 'storage/framework/install-token'), $token, [Text.UTF8Encoding]::new($false))

    $php = (Get-Command php -ErrorAction Stop).Source
    $env:APP_ENV = 'testing'
    $env:PATH = (Split-Path $php) + ';' + (Join-Path $env:SystemRoot 'System32')
    if (Get-Command composer -ErrorAction SilentlyContinue) { throw 'Composer unexpectedly remains on the installer test PATH.' }
    if (Get-Command node -ErrorAction SilentlyContinue) { throw 'Node unexpectedly remains on the installer test PATH.' }
    $port = Get-Random -Minimum 26000 -Maximum 30000
    $stdoutLog = Join-Path $tempRoot 'installer-server.stdout.log'
    $stderrLog = Join-Path $tempRoot 'installer-server.stderr.log'
    $server = Start-Process -FilePath $php -ArgumentList @('-S', "127.0.0.1:$port", '-t', (Join-Path $applicationRoot 'public')) -WorkingDirectory $applicationRoot -WindowStyle Hidden -PassThru -RedirectStandardOutput $stdoutLog -RedirectStandardError $stderrLog
    $base = "http://127.0.0.1:$port"
    $browser = [Microsoft.PowerShell.Commands.WebRequestSession]::new()
    $recoveryBrowser = [Microsoft.PowerShell.Commands.WebRequestSession]::new()
    $page = $null
    for ($attempt = 0; $attempt -lt 40; $attempt++) {
        Start-Sleep -Milliseconds 250
        try { $page = Invoke-WebRequest -Uri "$base/install.php" -UseBasicParsing -TimeoutSec 2 -WebSession $browser; break } catch {}
    }
    if (-not $page -or $page.StatusCode -ne 200 -or $page.Content -notmatch 'name="token"') { throw 'The standalone installer did not start from the extracted archive.' }

    function Get-Csrf([string] $html) {
        $match = [regex]::Match($html, 'name="csrf" value="([a-f0-9]{64})"')
        if (-not $match.Success) { throw 'Installer did not render a CSRF value.' }
        return $match.Groups[1].Value
    }
    function Submit-InstallerForm([string] $html, [hashtable] $fields, [Microsoft.PowerShell.Commands.WebRequestSession] $session) {
        $fields['csrf'] = Get-Csrf $html
        return Invoke-WebRequest -Uri "$base/install.php" -Method Post -UseBasicParsing -TimeoutSec 30 -WebSession $session -Body $fields
    }

    $page = Submit-InstallerForm $page.Content @{ action = 'authorize'; token = ('0' * 64) } $browser
    if ($page.Content -notmatch 'توکن نصب معتبر نیست') { throw 'The installer did not reject an invalid token.' }
    $page = Submit-InstallerForm $page.Content @{ action = 'authorize'; token = $token } $browser
    if ($page.Content -notmatch 'پیش‌نیازهای میزبانی') { throw 'The verified installation token did not open hosting checks.' }
    if ($page.Content -match 'class="bad"') { throw 'This PHP host is missing a required extension or writable directory.' }
    $page = Submit-InstallerForm $page.Content @{ action = 'next' } $browser
    $page = Submit-InstallerForm $page.Content @{ action = 'layout' } $browser

    # A second browser cannot take over an active installation session.
    $other = Invoke-WebRequest -Uri "$base/install.php" -UseBasicParsing -TimeoutSec 5 -WebSession $recoveryBrowser
    $other = Submit-InstallerForm $other.Content @{ action = 'authorize'; token = $token } $recoveryBrowser
    if ($other.Content -notmatch 'نصب دیگری فعال است') { throw 'Concurrent installer authorization was not rejected.' }

    $invalidDb = @{
        action = 'database'; host = $settings['HOST']; port = $settings['PORT']; database = $settings['DATABASE']
        username = $settings['USERNAME']; password = 'invalid-installer-test-password'
    }
    $invalidDbPage = Submit-InstallerForm $page.Content $invalidDb $browser
    if ($invalidDbPage.Content -notmatch 'مرحلهٔ نصب کامل نشد') { throw 'Invalid MySQL credentials were not handled with a redacted error.' }

    $validDb = @{
        action = 'database'; host = $settings['HOST']; port = $settings['PORT']; database = $settings['DATABASE']
        username = $settings['USERNAME']; password = $settings['PASSWORD']
    }
    $page = Submit-InstallerForm $page.Content $validDb $browser
    if ($page.Content -notmatch 'تنظیمات وب‌سایت') { throw 'Valid MySQL credentials did not pass the database step.' }
    $page = Submit-InstallerForm $page.Content @{ action = 'settings'; app_name = 'Touba Installer Integration'; app_url = 'https://touba.example.test' } $browser
    $adminPassword = [Convert]::ToBase64String($tokenBytes)
    $page = Submit-InstallerForm $page.Content @{ action = 'administrator'; name = 'Test Initial Admin'; phone = '09125550123'; password = $adminPassword; password_confirmation = $adminPassword } $browser

    # Simulate interruption and resume with the same private token from another browser.
    $statePath = Join-Path $applicationRoot 'storage/framework/installation-state.json'
    $state = Get-Content -Raw -Encoding utf8 -LiteralPath $statePath | ConvertFrom-Json
    $state.updated_at = [DateTimeOffset]::UtcNow.ToUnixTimeSeconds() - 1801
    [IO.File]::WriteAllText($statePath, ($state | ConvertTo-Json -Compress), [Text.UTF8Encoding]::new($false))
    $page = Submit-InstallerForm $other.Content @{ action = 'authorize'; token = $token } $recoveryBrowser
    if ($page.Content -notmatch 'کلید رمزنگاری') { throw 'An interrupted setup could not be resumed after the stale lock window.' }
    $browser = $recoveryBrowser

    $page = Submit-InstallerForm $page.Content @{ action = 'key' } $browser
    $page = Submit-InstallerForm $page.Content @{ action = 'migrate' } $browser
    if ($page.Content -notmatch 'نقش‌ها و مدیر اولیه') { throw 'Non-destructive migrations did not finish in the isolated MySQL database.' }
    # A second ordinary migrate call is safe and must leave the schema intact.
    $page = Submit-InstallerForm $page.Content @{ action = 'migrate' } $browser
    if ($page.Content -notmatch 'نقش‌ها و مدیر اولیه') { throw 'Migration retry was not repeatable.' }
    $page = Submit-InstallerForm $page.Content @{ action = 'seed' } $browser
    $page = Submit-InstallerForm $page.Content @{ action = 'production' } $browser
    $page = Submit-InstallerForm $page.Content @{ action = 'verify' } $browser
    if ($page.Content -notmatch 'قفل نصب') { throw 'Installation verification did not pass.' }
    $page = Submit-InstallerForm $page.Content @{ action = 'finish' } $browser

    if (-not (Test-Path (Join-Path $applicationRoot 'storage/framework/installed.lock'))) { throw 'Installer did not write the permanent installation lock.' }
    if (Test-Path (Join-Path $applicationRoot 'storage/framework/install-token')) { throw 'Installer did not remove the consumed token.' }
    if (-not (Test-Path (Join-Path $applicationRoot '.env'))) { throw 'Installer did not create its private production configuration.' }
    $envContents = Get-Content -Raw -Encoding utf8 -LiteralPath (Join-Path $applicationRoot '.env')
    if ($envContents -match 'TOUBA_INSTALL_TOKEN_SHA256|TOUBA_INSTALL_PENDING|APP_DEBUG="true"|DB_PASSWORD=""') { throw 'Temporary installer metadata or insecure config remains in .env.' }

    $repeat = Invoke-WebRequest -Uri "$base/install.php" -UseBasicParsing -TimeoutSec 5 -WebSession $browser -MaximumRedirection 0
    if ($repeat.StatusCode -ne 410) { throw 'Repeated installation was not permanently rejected.' }
    Write-Output 'Extracted ZIP installer passed token, CSRF, invalid DB, concurrency, recovery, migration retry, provisioning, verification and permanent-lock checks against disposable MySQL.'
}
finally {
    if ($server) { Stop-Process -Id $server.Id -Force -ErrorAction SilentlyContinue }
    $env:PATH = $oldPath
    $env:APP_ENV = $oldEnvironment
    $resolvedTemp = [IO.Path]::GetFullPath($tempRoot)
    $tempParent = [IO.Path]::GetFullPath([IO.Path]::GetTempPath()).TrimEnd('\') + '\'
    if ($resolvedTemp.StartsWith($tempParent, [StringComparison]::OrdinalIgnoreCase) -and (Split-Path $resolvedTemp -Leaf).StartsWith('touba-installer-check-')) {
        Remove-Item -LiteralPath $resolvedTemp -Recurse -Force -ErrorAction SilentlyContinue
    }
}
