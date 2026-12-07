import datetime
import os
import re
from typing import Optional

import pandas as pd
from sqlalchemy import create_engine, text

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
DATA_DIR = os.path.join(BASE_DIR, "data")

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


# Konfigurasi koneksi MySQL XAMPP
DB_HOST = os.getenv("DB_HOST", "127.0.0.1")
DB_PORT = int(os.getenv("DB_PORT", "3306"))
DB_USER = os.getenv("DB_USER", "root")
DB_PASS = os.getenv("DB_PASS", "")
DB_NAME = os.getenv("DB_NAME", "dimsy")

_ENGINE = None

NAMA_BULAN = [
    "", "Januari", "Februari", "Maret", "April", "Mei", "Juni",
    "Juli", "Agustus", "September", "Oktober", "November", "Desember",
]


def get_db_engine():
    global _ENGINE
    if _ENGINE is None:
        url = f"mysql+pymysql://{DB_USER}:{DB_PASS}@{DB_HOST}:{DB_PORT}/{DB_NAME}?charset=utf8mb4"
        _ENGINE = create_engine(url, pool_pre_ping=True)
    return _ENGINE


def cari_file_data(kata_kunci: str = "") -> str:
    if not os.path.exists(DATA_DIR):
        raise FileNotFoundError(f"Folder {DATA_DIR} tidak ditemukan.")
    semua_file = os.listdir(DATA_DIR)

    for f in semua_file:
        if f.lower().endswith((".xlsx", ".xlsm")) and "fix new" in f.lower() and not f.startswith("~$"):
            return os.path.join(DATA_DIR, f)

    for f in semua_file:
        if f.lower().endswith((".xlsx", ".xlsm")) and not f.startswith("~$"):
            return os.path.join(DATA_DIR, f)

    if kata_kunci:
        for f in semua_file:
            if kata_kunci.lower() in f.lower() and f.lower().endswith(".csv"):
                return os.path.join(DATA_DIR, f)

    raise FileNotFoundError(f"File data '{kata_kunci}' tidak ditemukan di {DATA_DIR}")


def _angka(x) -> float:
    if x is None or (isinstance(x, float) and pd.isna(x)):
        return 0.0
    if isinstance(x, (int, float)):
        return float(x)

    raw = str(x).strip()
    is_persen = "%" in raw
    is_rupiah = "rp" in raw.lower()

    s = re.sub(r"[Rr][Pp]|%|\s", "", raw)
    if not s or s == "-":
        return 0.0

    if "," in s and "." in s:
        s = s.replace(".", "").replace(",", ".")
    elif "," in s:
        s = s.replace(",", ".")
    elif s.count(".") > 1:
        s = s.replace(".", "")
    elif s.count(".") == 1 and (is_rupiah or re.match(r"^-?\d{1,3}\.\d{3}$", s)):
        s = s.replace(".", "")

    s = re.sub(r"[^\d.\-]", "", s)
    if not s:
        return 0.0

    val = float(s)
    return val / 100.0 if is_persen else val


def _baca_sheet_excel(path: str, nama_sheet: str) -> pd.DataFrame:
    if str(path).lower().endswith((".xlsx", ".xlsm")):
        xl = pd.ExcelFile(path)
        cocok = [s for s in xl.sheet_names if s.lower() == nama_sheet.lower()]
        if not cocok:
            cocok = [s for s in xl.sheet_names if nama_sheet.lower() in s.lower()]
        if not cocok:
            raise ValueError(f"Sheet '{nama_sheet}' tidak ditemukan di {path}")
        return xl.parse(cocok[0])
    return pd.read_csv(path)


def baca_tabel_db(nama_tabel: str, nama_sheet_fallback: Optional[str] = None) -> pd.DataFrame:
    """Membaca tabel dari MySQL database 'dimsy', dengan fallback ke Excel jika koneksi gagal."""
    try:
        engine = get_db_engine()
        with engine.connect() as conn:
            df = pd.read_sql(text(f"SELECT * FROM `{nama_tabel}`"), conn)
        print(f"[Data Loader - MySQL] Memuat tabel `{nama_tabel}` ({len(df)} baris)")
        return df
    except Exception as e:
        sheet = nama_sheet_fallback or nama_tabel
        path = cari_file_data(sheet)
        print(f"[Data Loader - Fallback Excel] Gagal baca MySQL `{nama_tabel}` ({e}), memuat dari {os.path.basename(path)}")
        return _baca_sheet_excel(path, sheet)


