import re
from typing import Any, Dict, List, Optional
from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel

from ai_backend.prompts import bersihkan_format_jawaban, campur_saran_multi_agent
from ai_backend.graph_orchestrator import (
    AGENT_AKTIF,
    jalankan_agent_chat,
    jalankan_agent_structured,
)

AGENT_REGISTRY = {k: k for k in AGENT_AKTIF}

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
        "message": "Dimsy AI Multi-Agent Backend aktif. Gunakan /docs, /api/chat, /api/resep/*, atau /api/produk/*.",
    }


class ChatRequest(BaseModel):
    pesan: str
    riwayat: Optional[List[dict]] = []
    agent_lock: Optional[str] = None
    feature_lock: Optional[str] = None
    konteks_form: Optional[str] = None


FRASA_CHAT_NORM = {
    "b aja": "biasa saja",
    "biasa aja": "biasa saja",
    "ga bisa": "tidak bisa",
    "gak bisa": "tidak bisa",
    "gk bisa": "tidak bisa",
    "ga ada": "tidak ada",
    "gak ada": "tidak ada",
    "gk ada": "tidak ada",
    "ga laku": "tidak laku",
    "gak laku": "tidak laku",
    "ga enak": "tidak enak",
    "gak enak": "tidak enak",
    "paling laku": "terlaris",
    "paling laris": "terlaris",
}

KAMUS_CHAT_NORM = {
    # Sapaan, subjek, & kata tanya
    "ak": "aku", "aq": "aku", "sy": "saya", "km": "kamu", "gw": "aku", "gue": "aku", "lu": "kamu",
    "ap": "apa", "apaan": "apa", "brp": "berapa", "brpa": "berapa", "gmn": "bagaimana",
    "gmna": "bagaimana", "gmana": "bagaimana", "gimana": "bagaimana", "knp": "kenapa",
    "knpa": "kenapa", "mn": "mana", "mna": "mana", "kpn": "kapan", "sapa": "siapa",

    # Negasi & gabungan singkatan chat
    "ga": "tidak", "gak": "tidak", "gk": "tidak", "ngga": "tidak", "nggak": "tidak",
    "enggak": "tidak", "engga": "tidak", "tdk": "tidak", "kagak": "tidak", "ndak": "tidak",
    "gabisa": "tidak bisa", "gakbisa": "tidak bisa", "gkbisa": "tidak bisa", "gbs": "tidak bisa",
    "gada": "tidak ada", "gaada": "tidak ada", "gakada": "tidak ada", "gda": "tidak ada",
    "gatau": "tidak tahu", "gtw": "tidak tahu", "gaenak": "tidak enak", "gakenak": "tidak enak",
    "bkn": "bukan", "blm": "belum", "blum": "belum", "blom": "belum",

    # Kata sambung & bahasa santai sehari-hari
    "yg": "yang", "dgn": "dengan", "dg": "dengan", "sm": "sama", "sma": "sama",
    "utk": "untuk", "bwt": "buat", "krn": "karena", "krna": "karena", "karna": "karena",
    "tp": "tapi", "tpi": "tapi", "kl": "kalau", "klo": "kalau", "kalo": "kalau", "klu": "kalau",
    "trs": "terus", "trus": "terus", "jd": "jadi", "jdi": "jadi", "jg": "juga", "jga": "juga",
    "aj": "saja", "aja": "saja", "doang": "saja", "cm": "cuma", "cmn": "cuma", "cuman": "cuma",
    "udh": "sudah", "udah": "sudah", "sdh": "sudah", "dah": "sudah", "yaudah": "sudah", "ywdh": "sudah",
    "skrg": "sekarang", "skg": "sekarang", "skrang": "sekarang", "td": "tadi", "tdi": "tadi",
    "lg": "lagi", "lgi": "lagi", "dl": "dulu", "dlu": "dulu", "msh": "masih", "msih": "masih",
    "bgt": "banget", "bngt": "banget", "sgt": "sangat", "skli": "sekali",
    "kek": "seperti", "kyk": "seperti", "kyak": "seperti", "kayak": "seperti",
    "kyakny": "sepertinya", "kayaknya": "sepertinya", "kyknya": "sepertinya",
    "gt": "begitu", "gtu": "begitu", "gitu": "begitu", "gn": "begini", "gni": "begini", "gini": "begini",
    "mw": "mau", "mo": "mau", "cb": "coba", "liat": "lihat", "lht": "lihat", "cek": "cek",
    "bs": "bisa", "bsa": "bisa", "dpt": "dapat", "dapet": "dapat", "pke": "pakai", "pake": "pakai",
    "bnyk": "banyak", "byk": "banyak", "dikit": "sedikit", "sdkt": "sedikit", "bbrp": "beberapa",
    "krg": "kurang", "krng": "kurang", "lbh": "lebih", "ckp": "cukup", "pdhl": "padahal",
    "org": "orang", "orng": "orang", "bkin": "bikin", "msk": "masuk", "tny": "tanya", "jwb": "jawab",

    # Istilah bisnis & operasional 7 agent Dapoyumya
    "dimsun": "dimsum", "dims": "dimsum", "saos": "saus", "pedes": "pedas", "pds": "pedas",
    "kepedesan": "terlalu pedas", "anget": "hangat", "cepet": "cepat", "cpt": "cepat",
    "lma": "lama", "kcl": "kecil", "bsr": "besar", "gede": "besar", "mhl": "mahal", "mrh": "murah",
    "bgs": "bagus", "bgus": "bagus", "jlk": "jelek", "kcw": "kecewa", "lmyn": "lumayan",
    "hrg": "harga", "prdk": "produk", "brg": "barang", "pkt": "paket", "vrian": "varian",
    "stk": "stok", "bhn": "bahan", "rsp": "resep", "tkrn": "takaran", "prdksi": "produksi",
    "omst": "omzet", "omset": "omzet", "pjl": "penjualan", "pjln": "penjualan", "trx": "transaksi",
    "tgl": "tanggal", "bln": "bulan", "thn": "tahun", "bsk": "besok", "kmrn": "kemarin",
    "dskn": "diskon", "prm": "promo", "bndl": "bundling", "bndling": "bundling",
    "ulsn": "ulasan", "sntmn": "sentimen", "klhn": "keluhan", "kmsn": "kemasan", "plggn": "pelanggan",
    "buang": "terbuang",

    # Tambahan istilah santai Agent Product (Katalog, Diagnosis, Simulasi Harga)
    "marjin": "margin", "marginnya": "margin", "cuan": "laba", "cuannya": "laba",
    "untungnya": "untung", "labanya": "laba", "hrgnya": "harga", "harganya": "harga",
    "modalnya": "hpp", "hppnya": "hpp", "prfma": "performa", "performanya": "performa",
    "diag": "diagnosis", "diagnosa": "diagnosis", "simulasin": "simulasi", "simulasiin": "simulasi",
    "estimasiin": "estimasi", "itung": "hitung", "itungin": "hitung", "hitungin": "hitung",
    "ngitung": "hitung", "biji": "pcs", "reg": "reguler", "prem": "premium", "fam": "family",
    "grg": "goreng", "ori": "original", "moza": "mozarella", "bestseller": "best seller",
    "eval": "evaluasi", "dieval": "dievaluasi", "nambah": "tambah", "naikin": "naikkan",
    "turunin": "turunkan", "bulatin": "bulatkan", "buletin": "bulatkan",
    "dibuletin": "dibulatkan", "dibulatin": "dibulatkan", "bulet": "bulat", "bulat": "bulat",
    "menunya": "menu", "variannya": "varian", "kategorinya": "kategori",
    "paketnya": "paket", "isinya": "isi", "ukurannya": "ukuran",

    # Tambahan istilah santai Agent Recipe (Resep, Produksi, Simulasi Stok, Stok Bahan)
    "resepnya": "resep", "takarannya": "takaran", "komposisinya": "komposisi",
    "bahannya": "bahan", "stoknya": "stok", "bikinnya": "bikin", "buatnya": "buat",
    "kapasitasnya": "kapasitas", "pembatasnya": "pembatas", "maks": "maksimal",
    "max": "maksimal", "min": "minimum", "gr": "gram", "g": "gram", "kilo": "kg",
    "kilogram": "kg", "ltr": "liter", "btr": "butir", "lbr": "lembar", "bks": "bungkus",
    "kulitnya": "kulit", "ayamnya": "ayam", "dagingnya": "daging", "kejunya": "keju",
    "sausnya": "saus", "mayonya": "mayo", "kemasannya": "kemasan", "boxnya": "box",

    # Tambahan istilah santai Agent Sales (Cabang, Riwayat, Terlaris, Prediksi)
    "omzetnya": "omzet", "omsetnya": "omzet", "penjualannya": "penjualan",
    "cabangnya": "cabang", "standnya": "stand", "transaksinya": "transaksi",
    "riwayatnya": "riwayat", "prediksinya": "prediksi", "ramalannya": "ramal",
    "terlarisnya": "terlaris", "pasangannya": "dibeli bersama",
    "agst": "agustus", "agt": "agustus", "sept": "september", "sep": "september",
    "okt": "oktober", "wknd": "akhir pekan", "weekend": "akhir pekan",
    "weekday": "hari kerja", "hr": "hari", "rata2": "rata-rata",

    # Tambahan istilah santai Agent Marketing (Bundling, Promo, AOV, Event)
    "bundlingnya": "bundling", "diskonnya": "diskon", "promonya": "promo",
    "potongan": "diskon", "hadiahnya": "hadiah", "gratisnya": "gratis",
    "aovnya": "aov", "eventnya": "event", "kampanyenya": "kampanye",
    "gajiannya": "gajian", "paydaynya": "payday", "ramadhan": "ramadan",
    "puasa": "ramadan", "lebaran": "ramadan", "bareng": "dibeli bersama",
    "barengan": "dibeli bersama", "gabung": "gabungkan", "digabung": "digabungkan",

    # Tambahan istilah santai Agent Inventory (Stok Gudang, Dampak DFS, Alokasi Stand)
    "restok": "restock", "restoknya": "restock", "gudangnya": "gudang",
    "alokasinya": "alokasi", "pembagiannya": "pembagian", "distribusinya": "alokasi",
    "distribusi": "alokasi", "dampaknya": "dampak", "kritisnya": "kritis",
    "waspadanya": "waspada", "amannya": "aman", "ramainya": "ramai",
    "sepinya": "sepi", "padatnya": "padat", "sisanya": "sisa",
    "pack": "packaging", "pakaging": "packaging", "kemas": "kemasan",
}


