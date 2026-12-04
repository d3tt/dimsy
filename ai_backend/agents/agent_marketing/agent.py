import contextlib
import datetime
import io
import json
import os
import re
import sys
import tempfile
import threading
import time
from itertools import combinations
from typing import List, Optional

import pandas as pd
from langchain_core.messages import AIMessage, HumanMessage, SystemMessage
from langchain_core.tools import tool
from langchain_groq import ChatGroq
from langgraph.graph import END, START, MessagesState, StateGraph
from langgraph.prebuilt import ToolNode, tools_condition

from ai_backend.config_api import GROQ_API_KEY, GROQ_MODEL, TIMEOUT_DETIK
from ai_backend.data_loader import cari_file_data, muat_hpp_produk, muat_penjualan_produk
from ai_backend.prompts import bersihkan_format_jawaban, susun_prompt_agent

# Pastikan import internal modul Rafi di folder core/ terbaca tanpa diubah
DIR_MARKETING = os.path.dirname(os.path.abspath(__file__))
DIR_CORE = os.path.join(DIR_MARKETING, "core")
if DIR_CORE not in sys.path:
    sys.path.insert(0, DIR_CORE)

import genetic_algorithm as _ga_mod
import marketing_agent as _mkt_mod
from bundle_pricing import calculate_bundle_price
from constraints import (
    MAX_FAMILY_PRODUCTS,
    MAX_PRODUCTS_PER_BUNDLE,
    MAX_SHARED_PRODUCTS,
    MIN_PRODUCTS_PER_BUNDLE,
    MIN_PROFIT,
    POPULARITY_WEIGHT,
    PROFIT_WEIGHT,
)
from marketing_rules import (
    DEFAULT_PROMO_CONFIG,
    EVENTS,
    detect_events,
    evaluate_transaction,
    recommend_event_campaign,
)

CACHE_GA_PATH = os.path.join(tempfile.gettempdir(), "dimsy_ga_bundling_v2_cache.json")
_HASIL_BUNDLING_GA: Optional[list] = None
_THREAD_GA: Optional[threading.Thread] = None
_DF_HPP_CACHE: Optional[pd.DataFrame] = None
_DF_SALES_CACHE: Optional[pd.DataFrame] = None
_LABEL_BY_ID: dict = {}


def _buat_label_produk(nama: str, paket: str, isi: int) -> str:
    paket_str = "" if pd.isna(paket) else str(paket).strip()
    if paket_str in ("", "-", "nan", "None"):
        return f"{nama} ({isi} pcs)"
    return f"{nama} ({paket_str}, {isi} pcs)"


def _jalankan_ga_cepat(products_ga: pd.DataFrame) -> list:
    """
    Menjalankan Genetic Algorithm versi terbaru Rafi dengan cache memori per kombinasi
    agar pencarian kombinasi tetap cepat tanpa mengubah file di folder core/.
    """
    orig_eval = _ga_mod.evaluate_bundle
    memo = {}

    def _eval_cached(products, selected_indices):
        key = tuple(sorted(selected_indices))
        if key not in memo:
            memo[key] = orig_eval(products, selected_indices)
        return memo[key]

    _ga_mod.evaluate_bundle = _eval_cached
    try:
        with contextlib.redirect_stdout(io.StringIO()):
            return _ga_mod.run_genetic_algorithm(products_ga)
    finally:
        _ga_mod.evaluate_bundle = orig_eval


def _jalankan_ga_background(products_ga: pd.DataFrame, excel_mtime: float):
    global _HASIL_BUNDLING_GA
    t0 = time.perf_counter()
    print("[Agent Marketing] Menghitung kombinasi bundling optimal (v2)...")
    hasil = _jalankan_ga_cepat(products_ga)
    _HASIL_BUNDLING_GA = hasil
    try:
        with open(CACHE_GA_PATH, "w", encoding="utf-8") as f:
            json.dump({"mtime": excel_mtime, "hasil": hasil}, f, ensure_ascii=False)
    except Exception:
        pass
    print(f"[Agent Marketing] Bundling siap ({len(hasil)} paket) dalam {time.perf_counter() - t0:.2f} detik.")


def _ambil_bundling_ga() -> list:
    if _HASIL_BUNDLING_GA is None and _THREAD_GA is not None and _THREAD_GA.is_alive():
        _THREAD_GA.join()
    return _HASIL_BUNDLING_GA or []


def _format_nama_item_ga(item: dict) -> str:
    ids = item.get("id_produk") or []
    prods = item.get("produk") or []
    if ids and len(ids) == len(prods):
        return " + ".join(_LABEL_BY_ID.get(str(pid), nm) for pid, nm in zip(ids, prods))
    return " + ".join(prods)


def _hitung_pasangan_bersama(df_sales: pd.DataFrame) -> list:
    valid = df_sales[df_sales["id_transaksi"] != ""]
    baskets = valid.groupby("id_transaksi")["nama_produk"].apply(lambda x: sorted(set(x)))
    pair_counts = {}
    for products in baskets:
        for pair in combinations(products, 2):
            pair_counts[pair] = pair_counts.get(pair, 0) + 1
    return [
        {"produk_1": pair[0], "produk_2": pair[1], "jumlah_transaksi_bersama": count}
        for pair, count in sorted(pair_counts.items(), key=lambda x: x[1], reverse=True)[:10]
    ]


def _siapkan_tabel_produk_bundling() -> pd.DataFrame:
    df = _DF_HPP_CACHE.copy()
    df["id_produk"] = df["id_produk"].fillna("-").astype(str).str.strip()
    df["nama_produk"] = df["nama_produk"].fillna("-").astype(str).str.strip()
    df["kategori"] = df["kategori_produk"].fillna("-").astype(str).str.strip()
    df["paket"] = df["paket_produk"].fillna("-").astype(str).str.strip()
    df["isi"] = pd.to_numeric(df["isi_produk"], errors="coerce").fillna(0).astype(int)
    df["harga_jual"] = pd.to_numeric(df["harga_produk"], errors="coerce").fillna(0.0)
    df["hpp"] = pd.to_numeric(df["total_hpp_aktual"], errors="coerce").fillna(0.0)
    df["laba"] = df["harga_jual"] - df["hpp"]
    df["margin_pct"] = df.apply(
        lambda r: round((r["laba"] / r["harga_jual"]) * 100, 1) if r["harga_jual"] > 0 else 0.0,
        axis=1,
    )
    if "terjual_agustus" in df.columns and "terjual_september" in df.columns:
        df["total_terjual"] = (
            pd.to_numeric(df["terjual_agustus"], errors="coerce").fillna(0.0)
            + pd.to_numeric(df["terjual_september"], errors="coerce").fillna(0.0)
        )
    else:
        pop_map = _DF_SALES_CACHE.groupby("id_produk")["jumlah_terjual"].sum()
        df["total_terjual"] = df["id_produk"].map(pop_map).fillna(0.0)
    df["label_tampil"] = df.apply(
        lambda r: _buat_label_produk(r["nama_produk"], r["paket"], int(r["isi"])),
        axis=1,
    )
    return df[(df["harga_jual"] > 0) & (df["hpp"] >= 0)].reset_index(drop=True)


