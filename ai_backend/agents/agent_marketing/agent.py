import datetime
import json
import os
import re
import tempfile
import threading
import time
from typing import Any, Dict, List, Optional

import pandas as pd
from langchain_core.messages import AIMessage, HumanMessage, SystemMessage
from langchain_core.tools import tool
from langchain_groq import ChatGroq
from langgraph.graph import END, START, MessagesState, StateGraph
from langgraph.prebuilt import ToolNode, tools_condition

from ai_backend.agents.agent_marketing.core.genetic_algorithm import (
    MAX_FAMILY_PRODUCTS,
    MIN_PROFIT,
    POPULARITY_WEIGHT,
    PROFIT_WEIGHT,
    TOP_RECOMMENDATIONS,
    cari_bundling_dengan_filter,
    run_genetic_algorithm,
)
from ai_backend.agents.agent_marketing.core.marketing_analytics import (
    DEFAULT_PROMO_CONFIG,
    EVENTS,
    calculate_bundle_price,
    conditional_promo,
    detect_events,
    evaluate_transaction,
    hitung_pasangan_bersama,
    marketing_analysis,
    momentum_marketing,
    recommend_event_campaign,
    rekomendasi_diskon_aman,
    validasi_konfigurasi_promo,
)
from ai_backend.config_api import GROQ_API_KEY, GROQ_MODEL, TIMEOUT_DETIK
from ai_backend.data_loader import (
    muat_hpp_produk,
    muat_konfigurasi_promo_db,
    muat_penjualan_produk,
    simpan_konfigurasi_promo_db,
)
from ai_backend.prompts import bersihkan_format_jawaban, susun_prompt_agent

CACHE_GA_PATH = os.path.join(tempfile.gettempdir(), "dimsy_ga_bundling_v4_mysql_cache.json")
_PROMO_LOCK = threading.Lock()
_HASIL_BUNDLING_GA: Optional[list] = None
_THREAD_GA: Optional[threading.Thread] = None
_DF_HPP_CACHE: Optional[pd.DataFrame] = None
_DF_SALES_CACHE: Optional[pd.DataFrame] = None
_SALES_RAFI: Optional[pd.DataFrame] = None
_PRODUCTS_RAFI: Optional[pd.DataFrame] = None
_LABEL_BY_ID: Dict[str, str] = {}


def muat_konfigurasi_promo() -> Dict[str, float]:
    return validasi_konfigurasi_promo(muat_konfigurasi_promo_db())


def simpan_konfigurasi_promo(konfigurasi: dict) -> Dict[str, float]:
    valid = validasi_konfigurasi_promo(konfigurasi)
    with _PROMO_LOCK:
        return simpan_konfigurasi_promo_db(valid)


def _buat_label_produk(nama: str, paket: str, isi: int) -> str:
    paket_str = "" if pd.isna(paket) else str(paket).strip()
    if paket_str in ("", "-", "nan", "None"):
        return f"{nama} ({isi} pcs)"
    return f"{nama} ({paket_str}, {isi} pcs)"


def _format_nama_item_ga(item: dict) -> str:
    if item.get("label_produk"):
        return " + ".join(item["label_produk"])
    ids = item.get("id_produk") or []
    prods = item.get("produk") or []
    if ids and len(ids) == len(prods):
        return " + ".join(_LABEL_BY_ID.get(str(pid), nm) for pid, nm in zip(ids, prods))
    return " + ".join(prods)


def _jalankan_ga_background(products_ga: pd.DataFrame, data_sig: str):
    global _HASIL_BUNDLING_GA
    t0 = time.perf_counter()
    print("[Agent Marketing] Menghitung 5 paket bundling Genetic Algorithm...")
    hasil = run_genetic_algorithm(products_ga, top_n=TOP_RECOMMENDATIONS)
    _HASIL_BUNDLING_GA = hasil
    try:
        with open(CACHE_GA_PATH, "w", encoding="utf-8") as f:
            json.dump({"sig": data_sig, "hasil": hasil}, f, ensure_ascii=False)
    except Exception:
        pass
    print(f"[Agent Marketing] Bundling GA siap ({len(hasil)} paket) dalam {time.perf_counter() - t0:.2f} detik.")


def _ambil_bundling_ga() -> list:
    if _HASIL_BUNDLING_GA is None and _THREAD_GA is not None and _THREAD_GA.is_alive():
        _THREAD_GA.join()
    return _HASIL_BUNDLING_GA or []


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
        lambda r: round((r["laba"] / r["harga_jual"]) * 100.0, 1) if r["harga_jual"] > 0 else 0.0,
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


def _siapkan_data_marketing():
    global _HASIL_BUNDLING_GA, _THREAD_GA, _DF_HPP_CACHE, _DF_SALES_CACHE, _SALES_RAFI, _PRODUCTS_RAFI, _LABEL_BY_ID

    df_sales = muat_penjualan_produk()
    df_hpp = muat_hpp_produk()
    _DF_SALES_CACHE = df_sales
    _DF_HPP_CACHE = df_hpp

    df_ga = _siapkan_tabel_produk_bundling()
    _LABEL_BY_ID = {str(r.id_produk): str(r.label_tampil) for r in df_ga.itertuples()}

    products_ga = df_ga[["id_produk", "nama_produk", "kategori", "harga_jual", "hpp", "total_terjual"]].copy()

    sales_rafi = df_sales[df_sales["id_transaksi"] != ""].copy()
    sales_rafi = sales_rafi.rename(
        columns={"harga_produk": "harga_jual", "total_penjualan": "total_transaksi_produk"}
    )
    _SALES_RAFI = sales_rafi
    _PRODUCTS_RAFI = df_ga[
        ["id_produk", "kategori", "nama_produk", "paket", "isi", "harga_jual", "hpp", "total_terjual"]
    ].copy()

    data_sig = f"{len(df_ga)}|{float(df_ga['harga_jual'].sum()):.1f}|{float(df_ga['hpp'].sum()):.1f}|{float(df_ga['total_terjual'].sum()):.1f}"
    if os.path.exists(CACHE_GA_PATH):
        try:
            with open(CACHE_GA_PATH, "r", encoding="utf-8") as f:
                cached = json.load(f)
            if cached.get("sig") == data_sig and isinstance(cached.get("hasil"), list) and len(cached["hasil"]) >= 3:
                _HASIL_BUNDLING_GA = cached["hasil"]
                print(f"[Agent Marketing] Memuat {len(_HASIL_BUNDLING_GA)} paket bundling GA dari cache.")
        except Exception:
            pass

    if _HASIL_BUNDLING_GA is None:
        _THREAD_GA = threading.Thread(
            target=_jalankan_ga_background,
            args=(products_ga, data_sig),
            daemon=True,
        )
        _THREAD_GA.start()

    cfg_awal = muat_konfigurasi_promo()
    return {
        "analysis": marketing_analysis(_SALES_RAFI, _PRODUCTS_RAFI),
        "conditional_promo": conditional_promo(
            _SALES_RAFI,
            _PRODUCTS_RAFI,
            minimum_transaction=cfg_awal["minimum_transaction"],
            minimum_margin_percent=cfg_awal["minimum_margin_percent"],
            maximum_discount_percent=cfg_awal["maximum_discount_percent"],
        ),
        "product_combinations": hitung_pasangan_bersama(df_sales, top_n=10),
    }


