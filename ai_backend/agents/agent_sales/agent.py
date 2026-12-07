import datetime
import re
import threading
import time
from typing import Any, Dict, List, Optional

from langchain_core.messages import AIMessage, HumanMessage, SystemMessage
from langchain_core.tools import tool
from langchain_groq import ChatGroq
from langgraph.graph import END, START, MessagesState, StateGraph
from langgraph.prebuilt import ToolNode, tools_condition

from ai_backend.agents.agent_sales.core.sales_ann import (
    ModelPermintaan,
    evaluasi_ann,
    grid_dari_bfs,
    ramal_permintaan,
)
from ai_backend.agents.agent_sales.core.sales_bfs import (
    bandingkan_tempat,
    bangun_graf,
    cari_bulan,
    cari_tanggal,
    cari_tempat,
    ekstrak_rekap_omzet,
    muat_penjualan_file,
    produk_dibeli_bersama,
    produk_terlaris,
    rp,
    telusuri_riwayat,
    validasi_omzet,
)
from ai_backend.config_api import GROQ_API_KEY, GROQ_MODEL, TIMEOUT_DETIK
from ai_backend.data_loader import (
    cari_file_data,
    muat_penjualan_sales_db,
    muat_rekap_keuangan,
)
from ai_backend.prompts import bersihkan_format_jawaban, susun_prompt_agent


class _SalesContext:
    def __init__(self):
        df_db = muat_penjualan_sales_db()
        if df_db is not None and not df_db.empty:
            self.df = df_db
        else:
            self.df = muat_penjualan_file(cari_file_data("fix_data_penjualan_produk"))

        self.graf = bangun_graf(self.df)
        self.tahun = int(self.df.tanggal.max().year)
        self.produk_list = sorted(self.df.produk.unique())
        self._model: Optional[ModelPermintaan] = None

        try:
            df_keu = muat_rekap_keuangan()
            self.rekap_omzet = ekstrak_rekap_omzet(df_keu)
        except Exception:
            self.rekap_omzet = {}

    @property
    def model(self) -> ModelPermintaan:
        if self._model is None:
            self._model = ModelPermintaan().fit(grid_dari_bfs(self.df, self.graf))
        return self._model


_CTX = _SalesContext()
_LOCK_MODEL = threading.Lock()
_EVAL_ANN_CACHE: Optional[dict] = None


def _pretrain_model_sales():
    global _EVAL_ANN_CACHE
    t0 = time.perf_counter()
    print("[Agent Sales] Menyiapkan model ANN dari graf BFS...")
    with _LOCK_MODEL:
        _ = _CTX.model
        _EVAL_ANN_CACHE = evaluasi_ann(_CTX.df, _CTX.graf)
    print(f"[Agent Sales] Model ANN siap dalam {time.perf_counter() - t0:.2f} detik.")


threading.Thread(target=_pretrain_model_sales, daemon=True).start()


def _batas_min_prediksi() -> datetime.date:
    """Batas tanggal paling awal yang boleh diprediksi (H+1 setelah data historis terakhir)."""
    tgl_max = _CTX.df.tanggal.max()
    if isinstance(tgl_max, datetime.datetime):
        tgl_max = tgl_max.date()
    return tgl_max + datetime.timedelta(days=1)


def _parse_tanggal_fleksibel(teks_tgl: str) -> tuple:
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
    return cari_tanggal(s, _CTX.tahun)