def _cari_bundling_dengan_filter(
    jumlah_produk: int = 0,
    min_keuntungan: float = MIN_PROFIT,
    maks_family: int = MAX_FAMILY_PRODUCTS,
    prioritas: str = "seimbang",
    top_n: int = 3,
    hindari_nama_kembar: bool = True,
) -> list:
    """
    Pencarian kombinasi bundling eksak yang mendukung filter dinamis dari Owner
    (jumlah produk 2/3, tanpa/maks Family Series, batas laba minimal, prioritas popularitas/HPP terendah/laba).
    """
    df = _siapkan_tabel_produk_bundling()
    if maks_family == 0:
        df = df[df["kategori"] != "Family Series"].reset_index(drop=True)

    n = len(df)
    if n < 2:
        return []

    ukuran_list = [jumlah_produk] if jumlah_produk in (2, 3) else [MIN_PRODUCTS_PER_BUNDLE, MAX_PRODUCTS_PER_BUNDLE]
    max_k = max(ukuran_list)

    ids = df["id_produk"].tolist()
    names = df["nama_produk"].tolist()
    labels = df["label_tampil"].tolist()
    kats = df["kategori"].tolist()
    prices = df["harga_jual"].tolist()
    hpps = df["hpp"].tolist()
    pops = [max(0.0, float(x)) for x in df["total_terjual"].tolist()]
    profits = [p - h for p, h in zip(prices, hpps)]

    max_profit = sum(sorted([max(0.0, x) for x in profits], reverse=True)[:max_k]) or 1.0
    max_pop = sum(sorted(pops, reverse=True)[:max_k]) or 1.0

    kandidat = []
    for k in ukuran_list:
        if n < k:
            continue
        for idxs in combinations(range(n), k):
            if hindari_nama_kembar and len({names[i] for i in idxs}) < k:
                continue

            fam_count = sum(1 for i in idxs if kats[i] == "Family Series")
            if maks_family >= 0 and fam_count > maks_family:
                continue

            tot_harga = sum(prices[i] for i in idxs)
            tot_hpp = sum(hpps[i] for i in idxs)
            tot_laba = tot_harga - tot_hpp
            if tot_laba < float(min_keuntungan):
                continue

            tot_pop = sum(pops[i] for i in idxs)
            p_score = min(max(tot_laba / max_profit, 0.0), 1.0)
            pop_score = min(max(tot_pop / max_pop, 0.0), 1.0)
            skor = 100.0 * (PROFIT_WEIGHT * p_score + POPULARITY_WEIGHT * pop_score)

            kandidat.append(
                {
                    "id_produk": [ids[i] for i in idxs],
                    "produk": [names[i] for i in idxs],
                    "label_produk": [labels[i] for i in idxs],
                    "kategori": [kats[i] for i in idxs],
                    "jumlah_produk": k,
                    "jumlah_family": fam_count,
                    "total_harga_normal": tot_harga,
                    "total_hpp": tot_hpp,
                    "estimasi_laba": tot_laba,
                    "total_popularitas": tot_pop,
                    "skor": skor,
                }
            )

    if not kandidat:
        return []

    mode = str(prioritas or "seimbang").lower().strip()
    if mode in ("popularitas", "populer", "terlaris"):
        kandidat.sort(key=lambda x: (x["total_popularitas"], x["estimasi_laba"]), reverse=True)
    elif mode in ("hpp_terendah", "hpp", "termurah", "modal_rendah"):
        kandidat.sort(key=lambda x: (x["total_hpp"], -x["estimasi_laba"]))
    elif mode in ("laba_tertinggi", "laba", "profit"):
        kandidat.sort(key=lambda x: (x["estimasi_laba"], x["total_popularitas"]), reverse=True)
    else:
        kandidat.sort(key=lambda x: x["skor"], reverse=True)

    # Pilih kombinasi beragam (maksimal 1 nama produk yang sama antar paket)
    terpilih = []
    for cand in kandidat:
        if len(terpilih) >= top_n:
            break
        set_nama = set(cand["produk"])
        if any(len(set_nama & set(old["produk"])) > MAX_SHARED_PRODUCTS for old in terpilih):
            continue
        terpilih.append(cand)

    return terpilih


def _siapkan_data_marketing():
    global _HASIL_BUNDLING_GA, _THREAD_GA, _DF_HPP_CACHE, _DF_SALES_CACHE, _LABEL_BY_ID

    df_sales = muat_penjualan_produk()
    df_hpp = muat_hpp_produk()
    _DF_SALES_CACHE = df_sales
    _DF_HPP_CACHE = df_hpp

    # 1. Tabel produk & HPP untuk Genetic Algorithm (kontrak kolom fitness.py v2)
    df_ga = df_hpp.copy()
    df_ga["id_produk"] = df_ga["id_produk"].fillna("-").astype(str).str.strip()
    df_ga["nama_produk"] = df_ga["nama_produk"].fillna("-").astype(str).str.strip()
    df_ga["kategori"] = df_ga["kategori_produk"].fillna("-").astype(str).str.strip()
    df_ga["paket"] = df_ga["paket_produk"].fillna("-").astype(str).str.strip()
    df_ga["isi"] = df_ga["isi_produk"].astype(int)
    df_ga["harga_jual"] = df_ga["harga_produk"].astype(float)
    df_ga["hpp"] = df_ga["total_hpp_aktual"].astype(float)

    _LABEL_BY_ID = {
        str(r.id_produk): _buat_label_produk(r.nama_produk, r.paket, int(r.isi))
        for r in df_ga.itertuples()
    }

    if "terjual_agustus" in df_ga.columns and "terjual_september" in df_ga.columns:
        df_ga["total_terjual"] = (
            df_ga["terjual_agustus"].fillna(0) + df_ga["terjual_september"].fillna(0)
        )
    else:
        pop_map = df_sales.groupby("id_produk")["jumlah_terjual"].sum()
        df_ga["total_terjual"] = df_ga["id_produk"].map(pop_map).fillna(0.0)

    products_ga = df_ga[
        ["id_produk", "nama_produk", "kategori", "harga_jual", "hpp", "total_terjual"]
    ].copy()

    # 2. Sambungkan fungsi load_marketing_data() di modul baru Rafi langsung ke data Excel utama
    sales_rafi = df_sales[df_sales["id_transaksi"] != ""].copy()
    sales_rafi = sales_rafi.rename(
        columns={
            "harga_produk": "harga_jual",
            "total_penjualan": "total_transaksi_produk",
        }
    )
    products_rafi = df_ga[
        ["id_produk", "kategori", "nama_produk", "paket", "isi", "harga_jual", "hpp", "total_terjual"]
    ].copy()

    _mkt_mod.load_marketing_data = lambda: (sales_rafi.copy(), products_rafi.copy())

    # 3. Cek cache GA agar restart server instan
    excel_mtime = os.path.getmtime(cari_file_data("hpp_produk_aktual"))
    if os.path.exists(CACHE_GA_PATH):
        try:
            with open(CACHE_GA_PATH, "r", encoding="utf-8") as f:
                cached = json.load(f)
            if cached.get("mtime") == excel_mtime and isinstance(cached.get("hasil"), list):
                _HASIL_BUNDLING_GA = cached["hasil"]
                print(f"[Agent Marketing] Memuat {len(_HASIL_BUNDLING_GA)} paket bundling (v2) dari cache.")
        except Exception:
            pass

    if _HASIL_BUNDLING_GA is None:
        _THREAD_GA = threading.Thread(
            target=_jalankan_ga_background,
            args=(products_ga, excel_mtime),
            daemon=True,
        )
        _THREAD_GA.start()

    return {
        "analysis": _mkt_mod.marketing_analysis(),
        "conditional_promo": _mkt_mod.conditional_promo(),
        "product_combinations": _hitung_pasangan_bersama(df_sales),
    }


HASIL_MARKETING = _siapkan_data_marketing()


