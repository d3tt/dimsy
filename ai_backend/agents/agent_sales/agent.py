import datetime
import os
import re
import sys
import threading
import time
from typing import List, Optional

from langchain_core.messages import AIMessage, HumanMessage, SystemMessage
from langchain_core.tools import tool
from langchain_groq import ChatGroq
from langgraph.graph import END, START, MessagesState, StateGraph
from langgraph.prebuilt import ToolNode, tools_condition

from ai_backend.config_api import GROQ_API_KEY, GROQ_MODEL, TIMEOUT_DETIK
from ai_backend.data_loader import cari_file_data, muat_penjualan_sales_db
from ai_backend.prompts import bersihkan_format_jawaban, susun_prompt_agent

DIR_SALES = os.path.dirname(os.path.abspath(__file__))
DIR_CORE = os.path.join(DIR_SALES, "core")
if DIR_CORE not in sys.path:
    sys.path.insert(0, DIR_CORE)

import sell_agent as _sell  # type: ignore


def _inisialisasi_sell_agent():
    df_db = muat_penjualan_sales_db()
    if df_db is not None and not df_db.empty:
        ag = object.__new__(_sell.SellAgent)
        ag.path = "mysql://dimsy/fix_data_penjualan_produk"
        ag.df = df_db
        ag.graf = _sell.bangun_graf(df_db)
        ag._model = None
        ag.tahun = int(df_db.tanggal.max().year)
        ag.produk_list = sorted(df_db.produk.unique())
        return ag
    return _sell.SellAgent(cari_file_data("fix_data_penjualan_produk"))


_SELL_AGENT = _inisialisasi_sell_agent()
_LOCK_MODEL = threading.Lock()
_EVAL_ANN_CACHE: Optional[dict] = None


def _pretrain_model_sales():
    global _EVAL_ANN_CACHE
    t0 = time.perf_counter()
    print("[Agent Sales] Menyiapkan model prediksi permintaan cabang...")
    with _LOCK_MODEL:
        _ = _SELL_AGENT.model
        _EVAL_ANN_CACHE = _sell.evaluasi_ann(_SELL_AGENT.df, _SELL_AGENT.graf)
    print(f"[Agent Sales] Model prediksi siap dalam {time.perf_counter() - t0:.2f} detik.")


threading.Thread(target=_pretrain_model_sales, daemon=True).start()


def _rp(val) -> str:
    return "Rp" + f"{int(round(float(val))):,}".replace(",", ".")


def _parse_tanggal_fleksibel(teks_tgl: str) -> tuple:
    """Mengembalikan (datetime.date | None, ada_teks_tanggal: bool)."""
    s = str(teks_tgl or "").strip().lower()
    if not s:
        return None, False
    hari_ini = datetime.date.today()
    if "besok" in s:
        return hari_ini + datetime.timedelta(days=1), True
    if "lusa" in s:
        return hari_ini + datetime.timedelta(days=2), True
    if "hari ini" in s:
        return hari_ini, True
    return _sell._cari_tanggal(s, _SELL_AGENT.tahun)


@tool
def tool_telusuri_riwayat_penjualan(tanggal: str) -> str:
    """
    [Fitur 1 - Riwayat Penjualan per Tanggal] Menelusuri rincian transaksi penjualan
    pada satu tanggal tertentu (misalnya '2026-09-20' atau '20 September 2026').
    """
    tgl, _ = _parse_tanggal_fleksibel(tanggal)
    if tgl is None:
        return (
            "Format tanggal tidak valid. Gunakan format seperti '2026-09-20' atau '20 September 2026'. "
            f"Rentang data tersedia: {_SELL_AGENT.df.tanggal.min()} sampai {_SELL_AGENT.df.tanggal.max()}."
        )

    try:
        h = _sell.telusuri_riwayat(_SELL_AGENT.df, str(tgl), graf=_SELL_AGENT.graf)
    except KeyError:
        return (
            f"Tidak ada catatan penjualan pada tanggal {tgl}. "
            f"Data penjualan Dapoyumya tersedia pada rentang {_SELL_AGENT.df.tanggal.min()} sampai {_SELL_AGENT.df.tanggal.max()}."
        )

    baris = [
        f"Ringkasan riwayat penjualan tanggal {h['tanggal']}:\n",
        f"• Total transaksi: {h['jumlah_transaksi']} transaksi",
        f"• Total produk terjual: {int(round(h['total_paket']))} paket ({len(h['produk_terlibat'])} varian menu)",
        f"• Total omzet harian: {_rp(h['omzet'])}\n",
        "Rincian omzet per cabang:"
    ]
    for lok, omz in h["omzet_per_lokasi"].items():
        baris.append(f"• Stand {lok}: {_rp(omz)}")

    baris.append("\nMenu terlaris pada tanggal tersebut:")
    for i, (prod, jml) in enumerate(h["top_produk"].items(), start=1):
        baris.append(f"{i}. {prod} ({int(round(jml))} paket)")

    return "\n".join(baris)


