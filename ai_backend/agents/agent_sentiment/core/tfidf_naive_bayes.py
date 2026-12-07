"""
Agent Sentimen — Modul Inti 1: Text Preprocessing + TF-IDF + Multinomial Naive Bayes
Melatih model klasifikasi sentimen langsung dari data ulasan di MySQL 'dimsy'
(mengikuti konfigurasi terbaik Nabila: stem=False, ngram=(1,1), alpha=0.5, fit_prior=False).
"""
from __future__ import annotations

import re
from functools import lru_cache
from typing import Any, Dict

import pandas as pd
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.naive_bayes import MultinomialNB

LABEL = ["Negatif", "Netral", "Positif"]

# Frasa multi-kata santai yang dinormalisasi sebelum tokenisasi
FRASA_SLANG = {
    "b aja": "biasa saja",
    "biasa aja": "biasa saja",
    "so so": "biasa saja",
    "ga enak": "tidak enak",
    "gak enak": "tidak enak",
    "gk enak": "tidak enak",
    "nggak enak": "tidak enak",
    "ngga enak": "tidak enak",
    "ga puas": "tidak puas",
    "gak puas": "tidak puas",
    "gk puas": "tidak puas",
    "ga sesuai": "tidak sesuai",
    "gak sesuai": "tidak sesuai",
    "gk sesuai": "tidak sesuai",
    "ga ramah": "tidak ramah",
    "gak ramah": "tidak ramah",
    "ga rapi": "tidak rapi",
    "gak rapi": "tidak rapi",
    "ga pedes": "tidak pedas",
    "gak pedes": "tidak pedas",
    "ga pedas": "tidak pedas",
    "gak pedas": "tidak pedas",
    "kurang pedes": "kurang pedas",
    "kurang mateng": "kurang matang",
    "kurang anget": "kurang hangat",
    "kurang gede": "kurang besar",
    "kurang banyak": "kurang banyak",
    "worth it": "layak",
    "repeat order": "beli lagi",
}

