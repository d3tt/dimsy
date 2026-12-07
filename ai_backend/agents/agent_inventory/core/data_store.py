"""
Agent Inventori — Modul Inti 1: Data Store & Status Stok Gudang
Memuat 6 tabel operasional (MySQL 'dimsy' / fallback Excel) dan menghitung
status stok bahan baku (Kritis, Waspada, Aman).
"""
from __future__ import annotations

import json
from typing import Any, Dict, List

import numpy as np
import pandas as pd

from ai_backend.data_loader import (
    cari_file_data,
    muat_data_produk,
    muat_hpp_produk,
    muat_komposisi_produk,
    muat_penjualan_produk,
    muat_stok_gudang,
    muat_stok_kapasitas,
)

STAND = ["SP", "Batu Aji"]
POOL_MIN, POOL_MAX, FAKTOR_MIN, FAKTOR_MAX = 50, 3000, 0.3, 3.0


def muat_data(path=None):
    try:
        pj = muat_penjualan_produk().copy()
        pr = muat_data_produk().copy()
        hp = muat_hpp_produk()[["id_produk", "total_hpp_aktual"]].copy()
        kap_df = muat_stok_kapasitas().copy()
    except Exception:
        excel_path = path or cari_file_data("stok_gudang_dummy")
        pj = pd.read_excel(excel_path, "fix_data_penjualan_produk")
        pr = pd.read_excel(excel_path, "fix_data_produk")
        hp = pd.read_excel(excel_path, "hpp_produk_aktual")[["id_produk", "total_hpp_aktual"]]
        kap_df = pd.read_excel(excel_path, "stok_kapasitas_dummy")

    pj["tempat"] = pj["tempat_penjualan"].astype(str).str.strip()
    pj["tanggal"] = pd.to_datetime(pj["tanggal_penjualan"]).dt.normalize()
    pj = pj[pj["tanggal"].dt.month != 10].copy()

    pr = pr.merge(hp, on="id_produk", how="left")
    pr["hpp"] = pd.to_numeric(pr["total_hpp_aktual"], errors="coerce").fillna(0.0).astype(float)
    pr["harga_produk"] = pd.to_numeric(pr["harga_produk"], errors="coerce").fillna(0.0).astype(float)
    pr["isi_produk"] = pd.to_numeric(pr["isi_produk"], errors="coerce").fillna(1.0).astype(float)

    kap_df["nilai_parameter"] = pd.to_numeric(kap_df["nilai_parameter"], errors="coerce")
    kap = kap_df.set_index("nama_parameter")["nilai_parameter"]
    return pj, pr, kap


def muat_stok(path=None):
    try:
        sg = muat_stok_gudang().copy()
    except Exception:
        excel_path = path or cari_file_data("stok_gudang_dummy")
        sg = pd.read_excel(excel_path, "stok_gudang_dummy")

    sg = sg.rename(
        columns={
            "nama_bahan_baku": "bahan",
            "stok_aktual": "stok",
            "stok_minimum": "minimum",
            "status_stok": "status_sheet",
            "update_terakhir": "update",
        }
    )
    sg["id_bahan"] = sg["id_bahan"].astype(str).str.strip()
    sg["bahan"] = sg["bahan"].astype(str).str.strip()
    sg["kategori"] = sg["kategori"].astype(str).str.strip()
    sg["satuan"] = sg["satuan"].astype(str).str.strip()
    sg["stok"] = pd.to_numeric(sg["stok"], errors="coerce").fillna(0.0)
    sg["minimum"] = pd.to_numeric(sg["minimum"], errors="coerce").replace(0, np.nan)
    sg["update"] = pd.to_datetime(sg["update"], errors="coerce")
    sg["rasio"] = (sg["stok"] / sg["minimum"]).fillna(0.0)
    sg["status"] = np.select([sg["rasio"] < 1.0, sg["rasio"] < 1.5], ["Kritis", "Waspada"], "Aman")
    return sg.reset_index(drop=True)


def muat_komposisi(path=None, pr_df=None):
    try:
        k = muat_komposisi_produk().copy()
    except Exception:
        excel_path = path or cari_file_data("komposisi_produk")
        k = pd.read_excel(excel_path, "komposisi_produk")

    k["id_produk"] = k["id_produk"].astype(str).str.strip()
    k["id_bahan"] = k["id_bahan"].astype(str).str.strip()
    k["jumlah_pemakaian"] = pd.to_numeric(k["jumlah_pemakaian"], errors="coerce").fillna(0.0)

    komp = k.pivot_table(
        index="id_produk",
        columns="id_bahan",
        values="jumlah_pemakaian",
        aggfunc="sum",
        fill_value=0.0,
    )
    rel = (
        k[["id_produk", "id_bahan"]]
        .drop_duplicates()
        .merge(
            pr_df[["id_produk", "kategori_produk", "nama_produk", "paket_produk", "isi_produk", "harga_produk"]],
            on="id_produk",
            how="inner",
        )
    )
    satuan_pakai = k.drop_duplicates("id_bahan").set_index("id_bahan")["satuan_pemakaian"]
    return komp, rel, satuan_pakai


pj, pr, kap = muat_data()
STOK = muat_stok()
KOMP_BAHAN, REL, SATUAN_PAKAI = muat_komposisi(pr_df=pr)
STOK_BAHAN = STOK.set_index("id_bahan")["stok"].reindex(KOMP_BAHAN.columns).fillna(0.0)

STATUS_BAHAN: Dict[str, str] = STOK.set_index("id_bahan")["status"].to_dict()
KAT_BAHAN: Dict[str, str] = STOK.set_index("id_bahan")["kategori"].to_dict()
NAMA_BAHAN: Dict[str, str] = STOK.set_index("id_bahan")["bahan"].to_dict()

POOL_STANDAR = float(kap.get("estimasi_produksi_dapur_weekday", 461.0))
KAP_SP = float(kap.get("kapasitas_maks_stand_sp", 80.0))
KAP_BATU_AJI = float(kap.get("kapasitas_maks_stand_batu_aji", 60.0))


def tanggal_stok_terbaru() -> str:
    mx = STOK["update"].max()
    return str(mx.date()) if pd.notna(mx) else "-"


def status_stok_records(hanya_bermasalah: bool = False) -> List[Dict[str, Any]]:
    t = STOK[STOK["status"] != "Aman"] if hanya_bermasalah else STOK
    hasil = []
    for r in t.sort_values(["rasio", "bahan"]).itertuples():
        min_val = 0 if pd.isna(r.minimum) else int(round(float(r.minimum)))
        hasil.append({
            "id_bahan": str(r.id_bahan),
            "bahan": str(r.bahan),
            "kategori": str(r.kategori),
            "stok": int(round(float(r.stok))),
            "minimum": min_val,
            "satuan": str(r.satuan),
            "rasio": round(float(r.rasio), 2),
            "status": str(r.status),
        })
    return hasil


def status_stok_json(hanya_bermasalah: bool = True) -> str:
    return json.dumps(
        {
            "tanggal_stok": tanggal_stok_terbaru(),
            "jumlah_bahan": len(STOK),
            "bahan": status_stok_records(hanya_bermasalah=hanya_bermasalah),
        },
        ensure_ascii=False,
    )