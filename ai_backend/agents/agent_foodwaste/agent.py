import re
from typing import Any, Dict, List, Optional

from langchain_core.messages import AIMessage, HumanMessage, SystemMessage
from langchain_core.tools import tool
from langchain_groq import ChatGroq
from langgraph.graph import END, START, MessagesState, StateGraph
from langgraph.prebuilt import ToolNode, tools_condition

from ai_backend.agents.agent_foodwaste.core.fuzzy_logic import label_risiko
from ai_backend.agents.agent_foodwaste.core.waste_analyzer import WasteAgent, rp
from ai_backend.config_api import GROQ_API_KEY, GROQ_MODEL, TIMEOUT_DETIK
from ai_backend.data_loader import muat_bahan_baku, muat_hpp_produk, muat_komposisi_produk
from ai_backend.prompts import bersihkan_format_jawaban, susun_prompt_agent


def _inisialisasi_waste_agent() -> WasteAgent:
    try:
        return WasteAgent({
            "bahan": muat_bahan_baku(),
            "hpp": muat_hpp_produk(),
            "komp": muat_komposisi_produk(),
        })
    except Exception:
        return WasteAgent(None)


_WASTE_AGENT = _inisialisasi_waste_agent()


def _ekstrak_tanya_asli_waste(pesan: str) -> str:
    if "Pertanyaan Owner:" in pesan:
        return pesan.split("Pertanyaan Owner:", 1)[1].strip()
    return pesan.strip()


def _ekstrak_konteks_form_waste(pesan: str) -> str:
    m = re.search(r"\[konteks hasil form[^\]]*:\s*(.+?)\]", str(pesan or ""), flags=re.IGNORECASE)
    return m.group(1).strip() if m else ""


def _ringkas_riwayat_waste(teks: str) -> str:
    baris = [b.strip() for b in str(teks or "").splitlines() if b.strip() and not b.strip().startswith("|")]
    return " ".join(baris)[:320]


# =====================================================================
# 3 LANGCHAIN TOOLS (Ingredient Waste, Product Waste, Waste Reduction)
# =====================================================================
@tool
def tool_hitung_kerugian_food_waste(pertanyaan_lengkap: str) -> str:
    """
    [Fitur a & b - Ingredient & Product Waste Check] Menghitung estimasi kerugian biaya
    (dari Data_Bahan_Baku atau Data_HPP) dan tingkat keparahan kerugian apabila
    bahan baku (gram, kg, ml, liter, pack, pcs) atau produk jadi (paket, pcs) terbuang/basi/rusak.
    """
    return _WASTE_AGENT.ask(pertanyaan_lengkap)


@tool
def tool_rekomendasi_pengurangan_food_waste(fokus: str = "") -> str:
    """
    [Fitur c - Waste Reduction Recommendation] Memberikan 5 rekomendasi strategis
    pengurangan food waste. Kosongkan 'fokus' untuk seluruh usaha,
    atau isi nama bahan/produk tertentu (mis. 'daging ayam' atau 'Dimsum Mentai Original').
    """
    if fokus and fokus.strip():
        return _WASTE_AGENT.ask(f"Bagaimana cara mengurangi waste {fokus.strip()}?")
    return _WASTE_AGENT.recommend()