# Kamus slang, singkatan chat, dan typo umum bahasa Indonesia + konteks F&B
KAMUS_SLANG = {
    # --- Negasi & gabungan "ga/gak" ---
    "nggak": "tidak",
    "ngga": "tidak",
    "ngak": "tidak",
    "gak": "tidak",
    "ga": "tidak",
    "enggak": "tidak",
    "engga": "tidak",
    "gk": "tidak",
    "tdk": "tidak",
    "kagak": "tidak",
    "kaga": "tidak",
    "ndak": "tidak",
    "nda": "tidak",
    "gabisa": "tidak bisa",
    "gakbisa": "tidak bisa",
    "gkbisa": "tidak bisa",
    "gbs": "tidak bisa",
    "gbsa": "tidak bisa",
    "gada": "tidak ada",
    "gda": "tidak ada",
    "gaada": "tidak ada",
    "gakada": "tidak ada",
    "gatau": "tidak tahu",
    "gtw": "tidak tahu",
    "gaenak": "tidak enak",
    "gakenak": "tidak enak",
    "gkenak": "tidak enak",
    "gajelas": "tidak jelas",
    "gjls": "tidak jelas",
    "gasuka": "tidak suka",
    "gaksuka": "tidak suka",
    "gksuka": "tidak suka",
    "gamau": "tidak mau",
    "gkmau": "tidak mau",
    "gacocok": "tidak cocok",
    "gakcocok": "tidak cocok",
    "gapuas": "tidak puas",
    "gkpuas": "tidak puas",
    "gapapa": "tidak apa",
    "gakpapa": "tidak apa",
    "gpp": "tidak apa",
    "bkn": "bukan",
    "blm": "belum",
    "blum": "belum",
    "blom": "belum",

    # --- Singkatan chat, penegas, & kata sambung ---
    "yg": "yang",
    "dgn": "dengan",
    "dg": "dengan",
    "sm": "sama",
    "sma": "sama",
    "utk": "untuk",
    "bwt": "buat",
    "krn": "karena",
    "krna": "karena",
    "karna": "karena",
    "soalnya": "karena",
    "slnya": "karena",
    "tp": "tapi",
    "tpi": "tapi",
    "ttp": "tetap",
    "tetep": "tetap",
    "kl": "kalau",
    "klo": "kalau",
    "kalo": "kalau",
    "klu": "kalau",
    "klau": "kalau",
    "trs": "terus",
    "trus": "terus",
    "jd": "jadi",
    "jdi": "jadi",
    "jg": "juga",
    "jga": "juga",
    "aj": "saja",
    "aja": "saja",
    "ajah": "saja",
    "doang": "saja",
    "cm": "cuma",
    "cmn": "cuma",
    "cma": "cuma",
    "cuman": "cuma",
    "hny": "hanya",
    "udh": "sudah",
    "udah": "sudah",
    "sdh": "sudah",
    "dah": "sudah",
    "skrg": "sekarang",
    "skg": "sekarang",
    "skrang": "sekarang",
    "td": "tadi",
    "tdi": "tadi",
    "lg": "lagi",
    "lgi": "lagi",
    "dl": "dulu",
    "dlu": "dulu",
    "bgt": "banget",
    "bngt": "banget",
    "bgtu": "begitu",
    "sgt": "sangat",
    "skali": "sekali",
    "skli": "sekali",
    "bnr": "benar",
    "bener": "benar",
    "beneran": "benar",
    "bnran": "benar",
    "emg": "memang",
    "emang": "memang",
    "mmg": "memang",
    "kek": "seperti",
    "kyk": "seperti",
    "kyak": "seperti",
    "kayak": "seperti",
    "kayaknya": "sepertinya",
    "kyknya": "sepertinya",
    "kyakny": "sepertinya",
    "gt": "begitu",
    "gtu": "begitu",
    "gitu": "begitu",
    "gn": "begini",
    "gni": "begini",
    "gini": "begini",
    "gmn": "bagaimana",
    "gmna": "bagaimana",
    "gmana": "bagaimana",
    "gimana": "bagaimana",
    "knp": "kenapa",
    "knpa": "kenapa",
    "brp": "berapa",
    "brpa": "berapa",
    "ap": "apa",
    "apaan": "apa",
    "mn": "mana",
    "mna": "mana",
    "org": "orang",
    "orng": "orang",
    "pdhl": "padahal",
    "padhal": "padahal",
    "msh": "masih",
    "msih": "masih",
    "bs": "bisa",
    "bsa": "bisa",
    "dpt": "dapat",
    "dapet": "dapat",
    "pke": "pakai",
    "pake": "pakai",
    "pkai": "pakai",
    "bnyk": "banyak",
    "byk": "banyak",
    "dikit": "sedikit",
    "sdkt": "sedikit",
    "bbrp": "beberapa",
    "krg": "kurang",
    "krng": "kurang",
    "lbh": "lebih",
    "agk": "agak",
    "ckp": "cukup",
    "cukup": "cukup",
    "sdg": "sedang",
    "sy": "saya",
    "ak": "aku",
    "aq": "aku",
    "km": "kamu",
    "yaudah": "sudah",
    "yudah": "sudah",
    "ywdh": "sudah",
    "maf": "maaf",

    # --- Rasa, tekstur, suhu, porsi, & produk F&B ---
    "dimsun": "dimsum",
    "dimsumnya": "dimsum",
    "saos": "saus",
    "saosnya": "saus",
    "sausnya": "saus",
    "mentainya": "mentai",
    "kejunya": "keju",
    "mozarela": "mozarella",
    "pedes": "pedas",
    "pds": "pedas",
    "pedesnya": "pedas",
    "kepedesan": "terlalu pedas",
    "kepedasan": "terlalu pedas",
    "enk": "enak",
    "uenak": "enak",
    "endul": "enak",
    "mantul": "mantap",
    "mantab": "mantap",
    "mntp": "mantap",
    "lzt": "lezat",
    "grh": "gurih",
    "krimi": "creamy",
    "krimy": "creamy",
    "jusi": "juicy",
    "mpuk": "empuk",
    "lmbt": "lembut",
    "krispi": "renyah",
    "crispy": "renyah",
    "garing": "renyah",
    "anget": "hangat",
    "pns": "panas",
    "dngn": "dingin",
    "adem": "dingin",
    "seger": "segar",
    "fresh": "segar",
    "fres": "segar",
    "keasinan": "terlalu asin",
    "kemanisan": "terlalu manis",
    "hmbr": "hambar",
    "pait": "pahit",
    "asem": "asam",
    "kecut": "asam",
    "anyir": "amis",
    "krs": "keras",
    "benyek": "lembek",
    "seret": "kering",
    "mateng": "matang",
    "kcl": "kecil",
    "kcil": "kecil",
    "bsr": "besar",
    "gede": "besar",
    "gendut": "besar",
    "padet": "padat",
    "tebel": "tebal",
    "pelit": "sedikit",
    "full": "penuh",

    # --- Kemasan, pengiriman, layanan, harga, & penilaian ---
    "kmsn": "kemasan",
    "kemasannya": "kemasan",
    "bungkusnya": "bungkus",
    "packing": "kemasan",
    "paking": "kemasan",
    "peking": "kemasan",
    "packaging": "kemasan",
    "boks": "box",
    "penyet": "penyok",
    "rsk": "rusak",
    "robek": "sobek",
    "tmph": "tumpah",
    "belepotan": "tumpah",
    "berantakan": "rusak",
    "rapih": "rapi",
    "layanannya": "layanan",
    "pelayanannya": "pelayanan",
    "service": "pelayanan",
    "servis": "pelayanan",
    "rmh": "ramah",
    "judes": "jutek",
    "lma": "lama",
    "lelet": "lama",
    "lemot": "lama",
    "lambat": "lama",
    "cepet": "cepat",
    "cpt": "cepat",
    "gercep": "cepat",
    "kilat": "cepat",
    "antri": "antre",
    "hrg": "harga",
    "harganya": "harga",
    "mhl": "mahal",
    "kemahalan": "terlalu mahal",
    "pricy": "mahal",
    "pricey": "mahal",
    "mrh": "murah",
    "worthit": "layak",
    "kcw": "kecewa",
    "nyesel": "menyesal",
    "zonk": "kecewa",
    "jlk": "jelek",
    "payah": "buruk",
    "bgs": "bagus",
    "bgus": "bagus",
    "keren": "bagus",
    "sk": "suka",
    "nagih": "ketagihan",
    "fav": "favorit",
    "fave": "favorit",
    "recommended": "rekomendasi",
    "rekomen": "rekomendasi",
    "rekomended": "rekomendasi",
    "std": "standar",
    "baja": "biasa saja",
    "lmyn": "lumayan",
    "mayan": "lumayan",
    "ok": "oke",
    "okelah": "oke",
    "sip": "bagus",
    "best": "bagus",
    "top": "bagus",
}

