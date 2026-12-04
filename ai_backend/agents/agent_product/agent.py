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


def _buat_tabel_keuangan_dan_keterangan(daftar_produk: List[dict], kol_vol: str = "total_terjual") -> str:
    """Menyusun tabel Markdown keuangan lengkap + penjelasan istilah dan arti status."""
    baris = [
        "| Menu | Terjual | Harga Jual | HPP | Laba Kotor/Paket | Margin Kotor | Status |",
        "| --- | --- | --- | --- | --- | --- | --- |",
    ]
    status_muncul = []

    for x in daftar_produk:
        harga_fmt = f"Rp{x['harga']:,}".replace(",", ".")
        hpp_fmt = f"Rp{x['hpp']:,}".replace(",", ".")
        laba_kotor = x["harga"] - x["hpp"]
        laba_fmt = f"Rp{laba_kotor:,}".replace(",", ".")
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
        f"Berdasarkan data katalog produk Dapoyumya, {judul} terdiri dari {len(hasil)} varian menu:\n"
    ]
    for i, v in enumerate(hasil, start=1):
        pkt = f" Paket {v['paket']}" if v["paket"] not in ("-", "nan", "") else ""
        harga_fmt = f"Rp{v['harga']:,}".replace(",", ".")
        harga_pcs_fmt = f"Rp{v['harga_per_pcs']:,}".replace(",", ".")
        baris.append(
            f"{i}. {v['nama_produk']}{pkt} ({v['kategori']})\n"
            f"   • Isi per paket: {v['isi']} {v['satuan']}\n"
            f"   • Harga jual: {harga_fmt} ({harga_pcs_fmt}/pcs)"
        )
    return "\n\n".join(baris).strip()


