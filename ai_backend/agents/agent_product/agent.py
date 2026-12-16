import math
import re
from typing import List, Optional

from langchain_core.messages import AIMessage, HumanMessage, SystemMessage
from langchain_core.tools import tool
from langchain_groq import ChatGroq
from langgraph.graph import END, START, MessagesState, StateGraph
from langgraph.prebuilt import ToolNode, tools_condition

from ai_backend.agents.agent_product.core.catalog_dfs import (
    bangun_pohon_katalog,
    dfs_telusuri_katalog,
)
from ai_backend.agents.agent_product.core.expert_system import (
    diagnosa_performa_produk,
    estimasi_harga_varian_baru,
)
from ai_backend.config_api import GROQ_API_KEY, GROQ_MODEL, TIMEOUT_DETIK
from ai_backend.data_loader import (
    muat_data_produk,
    muat_hpp_produk,
    muat_rekap_penjualan,
)
from ai_backend.prompts import bersihkan_format_jawaban, susun_prompt_agent

# Muat seluruh dataset Agent Product sekali saat server menyala
DF_PRODUK = muat_data_produk()
DF_HPP = muat_hpp_produk()
DF_REKAP = muat_rekap_penjualan()
POHON_KATALOG = bangun_pohon_katalog(DF_PRODUK)
FAKTA_DIAGNOSA = diagnosa_performa_produk(DF_HPP)

PENJELASAN_STATUS = {
    "Menu Unggulan": "Penjualan tinggi (minimal 50 paket) dan margin kotor sehat (minimal 50%).",
    "Laris tapi Margin Tipis": "Penjualan tinggi (minimal 50 paket), namun margin kotor masih di bawah target 50%.",
    "Menu Potensial": "Margin kotor tinggi (minimal 50%), tetapi penjualan masih di bawah 20 paket.",
    "Menu Stabil": "Penjualan berada di tingkat menengah (20–49 paket) dengan performa stabil.",
    "Perlu Evaluasi": "Penjualan rendah (di bawah 20 paket) sekaligus margin kotor tipis (di bawah 50%); perlu tinjauan harga atau varian.",
}


def _fmt_rp(val: float) -> str:
    return f"Rp{int(round(val)):,}".replace(",", ".")


def _fmt_pct(val: float) -> str:
    return f"{float(val):.1f}".replace(".", ",")


def _buat_tabel_keuangan_dan_keterangan(daftar_produk: List[dict], kol_vol: str = "total_terjual") -> str:
    """Menyusun tabel Markdown keuangan lengkap + penjelasan istilah dan arti status."""
    baris = [
        "| Menu | Terjual | Harga Jual | HPP | Laba Kotor/Paket | Margin Kotor | Status |",
        "| --- | --- | --- | --- | --- | --- | --- |",
    ]
    status_muncul = []

    for x in daftar_produk:
        harga_fmt = _fmt_rp(x["harga"])
        hpp_fmt = _fmt_rp(x["hpp"])
        laba_kotor = x["harga"] - x["hpp"]
        laba_fmt = _fmt_rp(laba_kotor)
        margin_fmt = str(x["margin_pct"]).replace(".", ",")
        status = x["kelas"]
        if status not in status_muncul:
            status_muncul.append(status)

        baris.append(
            f"| {x['nama_lengkap']} ({x['kategori']}) | {x[kol_vol]} paket | {harga_fmt} | {hpp_fmt} | {laba_fmt} | {margin_fmt}% | {status} |"
        )

    baris.append("")
    baris.append("Keterangan:")
    baris.append("• HPP (Harga Pokok Penjualan): modal bahan baku dan kemasan per paket.")
    baris.append("• Laba Kotor/Paket: selisih Harga Jual dikurangi HPP (keuntungan sebelum biaya operasional seperti listrik, sewa, dan gaji).")
    baris.append("• Margin Kotor: persentase laba kotor terhadap harga jual — berbeda dengan margin bersih yang sudah dipotong seluruh biaya operasional lainnya.")
    baris.append("• Arti Status:")
    for st in status_muncul:
        arti = PENJELASAN_STATUS.get(st, "Kategori performa menu berdasarkan volume terjual dan margin kotor.")
        baris.append(f"  - {st}: {arti}")

    return "\n".join(baris)


def _ringkasan_margin_per_kategori() -> str:
    """Menghitung rata-rata margin, total terjual, dan total omzet per kategori series."""
    grup: dict[str, list] = {}
    for x in FAKTA_DIAGNOSA["produk"]:
        grup.setdefault(x["kategori"], []).append(x)

    baris = [
        "Berikut perbandingan performa dan rata-rata margin kotor per kategori menu (periode Agustus–September 2026):\n",
        "| Kategori | Varian | Terjual | Total Omzet | Rata-rata Margin |",
        "| --- | --- | --- | --- | --- |",
    ]
    urutan = sorted(
        grup.items(),
        key=lambda kv: -(sum(i["margin_pct"] for i in kv[1]) / max(1, len(kv[1]))),
    )
    for kat, items in urutan:
        avg_m = sum(i["margin_pct"] for i in items) / max(1, len(items))
        tot_v = sum(i["total_terjual"] for i in items)
        tot_o = sum(i["total_omzet"] for i in items)
        baris.append(f"| {kat} | {len(items)} varian | {tot_v} paket | {_fmt_rp(tot_o)} | {_fmt_pct(avg_m)}% |")
    return "\n".join(baris)


def _evaluasi_kewajaran_harga(
    nama_produk: str,
    kategori: str,
    isi_baru: int,
    harga_uji: int,
    hpp_paket: int,
    target_margin_pct: float,
    harga_rek: int,
) -> dict:
    """Mengevaluasi kelayakan margin & kewajaran harga/pcs terhadap varian eksisting katalog."""
    laba_uji = harga_uji - hpp_paket
    margin_uji = round((laba_uji / max(1, harga_uji)) * 100, 1)
    harga_pcs_uji = int(round(harga_uji / max(1, isi_baru)))

    sub = DF_PRODUK[DF_PRODUK["nama_produk"].str.lower().str.contains(nama_produk.lower(), na=False)]
    if kategori:
        sub_kat = sub[sub["kategori_produk"].str.lower().str.contains(kategori.lower(), na=False)]
        if not sub_kat.empty:
            sub = sub_kat

    catatan = []
    status_wajar = "Wajar & Aman"
    ref_isi_max = int(sub["isi_produk"].max()) if not sub.empty else 0
    ref_pcs_min = int(round(float(sub["harga_produk_per_pcs"].min()))) if not sub.empty else 0
    ref_pcs_max = int(round(float(sub["harga_produk_per_pcs"].max()))) if not sub.empty else 0

    if harga_uji <= hpp_paket:
        status_wajar = "Tidak Disarankan (Rugi)"
        catatan.append(
            f"Harga {_fmt_rp(harga_uji)} tidak menutup HPP ({_fmt_rp(hpp_paket)}), "
            f"sehingga setiap paket justru merugi {_fmt_rp(abs(laba_uji))}."
        )
    else:
        if margin_uji < target_margin_pct:
            status_wajar = "Perlu Hati-hati (Margin di Bawah Target)"
            catatan.append(
                f"Margin kotor turun menjadi {_fmt_pct(margin_uji)}% (di bawah target minimal {target_margin_pct:.0f}%)."
            )

        if ref_pcs_min > 0 and isi_baru > ref_isi_max and harga_pcs_uji > ref_pcs_min:
            batas_setara = int(math.floor((ref_pcs_min * isi_baru) / 1000.0) * 1000)
            status_wajar = "Perlu Dipertimbangkan (Lebih Mahal per Pcs dari Paket Kecil)"
            catatan.append(
                f"Secara margin memang {_fmt_pct(margin_uji)}%, tetapi di harga {_fmt_rp(harga_uji)} jatuhnya {_fmt_rp(harga_pcs_uji)}/pcs — "
                f"ini justru lebih mahal dibanding harga satuan varian eksisting (mulai {_fmt_rp(ref_pcs_min)}/pcs untuk isi {ref_isi_max} pcs). "
                f"Pembeli paket besar biasanya berharap harga per pcs lebih hemat; kalau lebih mahal, mereka cenderung memilih beli beberapa paket kecil saja. "
                f"Agar tetap logis dan tidak melampaui harga eceran paket kecil, batas atas yang wajar sekitar {_fmt_rp(batas_setara)}."
            )
        elif harga_uji > int(round(harga_rek * 1.12)):
            status_wajar = "Perlu Dipertimbangkan (Jauh di Atas Tangga Katalog)"
            catatan.append(
                f"Harga {_fmt_rp(harga_uji)} lebih tinggi {_fmt_rp(harga_uji - harga_rek)} dari rekomendasi katalog ({_fmt_rp(harga_rek)}), "
                f"sehingga berisiko terasa mahal bagi pelanggan kecuali ada nilai tambah khusus (misalnya kemasan hampers atau bonus saus)."
            )
        elif abs(harga_uji - harga_rek) <= 2000 and margin_uji >= target_margin_pct:
            status_wajar = "Wajar & Praktis"
            selisih = harga_uji - harga_rek
            arah = f"naik {_fmt_rp(selisih)}" if selisih >= 0 else f"turun {_fmt_rp(abs(selisih))}"
            info_eks = (
                f" (varian eksisting berada di kisaran {_fmt_rp(ref_pcs_min)}–{_fmt_rp(ref_pcs_max)}/pcs)"
                if ref_pcs_min > 0 and ref_pcs_min != ref_pcs_max
                else (f" (varian eksisting {_fmt_rp(ref_pcs_min)}/pcs)" if ref_pcs_min > 0 else "")
            )
            catatan.append(
                f"Selisihnya tipis ({arah} dari rekomendasi {_fmt_rp(harga_rek)}) sehingga pembulatan ke {_fmt_rp(harga_uji)} "
                f"({_fmt_rp(harga_pcs_uji)}/pcs) tergolong praktis dan tetap menjaga margin aman di {_fmt_pct(margin_uji)}%{info_eks}."
            )
        elif margin_uji >= target_margin_pct:
            catatan.append(
                f"Harga {_fmt_rp(harga_uji)} ({_fmt_rp(harga_pcs_uji)}/pcs) masih berada dalam kisaran wajar tangga harga katalog "
                f"dengan margin kotor {_fmt_pct(margin_uji)}%."
            )

    return {
        "laba_uji": laba_uji,
        "margin_uji": margin_uji,
        "harga_pcs_uji": harga_pcs_uji,
        "status_wajar": status_wajar,
        "catatan": catatan,
    }


