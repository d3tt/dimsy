import os
import sys
from typing import List, Optional

from langchain_core.messages import AIMessage, HumanMessage, SystemMessage
from langchain_core.tools import tool
from langchain_groq import ChatGroq
from langgraph.graph import END, START, MessagesState, StateGraph
from langgraph.prebuilt import ToolNode, tools_condition

from ai_backend.config_api import GROQ_API_KEY, GROQ_MODEL, TIMEOUT_DETIK
from ai_backend.data_loader import muat_bahan_baku, muat_hpp_produk, muat_komposisi_produk
from ai_backend.prompts import bersihkan_format_jawaban, susun_prompt_agent

DIR_WASTE = os.path.dirname(os.path.abspath(__file__))
DIR_CORE = os.path.join(DIR_WASTE, "core")
if DIR_CORE not in sys.path:
    sys.path.insert(0, DIR_CORE)

import foodwaste_core as _waste  # type: ignore


def _inisialisasi_waste_agent():
    try:
        return _waste.WasteAgent({
            "bahan": muat_bahan_baku(),
            "hpp": muat_hpp_produk(),
            "komp": muat_komposisi_produk(),
        })
    except Exception:
        return _waste.WasteAgent(None)


_WASTE_AGENT = _inisialisasi_waste_agent()


# =====================================================================
# 3 LANGCHAIN TOOLS (Kerugian Bahan Terbuang, Kerugian Produk Terbuang,
#                    Strategi & Risiko Food Waste)
# =====================================================================

@tool
def tool_hitung_kerugian_food_waste(pertanyaan_lengkap: str) -> str:
    """
    [Fitur 1 & 2 - Hitung Kerugian Bahan/Produk Terbuang] Menghitung estimasi kerugian biaya
    (berdasarkan harga bahan baku atau HPP aktual) dan tingkat keparahan kerugian apabila
    sejumlah bahan baku (gram, kg, ml, liter, pack, pcs) atau produk jadi (paket, pcs)
    terbuang, basi, atau rusak.
    """
    return _WASTE_AGENT.ask(pertanyaan_lengkap)


@tool
def tool_rekomendasi_pengurangan_food_waste() -> str:
    """
    [Fitur 3 - Analisis Risiko & Rekomendasi Pengurangan Food Waste] Menampilkan analisis
    bahan baku dan menu dengan tingkat risiko pemborosan tertinggi beserta 5 langkah strategis
    untuk mengurangi food waste di Dapoyumya.
    """
    return _WASTE_AGENT.recommend()


@tool
def tool_peringkat_risiko_food_waste(top_n: int = 5) -> str:
    """
    [Fitur Tambahan - Peringkat Risiko Bahan & Menu] Menampilkan daftar bahan baku dan varian
    menu dengan skor risiko kerugian food waste tertinggi berdasarkan porsi biaya dan HPP aktual.
    """
    n = max(1, min(int(top_n or 5), 10))
    rb = _WASTE_AGENT.risk_bahan.head(n)
    rp_df = _WASTE_AGENT.risk_produk.head(n)

    baris = [f"Top {n} bahan baku dengan risiko kerugian food waste tertinggi:\n"]
    for idx, r in enumerate(rb.itertuples(), start=1):
        baris.append(
            f"{idx}. {r.nama_bahan} — skor risiko {r.risk:.0f}/100 ({_waste.label(r.risk)}), "
            f"porsi biaya {r.share:.1f}%, harga satuan {_waste.rp(r.harga_per_satuan_pakai)}/{r.unit_pakai}"
        )

    baris.append(f"\nTop {n} varian menu dengan risiko kerugian tertinggi jika terbuang:")
    for idx, r in enumerate(rp_df.itertuples(), start=1):
        pk = f" Paket {r.paket_produk}" if str(r.paket_produk).strip() != "-" else ""
        baris.append(
            f"{idx}. {r.nama_produk}{pk} ({int(r.isi_produk)} pcs) — skor risiko {r.risk:.0f}/100 ({_waste.label(r.risk)}), "
            f"rugi {_waste.rp(r.total_hpp_aktual)}/paket terbuang (terjual {int(r.terjual_total)} paket)"
        )

    return "\n".join(baris)


