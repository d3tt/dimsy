import re
from typing import Any, Dict, List, Optional, TypedDict

from langchain_core.messages import AIMessage, HumanMessage, SystemMessage
from langchain_core.tools import tool
from langchain_groq import ChatGroq
from langgraph.graph import END, START, MessagesState, StateGraph
from langgraph.prebuilt import ToolNode, tools_condition

from ai_backend.agents.agent_sentiment.core.sentiment_analytics import (
    analisis_aspek,
    analisis_kanal,
    analisis_kategori,
    analisis_produk,
    buat_rekomendasi_lengkap,
    daftar_produk_ui,
    daftar_ulasan_ui,
    muat_dataset_gabungan,
    ringkasan_sentimen,
)
from ai_backend.agents.agent_sentiment.core.tfidf_naive_bayes import SentimentNBModel
from ai_backend.config_api import GROQ_API_KEY, GROQ_MODEL, TIMEOUT_DETIK
from ai_backend.data_loader import (
    muat_data_produk,
    muat_ulasan_pelanggan,
    simpan_ulasan_sentimen_db,
)
from ai_backend.prompts import bersihkan_format_jawaban, susun_prompt_agent

BATAS_KEYAKINAN_RENDAH = 0.5


class SentimentWorkflowState(TypedDict, total=False):
    teks_ulasan: str
    id_produk: str
    nama_pelanggan: Optional[str]
    tempat_pembelian: Optional[str]
    rating: Optional[int]
    simpan_ke_db: bool

    info_produk: dict
    pesan_error: Optional[str]
    teks_bersih: str
    sentimen_prediksi: str
    skor_keyakinan: float
    probabilitas: dict
    id_ulasan: Optional[str]
    ringkasan: dict

    data_produk: list
    data_kategori: list
    data_kanal: list
    data_aspek: list

    rekomendasi: list
    output: str


def _inisialisasi_model_nb() -> SentimentNBModel:
    model_nb = SentimentNBModel(stem=False, ngram=(1, 1), alpha=0.5, fit_prior=False)
    try:
        df_ulasan = muat_ulasan_pelanggan()
        df_produk = muat_data_produk()
        ok = model_nb.latih(df_ulasan, df_produk)
        print(
            f"[Agent Sentimen] Model TF-IDF + Naive Bayes {'siap' if ok else 'belum siap'} "
            f"| Ulasan: {len(df_ulasan)} | Template latih: {model_nb.n_template_latih}"
        )
    except Exception as e:
        print(f"[Agent Sentimen] Gagal inisialisasi model ({e})")
    return model_nb


_MODEL_NB = _inisialisasi_model_nb()


def _cari_produk_mysql(id_produk: str) -> dict:
    df_prod = muat_data_produk()
    sub = df_prod[df_prod["id_produk"].astype(str).str.strip() == id_produk]
    if sub.empty:
        return {"ditemukan": False}
    r = sub.iloc[0]
    return {
        "ditemukan": True,
        "id_produk": str(r["id_produk"]).strip(),
        "nama_produk": str(r["nama_produk"]).strip(),
        "kategori_produk": str(r["kategori_produk"]).strip(),
        "paket_produk": str(r.get("paket_produk", "-")).strip(),
        "isi_produk": int(r["isi_produk"]),
    }