@tool
def tool_jelajahi_katalog_menu(
    kategori: Optional[str] = None,
    kata_kunci: Optional[str] = None,
    max_harga: Optional[int] = None,
) -> str:
    """
    [Fitur 1 - Product Catalog Retrieval] Menelusuri struktur hierarkis katalog 36 varian menu
    Dapoyumya (Kategori ke Menu ke Varian) berdasarkan kategori ('Premium Series', 'Reguler Series',
    'Family Series', 'Favorit Goreng'), kata kunci nama produk, atau batas harga maksimal.
    """
    hasil = dfs_telusuri_katalog(
        POHON_KATALOG,
        kategori=kategori,
        kata_kunci=kata_kunci,
        max_harga=max_harga,
    )
    if not hasil:
        return "Tidak ditemukan varian menu yang cocok di katalog Dapoyumya."

    judul = f"Kategori {kategori}" if kategori else "Seluruh kategori katalog"
    baris = [
        f"Berdasarkan data katalog produk Dapoyumya, {judul} terdiri dari {len(hasil)} varian menu:\n",
        "| Menu | Kategori | Isi | Harga Jual | Harga/Pcs |",
        "| --- | --- | --- | --- | --- |",
    ]
    for v in hasil:
        pkt = f" Paket {v['paket']}" if v["paket"] not in ("-", "nan", "") else ""
        baris.append(
            f"| {v['nama_produk']}{pkt} | {v['kategori']} | {v['isi']} {v['satuan']} | {_fmt_rp(v['harga'])} | {_fmt_rp(v['harga_per_pcs'])} |"
        )
    return "\n".join(baris).strip()


@tool
def tool_diagnosa_performa_produk(
    filter_kelas: Optional[str] = None,
    kategori: Optional[str] = None,
    bulan: Optional[str] = None,
    nama_produk: Optional[str] = None,
    top_n: Optional[int] = None,
    sertakan_margin: bool = False,
    urutkan_berdasarkan: str = "terlaris",
) -> str:
    """
    [Fitur 2 - Product Performance & Margin Evaluation] Mendiagnosa performa dan margin laba kotor
    aktual 36 varian produk periode Agustus–September 2026.
    Parameter urutkan_berdasarkan:
    - 'terlaris' (default, penjualan tertinggi)
    - 'terendah' (penjualan terendah)
    - 'margin_tertinggi' (margin kotor % tertinggi)
    - 'margin_terendah' (margin kotor % terendah)
    - 'laba_tertinggi' (laba kotor Rupiah per paket tertinggi)
    - 'omzet_tertinggi' (total omzet tertinggi)
    - 'ringkasan_kategori' (perbandingan rata-rata margin & penjualan antar kategori series)
    Gunakan kategori ('Premium Series', 'Reguler Series', 'Family Series', 'Favorit Goreng') jika diminta per kategori.
    Gunakan bulan ('Agustus' atau 'September') jika diminta bulan tertentu.
    Gunakan filter_kelas: 'Menu Unggulan', 'Laris tapi Margin Tipis', 'Menu Potensial',
    'Menu Stabil', 'Perlu Evaluasi', atau 'belum_terjual' (untuk penjualan 0 paket).
    """
    urut = str(urutkan_berdasarkan or "terlaris").lower().strip()
    if urut == "ringkasan_kategori":
        return _ringkasan_margin_per_kategori()

    daftar = list(FAKTA_DIAGNOSA["produk"])

    if kategori:
        daftar = [x for x in daftar if kategori.lower() in x["kategori"].lower()]

    bln_clean = None
    kol_vol = "total_terjual"
    if bulan:
        b_low = bulan.lower().strip()
        if "agustus" in b_low:
            bln_clean = "Agustus"
            kol_vol = "terjual_agustus"
        elif "september" in b_low:
            bln_clean = "September"
            kol_vol = "terjual_september"

    if nama_produk:
        daftar = [x for x in daftar if nama_produk.lower() in x["nama_lengkap"].lower()]
    elif filter_kelas:
        fk = filter_kelas.lower().strip()
        if "belum" in fk or "nol" in fk or "0" in fk:
            daftar = [x for x in daftar if x[kol_vol] == 0]
        else:
            daftar = [x for x in daftar if fk in x["kelas"].lower()]

    ket_waktu = f"bulan {bln_clean} 2026" if bln_clean else "periode Agustus–September 2026"

    if not daftar:
        return f"Tidak ada produk yang cocok dengan kriteria tersebut pada data {ket_waktu}."

    if urut == "margin_tertinggi":
        daftar.sort(key=lambda x: (-x["margin_pct"], -x[kol_vol]))
    elif urut == "margin_terendah":
        daftar.sort(key=lambda x: (x["margin_pct"], -x[kol_vol]))
    elif urut == "laba_tertinggi":
        daftar.sort(key=lambda x: (-(x["harga"] - x["hpp"]), -x["margin_pct"]))
    elif urut == "omzet_tertinggi":
        daftar.sort(key=lambda x: (-x["total_omzet"], -x[kol_vol]))
    elif urut == "terendah":
        daftar.sort(key=lambda x: (x[kol_vol], x["margin_pct"]))
    else:
        daftar.sort(key=lambda x: (-x[kol_vol], -x["total_terjual"], -x["margin_pct"]))

    if top_n is not None:
        batas = max(1, min(int(top_n), len(daftar)))
    elif filter_kelas or nama_produk:
        batas = len(daftar)
    else:
        batas = min(5, len(daftar))

    pilihan = daftar[:batas]
    tampilkan_keuangan = (
        sertakan_margin
        or urut in ("margin_tertinggi", "margin_terendah", "laba_tertinggi", "omzet_tertinggi")
        or bool(filter_kelas and ("margin" in filter_kelas.lower() or "evaluasi" in filter_kelas.lower()))
        or bool(nama_produk)
    )

    label_kat = f" di kategori {kategori}" if kategori else ""
    if filter_kelas:
        label_filter = (
            "penjualan 0 paket"
            if ("belum" in filter_kelas.lower() or "0" in filter_kelas.lower())
            else filter_kelas
        )
        pembuka = (
            f"Berdasarkan data penjualan Dapoyumya {ket_waktu}, "
            f"terdapat {len(daftar)} varian menu{label_kat} dalam kelompok {label_filter}"
            f"{f' (menampilkan {batas} teratas)' if batas < len(daftar) else ''}:"
        )
    elif urut == "margin_tertinggi":
        pembuka = f"Berikut {batas} varian menu dengan margin kotor tertinggi{label_kat} ({ket_waktu}):"
    elif urut == "margin_terendah":
        pembuka = f"Berikut {batas} varian menu dengan margin kotor terendah{label_kat} ({ket_waktu}):"
    elif urut == "laba_tertinggi":
        pembuka = f"Berikut {batas} varian menu dengan laba kotor per paket tertinggi{label_kat} ({ket_waktu}):"
    elif urut == "omzet_tertinggi":
        pembuka = f"Berikut {batas} varian menu dengan total omzet tertinggi{label_kat} ({ket_waktu}):"
    else:
        pembuka = (
            f"Berikut {batas} produk yang paling diminati{label_kat} berdasarkan data penjualan Dapoyumya {ket_waktu}:"
        )

    if tampilkan_keuangan:
        tabel_dan_ket = _buat_tabel_keuangan_dan_keterangan(pilihan, kol_vol=kol_vol)
        return f"{pembuka}\n\n{tabel_dan_ket}".strip()

    baris = [pembuka]
    for idx, x in enumerate(pilihan, start=1):
        if bln_clean:
            teks_terjual = f"Terjual di {bln_clean}: {x[kol_vol]} paket (total Agustus–September: {x['total_terjual']} paket)"
        else:
            teks_terjual = (
                f"Terjual: {x['total_terjual']} paket "
                f"(Agustus: {x['terjual_agustus']} paket, September: {x['terjual_september']} paket)"
            )
        baris.append(
            f"{idx}. {x['nama_lengkap']} ({x['kategori']})\n"
            f"   • {teks_terjual}"
        )

    baris.append(
        "Kalau mau lihat rincian harga, HPP, dan margin kotor dari menu di atas, ketik 'mau' saja ya."
    )
    return "\n\n".join(baris).strip()


