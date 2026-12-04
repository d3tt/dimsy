import json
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
from ai_backend.prompts import bersihkan_format_jawaban, susun_prompt_agent

DIR_STOK = os.path.dirname(os.path.abspath(__file__))
DIR_CORE = os.path.join(DIR_STOK, "core")
if DIR_CORE not in sys.path:
    sys.path.insert(0, DIR_CORE)

import inventory_core as _inv

_LOCK_ALOKASI = threading.Lock()


def _precompute_alokasi_normal():
    t0 = time.perf_counter()
    print("[Agent Stok] Menyiapkan simulasi alokasi standar SP & Batu Aji...")
    with _LOCK_ALOKASI:
        _inv.alokasi_stand_json(None, 1.0)
    print(f"[Agent Stok] Simulasi alokasi standar siap dalam {time.perf_counter() - t0:.2f} detik.")


threading.Thread(target=_precompute_alokasi_normal, daemon=True).start()


def _format_angka(val) -> str:
    return f"{int(round(float(val))):,}".replace(",", ".")


def _cek_stand_asing(teks: str) -> Optional[str]:
    """Mendeteksi jika user meminta alokasi ke cabang selain SP atau Batu Aji (misal Stand Nagoya)."""
    m = re.search(r"\b(?:stand|cabang|outlet)\s+([a-z0-9\s]{2,25})", teks.lower())
    if not m:
        return None
    kandidat = m.group(1).strip()
    kandidat = re.split(r"\b(?:dan|atau|berapa|untuk|hari|besok|sebanyak|sekitar|\d+)\b", kandidat)[0].strip()
    if not kandidat:
        return None
    if kandidat in ("sp", "batu aji", "sp dan batu aji", "batu aji dan sp"):
        return None
    return kandidat.title()


@tool
def tool_cek_status_stok(hanya_bermasalah: bool = True) -> str:
    """Mengecek status stok bahan baku di gudang Dapoyumya (Kritis di bawah minimum, Waspada di bawah 1,5x minimum, atau Aman)."""
    raw = _inv.status_stok_json(hanya_bermasalah=hanya_bermasalah)
    data = json.loads(raw)
    daftar = data.get("bahan", [])
    tgl = data.get("tanggal_stok", "-")
    total_bhn = data.get("jumlah_bahan", 30)

    kritis = [b for b in daftar if b["status"] == "Kritis"]
    waspada = [b for b in daftar if b["status"] == "Waspada"]
    aman = [b for b in daftar if b["status"] == "Aman"]

    baris = [f"Status stok gudang Dapoyumya per {tgl} (dari total {total_bhn} bahan baku):\n"]

    if kritis:
        baris.append(f"Bahan Status Kritis — di bawah stok minimum ({len(kritis)} bahan):")
        for b in kritis:
            baris.append(
                f"• {b['bahan']}: sisa {_format_angka(b['stok'])} {b['satuan']} "
                f"(minimum {_format_angka(b['minimum'])} {b['satuan']})"
            )
        baris.append("")

    if waspada:
        baris.append(f"Bahan Status Waspada — mendekati batas minimum ({len(waspada)} bahan):")
        for b in waspada:
            baris.append(
                f"• {b['bahan']}: sisa {_format_angka(b['stok'])} {b['satuan']} "
                f"(minimum {_format_angka(b['minimum'])} {b['satuan']})"
            )
        baris.append("")

    if not hanya_bermasalah and aman:
        baris.append(f"Bahan Status Aman ({len(aman)} bahan):")
        for b in aman:
            baris.append(
                f"• {b['bahan']}: sisa {_format_angka(b['stok'])} {b['satuan']} "
                f"(minimum {_format_angka(b['minimum'])} {b['satuan']})"
            )

    return "\n".join(baris).strip()


@tool
def tool_penelusuran_dampak_bahan(nama_bahan: str) -> str:
    """Menelusuri menu dan varian produk apa saja yang terdampak apabila suatu bahan baku habis atau menipis."""
    query_bersih = str(nama_bahan or "").strip()
    raw = _inv.dampak_bahan_json(query_bersih)

    if raw.startswith("Bahan '"):
        tokens = [t for t in re.findall(r"[a-z0-9]+", query_bersih.lower()) if t]
        if tokens:
            kandidat = [
                nama for nama in _inv.NAMA_BAHAN.values()
                if all(tok in nama.lower() for tok in tokens)
            ]
            if kandidat:
                raw = _inv.dampak_bahan_json(kandidat[0])

    if not raw.startswith("{"):
        return raw

    data = json.loads(raw)
    baris = []
    for item in data.get("hasil", []):
        baris.append(
            f"Dampak jika {item['bahan']} habis (status saat ini: {item['status']}):\n"
            f"Memengaruhi {item['jumlah_varian_terdampak']} dari {item['dari_total_varian']} varian produk:\n"
        )
        for menu_nama, daftar_var in item.get("menu_terdampak", {}).items():
            baris.append(f"• {menu_nama} ({', '.join(daftar_var)})")
        baris.append("")

    return "\n".join(baris).strip()


