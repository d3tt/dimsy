import os
import re
from pathlib import Path

import pandas as pd
import pymysql
from sqlalchemy import create_engine

# Konfigurasi XAMPP MySQL default
DB_HOST = "127.0.0.1"
DB_PORT = 3306
DB_USER = "root"
DB_PASS = ""
DB_NAME = "dimsy"

GALAT_EXCEL = {"#VALUE!", "#REF!", "#N/A", "#DIV/0!", "#NAME?", "#NUM!", "#NULL!"}


def cari_file_excel() -> Path:
    root = Path(__file__).resolve().parent
    kandidat = [
        p for p in root.rglob("*.xlsx")
        if not p.name.startswith("~$") and ("dapoyumya" in p.name.lower() or "dimsy" in p.name.lower())
    ]
    if not kandidat:
        kandidat = [p for p in root.rglob("*.xlsx") if not p.name.startswith("~$")]
    if not kandidat:
        raise FileNotFoundError(f"File Excel (.xlsx) tidak ditemukan di {root}")
    return kandidat[0]


def bersihkan_nama(teks: str, default: str = "kolom") -> str:
    s = re.sub(r"[^a-zA-Z0-9]+", "_", str(teks or "").strip().lower()).strip("_")
    return (s or default)[:64]


def baca_sheet_rapi(xl: pd.ExcelFile, sheet_name: str) -> pd.DataFrame:
    df = xl.parse(sheet_name)
    # Jika baris pertama masih judul/kosong (banyak kolom 'Unnamed:'), cari baris header asli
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

    # Buang baris dan kolom yang sepenuhnya kosong
    df = df.dropna(how="all").dropna(axis=1, how="all").reset_index(drop=True)

    # Rapikan nama kolom & hindari duplikat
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

    # Ganti error rumus Excel (#VALUE!, #N/A, dll.) menjadi None (NULL di MySQL)
    df = df.map(lambda v: None if (isinstance(v, str) and v.strip().upper() in GALAT_EXCEL) else v)
    return df


def main():
    excel_path = cari_file_excel()
    print(f"[Migrasi] File Excel ditemukan: {excel_path.name}")

    # 1. Buat database 'dimsy' otomatis jika belum ada
    conn = pymysql.connect(host=DB_HOST, port=DB_PORT, user=DB_USER, password=DB_PASS, charset="utf8mb4")
    try:
        with conn.cursor() as cur:
            cur.execute(f"CREATE DATABASE IF NOT EXISTS `{DB_NAME}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;")
        conn.commit()
    finally:
        conn.close()
    print(f"[Migrasi] Database `{DB_NAME}` siap di MySQL XAMPP.")

    # 2. Koneksi SQLAlchemy ke database dimsy
    url = f"mysql+pymysql://{DB_USER}:{DB_PASS}@{DB_HOST}:{DB_PORT}/{DB_NAME}?charset=utf8mb4"
    engine = create_engine(url)

    # 3. Hapus tabel mentah lama (jika ada) & migrasi 12 sheet bersih ke MySQL
    sheet_diabaikan = {"data_produk", "data_penjualan_produk"}
    with engine.begin() as conn_sql:
        for tbl_lama in sheet_diabaikan:
            conn_sql.exec_driver_sql(f"DROP TABLE IF EXISTS `{tbl_lama}`")

    xl = pd.ExcelFile(excel_path)
    print(f"[Migrasi] Total sheet ditemukan: {len(xl.sheet_names)}\n")

    berhasil = []
    for sheet in xl.sheet_names:
        nama_tabel = bersihkan_nama(sheet, default="sheet_data")
        if nama_tabel in sheet_diabaikan:
            print(f"  [SKIP] Sheet '{sheet}' diabaikan (pakai versi fix).")
            continue
        try:
            df = baca_sheet_rapi(xl, sheet)
            if df.empty:
                print(f"  [SKIP] Sheet '{sheet}' kosong.")
                continue

            # Pengaman tambahan: pastikan tidak ada data Oktober pada tabel penjualan
            if nama_tabel == "fix_data_penjualan_produk":
                if "bulan" in df.columns:
                    df = df[~df["bulan"].astype(str).str.lower().str.contains("oktober", na=False)]
                if "tanggal_penjualan" in df.columns:
                    tgl_dt = pd.to_datetime(df["tanggal_penjualan"], errors="coerce")
                    df = df[tgl_dt.dt.month != 10]

            df.to_sql(name=nama_tabel, con=engine, if_exists="replace", index=False, chunksize=500)
            berhasil.append((nama_tabel, len(df), len(df.columns)))
            print(f"  [OK]   Sheet '{sheet}' -> tabel `{nama_tabel}` ({len(df)} baris, {len(df.columns)} kolom)")
        except Exception as e:
            print(f"  [ERR]  Gagal migrasi sheet '{sheet}': {e}")

    print("\n=== RINGKASAN MIGRASI ===")
    print(f"Berhasil memindahkan {len(berhasil)} tabel ke database `{DB_NAME}`.")
    for tbl, rows, cols in berhasil:
        print(f" - {tbl}: {rows} baris ({cols} kolom)")


if __name__ == "__main__":
    main()