@tool
def tool_estimasi_harga_varian_baru(
    nama_produk: str,
    isi_baru: int,
    kategori: Optional[str] = None,
    target_margin: float = 50.0,
    sertakan_margin: bool = True,
    harga_usulan: Optional[int] = None,
    target_laba_kotor: Optional[int] = None,
) -> str:
    """
    [Fitur 3 - New Variant Price & Margin Simulation] Menghitung rekomendasi harga jual,
    estimasi HPP aktual, proyeksi margin kotor (%), dan perkiraan keuntungan kotor (Rp)
    untuk ukuran isi baru, serta mengevaluasi harga jual usulan Owner (harga_usulan)
    atau target laba kotor per paket (target_laba_kotor) terhadap kewajaran tangga harga katalog.
    target_margin dalam persen (misal 45.0 untuk 45%, 50.0 untuk 50%, 55.0 untuk 55%).
    """
    tm_pct = max(15.0, min(80.0, float(target_margin or 50.0)))
    e = estimasi_harga_varian_baru(
        DF_PRODUK,
        DF_HPP,
        nama_produk=nama_produk,
        isi_baru=int(isi_baru),
        kategori=kategori,
        target_margin=tm_pct / 100.0,
    )

    hpp_paket_val = e["estimasi_hpp_paket"]
    hpp_pcs_val = e.get("estimasi_hpp_per_pcs", int(round(hpp_paket_val / max(1, e["isi_baru"]))))
    laba_pkt_val = e.get("estimasi_laba_kotor_paket", e["harga_rekomendasi"] - hpp_paket_val)
    laba_pcs_val = e.get("estimasi_laba_kotor_per_pcs", int(round(laba_pkt_val / max(1, e["isi_baru"]))))
    pemicu_harga = e.get("pemicu_harga", "")

    # Mode A: Evaluasi harga usulan / pembulatan custom dari Owner
    if harga_usulan is not None and int(harga_usulan) > 0:
        h_uji = int(harga_usulan)
        ev = _evaluasi_kewajaran_harga(
            nama_produk=e["nama_produk"],
            kategori=e["kategori"],
            isi_baru=e["isi_baru"],
            harga_uji=h_uji,
            hpp_paket=hpp_paket_val,
            target_margin_pct=tm_pct,
            harga_rek=e["harga_rekomendasi"],
        )
        baris = [
            f"Evaluasi harga usulan {_fmt_rp(h_uji)} untuk {e['nama_produk']} isi {e['isi_baru']} pcs ({e['kategori']}):\n",
            f"• Harga jual usulan: {_fmt_rp(h_uji)} ({_fmt_rp(ev['harga_pcs_uji'])}/pcs) — rekomendasi sistem: {_fmt_rp(e['harga_rekomendasi'])}",
            f"• Estimasi HPP aktual: sekitar {_fmt_rp(hpp_paket_val)}/paket ({_fmt_rp(hpp_pcs_val)}/pcs)",
            f"• Laba kotor per paket: sekitar {_fmt_rp(ev['laba_uji'])} (sebelum biaya operasional seperti listrik, sewa, dan gaji)",
            f"• Margin kotor: sekitar {_fmt_pct(ev['margin_uji'])}% (target minimal {tm_pct:.0f}%)",
            f"• Penilaian kewajaran: {ev['status_wajar']}",
        ]
        for c in ev["catatan"]:
            baris.append(f"• Pertimbangan: {c}")
        return "\n".join(baris)

    # Mode B: Evaluasi target laba kotor tertentu dari Owner
    if target_laba_kotor is not None and int(target_laba_kotor) > 0:
        t_laba = int(target_laba_kotor)
        harga_mentah = hpp_paket_val + t_laba
        h_bawah = int(math.floor(harga_mentah / 1000.0) * 1000)
        h_atas = int(math.ceil(harga_mentah / 1000.0) * 1000)
        ev_atas = _evaluasi_kewajaran_harga(
            nama_produk=e["nama_produk"],
            kategori=e["kategori"],
            isi_baru=e["isi_baru"],
            harga_uji=h_atas,
            hpp_paket=hpp_paket_val,
            target_margin_pct=tm_pct,
            harga_rek=e["harga_rekomendasi"],
        )
        laba_bawah = h_bawah - hpp_paket_val
        mrg_bawah = round((laba_bawah / max(1, h_bawah)) * 100, 1)

        baris = [
            f"Untuk mencapai laba kotor sekitar {_fmt_rp(t_laba)}/paket pada {e['nama_produk']} isi {e['isi_baru']} pcs ({e['kategori']}), "
            f"harga mentahnya {_fmt_rp(harga_mentah)} (HPP {_fmt_rp(hpp_paket_val)} + target laba {_fmt_rp(t_laba)}).\n",
            "| Opsi Harga Bulat | Harga / Pcs | Laba Kotor / Paket | Margin Kotor |",
            "| --- | --- | --- | --- |",
            f"| {_fmt_rp(h_bawah)} | {_fmt_rp(h_bawah / e['isi_baru'])} | {_fmt_rp(laba_bawah)} | {_fmt_pct(mrg_bawah)}% |",
            f"| {_fmt_rp(h_atas)} | {_fmt_rp(ev_atas['harga_pcs_uji'])} | {_fmt_rp(ev_atas['laba_uji'])} | {_fmt_pct(ev_atas['margin_uji'])}% |",
            f"\n• Penilaian kewajaran: {ev_atas['status_wajar']}",
        ]
        for c in ev_atas["catatan"]:
            baris.append(f"• Pertimbangan: {c}")
        baris.append("• Catatan: angka di atas adalah laba kotor sebelum biaya operasional lainnya (listrik, gas, sewa, dan gaji).")
        return "\n".join(baris)

    # Mode Standar: Simulasi ukuran baru
    harga_rek = _fmt_rp(e["harga_rekomendasi"])
    harga_pcs = _fmt_rp(e["harga_per_pcs"])
    harga_min = _fmt_rp(e["harga_min_margin"])
    harga_kat = _fmt_rp(e["harga_konsisten_katalog"])
    hpp_pkt = _fmt_rp(hpp_paket_val)
    hpp_pcs = _fmt_rp(hpp_pcs_val)
    laba_pkt = _fmt_rp(laba_pkt_val)
    laba_pcs = _fmt_rp(laba_pcs_val)
    margin_fmt = str(e["estimasi_margin_pct"]).replace(".", ",")

    dasar = f"mengacu pada {e['sumber_referensi']}. {e['aturan_diterapkan']}"
    if pemicu_harga:
        dasar = f"{dasar} {pemicu_harga}"

    return (
        f"Untuk {e['nama_produk']} isi {e['isi_baru']} pcs ({e['kategori']}, target margin minimal {tm_pct:.0f}%), berikut estimasi harga dan keuntungannya:\n\n"
        f"• Rekomendasi harga jual: {harga_rek} ({harga_pcs}/pcs)\n"
        f"• Harga konsisten katalog: {harga_kat}, batas minimal margin {tm_pct:.0f}%: {harga_min}\n"
        f"• Estimasi HPP aktual: sekitar {hpp_pkt} per paket (sekitar {hpp_pcs}/pcs × {e['isi_baru']} pcs)\n"
        f"• Proyeksi margin kotor: sekitar {margin_fmt}%\n"
        f"• Perkiraan keuntungan kotor: sekitar {laba_pkt} per paket (sekitar {laba_pcs}/pcs), dihitung dari harga jual {harga_rek} dikurangi HPP {hpp_pkt} sebelum biaya operasional lainnya.\n"
        f"• Acuan perhitungan: {dasar}"
    )


TOOLS_PRODUK = [
    tool_jelajahi_katalog_menu,
    tool_diagnosa_performa_produk,
    tool_estimasi_harga_varian_baru,
]

SYSTEM_PROMPT_PRODUK = susun_prompt_agent(
    nama_agent="Agent Product",
    peran_agent=(
        "- Katalog Menu: menelusuri 36 varian menu Dapoyumya berdasarkan kategori (Premium Series, Reguler Series, Family Series, Favorit Goreng), kata kunci produk, atau batas harga.\n"
        "- Diagnosis Performa: menganalisis volume terjual, HPP, laba & margin kotor aktual periode Agustus–September 2026 (Menu Unggulan, Laris tapi Margin Tipis, Menu Potensial, Menu Stabil, Perlu Evaluasi, maupun varian dengan penjualan 0 paket).\n"
        "- Simulasi Harga: menghitung rekomendasi harga jual, estimasi HPP, batas minimal margin, dan proyeksi laba kotor untuk ukuran isi baru atau penyesuaian harga."
    ),
    instruksi_khusus=(
        "1. SELALU panggil tool yang sesuai sebelum menjawab. DILARANG KERAS menghitung atau mengarang angka harga, HPP, atau margin sendiri tanpa memanggil tool.\n"
        "2. DILARANG KERAS menggunakan simbol '---', tanda pipa '|', atau tanda panah '->' di dalam kalimat biasa (hanya gunakan untuk tabel Markdown standar).\n"
        "3. DILARANG KERAS menyebut istilah teknis seperti 'DFS', 'Expert System', 'IF-THEN', 'SKU', 'fix_data_produk', 'hpp_produk_aktual', atau 'rekap_penjualan'.\n"
        "4. Di tab Diagnosis Performa: fokuskan jawaban pada tingkat performa menu (tinggi/diminati, sedang/normal, rendah/kurang diminati), alasan penyebabnya (volume terjual, tren Agustus–September, dan kesehatan margin kotor terhadap batas 50%), serta langkah evaluasi. JANGAN membahas omzet cabang dan JANGAN menawarkan simulasi harga di akhir jawaban saat berada di tab Diagnosis Performa.\n"
        "5. Jika Owner HANYA menanyakan produk paling diminati, terlaris, atau daftar top menu TANPA menanyakan harga, HPP, atau margin: panggil tool_diagnosa_performa_produk dengan sertakan_margin=False. Selalu tulis satuan 'paket' secara lengkap pada setiap angka bulanan (contoh: 'Agustus: 52 paket, September: 89 paket') dan tutup dengan tawaran: 'Kalau mau lihat rincian harga, HPP, dan margin kotor dari menu di atas, ketik mau saja ya.'\n"
        "6. SINKRONISASI WAJIB DENGAN TAB & KONTEKS FORM AKTIF: Perhatikan blok [Fokus tab aktif] dan [Konteks hasil form] di awal pesan. Jika Owner menyebut 'menu ini', 'hasil simulasi ini', 'harganya sudah ideal?', 'kalau dibulatkan turun Rp1.000?', atau 'kalau diskon 10% masih aman?', WAJIB jadikan nama menu, ukuran isi, HPP, harga jual, target margin, dan margin pada [Konteks hasil form] sebagai acuan utama. DILARANG menjawab melebar ke tab lain atau mengganti menu secara sepihak.\n"
        "7. SARAN LANJUTAN HARUS SATU TAB: Pada 3 saran setelah ===PILIHAN===, tulis pertanyaan yang 100% sesuai [Fokus tab aktif] saja (jangan menawarkan simulasi ukuran baru saat di tab Diagnosis Performa, dan jangan menawarkan daftar menu terlaris saat di tab Simulasi Harga).\n"
        "8. BEDA LABA KOTOR VS LABA BERSIH (WAJIB JUJUR): DILARANG KERAS menyamakan laba bersih dengan laba kotor. Jika Owner menanyakan 'laba bersih' atau 'untung bersih', jelaskan terus terang bahwa Dimsy belum bisa menghitung angka pasti laba bersih karena biaya operasional (listrik, gas, sewa stand, gaji karyawan, dll.) belum masuk ke simulasi per paket. Sampaikan angka laba kotor yang tersedia (Harga Jual dikurangi HPP bahan baku dan kemasan) dan tegaskan bahwa laba bersih aktualnya akan lebih kecil dari angka tersebut.\n"
        "9. EVALUASI KRITIS USULAN HARGA / TARGET LABA OWNER: Jika Owner mengusulkan harga jual sendiri (misal 'dibuletin jadi 130.000' atau 'mau di harga 225.000') atau target untung tertentu (misal 'mau untung 120.000'), WAJIB panggil tool_estimasi_harga_varian_baru dengan mengisi parameter harga_usulan atau target_laba_kotor (serta target_margin sesuai konteks form). JANGAN menerima mentah-mentah: sampaikan hitungannya sekaligus pertimbangan kewajarannya — apakah margin aman, apakah harga per pcs-nya justru lebih mahal dibanding paket kecil eksisting sehingga kurang logis bagi pembeli, dan berikan batas harga kompromi yang wajar."
    ),
)