def buat_workflow_sentimen(model_nb: SentimentNBModel):
    """Workflow 8-node LangGraph Nabila (MySQL 'dimsy' + TF-IDF + Multinomial Naive Bayes)."""

    def input_node(state: SentimentWorkflowState):
        id_produk = str(state.get("id_produk") or "").strip()
        return {
            "teks_ulasan": str(state.get("teks_ulasan") or "").strip(),
            "id_produk": id_produk,
            "info_produk": _cari_produk_mysql(id_produk),
        }

    def validation_node(state: SentimentWorkflowState):
        teks = state["teks_ulasan"]
        rating = state.get("rating")
        if not teks:
            return {"pesan_error": "Teks ulasan kosong."}
        if not re.search(r"[A-Za-z]", teks):
            return {"pesan_error": "Teks ulasan tidak mengandung huruf."}
        if len(teks.split()) < 3:
            return {"pesan_error": "Teks ulasan terlalu pendek (minimal 3 kata)."}
        if len(teks) > 500:
            return {"pesan_error": "Teks ulasan terlalu panjang (maksimal 500 karakter)."}
        if not state["info_produk"].get("ditemukan"):
            return {"pesan_error": "Produk tidak ditemukan di database."}
        if rating is not None and rating not in (1, 2, 3, 4, 5):
            return {"pesan_error": "Rating harus berupa angka 1 sampai 5."}
        return {"pesan_error": None}

    def preprocessing_node(state: SentimentWorkflowState):
        bersih = model_nb.bersihkan(state["teks_ulasan"])
        if not bersih.strip():
            return {
                "teks_bersih": "",
                "pesan_error": "Tidak ada kata bermakna yang tersisa setelah teks dibersihkan.",
            }
        return {"teks_bersih": bersih}

    def classification_node(state: SentimentWorkflowState):
        if not model_nb.siap:
            model_nb.latih(muat_ulasan_pelanggan(), muat_data_produk())
        hasil = model_nb.prediksi(state["teks_bersih"])
        if not hasil.get("dikenali"):
            return {
                "pesan_error": hasil.get(
                    "error",
                    "Tidak ada kata dalam ulasan yang dikenali model, sehingga sentimen tidak bisa diprediksi.",
                )
            }
        return {
            "sentimen_prediksi": hasil["sentimen_prediksi"],
            "skor_keyakinan": hasil["skor_keyakinan"],
            "probabilitas": hasil["probabilitas"],
        }

    def database_node(state: SentimentWorkflowState):
        if state.get("simpan_ke_db") is False:
            return {"id_ulasan": None}
        hasil = simpan_ulasan_sentimen_db(
            teks_ulasan=state["teks_ulasan"],
            id_produk=state["id_produk"],
            sentimen_prediksi=state["sentimen_prediksi"],
            skor_keyakinan=state["skor_keyakinan"],
            nama_pelanggan=state.get("nama_pelanggan"),
            tempat_pembelian=state.get("tempat_pembelian"),
            rating=state.get("rating"),
        )
        if not hasil.get("berhasil"):
            return {"pesan_error": hasil.get("pesan", "Gagal menyimpan ulasan ke MySQL.")}
        return {"id_ulasan": hasil["id_ulasan"]}

    def analytics_node(state: SentimentWorkflowState):
        df, _ = muat_dataset_gabungan()
        return {
            "ringkasan": ringkasan_sentimen(df),
            "data_produk": analisis_produk(df),
            "data_kategori": analisis_kategori(df),
            "data_kanal": analisis_kanal(df),
            "data_aspek": analisis_aspek(df),
        }

    def recommendation_node(state: SentimentWorkflowState):
        return {
            "rekomendasi": buat_rekomendasi_lengkap(
                ringkasan=state["ringkasan"],
                produk=state["data_produk"],
                kategori=state["data_kategori"],
                kanal=state["data_kanal"],
                aspek=state["data_aspek"],
            )
        }

    def output_node(state: SentimentWorkflowState):
        if state.get("pesan_error"):
            return {"output": f"Ulasan tidak dapat diproses: {state['pesan_error']}"}
        p = state["info_produk"]
        r = state["ringkasan"]
        baris = [
            f"Hasil analisis ulasan untuk {p['nama_produk']} ({p['id_produk']}, {p['isi_produk']} pcs):",
            f"• Sentimen prediksi: {state['sentimen_prediksi']} (keyakinan {state['skor_keyakinan']:.1%})",
        ]
        if state["skor_keyakinan"] < BATAS_KEYAKINAN_RENDAH:
            baris.append("• Catatan: tingkat keyakinan masih rendah, sebaiknya dicek manual.")
        if state.get("id_ulasan"):
            baris.append(f"• Tersimpan dengan kode: {state['id_ulasan']}")
        baris.append(
            f"\nRingkasan seluruh {r['total']} ulasan: "
            f"Positif {r['jumlah']['Positif']} ({r['persen']['Positif']}%), "
            f"Netral {r['jumlah']['Netral']} ({r['persen']['Netral']}%), "
            f"Negatif {r['jumlah']['Negatif']} ({r['persen']['Negatif']}%)."
        )
        return {"output": "\n".join(baris)}

    def lanjut_atau_selesai(state: SentimentWorkflowState):
        return "selesai" if state.get("pesan_error") else "lanjut"

    graf = StateGraph(SentimentWorkflowState)
    graf.add_node("input_node", input_node)
    graf.add_node("validation_node", validation_node)
    graf.add_node("preprocessing_node", preprocessing_node)
    graf.add_node("classification_node", classification_node)
    graf.add_node("database_node", database_node)
    graf.add_node("analytics_node", analytics_node)
    graf.add_node("recommendation_node", recommendation_node)
    graf.add_node("output_node", output_node)

    graf.add_edge(START, "input_node")
    graf.add_edge("input_node", "validation_node")
    graf.add_conditional_edges("validation_node", lanjut_atau_selesai, {"lanjut": "preprocessing_node", "selesai": "output_node"})
    graf.add_conditional_edges("preprocessing_node", lanjut_atau_selesai, {"lanjut": "classification_node", "selesai": "output_node"})
    graf.add_conditional_edges("classification_node", lanjut_atau_selesai, {"lanjut": "database_node", "selesai": "output_node"})
    graf.add_conditional_edges("database_node", lanjut_atau_selesai, {"lanjut": "analytics_node", "selesai": "output_node"})
    graf.add_edge("analytics_node", "recommendation_node")
    graf.add_edge("recommendation_node", "output_node")
    graf.add_edge("output_node", END)
    return graf.compile()