@tool
def tool_perbandingan_omzet_bulanan() -> str:
    """
    [Ringkasan Omzet Bulanan] Membandingkan total omzet, jumlah paket terjual,
    jumlah transaksi, dan hari jual antara bulan Agustus 2026 dan September 2026.
    """
    df = _SELL_AGENT.df
    rekap = (
        df.groupby("bulan", sort=False)
        .agg(
            omzet=("total", "sum"),
            paket=("jumlah", "sum"),
            transaksi=("id_transaksi", "nunique"),
            hari_jual=("tanggal", "nunique"),
        )
    )
    urutan = [b for b in ["Agustus", "September"] if b in rekap.index]
    rekap = rekap.loc[urutan]

    baris = [
        "Perbandingan kinerja penjualan Dapoyumya periode Agustus–September 2026:\n",
        "| Bulan | Total Omzet | Paket Terjual | Transaksi | Hari Buka | Rata-Rata/Hari |",
        "| --- | --- | --- | --- | --- | --- |",
    ]
    for bln, r in rekap.iterrows():
        rata_hari = r["omzet"] / r["hari_jual"] if r["hari_jual"] > 0 else 0
        baris.append(
            f"| {bln} 2026 | {_rp(r['omzet'])} | {int(round(r['paket']))} paket | "
            f"{int(r['transaksi'])} | {int(r['hari_jual'])} hari | {_rp(rata_hari)} |"
        )

    if "Agustus" in rekap.index and "September" in rekap.index:
        omz_ags = float(rekap.loc["Agustus", "omzet"])
        omz_sep = float(rekap.loc["September", "omzet"])
        selisih = omz_sep - omz_ags
        persen = (selisih / omz_ags * 100) if omz_ags > 0 else 0
        arah = "naik" if selisih >= 0 else "turun"
        persen_str = f"{abs(persen):.1f}".replace(".", ",")
        baris.append(
            f"\nRingkasan tren: Omzet September {arah} {_rp(abs(selisih))} (sekitar {persen_str}%) dibanding Agustus 2026."
        )

    return "\n".join(baris)


@tool
def tool_bandingkan_penjualan_cabang(bulan: str = "") -> str:
    """
    [Fitur 2 - Perbandingan Cabang] Membandingkan performa penjualan cabang Stand Batu Aji vs Stand SP
    (omzet, jumlah paket, transaksi, hari jual, dan rata-rata omzet per hari jual).
    Isi parameter 'bulan' ('Agustus' atau 'September') atau kosongkan untuk seluruh periode.
    """
    bln = _sell._cari_bulan(str(bulan or "").lower())
    try:
        t = _sell.bandingkan_tempat(_SELL_AGENT.df, bln)
    except KeyError as e:
        return str(e.args[0])

    periode = f"bulan {bln} 2026" if bln else "periode Agustus–September 2026"
    baris = [
        f"Perbandingan penjualan Stand SP vs Stand Batu Aji ({periode}):\n",
        "| Cabang | Total Omzet | Paket Terjual | Transaksi | Hari Buka | Rata-Rata/Hari | Rata-Rata/Transaksi |",
        "| --- | --- | --- | --- | --- | --- | --- |",
    ]
    for lokasi, r in t.iterrows():
        baris.append(
            f"| Stand {lokasi} | {_rp(r['omzet'])} | {int(round(r['paket']))} paket | "
            f"{int(r['transaksi'])} | {int(r['hari_jual'])} hari | {_rp(r['omzet_per_hari_jual'])} | {_rp(r['rata2_per_transaksi'])} |"
        )

    unggul = t["omzet"].idxmax()
    baris.append(f"\nCabang dengan total omzet tertinggi pada {periode} adalah Stand {unggul}.")
    return "\n".join(baris)