def _bangun_graph_produk():
    llm = ChatGroq(
        api_key=GROQ_API_KEY.strip(),
        model=GROQ_MODEL,
        temperature=0.2,
        max_tokens=1400,
        timeout=TIMEOUT_DETIK,
        max_retries=1,
    ).bind_tools(TOOLS_PRODUK)

    def node_agent(state: MessagesState):
        pesan_sistem = [SystemMessage(content=SYSTEM_PROMPT_PRODUK)]
        respons = llm.invoke(pesan_sistem + state["messages"])
        return {"messages": [respons]}

    builder = StateGraph(MessagesState)
    builder.add_node("agent_produk", node_agent)
    builder.add_node("tools_produk", ToolNode(TOOLS_PRODUK))

    builder.add_edge(START, "agent_produk")
    builder.add_conditional_edges(
        "agent_produk",
        tools_condition,
        {"tools": "tools_produk", END: END},
    )
    builder.add_edge("tools_produk", "agent_produk")
    return builder.compile()


GRAPH_PRODUK = _bangun_graph_produk()


def _cek_klaim_produk(p_norm: str) -> Optional[str]:
    cocok = []
    for item in FAKTA_DIAGNOSA["produk"]:
        nama_dasar = item["nama_produk"].lower().replace("dimsum ", "").strip()
        if nama_dasar in p_norm:
            cocok.append(item)

    if not cocok:
        return None

    if "paket a" in p_norm:
        sub = [x for x in cocok if x["paket"].lower() == "a"]
        if sub:
            cocok = sub
    elif "paket b" in p_norm:
        sub = [x for x in cocok if x["paket"].lower() == "b"]
        if sub:
            cocok = sub

    if "premium" in p_norm:
        sub = [x for x in cocok if "premium" in x["kategori"].lower()]
        if sub:
            cocok = sub
    elif "reguler" in p_norm or "regular" in p_norm:
        sub = [x for x in cocok if "reguler" in x["kategori"].lower()]
        if sub:
            cocok = sub
    elif "family" in p_norm:
        sub = [x for x in cocok if "family" in x["kategori"].lower()]
        if sub:
            cocok = sub

    klaim_negatif = any(k in p_norm for k in [
        "kurang diminati", "tidak diminati", "kurang laris", "tidak laris",
        "kurang laku", "tidak laku", "sepi", "rendah", "jarang dibeli"
    ])
    klaim_positif = (not klaim_negatif) and any(k in p_norm for k in [
        "diminati", "laris", "terlaris", "laku", "favorit", "unggulan", "best seller"
    ])

    if not (klaim_negatif or klaim_positif):
        return None

    utama = cocok[0]
    laris = utama["total_terjual"] >= 50
    rendah = utama["total_terjual"] < 20

    rincian = [
        f"• {x['nama_lengkap']} ({x['kategori']}): terjual {x['total_terjual']} paket "
        f"(Agustus: {x['terjual_agustus']} paket, September: {x['terjual_september']} paket), "
        f"peringkat #{x['peringkat']}, margin kotor {str(x['margin_pct']).replace('.', ',')}% ({x['kelas']})"
        for x in cocok[:4]
    ]
    teks_rincian = "\n".join(rincian)

    if klaim_negatif:
        if laris:
            return (
                f"Tidak yaa, jadi yang benar adalah {utama['nama_lengkap']} justru termasuk menu yang sangat diminati "
                f"dan berada di peringkat #{utama['peringkat']}.\n\n"
                f"Kenapa? Berdasarkan data penjualan dan HPP Dapoyumya periode Agustus–September 2026:\n"
                f"{teks_rincian}"
            )
        elif rendah:
            return (
                f"Wah kamu benar, {utama['nama_lengkap']} memang masih kurang diminati.\n\n"
                f"Berdasarkan data penjualan dan HPP Dapoyumya periode Agustus–September 2026:\n"
                f"{teks_rincian}"
            )
        return (
            f"Tidak yaa, jadi yang benar adalah {utama['nama_lengkap']} tidak terlalu sepi—posisinya ada di kelas menengah (Menu Stabil).\n\n"
            f"Kenapa? Berdasarkan data penjualan dan HPP Dapoyumya periode Agustus–September 2026:\n"
            f"{teks_rincian}"
        )

    if laris:
        return (
            f"Wah kamu benar, {utama['nama_lengkap']} memang termasuk menu yang diminati!\n\n"
            f"Berdasarkan data penjualan dan HPP Dapoyumya periode Agustus–September 2026:\n"
            f"{teks_rincian}"
        )
    status_teks = "masih kurang diminati" if rendah else "masih di tingkat menengah (belum masuk jajaran terlaris)"
    return (
        f"Tidak yaa, jadi yang benar adalah {utama['nama_lengkap']} {status_teks}.\n\n"
        f"Kenapa? Berdasarkan data penjualan dan HPP Dapoyumya periode Agustus–September 2026:\n"
        f"{teks_rincian}"
    )


def _ambil_top_bulanan(bulan_nama: str, top_n: int = 3) -> tuple:
    kol_bln = "terjual_agustus" if bulan_nama == "Agustus" else "terjual_september"
    items = sorted(
        FAKTA_DIAGNOSA["produk"],
        key=lambda x: (-x[kol_bln], -x["total_terjual"], -x["margin_pct"])
    )
    return items[:top_n], kol_bln


def _deteksi_nama_produk(teks: str, default_nama: Optional[str] = None) -> Optional[str]:
    t = teks.lower().replace("dimsun", "dimsum")
    for nm in sorted(DF_PRODUK["nama_produk"].dropna().unique(), key=len, reverse=True):
        if nm.lower() in t:
            return nm

    frasa_rasa = [
        ("mentai spicy cheese", "Dimsum Mix Mentai Spicy Cheese"),
        ("mix mentai", "Dimsum Mix Mentai Spicy Cheese"),
        ("spicy cheese", "Dimsum Mix Mentai Spicy Cheese"),
        ("mentai cheese", "Dimsum Mentai Cheese"),
        ("mentai spicy", "Dimsum Mentai Spicy"),
        ("mentai original", "Dimsum Mentai Original"),
        ("goreng keju", "Dimsum Goreng Keju"),
        ("goreng mentai", "Dimsum Goreng Mentai"),
        ("ayam keju", "Ayam Keju Lumer"),
        ("gyoza mentai", "Gyoza Mentai"),
        ("gyoza original", "Gyoza Original"),
        ("gyoza", "Gyoza Original"),
        ("mozarella", "Dimsum Mozarella"),
        ("mentai", "Dimsum Mentai Original"),
        ("original", "Dimsum Original Premium"),
    ]
    for kata, nama_resmi in frasa_rasa:
        if kata in t:
            cocok = [n for n in DF_PRODUK["nama_produk"].dropna().unique() if kata in n.lower()]
            return cocok[0] if cocok else nama_resmi

    return default_nama


def _deteksi_kategori(teks: str, default_kat: Optional[str] = None) -> Optional[str]:
    t = teks.lower()
    if "premium" in t:
        return "Premium Series"
    if "reguler" in t or "regular" in t:
        return "Reguler Series"
    if "family" in t:
        return "Family Series"
    if "goreng" in t:
        return "Favorit Goreng"
    return default_kat


def _ekstrak_konteks_terakhir(riwayat: List[dict]) -> dict:
    konteks = {
        "sedang_simulasi_harga": False,
        "nama_produk": None,
        "kategori": None,
        "daftar_isi": [],
    }
    for item in riwayat[-3:]:
        q = (item.get("pertanyaan") or "").lower()
        a = (item.get("jawaban") or "").lower()
        gabung = f"{q} {a}"

        if any(k in gabung for k in ["rekomendasi harga jual", "simulasi harga", "estimasi hpp", "proyeksi margin kotor"]):
            konteks["sedang_simulasi_harga"] = True

        nm = _deteksi_nama_produk(q) or _deteksi_nama_produk(a)
        if nm:
            konteks["nama_produk"] = nm

        kat = _deteksi_kategori(q) or _deteksi_kategori(a)
        if kat:
            konteks["kategori"] = kat

        isi_q = [
            int(x)
            for x in (re.findall(r"\bisi\s*(\d+)\b", q) + re.findall(r"\b(\d+)\s*pcs\b", q))
            if 0 < int(x) <= 500
        ]
        if isi_q:
            konteks["daftar_isi"] = list(dict.fromkeys(isi_q))

    return konteks


