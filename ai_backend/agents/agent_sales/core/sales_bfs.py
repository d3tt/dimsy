"""
Agent Sales (Detra Prima Hendri) — Modul Inti 1: BFS & Sales Record Explorer
Algoritma: Breadth-First Search (BFS) untuk penelusuran riwayat transaksi,
pasangan produk (co-purchase 2 level), perbandingan cabang, top produk, dan validasi omzet.
"""
from __future__ import annotations

import datetime
import re
from collections import defaultdict, deque
from typing import Dict, Optional

import numpy as np
import pandas as pd

NAMA_BULAN = [
    "", "Januari", "Februari", "Maret", "April", "Mei", "Juni",
    "Juli", "Agustus", "September", "Oktober", "November", "Desember",
]
BULAN = {n.lower(): i for i, n in enumerate(NAMA_BULAN) if n}
GALAT_EXCEL = ("#VALUE!", "#REF!", "#N/A", "#DIV/0!", "#NAME?", "#NUM!", "#NULL!", "NAN", "NONE", "NAT", "")


def rp(x: float) -> str:
    return "Rp" + f"{int(round(float(x))):,}".replace(",", ".")


def _kosong(x) -> bool:
    if x is None:
        return True
    try:
        if pd.isna(x):
            return True
    except (TypeError, ValueError):
        pass
    return str(x).strip().upper() in GALAT_EXCEL


def _angka(x) -> Optional[float]:
    if _kosong(x):
        return None
    if isinstance(x, (int, float, np.integer, np.floating)):
        return float(x)
    s = re.sub(r"[^\d]", "", str(x))
    return float(s) if s else None


def _tanggal(x, nama_bulan=None) -> Optional[datetime.date]:
    if _kosong(x):
        return None
    if isinstance(x, (datetime.datetime, pd.Timestamp)):
        th, bl, hr = x.year, x.month, x.day
    else:
        s = str(x).strip()
        m = re.match(r"(\d{4})-(\d{1,2})-(\d{1,2})", s)
        if m:
            th, bl, hr = int(m.group(1)), int(m.group(2)), int(m.group(3))
        else:
            m = re.match(r"(\d{1,2})/(\d{1,2})/(\d{4})", s)
            if not m:
                return None
            hr, bl, th = int(m.group(1)), int(m.group(2)), int(m.group(3))
    target = None if _kosong(nama_bulan) else BULAN.get(str(nama_bulan).strip().lower())
    if target and bl != target and hr == target:
        hr, bl = bl, hr
    try:
        return datetime.date(th, bl, hr)
    except ValueError:
        return None


def _rapi_tempat(x) -> str:
    t = re.sub(r"\s+", " ", str(x)).strip()
    return {"sp": "SP", "batu aji": "Batu Aji"}.get(t.lower(), t)


def cari_tempat(q: str) -> Optional[str]:
    q_low = str(q or "").lower()
    if "batu aji" in q_low:
        return "Batu Aji"
    if re.search(r"\bsp\b", q_low):
        return "SP"
    return None


def cari_tanggal(q: str, tahun_default: int) -> tuple[Optional[datetime.date], bool]:
    q_low = str(q or "").lower()
    m = re.search(r"(\d{4})-(\d{1,2})-(\d{1,2})", q_low)
    if m:
        th, bl, hr = int(m.group(1)), int(m.group(2)), int(m.group(3))
    else:
        m = re.search(r"(\d{1,2})\s+(" + "|".join(BULAN) + r")(?:\s+(\d{4}))?", q_low)
        if not m:
            return None, False
        th, bl, hr = int(m.group(3) or tahun_default), BULAN[m.group(2)], int(m.group(1))
    try:
        return datetime.date(th, bl, hr), True
    except ValueError:
        return None, True


def cari_bulan(q: str) -> Optional[str]:
    q_low = str(q or "").lower()
    for b in BULAN:
        if re.search(r"\b" + b + r"\b", q_low):
            return b.capitalize()
    return None


