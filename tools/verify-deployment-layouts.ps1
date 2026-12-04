[CmdletBinding()]
param()

$ErrorActionPreference = 'Stop'
$app = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
if (-not (Test-Path (Join-Path $app 'public/build/manifest.json'))) { throw 'Build frontend assets before this verification.' }
$tempRoot = Join-Path ([IO.Path]::GetTempPath()) ('touba-layout-check-' + [guid]::NewGuid().ToString('N'))
$modeB = Join-Path $tempRoot 'public_html'
$portA = Get-Random -Minimum 18000 -Maximum 22000
$portB = $portA + 1
$oldEnvironment = $env:APP_ENV
$env:APP_ENV = 'testing'
$servers = [Collections.Generic.List[Diagnostics.Process]]::new()

try {
    New-Item -ItemType Directory -Path $tempRoot -Force | Out-Null
    & (Join-Path $PSScriptRoot 'prepare-mode-b.ps1') -ApplicationPath $app -PublicHtmlPath $modeB
    $php = (Get-Command php -ErrorAction Stop).Source
    $modes = @(
        @{ Name = 'A'; Root = (Join-Path $app 'public'); Port = $portA },
        @{ Name = 'B'; Root = $modeB; Port = $portB }
    )
    foreach ($mode in $modes) {
        $stdoutLog = Join-Path $tempRoot ("mode-$($mode.Name).stdout.log")
        $stderrLog = Join-Path $tempRoot ("mode-$($mode.Name).stderr.log")
        $server = Start-Process -FilePath $php -ArgumentList @('-S', "127.0.0.1:$($mode.Port)", '-t', $mode.Root) -WorkingDirectory $app -WindowStyle Hidden -PassThru -RedirectStandardOutput $stdoutLog -RedirectStandardError $stderrLog
        $servers.Add($server)
        $base = "http://127.0.0.1:$($mode.Port)"
        $homeResponse = $null
        for ($attempt = 0; $attempt -lt 30; $attempt++) {
            Start-Sleep -Milliseconds 250
            try { $homeResponse = Invoke-WebRequest -Uri "$base/" -UseBasicParsing -TimeoutSec 2; break } catch {}
        }
        if ($null -eq $homeResponse -or $homeResponse.StatusCode -ne 200) { throw "Mode $($mode.Name) homepage did not return HTTP 200." }
        if ($homeResponse.Content -notmatch '<html lang="fa" dir="rtl">') { throw "Mode $($mode.Name) did not render the Persian RTL document." }
        $asset = [regex]::Match($homeResponse.Content, '/build/assets/app-[^" ]+\.css')
        if (-not $asset.Success) { throw "Mode $($mode.Name) did not reference the built local stylesheet." }
        $assetResponse = Invoke-WebRequest -Uri ($base + $asset.Value) -UseBasicParsing -TimeoutSec 5
        if ($assetResponse.StatusCode -ne 200) { throw "Mode $($mode.Name) stylesheet did not return HTTP 200." }
        $installerResponse = Invoke-WebRequest -Uri "$base/install.php" -UseBasicParsing -TimeoutSec 5
        if ($installerResponse.StatusCode -ne 200 -or $installerResponse.Content -notmatch 'name="token"') {
            throw "Mode $($mode.Name) did not serve the standalone installer."
        }
        foreach ($path in @('/.env', '/vendor/autoload.php', '/storage/logs/laravel.log')) {
            try {
                $response = Invoke-WebRequest -Uri ($base + $path) -UseBasicParsing -TimeoutSec 3
                throw "Mode $($mode.Name) exposed private path $path with HTTP $($response.StatusCode)."
            }
            catch [System.Net.WebException] {
                if ($_.Exception.Response -and [int]$_.Exception.Response.StatusCode -lt 400) { throw "Mode $($mode.Name) exposed private path $path." }
            }
        }
        Write-Output "Mode $($mode.Name): HTTP 200 page and asset; private path probes rejected."
    }
}
finally {
    foreach ($server in $servers) { Stop-Process -Id $server.Id -Force -ErrorAction SilentlyContinue }
    $env:APP_ENV = $oldEnvironment
    $resolvedTemp = [IO.Path]::GetFullPath($tempRoot)
    $tempParent = [IO.Path]::GetFullPath([IO.Path]::GetTempPath()).TrimEnd('\') + '\'
    if ($resolvedTemp.StartsWith($tempParent, [StringComparison]::OrdinalIgnoreCase) -and (Split-Path $resolvedTemp -Leaf).StartsWith('touba-layout-check-')) {
        Remove-Item -LiteralPath $resolvedTemp -Recurse -Force -ErrorAction SilentlyContinue
    }
}
