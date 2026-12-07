# ==========================================================================
#  Dimsy - siapkan & jalankan semuanya dengan satu klik.
#  Cara pakai: klik dua kali  jalankan.bat  (file ini dipanggil olehnya).
#
#  Yang dilakukan:
#    1. Cek XAMPP (PHP + MySQL) dan Python
#    2. Buat file .env dan ai_backend\.env kalau belum ada
#    3. Pasang library Python (ai_backend\requirements.txt)
#    4. Pasang library PHP (folder vendor) kalau belum ada
#    5. Nyalakan MySQL, buat database "dimsy" dan impor database\dimsy.sql
#       (hanya kalau database-nya masih kosong; data yang ada tidak ditimpa)
#    6. Nyalakan backend AI (port 8000) dan web (port 8080), lalu buka browser
# ==========================================================================

$ErrorActionPreference = 'Continue'
$Root = $PSScriptRoot
Set-Location $Root

function Tulis-Langkah($teks) { Write-Host ""; Write-Host ">> $teks" -ForegroundColor Cyan }
function Tulis-Ok($teks)      { Write-Host "   [OK] $teks" -ForegroundColor Green }
function Tulis-Info($teks)    { Write-Host "   $teks" -ForegroundColor Gray }
function Tulis-Peringatan($teks) { Write-Host "   [!] $teks" -ForegroundColor Yellow }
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
Write-Host "   DIMSY - Menyiapkan web & agent AI" -ForegroundColor Yellow
Write-Host "==============================================" -ForegroundColor Yellow

# --------------------------------------------------------------------------
Tulis-Langkah "1/6  Cek XAMPP dan Python"
# --------------------------------------------------------------------------
$Xampp = $env:XAMPP_DIR
if (-not $Xampp) {
    foreach ($kandidat in @('C:\xampp', 'D:\xampp', 'E:\xampp')) {
        if (Test-Path "$kandidat\php\php.exe") { $Xampp = $kandidat; break }
    }
}
if (-not $Xampp -or -not (Test-Path "$Xampp\php\php.exe")) {
    Berhenti "XAMPP tidak ditemukan. Pasang XAMPP di C:\xampp, atau isi lokasinya: set XAMPP_DIR=D:\lokasi\xampp"
}
$Php   = "$Xampp\php\php.exe"
$Mysql = "$Xampp\mysql\bin\mysql.exe"
$Mysqld = "$Xampp\mysql\bin\mysqld.exe"
Tulis-Ok "XAMPP: $Xampp"

$Python = $null
foreach ($cmd in @('python', 'py')) {
    $c = Get-Command $cmd -ErrorAction SilentlyContinue
    if ($c -and $c.Source -notlike '*WindowsApps*') { $Python = $c.Source; break }
}
if (-not $Python) {
    Berhenti "Python belum terpasang. Unduh dari https://www.python.org/downloads/ (centang 'Add python.exe to PATH' saat instalasi), lalu jalankan lagi."
}
Tulis-Ok "Python: $(& $Python --version 2>&1)"

# --------------------------------------------------------------------------
Tulis-Langkah "2/6  File pengaturan (.env)"
# --------------------------------------------------------------------------
if (-not (Test-Path "$Root\.env")) {
    Copy-Item "$Root\.env.example" "$Root\.env"
    Tulis-Ok "Membuat .env (MySQL: root tanpa password)"
} else { Tulis-Ok ".env sudah ada" }

if (-not (Test-Path "$Root\ai_backend\.env")) {
    Copy-Item "$Root\ai_backend\.env.example" "$Root\ai_backend\.env"
    Tulis-Ok "Membuat ai_backend\.env"
} else { Tulis-Ok "ai_backend\.env sudah ada" }

$adaKunci = Select-String -Path "$Root\ai_backend\.env" -Pattern '^\s*GROQ_API_KEY\s*=\s*\S+' -Quiet
if (-not $adaKunci) {
    Tulis-Peringatan "GROQ_API_KEY belum diisi di ai_backend\.env."
    Tulis-Info "Agent tetap jalan memakai algoritma lokal. Isi kuncinya agar jawaban chat lebih luwes."
}

# Baca login MySQL dari .env
$DbUser = 'root'; $DbPass = ''; $DbName = 'dimsy'
foreach ($baris in Get-Content "$Root\.env") {
    if ($baris -match '^\s*database\.default\.username\s*=\s*(.*)$') { $DbUser = $Matches[1].Trim().Trim("'").Trim('"') }
    if ($baris -match '^\s*database\.default\.password\s*=\s*(.*)$') { $DbPass = $Matches[1].Trim().Trim("'").Trim('"') }
    if ($baris -match '^\s*database\.default\.database\s*=\s*(.*)$') { $DbName = $Matches[1].Trim().Trim("'").Trim('"') }
}

# --------------------------------------------------------------------------
Tulis-Langkah "3/6  Library Python (bisa beberapa menit saat pertama kali)"
# --------------------------------------------------------------------------
& $Python -m pip install -q --disable-pip-version-check -r "$Root\ai_backend\requirements.txt"
if ($LASTEXITCODE -ne 0) { Berhenti "Gagal memasang library Python. Cek koneksi internet lalu coba lagi." }
Tulis-Ok "Library Python siap"

