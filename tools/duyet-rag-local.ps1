# Chỉ chạy với Docker development trên máy của người duyệt.
[CmdletBinding()]
param(
    [string[]]$MaNguon = @(),
    [string]$XacNhan,
    [PSCredential]$TaiKhoan
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$base = 'http://127.0.0.1:8080'
$previousEncoding = [Console]::OutputEncoding
Push-Location $root
try {
    [Console]::OutputEncoding = [System.Text.UTF8Encoding]::new()
    $environment = docker compose exec -T api php artisan env --no-ansi
    if ($LASTEXITCODE -ne 0 -or ($environment -join '') -notmatch '\[local\]') {
        throw 'Cần API Docker ở môi trường local.'
    }
    $binding = docker compose port api 80
    if ($LASTEXITCODE -ne 0 -or $binding -ne '127.0.0.1:8080') {
        throw 'Chỉ hỗ trợ API local tại 127.0.0.1 cổng 8080.'
    }
    $raw = docker compose exec -T api php artisan rag:audit --review --json
    if ($LASTEXITCODE -ne 0) { throw 'Kiểm tra lỗi bằng rag:audit --review trước khi duyệt.' }
    $audit = ($raw -join '') | ConvertFrom-Json
    foreach ($warning in $audit.canh_bao) { Write-Warning $warning }
    $rows = @($audit.nguon | Where-Object {
        $_.trang_thai -eq 'ban_nhap' -and $_.ra_soat.ket_luan -eq 'de_nghi_duyet' -and
        ($MaNguon.Count -eq 0 -or $MaNguon -ccontains $_.ma_nguon)
    } | Sort-Object ma_nguon)
    if ($MaNguon.Count -and $rows.Count -ne $MaNguon.Count) {
        throw 'Có mã sai, trùng, đã duyệt hoặc chưa đủ căn cứ. Đợt này chưa được gửi.'
    }
    if (!$rows.Count) {
        Write-Host 'Không còn bản nháp được đề nghị duyệt. Kiểm tra lại bằng rag:audit --released.'
        return
    }
    if ($rows.Count -gt 150) { throw 'Hãy chọn tối đa 150 mã mỗi đợt bằng -MaNguon.' }
    $rows | Format-Table ma_nguon, phien_ban, tieu_de, @{Label='han_nguon_utc'; Expression={$_.het_hieu_luc}},
        @{Label='han_ky_thuat_utc'; Expression={$_.ra_soat.doi_chieu_ky_thuat.het_hieu_luc}} -Wrap | Out-Host
    $items = @(foreach ($row in $rows) {
        [ordered]@{
            id = [string]$row.id
            ma_nguon = $row.ma_nguon
            phien_ban = [int]$row.phien_ban
            dau_noi_dung = $row.dau_noi_dung
            dau_ra_soat = $row.ra_soat.dau_ra_soat
        }
    })
    $body = @{ nguon = $items } | ConvertTo-Json -Depth 4 -Compress
    $bytes = [System.Text.Encoding]::UTF8.GetBytes($body)
    $sha = [System.Security.Cryptography.SHA256]::Create()
    try {
        $fingerprint = [BitConverter]::ToString($sha.ComputeHash($bytes)).Replace('-', '').ToLowerInvariant()
    } finally { $sha.Dispose() }
    if (!$XacNhan) {
        Write-Host "Chỉ xem trước $($rows.Count) nguồn. Đối chiếu nội dung từng mã trước khi xác nhận."
        Write-Output $fingerprint
        return
    }
    if ($fingerprint -cne $XacNhan) { throw 'Danh sách hoặc phiên bản đã đổi. Hãy xem lại trước khi duyệt.' }
    if (!$TaiKhoan) { $TaiKhoan = Get-Credential -Message 'Đăng nhập quản trị viên shop local' }
    if (!$TaiKhoan) { throw 'Đã hủy đăng nhập.' }

    $session = New-Object Microsoft.PowerShell.Commands.WebRequestSession
    $options = @{
        WebSession = $session
        Headers = @{ Origin = 'http://localhost:5173'; Accept = 'application/json' }
        MaximumRedirection = 0
        TimeoutSec = 90
        UseBasicParsing = $true
    }
    function Invoke-LocalRagPost([string]$Path, [byte[]]$Data) {
        $token = $session.Cookies.GetCookies([uri]$base)['XSRF-TOKEN']
        if (!$token) { throw 'Phiên local thiếu cookie CSRF.' }
        $options.Headers['X-XSRF-TOKEN'] = [uri]::UnescapeDataString($token.Value)
        Invoke-RestMethod @options -Uri "$base/api/v1/$Path" -Method Post -ContentType 'application/json' -Body $Data
    }
    $null = Invoke-RestMethod @options -Uri "$base/sanctum/csrf-cookie"
    $login = @{ dinh_danh = $TaiKhoan.UserName; mat_khau = $TaiKhoan.GetNetworkCredential().Password } | ConvertTo-Json -Compress
    $user = Invoke-LocalRagPost 'auth/login' ([System.Text.Encoding]::UTF8.GetBytes($login))
    try {
        if ($user.data.vai_tro -ne 'admin') { throw 'Tài khoản không có quyền duyệt.' }
        $receipt = Invoke-LocalRagPost 'admin/knowledge/release' $bytes
        if ($receipt.data.Count -ne $items.Count) { throw 'Kiểm tra lại kết quả bằng rag:audit --released.' }
        Write-Host "Đã duyệt $($receipt.data.Count) nguồn trên máy này."
        $receipt.data | Format-Table ma_nguon, phien_ban, id | Out-Host
    } finally {
        $null = Invoke-LocalRagPost 'auth/logout' ([System.Text.Encoding]::UTF8.GetBytes('{}'))
    }
} finally {
    [Console]::OutputEncoding = $previousEncoding
    Pop-Location
}
