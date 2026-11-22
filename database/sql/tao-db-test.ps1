# Tạo (hoặc dựng lại) DB riêng cho test: quan_ly_san_cau_long_test
# Nạp từ file schema chính, đổi tên DB để KHÔNG đụng vào DB dev.
# Chạy:  powershell -File database/sql/tao-db-test.ps1
$ErrorActionPreference = 'Stop'
$mysql = 'C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe'
$goc   = Join-Path $PSScriptRoot '..\QuanLyDatSanCauLong_FINAL_MySQL.sql'
$tam   = Join-Path $env:TEMP 'schema_test.sql'

# Đổi tên DB (file gốc có DROP DATABASE quan_ly_san_cau_long, rất nguy hiểm nếu chạy nguyên)
(Get-Content $goc -Raw -Encoding UTF8) -replace 'quan_ly_san_cau_long', 'quan_ly_san_cau_long_test' |
    Set-Content $tam -Encoding UTF8 -NoNewline

# cmd /c để dùng toán tử '<' (PowerShell 5.1 không có)
cmd /c "`"$mysql`" -uroot --default-character-set=utf8mb4 < `"$tam`""
if ($LASTEXITCODE -ne 0) { throw 'Nạp schema test thất bại' }
Remove-Item $tam
Write-Host 'Đã tạo DB quan_ly_san_cau_long_test'