WORKFLOW_SENTIMEN = buat_workflow_sentimen(_MODEL_NB)


# =====================================================================
# LANGCHAIN TOOLS UNTUK MODE CHAT (/api/chat)
# =====================================================================
@tool
def tool_ringkasan_dan_rekomendasi_sentimen() -> str:
    """Menampilkan ringkasan sentimen seluruh ulasan pelanggan (Positif/Netral/Negatif), rincian per produk, kategori, cabang, aspek keluhan, serta rekomendasi evaluasi."""
    df, _ = muat_dataset_gabungan()
    ringk = ringkasan_sentimen(df)
    if ringk["total"] == 0:
        return "Belum ada data ulasan pelanggan di database Dapoyumya."

    prod = analisis_produk(df)
    kat = analisis_kategori(df)
    kan = analisis_kanal(df)
    asp = analisis_aspek(df)
    rekom = buat_rekomendasi_lengkap(ringk, prod, kat, kan, asp)

    prod_keluhan = sorted(
        [p for p in prod if p["jumlah"]["Negatif"] > 0],
        key=lambda x: (-x["persen"]["Negatif"], -x["jumlah"]["Negatif"]),
    )[:6]

    baris = [
        f"Ringkasan sentimen pelanggan dari total {ringk['total']} ulasan:",
        f"• Positif: {ringk['jumlah']['Positif']} ulasan ({ringk['persen']['Positif']}%)",
        f"• Netral: {ringk['jumlah']['Netral']} ulasan ({ringk['persen']['Netral']}%)",
        f"• Negatif: {ringk['jumlah']['Negatif']} ulasan ({ringk['persen']['Negatif']}%)\n",
        "Produk dengan tingkat keluhan tertinggi:",
        "| Produk | Total | Negatif | Persen Negatif |",
        "| --- | --- | --- | --- |",
    ]
    for p in prod_keluhan:
        baris.append(
            f"| {p['nama_produk']} | {p['total']} | {p['jumlah']['Negatif']} | {p['persen']['Negatif']}% |"
        )

    baris += [
        "\nSentimen per cabang:",
        "| Cabang | Total | Positif | Netral | Negatif |",
        "| --- | --- | --- | --- | --- |",
    ]
    for c in kan:
        baris.append(
            f"| {c['tempat_pembelian']} | {c['total']} | {c['persen']['Positif']}% | {c['persen']['Netral']}% | {c['persen']['Negatif']}% |"
        )

    baris += [
        "\nSentimen per kategori produk:",
        "| Kategori | Total | Positif | Netral | Negatif |",
        "| --- | --- | --- | --- | --- |",
    ]
    for k in kat:
        baris.append(
            f"| {k['kategori_produk']} | {k['total']} | {k['persen']['Positif']}% | {k['persen']['Netral']}% | {k['persen']['Negatif']}% |"
        )

    baris += [
        "\nSentimen per aspek utama:",
        "| Aspek | Total | Positif | Netral | Negatif |",
        "| --- | --- | --- | --- | --- |",
    ]
    for a in asp:
        baris.append(
            f"| {a['aspek_utama']} | {a['total']} | {a['persen']['Positif']}% | {a['persen']['Netral']}% | {a['persen']['Negatif']}% |"
        )

    baris += ["\nRekomendasi evaluasi:"] + [f"• {x}" for x in rekom]
    return "\n".join(baris)