HASIL_MARKETING = _siapkan_data_marketing()


def _tanggal_representatif_event(kode_event: str) -> Optional[datetime.date]:
    year = datetime.date.today().year
    if kode_event == "weekend":
        target = datetime.date(year, 12, 31)
        while target.weekday() < 5:
            target -= datetime.timedelta(days=1)
        return target
    if kode_event == "payday":
        return datetime.date(year, 12, 25)
    if kode_event == "double_date":
        return datetime.date(year, 12, 12)
    return None


# =====================================================================
# 12 LANGCHAIN TOOLS (Aturan Promo Owner, Bundling GA, Diskon, AOV, Pasangan, Event, Kalender, Custom)
# =====================================================================
@tool
def tool_lihat_aturan_promo() -> str:
    """Menampilkan konfigurasi aturan promo yang sedang aktif."""
    config = muat_konfigurasi_promo()
    return (
        "Berikut aturan promo aktif Dapoyumya:\n"
        f"• Minimum transaksi: Rp{config['minimum_transaction']:,.0f}\n"
        f"• Minimum margin: {config['minimum_margin_percent']}%\n"
        f"• Maksimal diskon: {config['maximum_discount_percent']}%"
    ).replace(",", ".")


@tool
def tool_simulasi_aturan_promo(
    minimum_transaksi: float,
    minimum_margin: float,
    maksimal_diskon: float,
    diskon_simulasi: Optional[float] = None,
) -> str:
    """Menguji aturan promo sementara dengan diskon simulasi fleksibel tanpa mengubah konfigurasi aktif."""
    try:
        config = validasi_konfigurasi_promo({
            "minimum_transaction": minimum_transaksi,
            "minimum_margin_percent": minimum_margin,
            "maximum_discount_percent": maksimal_diskon,
        })
        diskon_uji = config["maximum_discount_percent"] if diskon_simulasi is None else float(diskon_simulasi)

        hasil = conditional_promo(
            _SALES_RAFI,
            _PRODUCTS_RAFI,
            minimum_transaction=config["minimum_transaction"],
            minimum_margin_percent=config["minimum_margin_percent"],
            maximum_discount_percent=config["maximum_discount_percent"],
            discount_percent=diskon_uji,
        )
        return (
            "Hasil simulasi aturan promo sementara (belum disimpan):\n"
            f"• Aturan uji: min belanja Rp{config['minimum_transaction']:,.0f}, min margin {config['minimum_margin_percent']}%, maks diskon {config['maximum_discount_percent']}%\n"
            f"• Diskon yang disimulasikan: {hasil['discount_percent']}%\n"
            f"• Tahap 1 — Memenuhi minimum belanja: {hasil['jumlah_transaksi_memenuhi_minimum']} dari {hasil['total_transaksi']:,} transaksi\n"
            f"• Tahap 2 — Lolos seluruh syarat promo (setelah cek margin): {hasil['transactions_eligible_after_margin_check']} transaksi "
            f"(ditolak karena margin kurang: {hasil['transactions_rejected_after_margin_check']} transaksi)\n"
            f"• Rata-rata margin transaksi yang lolos: {hasil['average_promo_margin_eligible_percent']}%\n"
            "Aturan promo aktif tidak berubah."
        ).replace(",", ".")
    except (ValueError, TypeError, KeyError) as err:
        return f"Simulasi promo gagal: {err}"


@tool
def tool_simpan_aturan_promo(minimum_transaksi: float, minimum_margin: float, maksimal_diskon: float) -> str:
    """Menyimpan aturan promo baru sebagai konfigurasi aktif permanen di MySQL."""
    try:
        config = simpan_konfigurasi_promo({
            "minimum_transaction": minimum_transaksi,
            "minimum_margin_percent": minimum_margin,
            "maximum_discount_percent": maksimal_diskon,
        })
        return (
            "Aturan promo berhasil disimpan sebagai aturan aktif:\n"
            f"• Minimum transaksi: Rp{config['minimum_transaction']:,.0f}\n"
            f"• Minimum margin: {config['minimum_margin_percent']}%\n"
            f"• Maksimal diskon: {config['maximum_discount_percent']}%"
        ).replace(",", ".")
    except Exception as err:
        return f"Aturan promo gagal disimpan: {err}"


@tool
def tool_reset_aturan_promo() -> str:
    """Mengembalikan aturan promo aktif ke konfigurasi default."""
    try:
        config = simpan_konfigurasi_promo(DEFAULT_PROMO_CONFIG)
        return (
            "Aturan promo berhasil dikembalikan ke pengaturan awal:\n"
            f"• Minimum transaksi: Rp{config['minimum_transaction']:,.0f}\n"
            f"• Minimum margin: {config['minimum_margin_percent']}%\n"
            f"• Maksimal diskon: {config['maximum_discount_percent']}%"
        ).replace(",", ".")
    except Exception as err:
        return f"Reset aturan promo gagal: {err}"