def muat_data_produk() -> pd.DataFrame:
    df = baca_tabel_db("fix_data_produk").copy()
    df = df[df["id_produk"].notna()].copy()
    df["isi_produk"] = df["isi_produk"].map(_angka).astype(int)
    df["harga_produk"] = df["harga_produk"].map(_angka)
    df["harga_produk_per_pcs"] = df["harga_produk_per_pcs"].map(_angka)
    return df.reset_index(drop=True)


def muat_hpp_produk() -> pd.DataFrame:
    df = baca_tabel_db("hpp_produk_aktual").copy()
    df = df[df["id_produk"].notna()].copy()
    kolom_angka = [
        "isi_produk", "harga_produk", "total_hpp_aktual", "hpp_aktual_per_pcs",
        "laba_kotor_aktual", "gross_margin_aktual",
        "terjual_agustus", "terjual_september", "hpp_agustus", "hpp_september",
    ]
    for col in kolom_angka:
        if col in df.columns:
            df[col] = df[col].map(_angka)
    return df.reset_index(drop=True)


def muat_rekap_penjualan() -> pd.DataFrame:
    df = baca_tabel_db("rekap_penjualan").copy()
    df = df[df["id_produk"].notna()].copy()
    if "minggu_ke" in df.columns and "minggu_ke-" not in df.columns:
        df["minggu_ke-"] = df["minggu_ke"]
    df["jumlah_terjual"] = df["jumlah_terjual"].map(_angka).astype(int)
    df["total_penjualan"] = df["total_penjualan"].map(_angka)
    return df.reset_index(drop=True)


def muat_penjualan_produk() -> pd.DataFrame:
    df = baca_tabel_db("fix_data_penjualan_produk").copy()

    if "id_produk" in df.columns:
        df["id_produk"] = df["id_produk"].fillna("").astype(str).str.strip()
        df = df[df["id_produk"] != "Tidak Ketemu"].copy()

    df = df.rename(columns={"paket_produk": "paket", "isi_produk": "isi"})

    for col in ["jumlah_terjual", "isi", "total_penjualan", "harga_produk"]:
        if col in df.columns:
            df[col] = df[col].map(_angka)

    if "tanggal_penjualan" in df.columns:
        df["tanggal_penjualan"] = pd.to_datetime(df["tanggal_penjualan"], errors="coerce")
        df = df[df["tanggal_penjualan"].dt.month != 10].copy()

    for col in ["nama_produk", "paket"]:
        if col in df.columns:
            df[col] = (
                df[col].fillna("-").astype(str).str.strip()
                .str.replace(r"\s+", " ", regex=True)
                .replace({"nan": "-", "None": "-"})
            )

    if "id_transaksi" in df.columns:
        df["id_transaksi"] = df["id_transaksi"].fillna("").astype(str).str.strip()

    return df.reset_index(drop=True)


def muat_penjualan_sales_db() -> Optional[pd.DataFrame]:
    """Menyiapkan DataFrame penjualan dari MySQL 'dimsy' sesuai format SellAgent (Agustus–September)."""
    try:
        d = baca_tabel_db("fix_data_penjualan_produk").copy()
    except Exception:
        return None

    tgl_series = pd.to_datetime(d["tanggal_penjualan"], errors="coerce")
    valid = tgl_series.notna() & d["nama_produk"].notna() & d["tempat_penjualan"].notna()
    d = d[valid].copy()
    tgl_list = [t.date() for t in tgl_series[valid]]

    def _rapi_tempat(x):
        t = re.sub(r"\s+", " ", str(x)).strip()
        return {"sp": "SP", "batu aji": "Batu Aji"}.get(t.lower(), t)

    col_minggu = "minggu_ke" if "minggu_ke" in d.columns else ("minggu_ke-" if "minggu_ke-" in d.columns else None)

    out = pd.DataFrame({
        "tanggal": tgl_list,
        "waktu": d["waktu_penjualan"].map(lambda v: None if pd.isna(v) else str(v).strip()),
        "tempat": d["tempat_penjualan"].map(_rapi_tempat),
        "kategori": d["kategori_produk"].map(lambda v: None if pd.isna(v) else str(v).strip()),
        "produk": d["nama_produk"].map(lambda v: None if pd.isna(v) else str(v).strip()),
        "paket": d["paket_produk"],
        "isi": d["isi_produk"].map(_angka),
        "jumlah": d["jumlah_terjual"].map(_angka),
        "harga": d["harga_produk"].map(_angka),
        "total": d["total_penjualan"].map(_angka),
        "minggu": d[col_minggu].map(lambda v: None if pd.isna(v) else str(v).strip()) if col_minggu else None,
        "id_transaksi_asli": d["id_transaksi"].map(lambda v: None if pd.isna(v) else str(v).strip()),
    })

    # Pastikan hanya Agustus & September (tidak ada Oktober)
    out = out[out["tanggal"].map(lambda t: isinstance(t, datetime.date) and t.month != 10)].copy()
    out["total"] = out["total"].fillna(out["jumlah"] * out["harga"])
    out["bulan"] = [NAMA_BULAN[t.month] for t in out["tanggal"]]
    out["id_transaksi"] = [
        f"{t:%Y%m%d}-{i or '?'}" for t, i in zip(out["tanggal"], out["id_transaksi_asli"])
    ]
    out = out.sort_values(["tanggal", "id_transaksi"]).reset_index(drop=True)
    out.attrs["dibuang"] = 0
    return out