def _prediksi_frasa_cepat(teks_ulasan: str) -> Dict[str, Any]:
    teks = str(teks_ulasan or "").strip()
    if not teks or not re.search(r"[A-Za-z]", teks):
        return {"ok": False, "pesan": "Teks ulasan kosong atau tidak mengandung huruf."}

    if not _MODEL_NB.siap:
        _MODEL_NB.latih(muat_ulasan_pelanggan(), muat_data_produk())

    bersih = _MODEL_NB.bersihkan(teks)
    if not bersih.strip():
        return {"ok": False, "teks": teks, "bersih": "", "pesan": "Kata pada frasa terlalu umum."}

    hasil = _MODEL_NB.prediksi(bersih)
    if not hasil.get("dikenali"):
        return {"ok": False, "teks": teks, "bersih": bersih, "pesan": "Kata belum ada di kosakata model."}

    return {
        "ok": True,
        "teks": teks,
        "bersih": bersih,
        "sentimen": hasil["sentimen_prediksi"],
        "skor": hasil["skor_keyakinan"],
        "proba": hasil.get("probabilitas") or {},
    }


@tool
def tool_klasifikasi_ulasan_baru(teks_ulasan: str) -> str:
    """Mengklasifikasikan teks atau frasa ulasan pelanggan (termasuk frasa singkat 1-2 kata) ke Positif, Netral, atau Negatif beserta tingkat keyakinannya."""
    res = _prediksi_frasa_cepat(teks_ulasan)
    if not res.get("ok"):
        return (
            f"Frasa '{teks_ulasan}' belum memiliki skor pasti di model ({res.get('pesan')}). "
            "Jelaskan perkiraan sentimennya secara natural berdasarkan makna bahasanya."
        )
    proba = res["proba"]
    return "\n".join([
        f"Hasil klasifikasi untuk ulasan '{res['teks']}':",
        f"• Sentimen prediksi: {res['sentimen']} (keyakinan {res['skor']:.1%})",
        f"• Rincian skor: Positif {proba.get('Positif', 0):.1%}, Netral {proba.get('Netral', 0):.1%}, Negatif {proba.get('Negatif', 0):.1%}",
    ])


TOOLS_SENTIMENT = [tool_ringkasan_dan_rekomendasi_sentimen, tool_klasifikasi_ulasan_baru]