# Kata penting yang DILARANG dihapus oleh stopword list
KATA_PENTING = {
    # Negasi, kontras, & penguat
    "tidak", "tak", "bukan", "belum", "kurang", "tapi", "tetapi", "namun",
    "sangat", "banget", "agak", "cukup", "lebih", "hanya", "cuma",
    "masih", "terlalu", "sekali", "paling", "pas", "saja",

    # Penilaian umum & kualitas
    "baik", "bagus", "jelek", "buruk", "mantap", "oke", "lumayan", "standar",
    "biasa", "puas", "memuaskan", "kecewa", "menyesal", "suka", "cocok",
    "layak", "rekomendasi", "favorit", "langganan", "ketagihan", "sesuai",
    "benar", "jelas", "mudah", "penting", "konsisten", "berubah", "beda",
    "sedikit", "banyak", "besar", "kecil", "panjang", "lama", "cepat",
    "amat", "mungkin", "kemungkinan", "akhirnya", "naik", "asal", "hampir",
    "pasti", "sempat", "tetap", "lagi", "beli",

    # Aspek rasa, tekstur, suhu, & porsi makanan
    "rasa", "enak", "lezat", "nikmat", "gurih", "creamy", "lumer", "juicy",
    "pedas", "manis", "asin", "hambar", "tawar", "pahit", "asam", "basi",
    "amis", "bau", "aroma", "tekstur", "empuk", "lembut", "renyah", "alot",
    "keras", "lembek", "kering", "berminyak", "gosong", "mentah", "matang",
    "hangat", "panas", "dingin", "segar", "saus", "porsi", "tipis", "tebal",
    "padat", "penuh", "kualitas",

    # Aspek kemasan, pelayanan, & harga
    "kemasan", "box", "bungkus", "penyok", "rusak", "sobek", "bocor",
    "tumpah", "rapi", "aman", "bersih", "kotor", "higienis", "pelayanan",
    "layanan", "ramah", "sopan", "jutek", "galak", "cuek", "antre",
    "harga", "mahal", "murah", "terjangkau",
}

_STOPWORD_FALLBACK = {
    "yang", "dan", "di", "ke", "dari", "ini", "itu", "dengan", "untuk", "pada",
    "adalah", "sebagai", "dalam", "juga", "atau", "ada", "oleh", "saya", "aku",
    "kami", "kita", "mereka", "dia", "nya", "sudah", "telah", "akan", "bisa",
    "dapat", "karena", "jika", "bila", "saat", "ketika", "kalau", "jadi", "agar",
    "supaya", "pun", "lah", "kah", "dong", "deh", "nih", "kok", "sama", "sih", "tuh",
} - KATA_PENTING


def _muat_stopword() -> set:
    try:
        import nltk
        from nltk.corpus import stopwords

        try:
            daftar = set(stopwords.words("indonesian"))
        except LookupError:
            nltk.download("stopwords", quiet=True)
            daftar = set(stopwords.words("indonesian"))
        return daftar - KATA_PENTING
    except Exception:
        return set(_STOPWORD_FALLBACK)


STOPWORD = _muat_stopword()

try:
    from Sastrawi.Stemmer.StemmerFactory import StemmerFactory

    _STEMMER = StemmerFactory().create_stemmer()
