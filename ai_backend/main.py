import re
from typing import List, Optional
from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel

from ai_backend.prompts import bersihkan_format_jawaban, campur_saran_multi_agent
from ai_backend.agents.agent_product.agent import proses_agent_product
from ai_backend.agents.agent_marketing.agent import proses_agent_marketing
from ai_backend.agents.agent_inventory.agent import proses_agent_inventory
from ai_backend.agents.agent_sales.agent import proses_agent_sales
from ai_backend.agents.agent_foodwaste.agent import proses_agent_foodwaste
from ai_backend.agents.agent_recipe.agent import proses_agent_recipe

AGENT_REGISTRY = {
    "product": proses_agent_product,
    "marketing": proses_agent_marketing,
    "inventory": proses_agent_inventory,
    "sales": proses_agent_sales,
    "foodwaste": proses_agent_foodwaste,
    "recipe": proses_agent_recipe,
}

app = FastAPI(title="Dimsy AI Agent - Modular Multi-Agent Backend")

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)


@app.get("/")
def root():
    return {
        "status": "ok",
        "agent_aktif": list(AGENT_REGISTRY.keys()),
        "message": "Dimsy AI Multi-Agent Backend aktif. Gunakan /docs atau /api/chat.",
    }


class ChatRequest(BaseModel):
    pesan: str
    riwayat: Optional[List[dict]] = []


def normalisasi_bahasa_chat(teks: str) -> str:
    t = " " + re.sub(r"[?!.,]+", " ", teks.lower().strip()) + " "
    kamus = {
        " dimsun ": " dimsum ", " cb ": " coba ", " ak ": " aku ", " aq ": " aku ",
        " mw ": " mau ", " mo ": " mau ", " liat ": " lihat ", " lht ": " lihat ",
        " yg ": " yang ", " ap ": " apa ", " aj ": " aja ", " aja ": " saja ",
        " ga ": " tidak ", " gak ": " tidak ", " gk ": " tidak ", " brp ": " berapa ",
        " gmn ": " bagaimana ", " gimana ": " bagaimana ", " sm ": " sama ",
        " dgn ": " dengan ", " utk ": " untuk ", " bgt ": " banget ", " mn ": " mana ",
    }
    for k, v in kamus.items():
        t = t.replace(k, v)
    return re.sub(r"\s+", " ", t).strip()