SYSTEM_PROMPT_SENTIMENT = susun_prompt_agent(
    nama_agent="Agent Sentiment",
    peran_agent=(
        "- Menyajikan ringkasan sentimen ulasan pelanggan (Positif, Netral, Negatif) secara keseluruhan maupun per produk, kategori, cabang, dan aspek keluhan.\n"
        "- Menjelaskan hasil klasifikasi ulasan yang baru diuji beserta saran tindak lanjut yang praktis untuk Owner.\n"
        "- Memberikan rekomendasi evaluasi prioritas pada kelompok produk/aspek dengan tingkat keluhan negatif tinggi."
    ),
    instruksi_khusus=(
        "1. SELALU panggil tool sebelum menjawab. DILARANG mengarang angka persentase sentimen atau jumlah ulasan.\n"
        "2. DILARANG KERAS menyebut istilah teknis seperti 'TF-IDF', 'Multinomial Naive Bayes', 'MySQL', 'StateGraph', atau 'tokenisasi' kepada Owner.\n"
        "3. Jika Owner menanyakan ringkasan ulasan, keluhan terbanyak, perbandingan cabang, atau rekomendasi evaluasi, panggil tool_ringkasan_dan_rekomendasi_sentimen.\n"
        "4. Jika Owner menuliskan contoh ulasan atau frasa singkat (termasuk 1-2 kata seperti 'cuman pedes' atau 'enak cuman dikit isinya'), ekstrak inti ulasannya saja lalu panggil tool_klasifikasi_ulasan_baru. Langsung jelaskan sentimennya, keyakinannya, alasan singkat, dan saran perbaikannya tanpa meminta menambah kata.\n"
        "5. Jika membuat tabel, usahakan ringkas (maksimal 4 kolom) agar enak dibaca di panel chat."
        "6. SINKRONISASI TAB AKTIF: Perhatikan blok [Fokus tab aktif] dan [Konteks hasil form] di awal pesan. Di tab Analisis Ulasan Baru, fokus bahas ulasan yang baru diuji/ditanyakan dan cara menindaklanjutinya. Di tab Ringkasan & Evaluasi, fokus bahas rekap persentase, perbandingan produk/kategori/cabang/aspek, dan prioritas evaluasi. Di tab Daftar Ulasan, fokus bahas pola komentar, pujian, dan keluhan nyata dari pelanggan."
    ),
)


def _bangun_graph_chat_sentiment():
    llm = ChatGroq(
        api_key=GROQ_API_KEY.strip(),
        model=GROQ_MODEL,
        temperature=0.15,
        timeout=TIMEOUT_DETIK,
        max_retries=1,
    ).bind_tools(TOOLS_SENTIMENT)

    def node_agent(state: MessagesState):
        respons = llm.invoke([SystemMessage(content=SYSTEM_PROMPT_SENTIMENT)] + state["messages"])
        return {"messages": [respons]}

    builder = StateGraph(MessagesState)
    builder.add_node("agent_sentiment", node_agent)
    builder.add_node("tools_sentiment", ToolNode(TOOLS_SENTIMENT))
    builder.add_edge(START, "agent_sentiment")
    builder.add_conditional_edges("agent_sentiment", tools_condition, {"tools": "tools_sentiment", END: END})
    builder.add_edge("tools_sentiment", "agent_sentiment")
    return builder.compile()


GRAPH_CHAT_SENTIMENT = _bangun_graph_chat_sentiment()


def _ekstrak_pertanyaan_asli(pesan: str) -> str:
    if "Pertanyaan Owner:" in pesan:
        return pesan.split("Pertanyaan Owner:", 1)[1].strip()
    return pesan.strip()


def _ringkas_riwayat_untuk_llm(teks: str) -> str:
    """Membuang baris tabel panjang dari riwayat agar token tetap hemat dan tidak kena limit Groq."""
    baris = [b.strip() for b in str(teks or "").splitlines() if b.strip() and not b.strip().startswith("|")]
    return " ".join(baris)[:320]