TOOLS_WASTE = [
    tool_hitung_kerugian_food_waste,
    tool_rekomendasi_pengurangan_food_waste,
    tool_peringkat_risiko_food_waste,
]

SYSTEM_PROMPT_WASTE = susun_prompt_agent(
    nama_agent="Analisis Risiko & Pengendalian Food Waste",
    peran_agent=(
        "- Menghitung estimasi kerugian biaya produksi (HPP aktual) maupun harga bahan baku apabila terjadi pembuangan, kerusakan, atau bahan basi.\n"
        "- Menilai tingkat keparahan kerugian (Kecil, Sedang, atau Besar) dan mengidentifikasi bahan baku serta varian menu yang paling berisiko menimbulkan kerugian tinggi.\n"
        "- Memberikan rekomendasi strategis pengendalian food waste (takaran resep, FEFO, pencatatan harian, dan penyesuaian batch produksi)."
    ),
    instruksi_khusus=(
        "1. SELALU panggil tool yang sesuai sebelum menjawab. DILARANG mengarang harga bahan, HPP, atau persentase risiko.\n"
        "2. DILARANG KERAS menyebut istilah teknis seperti 'Fuzzy Logic', 'Sugeno', 'derajat keanggotaan', 'trapesium', 'data_bahanbaku', atau 'hpp_produk_aktual' kepada Owner. Sampaikan tingkat kerugian dan skor risiko dalam bahasa bisnis yang mudah dipahami.\n"
        "3. Jika Owner bertanya kerugian bahan atau produk yang terbuang/basi/rusak, panggil tool_hitung_kerugian_food_waste dengan meneruskan pertanyaan lengkap Owner (termasuk angka, satuan, nama bahan/menu, dan ukuran isi jika ada).\n"
        "4. Jika Owner bertanya cara mengurangi food waste atau pencegahan pemborosan, panggil tool_rekomendasi_pengurangan_food_waste.\n"
        "5. Jika Owner hanya bertanya bahan atau menu apa yang paling berisiko menimbulkan kerugian food waste, panggil tool_peringkat_risiko_food_waste."
    ),
)


def _bangun_graph_waste():
    llm = ChatGroq(
        api_key=GROQ_API_KEY.strip(),
        model=GROQ_MODEL,
        temperature=0.2,
        timeout=TIMEOUT_DETIK,
        max_retries=0,
    ).bind_tools(TOOLS_WASTE)

    def node_agent(state: MessagesState):
        pesan_sistem = [SystemMessage(content=SYSTEM_PROMPT_WASTE)]
        respons = llm.invoke(pesan_sistem + state["messages"])
        return {"messages": [respons]}

    builder = StateGraph(MessagesState)
    builder.add_node("agent_waste", node_agent)
    builder.add_node("tools_waste", ToolNode(TOOLS_WASTE))

    builder.add_edge(START, "agent_waste")
    builder.add_conditional_edges(
        "agent_waste",
        tools_condition,
        {"tools": "tools_waste", END: END},
    )
    builder.add_edge("tools_waste", "agent_waste")
    return builder.compile()


GRAPH_WASTE = _bangun_graph_waste()


def proses_agent_foodwaste(pesan: str, p_norm: str, riwayat: Optional[List[dict]] = None) -> dict:
    """Entry point Agent Food Waste (Eiric) berbasis LangChain + LangGraph."""
    riwayat = riwayat or []

    try:
        messages = []
        for item in riwayat[-4:]:
            if item.get("pertanyaan"):
                messages.append(HumanMessage(content=item["pertanyaan"]))
            if item.get("jawaban"):
                messages.append(AIMessage(content=item["jawaban"]))
        messages.append(HumanMessage(content=pesan))

        hasil_graph = GRAPH_WASTE.invoke({"messages": messages})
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
        print(f"[LangGraph Waste Fallback] Gagal memanggil LLM Groq ({e})")
        return {"jawaban": bersihkan_format_jawaban(_WASTE_AGENT.ask(pesan)), "saran_lanjutan": []}