# ============================== 1. FALLBACK MUAT FILE & VALIDASI OMZET ==============================
def _baca_tabel(path, kolom_kunci: str, nama_sheet: Optional[str] = None) -> pd.DataFrame:
    if str(path).lower().endswith((".xlsx", ".xlsm")):
        xl = pd.ExcelFile(path)
        cocok = [x for x in xl.sheet_names if nama_sheet and x.lower() == "fix_data_" + nama_sheet]
        if not cocok:
            cocok = [x for x in xl.sheet_names if nama_sheet and x.lower() == nama_sheet]
        if not cocok:
            raise ValueError(f"Sheet 'fix_data_{nama_sheet}' tidak ada. Sheet tersedia: {xl.sheet_names}")
        raw = xl.parse(cocok[0], header=None, dtype=object)
    else:
        raw = pd.read_csv(path, header=None, dtype=object, skip_blank_lines=False)
    for i in range(min(len(raw), 20)):
        if kolom_kunci in [str(v).strip() for v in raw.iloc[i].tolist()]:
            df = raw.iloc[i + 1:].copy()
            df.columns = [str(v).strip() for v in raw.iloc[i]]
            return df.reset_index(drop=True)
    raise ValueError(f"Kolom '{kolom_kunci}' tidak ditemukan di {path}")


def muat_penjualan_file(path) -> pd.DataFrame:
    d = _baca_tabel(path, "tanggal_penjualan", "penjualan_produk")
    bln_mentah = d["bulan"] if "bulan" in d.columns else pd.Series([None] * len(d), index=d.index)
    tgl = [_tanggal(t, b) for t, b in zip(d["tanggal_penjualan"], bln_mentah)]
    col_minggu = "minggu_ke-" if "minggu_ke-" in d.columns else ("minggu_ke" if "minggu_ke" in d.columns else None)

    out = pd.DataFrame({
        "tanggal": tgl,
        "waktu": d["waktu_penjualan"].map(lambda v: None if _kosong(v) else str(v).strip()),
        "tempat": d["tempat_penjualan"].map(_rapi_tempat),
        "kategori": d["kategori_produk"].map(lambda v: None if _kosong(v) else str(v).strip()),
        "produk": d["nama_produk"].map(lambda v: None if _kosong(v) else str(v).strip()),
        "paket": d["paket_produk"],
        "isi": d["isi_produk"].map(_angka),
        "jumlah": d["jumlah_terjual"].map(_angka),
        "harga": d["harga_produk"].map(_angka),
        "total": d["total_penjualan"].map(_angka),
        "minggu": d[col_minggu].map(lambda v: None if _kosong(v) else str(v).strip()) if col_minggu else None,
        "id_transaksi_asli": d["id_transaksi"].map(lambda v: None if _kosong(v) else str(v).strip()),
    })
    valid = out.tanggal.notna() & out.produk.notna() & out.tempat.notna()
    dibuang = int((~valid).sum())
    out = out[valid].copy()
    out = out[out["tanggal"].map(lambda t: isinstance(t, datetime.date) and t.month != 10)].copy()
    out["total"] = out["total"].fillna(out["jumlah"] * out["harga"])
    out["bulan"] = [NAMA_BULAN[t.month] for t in out.tanggal]
    out["id_transaksi"] = [f"{t:%Y%m%d}-{i}" for t, i in zip(out.tanggal, out.id_transaksi_asli.fillna("?"))]
    out = out.sort_values(["tanggal", "id_transaksi"]).reset_index(drop=True)
    out.attrs["dibuang"] = dibuang
    return out