def _fallback_sentimen_cerdas(pesan: str, p_norm: str) -> str:
    """Jawaban cadangan tepat sasaran bila LLM Groq sedang timeout/rate-limit."""
    tanya_asli = _ekstrak_pertanyaan_asli(pesan)
    p = (p_norm or tanya_asli.lower()).strip()

    # 1. Jika terlihat seperti kalimat ulasan pelanggan untuk diklasifikasikan
    tanda_tanya_rekap = any(k in p for k in [
        "ringkasan", "rekap", "semua ulasan", "paling banyak", "keluhan terbanyak",
        "rekomendasi", "banding", "cabang", "stand sp", "batu aji", "kategori", "di atas 25",
    ])
    if not tanda_tanya_rekap:
        frasa = re.sub(
            r"\b(kalau|aku|saya|tulis|ketik|ulasan|ini|itu|termasuk|masuk|kategori|sentimen|apa|ya|sih|dong)\b",
            " ",
            tanya_asli,
            flags=re.IGNORECASE,
        )
        frasa = re.sub(r"\s+", " ", frasa).strip(" ?!.,\"'") or tanya_asli
        pred = _prediksi_frasa_cepat(frasa)
        if pred.get("ok"):
            s = pred["sentimen"]
            skor = pred["skor"] * 100.0
            proba = pred["proba"]
            saran = (
                "Coba cek porsi, rasa, atau bagian yang dikeluhkan biar tidak jadi keluhan berulang ya Owner."
                if s == "Negatif"
                else (
                    "Kalimatnya mengandung catatan kecil di samping hal baik — coba tingkatkan konsistensi bagian yang masih terasa kurang supaya bisa naik jadi ulasan positif."
                    if s == "Netral"
                    else "Responnya bagus nih Owner, pertahankan konsistensi rasa dan kualitasnya ya."
                )
            )
            return (
                f"Untuk ulasan \"{frasa}\", Dimsy mengklasifikasikannya sebagai sentimen {s} dengan tingkat keyakinan {skor:.1f}%.\n\n"
                f"• Positif: {proba.get('Positif', 0):.1%}\n"
                f"• Netral: {proba.get('Netral', 0):.1%}\n"
                f"• Negatif: {proba.get('Negatif', 0):.1%}\n\n"
                f"Saran Dimsy: {saran}"
            )

    df, _ = muat_dataset_gabungan()
    ringk = ringkasan_sentimen(df)
    prod = analisis_produk(df)
    kat = analisis_kategori(df)
    kan = analisis_kanal(df)
    asp = analisis_aspek(df)
    rekom = buat_rekomendasi_lengkap(ringk, prod, kat, kan, asp)

    # 2. Jika menanyakan aspek / produk keluhan terbanyak
    if any(k in p for k in ["keluhan", "negatif", "dievaluasi", "aspek", "paling banyak"]):
        asp_urut = sorted(asp, key=lambda x: (-x["persen"]["Negatif"], -x["jumlah"]["Negatif"]))[:4]
        prod_urut = sorted(
            [x for x in prod if x["jumlah"]["Negatif"] > 0],
            key=lambda x: (-x["persen"]["Negatif"], -x["jumlah"]["Negatif"]),
        )[:4]
        baris = [
            f"Dari total {ringk['total']} ulasan, berikut aspek dan produk yang paling banyak mendapat keluhan pelanggan:\n",
            "Aspek keluhan tertinggi:",
            "| Aspek | Total | Negatif | Persen |",
            "| --- | --- | --- | --- |",
        ]
        for a in asp_urut:
            baris.append(f"| {a['aspek_utama']} | {a['total']} | {a['jumlah']['Negatif']} | {a['persen']['Negatif']}% |")
        baris += [
            "\nProduk dengan persentase negatif tertinggi:",
            "| Produk | Total | Negatif | Persen |",
            "| --- | --- | --- | --- |",
        ]
        for x in prod_urut:
            baris.append(f"| {x['nama_produk']} | {x['total']} | {x['jumlah']['Negatif']} | {x['persen']['Negatif']}% |")
        baris.append("\nSaran Dimsy: prioritaskan perbaikan pada aspek teratas dan cek ulang produk yang tingkat keluhannya sudah di atas 25% ya Owner.")
        return "\n".join(baris)

    # 3. Jika menanyakan perbandingan cabang
    if any(k in p for k in ["cabang", "stand", "sp", "batu aji", "banding"]):
        baris = [
            "Berikut perbandingan sentimen ulasan pelanggan antar cabang:\n",
            "| Cabang | Total | Positif | Negatif |",
            "| --- | --- | --- | --- |",
        ]
        for c in kan:
            baris.append(f"| {c['tempat_pembelian']} | {c['total']} | {c['persen']['Positif']}% | {c['persen']['Negatif']}% |")
        return "\n".join(baris)

    # 4. Default ringkasan singkat + rekomendasi
    baris = [
        f"Ringkasan sentimen dari total {ringk['total']} ulasan pelanggan Dapoyumya:\n"
        f"• Positif: {ringk['jumlah']['Positif']} ulasan ({ringk['persen']['Positif']}%)\n"
        f"• Netral: {ringk['jumlah']['Netral']} ulasan ({ringk['persen']['Netral']}%)\n"
        f"• Negatif: {ringk['jumlah']['Negatif']} ulasan ({ringk['persen']['Negatif']}%)\n",
        "Poin evaluasi utama:",
    ] + [f"• {r}" for r in rekom]
    return "\n".join(baris)