@tool
def tool_produk_terlaris_cabang(tempat: str = "", bulan: str = "", top: int = 5) -> str:
    """
    [Fitur 3 - Produk Terlaris per Cabang/Bulan] Menampilkan daftar menu terlaris berdasarkan jumlah paket terjual.
    tempat: 'SP' atau 'Batu Aji' (kosongkan untuk semua cabang).
    bulan: 'Agustus' atau 'September' (kosongkan untuk seluruh periode).
    """
    tp = _sell._cari_tempat(str(tempat or "").lower()) if tempat else None
    bln = _sell._cari_bulan(str(bulan or "").lower())
    jumlah_top = max(1, min(int(top or 5), 15))

    try:
        t = _sell.produk_terlaris(_SELL_AGENT.df, tempat=tp, top=jumlah_top, bulan=bln)
    except KeyError as e:
        return str(e.args[0])

    ket_tempat = f" di Stand {tp}" if tp else " di seluruh cabang (SP & Batu Aji)"
    ket_bulan = f" bulan {bln} 2026" if bln else " periode Agustus–September 2026"
    baris = [f"Top {len(t)} menu terlaris{ket_tempat}{ket_bulan}:\n"]
    for idx, (nama_prod, r) in enumerate(t.iterrows(), start=1):
        baris.append(f"{idx}. {nama_prod} — {int(round(r['paket']))} paket terjual (omzet {_rp(r['omzet'])})")

    return "\n".join(baris)


@tool
def tool_produk_dibeli_bersama_menu(nama_produk: str) -> str:
    """
    [Fitur 4 - Pasangan Produk] Menampilkan menu lain yang paling sering dibeli bersama
    satu produk tertentu dalam transaksi yang sama.
    """
    query = str(nama_produk or "").strip()
    cocok = [p for p in _SELL_AGENT.produk_list if p.lower() == query.lower()] or [
        p for p in _SELL_AGENT.produk_list if query.lower() in p.lower()
    ]
    if not cocok:
        return f"Menu '{query}' tidak ditemukan dalam riwayat transaksi Dapoyumya."

    produk_target = cocok[0]
    hasil = _sell.produk_dibeli_bersama(_SELL_AGENT.df, produk_target, top=5, graf=_SELL_AGENT.graf)
    if not hasil:
        return f"{produk_target} belum tercatat dibeli bersamaan dengan menu lain dalam satu transaksi."

    baris = [
        f"Menu yang paling sering dibeli bersamaan dengan {produk_target} "
        f"(data Agustus–September 2026):\n"
    ]
    for i, (nama_lain, kali) in enumerate(hasil.items(), start=1):
        baris.append(f"{i}. {nama_lain} — dibeli bersama dalam {kali} transaksi")

    return "\n".join(baris)


