$ErrorActionPreference = "Stop"
$scriptRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$envFile = Join-Path $scriptRoot ".dev.vars"

$mysqlHost = Read-Host "Public MySQL host"
$mysqlPort = Read-Host "MySQL port (default 3306)"
$mysqlDatabase = Read-Host "Database name (default triple_a_water_iot)"
$mysqlUser = Read-Host "MySQL username"
$mysqlPassword = Read-Host "MySQL password" -AsSecureString
$adminUsername = Read-Host "Admin username (default Double AA)"
$jwtSecret = [Convert]::ToHexString([Security.Cryptography.RandomNumberGenerator]::GetBytes(32)).ToLowerInvariant()

$mysqlPort = if ([string]::IsNullOrWhiteSpace($mysqlPort)) { "3306" } else { $mysqlPort.Trim() }
$mysqlDatabase = if ([string]::IsNullOrWhiteSpace($mysqlDatabase)) { "triple_a_water_iot" } else { $mysqlDatabase.Trim() }
$adminUsername = if ([string]::IsNullOrWhiteSpace($adminUsername)) { "Double AA" } else { $adminUsername.Trim() }

$adminAuthFile = Join-Path $scriptRoot "..\TRIPLE_A_IOT\auth.php"
$adminPasswordHash = ""
if (Test-Path $adminAuthFile) {
    $authContent = Get-Content $adminAuthFile -Raw
    if ($authContent -match "\$2y\$[^\s']+") {
        $adminPasswordHash = $Matches[0]
    }
}

$password = [System.Net.NetworkCredential]::new("", $mysqlPassword).Password
$lines = @(
    "MYSQL_HOST=`"$($mysqlHost.Trim())`""
    "MYSQL_PORT=`"$mysqlPort`""
    "MYSQL_DATABASE=`"$mysqlDatabase`""
    "MYSQL_USER=`"$($mysqlUser.Trim())`""
    "MYSQL_PASSWORD=`"$password`""
    "JWT_SECRET=`"$jwtSecret`""
    "ADMIN_USERNAME=`"$adminUsername`""
)

if ($adminPasswordHash) {
    $lines += "ADMIN_PASSWORD_HASH=`"$adminPasswordHash`""
}

[System.IO.File]::WriteAllLines($envFile, $lines, [System.Text.UTF8Encoding]::new($false))
Write-Host "Created $envFile"
Write-Host "The file is ignored by Git. Do not share or commit it."