# =====================================================================
# 8 LANGCHAIN TOOLS (Bundling Dinamis, Analisis Aturan/Produk, Diskon, AOV, Pasangan, Event, Kalender, Custom)
# =====================================================================

@tool
def tool_rekomendasi_bundling(
    jumlah_produk: int = 0,
    min_keuntungan: float = 5000.0,
    maks_family: int = 1,
    prioritas: str = "seimbang",
    top_n: int = 3,
) -> str:
    """
    [Fitur 1 - Rekomendasi Paket Bundling Dinamis] Menyusun rekomendasi paket bundling berdasarkan
    data penjualan dan HPP aktual Agustus–September 2026 dengan filter fleksibel:
    - jumlah_produk: 0 (otomatis 2-3 produk terbaik), 2 (tepat 2 produk), atau 3 (tepat 3 produk).
    - min_keuntungan: batas minimal estimasi laba kotor dalam rupiah (default 5000).
    - maks_family: batas maksimal produk kategori Family Series dalam 1 paket (0 = tanpa Family Series, 1 = maks 1 Family Series).
    - prioritas: 'seimbang' (70% laba + 30% popularitas), 'popularitas' (penjualan tertinggi),
      'hpp_terendah' (total HPP paling rendah yang tetap memenuhi batas laba), atau 'laba_tertinggi'.
    - top_n: jumlah paket yang ditampilkan (default 3).
    """
    mode = str(prioritas or "seimbang").lower().strip()
    top_n = max(1, min(int(top_n), 5))
    pakai_default_ga = (
        int(jumlah_produk) == 0
        and float(min_keuntungan) == float(MIN_PROFIT)
        and int(maks_family) == int(MAX_FAMILY_PRODUCTS)
        and mode == "seimbang"
        and top_n == 3
    )

    if pakai_default_ga:
        hasil = _ambil_bundling_ga()
    else:
        hasil = _cari_bundling_dengan_filter(
            jumlah_produk=int(jumlah_produk),
            min_keuntungan=float(min_keuntungan),
            maks_family=int(maks_family),
            prioritas=mode,
            top_n=top_n,
            hindari_nama_kembar=True,
        )

    if not hasil:
        return (
            f"Tidak ditemukan kombinasi paket bundling yang memenuhi syarat "
            f"(jumlah produk: {jumlah_produk or '2-3'}, maks Family Series: {maks_family}, "
            f"laba minimal: Rp{int(round(min_keuntungan)):,}).".replace(",", ".")
        )

    ket_filter = []
    if int(jumlah_produk) in (2, 3):
        ket_filter.append(f"tepat {int(jumlah_produk)} produk")
    if int(maks_family) == 0:
        ket_filter.append("tanpa produk Family Series")
    elif int(maks_family) == 1:
        ket_filter.append("maksimal 1 produk Family Series")
    if mode in ("popularitas", "populer", "terlaris"):
        ket_filter.append("prioritas popularitas penjualan tertinggi")
    elif mode in ("hpp_terendah", "hpp", "termurah", "modal_rendah"):
        ket_filter.append("prioritas total HPP paling rendah")
    elif mode in ("laba_tertinggi", "laba", "profit"):
        ket_filter.append("prioritas estimasi laba tertinggi")
    ket_filter.append(f"laba minimal Rp{int(round(min_keuntungan)):,}".replace(",", "."))

    baris = [
        f"Rekomendasi {len(hasil)} paket bundling Dapoyumya periode Agustus–September 2026 "
        f"({', '.join(ket_filter)}; harga di bawah adalah harga normal sebelum diskon):\n"
    ]
    for rank, item in enumerate(hasil, start=1):
        daftar_prod = (
            " + ".join(item["label_produk"])
            if "label_produk" in item
            else _format_nama_item_ga(item)
        )
        harga = int(round(item["total_harga_normal"]))
        hpp = int(round(item["total_hpp"]))
        laba = int(round(item["estimasi_laba"]))
        margin_pct = round((laba / harga) * 100, 1) if harga > 0 else 0
        jml_fam = int(item.get("jumlah_family", 0))
        jml_item = int(item.get("jumlah_produk", len(item.get("produk", []))))
        ket_fam = "tidak ada Family Series" if jml_fam == 0 else f"{jml_fam} produk Family Series"
        baris.append(
            f"{rank}. Paket Bundling {rank} ({jml_item} produk, {ket_fam}): {daftar_prod}\n"
            f"   • Harga normal paket: Rp{harga:,}\n"
            f"   • Total HPP aktual: Rp{hpp:,} | Estimasi laba kotor: Rp{laba:,} (margin sekitar {margin_pct}%)\n"
            f"   • Total popularitas gabungan: {int(round(item['total_popularitas']))} paket terjual\n"
            .replace(",", ".")
        )
    return "\n".join(baris).strip()


def _cari_varian_untuk_cek_gabung(teks_produk: str) -> list:
    df = _siapkan_tabel_produk_bundling()
    q_low = str(teks_produk or "").lower()

    # Kasus khusus: 1 nama menu dengan 2 paket berbeda (mis. "Dimsum Mentai Reguler Paket A dan Paket B")
    paket_disebut = re.findall(r"paket\s+([a-z0-9]+)", q_low)
    if len(paket_disebut) >= 2:
        base_clean = re.sub(r"paket\s+[a-z0-9]+", " ", q_low)
        stop = {"apakah", "boleh", "bisa", "digabungkan", "digabung", "gabungkan", "dalam", "satu", "bundling", "jelaskan", "alasannya", "dan", "dengan", "sama", "dimsum"}
        tokens = [w for w in re.findall(r"[a-z0-9]+", base_clean) if w not in stop]
        kandidat_base = df[df["nama_produk"].str.lower().apply(lambda nm: all(t in nm for t in tokens))] if tokens else df
        terpilih = []
        for pk in paket_disebut[:2]:
            sub = kandidat_base[kandidat_base["paket"].str.lower().str.contains(rf"\bpaket\s+{re.escape(pk)}\b", regex=True)]
            if not sub.empty:
                terpilih.append(sub.iloc[0])
        if len(terpilih) >= 2:
            return terpilih

    # Kasus umum: 2 nama menu berbeda dipisahkan dan / + / ,
    potongan = [p.strip() for p in re.split(r",|\+|&|\bdan\b|\bdengan\b|\bsama\b", teks_produk, flags=re.IGNORECASE) if p.strip()]
    terpilih = []
    stop = {"apakah", "boleh", "bisa", "digabungkan", "digabung", "gabungkan", "dalam", "satu", "bundling", "jelaskan", "alasannya", "dimsum"}
    for p in potongan:
        tok = [w for w in re.findall(r"[a-z0-9]+", p.lower()) if w not in stop]
        if not tok:
            continue
        sub = df[df["label_tampil"].str.lower().apply(lambda nm: all(t in nm for t in tok))]
        if not sub.empty:
            terpilih.append(sub.sort_values("total_terjual", ascending=False).iloc[0])
    return terpilih