except Exception:
    _STEMMER = None


@lru_cache(maxsize=None)
def _stem_kata(kata: str) -> str:
    return _STEMMER.stem(kata) if _STEMMER is not None else kata


def preprocess_teks(teks: str, stem: bool = False) -> str:
    """Case folding -> pembersihan -> normalisasi huruf berulang -> frasa & slang -> stopword -> stemming (opsional)."""
    t = str(teks or "").lower()
    t = re.sub(r"[^a-z\s]", " ", t)
    t = re.sub(r"\s+", " ", t).strip()
    # Ringkas huruf berulang 3+ kali (mis. "enakkkk" -> "enak", "pedessss" -> "pedes" -> "pedas")
    t = re.sub(r"([a-z])\1{2,}", r"\1", t)

    for frasa, ganti in FRASA_SLANG.items():
        if frasa in t:
            t = re.sub(rf"\b{re.escape(frasa)}\b", ganti, t)

    tokens = []
    for w in t.split():
        mapped = KAMUS_SLANG.get(w, w)
        tokens.extend(mapped.split())

    tokens = [w for w in tokens if w not in STOPWORD]
    if stem:
        tokens = [_stem_kata(w) for w in tokens]
    return " ".join(tokens)


def _kunci_template(teks: str, nama_produk: str) -> str:
    """Mencegah data leakage dari template ulasan yang hanya berbeda nama produk atau angka."""
    t = re.sub(re.escape(str(nama_produk or "")), "PRODUK", str(teks or ""), flags=re.IGNORECASE)
    t = re.sub(r"\d+", "N", t)
    return t.strip().lower()


class SentimentNBModel:
    """Model TF-IDF + Multinomial Naive Bayes yang dilatih langsung dari data ulasan MySQL."""

    def __init__(self, stem: bool = False, ngram: tuple = (1, 1), alpha: float = 0.5, fit_prior: bool = False):
        self.stem = stem
        self.ngram = ngram
        self.alpha = alpha
        self.fit_prior = fit_prior
        self.vectorizer: TfidfVectorizer | None = None
        self.model: MultinomialNB | None = None
        self.n_template_latih: int = 0
        self.siap: bool = False

    def latih(self, df_ulasan: pd.DataFrame, df_produk: pd.DataFrame) -> bool:
        if df_ulasan is None or df_ulasan.empty:
            self.siap = False
            return False

        df = df_ulasan.copy()
        col_label = "sentimen_aktual" if "sentimen_aktual" in df.columns else "sentimen"
        df = df[df[col_label].isin(LABEL)].copy()
        if len(df) < 6 or df[col_label].nunique() < 2:
            self.siap = False
            return False

        if "nama_produk" not in df.columns and df_produk is not None and not df_produk.empty:
            prod_map = df_produk.set_index("id_produk")["nama_produk"].to_dict()
            df["nama_produk"] = df["id_produk"].map(prod_map).fillna("")
        elif "nama_produk" not in df.columns:
            df["nama_produk"] = ""

        df["kunci"] = df.apply(lambda r: _kunci_template(r["teks_ulasan"], r["nama_produk"]), axis=1)
        data = df.drop_duplicates(subset="kunci").copy()
        data["teks_bersih"] = data["teks_ulasan"].apply(lambda x: preprocess_teks(x, stem=self.stem))
        data = data[data["teks_bersih"].str.strip() != ""].copy()

        if len(data) < 6:
            self.siap = False
            return False

        self.vectorizer = TfidfVectorizer(ngram_range=self.ngram)
        x_tfidf = self.vectorizer.fit_transform(data["teks_bersih"])
        self.model = MultinomialNB(alpha=self.alpha, fit_prior=self.fit_prior)
        self.model.fit(x_tfidf, data[col_label])
        self.n_template_latih = len(data)
        self.siap = True
        return True

    def bersihkan(self, teks_ulasan: str) -> str:
        return preprocess_teks(teks_ulasan, stem=self.stem)

    def prediksi(self, teks_bersih: str) -> Dict[str, Any]:
        if not self.siap or self.vectorizer is None or self.model is None:
            return {"dikenali": False, "error": "Model sentimen belum siap karena data ulasan awal belum ditemukan."}

        x = self.vectorizer.transform([teks_bersih])
        if x.nnz == 0:
            return {"dikenali": False}

        proba = self.model.predict_proba(x)[0]
        idx = int(proba.argmax())
        return {
            "dikenali": True,
            "sentimen_prediksi": str(self.model.classes_[idx]),
            "skor_keyakinan": round(float(proba[idx]), 4),
            "probabilitas": {str(c): round(float(p), 4) for c, p in zip(self.model.classes_, proba)},
        }