def _deteksi_agent_eksplisit(p: str) -> Optional[str]:
    # 0. Tolak tegas topik pengetahuan umum di luar bisnis Dapoyumya
    kata_luar_konteks = [
        "presiden", "wakil presiden", "wapres", "menteri", "gubernur", "bupati",
        "walikota", "pemilu", "pilpres", "partai politik", "dpr", "mpr",
        "penemu lampu", "siapa penemu", "ibukota", "ibu kota", "planet", "tata surya",
        "sejarah dunia", "perang dunia", "artis", "selebriti", "film", "lagu",
        "sepak bola", "piala dunia", "zodiak", "ramalan bintang", "puisi", "pantun",
        "cerpen", "cuaca", "coding", "javascript", "html", "css", "php",
    ]
    if any(k in p for k in kata_luar_konteks) and "dapoyumya" not in p and "dimsum" not in p:
        return "out_of_scope"

    # 1. Agent Food Waste
    kata_waste = [
        "food waste", "waste", "terbuang", "dibuang", "buang", "basi",
        "kedaluwarsa", "kadaluarsa", "expired", "fefo", "pemborosan",
        "kerugian bahan", "kerugian produk", "rugi kalau", "rusak", "gagal produksi",
    ]
    if any(k in p for k in kata_waste):
        return "foodwaste"

    # 2. Agent Recipe & Production Feasibility
    kata_recipe_langsung = [
        "resep", "komposisi", "takaran", "bahan dimsum", "bahan untuk membuat",
        "bahan membuat", "apa saja bahan", "bahan baku dimsum", "kelayakan produksi",
        "bahan pembatas", "membatasi produksi", "stok saya", "punya stok", "bahan lainnya",
    ]
    if any(k in p for k in kata_recipe_langsung):
        return "recipe"

    if any(k in p for k in [
        "hitung bahan", "kebutuhan bahan", "butuh bahan", "perlu bahan",
        "bahan untuk", "ingin membuat", "mau membuat", "mau bikin", "ingin bikin",
    ]) and any(k in p for k in ["paket", "pcs", "produksi", "dimsum", "gyoza", "ayam", "original", "mentai", "keju", "mozarella"]):
        return "recipe"

    if any(k in p for k in ["bisa dibuat", "bisa diproduksi", "bisa buat", "bisa bikin", "cukup untuk produksi", "stok cukup", "sudah cukup"]):
        return "recipe"

    # 3. Agent Inventory
    kata_inventory = [
        "stok", "gudang", "restock", "bahan baku", "menipis", "kritis", "waspada",
        "persediaan", "inventory", "terdampak", "dampak bahan", "bahan habis",
        "alokasi", "pembagian", "dibagi", "produksi", "pcs ke", "bagi ke",
        "kirim ke", "packaging", "kemasan habis", "stand nagoya",
    ]
    if any(k in p for k in kata_inventory) or ("pcs" in p and ("stand " in p or "cabang" in p)):
        return "inventory"

    # 4. Agent Marketing
    kata_marketing = [
        "bundling", "bundle", "kombinasi", "paket hemat", "gabungkan", "digabungkan",
        "promo", "promosi", "conditional", "bersyarat", "diskon", "hadiah",
        "aov", "average order value", "rata-rata belanja", "rata-rata transaksi",
        "kampanye", "momentum", "event", "gajian", "payday",
        "weekend", "akhir pekan", "tanggal kembar", "ramadan",
    ]
    if any(k in p for k in kata_marketing):
        return "marketing"

    sebut_menu_spesifik = bool(re.search(r"\b(dimsum|gyoza|ayam)\b", p))
    if ("dibeli bersama" in p or "dibeli bersamaan" in p or "sering dibeli" in p) and not sebut_menu_spesifik:
        return "marketing"

    # 5. Agent Sales
    ada_tanggal_spesifik = bool(
        re.search(r"\b\d{4}-\d{1,2}-\d{1,2}\b", p)
        or re.search(r"\b\d{1,2}\s+(januari|februari|maret|april|mei|juni|juli|agustus|september|oktober|november|desember)\b", p)
    )
    kata_sales = [
        "riwayat penjualan", "telusuri penjualan", "telusuri transaksi",
        "rekap penjualan", "laporan penjualan", "total penjualan",
        "bandingkan penjualan", "perbandingan penjualan", "perbandingan omzet",
        "omzet", "omset", "batu aji", "stand sp", "cabang sp", "di sp",
        "prediksi penjualan", "prediksi permintaan", "ramal penjualan", "ramal permintaan",
    ]
    if ada_tanggal_spesifik or any(k in p for k in kata_sales):
        return "sales"

    if any(k in p for k in ["prediksi", "ramal", "forecast"]) and (
        re.search(r"\bsp\b", p) or any(k in p for k in ["batu aji", "cabang", "stand", "besok", "lusa", "penjualan", "permintaan"])
    ):
        return "sales"

    if ("dibeli bersama" in p or "sering dibeli" in p) and sebut_menu_spesifik:
        return "sales"

    # 6. Agent Customer Sentiment
    kata_sentiment = [
        "sentimen", "sentiment", "ulasan", "review", "komentar pelanggan",
        "kepuasan pelanggan", "keluhan pelanggan", "feedback pelanggan", "rating",
    ]
    if any(k in p for k in kata_sentiment):
        return "sentiment"

    # 7. Agent Product (katalog, varian, performa, margin, simulasi harga)
    kata_product = [
        "produk", "menu", "varian", "katalog", "daftar menu", "kategori",
        "series", "premium", "reguler", "regular", "family", "favorit goreng",
        "dimsum", "gyoza", "ayam keju", "mentai", "mozarella", "original", "goreng",
        "harga", "margin", "hpp", "unggulan", "evaluasi", "dievaluasi",
        "diminati", "laris", "terlaris", "laku", "favorit", "best seller",
        "belum terjual", "0 paket", "simulasi harga", "dapoyumya",
    ]
    if any(k in p for k in kata_product) or re.search(r"\b(top|isi)\s*\d+\b", p):
        return "product"

    return None


def _agent_dari_riwayat_terakhir(riwayat: List[dict]) -> Optional[str]:
    if not riwayat:
        return None
    terakhir = riwayat[-1]
    lbl = str(terakhir.get("agent_label") or "").lower()
    if "resep" in lbl:
        return "recipe"
    if "produk" in lbl:
        return "product"
    if "marketing" in lbl:
        return "marketing"
    if "sales" in lbl or "penjualan" in lbl:
        return "sales"
    if "inventori" in lbl or "stok" in lbl:
        return "inventory"
    if "food waste" in lbl or "waste" in lbl:
        return "foodwaste"
    if "sentimen" in lbl:
        return "sentiment"

    q_lalu = normalisasi_bahasa_chat(str(terakhir.get("pertanyaan") or ""))
    ag = _deteksi_agent_eksplisit(q_lalu)
    return ag if ag in AGENT_REGISTRY else None


