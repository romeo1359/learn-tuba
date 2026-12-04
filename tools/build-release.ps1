[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)]
    [ValidatePattern('^[0-9A-Za-z][0-9A-Za-z._-]{0,63}$')]
    [string] $Version,
    [string] $OutputDirectory = 'releases'
)

$ErrorActionPreference = 'Stop'
$repo = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$destination = [IO.Path]::GetFullPath((Join-Path $repo $OutputDirectory))
if (-not $destination.StartsWith($repo + [IO.Path]::DirectorySeparatorChar, [StringComparison]::OrdinalIgnoreCase)) {
    throw 'OutputDirectory must resolve inside the repository.'
}
if (-not (Test-Path (Join-Path $repo 'composer.lock'))) { throw 'composer.lock is required.' }
if (-not (Test-Path (Join-Path $repo 'public/build/manifest.json'))) {
    throw 'Compiled frontend assets are missing; refusing to create an incomplete release.'
}

$php = Get-Command php -ErrorAction Stop
$composer = Get-Command composer -ErrorAction Stop
$tempRoot = Join-Path ([IO.Path]::GetTempPath()) ('touba-release-' + [guid]::NewGuid().ToString('N'))
$stage = Join-Path $tempRoot 'app'
New-Item -ItemType Directory -Path $stage -Force | Out-Null
New-Item -ItemType Directory -Path $destination -Force | Out-Null

try {
    $excludedDirs = @('.git', 'vendor', 'node_modules', '.laravel-staging', 'tests', '.phpunit.cache', 'releases', 'storage', 'bootstrap/cache', 'tools', 'skill')
    $excludedFiles = @('.env*', 'auth.json', '*.log', '*.sql', '*.sqlite*', '*.pem', '*.key', '*.crt', '.phpunit.result.cache', 'phpunit.xml', 'package.json', 'package-lock.json', 'vite.config.js', '.editorconfig', '.gitattributes')
    $robocopyArgs = @($repo, $stage, '/E', '/XD') + $excludedDirs + @('/XF') + $excludedFiles + @('/NFL', '/NDL', '/NJH', '/NJS', '/NP')
    & robocopy @robocopyArgs | Out-Null
    if ($LASTEXITCODE -ge 8) { throw "Source staging failed (robocopy exit $LASTEXITCODE)." }
    Copy-Item (Join-Path $repo '.env.example') (Join-Path $stage '.env.example')
    # Robocopy can materialize excluded directory skeletons; remove any runtime files
    # copied from a workspace and recreate only empty, required writable directories.
    $stagedStorage = [IO.Path]::GetFullPath((Join-Path $stage 'storage'))
    if ($stagedStorage.StartsWith([IO.Path]::GetFullPath($stage) + [IO.Path]::DirectorySeparatorChar, [StringComparison]::OrdinalIgnoreCase) -and (Test-Path $stagedStorage)) {
        Remove-Item -LiteralPath $stagedStorage -Recurse -Force
    }
    foreach ($directory in @('bootstrap/cache', 'storage/app/private', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/testing', 'storage/framework/views', 'storage/logs')) {
        New-Item -ItemType Directory -Path (Join-Path $stage $directory) -Force | Out-Null
    }
    # Never carry a cached package manifest from the developer install into a --no-dev release.
    Get-ChildItem -LiteralPath (Join-Path $stage 'bootstrap/cache') -File | Where-Object { $_.Name -ne '.gitignore' } | Remove-Item -Force

    Push-Location $stage
    try {
        & $composer.Source install --no-dev --prefer-dist --optimize-autoloader --no-interaction
        if ($LASTEXITCODE -ne 0) { throw "Production Composer install failed (exit $LASTEXITCODE)." }
        & $composer.Source check-platform-reqs --no-dev
        if ($LASTEXITCODE -ne 0) { throw "Production platform requirements failed (exit $LASTEXITCODE)." }
        $vendorBin = [IO.Path]::GetFullPath((Join-Path $stage 'vendor/bin'))
        if ($vendorBin.StartsWith([IO.Path]::GetFullPath((Join-Path $stage 'vendor')) + [IO.Path]::DirectorySeparatorChar, [StringComparison]::OrdinalIgnoreCase) -and (Test-Path $vendorBin)) {
            Remove-Item -LiteralPath $vendorBin -Recurse -Force
        }
    }
    finally { Pop-Location }

    $manifest = [ordered]@{
        version = $Version
        built_at_utc = [DateTime]::UtcNow.ToString('o')
        source_commit = (& git -C $repo rev-parse HEAD 2>$null)
        php = (& $php.Source -r 'echo PHP_VERSION;')
        composer_lock_sha256 = (Get-FileHash (Join-Path $stage 'composer.lock') -Algorithm SHA256).Hash.ToLowerInvariant()
    }
    $manifestJson = $manifest | ConvertTo-Json
    [IO.File]::WriteAllText((Join-Path $stage 'RELEASE-MANIFEST.json'), $manifestJson, [Text.UTF8Encoding]::new($false))

    $zip = Join-Path $destination ("touba-$Version.zip")
    if (Test-Path $zip) { throw "Refusing to overwrite existing release: $zip" }
    Compress-Archive -Path (Join-Path $stage '*') -DestinationPath $zip -CompressionLevel Optimal
    $hash = (Get-FileHash $zip -Algorithm SHA256).Hash.ToLowerInvariant()
    Set-Content -Encoding ascii -Path ($zip + '.sha256') -Value "$hash  $(Split-Path $zip -Leaf)"
    Write-Output "Release: $zip"
    Write-Output "SHA-256: $hash"
}
finally {
    if (Test-Path $tempRoot) { Remove-Item -LiteralPath $tempRoot -Recurse -Force }
}