def _tangani_konfirmasi_mau(p_norm: str, riwayat: List[dict]) -> Optional[str]:
    balasan_setuju = {
        "mau", "iya", "ya", "boleh", "gas", "yuk", "silakan", "oke", "ok", "mau dong", "iya dong"
    }
    if p_norm not in balasan_setuju or not riwayat:
        return None

    jawaban_lalu = (riwayat[-1].get("jawaban") or "").lower()

    if "estimasi hpp dan proyeksi margin" in jawaban_lalu:
        konteks = _ekstrak_konteks_terakhir(riwayat)
        nama_produk = konteks["nama_produk"] or "Dimsum Mentai Cheese"
        kategori = konteks["kategori"] or "Premium Series"
        isi_baru = konteks["daftar_isi"][-1] if konteks["daftar_isi"] else 8
        return tool_estimasi_harga_varian_baru.invoke({
            "nama_produk": nama_produk,
            "isi_baru": isi_baru,
            "kategori": kategori,
            "sertakan_margin": True,
        })

    if any(k in jawaban_lalu for k in ["rincian harga, hpp, dan margin", "rincian harga dan margin", "rincian margin dari menu di atas"]):
        q_lalu = (riwayat[-1].get("pertanyaan") or "").lower()
        m_top = re.search(r"\btop\s*(\d+)\b", q_lalu)
        top_n = int(m_top.group(1)) if m_top else (5 if any(k in q_lalu for k in ["diminati", "terlaris", "laris"]) else 3)
        kat_lalu = _deteksi_kategori(q_lalu)
        bln_lalu = "Agustus" if "agustus" in q_lalu else ("September" if "september" in q_lalu else None)
        kol_bln = "terjual_agustus" if bln_lalu == "Agustus" else ("terjual_september" if bln_lalu == "September" else "total_terjual")

        daftar = [x for x in FAKTA_DIAGNOSA["produk"] if (not kat_lalu or x["kategori"] == kat_lalu)]
        daftar.sort(key=lambda x: (-x[kol_bln], -x["total_terjual"], -x["margin_pct"]))
        pilihan = daftar[:top_n]

        judul_kat = f" kategori {kat_lalu}" if kat_lalu else ""
        ket_waktu = f"bulan {bln_lalu} 2026" if bln_lalu else "Agustus–September 2026"
        pembuka = f"Siap Owner, ini rincian harga, HPP, laba kotor, dan margin kotor untuk Top {len(pilihan)} menu{judul_kat} ({ket_waktu}):"
        return f"{pembuka}\n\n{_buat_tabel_keuangan_dan_keterangan(pilihan, kol_vol=kol_bln)}"

    if "rincian per variannya" in jawaban_lalu or "paling laris secara keseluruhan" in jawaban_lalu:
        df_m = DF_HPP[DF_HPP["nama_produk"].str.lower().str.contains("mentai", na=False)].copy()
        df_m["total_vol"] = df_m["terjual_agustus"].fillna(0) + df_m["terjual_september"].fillna(0)
        vol_prem = int(df_m[df_m["kategori_produk"] == "Premium Series"]["total_vol"].sum())
        vol_reg = int(df_m[df_m["kategori_produk"] == "Reguler Series"]["total_vol"].sum())

        top3_prem = df_m[df_m["kategori_produk"] == "Premium Series"].sort_values("total_vol", ascending=False).head(3)
        top3_reg = df_m[df_m["kategori_produk"] == "Reguler Series"].sort_values("total_vol", ascending=False).head(3)

        baris = [
            f"Siap, ini rinciannya berdasarkan data Dapoyumya periode Agustus–September 2026 "
            f"(Premium Series total {vol_prem} paket vs Reguler Series {vol_reg} paket):\n",
            "Rincian Mentai di Premium Series:"
        ]
        for i, r in enumerate(top3_prem.itertuples(), start=1):
            tot = int(r.terjual_agustus or 0) + int(r.terjual_september or 0)
            baris.append(f"{i}. {r.nama_produk} ({int(r.isi_produk)} pcs) — terjual {tot} paket ({_fmt_rp(r.harga_produk)})")

        baris.append("\nRincian Mentai di Reguler Series:")
        for i, r in enumerate(top3_reg.itertuples(), start=1):
            pkt = f"Paket {r.paket_produk} " if str(r.paket_produk).strip() not in ("-", "nan", "") else ""
            tot = int(r.terjual_agustus or 0) + int(r.terjual_september or 0)
            baris.append(f"{i}. {r.nama_produk} {pkt}({int(r.isi_produk)} pcs) — terjual {tot} paket ({_fmt_rp(r.harga_produk)})")

        return "\n".join(baris)

    return None


def _fallback_lokal(p_norm: str, riwayat: Optional[List[dict]] = None) -> str:
    riwayat = riwayat or []

    konfirmasi = _tangani_konfirmasi_mau(p_norm, riwayat)
    if konfirmasi:
        return konfirmasi

    konteks_lalu = _ekstrak_konteks_terakhir(riwayat)

    daftar_isi = [
        int(x)
        for x in (re.findall(r"\bisi\s*(\d+)\b", p_norm) + re.findall(r"\b(\d+)\s*pcs\b", p_norm))
    ]
    daftar_isi = list(dict.fromkeys(x for x in daftar_isi if 0 < x <= 500))

    ada_kata_harga = any(k in p_norm for k in [
        "harga", "jual", "simulasi", "estimasi", "berapa", "tambah", "baru", "jadi", "akan ada", "kalau", "dibuat"
    ])
    ada_nama_atau_kat = (_deteksi_nama_produk(p_norm) is not None) or (_deteksi_kategori(p_norm) is not None)

    if (daftar_isi and (ada_kata_harga or konteks_lalu["sedang_simulasi_harga"])) or (
        konteks_lalu["sedang_simulasi_harga"] and ada_nama_atau_kat and any(k in p_norm for k in ["sekarang", "kalau", "untuk", "gimana", "bagaimana", "yang"])
    ):
        if not daftar_isi:
            daftar_isi = konteks_lalu["daftar_isi"] or [8]

        kategori = _deteksi_kategori(p_norm, default_kat=konteks_lalu["kategori"]) or "Premium Series"
        nama_cocok = _deteksi_nama_produk(p_norm, default_nama=konteks_lalu["nama_produk"]) or "Dimsum Mentai Original"

        hasil_simulasi = []
        for isi_baru in daftar_isi:
            hasil_simulasi.append(
                tool_estimasi_harga_varian_baru.invoke({
                    "nama_produk": nama_cocok,
                    "isi_baru": isi_baru,
                    "kategori": kategori,
                    "sertakan_margin": True,
                })
            )
        return "\n\n".join(hasil_simulasi)

    if "atau" in p_norm and any(k in p_norm for k in ["laris", "laku", "diminati", "terlaris", "mahal", "murah"]):
        if "mentai" in p_norm and ("premium" in p_norm or "reguler" in p_norm):
            df_m = DF_HPP[DF_HPP["nama_produk"].str.lower().str.contains("mentai", na=False)].copy()
            df_m["total_vol"] = df_m["terjual_agustus"].fillna(0) + df_m["terjual_september"].fillna(0)
            vol_prem = int(df_m[df_m["kategori_produk"] == "Premium Series"]["total_vol"].sum())
            vol_reg = int(df_m[df_m["kategori_produk"] == "Reguler Series"]["total_vol"].sum())

            unggul = (
                f"Premium Series lebih laris dibanding Reguler Series ({vol_prem} paket vs {vol_reg} paket)"
                if vol_prem >= vol_reg
                else f"Reguler Series lebih laris dibanding Premium Series ({vol_reg} paket vs {vol_prem} paket)"
            )
            return (
                f"Berdasarkan data penjualan dan HPP Dapoyumya periode Agustus–September 2026, varian Mentai di {unggul}.\n\n"
                f"Apakah kamu mau lihat rincian per variannya? Ketik 'mau' kalau kamu mau lihat rinciannya ya."
            )

    hasil_klaim = _cek_klaim_produk(p_norm)
    if hasil_klaim:
        return hasil_klaim

    if any(k in p_norm for k in ["diminati", "laris", "terlaris", "favorit", "laku", "unggulan", "performa", "evaluasi", "sepi", "margin", "top", "best seller", "belum terjual", "0 paket"]):
        m_top = re.search(r"\btop\s*(\d+)\b", p_norm)
        top_n = int(m_top.group(1)) if m_top else (3 if "best seller" in p_norm else None)
        if top_n is not None:
            top_n = max(1, min(top_n, 36))

        bagian_jawaban = []

        if "margin" in p_norm and any(k in p_norm for k in ["50", "tipis", "bawah", "rendah"]):
            bagian_jawaban.append(
                tool_diagnosa_performa_produk.invoke({"filter_kelas": "Laris tapi Margin Tipis", "top_n": top_n, "sertakan_margin": True})
            )

        if any(k in p_norm for k in ["0 paket", "nol", "belum terjual"]):
            bagian_jawaban.append(
                tool_diagnosa_performa_produk.invoke({"filter_kelas": "belum_terjual", "top_n": top_n, "sertakan_margin": True})
            )
        elif any(k in p_norm for k in ["kurang", "tidak laku", "sepi", "evaluasi", "rendah"]) and not bagian_jawaban:
            bagian_jawaban.append(
                tool_diagnosa_performa_produk.invoke({"filter_kelas": "Perlu Evaluasi", "top_n": top_n, "sertakan_margin": True})
            )

        if bagian_jawaban:
            return "\n\n".join(bagian_jawaban)

        bulan_spesifik = "Agustus" if "agustus" in p_norm else ("September" if "september" in p_norm else None)
        tanya_detail_margin = any(k in p_norm for k in ["margin", "hpp", "harga", "untung", "laba"])

        daftar_kat_diminta = []
        for kunci_kat, nama_kat in [
            ("premium", "Premium Series"),
            ("reguler", "Reguler Series"),
            ("regular", "Reguler Series"),
            ("family", "Family Series"),
            ("goreng", "Favorit Goreng"),
        ]:
            if kunci_kat in p_norm and nama_kat not in daftar_kat_diminta:
                daftar_kat_diminta.append(nama_kat)

        if daftar_kat_diminta:
            kol_bln = "terjual_agustus" if bulan_spesifik == "Agustus" else ("terjual_september" if bulan_spesifik == "September" else "total_terjual")
            ket_waktu = f"bulan {bulan_spesifik} 2026" if bulan_spesifik else "periode Agustus–September 2026"
            baris = []
            limit_kat = top_n or 3

            for kat in daftar_kat_diminta:
                items_kat = [x for x in FAKTA_DIAGNOSA["produk"] if x["kategori"] == kat]
                items_kat.sort(key=lambda x: (-x[kol_bln], -x["total_terjual"], -x["margin_pct"]))
                top_kat = items_kat[:limit_kat]

                baris.append(f"Top {len(top_kat)} menu di kategori {kat} ({ket_waktu}) adalah:")
                if tanya_detail_margin:
                    baris.append(_buat_tabel_keuangan_dan_keterangan(top_kat, kol_vol=kol_bln))
                else:
                    for i, x in enumerate(top_kat, start=1):
                        baris.append(f"{i}. {x['nama_lengkap']}")
                    ringkas_vol = ", ".join(f"{x['nama_lengkap']} ({x[kol_bln]} paket)" for x in top_kat)
                    baris.append(
                        f"\nAlasannya: Menu-menu tersebut mencatat penjualan tertinggi di kategori {kat} "
                        f"pada {ket_waktu}, yaitu {ringkas_vol}."
                    )
                baris.append("")

            if not tanya_detail_margin:
                baris.append("Kalau mau lihat rincian harga, HPP, dan margin kotor dari menu di atas, ketik 'mau' saja ya.")
            return "\n".join(baris).strip()

        if bulan_spesifik:
            items_bln, kol_bln = _ambil_top_bulanan(bulan_spesifik, top_n or 3)
            label_top = f"Top {len(items_bln)} menu " if m_top else "Menu terlaris "
            baris = [f"{label_top}pada bulan {bulan_spesifik} 2026 adalah:"]
            for i, x in enumerate(items_bln, start=1):
                baris.append(f"{i}. {x['nama_lengkap']} ({x['kategori']})")
            ringkas_vol = ", ".join(f"{x['nama_lengkap']} ({x[kol_bln]} paket)" for x in items_bln)
            baris.append(f"\nAlasannya: Menu di atas mencatat jumlah paket terjual tertinggi selama {bulan_spesifik} 2026, yaitu {ringkas_vol}.")
            baris.append("\nKalau mau lihat rincian harga, HPP, dan margin kotor dari menu di atas, ketik 'mau' saja ya.")
            return "\n".join(baris).strip()

        if m_top:
            items_top = FAKTA_DIAGNOSA["produk"][:top_n]
            baris = [f"Top {len(items_top)} menu Dapoyumya adalah:"]
            for i, x in enumerate(items_top, start=1):
                baris.append(f"{i}. {x['nama_lengkap']} ({x['kategori']})")
            ringkas_vol = ", ".join(f"{x['nama_lengkap']} ({x['total_terjual']} paket)" for x in items_top)
            baris.append(f"\nAlasannya: Menu di atas mencatat penjualan tertinggi periode Agustus–September 2026, yaitu {ringkas_vol}.")
            baris.append("\nKalau mau lihat rincian harga, HPP, dan margin kotor dari menu di atas, ketik 'mau' saja ya.")
            return "\n".join(baris).strip()

        return tool_diagnosa_performa_produk.invoke({"top_n": 5, "sertakan_margin": tanya_detail_margin})

    for kunci, nama_kat in [("premium", "Premium Series"), ("reguler", "Reguler Series"), ("family", "Family Series"), ("goreng", "Favorit Goreng")]:
        if kunci in p_norm:
            return tool_jelajahi_katalog_menu.invoke({"kategori": nama_kat})

    return (
        "Halo Owner! Berdasarkan data katalog dan performa Dapoyumya periode Agustus–September 2026, "
        "kamu bisa tanya seputar daftar menu per kategori, produk yang paling diminati atau perlu dievaluasi, "
        "maupun simulasi harga jika ingin menambah ukuran isi baru."
    )