@tool
def tool_optimasi_alokasi_stand(pool_pcs: Optional[int] = None, faktor_ramai: float = 1.0) -> str:
    """
    Menghitung rekomendasi pembagian jumlah paket tiap menu ke cabang Stand SP dan Stand Batu Aji
    sekaligus mengecek kecukupan stok bahan baku.
    pool_pcs: jumlah produksi dalam pcs (50-3000; kosongkan untuk kapasitas standar dapur 461 pcs).
    faktor_ramai: tingkat keramaian (0.3-3.0; 1.0 = normal, 1.5 = ramai).
    """
    with _LOCK_ALOKASI:
        raw = _inv.alokasi_stand_json(pool_pcs=pool_pcs, faktor_ramai=faktor_ramai, top=10)

    if not raw.startswith("{"):
        return raw

    data = json.loads(raw)
    baris = [
        f"Rekomendasi pembagian produksi {_format_angka(data['produksi_pcs'])} pcs "
        f"(terpakai {_format_angka(data['pcs_dipakai'])} pcs, faktor keramaian {data['faktor_ramai']}x):\n",
        f"• Total alokasi Stand SP: {data['total_paket_SP']} paket",
        f"• Total alokasi Stand Batu Aji: {data['total_paket_BatuAji']} paket",
        f"• Estimasi laba kotor harian: sekitar Rp{_format_angka(data['estimasi_laba_per_hari'])}",
        f"• Perkiraan permintaan terlayani: sekitar {data['persen_permintaan_terlayani']}%\n",
        "Rincian alokasi produk teratas:\n",
        "| No | Varian Menu | Stand SP | Stand Batu Aji |",
        "| --- | --- | --- | --- |",
    ]
    for idx, r in enumerate(data.get("rekomendasi", []), start=1):
        baris.append(f"| {idx} | {r['produk']} | {r['SP']} paket | {r['BatuAji']} paket |")

    sisa_kritis = [b for b in data.get("cek_stok_bahan", []) if b["status"] != "aman"]
    if sisa_kritis:
        baris.append("\nBahan baku yang sisanya turun di bawah minimum setelah produksi (perlu dibeli):\n")
        baris.append("| Bahan Baku | Terpakai | Sisa | Minimum |")
        baris.append("| --- | --- | --- | --- |")
        for b in sisa_kritis:
            baris.append(
                f"| {b['bahan']} | {_format_angka(b['dipakai'])} {b['satuan']} | "
                f"{_format_angka(b['sisa'])} {b['satuan']} | {_format_angka(b['minimum'])} {b['satuan']} |"
            )

    bahan_beli = data.get("bahan_perlu_dibeli", [])
    if bahan_beli:
        daftar_waspada = ", ".join(f"{b['bahan']} ({b['status']})" for b in bahan_beli)
        baris.append(f"\nBahan berstatus Kritis atau Waspada yang dipakai: {daftar_waspada}.")

    baris.append(
        f"\nCatatan: Rekomendasi ini merupakan estimasi berbasis data penjualan Agustus–September 2026 "
        f"dan posisi stok gudang per {data['tanggal_stok']}."
    )
    return "\n".join(baris)


@tool
def tool_di_luar_cakupan(topik: str = "") -> str:
    """Panggil alat ini jika pertanyaan meminta alokasi ke cabang selain SP dan Batu Aji, input tidak masuk akal, atau di luar cakupan stok dan alokasi."""
    data = json.loads(_inv.di_luar_cakupan_json(topik))
    return data["pesan"]


TOOLS_STOK = [
    tool_cek_status_stok,
    tool_penelusuran_dampak_bahan,
    tool_optimasi_alokasi_stand,
    tool_di_luar_cakupan,
]

SYSTEM_PROMPT_STOK = susun_prompt_agent(
    nama_agent="Manajemen Stok Bahan Baku & Alokasi Cabang",
    peran_agent=(
        "- Mengecek status stok bahan baku di gudang Dapoyumya (Kritis di bawah minimum, Waspada di bawah 1,5x minimum, atau Aman).\n"
        "- Menelusuri menu dan varian produk yang terdampak apabila suatu bahan baku habis atau menipis.\n"
        "- Menghitung rekomendasi pembagian alokasi paket produk ke cabang Stand SP dan Stand Batu Aji berdasarkan kapasitas produksi (pcs) dan perkiraan keramaian."
    ),
    instruksi_khusus=(
        "1. SELALU panggil tool yang sesuai sebelum menjawab. DILARANG mengarang angka alokasi, jumlah stok, atau kombinasi kemasan sendiri.\n"
        "2. Dapoyumya HANYA memiliki 2 cabang resmi: Stand SP dan Stand Batu Aji. Jika Owner menyebut nama stand/cabang lain (seperti Stand Nagoya atau lainnya), atau meminta menghitung jumlah bahan yang harus dibeli, WAJIB panggil tool_di_luar_cakupan lalu sampaikan penolakannya dengan ramah.\n"
        "3. Jika tool mengembalikan pesan penolakan (misalnya jumlah pcs di luar 50-3.000 atau bahan tidak ditemukan), sampaikan pesan tersebut apa adanya dan minta Owner memperbaiki masukannya tanpa menebak angka pengganti.\n"
        "4. Untuk pembagian produksi ke SP dan Batu Aji: kosongkan pool_pcs (None) jika Owner tidak menyebut angka produksi agar memakai kapasitas dapur standar 461 pcs; isi faktor_ramai=1.5 jika kondisi ramai, 0.8 jika sepi, atau 1.0 jika normal."
        "5. Saat menyampaikan rekomendasi pembagian produksi ke Stand SP dan Batu Aji, pertahankan format tabel Markdown (| No | Varian Menu | Stand SP | Stand Batu Aji |) dari hasil tool agar tampil rapi sebagai tabel di layar Owner."
    ),
)