def muat_bahan_baku() -> pd.DataFrame:
    df = baca_tabel_db("data_bahanbaku").copy()
    for col in ["harga_beli", "qty_beli", "isi", "qty_pakai", "harga_per_satuan_pakai", "total_biaya_bahanbaku"]:
        if col in df.columns:
            df[col] = df[col].map(_angka)
    return df.reset_index(drop=True)


def muat_komposisi_produk() -> pd.DataFrame:
    df = baca_tabel_db("komposisi_produk").copy()
    for col in ["isi_produk", "pemakaian_per_pcs", "jumlah_pemakaian", "harga_per_satuan_pakai", "biaya_bahan_per_paket"]:
        if col in df.columns:
            df[col] = df[col].map(_angka)
    return df.reset_index(drop=True)


def muat_pengeluaran() -> pd.DataFrame:
    df = baca_tabel_db("data_pengeluaran").copy()
    if "minggu_ke" in df.columns and "minggu_ke-" not in df.columns:
        df["minggu_ke-"] = df["minggu_ke"]
    if "biaya_pengeluaran" in df.columns:
        df["biaya_pengeluaran"] = df["biaya_pengeluaran"].map(_angka)
    return df.reset_index(drop=True)


def muat_rekap_keuangan() -> pd.DataFrame:
    df = baca_tabel_db("rekap_keuangan").copy()
    for col in ["agustus_rekap_keuangan", "september_rekap_keuangan", "total_rekap_keuangan"]:
        if col in df.columns:
            df[col] = df[col].map(_angka)
    return df.reset_index(drop=True)


def muat_informasi_usaha() -> pd.DataFrame:
    df = baca_tabel_db("informasi_usaha").copy()
    if "sumber" in df.columns and "Sumber" not in df.columns:
        df["Sumber"] = df["sumber"]
    return df.reset_index(drop=True)


def muat_stok_gudang() -> pd.DataFrame:
    df = baca_tabel_db("stok_gudang_dummy").copy()
    for col in ["stok_aktual", "stok_minimum"]:
        if col in df.columns:
            df[col] = df[col].map(_angka)
    return df.reset_index(drop=True)


def muat_pergerakan_stok() -> pd.DataFrame:
    df = baca_tabel_db("pergerakan_stok_dummy").copy()
    for col in ["isi_produk", "stok_awal", "produksi", "terjual", "sisa_stok", "stok_minimum"]:
        if col in df.columns:
            df[col] = df[col].map(_angka)
    if "tanggal" in df.columns:
        df["tanggal"] = pd.to_datetime(df["tanggal"], errors="coerce")
    return df.reset_index(drop=True)


def muat_stok_kapasitas() -> pd.DataFrame:
    df = baca_tabel_db("stok_kapasitas_dummy").copy()
    if "nilai_parameter" in df.columns:
        df["nilai_parameter"] = df["nilai_parameter"].map(_angka)
    return df.reset_index(drop=True)


import json

# =====================================================================
# AGENT SENTIMEN — BACA ULASAN PELANGGAN DARI MYSQL TANPA TABEL TAMBAHAN
# =====================================================================
def _cari_file_excel_sentimen() -> Optional[str]:
    if not os.path.exists(DATA_DIR):
        return None
    for f in os.listdir(DATA_DIR):
        fl = f.lower()
        if fl.endswith((".xlsx", ".xlsm")) and not f.startswith("~$") and ("sentiment" in fl or "ulasan" in fl):
            return os.path.join(DATA_DIR, f)
    return None


