# Menjalankan demo daring lewat Cloudflare Quick Tunnel.
# Syarat: PHP tersedia di PATH, MySQL lokal berisi data demo, dan cloudflared.exe
# (unduh dari https://github.com/cloudflare/cloudflared/releases).
#
# Pemakaian:  .\demo-online.ps1
# Hentikan dengan Ctrl+C. Komputer harus tetap menyala selama demo berlangsung.

param([int]$Port = 8000)

$ErrorActionPreference = 'Stop'

$cloudflared = $env:CLOUDFLARED_PATH
if (-not $cloudflared -or -not (Test-Path $cloudflared)) {
    $local = Join-Path (Split-Path $PSScriptRoot -Parent) 'tools\cloudflared.exe'
    if (Test-Path $local) { $cloudflared = $local }
}
if (-not $cloudflared) {
    $command = Get-Command cloudflared -ErrorAction SilentlyContinue
    if ($command) { $cloudflared = $command.Source }
}
if (-not $cloudflared) {
    throw 'cloudflared tidak ditemukan. Unduh cloudflared.exe atau set CLOUDFLARED_PATH.'
}

if (Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue) {
    throw "Port $Port sudah dipakai. Hentikan proses lain atau jalankan skrip dengan -Port lain."
}

# Cookie aman untuk HTTPS; Laravel mempercayai proxy tunnel lewat bootstrap/app.php.
$env:SESSION_SECURE_COOKIE = 'true'

Write-Host "Menjalankan Laravel di http://127.0.0.1:$Port ..." -ForegroundColor Green
$server = Start-Process php -ArgumentList @('artisan', 'serve', "--host=0.0.0.0", "--port=$Port") `
    -WorkingDirectory $PSScriptRoot -PassThru -NoNewWindow

try {
    Start-Sleep -Seconds 2
    Write-Host 'Membuat URL publik Cloudflare. Salin alamat https://*.trycloudflare.com yang muncul.' -ForegroundColor Cyan
    & $cloudflared tunnel --url "http://127.0.0.1:$Port" --no-autoupdate
}
finally {
    if ($server -and -not $server.HasExited) { Stop-Process -Id $server.Id -Force }
}