def normalisasi_bahasa_chat(teks: str) -> str:
    t = re.sub(r"[?!.,]+", " ", str(teks or "").lower().strip())
    t = re.sub(r"\s+", " ", t).strip()
    t = re.sub(r"([a-z])\1{2,}", r"\1", t)

    for frasa, ganti in FRASA_CHAT_NORM.items():
        if frasa in t:
            t = re.sub(rf"\b{re.escape(frasa)}\b", ganti, t)

    tokens = []
    for w in t.split():
        mapped = KAMUS_CHAT_NORM.get(w, w)
        tokens.extend(mapped.split())

    return re.sub(r"\s+", " ", " ".join(tokens)).strip()


def _deteksi_agent_eksplisit(p: str) -> Optional[str]:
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

    kata_waste = [
        "food waste", "waste", "terbuang", "dibuang", "buang", "basi",
        "kedaluwarsa", "kadaluarsa", "expired", "fefo", "pemborosan",
        "kerugian bahan", "kerugian produk", "rugi kalau", "rusak", "gagal produksi",
    ]
    if any(k in p for k in kata_waste):
        return "foodwaste"

    kata_recipe_langsung = [
        "resep", "komposisi", "takaran", "bahan dimsum", "bahan untuk membuat",
        "bahan membuat", "apa saja bahan", "bahan baku dimsum", "kelayakan produksi",
        "bahan pembatas", "membatasi produksi", "stok saya", "punya stok", "bahan lainnya",
    ]
    if any(k in p for k in kata_recipe_langsung):
        return "recipe"

    if any(k in p for k in [
        "hitung bahan", "kebutuhan bahan", "kebutuhan daging", "butuh bahan", "perlu bahan",
        "bahan untuk", "ingin membuat", "mau membuat", "mau bikin", "ingin bikin",
    ]) and any(k in p for k in ["paket", "pcs", "produksi", "dimsum", "gyoza", "ayam", "original", "mentai", "keju", "mozarella"]):
        return "recipe"

    if any(k in p for k in ["bisa dibuat", "bisa diproduksi", "bisa buat", "bisa bikin", "cukup untuk produksi", "stok cukup", "sudah cukup"]):
        return "recipe"

    kata_inventory = [
        "stok", "gudang", "restock", "bahan baku", "menipis", "kritis", "waspada",
        "persediaan", "inventory", "terdampak", "dampak bahan", "bahan habis",
        "alokasi", "pembagian", "dibagi", "produksi", "pcs ke", "bagi ke",
        "kirim ke", "packaging", "kemasan habis", "stand nagoya",
    ]
    if any(k in p for k in kata_inventory) or ("pcs" in p and ("stand " in p or "cabang" in p)):
        return "inventory"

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

    kata_sentiment = [
        "sentimen", "sentiment", "ulasan", "review", "komentar pelanggan",
        "kepuasan pelanggan", "keluhan pelanggan", "feedback pelanggan", "rating",
    ]
    if any(k in p for k in kata_sentiment):
        return "sentiment"

    kata_product = [
        "produk", "menu", "varian", "katalog", "daftar menu", "kategori",
        "series", "premium", "reguler", "regular", "family", "favorit goreng",
        "dimsum", "gyoza", "ayam keju", "mentai", "mozarella", "original", "goreng",
        "harga", "margin", "hpp", "laba", "untung", "keuntungan", "unggulan",
        "evaluasi", "dievaluasi", "diminati", "laris", "terlaris", "laku", "favorit",
        "best seller", "belum terjual", "0 paket", "simulasi harga", "dapoyumya",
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
    if "produk" in lbl or "product" in lbl:
        return "product"
    if "marketing" in lbl:
        return "marketing"
    if "sales" in lbl or "penjualan" in lbl:
        return "sales"
    if "inventori" in lbl or "stok" in lbl:
        return "inventory"
    if "food waste" in lbl or "waste" in lbl:
        return "foodwaste"
    if "sentimen" in lbl or "sentiment" in lbl:
        return "sentiment"

    q_lalu = normalisasi_bahasa_chat(str(terakhir.get("pertanyaan") or ""))
    ag = _deteksi_agent_eksplisit(q_lalu)
    return ag if ag in AGENT_REGISTRY else None


def deteksi_tujuan_agent(pesan_norm: str, riwayat: Optional[List[dict]] = None) -> str:
    p = pesan_norm.lower()
    riwayat = riwayat or []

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

    if is_followup and hasil_eksplisit in (None, "product"):
        pindah_ke_produk = any(k in p for k in ["katalog", "daftar menu", "harga jual", "margin", "evaluasi", "terlaris", "kategori"])
        if not pindah_ke_produk:
            return agent_sebelumnya

    if hasil_eksplisit is not None:
        return hasil_eksplisit

    if is_followup and agent_sebelumnya:
        return agent_sebelumnya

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


INFO_AGENT_LOCK = {
    "sentiment": {
        "nama": "Agent Sentiment",
        "topik": "ulasan pelanggan, tingkat kepuasan, aspek keluhan, dan saran perbaikannya",
        "kata_kunci": [
            "sentimen", "sentiment", "ulasan", "review", "komentar", "testimoni",
            "keluhan", "dikeluhkan", "komplain", "kritik", "saran", "masukan",
            "kepuasan", "puas", "kecewa", "menyesal", "positif", "negatif", "netral",
            "rating", "bintang", "skor", "penilaian", "aspek", "pelanggan", "pembeli",
            "customer", "feedback", "evaluasi", "dievaluasi", "perbaiki", "perbaikan",
            "tindak lanjut", "balas", "respon", "termasuk", "masuk mana", "tergolong",
            "klasifikasi", "kategori", "cabang", "stand", "sp", "batu aji",
            "rasa", "rasanya", "enak", "lezat", "nikmat", "gurih", "creamy", "lumer",
            "juicy", "hambar", "tawar", "asin", "keasinan", "manis", "kemanisan",
            "pedas", "pedes", "kepedesan", "pahit", "asam", "asem", "amis", "bau",
            "aroma", "tekstur", "empuk", "lembut", "renyah", "crispy", "alot", "keras",
            "lembek", "kering", "berminyak", "gosong", "mentah", "matang", "mateng",
            "hangat", "anget", "dingin", "panas", "segar", "fresh", "saus", "saos",
            "sausnya", "bumbu", "kulit", "daging", "topping", "mentai", "keju",
            "porsi", "porsinya", "isi", "isinya", "kecil", "besar", "gede", "sedikit",
            "dikit", "banyak", "tipis", "tebal", "padat", "penuh", "kurang", "pas",
            "mahal", "kemahalan", "murah", "terjangkau", "layak", "worth",
            "kemasan", "kemasannya", "packing", "packaging", "box", "boxnya",
            "bungkus", "plastik", "penyok", "hancur", "rusak", "sobek", "tumpah",
            "bocor", "belepotan", "rapi", "bersih", "kotor", "higienis", "pengiriman",
            "antar", "sampai",
            "pelayanan", "layanan", "pelayanannya", "kasir", "karyawan", "pegawai",
            "admin", "ramah", "sopan", "jutek", "judes", "cuek", "lama", "lambat",
            "lelet", "cepat", "cepet", "antre", "antri", "kualitas", "konsisten",
            "repeat order", "beli lagi", "pesan lagi", "langganan", "nagih", "rekomendasi",
            "standar", "biasa", "bagus", "jelek", "buruk", "mantap", "oke", "lumayan",
            "suka", "cocok", "budget", "bujet", "uang", "duit", "dana", "beli", "dapat apa", "rp", "ribu", "rb",
        ],
    },
    "product": {
        "nama": "Agent Product",
        "topik": "katalog menu, diagnosis performa varian, HPP, margin kotor, dan simulasi harga ukuran baru",
        "kata_kunci": [
            "produk", "menu", "varian", "katalog", "daftar menu", "kategori", "series",
            "premium", "reguler", "family", "goreng", "harga", "margin", "hpp", "modal",
            "laba", "untung", "keuntungan", "profit", "unggulan", "potensial", "stabil",
            "evaluasi", "dievaluasi", "diagnosis", "performa", "kinerja", "laris",
            "terlaris", "laku", "diminati", "favorit", "best seller", "peringkat",
            "ranking", "top", "sepi", "0 paket", "belum terjual", "simulasi", "estimasi",
            "ukuran", "isi", "pcs", "paket", "dimsum", "gyoza", "ayam", "mentai",
            "keju", "mozarella", "original", "spicy", "mix", "rela", "tangga harga",
            "pembulatan", "bulatkan", "efisien", "kompetitif", "sehat", "ideal",
            "tipis", "tebal", "naikkan", "turunkan", "selisih", "bandingkan", "perbandingan",
        ],
    },
    "sales": {
        "nama": "Agent Sales",
        "topik": "performa cabang SP & Batu Aji, perbandingan omzet bulanan, riwayat transaksi harian, pasangan produk, produk terlaris, dan prediksi penjualan",
        "kata_kunci": [
            "omzet", "omset", "penjualan", "transaksi", "struk", "cabang", "stand",
            "sp", "batu aji", "riwayat", "telusuri", "rekap", "validasi", "terlaris",
            "paling laris", "paling laku", "juara", "peringkat", "ranking", "top",
            "kontribusi", "pangsa", "share", "banding", "bandingkan", "perbandingan",
            "naik", "turun", "tren", "rata-rata", "harian", "bulanan", "hari buka",
            "prediksi", "ramal", "forecast", "estimasi", "permintaan", "oktober",
            "agustus", "september", "besok", "lusa", "akhir pekan", "hari kerja",
            "sabtu", "minggu", "dibeli bersama", "satu transaksi", "pasangan",
            "tanggal", "paket", "menu", "produk", "dimsum", "gyoza", "mentai", "keju",
        ],
    },
    "marketing": {
        "nama": "Agent Marketing",
        "topik": "paket bundling, simulasi diskon, aturan promo bersyarat, AOV, pasangan produk, dan kampanye event",
        "kata_kunci": [
            "bundling", "bundle", "kombinasi", "paket hemat", "gabungkan", "digabungkan",
            "promo", "promosi", "bersyarat", "aturan promo", "konfigurasi", "diskon",
            "hadiah", "gratis", "aov", "rata-rata belanja", "nilai belanja", "minimum belanja",
            "minimum transaksi", "lolos", "ditolak", "margin", "laba", "hpp", "harga promo",
            "kampanye", "momentum", "event", "kalender", "minggu depan", "7 hari",
            "weekend", "akhir pekan", "gajian", "payday", "tanggal kembar", "ramadan",
            "pasangan", "dibeli bersama", "sering dibeli", "upsell", "produk", "menu",
            "dimsum", "gyoza", "mentai", "keju", "family", "premium", "reguler",
        ],
    },
    "recipe": {
        "nama": "Agent Recipe",
        "topik": "kapasitas menu hari ini, takaran resep standar, kebutuhan bahan per target produksi, kelayakan stok, simulasi stok manual, dan status stok bahan",
        "kata_kunci": [
            "resep", "takaran", "komposisi", "bahan", "baku", "produksi", "diproduksi",
            "buat", "bikin", "masak", "kelayakan", "layak", "cukup", "kurang", "kekurangan",
            "pembatas", "membatasi", "maksimal", "maksimum", "kapasitas", "stok", "menipis",
            "minimum", "habis", "aman", "restok", "restock", "belanja", "simulasi", "manual",
            "gram", "kg", "ml", "liter", "pcs", "paket", "porsi", "box", "butir", "lembar",
            "ayam", "daging", "kulit", "tepung", "saus", "mentai", "keju", "mozarella",
            "bumbu", "minyak", "kemasan", "pelengkap", "dimsum", "gyoza", "menu", "hari ini",
        ],
    },
    "inventory": {
        "nama": "Agent Inventory",
        "topik": "status stok gudang (Kritis/Waspada/Aman), prioritas restok, dampak bahan habis ke varian menu, dan alokasi produksi ke Stand SP & Batu Aji",
        "kata_kunci": [
            "stok", "gudang", "inventori", "inventory", "restok", "restock", "belanja",
            "kritis", "waspada", "aman", "menipis", "habis", "sisa", "minimum", "rasio",
            "dampak", "terdampak", "terpengaruh", "memengaruhi", "varian", "katalog",
            "alokasi", "pembagian", "bagi", "dibagi", "kirim", "stand", "cabang",
            "sp", "batu aji", "kapasitas", "produksi", "dapur", "ramai", "sepi",
            "normal", "padat", "faktor", "keramaian", "terlayani", "laba", "bahan",
            "baku", "kemasan", "packaging", "box", "kulit", "daging", "ayam", "saus",
            "keju", "daun bawang", "mayo", "mayonnaise", "pcs", "paket", "prioritas",
        ],
    },
    "foodwaste": {
        "nama": "Agent Food Waste",
        "topik": "estimasi kerugian bahan baku terbuang, kerugian HPP produk jadi terbuang, peringkat risiko waste, dan langkah pencegahannya",
        "kata_kunci": [
            "waste", "food waste", "terbuang", "dibuang", "buang", "rugi", "kerugian",
            "sisa", "tidak terjual", "tidak laku", "basi", "rusak", "gosong", "gagal",
            "kedaluwarsa", "kadaluarsa", "expired", "risiko", "peringkat", "skor",
            "pencegahan", "mencegah", "kurangi", "mengurangi", "strategi", "rekomendasi",
            "fefo", "penyimpanan", "pencatatan", "batch", "takaran", "pemborosan",
            "hpp", "biaya produksi", "nilai jual", "komponen", "adonan", "kulit",
            "bahan", "produk", "menu", "paket", "pcs", "gram", "kg", "ml", "liter",
            "daging", "ayam", "mayo", "mayonnaise", "saus", "keju", "daun bawang",
            "dimsum", "gyoza", "mentai", "original", "family", "premium", "reguler",
        ],
    },
}

INFO_FEATURE_LOCK = {
    ("product", "catalog"): {
        "nama": "Katalog Menu",
        "bank_saran": "product_catalog",
        "topik": "daftar katalog menu, kategori series, pilihan isi pcs, dan harga jual menu Dapoyumya",
        "kata_kunci": [
            "katalog", "daftar menu", "menu", "produk", "varian", "kategori", "series",
            "premium", "reguler", "family", "goreng", "harga", "di bawah", "maksimal",
            "termurah", "termahal", "terjangkau", "murah", "mahal", "isi", "pcs", "paket",
            "dimsum", "gyoza", "ayam", "mentai", "keju", "mozarella", "original",
            "spicy", "mix", "rela", "tersedia", "ada berapa", "pilihan", "daftar",
            "budget", "bujet", "uang", "duit", "dana", "beli", "dapat apa", "rp", "ribu", "rb",
        ],
        "blokir_fitur_lain": {
            "simulate": {
                "nama_tab": "Simulasi Harga",
                "kata": [
                    "simulasi", "ukuran baru", "varian baru", "tambah varian",
                    "estimasi harga", "rekomendasi harga jual", "target margin",
                    "pembulatan", "bulatkan", "tangga harga",
                ],
                "regex": [
                    r"\b(kalau|misal|coba|jika|tambah|buat|bikin)\b.*\bisi\s*\d+\b",
                ],
            },
            "diagnosis": {
                "nama_tab": "Diagnosis Performa",
                "kata": [
                    "diagnosis", "performa", "kinerja", "perlu dievaluasi", "dievaluasi",
                    "evaluasi", "0 paket", "belum terjual", "margin kotor", "margin",
                    "hpp", "laba kotor", "menu unggulan", "terlaris", "paling laris",
                    "paling diminati", "best seller", "peringkat", "ranking",
                ],
                "regex": [r"\btop\s*\d+\b"],
            },
        },
    },
    ("product", "diagnosis"): {
        "nama": "Diagnosis Performa",
        "bank_saran": "product_diagnosis",
        "topik": "tingkat performa menu (tinggi/diminati, sedang/normal, rendah/kurang diminati), alasan performa, margin kotor, dan evaluasi varian",
        "kata_kunci": [
            "diagnosis", "performa", "kinerja", "tinggi", "sedang", "rendah", "normal",
            "diminati", "kurang diminati", "tidak diminati", "laris", "terlaris", "laku",
            "sepi", "favorit", "best seller", "unggulan", "potensial", "stabil",
            "evaluasi", "dievaluasi", "0 paket", "belum terjual", "kelas", "status",
            "peringkat", "ranking", "top", "margin", "hpp", "laba", "terjual", "tren",
            "agustus", "september", "kenapa", "alasan", "penyebab", "faktor",
            "produk", "menu", "varian", "kategori", "series", "premium", "reguler",
            "family", "goreng", "dimsum", "gyoza", "ayam", "mentai", "keju", "mozarella",
            "original", "rebus", "kukus", "bandingkan", "strategi", "paket",
        ],
        "blokir_fitur_lain": {
            "simulate": {
                "nama_tab": "Simulasi Harga",
                "kata": [
                    "simulasi", "estimasi harga", "ukuran baru", "varian baru",
                    "tambah varian", "harga jual baru", "rekomendasi harga jual",
                    "kalau tambah", "misal tambah", "tambah isi", "ubah isi",
                    "buat ukuran", "bikin ukuran", "dibulatkan", "pembulatan",
                    "target margin", "tangga harga",
                ],
                "regex": [
                    r"\b(kalau|misal|coba|jika|tambah|buat|bikin)\b.*\bisi\s*\d+\b",
                    r"\bisi\s*\d+\s*pcs\b.*\b(berapa|harga|hpp|margin|laba)\b",
                ],
            }
        },
    },
    ("product", "simulate"): {
        "nama": "Simulasi Harga",
        "bank_saran": "product_simulate",
        "topik": "simulasi harga jual ukuran baru, estimasi HPP per paket, target margin, pembulatan harga, dan perbandingan dengan ukuran eksisting",
        "kata_kunci": [
            "simulasi", "estimasi", "hitung", "harga", "harga jual", "rekomendasi harga",
            "ukuran", "ukuran baru", "eksisting", "varian baru", "tambah", "isi", "pcs",
            "paket", "hpp", "modal", "biaya", "margin", "target margin", "laba", "untung",
            "keuntungan", "profit", "bersih", "kotor", "pembulatan", "bulatkan", "kelipatan",
            "naikkan", "dinaikkan", "turunkan", "diturunkan", "kenaikan", "potongan",
            "diskon", "selisih", "perbandingan", "bandingkan", "dibandingkan", "hemat",
            "efisien", "kompetitif", "wajar", "aman", "ideal", "mahal", "murah",
            "batas harga", "tangga harga", "posisi", "memposisikan", "mematikan",
            "menarik", "produk", "menu", "varian", "kategori", "series", "premium",
            "reguler", "family", "goreng", "dimsum", "gyoza", "ayam", "mentai",
            "keju", "mozarella", "original", "spicy", "mix", "rela", "dibulatkan",
            "bulat", "rp", "ribu", "rb", "ubah", "ganti", "jadi", "jadinya", "patok",
            "logis", "kemahalan", "kemurahan", "operasional",
        ],
        "blokir_fitur_lain": {
            "diagnosis": {
                "nama_tab": "Diagnosis Performa",
                "kata": [
                    "terlaris", "paling laris", "paling laku", "paling diminati",
                    "best seller", "menu unggulan", "perlu dievaluasi", "0 paket",
                    "belum terjual", "penjualan terendah", "penjualan tertinggi",
                    "top 3", "top 5", "top 10", "katalog menu", "daftar menu",
                    "semua menu", "menu apa saja", "diagnosis", "peringkat",
                ],
                "regex": [r"\btop\s*\d+\b"],
            }
        },
    },
    ("sentiment", "uji"): {
        "nama": "Analisis Ulasan Baru",
        "bank_saran": "sentiment_uji",
        "topik": "hasil klasifikasi ulasan yang baru diuji, alasan sentimennya, cara membalas pelanggan, dan uji klasifikasi teks ulasan baru",
        "kata_kunci": [
            "ulasan", "review", "sentimen", "positif", "netral", "negatif", "klasifikasi",
            "masuk", "kategori", "keyakinan", "skor", "kenapa", "alasan", "balas", "respon",
            "tindak lanjut", "perbaikan", "solusi", "saran", "komplain", "keluhan", "puas",
            "kecewa", "rasa", "enak", "pedas", "hambar", "asin", "manis", "dingin", "hangat",
            "saus", "porsi", "dikit", "sedikit", "kecil", "kemasan", "box", "penyok", "tumpah",
            "pelayanan", "ramah", "lama", "cepat", "biasa saja", "standar", "lumayan", "pelanggan",
        ],
        "blokir_fitur_lain": {
            "ringkasan": {
                "nama_tab": "Ringkasan & Evaluasi",
                "kata": [
                    "ringkasan sentimen", "rekap sentimen", "perbandingan cabang",
                    "batas 25%", "di atas 25%", "melewati 25%", "semua ulasan",
                ],
                "regex": [],
            },
        },
    },
    ("sentiment", "ringkasan"): {
        "nama": "Ringkasan & Evaluasi",
        "bank_saran": "sentiment_ringkasan",
        "topik": "ringkasan proporsi sentimen, perbandingan per produk, kategori, cabang SP vs Batu Aji, aspek keluhan, dan evaluasi prioritas",
        "kata_kunci": [
            "ringkasan", "rekap", "persentase", "proporsi", "total", "jumlah", "evaluasi",
            "dievaluasi", "prioritas", "rekomendasi", "keluhan", "negatif", "positif", "netral",
            "aspek", "produk", "kategori", "series", "cabang", "stand", "sp", "batu aji",
            "banding", "perbandingan", "25%", "tertinggi", "terbanyak", "dominan", "sentimen",
            "ulasan", "pelanggan", "kemasan", "rasa", "pelayanan", "porsi", "harga",
        ],
        "blokir_fitur_lain": {
            "uji": {
                "nama_tab": "Analisis Ulasan Baru",
                "kata": [
                    "masuk sentimen apa", "termasuk sentimen apa", "klasifikasikan ulasan",
                    "analisis ulasan ini", "kalau pelanggan menulis",
                ],
                "regex": [],
            },
        },
    },
    ("sentiment", "ulasan"): {
        "nama": "Daftar Ulasan",
        "bank_saran": "sentiment_ulasan",
        "topik": "isi daftar ulasan pelanggan, pujian positif, keluhan spesifik per menu atau cabang, dan pola komentar pelanggan",
        "kata_kunci": [
            "ulasan", "daftar ulasan", "komentar", "testimoni", "review", "pujian", "positif",
            "keluhan", "negatif", "netral", "pelanggan", "pembeli", "menu", "produk", "cabang",
            "stand", "sp", "batu aji", "rasa", "saus", "kemasan", "box", "porsi", "pelayanan",
            "sering", "banyak", "tercatat", "promosi", "andalan", "sentimen",
        ],
        "blokir_fitur_lain": {
            "uji": {
                "nama_tab": "Analisis Ulasan Baru",
                "kata": [
                    "masuk sentimen apa", "termasuk sentimen apa", "klasifikasikan ulasan",
                    "analisis ulasan ini",
                ],
                "regex": [],
            },
        },
    },
    ("recipe", "beranda"): {
        "nama": "Menu Hari Ini",
        "bank_saran": "recipe_beranda",
        "topik": "kapasitas maksimal produksi tiap menu hari ini berdasarkan stok gudang, menu yang bisa/belum bisa dibuat, dan bahan pembatas utamanya",
        "kata_kunci": [
            "menu", "hari ini", "kapasitas", "maksimal", "maksimum", "bisa dibuat",
            "bisa diproduksi", "belum bisa", "habis", "pembatas", "membatasi", "terbanyak",
            "paling banyak", "sedikit", "siap", "stok", "bahan", "paket", "pcs",
            "premium", "reguler", "family", "goreng", "dimsum", "gyoza", "ayam",
            "mentai", "keju", "mozarella", "original", "resep", "produksi", "aman",
        ],
        "blokir_fitur_lain": {
            "produksi": {
                "nama_tab": "Produksi",
                "kata": [
                    "takaran", "resep standar", "target produksi", "rencana produksi",
                    "butuh restok", "minimal tambahan", "bandingkan kebutuhan",
                    "bahan kemasan untuk target", "membuat 100", "dalam jumlah banyak",
                    "apa saja bahan dan", "kebutuhan bahan baku untuk membuat",
                ],
                "regex": [
                    r"\b\d+\s*(paket|pcs)\b.*\b(dan|untuk membuat|apakah stok gudang)\b",
                    r"\b(nambah|tambah)\s+\d+\s*(paket|pcs)\s+lagi\b",
                ],
            },
            "simulasi": {
                "nama_tab": "Simulasi Stok",
                "kata": ["stok saya", "punya stok", "simulasi stok", "stok manual", "bahan yang aku masukkan"],
                "regex": [
                    r"\b(ayam|daging|kulit|tepung|keju|saus)\s+\d+(?:[.,]\d+)?\s*(kg|kilogram|kilo|gram|gr|g|liter|ml|l|butir|lembar|pack|botol|bungkus)\b",
                    r"\bditambah\s+\d+(?:[.,]\d+)?\s*(kg|kilogram|kilo|gram|gr|g|pcs|lembar|butir|ml|liter)\s+lagi\b",
                ],
            },
        },
    },
    ("recipe", "produksi"): {
        "nama": "Produksi",
        "bank_saran": "recipe_produksi",
        "topik": "rencana produksi per target paket/pcs, takaran resep standar, kebutuhan bahan baku, kelayakan stok, dan bahan pembatas",
        "kata_kunci": [
            "produksi", "rencana", "target", "kebutuhan", "butuh", "perlu", "hitung",
            "resep", "takaran", "komposisi", "standar", "kelayakan", "layak", "cukup",
            "kurang", "kekurangan", "pembatas", "membatasi", "maksimal", "aman", "restok",
            "restock", "tambah stok", "paket", "pcs", "porsi", "box", "gram", "kg", "ml",
            "liter", "bahan", "ayam", "daging", "kulit", "saus", "mentai", "keju",
            "kemasan", "dimsum", "gyoza", "menu", "bandingkan", "naikkan", "turunkan",
        ],
        "blokir_fitur_lain": {
            "beranda": {
                "nama_tab": "Menu Hari Ini",
                "kata": ["hari ini", "belum bisa diproduksi", "paling siap diproduksi", "paling aman hari ini", "kapasitas produksinya"],
                "regex": [r"\bberapa paket maksimal\b.*\b(hari ini|dari stok gudang)\b"],
            },
            "simulasi": {
                "nama_tab": "Simulasi Stok",
                "kata": ["stok saya", "punya stok", "simulasi stok", "stok manual", "bahan yang aku masukkan"],
                "regex": [
                    r"\b(ayam|daging|kulit|tepung|keju|saus)\s+\d+(?:[.,]\d+)?\s*(kg|kilogram|kilo|gram|gr|g|liter|ml|l|butir|lembar|pack|botol|bungkus)\b",
                    r"\bditambah\s+\d+(?:[.,]\d+)?\s*(kg|kilogram|kilo|gram|gr|g|pcs|lembar|butir|ml|liter)\s+lagi\b",
                ],
            },
        },
    },
    ("recipe", "simulasi"): {
        "nama": "Simulasi Stok",
        "bank_saran": "recipe_simulasi",
        "topik": "simulasi kapasitas produksi dari stok bahan manual, bahan pembatas simulasi, penyesuaian jumlah bahan, dan sisa bahan",
        "kata_kunci": [
            "simulasi", "stok saya", "punya stok", "manual", "kapasitas", "maksimal",
            "bisa buat", "bisa bikin", "bisa dibuat", "bisa diproduksi", "pembatas",
            "membatasi", "tambah", "ditambah", "kurangi", "sisa", "pelengkap", "kemasan",
            "bahan", "ayam", "daging", "kulit", "tepung", "saus", "mentai", "keju",
            "mozarella", "minyak", "gram", "kg", "ml", "liter", "pcs", "paket", "dimsum",
            "gyoza", "resep", "menu", "cukup", "kurang",
        ],
        "blokir_fitur_lain": {
            "beranda": {
                "nama_tab": "Menu Hari Ini",
                "kata": ["hari ini", "belum bisa diproduksi", "paling siap diproduksi", "dari stok gudang"],
                "regex": [r"\bberapa paket maksimal\b"],
            },
            "produksi": {
                "nama_tab": "Produksi",
                "kata": [
                    "takaran", "resep standar", "target produksi", "rencana produksi",
                    "butuh restok", "minimal tambahan", "bandingkan kebutuhan",
                    "bahan kemasan untuk target", "membuat 100", "dalam jumlah banyak",
                    "apa saja bahan dan", "kebutuhan bahan baku untuk membuat",
                    "stok gudang masih cukup",
                ],
                "regex": [],
            },
        },
    },
    ("recipe", "stok"): {
        "nama": "Stok Bahan",
        "bank_saran": "recipe_stok",
        "topik": "daftar stok bahan baku saat ini, bahan yang menipis di bawah batas minimum, bahan yang aman, dan prioritas belanja bahan",
        "kata_kunci": [
            "stok", "bahan", "baku", "menipis", "minimum", "batas minimum", "aman",
            "habis", "kurang", "tersisa", "tersedia", "belanja", "restok", "restock",
            "mendesak", "prioritas", "daftar", "total", "berapa", "ayam", "daging",
            "kulit", "tepung", "saus", "mentai", "keju", "mozarella", "minyak",
            "kemasan", "box", "bumbu", "terpengaruh", "produksi", "resep", "gudang",
        ],
        "blokir_fitur_lain": {
            "simulasi": {
                "nama_tab": "Simulasi Stok",
                "kata": ["stok saya", "punya stok", "simulasi stok", "stok manual"],
                "regex": [],
            },
        },
    },
    ("sales", "perbandingan"): {
        "nama": "Cabang & Validasi",
        "bank_saran": "sales_perbandingan",
        "topik": "perbandingan omzet & performa Stand SP vs Stand Batu Aji, tren bulanan Agustus vs September 2026, rata-rata harian/transaksi, dan validasi rekap keuangan",
        "kata_kunci": [
            "cabang", "stand", "sp", "batu aji", "omzet", "omset", "penjualan",
            "banding", "bandingkan", "perbandingan", "vs", "versus", "pangsa", "share",
            "agustus", "september", "bulanan", "tren", "naik", "turun", "selisih",
            "rata-rata", "harian", "transaksi", "hari buka", "hari jual", "validasi",
            "rekap", "cocok", "keuangan", "paket", "unggul", "tertinggi", "terbesar",
        ],
        "blokir_fitur_lain": {
            "prediksi": {
                "nama_tab": "Prediksi (ANN)",
                "kata": ["prediksi", "ramal", "forecast", "oktober", "besok", "lusa"],
                "regex": [r"\b2026-10-\d{1,2}\b"],
            },
            "riwayat": {
                "nama_tab": "Riwayat (BFS)",
                "kata": ["telusuri riwayat", "riwayat penjualan", "dibeli bersama", "sering dibeli", "satu transaksi", "pasangan beli"],
                "regex": [r"\b\d{4}-\d{1,2}-\d{1,2}\b"],
            },
            "terlaris": {
                "nama_tab": "Produk Terlaris",
                "kata": ["produk terlaris", "menu terlaris", "paling laris", "juara 1", "peringkat"],
                "regex": [r"\btop\s*\d+\b"],
            },
        },
    },
    ("sales", "riwayat"): {
        "nama": "Riwayat (BFS)",
        "bank_saran": "sales_riwayat",
        "topik": "penelusuran riwayat transaksi pada tanggal tertentu (omzet harian, jumlah transaksi, menu terjual) dan pasangan menu yang sering dibeli bersama",
        "kata_kunci": [
            "riwayat", "telusuri", "tanggal", "harian", "transaksi", "struk", "omzet",
            "paket", "menu", "produk", "terjual", "dibeli bersama", "sering dibeli",
            "satu transaksi", "satu keranjang", "pasangan", "stand", "sp", "batu aji",
            "agustus", "september", "dimsum", "gyoza", "mentai", "keju", "original",
            "terbanyak", "rincian", "detail",
        ],
        "blokir_fitur_lain": {
            "prediksi": {
                "nama_tab": "Prediksi (ANN)",
                "kata": ["prediksi", "ramal", "forecast", "oktober", "besok", "lusa"],
                "regex": [r"\b2026-10-\d{1,2}\b"],
            },
            "terlaris": {
                "nama_tab": "Produk Terlaris",
                "kata": ["produk terlaris", "menu terlaris", "juara 1"],
                "regex": [r"\btop\s*\d+\b"],
            },
        },
    },
    ("sales", "terlaris"): {
        "nama": "Produk Terlaris",
        "bank_saran": "sales_terlaris",
        "topik": "peringkat produk terlaris (Top 3/5/10), volume terjual, kontribusi omzet per menu di Stand SP, Stand Batu Aji, maupun per bulan",
        "kata_kunci": [
            "terlaris", "paling laris", "paling laku", "juara", "peringkat", "ranking",
            "top", "menu", "produk", "varian", "paket", "omzet", "kontribusi", "sumbang",
            "menyumbang", "stand", "sp", "batu aji", "cabang", "agustus", "september",
            "transaksi", "volume", "dimsum", "gyoza", "mentai", "keju", "original",
            "sama", "berbeda", "bandingkan",
        ],
        "blokir_fitur_lain": {
            "prediksi": {
                "nama_tab": "Prediksi (ANN)",
                "kata": ["prediksi", "ramal", "forecast", "oktober", "besok", "lusa"],
                "regex": [r"\b2026-10-\d{1,2}\b"],
            },
            "riwayat": {
                "nama_tab": "Riwayat (BFS)",
                "kata": ["telusuri riwayat", "riwayat penjualan", "dibeli bersama", "sering dibeli", "satu transaksi"],
                "regex": [r"\b\d{4}-\d{1,2}-\d{1,2}\b"],
            },
        },
    },
    ("sales", "prediksi"): {
        "nama": "Prediksi (ANN)",
        "bank_saran": "sales_prediksi",
        "topik": "prediksi permintaan paket per menu dan estimasi omzet harian Stand SP & Batu Aji mulai 1 Oktober 2026, perbandingan hari kerja vs akhir pekan, serta akurasi model",
        "kata_kunci": [
            "prediksi", "ramal", "forecast", "estimasi", "perkiraan", "permintaan",
            "omzet", "paket", "menu", "produk", "terlaris", "tertinggi", "stand", "sp",
            "batu aji", "cabang", "oktober", "tanggal", "besok", "lusa", "hari kerja",
            "akhir pekan", "sabtu", "minggu", "senin", "selasa", "rabu", "kamis", "jumat",
            "historis", "rata-rata", "galat", "akurasi", "selisih", "perbedaan", "bandingkan",
        ],
        "blokir_fitur_lain": {
            "riwayat": {
                "nama_tab": "Riwayat (BFS)",
                "kata": ["telusuri riwayat", "riwayat penjualan", "dibeli bersama", "sering dibeli"],
                "regex": [],
            },
        },
    },
    ("marketing", "bundling"): {
        "nama": "Bundling (GA)",
        "bank_saran": "marketing_bundling",
        "topik": "rekomendasi paket bundling, perbandingan antar paket bundling, simulasi diskon bundling, batas diskon aman, dan simulasi kombinasi menu custom",
        "kata_kunci": [
            "bundling", "bundle", "paket bundling", "kombinasi", "paket hemat",
            "gabungkan", "digabungkan", "diskon", "harga promo", "harga normal",
            "batas diskon", "margin", "laba", "hpp", "unggul", "banding", "bandingkan",
            "peringkat", "family", "premium", "reguler", "goreng", "dimsum", "gyoza",
            "mentai", "keju", "original", "produk", "menu", "simulasi", "custom",
        ],
        "blokir_fitur_lain": {
            "event": {
                "nama_tab": "Kampanye Event",
                "kata": ["kampanye", "event", "akhir pekan", "weekend", "gajian", "payday", "tanggal kembar", "ramadan", "minggu depan", "kalender", "7 hari"],
                "regex": [],
            },
            "promo": {
                "nama_tab": "Aturan Promo & AOV",
                "kata": ["aov", "rata-rata belanja", "minimum belanja", "minimum transaksi", "aturan promo", "lolos cek margin", "dibeli bersama", "sering dibeli"],
                "regex": [],
            },
        },
    },
    ("marketing", "promo"): {
        "nama": "Aturan Promo & AOV",
        "bank_saran": "marketing_promo",
        "topik": "indikator AOV (rata-rata belanja), aturan promo bersyarat (min transaksi, min margin, maks diskon, hadiah gratis), pasangan dibeli bersama, dan diskon aman per produk",
        "kata_kunci": [
            "aov", "rata-rata belanja", "nilai belanja", "aturan promo", "konfigurasi",
            "minimum belanja", "minimum transaksi", "min belanja", "min transaksi",
            "promo", "bersyarat", "diskon", "maksimal diskon", "diskon aman", "margin",
            "lolos", "ditolak", "transaksi", "hadiah", "gratis", "pasangan",
            "dibeli bersama", "sering dibeli", "upsell", "simulasi", "simpan", "reset",
            "produk", "menu", "dimsum", "gyoza", "mentai", "keju",
        ],
        "blokir_fitur_lain": {
            "event": {
                "nama_tab": "Kampanye Event",
                "kata": ["kampanye", "event", "akhir pekan", "weekend", "gajian", "payday", "tanggal kembar", "ramadan", "minggu depan", "kalender", "7 hari"],
                "regex": [],
            },
            "bundling": {
                "nama_tab": "Bundling (GA)",
                "kata": ["paket bundling", "bundling 1", "bundling 2", "rekomendasi bundling", "gabungkan"],
                "regex": [],
            },
        },
    },
    ("marketing", "event"): {
        "nama": "Kampanye Event",
        "bank_saran": "marketing_event",
        "topik": "kampanye momentum event (Akhir Pekan, Payday/Gajian, Tanggal Kembar, Ramadan), menu terlaris/laba/margin saat event, dan kalender perkiraan 7 hari ke depan",
        "kata_kunci": [
            "kampanye", "event", "momentum", "akhir pekan", "weekend", "sabtu", "minggu",
            "gajian", "payday", "tanggal kembar", "ramadan", "minggu depan", "kalender",
            "7 hari", "perkiraan", "estimasi", "terlaris", "laba", "margin", "promo",
            "promosi", "ide", "rekomendasi", "menu", "produk", "historis", "momen",
        ],
        "blokir_fitur_lain": {
            "promo": {
                "nama_tab": "Aturan Promo & AOV",
                "kata": ["aov", "rata-rata belanja", "minimum belanja", "aturan promo", "lolos cek margin"],
                "regex": [],
            },
            "bundling": {
                "nama_tab": "Bundling (GA)",
                "kata": ["paket bundling", "bundling 1", "bundling 2", "diskon bundling"],
                "regex": [],
            },
        },
    },
    ("inventory", "stok"): {
        "nama": "Status Stok Bahan",
        "bank_saran": "inventory_stok",
        "topik": "status stok bahan baku di gudang (Kritis, Waspada, Aman), sisa stok aktual vs batas minimum, dan prioritas belanja restok",
        "kata_kunci": [
            "stok", "gudang", "status", "kritis", "waspada", "aman", "menipis",
            "minimum", "batas minimum", "sisa", "rasio", "restock", "belanja",
            "prioritas", "mendesak", "bermasalah", "bahan", "baku", "kemasan",
            "packaging", "box", "kulit", "daging", "ayam", "saus", "keju",
            "daun bawang", "mayo", "mayonnaise", "kategori", "ringkasan", "daftar",
        ],
        "blokir_fitur_lain": {
            "dampak": {
                "nama_tab": "Dampak Bahan (DFS)",
                "kata": ["varian terdampak", "menu terdampak", "dampak jika", "kalau habis", "tidak bisa dijual", "terpengaruh"],
                "regex": [r"\b(kalau|jika)\b.*\bhabis\b"],
            },
            "alokasi": {
                "nama_tab": "Alokasi Stand (EVO)",
                "kata": ["alokasi", "pembagian", "bagi ke", "kirim ke", "stand sp", "batu aji", "faktor ramai", "keramaian"],
                "regex": [r"\b\d+\s*pcs\b.*\b(sp|batu aji|stand|cabang)\b"],
            },
        },
    },
    ("inventory", "dampak"): {
        "nama": "Dampak Bahan (DFS)",
        "bank_saran": "inventory_dampak",
        "topik": "penelusuran menu dan varian produk yang terdampak apabila suatu bahan baku habis atau menipis, serta rasio stok bahan tersebut",
        "kata_kunci": [
            "dampak", "terdampak", "terpengaruh", "memengaruhi", "habis", "kosong",
            "tidak bisa dijual", "menu", "varian", "katalog", "bahan", "baku",
            "status", "kritis", "waspada", "aman", "stok", "minimum", "rasio",
            "box", "packaging", "kemasan", "kulit", "daging", "ayam", "saus",
            "keju", "daun bawang", "mayo", "mayonnaise", "berapa banyak", "daftar",
        ],
        "blokir_fitur_lain": {
            "alokasi": {
                "nama_tab": "Alokasi Stand (EVO)",
                "kata": ["alokasi", "pembagian", "bagi ke", "kirim ke", "stand sp", "batu aji", "faktor ramai", "keramaian"],
                "regex": [r"\b\d+\s*pcs\b.*\b(sp|batu aji|stand|cabang)\b"],
            },
        },
    },
    ("inventory", "alokasi"): {
        "nama": "Alokasi Stand (EVO)",
        "bank_saran": "inventory_alokasi",
        "topik": "rekomendasi pembagian alokasi produksi harian (pcs/paket) ke Stand SP dan Stand Batu Aji berdasarkan keramaian, estimasi laba harian, dan cek sisa stok bahan setelah produksi",
        "kata_kunci": [
            "alokasi", "pembagian", "bagi", "dibagi", "kirim", "stand", "cabang",
            "sp", "batu aji", "produksi", "dapur", "pcs", "paket", "ramai", "sepi",
            "normal", "padat", "faktor", "keramaian", "kapasitas", "porsi", "persen",
            "terlayani", "laba", "sisa", "minimum", "bahan", "beli", "belanja",
            "restock", "kritis", "waspada", "fokus", "khusus", "ideal", "rekomendasi",
            "naikkan", "turunkan", "461", "300", "600", "1000",
        ],
        "blokir_fitur_lain": {
            "dampak": {
                "nama_tab": "Dampak Bahan (DFS)",
                "kata": ["varian terdampak", "menu terdampak", "dampak jika", "pohon dampak"],
                "regex": [],
            },
        },
    },
    ("foodwaste", "bahan"): {
        "nama": "Bahan Terbuang",
        "bank_saran": "foodwaste_bahan",
        "topik": "perhitungan estimasi kerugian bahan baku yang terbuang (1 bahan atau multi-bahan), harga acuan bahan, tingkat keparahan kerugian, dan cara menekan pemborosan bahan",
        "kata_kunci": [
            "bahan", "baku", "terbuang", "buang", "basi", "rusak", "expired", "kadaluarsa",
            "kedaluwarsa", "rugi", "kerugian", "estimasi", "total", "harga", "acuan",
            "tingkat", "skor", "risiko", "gram", "kg", "ml", "liter", "pcs", "pack",
            "daging", "ayam", "kulit", "mayo", "mayonnaise", "saus", "keju", "daun bawang",
            "tepung", "minyak", "kemasan", "box", "pemborosan", "kurangi", "waste",
        ],
        "blokir_fitur_lain": {
            "produk": {
                "nama_tab": "Produk Terbuang",
                "kata": ["paket dimsum", "produk jadi", "nilai jual hilang", "komponen hpp", "tidak terjual"],
                "regex": [r"\b\d+\s*paket\b.*\b(dimsum|gyoza|mentai|original|keju)\b"],
            },
        },
    },
    ("foodwaste", "produk"): {
        "nama": "Produk Terbuang",
        "bank_saran": "foodwaste_produk",
        "topik": "perhitungan kerugian HPP produk jadi (Dimsum & Mentai) yang terbuang atau tidak terjual, komponen biaya HPP, potensi nilai jual yang hilang, dan cara mengurangi sisa menu",
        "kata_kunci": [
            "produk", "menu", "varian", "paket", "pcs", "terbuang", "buang", "tidak terjual",
            "tidak laku", "sisa", "gagal", "basi", "rusak", "rugi", "kerugian", "hpp",
            "biaya produksi", "komponen", "adonan", "kulit", "saus", "kemasan", "nilai jual",
            "omzet hilang", "tingkat", "skor", "risiko", "dimsum", "gyoza", "mentai",
            "original", "keju", "spicy", "family", "premium", "reguler", "kurangi", "waste",
        ],
        "blokir_fitur_lain": {
            "bahan": {
                "nama_tab": "Bahan Terbuang",
                "kata": ["daging paha", "daging ayam", "mayonnaise", "daun bawang"],
                "regex": [r"\b\d+\s*(gram|kg|ml|liter)\b"],
            },
        },
    },
    ("foodwaste", "rekomendasi"): {
        "nama": "Rekomendasi & Risiko",
        "bank_saran": "foodwaste_rekomendasi",
        "topik": "strategi pengurangan food waste (seluruh usaha, bahan tertentu, atau menu tertentu), penerapan FEFO, kontrol batch, dan peringkat risiko bahan baku & varian menu",
        "kata_kunci": [
            "rekomendasi", "saran", "strategi", "cara", "langkah", "tips", "kurangi",
            "mengurangi", "mencegah", "pencegahan", "tekan", "menekan", "risiko",
            "berisiko", "peringkat", "ranking", "skor", "tertinggi", "fefo", "batch",
            "pencatatan", "takaran", "penyimpanan", "waste", "food waste", "pemborosan",
            "bahan", "produk", "menu", "varian", "hpp", "daging", "ayam", "dimsum",
            "mentai", "keju", "original", "family", "premium", "reguler",
        ],
        "blokir_fitur_lain": {},
    },
}

KATA_LANJUTAN_KONTEKS = [
    "hasil", "tadi", "ini", "tersebut", "itu", "kenapa", "mengapa", "alasan",
    "alasannya", "penyebab", "faktor", "dampak", "dampaknya", "contoh", "contohnya",
    "jelaskan", "maksud", "maksudnya", "arti", "saran", "rekomendasi", "solusi",
    "solusinya", "strategi", "langkah", "cara", "tingkatkan", "perbaiki", "diapain",
    "balasnya", "kesimpulan", "ringkas", "detail", "rincian", "lanjut", "bagaimana",
    "gimana", "berapa", "apakah", "harus", "sebaiknya", "mau", "iya", "ya", "boleh", "oke",
]


def _cek_kelayakan_pertanyaan_terkunci(
    p_norm: str,
    agent_lock: str,
    riwayat: List[dict],
    ada_konteks_form: bool,
    feature_lock: Optional[str] = None,
) -> tuple[bool, Optional[str], Optional[str]]:
    """
    Memastikan pertanyaan tetap berada di domain agent dan sub-fitur (feature_lock) yang sedang dibuka.
    Mengembalikan (boleh_dijawab, agent_lain_yang_cocok, nama_tab_fitur_lain).
    """
    deteksi = _deteksi_agent_eksplisit(p_norm)
    if deteksi == "out_of_scope":
        return False, None, None

    kata_eksklusif_lain = {
        "foodwaste": ["food waste", "terbuang", "dibuang", "basi", "kadaluarsa", "kedaluwarsa", "fefo"],
        "recipe": ["resep", "takaran", "komposisi", "bahan pembatas", "stok saya"],
        "inventory": ["alokasi", "pembagian stand", "dampak bahan", "bahan habis", "restock", "stok gudang"],
        "marketing": ["bundling", "bundle", "aov", "payday", "tanggal kembar", "kampanye"],
        "sales": ["omzet", "omset", "prediksi penjualan", "prediksi permintaan", "riwayat penjualan", "batu aji", "stand sp"],
        "sentiment": ["sentimen", "ulasan", "review", "rating", "kepuasan pelanggan", "keluhan pelanggan"],
        "product": ["katalog", "simulasi harga", "varian baru", "margin kotor", "hpp", "harga"],
    }

    if agent_lock == "recipe":
        blok_resep_luar_konteks = {
            "foodwaste": [
                "pemborosan", "tidak terjual", "tingkat kerugian", "risiko tinggi jika tidak terjual",
                "berapa ruginya", "rugi kalau",
            ],
            "marketing": ["diskon", "potongan harga", "promo", "promosi"],
            "sales": [
                "terlaris", "paling laris", "paling banyak terjual",
                "agustus", "september", "perbandingan omzet",
            ],
            "sentiment": [
                "keluhan utama", "pujian positif", "komplain", "respon terbaik",
                "pelanggan yang kecewa", "pelanggan yang menulis", "pelayanan",
            ],
            "product": [
                "performa", "diminati", "dievaluasi", "belum terjual",
                "margin-nya", "margin ", "laba kotor", "paling menarik untuk paket",
                "ukuran isi berapa",
            ],
            "inventory": [
                "kritis", "waspada", "sisa stok", "terdampak", "terpengaruh", "di gudang",
                "segera dibeli", "direstok", "menipis", "mendekati batas minimum",
                "memengaruhi", "box packaging", "tidak bisa dijual", "saat ramai",
            ],
        }
        for ag_lain, daftar_kata in blok_resep_luar_konteks.items():
            if any(k in p_norm for k in daftar_kata) or (ag_lain == "product" and re.search(r"\b0\s*paket\b", p_norm)):
                return False, ag_lain, None

    for ag_lain, daftar_kata in kata_eksklusif_lain.items():
        if ag_lain != agent_lock and any(k in p_norm for k in daftar_kata):
            # Di Agent Sentiment boleh menyebut cabang Stand SP/Batu Aji
            if agent_lock == "sentiment" and ag_lain == "sales" and any(k in p_norm for k in ["batu aji", "stand sp"]):
                if not any(k in p_norm for k in ["omzet", "omset", "prediksi", "riwayat penjualan"]):
                    continue
            # Di Agent Inventory boleh menyebut cabang Stand SP/Batu Aji untuk alokasi produksi
            if agent_lock == "inventory" and ag_lain == "sales" and any(k in p_norm for k in ["batu aji", "stand sp"]):
                if not any(k in p_norm for k in ["omzet", "omset", "prediksi penjualan", "riwayat penjualan"]):
                    continue
            # Di Agent Recipe boleh menyebut stok gudang, restock, atau bahan habis dalam konteks produksi/resep
            if agent_lock == "recipe" and ag_lain == "inventory":
                blok_inv = [
                    "alokasi", "pembagian stand", "dampak bahan", "varian terdampak",
                    "menu terdampak", "terdampak", "terpengaruh", "stand sp", "batu aji",
                    "kritis", "waspada", "sisa stok", "menipis", "mendekati batas minimum",
                    "ringkasan seluruh bahan", "paling aman di gudang", "segera dibeli",
                    "mendesak untuk direstok", "box packaging", "tidak bisa dijual",
                    "memengaruhi", "di gudang saat ini", "saat ramai",
                ]
                if not any(k in p_norm for k in blok_inv):
                    continue
            # Di Sentiment, Marketing, & Food Waste boleh bahas aspek harga (dan khusus Food Waste boleh bahas HPP)
            if agent_lock in ("sentiment", "marketing", "foodwaste") and ag_lain == "product":
                blok_prod = ["katalog", "simulasi harga", "varian baru", "margin kotor"]
                if agent_lock != "foodwaste":
                    blok_prod.append("hpp")
                if not any(k in p_norm for k in blok_prod):
                    continue
            return False, ag_lain, None

    # 1. Mode kunci per sub-fitur (tab)
    feat_info = INFO_FEATURE_LOCK.get((agent_lock, feature_lock or ""))
    if feat_info:
        for _, aturan in (feat_info.get("blokir_fitur_lain") or {}).items():
            kena_kata = any(k in p_norm for k in aturan.get("kata", []))
            kena_regex = any(re.search(rx, p_norm) for rx in aturan.get("regex", []))
            if kena_kata or kena_regex:
                return False, None, aturan["nama_tab"]

        if agent_lock == "recipe" and deteksi is not None and deteksi not in ("recipe", "inventory"):
            return False, deteksi, None

        cocok_feat = any(k in p_norm for k in feat_info.get("kata_kunci", []))
        if cocok_feat:
            return True, None, None
        if (
            agent_lock == "product"
            and feature_lock == "simulate"
            and ada_konteks_form
            and re.search(r"\b\d{2,3}(?:\s*\d{3}|\s*(?:rb|ribu|k))\b", p_norm)
        ):
            return True, None, None
        if (ada_konteks_form or riwayat) and len(p_norm.split()) <= 18 and any(k in p_norm for k in KATA_LANJUTAN_KONTEKS):
            return True, None, None
        if deteksi is not None and deteksi != agent_lock:
            return False, deteksi, None
        return False, None, None

    # 2. Mode kunci per agent biasa
    if deteksi == agent_lock:
        return True, None, None

    info = INFO_AGENT_LOCK.get(agent_lock, {})
    cocok_lock = any(k in p_norm for k in info.get("kata_kunci", []))

    if agent_lock == "sentiment" and cocok_lock:
        return True, None, None

    if deteksi is not None and deteksi != agent_lock:
        if not cocok_lock:
            return False, deteksi, None
        return True, None, None

    if cocok_lock:
        return True, None, None

    if (ada_konteks_form or riwayat) and len(p_norm.split()) <= 18 and any(k in p_norm for k in KATA_LANJUTAN_KONTEKS):
        return True, None, None

    return False, None, None


@app.post("/api/chat")
def chat_endpoint(req: ChatRequest):
    pesan = req.pesan.strip()
    riwayat = req.riwayat or []
    p_norm = normalisasi_bahasa_chat(pesan)
    agent_lock = (req.agent_lock or "").strip().lower() or None
    feature_lock = (req.feature_lock or "").strip().lower() or None
    konteks_form = (req.konteks_form or "").strip()

    aktif = list(AGENT_REGISTRY.keys())

    # MODE TERKUNCI PER HALAMAN AGENT (DAN OPSIONAL PER TAB / FUNGSI)
    if agent_lock and agent_lock in AGENT_REGISTRY:
        info_lock = INFO_AGENT_LOCK.get(agent_lock, {"nama": f"Agent {agent_lock.title()}", "topik": "topik agent ini"})
        feat_info = INFO_FEATURE_LOCK.get((agent_lock, feature_lock or ""))

        nama_ruang = f"{info_lock['nama']} ({feat_info['nama']})" if feat_info else info_lock["nama"]
        topik_ruang = feat_info["topik"] if feat_info else info_lock["topik"]
        bank_saran_key = feat_info["bank_saran"] if feat_info else agent_lock

        kata_sapa = {"halo", "hai", "hi", "hello", "pagi", "siang", "sore", "malam", "tes", "test", "ping"}
        kata_thanks = {"makasih", "terima kasih", "thanks", "oke", "ok", "sip", "mantap"}
        if p_norm in kata_sapa:
            return {
                "jawaban": (
                    f"Halo Owner! Dimsy sudah baca hasil yang baru kamu jalankan di {nama_ruang}. "
                    f"Ada yang ingin kamu tanyakan atau dalami seputar {topik_ruang}?"
                ),
                "agent_label": nama_ruang,
                "saran_lanjutan": campur_saran_multi_agent(bank_saran_key, [bank_saran_key], p_norm, riwayat),
            }
        if p_norm in kata_thanks:
            return {
                "jawaban": "Sama-sama Owner! Kalau masih ada yang mau ditanyakan dari hasil di atas, langsung ketik saja ya.",
                "agent_label": nama_ruang,
                "saran_lanjutan": campur_saran_multi_agent(bank_saran_key, [bank_saran_key], p_norm, riwayat),
            }

        boleh, agent_lain, tab_fitur_lain = _cek_kelayakan_pertanyaan_terkunci(
            p_norm=p_norm,
            agent_lock=agent_lock,
            riwayat=riwayat,
            ada_konteks_form=bool(konteks_form),
            feature_lock=feature_lock,
        )

        if not boleh:
            if tab_fitur_lain:
                pesan_tolak = (
                    f"Mohon maaf ya Owner, Dimsy belum bisa membantu itu di kolom chat {feat_info['nama']}. "
                    f"Pertanyaan tersebut lebih pas kalau kamu tanyakan langsung di tab {tab_fitur_lain} biar jawabannya tepat. "
                    f"Kalau di sini, Dimsy siap banget bantu bahas {topik_ruang} dari hasil yang sedang dibuka."
                )
            elif agent_lain and agent_lain in INFO_AGENT_LOCK:
                nama_lain = INFO_AGENT_LOCK[agent_lain]["nama"]
                pesan_tolak = (
                    f"Mohon maaf ya Owner, Dimsy belum bisa membantu itu di {nama_ruang}. "
                    f"Pertanyaan tersebut lebih pas kalau kamu tanyakan langsung di {nama_lain} biar jawabannya akurat. "
                    f"Kalau di sini, Dimsy khusus membantu membahas {topik_ruang}."
                )
            else:
                pesan_tolak = (
                    f"Mohon maaf ya Owner, Dimsy belum bisa membantu itu. "
                    f"Di {nama_ruang}, Dimsy khusus menemani kamu membahas {topik_ruang} untuk Dapoyumya saja. "
                    f"Coba tanyakan hal yang berkaitan dengan hasil di atas ya!"
                )
            return {
                "jawaban": pesan_tolak,
                "agent_label": f"{nama_ruang} - Di Luar Cakupan",
                "saran_lanjutan": campur_saran_multi_agent(bank_saran_key, [bank_saran_key], p_norm, riwayat),
            }

        bagian_konteks = []
        if feat_info:
            bagian_konteks.append(
                f"[Fokus tab aktif: {feat_info['nama']} (mode={feature_lock}) — jawab HANYA sesuai pertanyaan Owner dan tetap dalam cakupan {topik_ruang}]"
            )
        if konteks_form:
            bagian_konteks.append(
                f"[Konteks hasil form yang baru dijalankan Owner di {nama_ruang}: {konteks_form}]"
            )

        pesan_ke_agent = (
            "\n".join(bagian_konteks) + f"\nPertanyaan Owner: {pesan}"
            if bagian_konteks
            else pesan
        )

        hasil = jalankan_agent_chat(
            target_agent=agent_lock,
            pesan=pesan_ke_agent,
            p_norm=p_norm,
            riwayat=riwayat,
        )
        jawaban_bersih = bersihkan_format_jawaban(hasil.get("jawaban", ""))
        hasil["jawaban"] = jawaban_bersih
        hasil["agent_label"] = hasil.get("agent_label") or tentukan_label_agent(agent_lock, p_norm, jawaban_bersih)

        # Jika sedang di sub-fitur terkunci (Katalog / Diagnosis / Simulasi),
        # pakai murni bank saran khusus tab tersebut agar 100% sinkron dan tidak bocor antar tab
        saran_llm_valid = []
        if not feat_info:
            for s in hasil.get("saran_lanjutan", []) or []:
                ok_saran, _, _ = _cek_kelayakan_pertanyaan_terkunci(
                    p_norm=normalisasi_bahasa_chat(s),
                    agent_lock=agent_lock,
                    riwayat=riwayat,
                    ada_konteks_form=True,
                    feature_lock=feature_lock,
                )
                if ok_saran:
                    saran_llm_valid.append(s)

        hasil["saran_lanjutan"] = campur_saran_multi_agent(
            agent_saat_ini=bank_saran_key,
            agent_aktif=[bank_saran_key],
            p_norm=p_norm,
            riwayat=riwayat,
            saran_prioritas=saran_llm_valid,
        )
        return hasil

    # MODE GLOBAL (DEFAULT / NON-LOCK)
    sapaan = cek_sapaan_atau_tes(p_norm, riwayat)
    if sapaan:
        return sapaan

    target_agent = deteksi_tujuan_agent(p_norm, riwayat)

    if target_agent == "out_of_scope":
        return {
            "jawaban": (
                "Mohon maaf ya Owner, Dimsy belum bisa membantu itu karena berada di luar cakupan bisnis Dapoyumya. "
                "Dimsy hanya bisa menemani kamu membahas seputar operasional Dimsum Dapoyumya seperti katalog produk, resep, stok gudang, food waste, penjualan, promo, dan ulasan pelanggan ya!"
            ),
            "agent_label": tentukan_label_agent("out_of_scope", p_norm),
            "saran_lanjutan": campur_saran_multi_agent("product", aktif, p_norm, riwayat),
        }

    if target_agent not in AGENT_REGISTRY:
        return {
            "jawaban": "Mohon maaf ya Owner, Dimsy belum bisa membantu modul tersebut saat ini.",
            "agent_label": tentukan_label_agent(target_agent, p_norm),
            "saran_lanjutan": campur_saran_multi_agent("product", aktif, p_norm, riwayat),
        }

    hasil = jalankan_agent_chat(
        target_agent=target_agent,
        pesan=pesan,
        p_norm=p_norm,
        riwayat=riwayat,
    )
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


# =====================================================================
# ENDPOINT TERSTRUKTUR — MELALUI MASTER LANGGRAPH ORCHESTRATOR
# =====================================================================
@app.get("/api/resep/products")
def api_resep_products():
    return jalankan_agent_structured("recipe", "products")


@app.get("/api/resep/overview")
def api_resep_overview():
    return jalankan_agent_structured("recipe", "overview")


@app.get("/api/resep/stock")
def api_resep_stock():
    return jalankan_agent_structured("recipe", "stock")


@app.post("/api/resep/structured")
def api_resep_structured(payload: Dict[str, Any]):
    return jalankan_agent_structured("recipe", "structured", payload)


@app.post("/api/resep/simulate-manual")
def api_resep_simulate_manual(payload: Dict[str, Any]):
    return jalankan_agent_structured("recipe", "simulate_manual", payload)


@app.get("/api/produk/catalog")
def api_produk_catalog(
    kategori: Optional[str] = None,
    q: Optional[str] = None,
    kata_kunci: Optional[str] = None,
    max_harga: Optional[int] = None,
):
    return jalankan_agent_structured(
        "product",
        "catalog",
        {
            "kategori": kategori,
            "kata_kunci": kata_kunci or q,
            "max_harga": max_harga,
        },
    )


@app.post("/api/produk/simulate")
def api_produk_simulate(payload: Dict[str, Any]):
    return jalankan_agent_structured("product", "simulate", payload)


@app.get("/api/sales/overview")
def api_sales_overview(bulan: Optional[str] = None):
    return jalankan_agent_structured("sales", "overview", {"bulan": bulan})


@app.get("/api/sales/history")
def api_sales_history(tanggal: Optional[str] = None, produk: Optional[str] = None):
    return jalankan_agent_structured("sales", "history", {"tanggal": tanggal, "produk": produk})


@app.get("/api/sales/top")
def api_sales_top(
    tempat: Optional[str] = None,
    bulan: Optional[str] = None,
    top: int = 10,
):
    return jalankan_agent_structured("sales", "top", {"tempat": tempat, "bulan": bulan, "top": top})


@app.post("/api/sales/predict")
def api_sales_predict(payload: Dict[str, Any]):
    return jalankan_agent_structured("sales", "predict", payload)


@app.get("/api/foodwaste/overview")
def api_foodwaste_overview():
    return jalankan_agent_structured("foodwaste", "overview")


@app.post("/api/foodwaste/check-bahan")
def api_foodwaste_check_bahan(payload: Dict[str, Any]):
    return jalankan_agent_structured("foodwaste", "check_bahan", payload)


@app.post("/api/foodwaste/check-produk")
def api_foodwaste_check_produk(payload: Dict[str, Any]):
    return jalankan_agent_structured("foodwaste", "check_produk", payload)


@app.get("/api/foodwaste/recommend")
def api_foodwaste_recommend(
    focus_type: Optional[str] = None,
    focus_value: Optional[str] = None,
):
    return jalankan_agent_structured(
        "foodwaste",
        "recommend",
        {"focus_type": focus_type, "focus_value": focus_value},
    )


@app.get("/api/inventori/overview")
def api_inventori_overview():
    return jalankan_agent_structured("inventory", "overview")


@app.get("/api/inventori/impact")
def api_inventori_impact(
    id_bahan: Optional[str] = None,
    q: Optional[str] = None,
):
    return jalankan_agent_structured(
        "inventory",
        "impact",
        {"id_bahan": id_bahan, "nama_bahan": q},
    )


@app.post("/api/inventori/allocate")
def api_inventori_allocate(payload: Dict[str, Any]):
    return jalankan_agent_structured("inventory", "allocate", payload)


@app.get("/api/sentimen/overview")
def api_sentimen_overview():
    return jalankan_agent_structured("sentiment", "overview")


@app.post("/api/sentimen/analyze")
def api_sentimen_analyze(payload: Dict[str, Any]):
    return jalankan_agent_structured("sentiment", "analyze", payload)


@app.get("/api/marketing/overview")
def api_marketing_overview():
    return jalankan_agent_structured("marketing", "overview")


@app.post("/api/marketing/bundling")
def api_marketing_bundling(payload: Dict[str, Any]):
    return jalankan_agent_structured("marketing", "bundling", payload)


@app.post("/api/marketing/discount")
def api_marketing_discount(payload: Dict[str, Any]):
    return jalankan_agent_structured("marketing", "discount", payload)


@app.post("/api/marketing/promo")
def api_marketing_promo(payload: Dict[str, Any]):
    return jalankan_agent_structured("marketing", "promo", payload)


@app.get("/api/marketing/event")
def api_marketing_event(event: Optional[str] = "weekend"):
    return jalankan_agent_structured("marketing", "event", {"event": event})