# =====================================================================
# 6 LANGCHAIN TOOLS (BFS + ANN)
# =====================================================================
@tool
def tool_telusuri_riwayat_penjualan(tanggal: str) -> str:
    """
    [Fitur 1 - Sales History Tracking] Menelusuri rincian transaksi penjualan
    pada satu tanggal tertentu (misalnya '2026-09-20' atau '20 September 2026').
    """
    tgl, _ = _parse_tanggal_fleksibel(tanggal)
    if tgl is None:
        return (
            "Format tanggal tidak valid. Gunakan format seperti '2026-09-20' atau '20 September 2026'. "
            f"Rentang data tersedia: {_CTX.df.tanggal.min()} sampai {_CTX.df.tanggal.max()}."
        )

    try:
        h = telusuri_riwayat(_CTX.df, str(tgl), graf=_CTX.graf)
    except KeyError:
        return (
            f"Tidak ada catatan penjualan pada tanggal {tgl}. "
            f"Data penjualan Dapoyumya tersedia pada rentang {_CTX.df.tanggal.min()} sampai {_CTX.df.tanggal.max()}."
        )

    baris = [
        f"Ringkasan riwayat penjualan tanggal {h['tanggal']}:\n",
        f"• Total transaksi: {h['jumlah_transaksi']} transaksi",
        f"• Total produk terjual: {int(round(h['total_paket']))} paket ({len(h['produk_terlibat'])} varian menu)",
        f"• Total omzet harian: {rp(h['omzet'])}\n",
        "Rincian omzet per cabang:"
    ]
    for lok, omz in h["omzet_per_lokasi"].items():
        baris.append(f"• Stand {lok}: {rp(omz)}")

    baris.append("\nMenu terlaris pada tanggal tersebut:")
    for i, (prod, jml) in enumerate(list(h["top_produk"].items())[:3], start=1):
        baris.append(f"{i}. {prod} ({int(round(jml))} paket)")

    return "\n".join(baris)


@tool
def tool_perbandingan_omzet_bulanan() -> str:
    """
    [Ringkasan Omzet Bulanan & Validasi Rekap Keuangan] Membandingkan total omzet,
    jumlah paket terjual, transaksi, dan hari jual antara Agustus 2026 dan September 2026.
    """
    df = _CTX.df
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
            f"| {bln} 2026 | {rp(r['omzet'])} | {int(round(r['paket']))} paket | "
            f"{int(r['transaksi'])} | {int(r['hari_jual'])} hari | {rp(rata_hari)} |"
        )

    if "Agustus" in rekap.index and "September" in rekap.index:
        omz_ags = float(rekap.loc["Agustus", "omzet"])
        omz_sep = float(rekap.loc["September", "omzet"])
        selisih = omz_sep - omz_ags
        persen = (selisih / omz_ags * 100) if omz_ags > 0 else 0
        arah = "naik" if selisih >= 0 else "turun"
        persen_str = f"{abs(persen):.1f}".replace(".", ",")
        baris.append(
            f"\nRingkasan tren: Omzet September {arah} {rp(abs(selisih))} (sekitar {persen_str}%) dibanding Agustus 2026."
        )

    return "\n".join(baris)


@tool
def tool_bandingkan_penjualan_cabang(bulan: str = "") -> str:
    """
    [Fitur 2 - Sales Comparison per Tempat] Membandingkan performa Stand Batu Aji vs Stand SP.
    """
    bln = cari_bulan(str(bulan or "").lower())
    try:
        t = bandingkan_tempat(_CTX.df, bln)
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
            f"| Stand {lokasi} | {rp(r['omzet'])} | {int(round(r['paket']))} paket | "
            f"{int(r['transaksi'])} | {int(r['hari_jual'])} hari | {rp(r['omzet_per_hari_jual'])} | {rp(r['rata2_per_transaksi'])} |"
        )

    unggul = t["omzet"].idxmax()
    baris.append(f"\nCabang dengan total omzet tertinggi pada {periode} adalah Stand {unggul}.")
    return "\n".join(baris)


@tool
def tool_produk_terlaris_cabang(tempat: str = "", bulan: str = "", top: int = 5) -> str:
    """
    [Fitur 3 - Top Product per Tempat] Menampilkan daftar menu terlaris berdasarkan jumlah paket terjual.
    """
    tp = cari_tempat(str(tempat or "").lower()) if tempat else None
    bln = cari_bulan(str(bulan or "").lower())
    jumlah_top = max(1, min(int(top or 5), 15))

    try:
        t = produk_terlaris(_CTX.df, tempat=tp, top=jumlah_top, bulan=bln)
    except KeyError as e:
        return str(e.args[0])

    ket_tempat = f" di Stand {tp}" if tp else " di seluruh cabang (SP & Batu Aji)"
    ket_bulan = f" bulan {bln} 2026" if bln else " periode Agustus–September 2026"
    baris = [f"Top {len(t)} menu terlaris{ket_tempat}{ket_bulan}:\n"]
    for idx, (nama_prod, r) in enumerate(t.iterrows(), start=1):
        baris.append(f"{idx}. {nama_prod} — {int(round(r['paket']))} paket terjual (omzet {rp(r['omzet'])})")

    return "\n".join(baris)