@tool
def tool_diagnosa_performa_produk(
    filter_kelas: Optional[str] = None,
    kategori: Optional[str] = None,
    bulan: Optional[str] = None,
    nama_produk: Optional[str] = None,
    top_n: Optional[int] = None,
    sertakan_margin: bool = False,
) -> str:
    """
    [Fitur 2 - Product Performance & Margin Evaluation] Mendiagnosa performa dan margin laba kotor
    aktual 36 varian produk periode Agustus–September 2026.
    Gunakan kategori ('Premium Series', 'Reguler Series', 'Family Series', 'Favorit Goreng') jika diminta per kategori.
    Gunakan bulan ('Agustus' atau 'September') jika diminta bulan tertentu.
    Gunakan filter_kelas: 'Menu Unggulan', 'Laris tapi Margin Tipis', 'Menu Potensial',
    'Menu Stabil', 'Perlu Evaluasi', atau 'belum_terjual' (untuk penjualan 0 paket).
    Setel sertakan_margin=False jika Owner HANYA menanyakan produk paling diminati/terlaris/top N tanpa menyebut harga, HPP, atau margin.
    Setel sertakan_margin=True jika Owner menanyakan margin, HPP, harga, evaluasi, atau kelas performa.
    """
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
            daftar.sort(key=lambda x: (-x["terjual_agustus"], -x["total_terjual"], -x["margin_pct"]))
        elif "september" in b_low:
            bln_clean = "September"
            kol_vol = "terjual_september"
            daftar.sort(key=lambda x: (-x["terjual_september"], -x["total_terjual"], -x["margin_pct"]))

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

    if top_n is not None:
        batas = max(1, min(int(top_n), len(daftar)))
    elif filter_kelas or nama_produk:
        batas = len(daftar)
    else:
        batas = min(5, len(daftar))

    pilihan = daftar[:batas]
    tampilkan_keuangan = sertakan_margin or bool(
        filter_kelas and ("margin" in filter_kelas.lower() or "evaluasi" in filter_kelas.lower())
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
    sertakan_margin: bool = True,
) -> str:
    """
    [Fitur 3 - New Variant Price & Margin Simulation] Menghitung rekomendasi harga jual,
    estimasi HPP aktual, proyeksi margin kotor (%), dan perkiraan keuntungan kotor (Rp)
    per paket maupun per pcs ketika Owner ingin menambahkan ukuran isi baru pada varian menu.
    """
    e = estimasi_harga_varian_baru(
        DF_PRODUK,
        DF_HPP,
        nama_produk=nama_produk,
        isi_baru=isi_baru,
        kategori=kategori,
    )

    hpp_paket_val = e["estimasi_hpp_paket"]
    hpp_pcs_val = e.get("estimasi_hpp_per_pcs", int(round(hpp_paket_val / max(1, e["isi_baru"]))))
    laba_pkt_val = e.get("estimasi_laba_kotor_paket", e["harga_rekomendasi"] - hpp_paket_val)
    laba_pcs_val = e.get("estimasi_laba_kotor_per_pcs", int(round(laba_pkt_val / max(1, e["isi_baru"]))))
    pemicu_harga = e.get("pemicu_harga", "")

    harga_rek = f"Rp{e['harga_rekomendasi']:,}".replace(",", ".")
    harga_pcs = f"Rp{e['harga_per_pcs']:,}".replace(",", ".")
    hpp_pkt = f"Rp{hpp_paket_val:,}".replace(",", ".")
    hpp_pcs = f"Rp{hpp_pcs_val:,}".replace(",", ".")
    laba_pkt = f"Rp{laba_pkt_val:,}".replace(",", ".")
    laba_pcs = f"Rp{laba_pcs_val:,}".replace(",", ".")
    margin_fmt = str(e["estimasi_margin_pct"]).replace(".", ",")

    dasar = f"mengacu pada {e['sumber_referensi']}. {e['aturan_diterapkan']}"
    if pemicu_harga:
        dasar = f"{dasar} {pemicu_harga}"

    return (
        f"Untuk {e['nama_produk']} isi {e['isi_baru']} pcs ({e['kategori']}), berikut estimasi harga dan keuntungannya:\n\n"
        f"• Rekomendasi harga jual: {harga_rek} ({harga_pcs}/pcs)\n"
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
    nama_agent="Manajemen Produk, Katalog Menu & Simulasi Harga",
    peran_agent=(
        "- Menelusuri struktur katalog 36 varian menu Dapoyumya berdasarkan kategori (Premium Series, Reguler Series, Family Series, Favorit Goreng), kata kunci produk, atau batas harga.\n"
        "- Mendiagnosa performa dan margin laba kotor aktual periode Agustus–September 2026 (Menu Unggulan, Laris tapi Margin Tipis, Menu Potensial, Menu Stabil, Perlu Evaluasi, maupun varian dengan penjualan 0 paket).\n"
        "- Mensimulasikan rekomendasi harga jual dan proyeksi margin jika Owner ingin menambahkan ukuran isi baru pada varian menu yang ada."
    ),
    instruksi_khusus=(
        "1. SELALU panggil tool yang sesuai sebelum menjawab. DILARANG KERAS menghitung atau mengarang angka harga, HPP, atau margin sendiri tanpa memanggil tool.\n"
        "2. DILARANG KERAS menggunakan simbol '---', tanda pipa '|', atau tanda panah '->' di dalam kalimat biasa (hanya gunakan untuk tabel Markdown standar).\n"
        "3. DILARANG KERAS menyebut istilah teknis seperti 'DFS', 'Expert System', 'IF-THEN', 'SKU', 'fix_data_produk', 'hpp_produk_aktual', atau 'rekap_penjualan'.\n"
        "4. Jika Owner menanyakan simulasi harga varian baru atau pertanyaan lanjutannya (misal ganti ukuran isi atau menanyakan keuntungan bersihnya): selalu cek riwayat terakhir agar nama menu tidak berubah jika Owner tidak menyebut menu baru. Panggil tool_estimasi_harga_varian_baru untuk menghitung ulang jika ukuran/menu berubah, lalu sampaikan dengan bahasa santai dan jelas: rekomendasi harga jual, estimasi HPP, proyeksi margin kotor (%) beserta perkiraan keuntungan kotornya dalam Rupiah per paket & per pcs. Jika Owner menanyakan keuntungan bersih, gunakan angka keuntungan kotor dari menu yang BARU SAJA dibahas lalu jelaskan dengan ramah bahwa data biaya operasional (sewa, listrik, tenaga kerja) belum tercatat, dan tawarkan menghitungkan kalau Owner mau sebutkan perkiraan biaya operasional per paketnya.\n"
        "5. Setiap kali menyajikan tabel harga/HPP/margin dari tool_diagnosa_performa_produk (termasuk saat Owner bertanya menu laris bermargin di bawah 50% atau perlu dievaluasi), WAJIB tampilkan seluruh kolom termasuk 'Laba Kotor/Paket' dan 'Status', serta WAJIB sertakan bagian 'Keterangan' (arti HPP, Laba Kotor, Margin Kotor dibanding margin bersih, dan Arti Status) tepat di bawah tabel.\n"
        "6. Jika Owner HANYA menanyakan produk paling diminati, terlaris, atau daftar top menu TANPA menanyakan harga, HPP, atau margin: panggil tool_diagnosa_performa_produk dengan sertakan_margin=False. Selalu tulis satuan 'paket' secara lengkap pada setiap angka bulanan (contoh: 'Agustus: 52 paket, September: 89 paket', JANGAN hanya menulis 'Agustus: 52'). JANGAN mencantumkan harga, HPP, atau margin jika tidak ditanya, dan tutup dengan tawaran: 'Kalau mau lihat rincian harga, HPP, dan margin kotor dari menu di atas, ketik mau saja ya.'"
    ),
)


