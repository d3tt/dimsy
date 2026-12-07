import os
import re
from pathlib import Path
from urllib.parse import quote_plus

import pandas as pd
import pymysql
from sqlalchemy import create_engine

def _muat_env(path: str) -> None:
    """Baca login database dari ai_backend/.env (file ini tidak ikut ke GitHub)."""
    if not os.path.exists(path):
        return
    with open(path, encoding="utf-8") as f:
        for baris in f:
            baris = baris.strip()
            if baris and not baris.startswith("#") and "=" in baris:
                nama, nilai = baris.split("=", 1)
                os.environ.setdefault(nama.strip(), nilai.strip().strip('"').strip("'"))


_muat_env(os.path.join(os.path.dirname(os.path.abspath(__file__)), ".env"))


# Samakan dengan file .env CodeIgniter (ganti ke "root" & "" jika di phpMyAdmin pakai root)
DB_HOST = os.getenv("DB_HOST", "127.0.0.1")
DB_PORT = int(os.getenv("DB_PORT", "3306"))
DB_USER = os.getenv("DB_USER", "root")
DB_PASS = os.getenv("DB_PASS", "")
DB_NAME = os.getenv("DB_NAME", "dimsy")

SHEET_DIABAIKAN = {"data_produk", "data_penjualan_produk", "master_produk", "hasil_sentimen", "konfigurasi_promo"}
FOLDER_DIABAIKAN = {"writable", "vendor", "node_modules", ".git", ".venv", "venv", "__pycache__"}


def cari_semua_excel() -> list[Path]:
    root = Path(__file__).resolve().parent
    kandidat_dir = [
        root / "ai_backend" / "data",
        root / "data",
        root,
    ]
    base_dir = next((d for d in kandidat_dir if d.exists() and any(d.glob("*.xlsx"))), root)

    files = sorted([
        p for p in base_dir.rglob("*.xlsx")
        if not p.name.startswith("~$")
        and not any(part in FOLDER_DIABAIKAN for part in p.parts)
    ])
    if not files:
        raise FileNotFoundError(f"Tidak ada file Excel (.xlsx) di {base_dir}")
    return files


def bersihkan_nama(teks: str, default: str = "kolom") -> str:
    s = re.sub(r"[^a-zA-Z0-9]+", "_", str(teks or "").strip().lower()).strip("_")
    return (s or default)[:64]


def baca_sheet_rapi(xl: pd.ExcelFile, sheet_name: str) -> pd.DataFrame:
    df = xl.parse(sheet_name)
    unnamed_ratio = sum(str(c).startswith("Unnamed:") for c in df.columns) / max(1, len(df.columns))
    if unnamed_ratio > 0.5:
        raw = xl.parse(sheet_name, header=None)
        best_idx = 0
        best_count = -1
        for i in range(min(15, len(raw))):
            non_null = raw.iloc[i].notna().sum()
            if non_null > best_count:
                best_count = non_null
                best_idx = i
        df = raw.iloc[best_idx + 1:].copy()
        df.columns = [str(v).strip() if pd.notna(v) else f"kolom_{idx}" for idx, v in enumerate(raw.iloc[best_idx])]

    df = df.dropna(how="all").dropna(axis=1, how="all").reset_index(drop=True)

    kolom_baru = []
    terpakai = {}
    for idx, c in enumerate(df.columns):
        nama = bersihkan_nama(c, default=f"kolom_{idx}")
        if nama in terpakai:
            terpakai[nama] += 1
            nama = f"{nama}_{terpakai[nama]}"
        else:
            terpakai[nama] = 0
        kolom_baru.append(nama)
    df.columns = kolom_baru

    df = df.map(lambda v: None if (isinstance(v, str) and v.strip().upper() in GALAT_EXCEL) else v)
    return df


def main():
    semua_excel = cari_semua_excel()
    print(f"[Migrasi] Ditemukan {len(semua_excel)} file Excel:")
    for p in semua_excel:
        print(f" - {p.name}")

    conn = pymysql.connect(host=DB_HOST, port=DB_PORT, user=DB_USER, password=DB_PASS, charset="utf8mb4")
    try:
        with conn.cursor() as cur:
            cur.execute(f"CREATE DATABASE IF NOT EXISTS `{DB_NAME}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;")
        conn.commit()
    finally:
        conn.close()
    print(f"[Migrasi] Database `{DB_NAME}` siap di MySQL XAMPP.")

    url = (
        f"mysql+pymysql://{quote_plus(DB_USER)}:{quote_plus(DB_PASS)}"
        f"@{DB_HOST}:{DB_PORT}/{DB_NAME}?charset=utf8mb4"
    )
    engine = create_engine(url)

    with engine.begin() as conn_sql:
        for tbl_lama in SHEET_DIABAIKAN:
            conn_sql.exec_driver_sql(f"DROP TABLE IF EXISTS `{tbl_lama}`")

    berhasil = []
    for excel_path in semua_excel:
        print(f"\n[Migrasi] Memproses: {excel_path.name}")
        xl = pd.ExcelFile(excel_path)

        for sheet in xl.sheet_names:
            nama_tabel = bersihkan_nama(sheet, default="sheet_data")
            if nama_tabel in SHEET_DIABAIKAN:
                print(f"  [SKIP] Sheet '{sheet}' diabaikan.")
                continue
            try:
                df = baca_sheet_rapi(xl, sheet)
                if df.empty:
                    print(f"  [SKIP] Sheet '{sheet}' kosong.")
                    continue

                if nama_tabel == "fix_data_penjualan_produk":
                    if "bulan" in df.columns:
                        df = df[~df["bulan"].astype(str).str.lower().str.contains("oktober", na=False)]
                    if "tanggal_penjualan" in df.columns:
                        tgl_dt = pd.to_datetime(df["tanggal_penjualan"], errors="coerce")
                        df = df[tgl_dt.dt.month != 10]

                df.to_sql(name=nama_tabel, con=engine, if_exists="replace", index=False, chunksize=500)
                berhasil.append((nama_tabel, len(df), len(df.columns)))
                print(f"  [OK]   '{sheet}' -> tabel `{nama_tabel}` ({len(df)} baris, {len(df.columns)} kolom)")
            except Exception as e:
                print(f"  [ERR]  Gagal migrasi sheet '{sheet}': {e}")

    print("\n=== RINGKASAN MIGRASI ===")
    print(f"Total tabel berhasil dimigrasi ke database `{DB_NAME}`: {len(berhasil)}")
    for tbl, rows, cols in berhasil:
        print(f" - {tbl}: {rows} baris ({cols} kolom)")


if __name__ == "__main__":
    main()