def deteksi_tujuan_agent(pesan_norm: str, riwayat: Optional[List[dict]] = None) -> str:
    p = pesan_norm.lower()
    riwayat = riwayat or []

    # Cek dulu apakah ini pertanyaan lanjutan singkat dari obrolan sebelumnya
    agent_sebelumnya = _agent_dari_riwayat_terakhir(riwayat)
    kata_lanjutan = [
        "kalau", "bagaimana kalau", "gimana kalau", "terus", "lalu", "trus",
        "kenapa", "mengapa", "rincian", "detail", "lainnya", "cukup",
        "mau", "iya", "ya", "boleh", "oke", "ok", "yang", "jadi", "berapa",
    ]
    is_followup = bool(agent_sebelumnya) and (
        len(p.split()) <= 12 and any(k in p for k in kata_lanjutan)
    )

    hasil_eksplisit = _deteksi_agent_eksplisit(p)

    if hasil_eksplisit == "out_of_scope":
        return "out_of_scope"

    # Pertahankan agent sebelumnya untuk follow-up (mis. "bagaimana kalau 2 paket?" / "bahan lainnya sudah cukup?")
    if is_followup and hasil_eksplisit in (None, "product"):
        # Kecuali user memang pindah topik eksplisit ke menu/katalog/harga
        pindah_ke_produk = any(k in p for k in ["katalog", "daftar menu", "harga jual", "margin", "evaluasi", "terlaris", "kategori"])
        if not pindah_ke_produk:
            return agent_sebelumnya

    if hasil_eksplisit is not None:
        return hasil_eksplisit

    if is_followup and agent_sebelumnya:
        return agent_sebelumnya

    # Jika tidak ada kaitan sama sekali dengan bisnis Dapoyumya & bukan follow-up -> tolak
    return "out_of_scope"


def tentukan_label_agent(target_agent: str, pesan_norm: str, jawaban: str = "") -> str:
    p = pesan_norm.lower()
    j = jawaban.lower()

    if target_agent == "out_of_scope":
        return "Dimsy AI - Di Luar Cakupan Bisnis Dapoyumya"

    if target_agent == "product":
        if re.search(r"\bisi\s*\d+\b", p) or any(k in p for k in ["tambah ", "varian baru", "simulasi harga", "rekomendasi harga jual"]):
            return "Agent Produk - New Variant Price Estimator"
        if re.search(r"\btop\s*\d+\b", p) or any(k in p for k in [
            "diminati", "laris", "terlaris", "laku", "best seller", "unggulan",
            "evaluasi", "dievaluasi", "performa", "margin", "hpp", "0 paket", "belum terjual",
        ]):
            return "Agent Produk - Product Performance Diagnosis"
        if any(k in p for k in ["katalog", "daftar menu", "kategori", "series", "goreng", "apa saja menu"]):
            return "Agent Produk - Menu Catalog Explorer"
        return "Agent Produk - Product Performance Diagnosis"

    if target_agent == "recipe":
        if any(k in p for k in ["stok", "bisa buat", "bisa bikin", "bisa dibuat", "bisa diproduksi", "kelayakan", "pembatas", "cukup"]):
            return "Agent Resep - Production Feasibility Check"
        if re.search(r"\b\d+\s*(pcs|paket|porsi|box)\b", p) or any(k in p for k in ["kebutuhan bahan", "hitung bahan", "butuh bahan", "membuat", "bikin"]):
            return "Agent Resep - Ingredient Calculation"
        return "Agent Resep - Recipe Information Retrieval"

    if target_agent == "marketing":
        if any(k in p for k in ["bundling", "paket hemat", "diskon"]):
            return "Agent Marketing - Product Bundling Recommendation"
        if any(k in p for k in ["aov", "rata-rata belanja", "rata-rata transaksi", "dibeli bersama", "sering dibeli"]):
            return "Agent Marketing - AOV & Basket Analysis"
        return "Agent Marketing - Promo & Event Campaign"

    if target_agent == "sales":
        if any(k in p for k in ["prediksi", "ramal", "forecast", "estimasi"]):
            return "Agent Sales - Sales Intelligence Forecasting"
        return "Agent Sales - Sales Record Explorer"

    if target_agent == "foodwaste":
        if any(k in p for k in ["kurangi", "mengurangi", "cara", "strategi", "rekomendasi", "risiko"]):
            return "Agent Food Waste - Waste Reduction Recommendation"
        if "hpp" in j or "paket" in p:
            return "Agent Food Waste - Product Waste Check"
        return "Agent Food Waste - Ingredient Waste Check"

    if target_agent == "inventory":
        if any(k in p for k in ["alokasi", "pembagian", "dibagi", "produksi", "stand sp", "batu aji"]):
            return "Agent Inventori - Branch Production Allocation"
        if any(k in p for k in ["terdampak", "dampak", "habis"]):
            return "Agent Inventori - Ingredient Impact Explorer"
        return "Agent Inventori - Stock Status Monitor"

    if target_agent == "sentiment":
        return "Agent Sentimen - Customer Sentiment Analysis"

    return "Dimsy AI - Asisten Bisnis Dapoyumya"