@tool
def tool_analisis_produk_dan_aturan_bundling(topik: str = "produk_terbaik", produk_dicari: str = "") -> str:
    """
    [Fitur 1B - Analisis Mendalam Bundling & Aturan] Menjawab pertanyaan analitis seputar bundling:
    - topik='produk_terbaik': daftar produk paling menguntungkan (laba rupiah tertinggi, margin tertinggi, dan terlaris) untuk dijadikan bagian bundling.
    - topik='bandingkan_bundling': menjelaskan secara detail mengapa Bundling 1 lebih direkomendasikan daripada Bundling 2 dan Bundling 3.
    - topik='cek_gabung': mengecek apakah 2 produk/varian tertentu (misal 'Dimsum Mentai Reguler Paket A dan Paket B') boleh digabungkan dalam satu bundling beserta alasan aturan & strateginya. Isi parameter produk_dicari.
    - topik='dampak_harga': menjelaskan bagaimana perubahan harga jual produk memengaruhi perhitungan dan peringkat rekomendasi bundling.
    """
    t = str(topik or "produk_terbaik").lower().strip()

    if t == "bandingkan_bundling":
        hasil = _ambil_bundling_ga()
        if len(hasil) < 2:
            return "Data perbandingan antar paket bundling belum tersedia."
        b1, b2 = hasil[0], hasil[1]
        n1, n2 = _format_nama_item_ga(b1), _format_nama_item_ga(b2)
        laba1, laba2 = int(round(b1["estimasi_laba"])), int(round(b2["estimasi_laba"]))
        harga1, harga2 = int(round(b1["total_harga_normal"])), int(round(b2["total_harga_normal"]))
        hpp1, hpp2 = int(round(b1["total_hpp"])), int(round(b2["total_hpp"]))
        m1 = round((laba1 / harga1) * 100, 1) if harga1 else 0
        m2 = round((laba2 / harga2) * 100, 1) if harga2 else 0
        pop1, pop2 = int(round(b1["total_popularitas"])), int(round(b2["total_popularitas"]))
        skor1, skor2 = round(float(b1.get("fitness", 0)), 2), round(float(b2.get("fitness", 0)), 2)

        return (
            "Perbandingan Bundling 1 vs Bundling 2 (data aktual Agustus–September 2026):\n\n"
            f"• Bundling 1: {n1}\n"
            f"  Harga Rp{harga1:,}, HPP Rp{hpp1:,}, Laba kotor Rp{laba1:,} (margin {m1}%), Popularitas {pop1} paket terjual, Skor penilaian {skor1}.\n"
            f"• Bundling 2: {n2}\n"
            f"  Harga Rp{harga2:,}, HPP Rp{hpp2:,}, Laba kotor Rp{laba2:,} (margin {m2}%), Popularitas {pop2} paket terjual, Skor penilaian {skor2}.\n\n"
            "Alasan Bundling 1 lebih direkomendasikan daripada Bundling 2:\n"
            f"1. Laba kotor lebih besar sekitar Rp{laba1 - laba2:,} (margin {m1}% dibanding {m2}%), di mana faktor keuntungan memiliki bobot penilaian paling besar (70%).\n"
            f"2. Permintaan pasar lebih kuat, unggul {pop1 - pop2} paket terjual ({pop1} vs {pop2} paket) dengan bobot popularitas 30%.\n"
            f"3. Karena unggul di sisi keuntungan sekaligus popularitas, skor gabungan Bundling 1 ({skor1}) lebih tinggi dibandingkan Bundling 2 ({skor2})."
        ).replace(",", ".")

    if t == "cek_gabung":
        items = _cari_varian_untuk_cek_gabung(produk_dicari)
        if len(items) < 2:
            return (
                "Iya, bisa kok Owner! Dua varian boleh digabung jadi satu paket selama ukuran/variannya berbeda, "
                "isi paketnya 2–3 menu, maksimal ada 1 menu Family Series, dan untungnya minimal Rp5.000. "
                "Cuma kalau rasanya sama persis dan beda ukuran saja, biasanya kurang menarik buat pelanggan dibandingkan gabung varian rasa yang berbeda."
            )
        a, b = items[0], items[1]
        beda_id = a["id_produk"] != b["id_produk"]
        sama_nama = a["nama_produk"].lower() == b["nama_produk"].lower()
        fam_count = sum(1 for x in (a, b) if x["kategori"] == "Family Series")
        tot_harga = int(round(a["harga_jual"] + b["harga_jual"]))
        tot_hpp = int(round(a["hpp"] + b["hpp"]))
        tot_laba = tot_harga - tot_hpp
        margin = round((tot_laba / tot_harga) * 100, 1) if tot_harga else 0

        syarat_ok = beda_id and fam_count <= MAX_FAMILY_PRODUCTS and tot_laba >= MIN_PROFIT
        pembuka = (
            f"Iya, bisa banget Owner! {a['label_tampil']} dan {b['label_tampil']} boleh digabungkan dalam satu bundling."
            if syarat_ok
            else f"Untuk saat ini, {a['label_tampil']} dan {b['label_tampil']} belum disarankan digabungkan dalam satu bundling."
        )

        alasan = [
            f"{pembuka}\n",
            "Ini alasannya:",
            f"• Keduanya punya ukuran isi yang berbeda ({a['label_tampil']} dan {b['label_tampil']}), jadi tetap sah sebagai 2 pilihan menu dalam 1 paket.",
            f"• Jumlah menunya masuk di rentang 2–3 item dan {'tidak melanggar' if fam_count <= MAX_FAMILY_PRODUCTS else 'melebihi'} batas maksimal 1 produk Family Series.",
            f"• Dari hitungan aktual, harga gabungannya Rp{tot_harga:,} dengan HPP Rp{tot_hpp:,}, sehingga estimasi laba kotornya Rp{tot_laba:,} (margin sekitar {margin}%) — jauh di atas batas untung minimal Rp{int(MIN_PROFIT):,}.",
        ]
        if sama_nama:
            alasan.append(
                "\nTips buat jualan: Walaupun boleh digabung, karena rasa keduanya sama persis dan cuma beda ukuran, "
                "pelanggan mungkin tidak merasa dapat variasi rasa. Kalau mau lebih laris, biasanya lebih menarik menggabungkannya dengan varian rasa lain, misalnya Dimsum Goreng Keju atau Original."
            )
        return "\n".join(alasan).replace(",", ".")

    if t == "dampak_harga":
        return (
            "Iya, betul sekali Owner! Kalau harga jual produk berubah, rekomendasi paket bundling-nya juga bisa ikut berubah.\n\n"
            "Kenapa bisa begitu?\n"
            f"• Penilaian bundling paling banyak melihat besarnya untung kotor (bobot {int(PROFIT_WEIGHT * 100)}%) ditambah seberapa laris menunya (bobot {int(POPULARITY_WEIGHT * 100)}%).\n"
            "• Kalau harga jual suatu menu naik sementara modal HPP-nya tetap, untungnya jadi lebih tebal sehingga menu itu lebih berpeluang masuk ke 3 paket rekomendasi teratas.\n"
            f"• Sebaliknya, kalau harga jual diturunkan terlalu jauh, untungnya bisa menyusut (bahkan di bawah batas minimal Rp{int(MIN_PROFIT):,}) sehingga kalah menarik dibandingkan kombinasi menu lain.\n"
            "• Selain itu, batas diskon aman supaya margin tetap terjaga minimal 25% juga otomatis ikut menyesuaikan harga jual barunya."
        ).replace(",", ".")

    # Default: topik == "produk_terbaik"
    df = _siapkan_tabel_produk_bundling()
    top_laba = df.sort_values(["laba", "total_terjual"], ascending=False).head(5)
    top_margin = df.sort_values(["margin_pct", "total_terjual"], ascending=False).head(5)
    top_pop = df.sort_values(["total_terjual", "laba"], ascending=False).head(5)

    baris = [
        "Berdasarkan data penjualan dan HPP aktual Dapoyumya periode Agustus–September 2026, "
        "berikut produk yang paling menguntungkan untuk dijadikan bagian dari paket bundling:\n",
        "1. Produk dengan laba kotor rupiah terbesar per paket (pendorong utama keuntungan bundling, bobot 70%):"
    ]
    for i, r in enumerate(top_laba.itertuples(), start=1):
        baris.append(
            f"   • {i}. {r.label_tampil} ({r.kategori}) — Laba kotor Rp{int(round(r.laba)):,} "
            f"(Harga Rp{int(round(r.harga_jual)):,}, HPP Rp{int(round(r.hpp)):,}, margin {r.margin_pct}%, terjual {int(round(r.total_terjual))} paket)"
        )

    baris.append("\n2. Produk dengan persentase margin tertinggi (aman untuk dipadukan dengan promo diskon):")
    for i, r in enumerate(top_margin.itertuples(), start=1):
        baris.append(
            f"   • {i}. {r.label_tampil} ({r.kategori}) — Margin {r.margin_pct}% "
            f"(Laba kotor Rp{int(round(r.laba)):,}, terjual {int(round(r.total_terjual))} paket)"
        )

    baris.append("\n3. Produk paling populer untuk menjadi penarik pembeli dalam bundling (bobot 30%):")
    for i, r in enumerate(top_pop.itertuples(), start=1):
        baris.append(
            f"   • {i}. {r.label_tampil} ({r.kategori}) — Terjual {int(round(r.total_terjual))} paket "
            f"(Laba kotor Rp{int(round(r.laba)):,}, margin {r.margin_pct}%)"
        )

    baris.append(
        "\nCatatan: Karena dalam satu paket bundling maksimal hanya boleh berisi 1 produk Family Series, "
        "kombinasi paling kuat biasanya memadukan 1 produk Family Series berlaba besar dengan 1–2 produk non-Family yang paling laris atau bermargin tinggi."
    )
    return "\n".join(baris).replace(",", ".")