@tool
def tool_rekomendasi_bundling(
    jumlah_produk: int = 0,
    min_keuntungan: float = 5000.0,
    maks_family: int = 1,
    prioritas: str = "seimbang",
    top_n: int = 5,
    alternatif_lain: bool = False,
) -> str:
    """
    Menyusun rekomendasi paket bundling (default Top 5 GA, atau sesuai filter jumlah produk,
    batas laba, maks Family Series, dan prioritas).
    Setel alternatif_lain=True jika Owner meminta opsi bundling LAIN di luar 5 paket utama yang sudah tampil.
    """
    mode = str(prioritas or "seimbang").lower().strip()
    top_n = max(1, min(int(top_n), 5))
    pakai_default_ga = (
        not alternatif_lain
        and int(jumlah_produk) == 0
        and float(min_keuntungan) == float(MIN_PROFIT)
        and int(maks_family) == int(MAX_FAMILY_PRODUCTS)
        and mode == "seimbang"
        and top_n == 5
    )

    if pakai_default_ga:
        hasil = _ambil_bundling_ga()
    elif alternatif_lain:
        # Ambil paket alternatif yang belum muncul di Top 5 GA utama
        ga_utama = _ambil_bundling_ga()
        kunci_utama = {tuple(sorted(x.get("produk") or [])) for x in ga_utama}
        kandidat_alt = cari_bundling_dengan_filter(
            _siapkan_tabel_produk_bundling(),
            jumlah_produk=int(jumlah_produk),
            min_keuntungan=float(min_keuntungan),
            maks_family=int(maks_family),
            prioritas=mode,
            top_n=15,
        )
        hasil = [c for c in kandidat_alt if tuple(sorted(c.get("produk") or [])) not in kunci_utama][:top_n]
    else:
        hasil = cari_bundling_dengan_filter(
            _siapkan_tabel_produk_bundling(),
            jumlah_produk=int(jumlah_produk),
            min_keuntungan=float(min_keuntungan),
            maks_family=int(maks_family),
            prioritas=mode,
            top_n=top_n,
        )

    if not hasil:
        return (
            f"Tidak ditemukan kombinasi paket bundling yang memenuhi syarat "
            f"(jumlah produk: {jumlah_produk or '2-3'}, maks Family Series: {maks_family}, "
            f"laba minimal: Rp{int(round(min_keuntungan)):,}).".replace(",", ".")
        )

    judul = (
        f"Berikut {len(hasil)} rekomendasi paket bundling alternatif lainnya di luar 5 paket utama (harga normal sebelum diskon):\n"
        if alternatif_lain
        else f"Rekomendasi {len(hasil)} paket bundling Dapoyumya periode Agustus–September 2026 (harga di bawah adalah harga normal sebelum diskon):\n"
    )
    baris = [judul]
    for rank, item in enumerate(hasil, start=1):
        daftar_prod = _format_nama_item_ga(item)
        harga = int(round(item["total_harga_normal"]))
        hpp = int(round(item["total_hpp"]))
        laba = int(round(item["estimasi_laba"]))
        margin_pct = round((laba / harga) * 100.0, 1) if harga > 0 else 0.0
        jml_fam = int(item.get("jumlah_family", 0))
        jml_item = int(item.get("jumlah_produk", len(item.get("produk", []))))
        ket_fam = "tidak ada Family Series" if jml_fam == 0 else f"{jml_fam} produk Family Series"
        fitness = item.get("fitness")
        skor = item.get("skor")
        info_skor = (
            f"   • Nilai Fitness GA: {float(fitness):.2f}\n"
            if fitness is not None
            else (f"   • Skor kombinasi: {float(skor):.2f}\n" if skor is not None else "")
        )
        label_nomor = f"Alternatif Bundling {rank}" if alternatif_lain else f"Paket Bundling {rank}"
        baris.append(
            f"{rank}. {label_nomor} ({jml_item} produk, {ket_fam}): {daftar_prod}\n"
            f"   • Harga normal: Rp{harga:,} | Total HPP: Rp{hpp:,}\n"
            f"   • Estimasi laba kotor: Rp{laba:,} (margin sekitar {margin_pct}%)\n"
            f"   • Popularitas gabungan: {int(round(item['total_popularitas']))} paket terjual\n"
            f"{info_skor}".replace(",", ".")
        )
    return "\n".join(baris).strip()