def ekstrak_rekap_omzet(df_keuangan: Optional[pd.DataFrame]) -> Dict[str, float]:
    """Mengekstrak omzet per bulan dari DataFrame tabel `rekap_keuangan`."""
    if df_keuangan is None or df_keuangan.empty:
        return {}

    kol_ket = next(
        (c for c in df_keuangan.columns if "keterangan" in str(c).lower()),
        df_keuangan.columns[0],
    )
    baris_omzet = df_keuangan[
        df_keuangan[kol_ket].astype(str).str.contains("omzet|penjualan|pendapatan", case=False, na=False)
    ]
    if baris_omzet.empty:
        return {}

    row = baris_omzet.iloc[0]
    hasil: Dict[str, float] = {}
    for col in df_keuangan.columns:
        prefix = str(col).split("_")[0].lower()
        if prefix in BULAN:
            val = _angka(row[col])
            if val is not None:
                hasil[prefix.capitalize()] = float(val)
    return hasil


def validasi_omzet(df_penjualan: pd.DataFrame, rekap_omzet: Dict[str, float]) -> list[dict]:
    """Memvalidasi total omzet `fix_data_penjualan_produk` terhadap `rekap_keuangan` per bulan."""
    agg = df_penjualan.groupby("bulan", sort=False)["total"].sum().to_dict()
    urutan = [b for b in ["Agustus", "September"] if b in agg or b in rekap_omzet]
    for b in agg:
        if b not in urutan:
            urutan.append(b)

    hasil = []
    for bln in urutan:
        omz_data = float(agg.get(bln, 0.0))
        omz_rekap = rekap_omzet.get(bln)
        if omz_rekap is None:
            hasil.append({
                "bulan": bln,
                "omzet_data": round(omz_data),
                "omzet_rekap": None,
                "selisih": None,
                "status": "Belum Ada Rekap",
                "valid": False,
            })
        else:
            selisih = omz_data - float(omz_rekap)
            is_valid = abs(selisih) <= 100.0
            hasil.append({
                "bulan": bln,
                "omzet_data": round(omz_data),
                "omzet_rekap": round(float(omz_rekap)),
                "selisih": round(selisih),
                "status": "Valid & Cocok" if is_valid else "Ada Selisih",
                "valid": is_valid,
            })
    return hasil


# ============================== 2. ALGORITMA BFS ==============================
def bangun_graf(df: pd.DataFrame) -> dict:
    """Graf tak berarah: TANGGAL — TRANSAKSI — PRODUK, dan TRANSAKSI — LOKASI."""
    graf = defaultdict(set)

    def edge(a: str, b: str) -> None:
        graf[a].add(b)
        graf[b].add(a)

    for r in df.itertuples():
        t = f"TGL:{r.tanggal:%Y-%m-%d}"
        x = f"TRX:{r.id_transaksi}"
        edge(t, x)
        edge(x, f"PRD:{r.produk}")
        edge(x, f"LOK:{r.tempat}")
    return graf


def bfs(graf: dict, awal: str, maks_level: int = 3) -> tuple[dict, dict]:
    """Algoritma Breadth-First Search (FIFO queue). Mengembalikan ({node: level}, {node: induk})."""
    if awal not in graf:
        raise KeyError(f"Node '{awal}' tidak ada di graf")
    level = {awal: 0}
    induk = {awal: None}
    antrian = deque([awal])
    while antrian:
        n = antrian.popleft()
        if level[n] >= maks_level:
            continue
        for tetangga in sorted(graf[n]):
            if tetangga not in level:
                level[tetangga] = level[n] + 1
                induk[tetangga] = n
                antrian.append(tetangga)
    return level, induk


def jalur_terpendek(graf: dict, a: str, b: str) -> Optional[list[str]]:
    level, induk = bfs(graf, a, maks_level=10**6)
    if b not in level:
        return None
    path = []
    n = b
    while n is not None:
        path.append(n)
        n = induk[n]
    return path[::-1]