@tool
def tool_prediksi_permintaan_cabang(tempat: str, tanggal: str) -> str:
    """
    [Fitur 5 - Prediksi Permintaan Harian Cabang] Memprediksi jumlah paket per menu dan
    estimasi omzet untuk satu hari jual di cabang 'SP' atau 'Batu Aji' pada tanggal tertentu.
    """
    tp = _sell._cari_tempat(str(tempat or "").lower())
    if not tp:
        return "Cabang tidak dikenali. Pilih antara Stand SP atau Stand Batu Aji."

    tgl, _ = _parse_tanggal_fleksibel(tanggal)
    if tgl is None:
        return "Tanggal prediksi tidak valid. Gunakan format seperti '2026-10-03' atau '3 Oktober 2026'."

    with _LOCK_MODEL:
        model = _SELL_AGENT.model
        r = _sell.ramal_permintaan(model, _SELL_AGENT.df, tp, tgl, top=5)
        ev = _EVAL_ANN_CACHE or _sell.evaluasi_ann(_SELL_AGENT.df, _SELL_AGENT.graf)

    baris = [
        f"Prediksi permintaan penjualan Stand {r['tempat']} pada {r['tanggal']} ({r['jenis_hari']}, dengan asumsi stand buka):\n",
        f"• Perkiraan total terjual: sekitar {int(round(r['total_paket']))} paket",
        f"• Estimasi omzet harian: sekitar {_rp(r['omzet'])}\n",
        "Perkiraan 5 menu dengan permintaan tertinggi:"
    ]
    for i, (nama_prod, est_paket) in enumerate(r["top"], start=1):
        est_str = f"{est_paket:.1f}".replace(".", ",")
        baris.append(f"{i}. {nama_prod} — sekitar {est_str} paket")

    mae_ann_str = f"{ev['MAE_ANN']:.2f}".replace(".", ",")
    mae_hist_str = f"{ev['MAE_rata2_historis']:.2f}".replace(".", ",")
    baris.append(
        f"\nCatatan: Pada data uji, galat rata-rata model adalah {mae_ann_str} paket per produk per hari "
        f"(dibanding rata-rata historis {mae_hist_str} paket). "
        f"Data baru mencakup sekitar 2 bulan (Agustus–September 2026), jadi ini perkiraan kasar."
    )
    return "\n".join(baris)


TOOLS_SALES = [
    tool_telusuri_riwayat_penjualan,
    tool_perbandingan_omzet_bulanan,
    tool_bandingkan_penjualan_cabang,
    tool_produk_terlaris_cabang,
    tool_produk_dibeli_bersama_menu,
    tool_prediksi_permintaan_cabang,
]

SYSTEM_PROMPT_SALES = susun_prompt_agent(
    nama_agent="Analisis Riwayat Penjualan, Perbandingan Cabang & Prediksi Permintaan",
    peran_agent=(
        "- Menelusuri riwayat transaksi penjualan pada tanggal tertentu (jumlah transaksi, paket, omzet total, serta rincian per cabang).\n"
        "- Membandingkan kinerja penjualan antarbulan (Agustus vs September 2026) maupun antarcabang (Stand SP vs Stand Batu Aji).\n"
        "- Menampilkan daftar menu terlaris berdasarkan cabang dan bulan tertentu, serta menu yang sering dibeli bersama produk tertentu.\n"
        "- Memprediksi estimasi permintaan paket per menu dan omzet harian untuk Stand SP atau Stand Batu Aji pada tanggal tertentu."
    ),
    instruksi_khusus=(
        "1. SELALU panggil tool yang sesuai sebelum menjawab. DILARANG mengarang angka omzet, jumlah paket, atau tanggal transaksi.\n"
        "2. Gunakan tabel Markdown standar saat menyajikan perbandingan antarcabang atau antarbulan, dan gunakan daftar poin bullet (• ) untuk rincian biasa.\n"
        "3. DILARANG KERAS menyebut istilah teknis seperti 'BFS', 'ANN', 'MAE', 'node', 'graf', 'level 2', atau 'epoch' kepada Owner. Sampaikan hasil penelusuran dan prediksi dalam bahasa bisnis yang mudah dipahami.\n"
        "4. Jika Owner menanyakan perbandingan omzet Agustus dan September 2026, panggil tool_perbandingan_omzet_bulanan.\n"
        "5. Jika Owner membandingkan Stand SP dan Stand Batu Aji, panggil tool_bandingkan_penjualan_cabang.\n"
        "6. Jika Owner meminta prediksi penjualan cabang pada tanggal tertentu tetapi belum menyebut nama cabang (SP atau Batu Aji) atau tanggalnya, minta Owner melengkapi informasi tersebut dengan ramah.\n"
        "7. Setiap kali menjawab prediksi permintaan cabang, WAJIB sertakan angka galat rata-rata pada data uji dibanding rata-rata historis serta catatan bahwa data baru sekitar 2 bulan sehingga hasil merupakan perkiraan kasar."
    ),
)


