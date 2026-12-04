[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)] [string] $ApplicationPath,
    [Parameter(Mandatory = $true)] [string] $PublicHtmlPath
)

$ErrorActionPreference = 'Stop'
$app = (Resolve-Path -LiteralPath $ApplicationPath).Path.TrimEnd('\', '/')
$publicHtml = [IO.Path]::GetFullPath($PublicHtmlPath).TrimEnd('\', '/')
if (-not (Test-Path (Join-Path $app 'public/index.php')) -or -not (Test-Path (Join-Path $app 'vendor/autoload.php'))) {
    throw 'ApplicationPath must contain a prepared Laravel application and vendor directory.'
}
if (-not (Test-Path (Join-Path $app 'public/build/manifest.json'))) { throw 'Compiled Vite assets are required.' }
if ($publicHtml.StartsWith($app + [IO.Path]::DirectorySeparatorChar, [StringComparison]::OrdinalIgnoreCase) -or $publicHtml -eq $app) {
    throw 'public_html must be a separate directory from the application tree.'
}
if ($app.StartsWith($publicHtml + [IO.Path]::DirectorySeparatorChar, [StringComparison]::OrdinalIgnoreCase)) {
    throw 'The application tree must be outside public_html.'
}
if (Test-Path $publicHtml) {
    if ((Get-ChildItem -LiteralPath $publicHtml -Force | Measure-Object).Count -gt 0) {
        throw 'PublicHtmlPath must be an empty directory; existing files will not be overwritten.'
    }
}
else { New-Item -ItemType Directory -Path $publicHtml -Force | Out-Null }

foreach ($file in @('favicon.ico', 'robots.txt', '.htaccess')) {
    $source = Join-Path $app ("public/$file")
    if (Test-Path $source) { Copy-Item -LiteralPath $source -Destination (Join-Path $publicHtml $file) }
}
Copy-Item -LiteralPath (Join-Path $app 'public/build') -Destination (Join-Path $publicHtml 'build') -Recurse
$phpPath = (Join-Path $app 'public/index.php').Replace('\', '/')
$phpPath = $phpPath.Replace('\', '\\').Replace("'", "\'")
$entry = "<?php`n`ndeclare(strict_types=1);`n`nrequire '$phpPath';`n"
[IO.File]::WriteAllText((Join-Path $publicHtml 'index.php'), $entry, [Text.UTF8Encoding]::new($false))
$installerPath = (Join-Path $app 'public/install.php').Replace('\', '/')
$installerPath = $installerPath.Replace('\', '\\').Replace("'", "\'")
$installer = "<?php`n`ndeclare(strict_types=1);`n`nrequire '$installerPath';`n"
[IO.File]::WriteAllText((Join-Path $publicHtml 'install.php'), $installer, [Text.UTF8Encoding]::new($false))
Write-Output "Mode B public entry and assets prepared in: $publicHtml"