def telusuri_riwayat(df: pd.DataFrame, tanggal: str, maks_level: int = 3, graf: Optional[dict] = None) -> dict:
    """BFS dari node TANGGAL: Level 1 = Transaksi, Level 2 = Produk & Lokasi."""
    graf = graf if graf is not None else bangun_graf(df)
    level, _ = bfs(graf, f"TGL:{tanggal}", maks_level)
    prod = sorted(n[4:] for n, lv in level.items() if lv == 2 and n.startswith("PRD:"))
    lok = sorted(n[4:] for n, lv in level.items() if lv == 2 and n.startswith("LOK:"))
    d = df[df.tanggal == pd.to_datetime(tanggal).date()]

    omzet_lok = {k: float(v) for k, v in d.groupby("tempat")["total"].sum().items()}
    paket_lok = {k: float(v) for k, v in d.groupby("tempat")["jumlah"].sum().items()}
    trx_lok = {k: int(v) for k, v in d.groupby("tempat")["id_transaksi"].nunique().items()}

    prod_agg = (
        d.groupby("produk")
        .agg(paket=("jumlah", "sum"), omzet=("total", "sum"))
        .sort_values(["paket", "omzet"], ascending=False)
    )
    rincian_produk = [
        {"produk": nm, "paket": int(round(r.paket)), "omzet": round(float(r.omzet))}
        for nm, r in prod_agg.iterrows()
    ]

    return {
        "tanggal": str(tanggal),
        "jumlah_transaksi": sum(1 for lv in level.values() if lv == 1),
        "produk_terlibat": prod,
        "lokasi": lok,
        "total_paket": float(d.jumlah.sum()),
        "omzet": float(d.total.sum()),
        "omzet_per_lokasi": omzet_lok,
        "paket_per_lokasi": paket_lok,
        "transaksi_per_lokasi": trx_lok,
        "top_produk": {nm: float(r.paket) for nm, r in prod_agg.head(5).iterrows()},
        "rincian_produk": rincian_produk,
    }


def produk_dibeli_bersama(df: pd.DataFrame, produk: str, top: int = 5, graf: Optional[dict] = None) -> dict:
    """BFS 2 level dari node PRODUK: Produk -> Transaksi -> Produk lain yang satu keranjang."""
    graf = graf if graf is not None else bangun_graf(df)
    awal = f"PRD:{produk}"
    level, _ = bfs(graf, awal, 2)
    hasil = {
        n[4:]: len(graf[n] & graf[awal])
        for n, lv in level.items()
        if lv == 2 and n.startswith("PRD:")
    }
    return dict(sorted(hasil.items(), key=lambda kv: -kv[1])[:top])


# ============================== 3. PERBANDINGAN CABANG & TOP PRODUK ==============================
def bandingkan_tempat(df: pd.DataFrame, bulan: Optional[str] = None) -> pd.DataFrame:
    d = df if bulan is None else df[df.bulan.astype(str).str.lower() == str(bulan).lower()]
    if d.empty:
        raise KeyError(f"Tidak ada data untuk bulan '{bulan}'")
    t = d.groupby("tempat").agg(
        omzet=("total", "sum"),
        paket=("jumlah", "sum"),
        transaksi=("id_transaksi", "nunique"),
        hari_jual=("tanggal", "nunique"),
    )
    t["omzet_per_hari_jual"] = t.omzet / t.hari_jual
    t["rata2_per_transaksi"] = t.omzet / t.transaksi
    return t


def produk_terlaris(
    df: pd.DataFrame,
    tempat: Optional[str] = None,
    top: int = 5,
    bulan: Optional[str] = None,
) -> pd.DataFrame:
    d = df
    if tempat:
        d = d[d.tempat.str.lower() == tempat.lower()]
    if bulan:
        d = d[d.bulan.astype(str).str.lower() == str(bulan).lower()]
    if d.empty:
        raise KeyError(
            "Tidak ada data untuk "
            + (f"tempat {tempat}" if tempat else "semua tempat")
            + (f" pada bulan {bulan}" if bulan else "")
        )
    return (
        d.groupby("produk")
        .agg(paket=("jumlah", "sum"), omzet=("total", "sum"), transaksi=("id_transaksi", "nunique"))
        .sort_values(["paket", "omzet"], ascending=False)
        .head(top)
    )