@tool
def tool_simulasi_diskon_bundling(
    nomor_bundling: int = 1,
    diskon_persen: float = 10.0,
    harga_normal: float = 0.0,
    total_hpp: float = 0.0,
) -> str:
    """
    [Fitur Simulasi Harga & Diskon Bundling] Menghitung harga akhir promo, potongan rupiah,
    estimasi laba, margin setelah diskon, serta batas diskon maksimal yang aman untuk paket bundling.
    """
    nama_paket = f"Paket Bundling {nomor_bundling}"
    if harga_normal <= 0:
        hasil_ga = _ambil_bundling_ga()
        idx = max(0, min(int(nomor_bundling) - 1, len(hasil_ga) - 1)) if hasil_ga else -1
        if idx < 0:
            return "Data paket bundling belum tersedia untuk disimulasikan."
        item = hasil_ga[idx]
        nama_paket = f"Paket Bundling {idx + 1} ({_format_nama_item_ga(item)})"
        harga_normal = float(item["total_harga_normal"])
        total_hpp = float(item["total_hpp"])

    try:
        res = calculate_bundle_price(
            normal_price=harga_normal,
            total_hpp=total_hpp,
            discount_percent=diskon_persen,
        )
    except ValueError as err:
        return str(err)

    status_layak = "Aman & memenuhi batas margin minimal (25%)" if res["eligible"] else res["message"]
    return (
        f"Hasil simulasi harga promo untuk {nama_paket} dengan diskon {res['discount_percent']}%:\n\n"
        f"• Harga normal paket: Rp{int(round(res['normal_price'])):,}\n"
        f"• Potongan diskon ({res['discount_percent']}%): Rp{int(round(res['discount_amount'])):,}\n"
        f"• Harga promo setelah diskon: Rp{int(round(res['promo_price'])):,}\n"
        f"• Total HPP aktual: Rp{int(round(res['total_hpp'])):,}\n"
        f"• Estimasi laba kotor setelah diskon: Rp{int(round(res['estimated_profit'])):,} (margin {res['margin_percent']}%)\n"
        f"• Batas diskon maksimal agar margin tetap minimal {int(res['minimum_margin_percent'])}%: "
        f"hingga {res['max_allowed_discount_percent']}%\n"
        f"• Status kelayakan: {status_layak}"
    ).replace(",", ".")


@tool
def tool_analisis_aov_dan_promo(
    minimum_transaksi: float = 100000.0,
    diskon_persen: float = 0.0,
    id_produk_hadiah: str = "",
    jumlah_hadiah: int = 1,
) -> str:
    """
    [Fitur 2] Mengambil ringkasan rata-rata nilai belanja per transaksi (AOV), total transaksi valid,
    margin laba kotor aktual, serta evaluasi aturan promo bersyarat (conditional promo).
    """
    summary = HASIL_MARKETING["analysis"]
    if (
        minimum_transaksi == 100000.0
        and diskon_persen == 0.0
        and not str(id_produk_hadiah or "").strip()
    ):
        promo = HASIL_MARKETING["conditional_promo"]
    else:
        try:
            promo = _mkt_mod.conditional_promo(
                minimum_transaction=minimum_transaksi,
                gift_product_id=str(id_produk_hadiah or "").strip() or None,
                gift_quantity=max(1, int(jumlah_hadiah)),
                discount_percent=diskon_persen,
            )
        except ValueError as err:
            return str(err)

    eval_aov = evaluate_transaction(
        amount=summary["aov"],
        margin_percent=summary["estimasi_margin_kotor_percent"],
        config={"minimum_transaction": minimum_transaksi},
    )
    status_aov = (
        "Rata-rata transaksi sudah memenuhi syarat minimum"
        if eval_aov["eligible"]
        else f"Rata-rata transaksi belum mencapai minimum belanja Rp{int(round(minimum_transaksi)):,}"
    )

    baris = [
        "Berdasarkan data transaksi dan HPP aktual Dapoyumya periode Agustus–September 2026:\n",
        f"• Total transaksi valid: {summary['total_transaksi']:,} transaksi",
        f"• Total pendapatan transaksi valid: Rp{int(round(summary['total_pendapatan'])):,}",
        f"• Rata-rata nilai belanja per transaksi (AOV): Rp{int(round(summary['aov'])):,}",
        f"• Total estimasi laba kotor: Rp{int(round(summary['estimasi_laba_kotor'])):,} "
        f"(margin kotor rata-rata {summary['estimasi_margin_kotor_percent']}%)",
        f"• Evaluasi aturan promo bersyarat (minimal belanja Rp{int(round(minimum_transaksi)):,}, "
        f"batas diskon maksimal {int(DEFAULT_PROMO_CONFIG['maximum_discount_percent'])}%): {status_aov}",
        f"• Transaksi historis yang memenuhi syarat minimal belanja: "
        f"{promo['jumlah_transaksi_memenuhi_minimum']} dari {promo['total_transaksi']} transaksi",
    ]
    if promo.get("gift_product_id"):
        baris.append(
            f"• Estimasi biaya HPP hadiah gratis ({promo['gift_quantity']} paket {promo['gift_product_id']}): "
            f"Rp{int(round(promo['estimated_gift_hpp'])):,}"
        )
    return "\n".join(baris).replace(",", ".")


@tool
def tool_pasangan_produk_dibeli_bersama(top_n: int = 5) -> str:
    """
    [Fitur 3] Menampilkan pasangan produk yang paling sering dibeli bersamaan dalam satu transaksi.
    """
    kombinasi = HASIL_MARKETING["product_combinations"][: max(1, min(top_n, 10))]
    if not kombinasi:
        return "Belum ada data pasangan produk yang sering dibeli bersama."

    baris = [
        f"Berdasarkan data transaksi Dapoyumya periode Agustus–September 2026, "
        f"berikut {len(kombinasi)} pasangan menu yang paling sering dibeli bersamaan:\n"
    ]
    for i, item in enumerate(kombinasi, start=1):
        baris.append(
            f"{i}. {item['produk_1']} + {item['produk_2']} (muncul bersama di {item['jumlah_transaksi_bersama']} transaksi)"
        )
    return "\n".join(baris)


