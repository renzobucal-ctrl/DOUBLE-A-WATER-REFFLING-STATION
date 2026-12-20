$ErrorActionPreference = "Stop"

$projectRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$packageRoot = Join-Path $projectRoot ".deploy-package"
$zipPath = Join-Path $projectRoot "double-a-water-website.zip"

if (Test-Path $packageRoot) {
    Remove-Item $packageRoot -Recurse -Force
}
New-Item -ItemType Directory -Path $packageRoot | Out-Null

$excludeDirectories = @('.git', '.deploy-package', 'cloudflare', 'DATAmysql', 'small-rice-6479')
$excludeFiles = @('make-deployment.ps1', 'double-a-water-website.zip')

Get-ChildItem -LiteralPath $projectRoot -Force | ForEach-Object {
    $item = $_
    if ($item.PSIsContainer -and $excludeDirectories -contains $item.Name) {
        return
    }
    if (-not $item.PSIsContainer -and ($excludeFiles -contains $item.Name)) {
        return
    }

    if ($item.PSIsContainer) {
        Copy-Item -LiteralPath $item.FullName -Destination $packageRoot -Recurse -Force
    } else {
        Copy-Item -LiteralPath $item.FullName -Destination $packageRoot -Force
    }
}

if (Test-Path $zipPath) {
    Remove-Item $zipPath -Force
}
Compress-Archive -Path (Join-Path $packageRoot '*') -DestinationPath $zipPath -CompressionLevel Optimal

Remove-Item $packageRoot -Recurse -Force

Write-Host "Created package: $zipPath"
Write-Host "Upload this ZIP to cPanel public_html, then extract it."
