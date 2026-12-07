"""
Agent Sentimen — Modul Inti 2: Analitik Sentimen & Rekomendasi Evaluasi
Membaca data langsung dari MySQL 'dimsy' via data_loader (fix_data_produk,
ulasan_pelanggan, hasil_sentimen) tanpa SQLite terpisah.
"""
from __future__ import annotations

from typing import Any, Dict, List

import pandas as pd

from ai_backend.data_loader import (
    muat_data_produk,
    muat_hasil_sentimen,
    muat_ulasan_pelanggan,
)

LABEL_SENTIMEN = ["Positif", "Netral", "Negatif"]
BATAS_SENTIMEN_NEGATIF = 25
MINIMAL_ULASAN = 3


def _hitung_persentase(jumlah: Dict[str, int]) -> Dict[str, Any]:
    total = sum(jumlah.values())
    persen = {
        label: round(jumlah[label] * 100.0 / total, 1) if total else 0.0
        for label in LABEL_SENTIMEN
    }
    return {"total": total, "jumlah": jumlah, "persen": persen}


def muat_dataset_gabungan() -> tuple[pd.DataFrame, pd.DataFrame]:
    """Menggabungkan ulasan_pelanggan + hasil_sentimen + fix_data_produk dari MySQL 'dimsy'."""
    df_prod = muat_data_produk().copy()
    df_prod["id_produk"] = df_prod["id_produk"].astype(str).str.strip()

    df_ulasan = muat_ulasan_pelanggan().copy()
    df_hasil = muat_hasil_sentimen().copy()

    if df_ulasan.empty:
        return df_ulasan, df_prod

    if not df_hasil.empty:
        df_hasil_uniq = df_hasil.drop_duplicates(subset="id_ulasan", keep="last")[
            ["id_ulasan", "sentimen_prediksi", "skor_keyakinan"]
        ]
        df = df_ulasan.merge(df_hasil_uniq, on="id_ulasan", how="left")
    else:
        df = df_ulasan.copy()
        df["sentimen_prediksi"] = None
        df["skor_keyakinan"] = None

    prod_cols = [c for c in ("id_produk", "nama_produk", "kategori_produk", "paket_produk", "isi_produk", "harga_produk") if c in df_prod.columns]
    df = df.merge(df_prod[prod_cols], on="id_produk", how="left", suffixes=("_u", ""))

    # Jika nama/kategori dari join produk kosong, pakai kolom bawaan ulasan bila ada
    for col in ("nama_produk", "kategori_produk", "paket_produk", "isi_produk"):
        if col not in df.columns and f"{col}_u" in df.columns:
            df[col] = df[f"{col}_u"]
        elif col in df.columns and f"{col}_u" in df.columns:
            df[col] = df[col].fillna(df[f"{col}_u"])

    # Label efektif: pakai sentimen_aktual jika ada, jika tidak pakai sentimen_prediksi
    aktual = df["sentimen_aktual"].replace({"": None, "nan": None, "None": None})
    pred = df["sentimen_prediksi"].replace({"": None, "nan": None, "None": None})
    df["sentimen_efektif"] = aktual.combine_first(pred)
    df["sumber_label"] = aktual.notna().map(lambda ada: "Dataset" if ada else "Prediksi Model")
    return df, df_prod


def ringkasan_sentimen(df: pd.DataFrame) -> Dict[str, Any]:
    jumlah = {label: 0 for label in LABEL_SENTIMEN}
    if not df.empty and "sentimen_efektif" in df.columns:
        vc = df["sentimen_efektif"].value_counts().to_dict()
        for label in LABEL_SENTIMEN:
            jumlah[label] = int(vc.get(label, 0))
    return _hitung_persentase(jumlah)


def _analisis_kelompok(df: pd.DataFrame, kolom: str, extra_paket: bool = False) -> List[Dict[str, Any]]:
    if df.empty or kolom not in df.columns:
        return []

    sub = df.copy()
    sub[kolom] = sub[kolom].fillna("").astype(str).str.strip()
    if kolom == "aspek_utama":
        sub = sub[sub[kolom] != ""]
    else:
        sub.loc[sub[kolom] == "", kolom] = "Tidak diketahui"

    if sub.empty:
        return []

    hasil = []
    for nama, grp in sub.groupby(kolom):
        vc = grp["sentimen_efektif"].value_counts().to_dict()
        jumlah = {lbl: int(vc.get(lbl, 0)) for lbl in LABEL_SENTIMEN}
        item: Dict[str, Any] = {kolom: str(nama)}
        if extra_paket and "paket_produk" in grp.columns:
            pks = sorted({str(x).strip() for x in grp["paket_produk"].dropna() if str(x).strip() not in ("", "-", "nan")})
            item["variasi_paket"] = ", ".join(pks) if pks else "-"
        item.update(_hitung_persentase(jumlah))
        hasil.append(item)

    hasil.sort(key=lambda x: (-x["total"], -x["persen"]["Negatif"]))
    return hasil


def analisis_produk(df: pd.DataFrame) -> List[Dict[str, Any]]:
    return _analisis_kelompok(df, "nama_produk", extra_paket=True)


def analisis_kategori(df: pd.DataFrame) -> List[Dict[str, Any]]:
    return _analisis_kelompok(df, "kategori_produk")


def analisis_kanal(df: pd.DataFrame) -> List[Dict[str, Any]]:
    return _analisis_kelompok(df, "tempat_pembelian")


def analisis_aspek(df: pd.DataFrame) -> List[Dict[str, Any]]:
    return _analisis_kelompok(df, "aspek_utama")