def proses_agent_sentiment(pesan: str, p_norm: str, riwayat: Optional[List[dict]] = None) -> dict:
    """Entry point chat Agent Sentiment berbasis LangChain + LangGraph."""
    riwayat = riwayat or []
    try:
        messages = []
        for item in riwayat[-3:]:
            if item.get("pertanyaan"):
                messages.append(HumanMessage(content=str(item["pertanyaan"])[:220]))
            if item.get("jawaban"):
                messages.append(AIMessage(content=_ringkas_riwayat_untuk_llm(item["jawaban"])))
        messages.append(HumanMessage(content=pesan))

        hasil = GRAPH_CHAT_SENTIMENT.invoke({"messages": messages})
        teks_akhir = str(hasil["messages"][-1].content or "").strip()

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
        print(f"[LangGraph Sentimen Fallback] Gagal memanggil LLM Groq ({e})")
        return {
            "jawaban": bersihkan_format_jawaban(_fallback_sentimen_cerdas(pesan, p_norm)),
            "saran_lanjutan": [],
        }
        
# =====================================================================
# ADAPTOR TERSTRUKTUR — HALAMAN AGENT SENTIMEN (/api/sentimen/*)
# =====================================================================
def ambil_overview_sentimen() -> Dict[str, Any]:
    df, df_prod = muat_dataset_gabungan()
    if not _MODEL_NB.siap and not df.empty:
        _MODEL_NB.latih(df, df_prod)

    ringk = ringkasan_sentimen(df)
    prod = analisis_produk(df)
    kat = analisis_kategori(df)
    kan = analisis_kanal(df)
    asp = analisis_aspek(df)
    rekom = buat_rekomendasi_lengkap(ringk, prod, kat, kan, asp)

    aspek_neg_tertinggi = None
    if asp:
        urut_asp = sorted(asp, key=lambda x: (-x["persen"]["Negatif"], -x["jumlah"]["Negatif"]))
        if urut_asp[0]["jumlah"]["Negatif"] > 0:
            aspek_neg_tertinggi = {
                "aspek": urut_asp[0]["aspek_utama"],
                "negatif_pct": urut_asp[0]["persen"]["Negatif"],
                "negatif_jml": urut_asp[0]["jumlah"]["Negatif"],
            }

    return {
        "status": "ok",
        "engine": "TF-IDF + Multinomial Naive Bayes",
        "model_siap": _MODEL_NB.siap,
        "ringkasan": ringk,
        "aspek_negatif_teratas": aspek_neg_tertinggi,
        "data_produk": prod,
        "data_kategori": kat,
        "data_kanal": kan,
        "data_aspek": asp,
        "rekomendasi": rekom,
        "produk_list": daftar_produk_ui(df_prod),
        "ulasan": daftar_ulasan_ui(df, limit=250),
    }