def _cari_varian_untuk_cek_gabung(teks_produk: str) -> list:
    df = _siapkan_tabel_produk_bundling()
    q_low = str(teks_produk or "").lower()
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
    """Menjawab pertanyaan analitis seputar bundling (produk_terbaik, bandingkan_bundling, cek_gabung, dampak_harga)."""
    t = str(topik or "produk_terbaik").lower().strip()

    if t == "bandingkan_bundling":
        hasil = _ambil_bundling_ga()
        if len(hasil) < 2:
            return "Data perbandingan antar paket bundling belum tersedia."
        b1, b2 = hasil[0], hasil[1]
        n1, n2 = _format_nama_item_ga(b1), _format_nama_item_ga(b2)
        laba1, laba2 = int(round(b1["estimasi_laba"])), int(round(b2["estimasi_laba"]))
        harga1, harga2 = int(round(b1["total_harga_normal"])), int(round(b2["total_harga_normal"]))
        m1 = round((laba1 / harga1) * 100.0, 1) if harga1 else 0.0
        m2 = round((laba2 / harga2) * 100.0, 1) if harga2 else 0.0
        pop1, pop2 = int(round(b1["total_popularitas"])), int(round(b2["total_popularitas"]))
        skor1, skor2 = round(float(b1.get("fitness", 0)), 2), round(float(b2.get("fitness", 0)), 2)
        return (
            "Perbandingan Bundling 1 vs Bundling 2 (Agustus–September 2026):\n\n"
            f"• Bundling 1: {n1} — Harga Rp{harga1:,}, Laba Rp{laba1:,} (margin {m1}%), Terjual {pop1} paket, Skor {skor1}\n"
            f"• Bundling 2: {n2} — Harga Rp{harga2:,}, Laba Rp{laba2:,} (margin {m2}%), Terjual {pop2} paket, Skor {skor2}\n\n"
            f"Bundling 1 unggul karena selisih laba kotor Rp{laba1 - laba2:,} (bobot keuntungan 70%) "
            f"dan selisih permintaan {pop1 - pop2} paket terjual (bobot popularitas 30%)."
        ).replace(",", ".")

    if t == "cek_gabung":
        items = _cari_varian_untuk_cek_gabung(produk_dicari)
        if len(items) < 2:
            return (
                "Iya, bisa kok Owner! Dua varian boleh digabung selama ukurannya berbeda, total isi paket 2–3 menu, "
                "maksimal 1 produk Family Series, dan untung kotornya minimal Rp5.000."
            )
        a, b = items[0], items[1]
        fam_count = sum(1 for x in (a, b) if x["kategori"] == "Family Series")
        tot_harga = int(round(a["harga_jual"] + b["harga_jual"]))
        tot_hpp = int(round(a["hpp"] + b["hpp"]))
        tot_laba = tot_harga - tot_hpp
        margin = round((tot_laba / tot_harga) * 100.0, 1) if tot_harga else 0.0
        syarat_ok = a["id_produk"] != b["id_produk"] and fam_count <= MAX_FAMILY_PRODUCTS and tot_laba >= MIN_PROFIT
        status = "boleh digabungkan" if syarat_ok else "belum disarankan digabungkan"
        return (
            f"{a['label_tampil']} dan {b['label_tampil']} {status} dalam satu bundling.\n"
            f"• Harga gabungan Rp{tot_harga:,}, HPP Rp{tot_hpp:,}, estimasi laba Rp{tot_laba:,} (margin sekitar {margin}%)."
        ).replace(",", ".")

    if t == "dampak_harga":
        return (
            "Iya, betul sekali Owner! Perubahan harga jual otomatis memengaruhi peringkat paket bundling "
            f"karena penilaian paling besar melihat estimasi laba kotor (bobot {int(PROFIT_WEIGHT * 100)}%) "
            f"ditambah popularitas menu (bobot {int(POPULARITY_WEIGHT * 100)}%), sekaligus mengubah batas diskon aman."
        )

    df = _siapkan_tabel_produk_bundling()
    top_laba = df.sort_values(["laba", "total_terjual"], ascending=False).head(5)
    baris = ["Produk dengan laba kotor terbesar per paket untuk bundling (Agustus–September 2026):\n"]
    for i, r in enumerate(top_laba.itertuples(), start=1):
        baris.append(
            f"{i}. {r.label_tampil} ({r.kategori}) — Laba Rp{int(round(r.laba)):,} (margin {r.margin_pct}%, terjual {int(round(r.total_terjual))} paket)"
        )
    return "\n".join(baris).replace(",", ".")


@tool
def tool_simulasi_diskon_bundling(
    nomor_bundling: int = 1,
    diskon_persen: float = 10.0,
) -> str:
    """
    Menghitung harga promo, potongan rupiah, laba, margin setelah diskon, serta batas diskon aman
    untuk Paket Bundling 1 sampai 5. Harga normal dan HPP otomatis diambil dari data sistem,
    cukup isi nomor_bundling (1-5) dan diskon_persen.
    """
    cfg = muat_konfigurasi_promo()
    hasil_ga = _ambil_bundling_ga()
    if not hasil_ga:
        return "Data paket bundling belum tersedia untuk disimulasikan."

    idx = max(0, min(int(nomor_bundling or 1) - 1, len(hasil_ga) - 1))
    item = hasil_ga[idx]
    nama_paket = f"Paket Bundling {idx + 1} ({_format_nama_item_ga(item)})"
    harga_normal = float(item["total_harga_normal"])
    total_hpp = float(item["total_hpp"])

    try:
        res = calculate_bundle_price(
            normal_price=harga_normal,
            total_hpp=total_hpp,
            discount_percent=diskon_persen,
            minimum_margin_percent=cfg["minimum_margin_percent"],
            max_discount_percent=max(30.0, cfg["maximum_discount_percent"]),
        )
    except ValueError as err:
        return str(err)

    return (
        f"Hasil simulasi harga promo {nama_paket} (diskon {res['discount_percent']}%):\n"
        f"• Harga normal: Rp{int(round(res['normal_price'])):,} | Potongan: Rp{int(round(res['discount_amount'])):,}\n"
        f"• Harga promo: Rp{int(round(res['promo_price'])):,} | Total HPP: Rp{int(round(res['total_hpp'])):,}\n"
        f"• Estimasi laba setelah diskon: Rp{int(round(res['estimated_profit'])):,} (margin {res['margin_percent']}%)\n"
        f"• Batas diskon maksimal (margin minimal {int(res['minimum_margin_percent'])}%): hingga {res['max_allowed_discount_percent']}%\n"
        f"• Status: {res['message']}"
    ).replace(",", ".")

@tool
def tool_analisis_aov_dan_promo(
    minimum_transaksi: Optional[float] = None,
    diskon_persen: float = 0.0,
    id_produk_hadiah: str = "",
    jumlah_hadiah: int = 1,
) -> str:
    """Mengambil indikator AOV, total transaksi valid, margin kotor, serta evaluasi promo per transaksi individual."""
    summary = HASIL_MARKETING["analysis"]
    cfg = muat_konfigurasi_promo()
    min_aktif = cfg["minimum_transaction"] if minimum_transaksi is None else float(minimum_transaksi)

    try:
        promo = conditional_promo(
            _SALES_RAFI,
            _PRODUCTS_RAFI,
            minimum_transaction=min_aktif,
            gift_product_id=str(id_produk_hadiah or "").strip() or None,
            gift_quantity=max(1, int(jumlah_hadiah)),
            discount_percent=float(diskon_persen),
            minimum_margin_percent=cfg["minimum_margin_percent"],
            maximum_discount_percent=cfg["maximum_discount_percent"],
        )
    except (ValueError, TypeError) as err:
        return str(err)

    return (
        "Ringkasan AOV & Evaluasi Promo (Agustus–September 2026):\n"
        f"• Total transaksi valid: {summary['total_transaksi']:,} transaksi | Pendapatan: Rp{int(round(summary['total_pendapatan'])):,}\n"
        f"• Indikator rata-rata belanja (AOV): Rp{int(round(summary['aov'])):,} | Margin kotor rata-rata: {summary['estimasi_margin_kotor_percent']}%\n"
        "  (Catatan: AOV digunakan sebagai indikator rata-rata belanja, bukan penentu tunggal kelayakan promo; kelayakan dinilai per transaksi individual.)\n"
        f"• Aturan promo aktif: min belanja Rp{int(round(min_aktif)):,}, min margin {cfg['minimum_margin_percent']}%, maks diskon {cfg['maximum_discount_percent']}%\n"
        f"• Diskon yang disimulasikan: {promo['discount_percent']}%\n"
        f"• Memenuhi minimum belanja: {promo['jumlah_transaksi_memenuhi_minimum']} dari {promo['total_transaksi']:,} transaksi\n"
        f"• Benar-benar lolos seluruh syarat promo (setelah cek margin): {promo['transactions_eligible_after_margin_check']} transaksi "
        f"(ditolak cek margin: {promo['transactions_rejected_after_margin_check']} transaksi)"
    ).replace(",", ".")