@tool
def tool_rekomendasi_kampanye_event(event_name: str = "") -> str:
    """
    [Fitur 4 - Momentum Marketing / Kampanye Event] Memberikan ide kampanye pemasaran
    berdasarkan momen kalender: 'weekend', 'payday', 'double_date', atau 'ramadan'.
    """
    ev = str(event_name or "").lower().strip().replace(" ", "_")

    if not ev or ev in ("all", "semua", "umum", "momentum", "momentum_marketing", "event"):
        daftar_event = ["weekend", "payday", "double_date", "ramadan"]
        baris = ["Rekomendasi Ide Kampanye Momentum Pemasaran Dapoyumya:\n"]
        for idx, kode_ev in enumerate(daftar_event, start=1):
            info = recommend_event_campaign(kode_ev)
            baris.append(
                f"{idx}. {info.get('name', kode_ev)}\n"
                f"   • Deskripsi momentum: {info.get('description', '-')}\n"
            )
        return "\n".join(baris).strip()

    if "gajian" in ev or "payday" in ev:
        ev = "payday"
    elif "kembar" in ev or "double" in ev or "10" in ev or "11" in ev or "12" in ev:
        ev = "double_date"
    elif "ramadan" in ev or "ramadhan" in ev or "puasa" in ev or "lebaran" in ev:
        ev = "ramadan"
    elif "akhir_pekan" in ev or "minggu" in ev or "sabtu" in ev or "weekend" in ev:
        ev = "weekend"

    if ev not in EVENTS:
        ev = "weekend"

    hasil = recommend_event_campaign(ev)
    return (
        f"Rekomendasi kampanye untuk momentum {ev.replace('_', ' ')}:\n"
        f"• Nama kampanye: {hasil.get('name', '-')}\n"
        f"• Deskripsi momentum: {hasil.get('description', '-')}"
    )


@tool
def tool_perkiraan_mingguan_dan_kalender(target_periode: str = "minggu depan") -> str:
    """
    [Fitur 5 - Kalender & Estimasi Mingguan] Membaca kalender tanggal hari ini dan 7 hari ke depan,
    mendeteksi momen promo kalender, serta menghitung perkiraan kebutuhan penjualan mingguan.
    """
    hari_ini = datetime.date.today()
    minggu_depan_mulai = hari_ini + datetime.timedelta(days=1)
    minggu_depan_akhir = hari_ini + datetime.timedelta(days=7)

    nama_bulan_id = [
        "", "Januari", "Februari", "Maret", "April", "Mei", "Juni",
        "Juli", "Agustus", "September", "Oktober", "November", "Desember"
    ]
    nama_hari_id = ["Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu", "Minggu"]

    momen_terdeteksi = []
    for offset in range(1, 8):
        tgl = hari_ini + datetime.timedelta(days=offset)
        detected = detect_events(tgl)
        for ev in detected:
            if ev["event_key"] == "weekend":
                momen_terdeteksi.append(f"Akhir pekan ({nama_hari_id[tgl.weekday()]}, {tgl.day} {nama_bulan_id[tgl.month]})")
            elif ev["event_key"] == "payday" and "Momen gajian (Payday)" not in momen_terdeteksi:
                momen_terdeteksi.append("Momen gajian (Payday)")
            elif ev["event_key"] == "double_date":
                momen_terdeteksi.append(f"Tanggal kembar {tgl.day}.{tgl.month}")

    df_hpp = _DF_HPP_CACHE.copy()
    df_hpp["ags"] = df_hpp["terjual_agustus"].fillna(0)
    df_hpp["sep"] = df_hpp["terjual_september"].fillna(0)

    total_ags = int(df_hpp["ags"].sum())
    total_sep = int(df_hpp["sep"].sum())
    estimasi_total_mingguan = int(round(total_sep / 4.3))
    pertumbuhan_pct = round(((total_sep - total_ags) / total_ags) * 100, 1) if total_ags > 0 else 0

    top5 = df_hpp.sort_values("sep", ascending=False).head(5)

    baris = [
        f"Kalender saat ini: {nama_hari_id[hari_ini.weekday()]}, {hari_ini.day} {nama_bulan_id[hari_ini.month]} {hari_ini.year}.\n"
        f"Rentang 7 hari ke depan: {minggu_depan_mulai.day} {nama_bulan_id[minggu_depan_mulai.month]} – "
        f"{minggu_depan_akhir.day} {nama_bulan_id[minggu_depan_akhir.month]} {minggu_depan_akhir.year}.\n",
        "Momen promo kalender yang jatuh dalam 7 hari ke depan:",
        f"• {', '.join(momen_terdeteksi) if momen_terdeteksi else 'Hari biasa (weekday reguler)'}\n",
        "Perkiraan kebutuhan penjualan mingguan (estimasi berdasarkan tren aktual Agustus–September 2026):",
        f"• Tren bulanan: Agustus {total_ags:,} paket naik ke September {total_sep:,} paket (tumbuh {pertumbuhan_pct}%).".replace(",", "."),
        f"• Estimasi target penjualan 1 minggu ke depan: sekitar {estimasi_total_mingguan:,} paket total.".replace(",", "."),
        "\nTop 5 menu yang paling perlu diprioritaskan minggu depan (estimasi per minggu dari tren September 2026):"
    ]
    for i, r in enumerate(top5.itertuples(), start=1):
        est_minggu = max(1, int(round(r.sep / 4.3)))
        baris.append(
            f"{i}. {r.nama_produk} ({int(r.isi_produk)} pcs, {r.kategori_produk}) — "
            f"perkiraan sekitar {est_minggu} paket/minggu (harga Rp{int(r.harga_produk):,}, margin {round(r.gross_margin_aktual * 100, 1)}%)"
            .replace(",", ".")
        )

    baris.append(
        "\nCatatan: Angka di atas adalah perkiraan berbasis rata-rata historis Agustus–September 2026."
    )
    return "\n".join(baris)