def _bangun_graph_stok():
    llm = ChatGroq(
        api_key=GROQ_API_KEY.strip(),
        model=GROQ_MODEL,
        temperature=0.1,
        timeout=TIMEOUT_DETIK,
        max_retries=0,
    ).bind_tools(TOOLS_STOK)

    def node_agent(state: MessagesState):
        pesan_sistem = [SystemMessage(content=SYSTEM_PROMPT_STOK)]
        respons = llm.invoke(pesan_sistem + state["messages"])
        return {"messages": [respons]}

    builder = StateGraph(MessagesState)
    builder.add_node("agent_stok", node_agent)
    builder.add_node("tools_stok", ToolNode(TOOLS_STOK))

    builder.add_edge(START, "agent_stok")
    builder.add_conditional_edges(
        "agent_stok",
        tools_condition,
        {"tools": "tools_stok", END: END},
    )
    builder.add_edge("tools_stok", "agent_stok")
    return builder.compile()


GRAPH_STOK = _bangun_graph_stok()


def _fallback_lokal_stok(p_norm: str) -> str:
    stand_asing = _cek_stand_asing(p_norm)
    if stand_asing:
        return (
            f"Maaf, cabang Stand {stand_asing} tidak terdaftar di data operasional Dapoyumya. "
            f"Saat ini Dapoyumya hanya melayani alokasi untuk 2 cabang resmi, yaitu Stand SP dan Stand Batu Aji."
        )
    if any(k in p_norm for k in ["terdampak", "dampak", "habis", "dipakai oleh", "pakai bahan"]):
        for nama in _inv.NAMA_BAHAN.values():
            if nama.lower() in p_norm:
                return tool_penelusuran_dampak_bahan.invoke({"nama_bahan": nama})
        return tool_penelusuran_dampak_bahan.invoke({"nama_bahan": "Box Packaging Size M"})

    if any(k in p_norm for k in ["alokasi", "bagi", "pembagian", "batu aji", "stand sp", "produksi"]):
        m_pcs = re.search(r"(\d+)\s*pcs", p_norm)
        pool = int(m_pcs.group(1)) if m_pcs else None
        faktor = 1.5 if "ramai" in p_norm else (0.8 if "sepi" in p_norm else 1.0)
        return tool_optimasi_alokasi_stand.invoke({"pool_pcs": pool, "faktor_ramai": faktor})

    semua = any(k in p_norm for k in ["semua bahan", "seluruh bahan", "lengkap"])
    return tool_cek_status_stok.invoke({"hanya_bermasalah": not semua})


def proses_agent_inventory(pesan: str, p_norm: str, riwayat: Optional[List[dict]] = None) -> dict:
    """Entry point Agent Stok & Alokasi Cabang berbasis LangChain + LangGraph."""
    riwayat = riwayat or []

    stand_asing = _cek_stand_asing(pesan)
    if stand_asing:
        jawaban = (
            f"Maaf, cabang Stand {stand_asing} tidak terdaftar di data operasional Dapoyumya. "
            f"Saat ini Dapoyumya hanya memiliki 2 cabang resmi, yaitu Stand SP dan Stand Batu Aji.\n\n"
            f"Jika ingin menghitung pembagian produksi ke Stand SP dan Batu Aji, silakan sebutkan jumlah produksinya (antara 50 sampai 3.000 pcs)."
        )
        return {"jawaban": jawaban, "saran_lanjutan": []}

    try:
        messages = []
        for item in riwayat[-4:]:
            if item.get("pertanyaan"):
                messages.append(HumanMessage(content=item["pertanyaan"]))
            if item.get("jawaban"):
                messages.append(AIMessage(content=item["jawaban"]))
        messages.append(HumanMessage(content=pesan))

        hasil_graph = GRAPH_STOK.invoke({"messages": messages})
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
        print(f"[LangGraph Stok Fallback] Gagal memanggil LLM Groq ({e})")
        return {"jawaban": bersihkan_format_jawaban(_fallback_lokal_stok(p_norm)), "saran_lanjutan": []}