@tool
def tool_pasangan_produk_dibeli_bersama(top_n: int = 5) -> str:
    """Menampilkan pasangan produk yang paling sering dibeli bersamaan dalam satu transaksi."""
    kombinasi = HASIL_MARKETING["product_combinations"][: max(1, min(top_n, 10))]
    if not kombinasi:
        return "Belum ada data pasangan produk yang sering dibeli bersama."
    baris = [f"Top {len(kombinasi)} pasangan menu paling sering dibeli bersama (Agustus–September 2026):\n"]
    for i, item in enumerate(kombinasi, start=1):
        baris.append(f"{i}. {item['produk_1']} + {item['produk_2']} ({item['jumlah_transaksi_bersama']} transaksi bersama)")
    return "\n".join(baris)


@tool
def tool_rekomendasi_kampanye_event(event_name: str = "") -> str:
    """Analisis kampanye momentum berdasarkan data historis penjualan, popularitas produk, laba, dan margin."""
    ev = str(event_name or "").lower().strip().replace(" ", "_")
    if "gajian" in ev or "payday" in ev:
        ev = "payday"
    elif "kembar" in ev or "double" in ev or ev in ("10", "11", "12"):
        ev = "double_date"
    elif any(k in ev for k in ("ramadan", "ramadhan", "puasa", "lebaran")):
        ev = "ramadan"
    elif any(k in ev for k in ("akhir_pekan", "minggu", "sabtu", "weekend")):
        ev = "weekend"

    daftar_event = ["weekend", "payday", "double_date", "ramadan"]
    event_diproses = daftar_event if (not ev or ev in ("all", "semua", "umum", "momentum", "event")) else [ev if ev in EVENTS else "weekend"]

    hasil_akhir = ["Analisis Kampanye Momentum Pemasaran Dapoyumya:"]
    for kode_ev in event_diproses:
        info = recommend_event_campaign(kode_ev)
        hasil_akhir.append(f"\n• {info['name']} — {info['description']}")
        target_date = _tanggal_representatif_event(kode_ev)
        if target_date is None:
            hasil_akhir.append("  Belum tersedia tanggal historis Ramadan pada periode data Agustus–September 2026.")
            continue

        hasil = momentum_marketing(_SALES_RAFI, _PRODUCTS_RAFI, target_date)
        analisis = next((x for x in hasil.get("event_analysis", []) if x.get("event_key") == kode_ev), None)
        if not analisis or analisis.get("historical_transaction_count", 0) == 0:
            hasil_akhir.append("  Belum ada transaksi historis yang cocok untuk momen ini.")
            continue

        hasil_akhir.append(
            f"  Transaksi historis: {analisis['historical_transaction_count']:,} transaksi | "
            f"Pendapatan historis: Rp{int(round(analisis['historical_revenue'])):,}".replace(",", ".")
        )
        top_pop = [p["nama_produk"] for p in (analisis.get("most_popular") or [])[:3]]
        top_prof = [p["nama_produk"] for p in (analisis.get("highest_profit") or [])[:3]]
        if top_pop:
            hasil_akhir.append(f"  Terlaris: {', '.join(top_pop)}")
        if top_prof:
            hasil_akhir.append(f"  Laba tertinggi: {', '.join(top_prof)}")

    return "\n".join(hasil_akhir)


@tool
def tool_perkiraan_mingguan_dan_kalender(target_periode: str = "minggu depan") -> str:
    """Membaca kalender 7 hari ke depan, mendeteksi momen promo, dan menghitung estimasi penjualan mingguan."""
    info = _hitung_kalender_mingguan()
    baris = [
        f"Kalender saat ini: {info['hari_ini_label']}. Rentang 7 hari ke depan: {info['rentang_label']}.\n",
        f"• Momen promo 7 hari ke depan: {', '.join(info['momen_terdeteksi']) if info['momen_terdeteksi'] else 'Hari biasa (weekday reguler)'}",
        f"• Estimasi target penjualan 1 minggu ke depan: sekitar {info['estimasi_mingguan']:,} paket (tren Agustus {info['total_ags']:,} -> September {info['total_sep']:,} paket, {info['pertumbuhan_pct']}%).".replace(",", "."),
        "\nTop 5 menu prioritas minggu depan:",
    ]
    for i, item in enumerate(info["top5"], start=1):
        baris.append(f"{i}. {item['nama_produk']} ({item['isi_produk']} pcs) — sekitar {item['estimasi_minggu']} paket/minggu")
    return "\n".join(baris)


@tool
def tool_simulasi_kombinasi_bundling_custom(daftar_menu: str) -> str:
    """Menghitung harga normal, HPP aktual, estimasi laba kotor, dan margin kombinasi menu usulan Owner."""
    df = _siapkan_tabel_produk_bundling()
    potongan = [p.strip() for p in re.split(r",|\+|&|\bdan\b|\bsama\b", daftar_menu, flags=re.IGNORECASE) if p.strip()]
    if len(potongan) < 2:
        return "Sebutkan minimal 2 nama menu yang ingin disimulasikan kombinasinya."

    terpilih = []
    for q in potongan:
        toks = [w for w in re.findall(r"[a-z0-9]+", q.lower()) if w not in {"dimsum", "series", "paket", "yang"}]
        if not toks:
            continue
        sub = df[df["label_tampil"].str.lower().apply(lambda nm: all(t in nm for t in toks))]
        if not sub.empty:
            terpilih.append(sub.sort_values("total_terjual", ascending=False).iloc[0])

    if len(terpilih) < 2:
        return "Menu yang cocok kurang dari 2 item valid di katalog Dapoyumya."

    tot_h = sum(float(x["harga_jual"]) for x in terpilih)
    tot_hpp = sum(float(x["hpp"]) for x in terpilih)
    tot_laba = tot_h - tot_hpp
    margin = round((tot_laba / tot_h) * 100.0, 1) if tot_h else 0.0
    nama_gab = " + ".join(x["label_tampil"] for x in terpilih)
    return (
        f"Hasil simulasi kombinasi usulan ({nama_gab}):\n"
        f"• Harga normal: Rp{int(round(tot_h)):,} | Total HPP: Rp{int(round(tot_hpp)):,}\n"
        f"• Estimasi laba kotor: Rp{int(round(tot_laba)):,} (margin sekitar {margin}%)"
    ).replace(",", ".")