@tool
def tool_produk_dibeli_bersama_menu(nama_produk: str) -> str:
    """
    [Fitur 4 - Pasangan Produk] Menampilkan menu lain yang paling sering dibeli bersama
    satu produk tertentu dalam transaksi yang sama.
    """
    query = str(nama_produk or "").strip()
    cocok = [p for p in _CTX.produk_list if p.lower() == query.lower()] or [
        p for p in _CTX.produk_list if query.lower() in p.lower()
    ]
    if not cocok:
        return f"Menu '{query}' tidak ditemukan dalam riwayat transaksi Dapoyumya."

    produk_target = cocok[0]
    hasil = produk_dibeli_bersama(_CTX.df, produk_target, top=5, graf=_CTX.graf)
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
    [Fitur 5 - Sales Demand Prediction] Memprediksi jumlah paket per menu dan
    estimasi omzet untuk satu hari jual di cabang 'SP' atau 'Batu Aji' pada tanggal tertentu.
    """
    tp = cari_tempat(str(tempat or "").lower())
    if not tp:
        return "Cabang tidak dikenali. Pilih antara Stand SP atau Stand Batu Aji."

    tgl, _ = _parse_tanggal_fleksibel(tanggal)
    if tgl is None:
        return "Tanggal prediksi tidak valid. Gunakan format seperti '2026-10-03' atau '3 Oktober 2026'."

    if isinstance(tgl, datetime.datetime):
        tgl = tgl.date()

    batas_min = _batas_min_prediksi()
    if tgl < batas_min:
        return (
            f"Tanggal {tgl.isoformat()} tidak dapat diprediksi karena berada sebelum akhir periode data historis. "
            f"Data aktual Dapoyumya tersedia untuk {_CTX.df.tanggal.min()} s.d. {_CTX.df.tanggal.max()} "
            f"(bisa dicek lewat riwayat penjualan), sedangkan prediksi permintaan hanya tersedia mulai {batas_min.isoformat()} ke atas."
        )

    with _LOCK_MODEL:
        model = _CTX.model
        r = ramal_permintaan(model, _CTX.df, tp, tgl, top=5)
        ev = _EVAL_ANN_CACHE or evaluasi_ann(_CTX.df, _CTX.graf)

    baris = [
        f"Prediksi permintaan penjualan Stand {r['tempat']} pada {r['tanggal']} ({r['jenis_hari']}, dengan asumsi stand buka):\n",
        f"• Perkiraan total terjual: sekitar {int(round(r['total_paket']))} paket",
        f"• Estimasi omzet harian: sekitar {rp(r['omzet'])}\n",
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
        "3. DILARANG KERAS menyebut istilah teknis seperti 'BFS', 'ANN', 'MAE', 'node', 'graf', 'level 2', atau 'epoch' kepada Owner.\n"
        "4. Jika Owner menanyakan perbandingan omzet Agustus dan September 2026, panggil tool_perbandingan_omzet_bulanan.\n"
        "5. Jika Owner membandingkan Stand SP dan Stand Batu Aji, panggil tool_bandingkan_penjualan_cabang.\n"
        "6. Jika Owner meminta prediksi penjualan cabang pada tanggal tertentu tetapi belum menyebut cabang atau tanggalnya, minta melengkapi dengan ramah.\n"
        "7. Setiap kali menjawab prediksi permintaan cabang, WAJIB sertakan angka galat rata-rata pada data uji dibanding rata-rata historis serta catatan bahwa data baru sekitar 2 bulan."
        "8. SINKRONISASI TAB & KONTEKS FORM AKTIF: Perhatikan blok [Fokus tab aktif] dan [Konteks hasil form] di awal pesan. Jika Owner menyebut 'tanggal yang sedang dibuka', 'hasil prediksi ini', atau 'cabang yang aku pilih', WAJIB gunakan tanggal, bulan, atau cabang pada [Konteks hasil form] sebagai acuan utama."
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
    builder.add_conditional_edges("agent_sales", tools_condition, {"tools": "tools_sales", END: END})
    builder.add_edge("tools_sales", "agent_sales")
    return builder.compile()


GRAPH_SALES = _bangun_graph_sales()


def _fallback_lokal_sales(p_norm: str) -> str:
    tempat = cari_tempat(p_norm)
    tgl, ada_tgl = _parse_tanggal_fleksibel(p_norm)
    bulan = cari_bulan(p_norm)

    if ada_tgl and tgl is None:
        return "Tanggal tidak valid. Gunakan format seperti '2026-09-20' atau '20 September 2026'."
    if any(k in p_norm for k in ["prediksi", "ramal", "forecast", "estimasi"]):
        if tempat and tgl:
            return tool_prediksi_permintaan_cabang.invoke({"tempat": tempat, "tanggal": str(tgl)})
        return "Sebutkan cabang (Stand SP atau Stand Batu Aji) dan tanggal yang ingin diprediksi, misalnya: 'Prediksi penjualan SP 2026-10-03'."
    if any(k in p_norm for k in ["dibeli bersama", "sering dibeli"]):
        for prod in _CTX.produk_list:
            if prod.lower() in p_norm:
                return tool_produk_dibeli_bersama_menu.invoke({"nama_produk": prod})
        return "Sebutkan nama menu yang ingin dicek pasangan pembeliannya."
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

def _ringkas_riwayat_sales(teks: str) -> str:
    baris = [b.strip() for b in str(teks or "").splitlines() if b.strip() and not b.strip().startswith("|")]
    return " ".join(baris)[:320]

def proses_agent_sales(pesan: str, p_norm: str, riwayat: Optional[List[dict]] = None) -> dict:
    """Entry point chat Agent Sales berbasis LangChain + LangGraph."""
    riwayat = riwayat or []
    try:
        messages = []
        for item in riwayat[-2:]:
            if item.get("pertanyaan"):
                messages.append(HumanMessage(content=str(item["pertanyaan"])[:250]))
            if item.get("jawaban"):
                messages.append(AIMessage(content=_ringkas_riwayat_sales(item["jawaban"])))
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


# =====================================================================
# ADAPTOR TERSTRUKTUR — HALAMAN AGENT PENJUALAN (/api/sales/*)
# =====================================================================
def ambil_overview_sales(bulan: Optional[str] = None) -> Dict[str, Any]:
    """Ringkasan perbandingan cabang, tren bulanan, validasi omzet rekap_keuangan, & daftar tanggal."""
    bln = cari_bulan(str(bulan or "").lower()) if bulan else None
    df = _CTX.df
    df_f = df if not bln else df[df.bulan.astype(str).str.lower() == bln.lower()]

    comp_df = bandingkan_tempat(df, bln) if not df_f.empty else bandingkan_tempat(df, None)
    cabang_list = []
    for lok, r in comp_df.iterrows():
        cabang_list.append({
            "tempat": lok,
            "omzet": round(float(r.omzet)),
            "paket": int(round(float(r.paket))),
            "transaksi": int(r.transaksi),
            "hari_jual": int(r.hari_jual),
            "omzet_per_hari": round(float(r.omzet_per_hari_jual)),
            "rata2_transaksi": round(float(r.rata2_per_transaksi)),
        })
    cabang_list.sort(key=lambda x: -x["omzet"])

    bulanan_df = df.groupby("bulan", sort=False).agg(
        omzet=("total", "sum"),
        paket=("jumlah", "sum"),
        transaksi=("id_transaksi", "nunique"),
        hari_jual=("tanggal", "nunique"),
    )
    urutan_bln = [b for b in ["Agustus", "September"] if b in bulanan_df.index]
    bulanan_list = []
    for b in urutan_bln:
        r = bulanan_df.loc[b]
        hj = max(1, int(r.hari_jual))
        bulanan_list.append({
            "bulan": b,
            "omzet": round(float(r.omzet)),
            "paket": int(round(float(r.paket))),
            "transaksi": int(r.transaksi),
            "hari_jual": int(r.hari_jual),
            "omzet_per_hari": round(float(r.omzet) / hj),
        })

    # Daftar tanggal harian (terbaru dulu) untuk tab Riwayat Penjualan BFS
    harian_df = (
        df.groupby("tanggal")
        .agg(
            omzet=("total", "sum"),
            paket=("jumlah", "sum"),
            transaksi=("id_transaksi", "nunique"),
            bulan=("bulan", "first"),
        )
        .reset_index()
        .sort_values("tanggal", ascending=False)
    )
    daftar_tanggal = [
        {
            "tanggal": str(r.tanggal),
            "bulan": str(r.bulan),
            "omzet": round(float(r.omzet)),
            "paket": int(round(float(r.paket))),
            "transaksi": int(r.transaksi),
        }
        for r in harian_df.itertuples()
    ]

    validasi = validasi_omzet(df, _CTX.rekap_omzet)
    unggul = cabang_list[0]["tempat"] if cabang_list else "-"

    return {
        "status": "ok",
        "engine": "BFS + ANN",
        "bulan_filter": bln or "",
        "summary": {
            "total_omzet": round(float(df_f.total.sum())),
            "total_paket": int(round(float(df_f.jumlah.sum()))),
            "total_transaksi": int(df_f.id_transaksi.nunique()),
            "hari_buka": int(df_f.tanggal.nunique()),
            "cabang_unggul": unggul,
            "rentang_min": str(df.tanggal.min()),
            "rentang_max": str(df.tanggal.max()),
            "min_prediksi": str(_batas_min_prediksi()),
            "validasi_semua_cocok": bool(validasi and all(v["valid"] for v in validasi)),
        },
        "cabang": cabang_list,
        "bulanan": bulanan_list,
        "validasi_omzet": validasi,
        "daftar_tanggal": daftar_tanggal,
        "produk_list": _CTX.produk_list,
    }


def ambil_riwayat_sales(
    tanggal: Optional[str] = None,
    produk_bersama: Optional[str] = None,
) -> Dict[str, Any]:
    """Penelusuran riwayat satu tanggal (BFS) + pasangan produk 1 keranjang (BFS 2-level)."""
    tgl_target = str(tanggal or "").strip()
    if not tgl_target:
        tgl_target = str(_CTX.df.tanggal.max())

    try:
        riwayat = telusuri_riwayat(_CTX.df, tgl_target, graf=_CTX.graf)
    except KeyError:
        return {
            "status": "error",
            "message": f"Tidak ada transaksi pada tanggal {tgl_target}.",
        }

    pasangan = []
    produk_dipilih = str(produk_bersama or "").strip()
    if not produk_dipilih and riwayat["rincian_produk"]:
        produk_dipilih = riwayat["rincian_produk"][0]["produk"]

    if produk_dipilih and produk_dipilih in _CTX.produk_list:
        raw_pair = produk_dibeli_bersama(_CTX.df, produk_dipilih, top=6, graf=_CTX.graf)
        pasangan = [{"produk": k, "transaksi_bersama": int(v)} for k, v in raw_pair.items()]

    return {
        "status": "ok",
        "engine": "BFS + ANN",
        "data": riwayat,
        "pasangan_produk": {
            "produk_acuan": produk_dipilih,
            "items": pasangan,
        },
    }


def ambil_top_produk_sales(
    tempat: Optional[str] = None,
    bulan: Optional[str] = None,
    top: int = 10,
) -> Dict[str, Any]:
    """Menampilkan ranking produk terlaris per cabang dan/atau bulan."""
    tp = cari_tempat(str(tempat or "").lower()) if tempat else None
    bln = cari_bulan(str(bulan or "").lower()) if bulan else None
    batas = max(1, min(int(top or 10), 40))

    try:
        t = produk_terlaris(_CTX.df, tempat=tp, top=batas, bulan=bln)
    except KeyError as e:
        return {"status": "error", "message": str(e.args[0])}

    df_scope = _CTX.df
    if tp:
        df_scope = df_scope[df_scope.tempat.str.lower() == tp.lower()]
    if bln:
        df_scope = df_scope[df_scope.bulan.astype(str).str.lower() == bln.lower()]

    total_paket_scope = max(1.0, float(df_scope.jumlah.sum()))
    total_omzet_scope = float(df_scope.total.sum())

    items = []
    for rank, (nama_prod, r) in enumerate(t.iterrows(), start=1):
        pkt = int(round(float(r.paket)))
        omz = round(float(r.omzet))
        items.append({
            "peringkat": rank,
            "produk": nama_prod,
            "paket": pkt,
            "omzet": omz,
            "transaksi": int(r.transaksi),
            "kontribusi_pct": round((pkt / total_paket_scope) * 100.0, 1),
        })

    return {
        "status": "ok",
        "engine": "BFS + ANN",
        "filter": {"tempat": tp or "", "bulan": bln or "", "top": batas},
        "total_paket_scope": int(round(total_paket_scope)),
        "total_omzet_scope": round(total_omzet_scope),
        "items": items,
    }


def proses_prediksi_sales(payload: Dict[str, Any]) -> Dict[str, Any]:
    """Menjalankan prediksi permintaan harian cabang menggunakan ANN (dilatih dari grid BFS)."""
    tp = cari_tempat(str(payload.get("tempat") or "SP").lower()) or "SP"
    tgl_str = str(payload.get("tanggal") or "").strip()
    top_n = max(1, min(int(payload.get("top") or 8), 20))
    batas_min = _batas_min_prediksi()

    if not tgl_str:
        tgl = batas_min
    else:
        tgl, _ = _parse_tanggal_fleksibel(tgl_str)
        if tgl is None:
            return {
                "status": "error",
                "message": "Format tanggal prediksi tidak valid. Gunakan format YYYY-MM-DD.",
            }

    if isinstance(tgl, datetime.datetime):
        tgl = tgl.date()

    if tgl < batas_min:
        return {
            "status": "error",
            "message": (
                f"Tanggal {tgl.isoformat()} tidak dapat diprediksi. "
                f"Data historis Dapoyumya mencakup {_CTX.df.tanggal.min()} s.d. {_CTX.df.tanggal.max()}, "
                f"sehingga prediksi permintaan hanya tersedia mulai {batas_min.isoformat()} ke atas."
            ),
        }

    with _LOCK_MODEL:
        model = _CTX.model
        pred = ramal_permintaan(model, _CTX.df, tp, tgl, top=top_n)
        ev = _EVAL_ANN_CACHE or evaluasi_ann(_CTX.df, _CTX.graf)

    # Bandingkan dengan rata-rata historis cabang pada jenis hari yang sama
    df_lok = _CTX.df[_CTX.df.tempat == tp].copy()
    is_weekend = tgl.weekday() >= 5
    df_lok["is_wknd"] = df_lok.tanggal.map(lambda d: d.weekday() >= 5)
    df_same_day = df_lok[df_lok["is_wknd"] == is_weekend]
    if df_same_day.empty:
        df_same_day = df_lok
    hari_hist = max(1, int(df_same_day.tanggal.nunique()))
    rata_hist_paket = float(df_same_day.jumlah.sum()) / hari_hist
    rata_hist_omzet = float(df_same_day.total.sum()) / hari_hist

    return {
        "status": "ok",
        "engine": "BFS + ANN",
        "data": {
            "tempat": pred["tempat"],
            "tanggal": pred["tanggal"],
            "jenis_hari": pred["jenis_hari"],
            "total_paket": round(pred["total_paket"], 1),
            "total_paket_bulat": int(round(pred["total_paket"])),
            "omzet": round(pred["omzet"]),
            "rata_historis_paket": round(rata_hist_paket, 1),
            "rata_historis_omzet": round(rata_hist_omzet),
            "top_detail": pred["top_detail"],
            "evaluasi": {
                "mae_ann": round(ev["MAE_ANN"], 2),
                "mae_historis": round(ev["MAE_rata2_historis"], 2),
                "n_latih": ev["n_latih"],
                "n_uji": ev["n_uji"],
            },
        },
    }