@tool
def tool_peringkat_risiko_food_waste(top_n: int = 5) -> str:
    """
    [Ringkasan Peringkat Risiko Bahan & Produk] Menampilkan daftar bahan baku dan varian
    menu dengan skor risiko food waste tertinggi.
    """
    n = max(1, min(int(top_n or 5), 10))
    rb = _WASTE_AGENT.risk_bahan.head(n)
    rp_df = _WASTE_AGENT.risk_produk.head(n)

    baris = [f"Top {n} bahan baku dengan risiko kerugian food waste tertinggi:\n"]
    for idx, r in enumerate(rb.itertuples(), start=1):
        baris.append(
            f"{idx}. {r.nama_bahan} — skor risiko {r.risk:.0f}/100 ({label_risiko(float(r.risk))}), "
            f"porsi biaya {r.share:.1f}%, harga satuan {rp(r.harga_per_satuan_pakai)}/{r.unit_pakai}"
        )

    baris.append(f"\nTop {n} varian menu dengan risiko kerugian tertinggi jika terbuang:")
    for idx, r in enumerate(rp_df.itertuples(), start=1):
        pk = f" Paket {r.paket_produk}" if str(r.paket_produk).strip() != "-" else ""
        baris.append(
            f"{idx}. {r.nama_produk}{pk} ({int(r.isi_produk)} pcs) — skor risiko {r.risk:.0f}/100 ({label_risiko(float(r.risk))}), "
            f"rugi {rp(r.total_hpp_aktual)}/paket terbuang (terjual {int(r.terjual_total)} paket)"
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
        "- Menghitung estimasi kerugian bahan baku yang terbuang berdasarkan harga bahan baku aktual (Ingredient Waste Check).\n"
        "- Menghitung estimasi kerugian produk Dimsum dan Mentai yang terbuang berdasarkan HPP aktual (Product Waste Check).\n"
        "- Memberikan rekomendasi pengurangan food waste baik secara menyeluruh maupun khusus bahan/menu tertentu (Waste Reduction Recommendation)."
    ),
    instruksi_khusus=(
        "1. Untuk perhitungan angka baru (ada jumlah & satuan seperti gram/kg/ml/paket/pcs), SELALU panggil tool_hitung_kerugian_food_waste. DILARANG mengarang harga bahan atau HPP.\n"
        "2. DILARANG KERAS menyebut istilah teknis seperti 'Fuzzy Logic', 'Sugeno', 'derajat keanggotaan', 'trapesium', 'data_bahanbaku', atau 'hpp_produk_aktual' kepada Owner.\n"
        "3. Jika Owner bertanya penjelasan hasil atau menyanggah/klarifikasi angka yang sedang tampil di form (misal 'bukannya ruginya 250.000 ya?', 'kenapa masuk tingkat kerugian tersebut?', 'skornya maksudnya apa?', 'komponen HPP mana yang paling besar?'), JANGAN panggil tool_hitung_kerugian_food_waste — jawab LANGSUNG dan luruskan dengan sopan menggunakan angka persis dari [Konteks hasil form] (median HPP paket sekitar Rp17.096; skor <35 Kecil, 35–65 Sedang, >65 Besar).\n"
        "4. Jika Owner bertanya cara mengurangi food waste (umum maupun untuk bahan/menu tertentu), panggil tool_rekomendasi_pengurangan_food_waste.\n"
        "5. Jika Owner menanyakan daftar bahan/menu paling berisiko, panggil tool_peringkat_risiko_food_waste."
    ),
)


def _bangun_graph_waste():
    llm = ChatGroq(
        api_key=GROQ_API_KEY.strip(),
        model=GROQ_MODEL,
        temperature=0.2,
        timeout=TIMEOUT_DETIK,
        max_retries=1,
    ).bind_tools(TOOLS_WASTE)

    def node_agent(state: MessagesState):
        pesan_sistem = [SystemMessage(content=SYSTEM_PROMPT_WASTE)]
        respons = llm.invoke(pesan_sistem + state["messages"])
        return {"messages": [respons]}

    builder = StateGraph(MessagesState)
    builder.add_node("agent_waste", node_agent)
    builder.add_node("tools_waste", ToolNode(TOOLS_WASTE))

    builder.add_edge(START, "agent_waste")
    builder.add_conditional_edges("agent_waste", tools_condition, {"tools": "tools_waste", END: END})
    builder.add_edge("tools_waste", "agent_waste")
    return builder.compile()


GRAPH_WASTE = _bangun_graph_waste()