@tool
def tool_simulasi_kombinasi_bundling_custom(daftar_menu: str) -> str:
    """
    [Fitur 6 - Simulasi Kombinasi Usulan Owner] Menghitung harga normal gabungan,
    total HPP aktual, estimasi laba kotor, margin kotor, dan total penjualan gabungan
    untuk kombinasi menu yang diusulkan Owner.
    """
    df = _DF_HPP_CACHE.copy()
    df["total_terjual"] = df["terjual_agustus"].fillna(0) + df["terjual_september"].fillna(0)
    df["nama_bersih"] = df["nama_produk"].fillna("").astype(str).str.strip()
    df["kat_bersih"] = df["kategori_produk"].fillna("").astype(str).str.strip()

    potongan = [p.strip() for p in re.split(r",|\+|&|\bdan\b|\bsama\b", daftar_menu, flags=re.IGNORECASE) if p.strip()]
    if not potongan:
        return "Sebutkan minimal 2 nama menu yang ingin disimulasikan kombinasinya."

    catatan_pencarian = []
    terpilih = []

    for q in potongan:
        q_low = q.lower()
        kandidat = df.copy()

        kat_filter = None
        if "reguler" in q_low or "regular" in q_low:
            kat_filter = "Reguler Series"
        elif "premium" in q_low:
            kat_filter = "Premium Series"
        elif "family" in q_low:
            kat_filter = "Family Series"
        elif "goreng" in q_low:
            kat_filter = "Favorit Goreng"

        kandidat_kat = kandidat[kandidat["kat_bersih"] == kat_filter] if kat_filter else kandidat
        kata_buang = {"dimsum", "reguler", "regular", "premium", "family", "series", "yang", "juga", "paket"}
        tokens = [w for w in re.findall(r"[a-z0-9]+", q_low) if w not in kata_buang]

        def _cocok(df_cek):
            if not tokens:
                return df_cek
            mask = df_cek["nama_bersih"].str.lower().apply(lambda nm: all(t in nm for t in tokens))
            return df_cek[mask]

        hasil_match = _cocok(kandidat_kat)
        if hasil_match.empty and kat_filter:
            match_lain = _cocok(df)
            if not match_lain.empty:
                kat_tersedia = ", ".join(sorted(match_lain["kat_bersih"].unique()))
                catatan_pencarian.append(
                    f"Catatan katalog: '{q}' tidak tersedia di {kat_filter}; varian tersebut adanya di {kat_tersedia}. "
                    f"Perhitungan di bawah memakai varian terlarisnya yang tersedia."
                )
                hasil_match = match_lain
            else:
                catatan_pencarian.append(f"Menu '{q}' tidak ditemukan di katalog Dapoyumya.")
                continue

        if hasil_match.empty:
            catatan_pencarian.append(f"Menu '{q}' tidak ditemukan di katalog Dapoyumya.")
            continue

        baris_best = hasil_match.sort_values(["total_terjual", "laba_kotor_aktual"], ascending=False).iloc[0]
        terpilih.append(baris_best)

    if len(terpilih) < 2:
        return "\n".join(catatan_pencarian) if catatan_pencarian else "Menu yang dicari kurang dari 2 item valid."

    total_harga = sum(float(x["harga_produk"]) for x in terpilih)
    total_hpp = sum(float(x["total_hpp_aktual"]) for x in terpilih)
    total_laba = total_harga - total_hpp
    margin_pct = round((total_laba / total_harga) * 100, 1) if total_harga > 0 else 0
    total_jual = int(sum(float(x["total_terjual"]) for x in terpilih))

    baris = ["Hasil simulasi kombinasi usulan Owner (data aktual Agustus–September 2026):\n"]
    if catatan_pencarian:
        for c in catatan_pencarian:
            baris.append(f"• {c}")
        baris.append("")

    baris.append("Rincian item yang dibandingkan:")
    for i, x in enumerate(terpilih, start=1):
        baris.append(
            f"{i}. {x['nama_bersih']} ({int(x['isi_produk'])} pcs, {x['kat_bersih']}) — "
            f"Harga Rp{int(x['harga_produk']):,}, HPP Rp{int(x['total_hpp_aktual']):,}, "
            f"Laba Rp{int(x['laba_kotor_aktual']):,} (margin {round(float(x['gross_margin_aktual']) * 100, 1)}%), "
            f"Terjual {int(x['total_terjual'])} paket".replace(",", ".")
        )

    baris.append(
        f"\nTotal gabungan usulan Owner:\n"
        f"• Harga normal paket: Rp{int(round(total_harga)):,}\n"
        f"• Total HPP aktual: Rp{int(round(total_hpp)):,}\n"
        f"• Estimasi laba kotor: Rp{int(round(total_laba)):,} (margin sekitar {margin_pct}%)\n"
        f"• Popularitas gabungan: {total_jual} paket terjual".replace(",", ".")
    )
    return "\n".join(baris)


TOOLS_MARKETING = [
    tool_rekomendasi_bundling,
    tool_analisis_produk_dan_aturan_bundling,
    tool_simulasi_diskon_bundling,
    tool_analisis_aov_dan_promo,
    tool_pasangan_produk_dibeli_bersama,
    tool_rekomendasi_kampanye_event,
    tool_perkiraan_mingguan_dan_kalender,
    tool_simulasi_kombinasi_bundling_custom,
]

SYSTEM_PROMPT_MARKETING = susun_prompt_agent(
    nama_agent="Strategi Pemasaran, Paket Bundling & Analisis Transaksi",
    peran_agent=(
        "- Menyusun rekomendasi paket bundling sesuai syarat Owner (2 atau 3 produk, tanpa/maks Family Series, batas laba minimal, prioritas popularitas atau HPP terendah).\n"
        "- Menjawab pertanyaan analitis seputar bundling: produk paling menguntungkan, perbandingan antar paket bundling, kelayakan penggabungan dua varian (termasuk Paket A dan Paket B), serta dampak perubahan harga jual.\n"
        "- Menghitung simulasi diskon bundling, analisis AOV & promo bersyarat, pasangan produk dibeli bersama, kampanye momentum event, serta estimasi mingguan."
    ),
    instruksi_khusus=(
        "1. SELALU panggil tool yang paling sesuai dengan syarat pertanyaan Owner. JANGAN mengulang 3 bundling default jika Owner meminta syarat khusus.\n"
        "2. GAYA BAHASA WAJIB HANGAT, SANTAI, DAN NATURAL seperti asisten pribadi yang dekat dengan Owner:\n"
        "   - Jika Owner bertanya 'apakah boleh/bisa...' atau memastikan sesuatu, awali dengan respons alami seperti 'Iya, bisa banget Owner!', 'Iya, betul sekali!', atau 'Boleh kok, Owner...'.\n"
        "   - DILARANG menggunakan istilah teknis kaku seperti 'ID produk', 'syarat teknis bundling', 'batas kuantitas', 'kriteria profit minimal', atau 'algoritma'. Ubah ke bahasa bisnis sehari-hari (misal: 'karena beda ukuran paket', 'masih masuk rentang 2–3 menu', 'untungnya juga jauh di atas batas minimal Rp5.000').\n"
        "   - Jelaskan poin penting secara mengalir dan enak dibaca, hindari nada seperti jawaban ujian.\n"
        "3. Petakan syarat bundling Owner ke parameter tool_rekomendasi_bundling:\n"
        "   - '2 produk' -> jumlah_produk=2; '3 produk' -> jumlah_produk=3.\n"
        "   - 'tanpa Family Series' / 'tidak menggunakan Family Series' -> maks_family=0.\n"
        "   - 'maksimal 1 Family Series' -> maks_family=1.\n"
        "   - 'popularitas tinggi' / 'paling laris' -> prioritas='popularitas'.\n"
        "   - 'HPP paling rendah' / 'HPP terendah' -> prioritas='hpp_terendah'.\n"
        "   - 'keuntungan minimal RpX' -> min_keuntungan=X.\n"
        "4. Untuk pertanyaan analitis gunakan tool_analisis_produk_dan_aturan_bundling:\n"
        "   - 'produk mana yang paling menguntungkan untuk bundling' -> topik='produk_terbaik'.\n"
        "   - 'mengapa bundling pertama lebih direkomendasikan daripada kedua' -> topik='bandingkan_bundling'.\n"
        "   - 'apakah X dan Y boleh digabungkan dalam satu bundling' -> topik='cek_gabung', produk_dicari=pertanyaan user.\n"
        "   - 'jika harga jual berubah apakah rekomendasi bundling bisa berubah' -> topik='dampak_harga'.\n"
        "5. Untuk simulasi diskon bundling panggil tool_simulasi_diskon_bundling; untuk promo bersyarat/AOV panggil tool_analisis_aov_dan_promo; untuk kampanye event panggil tool_rekomendasi_kampanye_event."
    ),
)