def _bangun_graph_produk():
    llm = ChatGroq(
        api_key=GROQ_API_KEY.strip(),
        model=GROQ_MODEL,
        temperature=0.2,
        max_tokens=1400,
        timeout=TIMEOUT_DETIK,
        max_retries=0,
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

        isi_q = [int(x) for x in re.findall(r"\bisi\s*(\d+)\b", q) if 0 < int(x) <= 100]
        if isi_q:
            konteks["daftar_isi"] = isi_q

    return konteks


def _tangani_konfirmasi_mau(p_norm: str, riwayat: List[dict]) -> Optional[str]:
    balasan_setuju = {
        "mau", "iya", "ya", "boleh", "gas", "yuk", "silakan", "oke", "ok", "mau dong", "iya dong"
    }
    if p_norm not in balasan_setuju or not riwayat:
        return None

    jawaban_lalu = (riwayat[-1].get("jawaban") or "").lower()

    # 1. Tawaran rincian HPP & margin dari simulasi harga baru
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

    # 2. Tawaran rincian harga, HPP & margin kotor dari daftar Top menu / paling diminati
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

    # 3. Tawaran rincian perbandingan Mentai Premium vs Reguler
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
            harga_fmt = f"Rp{int(r.harga_produk):,}".replace(",", ".")
            baris.append(f"{i}. {r.nama_produk} ({int(r.isi_produk)} pcs) — terjual {tot} paket ({harga_fmt})")

        baris.append("\nRincian Mentai di Reguler Series:")
        for i, r in enumerate(top3_reg.itertuples(), start=1):
            pkt = f"Paket {r.paket_produk} " if str(r.paket_produk).strip() not in ("-", "nan", "") else ""
            tot = int(r.terjual_agustus or 0) + int(r.terjual_september or 0)
            harga_fmt = f"Rp{int(r.harga_produk):,}".replace(",", ".")
            baris.append(f"{i}. {r.nama_produk} {pkt}({int(r.isi_produk)} pcs) — terjual {tot} paket ({harga_fmt})")

        return "\n".join(baris)

    return None


def _fallback_lokal(p_norm: str, riwayat: Optional[List[dict]] = None) -> str:
    riwayat = riwayat or []

    konfirmasi = _tangani_konfirmasi_mau(p_norm, riwayat)
    if konfirmasi:
        return konfirmasi

    konteks_lalu = _ekstrak_konteks_terakhir(riwayat)

    # 1. Simulasi harga & margin varian baru
    daftar_isi = [int(x) for x in re.findall(r"\bisi\s*(\d+)\b", p_norm)]
    daftar_isi = list(dict.fromkeys(x for x in daftar_isi if 0 < x <= 100))

    ada_kata_harga = any(k in p_norm for k in [
        "harga", "jual", "simulasi", "estimasi", "berapa", "tambah", "baru", "jadi", "akan ada", "kalau"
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

    # 2. Perbandingan antar seri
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

    # 3. Cek klaim produk spesifik
    hasil_klaim = _cek_klaim_produk(p_norm)
    if hasil_klaim:
        return hasil_klaim

    # 4. Evaluasi performa & margin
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

    # 5. Penelusuran katalog kategori
    for kunci, nama_kat in [("premium", "Premium Series"), ("reguler", "Reguler Series"), ("family", "Family Series"), ("goreng", "Favorit Goreng")]:
        if kunci in p_norm:
            return tool_jelajahi_katalog_menu.invoke({"kategori": nama_kat})

    return (
        "Halo Owner! Berdasarkan data katalog dan performa Dapoyumya periode Agustus–September 2026, "
        "kamu bisa tanya seputar daftar menu per kategori, produk yang paling diminati atau perlu dievaluasi, "
        "maupun simulasi harga jika ingin menambah ukuran isi baru."
    )


def proses_agent_product(pesan: str, p_norm: str, riwayat: Optional[List[dict]] = None) -> dict:
    """Entry point Agent Product berbasis LangChain + LangGraph."""
    riwayat = riwayat or []

    konfirmasi = _tangani_konfirmasi_mau(p_norm, riwayat)
    if konfirmasi:
        return {"jawaban": bersihkan_format_jawaban(konfirmasi), "saran_lanjutan": []}

    try:
        messages = []
        for item in riwayat[-2:]:
            if item.get("pertanyaan"):
                messages.append(HumanMessage(content=str(item["pertanyaan"])[:250]))
            if item.get("jawaban"):
                messages.append(AIMessage(content=str(item["jawaban"])[:500]))
        messages.append(HumanMessage(content=pesan))

        hasil_graph = GRAPH_PRODUK.invoke({"messages": messages})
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
        print(f"[LangGraph Product Fallback] Gagal memanggil LLM Groq ({e})")
        return {"jawaban": bersihkan_format_jawaban(_fallback_lokal(p_norm, riwayat)), "saran_lanjutan": []}