def _bangun_graph_sales():
    llm = ChatGroq(
        api_key=GROQ_API_KEY.strip(),
        model=GROQ_MODEL,
        temperature=0.2,
        max_tokens=1200,
        timeout=TIMEOUT_DETIK,
        max_retries=0,
    ).bind_tools(TOOLS_SALES)

    def node_agent(state: MessagesState):
        pesan_sistem = [SystemMessage(content=SYSTEM_PROMPT_SALES)]
        respons = llm.invoke(pesan_sistem + state["messages"])
        return {"messages": [respons]}

    builder = StateGraph(MessagesState)
    builder.add_node("agent_sales", node_agent)
    builder.add_node("tools_sales", ToolNode(TOOLS_SALES))

    builder.add_edge(START, "agent_sales")
    builder.add_conditional_edges(
        "agent_sales",
        tools_condition,
        {"tools": "tools_sales", END: END},
    )
    builder.add_edge("tools_sales", "agent_sales")
    return builder.compile()


GRAPH_SALES = _bangun_graph_sales()


def _fallback_lokal_sales(p_norm: str) -> str:
    tempat = _sell._cari_tempat(p_norm)
    tgl, ada_tgl = _parse_tanggal_fleksibel(p_norm)
    bulan = _sell._cari_bulan(p_norm)

    if ada_tgl and tgl is None:
        return "Tanggal tidak valid. Gunakan format seperti '2026-09-20' atau '20 September 2026'."

    if any(k in p_norm for k in ["prediksi", "ramal", "forecast", "estimasi"]):
        if tempat and tgl:
            return tool_prediksi_permintaan_cabang.invoke({"tempat": tempat, "tanggal": str(tgl)})
        return "Sebutkan cabang (Stand SP atau Stand Batu Aji) dan tanggal yang ingin diprediksi, misalnya: 'Prediksi penjualan SP 2026-10-03'."

    if any(k in p_norm for k in ["dibeli bersama", "sering dibeli"]):
        for prod in _SELL_AGENT.produk_list:
            if prod.lower() in p_norm:
                return tool_produk_dibeli_bersama_menu.invoke({"nama_produk": prod})
        return "Sebutkan nama menu yang ingin dicek pasangan pembeliannya, misalnya: 'Apa yang sering dibeli bersama Dimsum Goreng Keju?'"

    if any(k in p_norm for k in ["terlaris", "paling laku", "top"]):
        m_top = re.search(r"\btop\s*(\d+)\b", p_norm)
        top_n = int(m_top.group(1)) if m_top else 5
        return tool_produk_terlaris_cabang.invoke({"tempat": tempat or "", "bulan": bulan or "", "top": top_n})

    if any(k in p_norm for k in ["omzet", "omset", "total penjualan", "rekap penjualan", "laporan penjualan"]) and not tempat:
        return tool_perbandingan_omzet_bulanan.invoke({})

    if any(k in p_norm for k in ["bandingkan", "perbandingan", "vs", "versus"]):
        if tempat or "sp" in p_norm or "batu aji" in p_norm:
            return tool_bandingkan_penjualan_cabang.invoke({"bulan": bulan or ""})
        return tool_perbandingan_omzet_bulanan.invoke({})

    if tgl:
        return tool_telusuri_riwayat_penjualan.invoke({"tanggal": str(tgl)})

    return tool_perbandingan_omzet_bulanan.invoke({})


def proses_agent_sales(pesan: str, p_norm: str, riwayat: Optional[List[dict]] = None) -> dict:
    """Entry point Agent Sales (Detra) berbasis LangChain + LangGraph."""
    riwayat = riwayat or []

    try:
        messages = []
        for item in riwayat[-2:]:
            if item.get("pertanyaan"):
                messages.append(HumanMessage(content=str(item["pertanyaan"])[:250]))
            if item.get("jawaban"):
                messages.append(AIMessage(content=str(item["jawaban"])[:500]))
        messages.append(HumanMessage(content=pesan))

        hasil_graph = GRAPH_SALES.invoke({"messages": messages})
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
        print(f"[LangGraph Sales Fallback] Gagal memanggil LLM Groq ({e})")
        return {"jawaban": bersihkan_format_jawaban(_fallback_lokal_sales(p_norm)), "saran_lanjutan": []}