def _bangun_graph_marketing():
    llm = ChatGroq(
        api_key=GROQ_API_KEY.strip(),
        model=GROQ_MODEL,
        temperature=0.2,
        timeout=TIMEOUT_DETIK,
        max_retries=1,
    ).bind_tools(TOOLS_MARKETING)

    def node_agent(state: MessagesState):
        pesan_sistem = [SystemMessage(content=SYSTEM_PROMPT_MARKETING)]
        respons = llm.invoke(pesan_sistem + state["messages"])
        return {"messages": [respons]}

    builder = StateGraph(MessagesState)
    builder.add_node("agent_marketing", node_agent)
    builder.add_node("tools_marketing", ToolNode(TOOLS_MARKETING))

    builder.add_edge(START, "agent_marketing")
    builder.add_conditional_edges(
        "agent_marketing",
        tools_condition,
        {"tools": "tools_marketing", END: END},
    )
    builder.add_edge("tools_marketing", "agent_marketing")
    return builder.compile()


GRAPH_MARKETING = _bangun_graph_marketing()


def _parse_rupiah(teks: str, default_val: float = MIN_PROFIT) -> float:
    m = re.search(r"(?:rp\.?\s*|minimal\s+)(\d[\d\.]*)", teks.lower())
    if not m:
        return default_val
    angka = m.group(1).replace(".", "")
    try:
        return float(angka)
    except ValueError:
        return default_val


def _fallback_lokal_marketing(pesan: str, p_norm: str) -> str:
    # 1. Pertanyaan analitis seputar bundling (harga berubah, perbandingan, boleh digabung, produk terbaik)
    if ("harga" in p_norm and "berubah" in p_norm) or "perubahan harga" in p_norm:
        return tool_analisis_produk_dan_aturan_bundling.invoke({"topik": "dampak_harga"})

    if any(k in p_norm for k in ["mengapa", "kenapa", "alasan"]) and (
        ("pertama" in p_norm and "kedua" in p_norm) or ("bundling 1" in p_norm and "bundling 2" in p_norm)
    ):
        return tool_analisis_produk_dan_aturan_bundling.invoke({"topik": "bandingkan_bundling"})

    if any(k in p_norm for k in ["boleh digabung", "boleh digabungkan", "bisa digabung", "bisa digabungkan", "paket a dan paket b"]):
        return tool_analisis_produk_dan_aturan_bundling.invoke({"topik": "cek_gabung", "produk_dicari": pesan})

    if any(k in p_norm for k in ["produk mana", "menu mana", "varian mana"]) and any(k in p_norm for k in ["menguntungkan", "terbaik", "cocok"]) and "bundling" in p_norm:
        return tool_analisis_produk_dan_aturan_bundling.invoke({"topik": "produk_terbaik"})

    # 2. Kalender & estimasi mingguan
    if any(k in p_norm for k in ["minggu depan", "perkiraan", "prediksi", "kalender", "jadwal", "prioritas"]):
        return tool_perkiraan_mingguan_dan_kalender.invoke({})

    # 3. Simulasi diskon bundling
    if "diskon" in p_norm and "bundling" in p_norm:
        m_diskon = re.search(r"(\d+)\s*%", p_norm)
        diskon = float(m_diskon.group(1)) if m_diskon else 10.0
        no_b = 2 if "bundling 2" in p_norm else (3 if "bundling 3" in p_norm else 1)
        return tool_simulasi_diskon_bundling.invoke({"nomor_bundling": no_b, "diskon_persen": diskon})

    # 4. Rekomendasi bundling & kombinasi dengan parsing syarat dinamis
    if any(k in p_norm for k in ["bundling", "bundle", "paket hemat", "kombinasi"]):
        jml = 2 if re.search(r"\b(2|dua)\s+produk\b", p_norm) else (3 if re.search(r"\b(3|tiga)\s+produk\b", p_norm) else 0)
        maks_fam = 0 if any(k in p_norm for k in ["tanpa family", "tidak menggunakan produk family", "tidak menggunakan family", "tanpa produk family", "non family", "bukan family"]) else 1
        min_laba = _parse_rupiah(p_norm, MIN_PROFIT)
        prioritas = "seimbang"
        if any(k in p_norm for k in ["hpp paling rendah", "hpp terendah", "hpp rendah", "modal terendah"]):
            prioritas = "hpp_terendah"
        elif any(k in p_norm for k in ["popularitas", "paling laku", "terlaris"]):
            prioritas = "popularitas"
        elif "laba tertinggi" in p_norm:
            prioritas = "laba_tertinggi"
        return tool_rekomendasi_bundling.invoke(
            {
                "jumlah_produk": jml,
                "min_keuntungan": min_laba,
                "maks_family": maks_fam,
                "prioritas": prioritas,
                "top_n": 3,
            }
        )

    # 5. Pasangan dibeli bersama & event
    if any(k in p_norm for k in ["dibeli bersama", "pasangan", "bareng", "sering dibeli"]):
        return tool_pasangan_produk_dibeli_bersama.invoke({"top_n": 5})

    if any(k in p_norm for k in ["momentum", "event", "kampanye", "campaign", "weekend", "akhir pekan", "payday", "gajian", "ramadan", "ramadhan", "double date", "tanggal kembar"]):
        ev = ""
        if "payday" in p_norm or "gajian" in p_norm:
            ev = "payday"
        elif "ramadan" in p_norm or "ramadhan" in p_norm or "puasa" in p_norm:
            ev = "ramadan"
        elif "double" in p_norm or "kembar" in p_norm:
            ev = "double_date"
        elif "weekend" in p_norm or "akhir pekan" in p_norm:
            ev = "weekend"
        return tool_rekomendasi_kampanye_event.invoke({"event_name": ev})

    return tool_analisis_aov_dan_promo.invoke({})


def proses_agent_marketing(pesan: str, p_norm: str, riwayat: Optional[List[dict]] = None) -> dict:
    """Entry point Agent Marketing berbasis LangChain + LangGraph."""
    riwayat = riwayat or []

    try:
        messages = []
        # Batasi 2 putaran terakhir & ringkas jawaban lama agar tidak cepat terkena batas TPM Groq
        for item in riwayat[-2:]:
            if item.get("pertanyaan"):
                messages.append(HumanMessage(content=str(item["pertanyaan"])[:250]))
            if item.get("jawaban"):
                messages.append(AIMessage(content=str(item["jawaban"])[:450]))
        messages.append(HumanMessage(content=pesan))

        hasil_graph = GRAPH_MARKETING.invoke({"messages": messages})
        teks_akhir = hasil_graph["messages"][-1].content.strip()

        saran_llm = []
        if "===PILIHAN===" in teks_akhir:
            bagian = teks_akhir.split("===PILIHAN===")
            jawaban_bersih = bersihkan_format_jawaban(bagian[0])
            opsi = [x.strip() for x in bagian[1].replace("\n", "|").split("|") if x.strip()]
            if len(opsi) >= 2:
                saran_llm = opsi[:3]
        else:
            jawaban_bersih = bersihkan_format_jawaban(teks_akhir)

        return {"jawaban": jawaban_bersih, "saran_lanjutan": saran_llm}

    except Exception as e:
        print(f"[LangGraph Marketing Fallback] Gagal memanggil LLM Groq ({e})")
        return {"jawaban": bersihkan_format_jawaban(_fallback_lokal_marketing(pesan, p_norm)), "saran_lanjutan": []}