def cek_sapaan_atau_tes(p_norm: str, riwayat: List[dict]):
    kata_tes = {"tes", "test", "testing", "cek", "cek 123", "p", "ping", "tes dimsy"}
    kata_sapa = {"halo", "hai", "hi", "hello", "pagi", "siang", "sore", "malam", "assalamualaikum", "halo dimsy", "hai dimsy"}
    kata_thanks = {"makasih", "terima kasih", "thanks", "oke", "ok", "sip", "mantap"}

    aktif = list(AGENT_REGISTRY.keys())
    if p_norm in kata_tes or p_norm in kata_sapa:
        return {
            "jawaban": (
                "Halo Owner! Dimsy sudah siap membantu. "
                "Mau cek katalog menu, resep & kebutuhan bahan baku, stok gudang, atau rekomendasi paket bundling & promo?"
            ),
            "agent_label": "Dimsy AI - Asisten Bisnis Dapoyumya",
            "saran_lanjutan": campur_saran_multi_agent("product", aktif, p_norm, riwayat),
        }
    if p_norm in kata_thanks:
        return {
            "jawaban": "Sama-sama Owner! Kalau ada hal lain yang mau dicek lagi seputar Dapoyumya, langsung ketik saja ya.",
            "agent_label": "Dimsy AI - Asisten Bisnis Dapoyumya",
            "saran_lanjutan": campur_saran_multi_agent("product", aktif, p_norm, riwayat),
        }
    return None


@app.post("/api/chat")
def chat_endpoint(req: ChatRequest):
    pesan = req.pesan.strip()
    riwayat = req.riwayat or []
    p_norm = normalisasi_bahasa_chat(pesan)

    sapaan = cek_sapaan_atau_tes(p_norm, riwayat)
    if sapaan:
        return sapaan

    aktif = list(AGENT_REGISTRY.keys())
    target_agent = deteksi_tujuan_agent(p_norm, riwayat)

    if target_agent == "out_of_scope":
        return {
            "jawaban": (
                "Maaf ya Owner, pertanyaan tersebut berada di luar cakupan Dimsy AI. "
                "Aku hanya membantu hal-hal yang berkaitan dengan data dan operasional bisnis UMKM Dimsum Dapoyumya "
                "(katalog & harga produk, resep & takaran bahan, stok gudang & alokasi cabang, food waste, penjualan, serta strategi bundling & promo).\n\n"
                "Coba pilih salah satu topik bisnis di bawah ini kalau mau mulai mengecek data Dapoyumya ya!"
            ),
            "agent_label": tentukan_label_agent("out_of_scope", p_norm),
            "saran_lanjutan": campur_saran_multi_agent("product", aktif, p_norm, riwayat),
        }

    if target_agent not in AGENT_REGISTRY:
        return {
            "jawaban": (
                "Saat ini modul Agent Sentimen Pelanggan sedang dalam tahap integrasi akhir ya, Owner. "
                "Sementara itu kamu bisa mencoba 6 agent lainnya: Produk, Resep, Marketing, Penjualan, Inventori, dan Food Waste."
            ),
            "agent_label": tentukan_label_agent(target_agent, p_norm),
            "saran_lanjutan": campur_saran_multi_agent("product", aktif, p_norm, riwayat),
        }

    hasil = AGENT_REGISTRY[target_agent](pesan=pesan, p_norm=p_norm, riwayat=riwayat)
    jawaban_bersih = bersihkan_format_jawaban(hasil.get("jawaban", ""))

    hasil["jawaban"] = jawaban_bersih
    hasil["agent_label"] = hasil.get("agent_label") or tentukan_label_agent(target_agent, p_norm, jawaban_bersih)
    hasil["saran_lanjutan"] = campur_saran_multi_agent(
        agent_saat_ini=target_agent,
        agent_aktif=aktif,
        p_norm=p_norm,
        riwayat=riwayat,
        saran_prioritas=hasil.get("saran_lanjutan", []),
    )
    return hasil