# --------------------------------------------------------------------------
Tulis-Langkah "4/6  Library PHP (folder vendor)"
# --------------------------------------------------------------------------
if (Test-Path "$Root\vendor\autoload.php") {
    Tulis-Ok "vendor sudah ada"
} else {
    $Composer = Get-Command composer -ErrorAction SilentlyContinue
    if ($Composer) {
        & $Composer.Source install --no-dev --no-interaction
    } else {
        if (-not (Test-Path "$Root\composer.phar")) {
            Tulis-Info "Mengunduh Composer dari getcomposer.org ..."
            & $Php -r "copy('https://getcomposer.org/download/latest-stable/composer.phar', 'composer.phar');"
        }
        & $Php "$Root\composer.phar" install --no-dev --no-interaction
    }
    if (-not (Test-Path "$Root\vendor\autoload.php")) { Berhenti "Gagal memasang library PHP (composer install)." }
    Tulis-Ok "Library PHP siap"
}

# --------------------------------------------------------------------------
Tulis-Langkah "5/6  MySQL dan database '$DbName'"
# --------------------------------------------------------------------------
$MysqlArgs = @("-u$DbUser")
if ($DbPass) { $MysqlArgs += "-p$DbPass" }

function Mysql-Hidup { & $Mysql @MysqlArgs -e "SELECT 1" 2>$null | Out-Null; return ($LASTEXITCODE -eq 0) }

if (-not (Mysql-Hidup)) {
    if (Port-Dipakai 3306) {
        Berhenti "MySQL menyala tapi login '$DbUser' ditolak. Samakan username/password MySQL di file .env."
    }
    Tulis-Info "Menyalakan MySQL ..."
    Start-Process -FilePath $Mysqld -ArgumentList "--defaults-file=`"$Xampp\mysql\bin\my.ini`"", '--standalone' -WindowStyle Hidden
    $hidup = $false
    for ($i = 0; $i -lt 30; $i++) { Start-Sleep -Seconds 1; if (Mysql-Hidup) { $hidup = $true; break } }
    if (-not $hidup) { Berhenti "MySQL tidak mau menyala. Coba nyalakan lewat XAMPP Control Panel lalu jalankan lagi." }
}
Tulis-Ok "MySQL menyala"

$jumlahTabel = & $Mysql @MysqlArgs -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$DbName'"
if ([int]$jumlahTabel -eq 0) {
    Tulis-Info "Database '$DbName' masih kosong, mengimpor database\dimsy.sql ..."
    & $Mysql @MysqlArgs -e "CREATE DATABASE IF NOT EXISTS ``$DbName`` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci"
    $argStr = ($MysqlArgs -join ' ')
    cmd /c "`"$Mysql`" $argStr $DbName < `"$Root\database\dimsy.sql`""
    if ($LASTEXITCODE -ne 0) { Berhenti "Gagal mengimpor database\dimsy.sql." }
    Tulis-Ok "Database diimpor"
} else {
    Tulis-Ok "Database '$DbName' sudah berisi $jumlahTabel tabel (tidak diubah)"
}

# --------------------------------------------------------------------------
Tulis-Langkah "6/6  Menyalakan backend AI dan web"
# --------------------------------------------------------------------------
if (Port-Dipakai 8000) {
    Tulis-Ok "Backend AI sudah menyala di port 8000"
} else {
    Start-Process -FilePath $Python -WorkingDirectory $Root -ArgumentList '-m', 'uvicorn', 'ai_backend.main:app', '--host', '127.0.0.1', '--port', '8000'
    Tulis-Info "Menunggu backend AI siap (sekitar 10-30 detik) ..."
    $siap = $false
    for ($i = 0; $i -lt 90; $i++) {
        Start-Sleep -Seconds 1
        if (Port-Dipakai 8000) { $siap = $true; break }
    }
    if ($siap) { Tulis-Ok "Backend AI menyala: http://127.0.0.1:8000" }
    else { Tulis-Peringatan "Backend AI belum siap. Lihat jendela backend untuk pesan error." }
}

if (Port-Dipakai 8080) {
    Tulis-Ok "Web sudah menyala di port 8080"
} else {
    Start-Process -FilePath $Php -WorkingDirectory $Root -ArgumentList 'spark', 'serve', '--port', '8080'
    for ($i = 0; $i -lt 20; $i++) { Start-Sleep -Seconds 1; if (Port-Dipakai 8080) { break } }
    Tulis-Ok "Web menyala: http://localhost:8080"
}

Start-Process "http://localhost:8080"

Write-Host ""
Write-Host "==============================================" -ForegroundColor Green
Write-Host "   SELESAI - Dimsy terbuka di browser" -ForegroundColor Green
Write-Host "   http://localhost:8080" -ForegroundColor Green
Write-Host "==============================================" -ForegroundColor Green
Write-Host "   Biarkan jendela backend dan web tetap terbuka."
Write-Host "   Jangan klik di dalam jendela itu (bisa membuat server berhenti sejenak);"
Write-Host "   kalau terlanjur, tekan Enter di jendela tersebut."
Write-Host "   Untuk mematikan: tutup kedua jendela itu."
Write-Host ""