def _ringkas_riwayat_produk(teks: str) -> str:
    """Membuang baris tabel panjang dari riwayat agar token Groq hemat & stabil."""
    baris = [b.strip() for b in str(teks or "").splitlines() if b.strip() and not b.strip().startswith("|")]
    return " ".join(baris)[:340]


def _ekstrak_tanya_asli_produk(pesan: str) -> str:
    if "Pertanyaan Owner:" in pesan:
        return pesan.split("Pertanyaan Owner:", 1)[1].strip()
    return pesan.strip()


def _parse_rupiah_teks(teks: str, hindari: Optional[int] = None) -> Optional[int]:
    """Mengambil nominal Rupiah dari kalimat; jika ada lebih dari satu (misal 'jangan 214.000, mau 225.000'), ambil yang dituju."""
    kandidat = []
    for m in re.finditer(r"(?:rp\.?\s*)?(\d{1,3}(?:\.\d{3})+|\d{4,7}|\d{1,3}\s*(?:rb|ribu|k))\b", teks.lower()):
        raw = m.group(1).strip()
        if any(u in raw for u in ("rb", "ribu", "k")):
            val = int(re.sub(r"\D", "", raw)) * 1000
        else:
            val = int(raw.replace(".", ""))
        if val >= 1000:
            kandidat.append(val)
    if not kandidat:
        return None
    if hindari is not None:
        lain = [v for v in kandidat if v != hindari]
        if lain:
            return lain[-1]
    return kandidat[-1]


def _ekstrak_konteks_form_produk(pesan: str) -> dict:
    """Membaca nama produk, kategori, isi, harga, HPP, dan margin dari [Konteks hasil form] untuk fallback."""
    t_low = str(pesan or "").lower()
    info = {
        "fokus": "simulate" if "simulasi harga" in t_low else ("catalog" if "katalog menu" in t_low else "diagnosis"),
        "nama_produk": _deteksi_nama_produk(pesan),
        "kategori": _deteksi_kategori(pesan),
        "isi": None,
        "harga": None,
        "hpp": None,
        "margin": None,
        "target_margin": 50.0,
    }
    m_isi = re.search(r"\bisi\s*(\d+)\s*pcs\b", t_low)
    if m_isi:
        info["isi"] = int(m_isi.group(1))
    m_tm = re.search(r"target\s+margin\s*([\d,.]+)\s*%", t_low)
    if m_tm:
        try:
            info["target_margin"] = float(m_tm.group(1).replace(",", "."))
        except ValueError:
            pass
    m_hrg = re.search(r"(?:rekomendasi\s+harga|harga)\s*rp\.?\s*([\d.]+)", t_low)
    if m_hrg:
        info["harga"] = int(m_hrg.group(1).replace(".", ""))
    m_hpp = re.search(r"hpp\s*rp\.?\s*([\d.]+)", t_low)
    if m_hpp:
        info["hpp"] = int(m_hpp.group(1).replace(".", ""))
    m_mrg = re.search(r"(?<!target\s)margin(?:\s+kotor)?\s*([\d,.]+)\s*%", t_low)
    if m_mrg:
        try:
            info["margin"] = float(m_mrg.group(1).replace(",", "."))
        except ValueError:
            pass
    return info


