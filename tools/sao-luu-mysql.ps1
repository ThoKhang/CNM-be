# Run from a checkout with the development db service running.
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$folder = Join-Path $root 'backups'
$null = New-Item -ItemType Directory -Path $folder -Force
$name = 'shop-' + (Get-Date -Format 'yyyyMMdd-HHmmss-fff') + '.sql'
$file = Join-Path $folder $name
$temp = '/tmp/' + [guid]::NewGuid().ToString('N') + '.sql'
Push-Location $root
try {
    # Dump inside MySQL so Windows PowerShell cannot re-encode UTF-8 or binary data.
    docker compose exec -T db sh -ec 'umask 077; export MYSQL_PWD=$MYSQL_PASSWORD; mysqldump --single-transaction --quick --no-tablespaces --hex-blob --default-character-set=utf8mb4 --set-gtid-purged=OFF --skip-add-drop-table --skip-add-locks --skip-disable-keys --result-file=$1 -u$MYSQL_USER $MYSQL_DATABASE' sh $temp
    if ($LASTEXITCODE -ne 0) { throw 'mysqldump failed' }
    docker compose cp "db:$temp" "$file.part"
    if ($LASTEXITCODE -ne 0 -or (Get-Item -LiteralPath "$file.part").Length -eq 0) {
        throw 'Could not copy MySQL backup'
    }
    Move-Item -LiteralPath "$file.part" -Destination $file
    Write-Output $file
} finally {
    docker compose exec -T db rm -f $temp
    Pop-Location
}