TOOLS_MARKETING = [
    tool_lihat_aturan_promo,
    tool_simulasi_aturan_promo,
    tool_simpan_aturan_promo,
    tool_reset_aturan_promo,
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
        "- Menyusun Top 5 rekomendasi paket bundling GA dan filter khusus sesuai syarat Owner.\n"
        "- Mengelola aturan promo Owner (lihat, simulasi sementara, simpan permanen, dan reset default).\n"
        "- Menghitung simulasi diskon bundling, analisis AOV & promo bersyarat, pasangan dibeli bersama, serta kampanye momentum event historis."
    ),
    instruksi_khusus=(
        "1. SELALU panggil tool sebelum menjawab. Jangan mengarang angka atau aturan promo.\n"
        "2. Jika Owner bertanya tentang aturan promo aktif -> panggil tool_lihat_aturan_promo; simulasi -> tool_simulasi_aturan_promo (jangan simpan); simpan permanen -> tool_simpan_aturan_promo; reset -> tool_reset_aturan_promo.\n"
        "3. Jika Owner meminta 5 rekomendasi bundling atau bundling dengan syarat khusus -> panggil tool_rekomendasi_bundling. Jika Owner meminta opsi bundling LAIN di luar 5 paket yang sudah tampil (misal 'selain ini ada lagi ga?' atau 'opsi bundling lainnya'), WAJIB panggil tool_rekomendasi_bundling dengan alternatif_lain=True.\n"
        "4. Jika Owner menanyakan produk terlaris/laba/margin saat weekend, payday, tanggal kembar, atau Ramadan -> WAJIB panggil tool_rekomendasi_kampanye_event.\n"
        "5. Jika Owner menanyakan simulasi diskon atau batas diskon untuk Paket Bundling 1–5, WAJIB langsung panggil tool_simulasi_diskon_bundling dengan nomor_bundling dan diskon_persen saja (harga normal dan HPP otomatis diambil dari data sistem). Untuk AOV/promo bersyarat -> panggil tool_analisis_aov_dan_promo.\n"
        "6. SINKRONISASI TAB & KONTEKS FORM AKTIF: Perhatikan blok [Fokus tab aktif] dan [Konteks hasil form] di awal pesan. Jika Owner menyebut 'paket ini', 'aturan ini', atau 'event ini', WAJIB gunakan paket bundling, angka aturan promo, atau momen event pada [Konteks hasil form] sebagai acuan utama."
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
        respons = llm.invoke([SystemMessage(content=SYSTEM_PROMPT_MARKETING)] + state["messages"])
        return {"messages": [respons]}

    builder = StateGraph(MessagesState)
    builder.add_node("agent_marketing", node_agent)
    builder.add_node("tools_marketing", ToolNode(TOOLS_MARKETING))
    builder.add_edge(START, "agent_marketing")
    builder.add_conditional_edges("agent_marketing", tools_condition, {"tools": "tools_marketing", END: END})
    builder.add_edge("tools_marketing", "agent_marketing")
    return builder.compile()


GRAPH_MARKETING = _bangun_graph_marketing()


def _fallback_lokal_marketing(pesan: str, p_norm: str) -> str:
    if any(k in p_norm for k in ["aturan promo", "konfigurasi promo"]):
        return tool_lihat_aturan_promo.invoke({})
    if any(k in p_norm for k in ["minggu depan", "kalender", "jadwal"]):
        return tool_perkiraan_mingguan_dan_kalender.invoke({})
    if "diskon" in p_norm and "bundling" in p_norm:
        m_d = re.search(r"(\d+)\s*%", p_norm)
        return tool_simulasi_diskon_bundling.invoke({"nomor_bundling": 1, "diskon_persen": float(m_d.group(1)) if m_d else 10.0})
    if any(k in p_norm for k in ["bundling", "bundle", "paket hemat", "kombinasi"]):
        return tool_rekomendasi_bundling.invoke({"top_n": 5})
    if any(k in p_norm for k in ["dibeli bersama", "pasangan", "bareng"]):
        return tool_pasangan_produk_dibeli_bersama.invoke({"top_n": 5})
    if any(k in p_norm for k in ["momentum", "event", "kampanye", "weekend", "akhir pekan", "payday", "gajian", "ramadan", "tanggal kembar"]):
        return tool_rekomendasi_kampanye_event.invoke({"event_name": p_norm})
    return tool_analisis_aov_dan_promo.invoke({})

def _ringkas_riwayat_marketing(teks: str) -> str:
    baris = [b.strip() for b in str(teks or "").splitlines() if b.strip() and not b.strip().startswith("|")]
    return " ".join(baris)[:320]

def proses_agent_marketing(pesan: str, p_norm: str, riwayat: Optional[List[dict]] = None) -> dict:
    """Entry point chat Agent Marketing berbasis LangChain + LangGraph."""
    riwayat = riwayat or []
    try:
        messages = []
        for item in riwayat[-2:]:
            if item.get("pertanyaan"):
                messages.append(HumanMessage(content=str(item["pertanyaan"])[:250]))
            if item.get("jawaban"):
                messages.append(AIMessage(content=_ringkas_riwayat_marketing(item["jawaban"])))
        messages.append(HumanMessage(content=pesan))

        hasil = GRAPH_MARKETING.invoke({"messages": messages})
        teks_akhir = hasil["messages"][-1].content.strip()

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


# =====================================================================
# ADAPTOR TERSTRUKTUR — HALAMAN AGENT MARKETING (/api/marketing/*)
# =====================================================================
def _format_paket_ui(item: dict, rank: int, cfg: dict) -> Dict[str, Any]:
    harga = float(item["total_harga_normal"])
    hpp = float(item["total_hpp"])
    laba = float(item["estimasi_laba"])
    margin_pct = round((laba / harga) * 100.0, 1) if harga > 0 else 0.0
    sim_max = calculate_bundle_price(
        normal_price=harga,
        total_hpp=hpp,
        discount_percent=cfg["maximum_discount_percent"],
        minimum_margin_percent=cfg["minimum_margin_percent"],
        max_discount_percent=30.0,
    )
    return {
        "peringkat": rank,
        "id_produk": item.get("id_produk") or [],
        "produk": item.get("produk") or [],
        "label_gabungan": _format_nama_item_ga(item),
        "kategori": item.get("kategori") or [],
        "jumlah_produk": int(item.get("jumlah_produk", len(item.get("produk", [])))),
        "jumlah_family": int(item.get("jumlah_family", 0)),
        "total_harga_normal": round(harga),
        "total_hpp": round(hpp),
        "estimasi_laba": round(laba),
        "margin_normal_pct": margin_pct,
        "total_popularitas": int(round(item.get("total_popularitas", 0))),
        "fitness": round(float(item["fitness"]), 2) if item.get("fitness") is not None else round(float(item.get("skor", 0)), 2),
        "sumber_skor": "Fitness GA" if item.get("fitness") is not None else "Skor Filter",
        "max_diskon_aman": sim_max["max_allowed_discount_percent"],
    }


def _hitung_kalender_mingguan() -> Dict[str, Any]:
    hari_ini = datetime.date.today()
    mulai = hari_ini + datetime.timedelta(days=1)
    akhir = hari_ini + datetime.timedelta(days=7)
    bulan_id = ["", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"]
    hari_id = ["Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu", "Minggu"]

    momen = []
    for offset in range(1, 8):
        tgl = hari_ini + datetime.timedelta(days=offset)
        for ev in detect_events(tgl):
            if ev["event_key"] == "weekend":
                momen.append(f"Akhir pekan ({hari_id[tgl.weekday()]}, {tgl.day} {bulan_id[tgl.month]})")
            elif ev["event_key"] == "payday" and "Momen gajian (Payday)" not in momen:
                momen.append("Momen gajian (Payday)")
            elif ev["event_key"] == "double_date":
                momen.append(f"Tanggal kembar {tgl.day}.{tgl.month}")

    df = _DF_HPP_CACHE.copy()
    df["ags"] = pd.to_numeric(df.get("terjual_agustus", 0), errors="coerce").fillna(0)
    df["sep"] = pd.to_numeric(df.get("terjual_september", 0), errors="coerce").fillna(0)
    total_ags = int(df["ags"].sum())
    total_sep = int(df["sep"].sum())
    est_minggu = int(round(total_sep / 4.3)) if total_sep > 0 else 0
    tumbuh = round(((total_sep - total_ags) / total_ags) * 100.0, 1) if total_ags > 0 else 0.0

    top5 = []
    for r in df.sort_values("sep", ascending=False).head(5).itertuples():
        top5.append({
            "nama_produk": str(r.nama_produk),
            "kategori": str(r.kategori_produk),
            "isi_produk": int(r.isi_produk),
            "harga_produk": int(round(float(r.harga_produk))),
            "margin_pct": round(float(r.gross_margin_aktual) * 100.0, 1),
            "estimasi_minggu": max(1, int(round(float(r.sep) / 4.3))),
        })

    return {
        "hari_ini_label": f"{hari_id[hari_ini.weekday()]}, {hari_ini.day} {bulan_id[hari_ini.month]} {hari_ini.year}",
        "rentang_label": f"{mulai.day} {bulan_id[mulai.month]} – {akhir.day} {bulan_id[akhir.month]} {akhir.year}",
        "momen_terdeteksi": momen,
        "total_ags": total_ags,
        "total_sep": total_sep,
        "estimasi_mingguan": est_minggu,
        "pertumbuhan_pct": tumbuh,
        "top5": top5,
    }


def ambil_overview_marketing() -> Dict[str, Any]:
    cfg = muat_konfigurasi_promo()
    summary = HASIL_MARKETING["analysis"]
    promo = conditional_promo(
        _SALES_RAFI,
        _PRODUCTS_RAFI,
        minimum_transaction=cfg["minimum_transaction"],
        minimum_margin_percent=cfg["minimum_margin_percent"],
        maximum_discount_percent=cfg["maximum_discount_percent"],
        discount_percent=cfg["maximum_discount_percent"],
    )
    ga_list = [_format_paket_ui(it, i + 1, cfg) for i, it in enumerate(_ambil_bundling_ga())]
    safe_disc = rekomendasi_diskon_aman(
        _SALES_RAFI,
        _PRODUCTS_RAFI,
        minimum_margin_percent=cfg["minimum_margin_percent"],
        maximum_discount_percent=cfg["maximum_discount_percent"],
    )
    df_prod = _siapkan_tabel_produk_bundling()
    produk_list = [
        {
            "id_produk": str(r.id_produk),
            "label": str(r.label_tampil),
            "kategori": str(r.kategori),
            "harga_jual": int(round(float(r.harga_jual))),
            "hpp": int(round(float(r.hpp))),
        }
        for r in df_prod.sort_values(["kategori", "nama_produk", "isi"]).itertuples()
    ]

    return {
        "status": "ok",
        "engine": "Genetic Algorithm + Rule-Based Promo",
        "summary": summary,
        "promo_config": cfg,
        "default_promo_config": DEFAULT_PROMO_CONFIG,
        "conditional_promo": promo,
        "bundling_ga": ga_list,
        "pasangan_bersama": HASIL_MARKETING["product_combinations"],
        "diskon_aman_produk": safe_disc,
        "produk_list": produk_list,
    }


def proses_bundling_marketing(payload: Dict[str, Any]) -> Dict[str, Any]:
    cfg = muat_konfigurasi_promo()
    jumlah_produk = int(payload.get("jumlah_produk") or 0)
    min_keuntungan = float(payload.get("min_keuntungan") if payload.get("min_keuntungan") not in (None, "") else MIN_PROFIT)
    maks_family = int(payload.get("maks_family") if payload.get("maks_family") not in (None, "") else MAX_FAMILY_PRODUCTS)
    prioritas = str(payload.get("prioritas") or "seimbang").lower().strip()
    top_n = max(1, min(int(payload.get("top_n") or 5), 5))

    pakai_default_ga = (
        jumlah_produk == 0
        and abs(min_keuntungan - float(MIN_PROFIT)) < 1e-6
        and maks_family == int(MAX_FAMILY_PRODUCTS)
        and prioritas == "seimbang"
        and top_n == 5
    )

    if pakai_default_ga:
        raw = _ambil_bundling_ga()
        mode_engine = "Genetic Algorithm (Top 5)"
    else:
        raw = cari_bundling_dengan_filter(
            _siapkan_tabel_produk_bundling(),
            jumlah_produk=jumlah_produk,
            min_keuntungan=min_keuntungan,
            maks_family=maks_family,
            prioritas=prioritas,
            top_n=top_n,
        )
        mode_engine = "Pencarian Kombinasi Berfilter"

    items = [_format_paket_ui(it, i + 1, cfg) for i, it in enumerate(raw)]
    return {
        "status": "ok",
        "engine": mode_engine,
        "items": items,
        "promo_config": cfg,
    }


def proses_diskon_bundling_marketing(payload: Dict[str, Any]) -> Dict[str, Any]:
    cfg = muat_konfigurasi_promo()
    try:
        harga_normal = float(payload.get("normal_price") or 0)
        total_hpp = float(payload.get("total_hpp") or 0)
        diskon_pct = float(payload.get("discount_percent") or 0)
        res = calculate_bundle_price(
            normal_price=harga_normal,
            total_hpp=total_hpp,
            discount_percent=diskon_pct,
            minimum_margin_percent=cfg["minimum_margin_percent"],
            max_discount_percent=max(30.0, cfg["maximum_discount_percent"]),
        )
        melebihi_aturan_owner = diskon_pct > cfg["maximum_discount_percent"]
        res["owner_max_discount_percent"] = cfg["maximum_discount_percent"]
        res["melebihi_aturan_owner"] = melebihi_aturan_owner
        return {"status": "ok", "data": res}
    except (ValueError, TypeError) as err:
        return {"status": "error", "message": str(err)}


def proses_promo_marketing(payload: Dict[str, Any]) -> Dict[str, Any]:
    aksi = str(payload.get("action") or "simulate").lower().strip()
    try:
        if aksi == "reset":
            cfg = simpan_konfigurasi_promo(DEFAULT_PROMO_CONFIG)
            status_pesan = "Aturan promo dikembalikan ke pengaturan awal dan disimpan sebagai aturan aktif."
            tersimpan = True
            diskon_val = cfg["maximum_discount_percent"]
        else:
            cfg_input = validasi_konfigurasi_promo({
                "minimum_transaction": payload.get("minimum_transaction", DEFAULT_PROMO_CONFIG["minimum_transaction"]),
                "minimum_margin_percent": payload.get("minimum_margin_percent", DEFAULT_PROMO_CONFIG["minimum_margin_percent"]),
                "maximum_discount_percent": payload.get("maximum_discount_percent", DEFAULT_PROMO_CONFIG["maximum_discount_percent"]),
            })
            diskon_uji = payload.get("discount_percent")
            if diskon_uji in (None, ""):
                diskon_val = cfg_input["maximum_discount_percent"]
            else:
                diskon_val = float(diskon_uji)

            if aksi == "save":
                cfg = simpan_konfigurasi_promo(cfg_input)
                # Pastikan diskon evaluasi tidak melebihi batas baru saat menyimpan aturan
                diskon_val = max(0.0, min(diskon_val, cfg["maximum_discount_percent"]))
                status_pesan = "Aturan promo baru berhasil disimpan sebagai konfigurasi aktif."
                tersimpan = True
            else:
                cfg = cfg_input
                if diskon_val < 0 or diskon_val > cfg["maximum_discount_percent"]:
                    raise ValueError(
                        f"Diskon simulasi ({diskon_val:g}%) harus berada di antara 0% sampai "
                        f"maksimal diskon ({cfg['maximum_discount_percent']:g}%)."
                    )
                status_pesan = "Hasil simulasi sementara — aturan promo aktif belum diubah."
                tersimpan = False

        gift_id = str(payload.get("gift_product_id") or "").strip() or None
        gift_qty = max(1, int(payload.get("gift_quantity") or 1)) if gift_id else 0

        hasil = conditional_promo(
            _SALES_RAFI,
            _PRODUCTS_RAFI,
            minimum_transaction=cfg["minimum_transaction"],
            gift_product_id=gift_id,
            gift_quantity=gift_qty,
            discount_percent=diskon_val,
            minimum_margin_percent=cfg["minimum_margin_percent"],
            maximum_discount_percent=cfg["maximum_discount_percent"],
        )
        safe_disc = rekomendasi_diskon_aman(
            _SALES_RAFI,
            _PRODUCTS_RAFI,
            minimum_margin_percent=cfg["minimum_margin_percent"],
            maximum_discount_percent=cfg["maximum_discount_percent"],
        )
        return {
            "status": "ok",
            "action": aksi,
            "tersimpan": tersimpan,
            "pesan": status_pesan,
            "config_digunakan": cfg,
            "config_aktif": muat_konfigurasi_promo(),
            "data": hasil,
            "diskon_aman_produk": safe_disc,
        }
    except Exception as err:
        return {"status": "error", "message": str(err)}


def ambil_event_marketing(event_name: Optional[str] = None) -> Dict[str, Any]:
    kode = str(event_name or "weekend").lower().strip()
    if kode not in EVENTS:
        kode = "weekend"

    info = recommend_event_campaign(kode)
    target_date = _tanggal_representatif_event(kode)
    analisis = None
    if target_date is not None:
        hasil = momentum_marketing(_SALES_RAFI, _PRODUCTS_RAFI, target_date)
        analisis = next((x for x in hasil.get("event_analysis", []) if x.get("event_key") == kode), None)

    return {
        "status": "ok",
        "event": info,
        "tanggal_referensi": target_date.isoformat() if target_date else None,
        "analisis": analisis,
        "kalender_mingguan": _hitung_kalender_mingguan(),
    }