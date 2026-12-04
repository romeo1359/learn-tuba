[CmdletBinding()]
param([Parameter(Mandatory = $true)] [string] $Archive)

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression.FileSystem
$archivePath = (Resolve-Path -LiteralPath $Archive).Path
$hashPath = $archivePath + '.sha256'
$expectedHash = ((Get-Content -LiteralPath $hashPath -Raw).Trim() -split '\s+')[0].ToLowerInvariant()
$actualHash = (Get-FileHash -LiteralPath $archivePath -Algorithm SHA256).Hash.ToLowerInvariant()
if ($actualHash -ne $expectedHash) { throw 'Release checksum does not match.' }

$zip = [IO.Compression.ZipFile]::OpenRead($archivePath)
try {
    $files = @($zip.Entries | Where-Object { -not $_.FullName.EndsWith('/') } | ForEach-Object { $_.FullName.Replace('\', '/') })
    foreach ($required in @('vendor/autoload.php', 'public/build/manifest.json', 'public/install.php', '.env.example', 'RELEASE-MANIFEST.json')) {
        if ($required -notin $files) { throw "Release is missing required path: $required" }
    }
    foreach ($forbidden in @('node_modules/', 'tests/', '.git/', 'phpunit.xml', 'package.json', 'package-lock.json')) {
        $prefix = $forbidden.EndsWith('/')
        if ($files | Where-Object { if ($prefix) { $_.StartsWith($forbidden, [StringComparison]::OrdinalIgnoreCase) } else { $_ -eq $forbidden } }) {
            throw "Release contains development or secret path: $forbidden"
        }
    }
    if ($files -contains '.env') { throw 'Release contains an environment secret file.' }
    if ($files | Where-Object { $_ -match '(^|/)([^/]+\.(sql|sqlite|pem|key|crt)|\.env\.(?!example$)[^/]+)$' }) {
        throw 'Release contains a local database, key, or environment file.'
    }
}
finally { $zip.Dispose() }

$tempRoot = Join-Path ([IO.Path]::GetTempPath()) ('touba-release-check-' + [guid]::NewGuid().ToString('N'))
$oldPath = $env:PATH
$oldEnvironment = $env:APP_ENV
$server = $null
try {
    New-Item -ItemType Directory -Path $tempRoot -Force | Out-Null
    [IO.Compression.ZipFile]::ExtractToDirectory($archivePath, $tempRoot)
    if (-not (Test-Path (Join-Path $PSScriptRoot '..\.env.testing'))) { throw 'A real MySQL test environment is required for the release smoke test.' }
    Copy-Item (Join-Path $PSScriptRoot '..\.env.testing') (Join-Path $tempRoot '.env.testing')
    $env:APP_ENV = 'testing'
    $php = (Get-Command php -ErrorAction Stop).Source
    $env:PATH = (Split-Path $php) + ';' + (Join-Path $env:SystemRoot 'System32')
    if (Get-Command composer -ErrorAction SilentlyContinue) { throw 'Composer unexpectedly remains on the smoke-test PATH.' }
    if (Get-Command node -ErrorAction SilentlyContinue) { throw 'Node unexpectedly remains on the smoke-test PATH.' }
    $port = Get-Random -Minimum 22000 -Maximum 26000
    $stdoutLog = Join-Path $tempRoot 'php-server.stdout.log'
    $stderrLog = Join-Path $tempRoot 'php-server.stderr.log'
    $server = Start-Process -FilePath $php -ArgumentList @('-S', "127.0.0.1:$port", '-t', (Join-Path $tempRoot 'public')) -WorkingDirectory $tempRoot -WindowStyle Hidden -PassThru -RedirectStandardOutput $stdoutLog -RedirectStandardError $stderrLog
    $base = "http://127.0.0.1:$port"
    $webSession = [Microsoft.PowerShell.Commands.WebRequestSession]::new()
    $installerResponse = $null
    for ($attempt = 0; $attempt -lt 40; $attempt++) {
        Start-Sleep -Milliseconds 250
        try { $installerResponse = Invoke-WebRequest -Uri "$base/install.php" -UseBasicParsing -TimeoutSec 2 -WebSession $webSession; break } catch {}
    }
    if ($null -eq $installerResponse -or $installerResponse.StatusCode -ne 200 -or $installerResponse.Content -notmatch 'name="token"') {
        throw 'Extracted release did not serve the standalone Persian installer.'
    }
    $csrf = [regex]::Match($installerResponse.Content, 'name="csrf" value="([a-f0-9]{64})"').Groups[1].Value
    if (-not $csrf) { throw 'Installer bootstrap session did not issue a CSRF token.' }
    $invalidTokenResponse = Invoke-WebRequest -Uri "$base/install.php" -Method Post -UseBasicParsing -TimeoutSec 5 -WebSession $webSession -Body @{ csrf = $csrf; action = 'authorize'; token = ('0' * 64) }
    if ($invalidTokenResponse.Content -notmatch 'توکن نصب معتبر نیست') { throw 'Installer accepted or failed to reject an invalid token.' }
    $response = $null
    for ($attempt = 0; $attempt -lt 40; $attempt++) {
        Start-Sleep -Milliseconds 250
        try { $response = Invoke-WebRequest -Uri "$base/" -UseBasicParsing -TimeoutSec 2; break } catch {}
    }
    if ($null -eq $response -or $response.StatusCode -ne 200) { throw 'Extracted release did not boot and render over HTTP without Composer or Node.' }
    if ($response.Content -notmatch '<html lang="fa" dir="rtl">') { throw 'Extracted release did not render the Persian RTL page.' }
    foreach ($path in @('/.env', '/vendor/autoload.php', '/storage/logs/laravel.log')) {
        try {
            $probe = Invoke-WebRequest -Uri ($base + $path) -UseBasicParsing -TimeoutSec 3
            throw "Extracted release exposed private path $path with HTTP $($probe.StatusCode)."
        }
        catch [System.Net.WebException] {
            if ($_.Exception.Response -and [int]$_.Exception.Response.StatusCode -lt 400) { throw "Extracted release exposed private path $path." }
        }
    }
    Write-Output "Release checksum verified: $actualHash"
    Write-Output 'Extracted release serves the standalone installer, rejects an invalid install token, and boots the application with PHP only on PATH.'
}
finally {
    if ($server) { Stop-Process -Id $server.Id -Force -ErrorAction SilentlyContinue }
    $env:PATH = $oldPath
    $env:APP_ENV = $oldEnvironment
    $resolvedTemp = [IO.Path]::GetFullPath($tempRoot)
    $tempParent = [IO.Path]::GetFullPath([IO.Path]::GetTempPath()).TrimEnd('\') + '\'
    if ($resolvedTemp.StartsWith($tempParent, [StringComparison]::OrdinalIgnoreCase) -and (Split-Path $resolvedTemp -Leaf).StartsWith('touba-release-check-')) {
        Remove-Item -LiteralPath $resolvedTemp -Recurse -Force -ErrorAction SilentlyContinue
    }
}