def _fallback_produk_sinkron(pesan: str, p_norm: str, riwayat: Optional[List[dict]] = None) -> str:
    ctx = _ekstrak_konteks_form_produk(pesan)
    riwayat = riwayat or []

    # 1. Hitungan cepat langsung pada hasil simulasi aktif
    if ctx["fokus"] == "simulate" and ctx["harga"] and ctx["hpp"]:
        hrg = ctx["harga"]
        hpp = ctx["hpp"]
        nm = ctx["nama_produk"] or "menu simulasi ini"
        isi = ctx["isi"] or 8
        tm = ctx["target_margin"]
        tanya_asli = _ekstrak_tanya_asli_produk(pesan)

        # 1a. Laba bersih (jawab jujur, jangan samakan dengan laba kotor)
        if any(k in p_norm for k in ["laba bersih", "untung bersih", "keuntungan bersih", "margin bersih"]):
            laba_kotor = hrg - hpp
            return (
                f"Untuk laba bersih pastinya Dimsy belum bisa hitung, Owner, karena biaya operasional seperti listrik, gas, "
                f"sewa stand, dan gaji karyawan belum dimasukkan ke simulasi per paket ini.\n\n"
                f"Angka yang tersedia saat ini untuk {nm} isi {isi} pcs adalah laba kotor sekitar {_fmt_rp(laba_kotor)}/paket "
                f"(dari harga jual {_fmt_rp(hrg)} dikurangi HPP bahan baku & kemasan {_fmt_rp(hpp)}). "
                f"Jadi laba bersih aktualnya nanti akan lebih kecil dari {_fmt_rp(laba_kotor)} setelah dipotong biaya operasional tersebut."
            )

        # 1b. Ganti ukuran isi baru (tangkap "dibuat 8 pcs", "dinaikkan ke 10 pcs", "isi 12 pcs")
        m_isi_baru = (
            re.search(r"\b(?:dibuat|jadi|ke|isi)\s+(\d{1,3})\s*pcs\b", p_norm)
            or re.search(r"\b(\d{1,3})\s*pcs\b", p_norm)
        )
        if m_isi_baru and any(k in p_norm for k in ["dibuat", "dinaikkan", "diturunkan", "tambah", "buat", "kalau", "estimasi", "simulasi"]):
            return tool_estimasi_harga_varian_baru.invoke({
                "nama_produk": nm,
                "isi_baru": int(m_isi_baru.group(1)),
                "kategori": ctx["kategori"],
                "target_margin": tm,
            })

        # 1c. Ubah target margin (misal "target margin 55%")
        m_target = re.search(r"(?:target\s*margin|margin\s*(?:minimal|di|ke))\s*(\d{2})\s*%?", p_norm)
        if m_target:
            return tool_estimasi_harga_varian_baru.invoke({
                "nama_produk": nm,
                "isi_baru": isi,
                "kategori": ctx["kategori"],
                "target_margin": float(m_target.group(1)),
            })

        # 1d. Simulasi diskon persentase (misal "diskon 10%")
        m_diskon = re.search(r"(?:diskon|promo)\s*(\d{1,2})\s*%?", p_norm)
        if m_diskon:
            disc = int(m_diskon.group(1))
            hrg_promo = int(round(hrg * (1 - disc / 100.0)))
            laba_promo = hrg_promo - hpp
            mrg_promo = round((laba_promo / max(1, hrg_promo)) * 100, 1)
            status = (
                f"masih aman di atas target {tm:.0f}%"
                if mrg_promo >= tm
                else f"turun di bawah target {tm:.0f}%, jadi sebaiknya batasi periode promo atau perkecil diskonnya"
            )
            return (
                f"Kalau {nm} isi {isi} pcs (harga normal {_fmt_rp(hrg)}) diberi diskon {disc}%, "
                f"harga promonya jadi {_fmt_rp(hrg_promo)} dengan laba kotor sekitar {_fmt_rp(laba_promo)}/paket "
                f"dan margin kotor sekitar {_fmt_pct(mrg_promo)}% — {status}."
            )

        # 1e. Target laba kotor tertentu (misal "mau untung 120.000")
        if any(k in p_norm for k in ["untung", "laba", "keuntungan", "cuan"]) and not any(k in p_norm for k in ["naikkan", "turunkan", "bulatkan", "diskon"]):
            val_laba = _parse_rupiah_teks(tanya_asli)
            if val_laba and val_laba >= 1000:
                return tool_estimasi_harga_varian_baru.invoke({
                    "nama_produk": nm,
                    "isi_baru": isi,
                    "kategori": ctx["kategori"],
                    "target_margin": tm,
                    "target_laba_kotor": val_laba,
                })
            laba_kotor = hrg - hpp
            mrg_now = round((laba_kotor / max(1, hrg)) * 100, 1)
            return (
                f"Untuk {nm} isi {isi} pcs di harga {_fmt_rp(hrg)}, laba kotornya sekitar {_fmt_rp(laba_kotor)}/paket "
                f"(margin kotor {_fmt_pct(mrg_now)}%, dihitung dari harga jual dikurangi HPP {_fmt_rp(hpp)} sebelum biaya operasional lainnya)."
            )

        # 1f. Penyesuaian selisih relatif (misal "bulatkan ke bawah Rp1.000", "naikkan Rp2.000")
        m_ubah = re.search(
            r"(turun|turunkan|bulatkan\s*ke\s*bawah|bulatkan\s*turun|kurangi|naik|naikkan|tambah)\s*(?:sebesar\s*)?(?:rp\.?\s*)?([\d.]+)",
            p_norm,
        )
        if m_ubah:
            arah = m_ubah.group(1)
            nom = int(m_ubah.group(2).replace(".", ""))
            if nom < 100:
                nom *= 1000
            hrg_baru = max(1000, hrg - nom) if any(k in arah for k in ["turun", "bawah", "kurangi"]) else (hrg + nom)
            return tool_estimasi_harga_varian_baru.invoke({
                "nama_produk": nm,
                "isi_baru": isi,
                "kategori": ctx["kategori"],
                "target_margin": tm,
                "harga_usulan": hrg_baru,
            })

        # 1g. Usulan harga absolut / pembulatan (misal "dibuletin jadi 130.000", "jangan 214.000, mau 225.000")
        if any(k in p_norm for k in ["dibulatkan", "bulatkan", "bulat", "jadi", "harga", "patok"]):
            val_hrg = _parse_rupiah_teks(tanya_asli, hindari=hrg)
            if val_hrg and val_hrg >= 5000:
                return tool_estimasi_harga_varian_baru.invoke({
                    "nama_produk": nm,
                    "isi_baru": isi,
                    "kategori": ctx["kategori"],
                    "target_margin": tm,
                    "harga_usulan": val_hrg,
                })

    # 2. Perbandingan margin antar kategori / margin tertinggi / laba tertinggi di Diagnosis
    if ctx["fokus"] == "diagnosis":
        if "margin" in p_norm and any(k in p_norm for k in ["bandingkan", "perbandingan", "rata-rata", "rata rata"]):
            return _ringkasan_margin_per_kategori()
        if "margin" in p_norm and any(k in p_norm for k in ["tertinggi", "paling tinggi"]):
            return tool_diagnosa_performa_produk.invoke({"urutkan_berdasarkan": "margin_tertinggi", "top_n": 5, "sertakan_margin": True})
        if any(k in p_norm for k in ["laba", "untung", "keuntungan"]) and any(k in p_norm for k in ["terbesar", "tertinggi", "paling besar"]):
            return tool_diagnosa_performa_produk.invoke({"urutkan_berdasarkan": "laba_tertinggi", "top_n": 5, "sertakan_margin": True})

    # 3. Kunci konteks produk aktif agar _fallback_lokal tidak melenceng
    riwayat_ctx = list(riwayat)
    if ctx["nama_produk"]:
        prefix_mode = "simulasi harga" if ctx["fokus"] == "simulate" else "diagnosis"
        kat_teks = ctx["kategori"] or ""
        isi_teks = f"isi {ctx['isi']} pcs" if ctx["isi"] else ""
        riwayat_ctx.append({
            "pertanyaan": f"{prefix_mode} {ctx['nama_produk']} {kat_teks} {isi_teks}".strip(),
            "jawaban": f"rekomendasi harga jual {ctx['nama_produk']}" if ctx["fokus"] == "simulate" else ctx["nama_produk"],
        })
    return _fallback_lokal(p_norm, riwayat_ctx)


def proses_agent_product(pesan: str, p_norm: str, riwayat: Optional[List[dict]] = None) -> dict:
    """Entry point Agent Product berbasis LangChain + LangGraph."""
    riwayat = riwayat or []

    konfirmasi = _tangani_konfirmasi_mau(p_norm, riwayat)
    if konfirmasi:
        return {"jawaban": bersihkan_format_jawaban(konfirmasi), "saran_lanjutan": []}

    try:
        messages = []
        for item in riwayat[-3:]:
            if item.get("pertanyaan"):
                messages.append(HumanMessage(content=str(item["pertanyaan"])[:220]))
            if item.get("jawaban"):
                messages.append(AIMessage(content=_ringkas_riwayat_produk(item["jawaban"])))
        messages.append(HumanMessage(content=pesan))

        hasil_graph = GRAPH_PRODUK.invoke({"messages": messages})
        teks_akhir = str(hasil_graph["messages"][-1].content or "").strip()

        saran_llm = []
        if "===PILIHAN===" in teks_akhir:
            bagian = teks_akhir.split("===PILIHAN===")
            jawaban_bersih = bersihkan_format_jawaban(bagian[0])
            opsi = [x.strip() for x in bagian[1].replace("\n", "|").split("|") if x.strip()]
            if len(opsi) >= 2:
                saran_llm = opsi[:3]
        else:
            jawaban_bersih = bersihkan_format_jawaban(teks_akhir)

        if not jawaban_bersih:
            raise ValueError("Jawaban kosong dari model.")

        return {"jawaban": jawaban_bersih, "saran_lanjutan": saran_llm}

    except Exception as e:
        print(f"[LangGraph Product Fallback] Gagal memanggil LLM Groq ({e})")
        return {
            "jawaban": bersihkan_format_jawaban(_fallback_produk_sinkron(pesan, p_norm, riwayat)),
            "saran_lanjutan": [],
        }


# =====================================================================
# ADAPTOR TERSTRUKTUR — AGENT PRODUK (DFS + EXPERT SYSTEM ASLI)
# =====================================================================
def _status_meta_produk(kelas: str) -> tuple[str, str]:
    mapping = {
        "Menu Unggulan": ("unggulan", "ok"),
        "Laris tapi Margin Tipis": ("laris_margin_tipis", "warn"),
        "Menu Potensial": ("menu_potensial", "ok"),
        "Menu Stabil": ("menu_stabil", "info"),
        "Perlu Evaluasi": ("perlu_evaluasi", "bad"),
    }
    return mapping.get(kelas, ("menu_stabil", "info"))


def _fmt_rp_id(val: float) -> str:
    return "Rp " + f"{int(round(val)):,}".replace(",", ".")


