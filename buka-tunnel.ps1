# ==========================================================================
#  Dimsy - bagikan ke teman lewat link internet (Cloudflare Tunnel).
#  Cara pakai: klik dua kali  buka-tunnel.bat
#
#  - Menyalakan Dimsy dulu (jalankan.ps1) kalau web belum menyala
#  - Membuat link https://....trycloudflare.com dan menyalinnya ke clipboard
#  - Teman membuka link itu lalu memasukkan password (DIMSY_PASSWORD di .env)
#  - Link berlaku selama jendela ini terbuka DAN komputer ini menyala.
#    Setiap kali dibuka ulang, linknya berganti.
# ==========================================================================

$ErrorActionPreference = 'Continue'
$Root = $PSScriptRoot
Set-Location $Root

function Berhenti($teks) {
    Write-Host ""
    Write-Host "   [GAGAL] $teks" -ForegroundColor Red
    Write-Host ""
    exit 1
}
function Port-Dipakai($port) {
    try { return [bool](Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction Stop) }
    catch { return $false }
}

Write-Host "==============================================" -ForegroundColor Yellow
Write-Host "   DIMSY - Membuat link untuk teman" -ForegroundColor Yellow
Write-Host "==============================================" -ForegroundColor Yellow

# 1. cloudflared terpasang?
$Cf = Get-Command cloudflared -ErrorAction SilentlyContinue
if ($Cf) { $Cf = $Cf.Source }
else {
    foreach ($kandidat in @("$env:ProgramFiles\cloudflared\cloudflared.exe", "${env:ProgramFiles(x86)}\cloudflared\cloudflared.exe")) {
        if (Test-Path $kandidat) { $Cf = $kandidat; break }
    }
}
if (-not $Cf) {
    Berhenti "cloudflared belum terpasang. Pasang sekali dengan perintah:  winget install --id Cloudflare.cloudflared -e   lalu jalankan file ini lagi."
}

# 2. Password wajib ada, supaya tidak sembarang orang bisa masuk
if (-not (Test-Path "$Root\.env")) { Berhenti "File .env belum ada. Jalankan jalankan.bat dulu." }
$adaPassword = Select-String -Path "$Root\.env" -Pattern '^\s*DIMSY_PASSWORD\s*=\s*\S+' -Quiet
if (-not $adaPassword) {
    Berhenti "Isi dulu DIMSY_PASSWORD di file .env (password untuk teman), lalu jalankan lagi."
}

# 3. Pastikan web & backend menyala
if (-not (Port-Dipakai 8080)) {
    Write-Host ""
    Write-Host ">> Web belum menyala, menjalankan jalankan.ps1 dulu ..." -ForegroundColor Cyan
    & powershell -NoProfile -ExecutionPolicy Bypass -File "$Root\jalankan.ps1"
    if (-not (Port-Dipakai 8080)) { Berhenti "Web tidak bisa dinyalakan." }
}

# 4. Buka tunnel
Write-Host ""
Write-Host ">> Membuat link (sekitar 5-15 detik) ..." -ForegroundColor Cyan
$Log = Join-Path $env:TEMP "dimsy-tunnel.log"
Remove-Item $Log -ErrorAction SilentlyContinue
$proses = Start-Process -FilePath $Cf -ArgumentList 'tunnel', '--no-autoupdate', '--url', 'http://localhost:8080' `
    -RedirectStandardError $Log -NoNewWindow -PassThru

$link = $null
for ($i = 0; $i -lt 60 -and -not $proses.HasExited; $i++) {
    Start-Sleep -Seconds 1
    if (Test-Path $Log) {
        $cocok = Select-String -Path $Log -Pattern 'https://[a-z0-9-]+\.trycloudflare\.com' | Select-Object -First 1
        if ($cocok) { $link = $cocok.Matches[0].Value; break }
    }
}
if (-not $link) {
    if (-not $proses.HasExited) { Stop-Process -Id $proses.Id -Force }
    Berhenti "Link tidak berhasil dibuat. Cek koneksi internet, lalu coba lagi. (Log: $Log)"
}

try { Set-Clipboard -Value $link } catch {}

Write-Host ""
Write-Host "==============================================" -ForegroundColor Green
Write-Host "   LINK UNTUK TEMAN (sudah disalin ke clipboard):" -ForegroundColor Green
Write-Host ""
Write-Host "   $link" -ForegroundColor White
Write-Host ""
Write-Host "   Password: lihat DIMSY_PASSWORD di file .env" -ForegroundColor Green
Write-Host "==============================================" -ForegroundColor Green
Write-Host "   Link aktif selama jendela ini terbuka dan komputer menyala."
Write-Host "   Untuk menutup akses: tutup jendela ini."
Write-Host "   (Link baru akan berbeda setiap kali file ini dijalankan.)"
Write-Host ""

Wait-Process -Id $proses.Id
