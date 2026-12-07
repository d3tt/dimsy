# Dimsy — Dashboard & Agent AI Dimsum Dapoyumya

Web dashboard KPI dan asisten AI (multi-agent) untuk usaha Dimsum Dapoyumya.

- **Web** (CodeIgniter 4, PHP): Dashboard Utama 7 KPI, chat, halaman tiap agent, Data Sistem
- **Backend AI** (FastAPI, Python): agent Produk, Sales, Marketing, Inventori, Resep, Food Waste, Sentimen
- **Database**: MySQL (XAMPP), file impor ada di `database/dimsy.sql`

## Cara menjalankan (sekali klik)

**Yang perlu terpasang dulu** (cukup sekali):

1. [XAMPP](https://www.apachefriends.org/) di `C:\xampp`
2. [Python 3.10+](https://www.python.org/downloads/) — saat instalasi centang **Add python.exe to PATH**

**Lalu:**

1. Clone repo ini (atau Download ZIP lalu ekstrak):
   ```
   git clone https://github.com/detprima/dimsy.git
   ```
2. Buka foldernya, **klik dua kali `jalankan.bat`**.

Script itu otomatis:

- membuat file pengaturan `.env` dan `ai_backend/.env`
- memasang library Python dan PHP
- menyalakan MySQL, membuat database `dimsy` dan mengimpor `database/dimsy.sql` (hanya kalau masih kosong)
- menyalakan backend AI (port 8000) dan web (port 8080), lalu membuka **http://localhost:8080**

Pertama kali bisa makan waktu beberapa menit (memasang library). Berikutnya cukup klik `jalankan.bat` lagi.

> Biarkan dua jendela yang terbuka (backend AI dan web) tetap menyala selama memakai Dimsy.
> Jangan klik di dalam jendela itu; kalau terlanjur dan web jadi diam, tekan **Enter** di jendela tersebut.
> Untuk mematikan, tutup kedua jendela itu.

## Bagikan ke teman lewat link (tanpa instalasi di komputer teman)

Pemilik laptop yang menjalankan Dimsy bisa membuat link yang bisa dibuka siapa saja dari internet:

1. Pasang cloudflared sekali saja: `winget install --id Cloudflare.cloudflared -e`
2. Isi `DIMSY_PASSWORD` di file `.env` (password untuk teman).
3. Klik dua kali **`buka-tunnel.bat`**. Link `https://....trycloudflare.com` muncul dan otomatis tersalin.
4. Bagikan link dan password ke teman.

- Link aktif selama jendela tunnel terbuka dan laptop menyala; tutup jendelanya untuk menutup akses.
- Link berganti setiap kali `buka-tunnel.bat` dijalankan.
- Lewat link, halaman meminta password dan detail error/debug tidak ditampilkan. Dari `localhost` tidak perlu password.

## Groq API key (opsional)

Tanpa kunci, semua agent tetap jalan memakai algoritma lokal.
Agar jawaban chat lebih luwes, isi kunci Groq di `ai_backend/.env`:

```
GROQ_API_KEY=gsk_...
```

Kunci bisa dibuat gratis di https://console.groq.com/keys. **Jangan pernah commit file `.env`** — file ini sudah diabaikan oleh git.

## Kalau ada masalah

| Masalah | Solusi |
|---|---|
| `XAMPP tidak ditemukan` | Pasang XAMPP di `C:\xampp`, atau jalankan `set XAMPP_DIR=D:\lokasi\xampp` sebelum `jalankan.bat` |
| `Python belum terpasang` | Pasang Python dan centang **Add python.exe to PATH** |
| `login 'root' ditolak` | MySQL Anda memakai password: isi `database.default.password` di `.env` dan `DB_PASS` di `ai_backend/.env` |
| Port 3306 dipakai saat menyalakan MySQL di XAMPP | MySQL sudah dinyalakan oleh `jalankan.bat`, tidak perlu dinyalakan lagi |

## Menjalankan manual (tanpa script)

```
python -m pip install -r ai_backend/requirements.txt
python -m uvicorn ai_backend.main:app --host 127.0.0.1 --port 8000
C:\xampp\php\php.exe spark serve --port 8080
```

Salin `.env.example` → `.env` dan `ai_backend/.env.example` → `ai_backend/.env`, lalu impor `database/dimsy.sql` lewat phpMyAdmin ke database `dimsy`.

## Struktur singkat

```
app/                      Web CodeIgniter (Controllers, Views)
app/Views/dashboard/      Dashboard Utama; link Tableau tiap KPI di dashboard/kpi/*.php
ai_backend/               Backend AI (FastAPI) dan agent-agent
ai_backend/data/          Data Excel/CSV (dipakai kalau MySQL tidak tersedia)
database/dimsy.sql        Database lengkap untuk diimpor
jalankan.bat              Siapkan & jalankan semuanya
buka-tunnel.bat           Buat link internet untuk teman (Cloudflare Tunnel)
```