def _rekomendasi_kelompok(data: List[Dict[str, Any]], nama_kolom: str, jenis: str) -> List[str]:
    hasil: List[str] = []
    for item in data:
        nama = item.get(nama_kolom) or "Tidak diketahui"
        total = int(item.get("total", 0))
        negatif = int(item.get("jumlah", {}).get("Negatif", 0))
        persen = float(item.get("persen", {}).get("Negatif", 0))
        if total < MINIMAL_ULASAN:
            continue
        if persen >= BATAS_SENTIMEN_NEGATIF:
            hasil.append(
                f"{jenis} '{nama}' perlu dievaluasi. "
                f"Terdapat {negatif} ulasan negatif dari {total} ulasan "
                f"({persen}%). Periksa keluhan pelanggan pada kelompok ini."
            )
    return hasil


def buat_rekomendasi_lengkap(
    ringkasan: Dict[str, Any],
    produk: List[Dict[str, Any]],
    kategori: List[Dict[str, Any]],
    kanal: List[Dict[str, Any]],
    aspek: List[Dict[str, Any]],
) -> List[str]:
    rekomendasi: List[str] = []
    total = int(ringkasan.get("total", 0))
    jumlah = ringkasan.get("jumlah", {})
    persen = ringkasan.get("persen", {})

    if total == 0:
        return ["Belum ada ulasan yang dapat dianalisis."]

    rekomendasi.append(
        f"Dari {total} ulasan, sentimen positif berjumlah "
        f"{jumlah.get('Positif', 0)} ({persen.get('Positif', 0)}%), "
        f"netral {jumlah.get('Netral', 0)} ({persen.get('Netral', 0)}%), "
        f"dan negatif {jumlah.get('Negatif', 0)} ({persen.get('Negatif', 0)}%)."
    )
    rekomendasi.extend(_rekomendasi_kelompok(produk, "nama_produk", "Produk"))
    rekomendasi.extend(_rekomendasi_kelompok(kategori, "kategori_produk", "Kategori"))
    rekomendasi.extend(_rekomendasi_kelompok(kanal, "tempat_pembelian", "Kanal pembelian"))
    rekomendasi.extend(_rekomendasi_kelompok(aspek, "aspek_utama", "Aspek"))

    if len(rekomendasi) == 1:
        rekomendasi.append(
            "Belum ditemukan kelompok dengan minimal 3 ulasan dan persentase sentimen negatif mencapai 25%. "
            "Tetap pantau ulasan pelanggan secara berkala."
        )

    rekomendasi.append(
        "Prioritaskan pemeriksaan pada kelompok dengan keluhan terbanyak. "
        "Periksa isi ulasan sebelum menentukan tindakan."
    )
    return rekomendasi


def daftar_produk_ui(df_prod: pd.DataFrame) -> List[Dict[str, Any]]:
    if df_prod.empty:
        return []
    df_s = df_prod.sort_values(["kategori_produk", "nama_produk", "isi_produk"])
    return [
        {
            "id_produk": str(r.id_produk),
            "nama_produk": str(r.nama_produk),
            "kategori_produk": str(r.kategori_produk),
            "paket_produk": "-" if pd.isna(getattr(r, "paket_produk", "-")) else str(getattr(r, "paket_produk", "-")),
            "isi_produk": int(r.isi_produk),
            "harga_produk": int(round(float(r.harga_produk))),
        }
        for r in df_s.itertuples()
    ]


def daftar_ulasan_ui(df: pd.DataFrame, limit: int = 250) -> List[Dict[str, Any]]:
    if df.empty:
        return []
    df_s = df.sort_values("id_ulasan", ascending=False).head(limit)
    out = []
    for r in df_s.itertuples():
        tgl = getattr(r, "tanggal_ulasan", None)
        tgl_str = str(tgl)[:10] if pd.notna(tgl) and str(tgl).strip() else "-"
        rat = getattr(r, "rating", None)
        skor = getattr(r, "skor_keyakinan", None)
        isi = getattr(r, "isi_produk", 0)
        out.append({
            "id_ulasan": str(r.id_ulasan),
            "tanggal_ulasan": tgl_str,
            "tempat_pembelian": "-" if pd.isna(getattr(r, "tempat_pembelian", None)) or not str(getattr(r, "tempat_pembelian", "")).strip() else str(r.tempat_pembelian),
            "nama_pelanggan": "Anonim" if pd.isna(getattr(r, "nama_pelanggan", None)) or not str(getattr(r, "nama_pelanggan", "")).strip() else str(r.nama_pelanggan),
            "id_produk": str(r.id_produk),
            "nama_produk": str(getattr(r, "nama_produk", r.id_produk) or r.id_produk),
            "kategori_produk": str(getattr(r, "kategori_produk", "-") or "-"),
            "isi_produk": int(round(float(isi))) if pd.notna(isi) else 0,
            "rating": int(round(float(rat))) if pd.notna(rat) else None,
            "teks_ulasan": str(r.teks_ulasan),
            "sentimen": str(getattr(r, "sentimen_efektif", "Netral") or "Netral"),
            "sumber_label": str(getattr(r, "sumber_label", "Dataset")),
            "skor_keyakinan": round(float(skor) * 100.0, 1) if pd.notna(skor) else None,
            "aspek_utama": "-" if pd.isna(getattr(r, "aspek_utama", None)) or not str(getattr(r, "aspek_utama", "")).strip() else str(r.aspek_utama),
        })
    return out