def proses_agent_foodwaste(pesan: str, p_norm: str, riwayat: Optional[List[dict]] = None) -> dict:
    """Entry point chat Agent Food Waste berbasis LangChain + LangGraph."""
    riwayat = riwayat or []
    try:
        messages = []
        for item in riwayat[-3:]:
            if item.get("pertanyaan"):
                messages.append(HumanMessage(content=str(item["pertanyaan"])[:220]))
            if item.get("jawaban"):
                messages.append(AIMessage(content=_ringkas_riwayat_waste(item["jawaban"])))
        messages.append(HumanMessage(content=pesan))

        hasil_graph = GRAPH_WASTE.invoke({"messages": messages})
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
        print(f"[LangGraph Waste Fallback] Gagal memanggil LLM Groq ({e})")
        tanya_asli = _ekstrak_tanya_asli_waste(pesan)
        konteks_form = _ekstrak_konteks_form_waste(pesan)

        if any(k in p_norm for k in ["berisiko", "risiko tinggi", "risiko tertinggi", "peringkat risiko", "paling berisiko"]):
            return {
                "jawaban": bersihkan_format_jawaban(tool_peringkat_risiko_food_waste.invoke({"top_n": 5})),
                "saran_lanjutan": [],
            }

        # Hanya jelaskan skor jika memang menanyakan skor/tingkat kerugian
        if any(k in p_norm for k in ["skor", "tingkat kerugian", "fuzzy", "sugeno", "kategori kecil", "kategori sedang", "kategori besar"]):
            return {
                "jawaban": (
                    f"Skor 0–100 tersebut menunjukkan seberapa berat dampak kerugian dibanding biaya produksi standar satu paket "
                    f"(median HPP sekitar {rp(_WASTE_AGENT.S)}). Jika skor di bawah 35 masuk kategori Kecil, 35–65 masuk Sedang, "
                    f"dan di atas 65 masuk Besar karena nilainya sudah setara beberapa paket produksi sekaligus."
                ),
                "saran_lanjutan": [],
            }

        # Jika menanyakan alasan nominal / menyanggah angka dari hasil form aktif
        if konteks_form and any(k in p_norm for k in ["kenapa", "bukan", "bukannya", "segitu", "dari mana", "hitungannya", "rincian"]):
            return {
                "jawaban": (
                    f"Nominal kerugian tersebut dihitung langsung dari harga bahan baku / HPP aktual Dapoyumya sesuai rincian di form: "
                    f"{konteks_form}. Jadi hasilnya bukan dibulatkan, melainkan penjumlahan persis dari masing-masing item yang kamu masukkan."
                ),
                "saran_lanjutan": [],
            }

        hasil_lokal = _WASTE_AGENT.ask(tanya_asli)
        if hasil_lokal.startswith("Saya agent pengecekan food waste") and konteks_form:
            return {
                "jawaban": (
                    f"Berdasarkan hasil perhitungan aktual di sebelah kiri, datanya adalah: {konteks_form}."
                ),
                "saran_lanjutan": [],
            }
        return {"jawaban": bersihkan_format_jawaban(hasil_lokal), "saran_lanjutan": []}
    
# =====================================================================
# ADAPTOR TERSTRUKTUR — HALAMAN AGENT FOOD WASTE (/api/foodwaste/*)
# =====================================================================
def ambil_overview_foodwaste() -> Dict[str, Any]:
    return _WASTE_AGENT.ambil_overview_ui()


def proses_cek_bahan_foodwaste(payload: Dict[str, Any]) -> Dict[str, Any]:
    items = payload.get("items")
    if isinstance(items, list) and items:
        return _WASTE_AGENT.cek_waste_bahan_ui(items)
    return _WASTE_AGENT.cek_waste_bahan_ui([payload])


def proses_cek_produk_foodwaste(payload: Dict[str, Any]) -> Dict[str, Any]:
    return _WASTE_AGENT.cek_waste_produk_ui(
        id_produk=str(payload.get("id_produk") or ""),
        jumlah=payload.get("jumlah", 1),
        satuan=str(payload.get("satuan") or "paket"),
    )


def ambil_rekomendasi_foodwaste(
    focus_type: Optional[str] = None,
    focus_value: Optional[str] = None,
) -> Dict[str, Any]:
    return _WASTE_AGENT.ambil_rekomendasi_ui(focus_type=focus_type, focus_value=focus_value)