def proses_analisis_ulasan_sentimen(payload: Dict[str, Any]) -> Dict[str, Any]:
    teks = str(payload.get("teks_ulasan") or "").strip()
    id_produk = str(payload.get("id_produk") or "").strip()
    nama_pelanggan = str(payload.get("nama_pelanggan") or "").strip() or None
    tempat_pembelian = str(payload.get("tempat_pembelian") or "").strip() or None
    rating_raw = payload.get("rating")
    rating = None
    if rating_raw not in (None, ""):
        try:
            rating = int(rating_raw)
        except (TypeError, ValueError):
            rating = -1

    simpan_ke_db = bool(payload.get("simpan_ke_db", True))

    hasil = WORKFLOW_SENTIMEN.invoke({
        "teks_ulasan": teks,
        "id_produk": id_produk,
        "nama_pelanggan": nama_pelanggan,
        "tempat_pembelian": tempat_pembelian,
        "rating": rating,
        "simpan_ke_db": simpan_ke_db,
    })

    if hasil.get("pesan_error"):
        return {"status": "error", "message": hasil["pesan_error"]}

    skor = float(hasil.get("skor_keyakinan", 0.0))
    sent_pred = str(hasil.get("sentimen_prediksi") or "-")
    proba = hasil.get("probabilitas") or {}
    p_info = hasil.get("info_produk") or {}
    nama_p = p_info.get("nama_produk") or id_produk

    saran_tindakan: list[str] = []
    if skor < BATAS_KEYAKINAN_RENDAH:
        saran_tindakan.append(
            f"Tingkat keyakinan prediksi masih di bawah 50% ({skor:.1%}). Periksa teks ulasan secara manual sebelum menarik kesimpulan."
        )

    if sent_pred == "Negatif":
        saran_tindakan.append(
            f"Catat keluhan pada {nama_p}"
            + (f" di Stand {tempat_pembelian}" if tempat_pembelian else "")
            + ", lalu cek bagian terkait (seperti kemasan, porsi, saus, atau suhu sajian) agar tidak berulang."
        )
        saran_tindakan.append(
            "Hubungi pelanggan bila ulasan masuk melalui kanal langsung/chat untuk meminta maaf dan menawarkan solusi perbaikan."
        )
    elif sent_pred == "Netral":
        saran_tindakan.append(
            f"Ulasan {nama_p} tergolong biasa saja. Cek apakah ada hal kecil yang bisa ditingkatkan (misalnya konsistensi saus, rasa, atau penyajian)."
        )
        saran_tindakan.append(
            "Pantau apakah ulasan netral pada menu atau cabang ini mulai mengarah ke keluhan negatif."
        )
    else:
        saran_tindakan.append(
            f"Pertahankan kualitas {nama_p}"
            + (f" di Stand {tempat_pembelian}" if tempat_pembelian else "")
            + " karena mendapat respon positif dari pelanggan."
        )
        saran_tindakan.append(
            "Jadikan menu dengan ulasan positif konsisten sebagai andalan promosi atau paket bundling."
        )

    return {
        "status": "ok",
        "engine": "TF-IDF + Multinomial Naive Bayes",
        "data": {
            "id_ulasan": hasil.get("id_ulasan"),
            "tersimpan": bool(hasil.get("id_ulasan")),
            "info_produk": p_info,
            "teks_ulasan": hasil.get("teks_ulasan", teks),
            "teks_bersih": hasil.get("teks_bersih", ""),
            "sentimen_prediksi": sent_pred,
            "skor_keyakinan": round(skor * 100.0, 1),
            "keyakinan_rendah": skor < BATAS_KEYAKINAN_RENDAH,
            "probabilitas": {k: round(float(v) * 100.0, 1) for k, v in proba.items()},
            "saran_tindakan": saran_tindakan,
            "ringkasan_terbaru": hasil.get("ringkasan") or {},
            "rekomendasi_terbaru": hasil.get("rekomendasi") or [],
        },
    }