def ambil_catalog_produk(
    kategori: Optional[str] = None,
    kata_kunci: Optional[str] = None,
    max_harga: Optional[int] = None,
) -> dict:
    """Menelusuri katalog lewat DFS (catalog_dfs.py) + diagnosa Expert System (expert_system.py)."""
    max_harga_int = None
    if max_harga not in (None, ""):
        try:
            max_harga_int = int(max_harga)
        except (TypeError, ValueError):
            max_harga_int = None

    hasil_dfs = dfs_telusuri_katalog(
        POHON_KATALOG,
        kategori=kategori or None,
        kata_kunci=kata_kunci or None,
        max_harga=max_harga_int,
    )

    diag_map = {x["id_produk"]: x for x in FAKTA_DIAGNOSA["produk"]}
    hpp_map = {
        str(r["id_produk"]).strip(): r
        for _, r in DF_HPP.iterrows()
        if str(r.get("id_produk") or "").strip() not in ("", "nan")
    }

    items = []
    for v in hasil_dfs:
        pid = v["id_produk"]
        d = diag_map.get(pid, {})
        h = hpp_map.get(pid, {})

        def _f(col: str, default: float = 0.0) -> float:
            val = h.get(col)
            try:
                return default if val is None or (val != val) else float(val)
            except Exception:
                return default

        b_adonan = _f("biaya_adonan_per_paket")
        b_kulit = _f("biaya_kulit")
        b_saus = _f("biaya_saus_topping")
        b_kemasan = _f("biaya_kemasan_pelengkap")
        subtotal = _f("subtotal_hpp_bahan", b_adonan + b_kulit + b_saus + b_kemasan)
        b_5pct = _f("biaya_tambahan_5pct", subtotal * 0.05)

        harga = int(d.get("harga", v["harga"]))
        hpp_tot = int(round(float(d.get("hpp", _f("total_hpp_aktual", subtotal + b_5pct)))))
        hpp_pcs = int(round(float(d.get("hpp_per_pcs", _f("hpp_aktual_per_pcs")))))
        laba = harga - hpp_tot
        margin_pct = float(d.get("margin_pct", 0.0))
        t_agt = int(d.get("terjual_agustus", 0))
        t_sep = int(d.get("terjual_september", 0))
        t_tot = int(d.get("total_terjual", t_agt + t_sep))
        omzet = int(d.get("total_omzet", t_tot * harga))
        kelas = str(d.get("kelas", "Menu Stabil"))
        rekom = str(d.get("rekomendasi", ""))

        status_code, status_tone = _status_meta_produk(kelas)

        findings = [
            {
                "severity": "KRITIS" if status_tone == "bad" else ("PERINGATAN" if status_tone == "warn" else "INFO"),
                "title": "Rekomendasi Pakar",
                "message": rekom,
            }
        ]
        if t_tot == 0:
            findings.append({
                "severity": "KRITIS",
                "title": "Status Penjualan",
                "message": "Belum ada transaksi (0 paket) pada Agustus–September 2026; cocok diuji dalam paket bundling.",
            })
        elif t_agt > 0 and t_sep != t_agt:
            naik = t_sep > t_agt
            diff_pct = abs(t_sep - t_agt) / t_agt * 100.0
            findings.append({
                "severity": "INFO" if naik else "PERINGATAN",
                "title": "Tren Bulanan",
                "message": f"{'Naik +' if naik else 'Turun -'}{diff_pct:.1f}% ({t_agt} ke {t_sep} paket dari Agustus ke September).".replace(".", ","),
            })

        komponen = {
            "Adonan": b_adonan,
            "Kulit": b_kulit,
            "Saus & Topping": b_saus,
            "Kemasan": b_kemasan,
        }
        top_b = max(komponen, key=komponen.get)
        if komponen[top_b] > 0 and subtotal > 0:
            pct_b = komponen[top_b] / subtotal * 100.0
            findings.append({
                "severity": "INFO",
                "title": "Biaya Terbesar",
                "message": f"{top_b} menyumbang {_fmt_rp_id(komponen[top_b])} ({pct_b:.1f}% dari subtotal bahan).".replace(".", ","),
            })

        items.append({
            "product_id": pid,
            "name": v["nama_produk"],
            "nama_lengkap": str(d.get("nama_lengkap", v["nama_produk"])),
            "series": v["kategori"],
            "package": v["paket"],
            "yield_pcs": int(v["isi"]),
            "harga_produk": harga,
            "harga_per_pcs": int(v["harga_per_pcs"]),
            "biaya_adonan": round(b_adonan, 2),
            "biaya_kulit": round(b_kulit, 2),
            "biaya_saus": round(b_saus, 2),
            "biaya_kemasan": round(b_kemasan, 2),
            "subtotal_hpp": round(subtotal, 2),
            "biaya_5pct": round(b_5pct, 2),
            "total_hpp": hpp_tot,
            "hpp_per_pcs": hpp_pcs,
            "laba_kotor": laba,
            "gross_margin": round(margin_pct, 1),
            "terjual_agt": t_agt,
            "terjual_sep": t_sep,
            "total_terjual": t_tot,
            "total_omzet": omzet,
            "peringkat": int(d.get("peringkat", 0)),
            "kelas": kelas,
            "rekomendasi": rekom,
            "status_code": status_code,
            "status_label": kelas,
            "status_tone": status_tone,
            "verdict_desc": PENJELASAN_STATUS.get(kelas, rekom),
            "findings": findings,
        })

    semua_diag = FAKTA_DIAGNOSA["produk"]
    top = semua_diag[0] if semua_diag else None
    ringkasan = dict(FAKTA_DIAGNOSA["ringkasan_kelas"])
    nol_paket = sum(1 for x in semua_diag if x["total_terjual"] == 0)

    return {
        "status": "ok",
        "engine": "DFS + Expert System",
        "summary": {
            "total_menu": FAKTA_DIAGNOSA["total_varian"],
            "total_omzet": sum(x["total_omzet"] for x in semua_diag),
            "total_terjual": FAKTA_DIAGNOSA["total_terjual_paket"],
            "avg_margin": FAKTA_DIAGNOSA["rata_rata_margin_pct"],
            "ringkasan_kelas": ringkasan,
            "belum_terjual": nol_paket,
            "top_product": {
                "name": top["nama_produk"],
                "yield_pcs": top["isi"],
                "total_terjual": top["total_terjual"],
                "gross_margin": top["margin_pct"],
            } if top else None,
        },
        "items": items,
    }


def proses_simulasi_produk(payload: dict) -> dict:
    """Simulasi harga varian baru langsung memakai estimasi_harga_varian_baru() dari expert_system.py."""
    ref_id = str(payload.get("reference_id") or "").strip()
    new_isi = max(1, min(500, int(payload.get("new_isi") or 8)))
    target_margin_pct = max(15.0, min(80.0, float(payload.get("target_margin") or 50.0)))

    baris_ref = DF_PRODUK[DF_PRODUK["id_produk"].astype(str).str.strip() == ref_id]
    if baris_ref.empty:
        return {"status": "error", "message": f"Menu acuan '{ref_id}' tidak ditemukan."}

    ref_row = baris_ref.iloc[0]
    nama_produk = str(ref_row["nama_produk"]).strip()
    kategori = str(ref_row["kategori_produk"]).strip()

    def _run_tier(margin_pct: float) -> dict:
        e = estimasi_harga_varian_baru(
            DF_PRODUK,
            DF_HPP,
            nama_produk=nama_produk,
            isi_baru=new_isi,
            kategori=kategori,
            target_margin=margin_pct / 100.0,
        )
        return {
            "target_margin": round(margin_pct, 1),
            "harga_jual": int(e["harga_rekomendasi"]),
            "harga_per_pcs": int(e["harga_per_pcs"]),
            "harga_min_margin": int(e["harga_min_margin"]),
            "harga_konsisten": int(e["harga_konsisten_katalog"]),
            "laba_kotor": int(e["estimasi_laba_kotor_paket"]),
            "laba_per_pcs": int(e["estimasi_laba_kotor_per_pcs"]),
            "actual_margin": float(e["estimasi_margin_pct"]),
            "raw": e,
        }

    utama = _run_tier(target_margin_pct)
    kompetitif = _run_tier(max(35.0, target_margin_pct - 5.0))
    premium = _run_tier(min(75.0, target_margin_pct + 5.0))
    e_main = utama["raw"]

    diag_map = {x["id_produk"]: x for x in FAKTA_DIAGNOSA["produk"]}
    eksisting_dfs = dfs_telusuri_katalog(POHON_KATALOG, kategori=kategori, kata_kunci=nama_produk)

    existing_list = []
    sudah_ada = False
    for v in sorted(eksisting_dfs, key=lambda x: x["isi"]):
        if v["nama_produk"].lower() != nama_produk.lower():
            continue
        pid = v["id_produk"]
        d = diag_map.get(pid, {})
        isi_ex = int(v["isi"])
        if isi_ex == new_isi:
            sudah_ada = True
        existing_list.append({
            "product_id": pid,
            "yield_pcs": isi_ex,
            "package": v["paket"],
            "harga_produk": int(v["harga"]),
            "harga_per_pcs": int(v["harga_per_pcs"]),
            "total_hpp": int(d.get("hpp", 0)),
            "gross_margin": float(d.get("margin_pct", 0.0)),
        })

    notes = [
        {
            "severity": "INFO",
            "title": "Aturan Tangga Harga",
            "message": e_main["aturan_diterapkan"],
        },
        {
            "severity": "PERINGATAN" if e_main["harga_min_margin"] > e_main["harga_konsisten_katalog"] else "INFO",
            "title": "Penentu Harga Akhir",
            "message": e_main["pemicu_harga"],
        },
    ]
    if sudah_ada:
        notes.insert(0, {
            "severity": "PERINGATAN",
            "title": "Status Katalog",
            "message": f"Ukuran {new_isi} pcs sudah ada di katalog; gunakan hasil ini sebagai pembanding evaluasi harga.",
        })

    return {
        "status": "ok",
        "engine": "DFS + Expert System",
        "data": {
            **e_main,
            "target_margin_pct": round(target_margin_pct, 1),
            "already_exist": sudah_ada,
            "existing_variants": existing_list,
            "notes": notes,
            "reference": {
                "product_id": ref_id,
                "name": nama_produk,
                "series": kategori,
                "yield_pcs": int(ref_row["isi_produk"]),
                "sumber_referensi": e_main["sumber_referensi"],
            },
            "new_isi": new_isi,
            "hpp_breakdown": {
                "total_hpp": int(e_main["estimasi_hpp_paket"]),
                "hpp_per_pcs": int(e_main["estimasi_hpp_per_pcs"]),
                "harga_min_margin": int(e_main["harga_min_margin"]),
                "harga_konsisten": int(e_main["harga_konsisten_katalog"]),
            },
            "recommendation": {k: v for k, v in utama.items() if k != "raw"},
            "tiers": {
                "kompetitif": {k: v for k, v in kompetitif.items() if k != "raw"},
                "ideal": {k: v for k, v in utama.items() if k != "raw"},
                "premium": {k: v for k, v in premium.items() if k != "raw"},
            },
        },
    }