def muat_ulasan_pelanggan() -> pd.DataFrame:
    """Memuat tabel ulasan_pelanggan dari MySQL 'dimsy' (fallback ke Excel di ai_backend/data/)."""
    try:
        df = baca_tabel_db("ulasan_pelanggan").copy()
    except Exception:
        excel = _cari_file_excel_sentimen()
        if not excel:
            return pd.DataFrame(columns=[
                "id_ulasan", "tanggal_ulasan", "tempat_pembelian", "nama_pelanggan",
                "id_produk", "rating", "teks_ulasan", "sentimen_aktual", "aspek_utama",
            ])
        df = _baca_sheet_excel(excel, "Ulasan_Pelanggan").copy()

    if "sentimen_aktual" not in df.columns:
        df["sentimen_aktual"] = df["sentimen"] if "sentimen" in df.columns else None
    for col in ("id_ulasan", "id_produk", "teks_ulasan"):
        if col in df.columns:
            df[col] = df[col].fillna("").astype(str).str.strip()
    if "rating" in df.columns:
        df["rating"] = pd.to_numeric(df["rating"], errors="coerce")
    return df.reset_index(drop=True)


def muat_hasil_sentimen() -> pd.DataFrame:
    """Mengembalikan DataFrame kosong karena ulasan uji tidak disimpan ke database."""
    return pd.DataFrame(columns=["id_hasil", "id_ulasan", "sentimen_prediksi", "skor_keyakinan", "tanggal_prediksi"])


def simpan_ulasan_sentimen_db(
    teks_ulasan: str,
    id_produk: str,
    sentimen_prediksi: str,
    skor_keyakinan: float,
    nama_pelanggan: Optional[str] = None,
    tempat_pembelian: Optional[str] = None,
    rating: Optional[int] = None,
) -> dict:
    """Penyimpanan ulasan uji ke MySQL dinonaktifkan agar jumlah tabel & data asli tetap bersih."""
    return {"berhasil": False, "pesan": "Mode analisis saja (tidak disimpan ke database)."}


# =====================================================================
# AGENT MARKETING — KONFIGURASI PROMO OWNER (FILE JSON DI ai_backend/data/)
# =====================================================================
DEFAULT_PROMO_CONFIG_DB = {
    "minimum_transaction": 100000.0,
    "minimum_margin_percent": 25.0,
    "maximum_discount_percent": 10.0,
}
PROMO_CONFIG_FILE = os.path.join(DATA_DIR, "promo_config.json")


def muat_konfigurasi_promo_db() -> dict:
    """Membaca aturan promo aktif dari ai_backend/data/promo_config.json (fallback default)."""
    cfg = DEFAULT_PROMO_CONFIG_DB.copy()
    try:
        if os.path.exists(PROMO_CONFIG_FILE):
            with open(PROMO_CONFIG_FILE, "r", encoding="utf-8") as f:
                data = json.load(f)
            if isinstance(data, dict):
                cfg.update({
                    "minimum_transaction": float(data.get("minimum_transaction", cfg["minimum_transaction"])),
                    "minimum_margin_percent": float(data.get("minimum_margin_percent", cfg["minimum_margin_percent"])),
                    "maximum_discount_percent": float(data.get("maximum_discount_percent", cfg["maximum_discount_percent"])),
                })
    except Exception as e:
        print(f"[Data Loader - Promo] Gagal baca promo_config.json ({e}), pakai default.")
    return cfg


def simpan_konfigurasi_promo_db(konfigurasi: dict) -> dict:
    """Menyimpan aturan promo baru ke ai_backend/data/promo_config.json tanpa membuat tabel MySQL."""
    data = {
        "minimum_transaction": float(konfigurasi["minimum_transaction"]),
        "minimum_margin_percent": float(konfigurasi["minimum_margin_percent"]),
        "maximum_discount_percent": float(konfigurasi["maximum_discount_percent"]),
    }
    os.makedirs(DATA_DIR, exist_ok=True)
    with open(PROMO_CONFIG_FILE, "w", encoding="utf-8") as f:
        json.dump(data, f, ensure_ascii=False, indent=2)
    return data