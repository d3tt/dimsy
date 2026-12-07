"""
Agent Food Waste — Modul Inti 2: Waste Analyzer & Recommendation Engine
Mencakup tepat 3 fitur utama:
  a. Ingredient Waste Check (kerugian bahan baku terbuang)
  b. Product Waste Check (kerugian produk Dimsum & Mentai terbuang)
  c. Waste Reduction Recommendation (rekomendasi umum / per bahan / per produk berbasis Fuzzy Logic)
"""
from __future__ import annotations

import difflib
import re
from typing import Any, Dict, List, Optional

import pandas as pd

from ai_backend.agents.agent_foodwaste.core.fuzzy_logic import (
    hitung_risiko_bahan_fuzzy,
    hitung_risiko_produk_fuzzy,
    hitung_severity_fuzzy,
    label_risiko,
)

UNIT_RE = "kilogram|kilo|kg|gram|gr|g|liter|ml|l|pcs|buah|butir|pack|paket|porsi|box|botol|bungkus|lembar|pasang|ikat|papan"
NUMWORDS = {
    "setengah": "0.5", "seperempat": "0.25", "satu": "1", "dua": "2", "tiga": "3",
    "empat": "4", "lima": "5", "enam": "6", "tujuh": "7", "delapan": "8",
    "sembilan": "9", "sepuluh": "10", "sebelas": "11", "seratus": "100",
}


def rp(x: float) -> str:
    return "Rp" + f"{int(round(float(x))):,}".replace(",", ".")


def num(s: str) -> float:
    s = str(s).strip()
    if re.fullmatch(r"\d{1,3}(\.\d{3})+", s):
        return float(s.replace(".", ""))
    return float(s.replace(",", "."))


def nice(n: str) -> str:
    """'Daging Paha Giling (Premium)' -> 'daging paha giling premium'."""
    n = re.sub(r"\s*\(isi[^)]*\)", "", str(n), flags=re.I)
    return re.sub(r"\s+", " ", re.sub(r"[()]", " ", n)).strip().lower()


def _safe_float(val: Any, default: float = 0.0) -> float:
    try:
        if val is None or (isinstance(val, float) and pd.isna(val)):
            return default
        return float(val)
    except Exception:
        return default


def _infer_unit_beli(raw_unit_beli: Any, unit_pakai: str, isi_per_beli: float) -> str:
    s = str(raw_unit_beli or "").strip().lower()
    if s and s not in ("nan", "none", "-", "0", "0.0") and not re.fullmatch(r"\d+(?:\.\d+)?", s):
        return s
    if unit_pakai == "gram" and abs(isi_per_beli - 1000) <= 1:
        return "kg"
    if unit_pakai == "ml" and abs(isi_per_beli - 1000) <= 1:
        return "liter"
    return "pack" if isi_per_beli > 1 else unit_pakai


class WasteAgent:
    UNIT_ALIAS = {
        "kg": "kg", "kilogram": "kg", "kilo": "kg", "gram": "gram", "gr": "gram", "g": "gram",
        "liter": "liter", "l": "liter", "ml": "ml", "pcs": "pcs", "buah": "pcs", "butir": "butir",
        "pack": "pack", "paket": "paket", "porsi": "paket", "box": "paket", "botol": "botol",
        "bungkus": "bungkus", "lembar": "lembar", "pasang": "pasang", "ikat": "ikat", "papan": "papan",
    }
    STOP = set(
        """jika kalau bila berapa berapakah kerugian kerugiannya rugi terbuang dibuang buang kebuang basi rusak gagal
        yang saya kami ada dan dari ini itu adalah sebanyak untuk hitung tolong pada di sisa nya apa kena
        total estimasi isi dengan akibat karena sebesar ya dong""".split()
    )
    REC_STOP = set(
        """bagaimana cara mengurangi kurangi rekomendasi saran tips strategi prioritas berisiko menghindari mencegah
        solusi food waste pemborosan boros bahan baku produk usaha paling berikan kasih tolong terbesar besar hemat""".split()
    )
    PHRASE = {
        "daging ayam": "daging paha giling",
        "ayam giling": "daging paha giling",
        "mozarella": "mozzarella",
        "cabai": "cabe",
        "mayo ": "mayonnaise ",
    }
    REC_KW = (
        "rekomendasi", "saran", "mengurangi", "kurangi", "tips", "strategi",
        "prioritas", "berisiko", "menghindari", "mencegah", "solusi", "paling rugi", "paling boros",
    )
    WASTE_RE = re.compile(
        r"terbuang|dibuang|buang|kebuang|basi|rusak|busuk|tumpah|pecah|gagal|kedaluwarsa|kadaluarsa|expired|layu|hangus|gosong|rugi|kerugian|waste|tidak laku|gak laku|ga laku"
    )
    OUT_STRONG = re.compile(r"bisa (?:buat|bikin|membuat|produksi)|resep|kebutuhan bahan|bahan untuk|stok saya|stok gudang")
    OUT_WEAK = re.compile(r"\b(?:stok|laba|untung|omzet|pendapatan|harga jual|margin|penjualan)\b")
    HELP = (
        "Saya agent pengecekan food waste Dapoyumya. Saya bisa membantu dengan tiga hal:\n"
        "- Menghitung kerugian bahan baku yang terbuang. Contoh: \"Jika 500 gram daging ayam terbuang, berapa kerugiannya?\"\n"
        "- Menghitung kerugian produk Dimsum dan Mentai yang terbuang. Contoh: \"Jika 5 paket Dimsum Mentai Original isi 4 pcs terbuang, berapa kerugiannya?\"\n"
        "- Memberi rekomendasi pengurangan food waste. Contoh: \"Bagaimana cara mengurangi food waste pada usaha Dimsum dan Mentai?\""
    )
    OUT_MSG = "Maaf, pertanyaan itu di luar tugas saya.\n" + HELP

    def __init__(self, source=None, detail: bool = True):
        if isinstance(source, dict) and all(k in source for k in ("bahan", "hpp", "komp")):
            b = source["bahan"].copy()
            hpp_df = source["hpp"].copy()
            komp_df = source["komp"].copy()
        else:
            from ai_backend.data_loader import (
                cari_file_data,
                muat_bahan_baku,
                muat_hpp_produk,
                muat_komposisi_produk,
            )
            try:
                b = muat_bahan_baku().copy()
                hpp_df = muat_hpp_produk().copy()
                komp_df = muat_komposisi_produk().copy()
            except Exception:
                path = source or cari_file_data("data_bahanbaku")
                b = pd.read_excel(path, "data_bahanbaku", header=1)
                hpp_df = pd.read_excel(path, "hpp_produk_aktual")
                komp_df = pd.read_excel(path, "komposisi_produk")

        if "id_bahan" in b.columns:
            b = b.dropna(subset=["id_bahan"]).copy()

        # Normalisasi kolom data_bahanbaku secara defensif (Excel & MySQL)
        b = b.rename(columns={"isi": "unit_beli", "satuan_beli": "isi_per_beli", "satuan": "unit_pakai"}).reset_index(drop=True)
        for col in ["harga_beli", "isi_per_beli", "harga_per_satuan_pakai"]:
            if col in b.columns:
                b[col] = pd.to_numeric(b[col], errors="coerce")

        if "isi_per_beli" not in b.columns:
            b["isi_per_beli"] = 1.0
        b["isi_per_beli"] = b["isi_per_beli"].fillna(1.0).map(lambda v: v if v > 0 else 1.0)
        b["unit_pakai"] = b.get("unit_pakai", pd.Series(["gram"] * len(b))).astype(str).str.strip().str.lower()
        b["unit_beli"] = [
            _infer_unit_beli(ub, up, ipb)
            for ub, up, ipb in zip(b.get("unit_beli", [""] * len(b)), b["unit_pakai"], b["isi_per_beli"])
        ]

        if "harga_per_satuan_pakai" not in b.columns:
            b["harga_per_satuan_pakai"] = b["harga_beli"] / b["isi_per_beli"]
        else:
            mask_kosong = b["harga_per_satuan_pakai"].isna() | (b["harga_per_satuan_pakai"] <= 0)
            b.loc[mask_kosong, "harga_per_satuan_pakai"] = (
                b.loc[mask_kosong, "harga_beli"] / b.loc[mask_kosong, "isi_per_beli"]
            )

        self.bahan = b.reset_index(drop=True)

        if "id_hpp" in hpp_df.columns:
            hpp_df = hpp_df.dropna(subset=["id_hpp"]).copy()
        self.hpp = hpp_df.reset_index(drop=True)
        self.hpp["terjual_agustus"] = pd.to_numeric(self.hpp["terjual_agustus"], errors="coerce").fillna(0)
        self.hpp["terjual_september"] = pd.to_numeric(self.hpp["terjual_september"], errors="coerce").fillna(0)
        self.hpp["terjual_total"] = self.hpp["terjual_agustus"] + self.hpp["terjual_september"]
        self.hpp["total_hpp_aktual"] = pd.to_numeric(self.hpp["total_hpp_aktual"], errors="coerce").fillna(0)
        self.hpp["hpp_aktual_per_pcs"] = pd.to_numeric(self.hpp["hpp_aktual_per_pcs"], errors="coerce").fillna(0)

        if "id_produk" in komp_df.columns:
            komp_df = komp_df.dropna(subset=["id_produk"]).copy()
        self.komp = komp_df.reset_index(drop=True)

        self.detail = detail
        self.S = float(self.hpp["total_hpp_aktual"].median()) if not self.hpp.empty else 15000.0
        self._build_risk()

    def severity(self, loss: float) -> tuple[str, float, float]:
        sv = hitung_severity_fuzzy(loss, self.S)
        return sv["label"], sv["derajat"], sv["skor"]

    def _sev_line(self, loss: float) -> str:
        if not self.detail:
            return ""
        sv = hitung_severity_fuzzy(loss, self.S)
        return f"\n- Tingkat kerugian: {sv['label']} (skor {sv['skor']:.0f}/100)."

    def _build_risk(self) -> None:
        sold = self.hpp.set_index("id_produk")["terjual_total"]
        k = self.komp.copy()
        k["terjual"] = k["id_produk"].map(sold).fillna(0)
        k["spend"] = pd.to_numeric(k["biaya_bahan_per_paket"], errors="coerce").fillna(0) * k["terjual"]
        self.kspend = k

        g = k.groupby("id_bahan").agg(spend=("spend", "sum"), n_prod=("id_produk", "nunique"))
        total_spend = float(g["spend"].sum()) or 1.0
        g["share"] = g["spend"] / total_spend * 100.0
        g["breadth"] = g["n_prod"] / max(1, int(self.hpp["id_produk"].nunique())) * 100.0
        g = g.join(
            self.bahan.set_index("id_bahan")[["nama_bahan", "harga_per_satuan_pakai", "unit_pakai", "unit_beli", "harga_beli", "isi_per_beli"]]
        )
        g = g.dropna(subset=["nama_bahan"])
        self.risk_bahan = hitung_risiko_bahan_fuzzy(g)
        self.risk_produk = hitung_risiko_produk_fuzzy(self.hpp)

    # ----------------------------------------------------------- parsing chat
    def _normalize(self, t: str) -> str:
        for a, b in self.PHRASE.items():
            t = t.replace(a, b)
        words = "|".join(NUMWORDS)
        return re.sub(rf"\b({words})\s+(?=(?:{UNIT_RE})\b)", lambda m: NUMWORDS[m.group(1)] + " ", t)

    def _quantities(self, text: str):
        pat = rf"(\d+(?:[.,]\d+)*)\s*({UNIT_RE})\b"
        return [(num(m.group(1)), self.UNIT_ALIAS[m.group(2)], m.span()) for m in re.finditer(pat, text)]

    @staticmethod
    def _isi(t: str):
        m = re.search(r"isi\s*(\d+)(?:\s*(?:pcs|buah))?", t)
        return (int(m.group(1)), m.span()) if m else (None, None)

    def _real_qty(self, t: str):
        _, sp = self._isi(t)
        return [q for q in self._quantities(t) if not (sp and sp[0] <= q[2][0] < sp[1])]

    def _tokens(self, text: str, drop_spans=()):
        chars = list(text)
        for a, b in drop_spans:
            for i in range(a, b):
                chars[i] = " "
        t = re.sub(r"\d+(?:[.,]\d+)*", " ", "".join(chars))
        return [w for w in re.findall(r"[a-z]+", t) if w not in self.STOP and w not in self.UNIT_ALIAS]

    @staticmethod
    def _hit(w: str, nt: set) -> bool:
        return w in nt or bool(difflib.get_close_matches(w, nt, 1, 0.8 if len(w) >= 5 else 0.9))

    def _score(self, q: list, name: str) -> float:
        nt = set(re.findall(r"[a-z]+", str(name).lower()))
        qs = set(q)
        if not qs:
            return 0.0
        hit = sum(1 for w in qs if self._hit(w, nt))
        return (hit / len(qs)) * 0.6 + (hit / max(len(nt), 1)) * 0.4

    def _cover(self, q: list, name: str) -> float:
        nt = set(re.findall(r"[a-z]+", str(name).lower()))
        return sum(1 for w in set(q) if self._hit(w, nt)) / len(set(q)) if q else 0.0

    # --------------------------------------------------------- tanya jawab chat
    def ask(self, text: str) -> str:
        t = self._normalize(" " + text.lower().strip() + " ")
        qty = self._real_qty(t)
        is_rec = any(w in t for w in self.REC_KW) or (("cara" in t or "bagaimana" in t) and "waste" in t)
        waste = self.WASTE_RE.search(t)
        if not qty:
            if is_rec:
                return self.recommend(self._focus(t))
            if self.OUT_STRONG.search(t) or (self.OUT_WEAK.search(t) and not waste):
                return self.OUT_MSG
            return self.HELP
        if self.OUT_STRONG.search(t) or (self.OUT_WEAK.search(t) and not waste and not is_rec):
            return self.OUT_MSG
        ans = self._answers(t, qty)
        if is_rec:
            ans += "\n\n" + self.recommend(self._focus(t))
        return ans

    def _answers(self, t: str, qty: list) -> str:
        if len(qty) > 1:
            frags = [f for f in re.split(r"\s*(?:,|;|\bdan\b|\bserta\b|\bplus\b|&)\s*", t) if self._real_qty(f)]
            if len(frags) > 1:
                res = [self._single(" " + f + " ") for f in frags]
                out = "\n\n".join(r[0] for r in res)
                if all(r[1] is not None for r in res):
                    out += f"\n\nTotal kerugian keseluruhan: {rp(sum(r[1] for r in res))}."
                return out
        return self._single(t)[0]

    def _single(self, t: str):
        isi, isp = self._isi(t)
        qty = self._real_qty(t)
        if not qty:
            return "Jumlah yang terbuang belum terbaca. Sebutkan angka dan satuannya, mis. 5 paket atau 500 gram.", None
        amount, unit, span = qty[0]
        if amount <= 0:
            return "Jumlah yang terbuang harus lebih dari 0.", None
        toks = self._tokens(t, ([isp] if isp else []) + [span])
        m_pk = re.search(r"(?:paket|tipe|varian)\s+([ab])\b", t)
        paket = m_pk.group(1).upper() if m_pk else None

        prod_hit, pmsg = self._match_products(toks, isi, paket)
        if pmsg:
            return pmsg, None
        bahan_hit = self._match_bahan(toks)
        weight_unit = unit in ("kg", "gram", "liter", "ml")
        prefer_prod = unit == "paket" or (
            not weight_unit and prod_hit and (not bahan_hit or prod_hit[0][0] >= bahan_hit[0][0])
        )
        if weight_unit and bahan_hit:
            return self._waste_bahan(amount, unit, bahan_hit)
        if prod_hit and (prefer_prod or not bahan_hit):
            return self._waste_produk(amount, unit, prod_hit)
        if bahan_hit:
            return self._waste_bahan(amount, unit, bahan_hit)
        return (
            "Nama bahan/produk belum dikenali. Coba tulis seperti di data Dapoyumya, mis. Daging Paha Giling atau Dimsum Mentai Original."
        ), None

    def _match_bahan(self, toks: list):
        sc = sorted(((self._score(toks, r.nama_bahan), r) for r in self.bahan.itertuples()), key=lambda x: -x[0])
        sc = [(s, r) for s, r in sc if s >= 0.45]
        return [(s, r) for s, r in sc if s >= sc[0][0] - 0.02] if sc else []

    def _waste_bahan(self, amount: float, unit: str, hits: list):
        r0 = hits[0][1]
        pakai, beli = r0.unit_pakai, r0.unit_beli
        conv = {("kg", "gram"): 1000, ("gram", "gram"): 1, ("liter", "ml"): 1000, ("ml", "ml"): 1}
        if (unit, pakai) in conv:
            qty = amount * conv[(unit, pakai)]
        elif unit == pakai:
            qty = amount
        elif unit == beli:
            qty = amount * r0.isi_per_beli
        else:
            ok = {"gram": ["gram", "kg"], "ml": ["ml", "liter"]}.get(pakai, [pakai])[:]
            if beli not in ok:
                ok.append(beli)
            daftar = ok[0] if len(ok) == 1 else ", ".join(ok[:-1]) + " atau " + ok[-1]
            nm = re.sub(r"\s*\(.*?\)", "", r0.nama_bahan).strip().lower()
            return f"Satuan {unit} tidak cocok untuk {nm}. Gunakan satuan: {daftar}.", None

        groups = {}
        for _, r in hits:
            groups.setdefault(round(float(r.harga_per_satuan_pakai), 4), []).append(r)

        out = []
        for hp, rows in groups.items():
            names = " / ".join(dict.fromkeys(re.sub(r"\s*\(.*?\)", "", x.nama_bahan).strip().lower() for x in rows))
            loss = qty * hp
            hlabel = "kg" if pakai == "gram" else "liter" if pakai == "ml" else pakai
            hshow = hp * 1000 if pakai in ("gram", "ml") else hp
            jml = f"{qty:,.0f}".replace(",", ".")
            out.append((
                loss,
                f"Berdasarkan data bahan baku Dapoyumya, harga {names} adalah {rp(hshow)} per {hlabel}.\n"
                f"- Bahan terbuang: {jml} {pakai}.\n"
                f"- Harga per {hlabel}: {rp(hshow)}.\n"
                f"- Total kerugian: {rp(loss)}." + self._sev_line(loss),
            ))

        txt = "\n\n".join(o[1] for o in out)
        if self.detail and "daging paha giling" in " ".join(h[1].nama_bahan.lower() for h in hits) and unit in ("kg", "gram"):
            dada_df = self.bahan[self.bahan["nama_bahan"].str.contains("Dada Ayam", na=False)]
            if not dada_df.empty:
                d = dada_df.iloc[0]
                txt += (
                    f"\n\nCatatan: jika yang dimaksud {d.nama_bahan}, harga {rp(d.harga_per_satuan_pakai * 1000)} per kg, "
                    f"kerugian {rp(qty * d.harga_per_satuan_pakai)}."
                )
        if len(out) > 1:
            lo, hi = min(o[0] for o in out), max(o[0] for o in out)
            return txt + f"\n\nJadi, kerugian akibat bahan baku yang terbuang berkisar {rp(lo)} - {rp(hi)}, tergantung varian bahan yang dimaksud.", None
        return txt + f"\nJadi, kerugian akibat bahan baku yang terbuang adalah {rp(out[0][0])}.", out[0][0]

    def _match_products(self, toks: list, isi: Optional[int], paket: Optional[str]):
        sc = sorted(((self._score(toks, n), n) for n in self.hpp["nama_produk"].unique()), reverse=True)
        sc = [(s, n) for s, n in sc if s >= 0.5]
        if not sc:
            return [], None
        top = sc[0][0]
        df = self.hpp[self.hpp["nama_produk"].isin([n for s, n in sc if s >= top - 0.02])]
        if isi:
            d2 = df[df["isi_produk"] == isi]
            if not len(d2):
                nm = " / ".join(df["nama_produk"].unique())
                ada = ", ".join(str(int(x)) for x in sorted(df["isi_produk"].unique()))
                return [], f"{nm} tidak punya varian isi {isi} pcs. Varian yang tersedia: isi {ada} pcs."
            df = d2
        if paket:
            d2 = df[df["paket_produk"] == paket]
            if not len(d2):
                return [], f"Paket {paket} tidak tersedia untuk {' / '.join(df['nama_produk'].unique())}."
            df = d2
        return [(top, r) for r in df.itertuples()], None

    def _waste_produk(self, amount: float, unit: str, hits: list):
        rows = [r for _, r in hits][:6]
        lines, tot = [], []
        for r in rows:
            pk = f" paket {r.paket_produk}" if str(r.paket_produk).strip() != "-" else ""
            nm = f"{r.nama_produk}{pk} isi {int(r.isi_produk)} pcs"
            if unit == "pcs":
                loss = amount * float(r.hpp_aktual_per_pcs)
                lines.append(f"{nm}: HPP {rp(r.hpp_aktual_per_pcs)}/pcs x {amount:g} pcs = {rp(loss)}")
            else:
                loss = amount * float(r.total_hpp_aktual)
                lines.append(f"{nm}: HPP {rp(r.total_hpp_aktual)}/paket x {amount:g} paket = {rp(loss)}")
            tot.append(loss)
        if len(rows) == 1:
            r, loss = rows[0], tot[0]
            sat = "pcs" if unit == "pcs" else "paket"
            hp = float(r.hpp_aktual_per_pcs) if unit == "pcs" else float(r.total_hpp_aktual)
            pk = f" paket {r.paket_produk}" if str(r.paket_produk).strip() != "-" else ""
            return (
                f"Berdasarkan data HPP aktual, HPP {r.nama_produk}{pk} isi {int(r.isi_produk)} pcs sebesar {rp(r.total_hpp_aktual)} per paket.\n"
                f"- Produk terbuang: {amount:g} {sat}.\n"
                f"- HPP per {sat}: {rp(hp)}.\n"
                f"- Total kerugian: {rp(loss)}." + self._sev_line(loss)
                + f"\nJadi, estimasi biaya produksi yang terbuang adalah {rp(loss)}."
            ), loss
        return (
            "Ada beberapa varian yang cocok (isi/paket belum disebut). Berdasarkan data HPP aktual:\n- "
            + "\n- ".join(lines)
            + f"\n\nEstimasi kerugian {rp(min(tot))} - {rp(max(tot))}. Sebutkan isi (mis. isi 6 pcs) untuk angka yang tepat."
        ), None

    # ---------------------------------------------------- c. rekomendasi
    def _focus(self, t: str):
        toks = [
            w for w in re.findall(r"[a-z]+", re.sub(r"\d+(?:[.,]\d+)*", " ", t))
            if w not in self.STOP and w not in self.REC_STOP and w not in self.UNIT_ALIAS
        ]
        if not toks:
            return None
        prods = [n for n in self.hpp["nama_produk"].unique() if self._cover(toks, n) == 1.0]
        bahan = [r for r in self.bahan.itertuples() if self._cover(toks, r.nama_bahan) == 1.0]
        if len(prods) == 1 and not bahan:
            return ("produk", prods[0])
        if bahan and not prods:
            return ("bahan", bahan)
        return None

    @staticmethod
    def _famname(rows: list) -> str:
        bases = list(dict.fromkeys(re.sub(r"\s*\(.*?\)", "", r.nama_bahan).strip().lower() for r in rows))
        if len(bases) > 1:
            return " / ".join(bases)
        var = [m.group(1).lower() for r in rows for m in [re.search(r"\((.*?)\)", r.nama_bahan)] if m]
        return bases[0] + (f" ({' dan '.join(var)})" if len(rows) > 1 and var else "")

    def _poin_rekomendasi_umum(self) -> List[Dict[str, str]]:
        rb, rpd = self.risk_bahan.head(3), self.risk_produk.head(3)
        d = [f"{nice(r.nama_bahan)} ({r.share:.0f}% dari biaya bahan)" for r in rb.itertuples()]
        fefo = ", ".join(dict.fromkeys(nice(r.nama_bahan) for r in self.risk_bahan.head(5).itertuples()))
        lows = self.risk_produk[self.risk_produk["terjual_total"] <= self.risk_produk["terjual_total"].quantile(0.25)].head(3)
        p4 = ", ".join(f"{r.nama_produk} isi {int(r.isi_produk)} pcs" for r in lows.itertuples())
        p5 = ", ".join(
            f"{r.nama_produk}{'' if str(r.paket_produk).strip() == '-' else ' ' + str(r.paket_produk)} isi {int(r.isi_produk)} pcs ({rp(r.total_hpp_aktual)}/paket)"
            for r in rpd.itertuples()
        )
        return [
            {"judul": "Gunakan bahan sesuai takaran resep", "isi": f"Fokus pada bahan berbiaya terbesar: {', '.join(d)}."},
            {"judul": "Utamakan bahan mendekati kedaluwarsa (FEFO)", "isi": f"Mulai dari bahan bernilai tinggi: {fefo}."},
            {"judul": "Kurangi bahan yang sering terbuang", "isi": "Catat bahan terbuang tiap hari (gram/ml/pcs) agar kerugiannya terukur."},
            {"judul": "Sesuaikan batch produksi agar tidak berlebih", "isi": f"Khususnya produk ber-HPP tinggi yang lambat terjual: {p4}."},
            {"judul": "Evaluasi produk dengan kerugian terbesar", "isi": f"Menu paling berdampak jika terbuang: {p5}."},
        ]

    def _poin_rekomendasi_bahan(self, rows: list) -> List[Dict[str, str]]:
        ids = [r.id_bahan for r in rows]
        sub = self.kspend[self.kspend["id_bahan"].isin(ids)]
        nama = self._famname(rows)
        idx_ada = [i for i in ids if i in self.risk_bahan.index]
        share = float(self.risk_bahan.loc[idx_ada, "share"].sum()) if idx_ada else 0.0
        spend, nprod = float(sub["spend"].sum()), int(sub["id_produk"].nunique())
        pakai = rows[0].unit_pakai
        hs = sorted({round(float(r.harga_per_satuan_pakai), 4) for r in rows})

        def rng(vals, f=1):
            a, b = rp(vals[0] * f), rp(vals[-1] * f)
            return a if a == b else f"{a} - {b}"

        if pakai in ("gram", "ml"):
            harga = f"{rng(hs, 1000)} per {'kg' if pakai == 'gram' else 'liter'}"
            per = f"setiap 100 {pakai} terbuang = {rng(hs, 100)}"
        else:
            harga, per = f"{rng(hs)} per {pakai}", f"setiap 1 {pakai} terbuang = {rng(hs)}"

        per_prod = sub.groupby("nama_produk")["spend"].sum().sort_values(ascending=False)
        sold = sub.drop_duplicates("id_produk").groupby("nama_produk")["terjual"].sum().sort_values()
        top = ", ".join(f"{n} ({rp(v)})" for n, v in per_prod.head(3).items()) or "-"
        low = ", ".join(f"{n} (terjual {int(v)} paket)" for n, v in sold.head(3).items()) or "-"
        return [
            {
                "judul": f"Takar {nama} sesuai resep",
                "isi": f"Menyumbang {share:.0f}% biaya bahan dan dipakai di {nprod} menu; kelebihan 10% setara sekitar {rp(spend * 0.1)} (Agustus–September).",
            },
            {"judul": f"Terapkan FEFO pada {nama}", "isi": f"Prioritaskan stok paling dekat kedaluwarsa karena harganya {harga}."},
            {"judul": f"Catat pemborosan {nama} harian", "isi": f"Pantau sisa terbuang harian ({per})."},
            {"judul": "Kontrol batch menu lambat terjual", "isi": f"Menu pemakai {nama} dengan volume terendah: {low}."},
            {"judul": f"Evaluasi penyerap {nama} terbesar", "isi": f"Menu dengan serapan biaya tertinggi: {top}."},
        ]

    def _poin_rekomendasi_produk(self, nama: str) -> List[Dict[str, str]]:
        v = self.risk_produk[self.risk_produk["nama_produk"] == nama].sort_values("isi_produk")
        if v.empty:
            return self._poin_rekomendasi_umum()
        best = v.sort_values("terjual_total").iloc[-1]
        kb = self.kspend[self.kspend["id_produk"] == best.id_produk]
        tot = float(kb["biaya_bahan_per_paket"].sum()) or 1.0
        top = kb[kb["kelompok_hpp"] != "Kemasan"].sort_values("biaya_bahan_per_paket", ascending=False).head(3)
        tb = ", ".join(f"{nice(r.nama_bahan)} ({r.biaya_bahan_per_paket / tot * 100:.0f}% biaya bahan)" for r in top.itertuples()) or "-"
        nb = ", ".join(nice(r.nama_bahan) for r in top.itertuples()) or "-"
        jual = ", ".join(f"isi {int(r.isi_produk)} pcs: {int(r.terjual_total)} paket" for r in v.itertuples())
        rugi = ", ".join(
            f"isi {int(r.isi_produk)} pcs {rp(r.total_hpp_aktual)}/paket (risiko {label_risiko(float(r.risk))})"
            for r in v.itertuples()
        )
        return [
            {"judul": f"Disiplin takaran bahan {nama}", "isi": f"Komponen biaya terbesar: {tb}."},
            {"judul": f"Utamakan FEFO bahan inti {nama}", "isi": f"Fokus rotasi stok pada {nb}."},
            {"judul": f"Catat produk gagal/sisa {nama}", "isi": f"Hitung jumlah {nama} yang tidak terjual setiap akhir hari."},
            {"judul": f"Sesuaikan jumlah batch {nama}", "isi": f"Penjualan Agustus–September: {jual}."},
            {"judul": f"Evaluasi risiko kerugian {nama}", "isi": f"Potensi rugi HPP per paket: {rugi}."},
        ]

    def recommend(self, focus=None) -> str:
        if focus and focus[0] == "bahan":
            poin = self._poin_rekomendasi_bahan(focus[1])
        elif focus and focus[0] == "produk":
            poin = self._poin_rekomendasi_produk(focus[1])
        else:
            poin = self._poin_rekomendasi_umum()
        return "\n".join(
            ["Berikut rekomendasi saya:"]
            + [f"{i}. {p['judul']}. {p['isi']}" for i, p in enumerate(poin, start=1)]
        )

    # =====================================================================
    # ADAPTOR TERSTRUKTUR UNTUK HALAMAN AGENT FOOD WASTE (/api/foodwaste/*)
    # =====================================================================
    def _satuan_valid_bahan(self, unit_pakai: str, unit_beli: str) -> List[str]:
        ok = {"gram": ["gram", "kg"], "ml": ["ml", "liter"]}.get(unit_pakai, [unit_pakai])[:]
        if unit_beli and unit_beli not in ok:
            ok.append(unit_beli)
        return ok

    def ambil_overview_ui(self) -> Dict[str, Any]:
        risk_b_map = self.risk_bahan.to_dict(orient="index")
        daftar_bahan = []
        for r in self.bahan.itertuples():
            bid = str(r.id_bahan).strip()
            rb = risk_b_map.get(bid, {})
            risk_val = float(rb.get("risk", 15.0))
            hp = float(r.harga_per_satuan_pakai)
            up = str(r.unit_pakai)
            ub = str(r.unit_beli)
            h_tampil = hp * 1000.0 if up in ("gram", "ml") else hp
            sat_tampil = "kg" if up == "gram" else ("liter" if up == "ml" else up)
            daftar_bahan.append({
                "id_bahan": bid,
                "nama_bahan": str(r.nama_bahan).strip(),
                "unit_pakai": up,
                "unit_beli": ub,
                "isi_per_beli": float(r.isi_per_beli),
                "harga_beli": round(_safe_float(r.harga_beli)),
                "harga_per_satuan_pakai": round(hp, 4),
                "harga_display": round(h_tampil),
                "satuan_display": sat_tampil,
                "satuan_opsi": self._satuan_valid_bahan(up, ub),
                "spend": round(float(rb.get("spend", 0.0))),
                "share_pct": round(float(rb.get("share", 0.0)), 1),
                "n_prod": int(rb.get("n_prod", 0)),
                "risk_score": round(risk_val, 1),
                "risk_label": label_risiko(risk_val),
            })
        daftar_bahan.sort(key=lambda x: (-x["risk_score"], -x["spend"]))

        daftar_produk = []
        for r in self.risk_produk.itertuples():
            risk_val = float(r.risk)
            daftar_produk.append({
                "id_produk": str(r.id_produk).strip(),
                "nama_produk": str(r.nama_produk).strip(),
                "kategori": str(r.kategori_produk).strip(),
                "paket": str(r.paket_produk).strip(),
                "isi": int(round(_safe_float(r.isi_produk, 1))),
                "harga_produk": round(_safe_float(r.harga_produk)),
                "total_hpp": round(_safe_float(r.total_hpp_aktual)),
                "hpp_per_pcs": round(_safe_float(r.hpp_aktual_per_pcs)),
                "biaya_adonan": round(_safe_float(getattr(r, "biaya_adonan_per_paket", 0))),
                "biaya_kulit": round(_safe_float(getattr(r, "biaya_kulit", 0))),
                "biaya_saus": round(_safe_float(getattr(r, "biaya_saus_topping", 0))),
                "biaya_kemasan": round(_safe_float(getattr(r, "biaya_kemasan_pelengkap", 0))),
                "biaya_5pct": round(_safe_float(getattr(r, "biaya_tambahan_5pct", 0))),
                "terjual_total": int(round(_safe_float(r.terjual_total))),
                "risk_score": round(risk_val, 1),
                "risk_label": label_risiko(risk_val),
            })

        top_b = daftar_bahan[0] if daftar_bahan else None
        top_p = daftar_produk[0] if daftar_produk else None
        tinggi_b = sum(1 for x in daftar_bahan if x["risk_label"] == "Tinggi")
        tinggi_p = sum(1 for x in daftar_produk if x["risk_label"] == "Tinggi")

        return {
            "status": "ok",
            "engine": "Fuzzy Logic",
            "summary": {
                "total_bahan": len(daftar_bahan),
                "total_produk": len(daftar_produk),
                "median_hpp": round(self.S),
                "bahan_risiko_tinggi": tinggi_b,
                "produk_risiko_tinggi": tinggi_p,
                "top_bahan": top_b["nama_bahan"] if top_b else "-",
                "top_bahan_share": top_b["share_pct"] if top_b else 0,
                "top_produk": f"{top_p['nama_produk']} isi {top_p['isi']} pcs" if top_p else "-",
                "top_produk_hpp": top_p["total_hpp"] if top_p else 0,
            },
            "bahan": daftar_bahan,
            "produk": daftar_produk,
            "rekomendasi_umum": self._poin_rekomendasi_umum(),
        }

    def cek_waste_bahan_ui(self, items_payload: List[Dict[str, Any]]) -> Dict[str, Any]:
        """Menghitung kerugian 1 atau beberapa bahan baku sekaligus + Fuzzy Severity."""
        if not items_payload:
            return {"status": "error", "message": "Pilih minimal satu bahan baku dan jumlahnya."}

        bahan_map = {str(r.id_bahan).strip(): r for r in self.bahan.itertuples()}
        rincian = []
        total_kerugian = 0.0
        catatan = []

        for req in items_payload:
            bid = str(req.get("id_bahan") or "").strip()
            jumlah = _safe_float(req.get("jumlah"), 0.0)
            satuan = self.UNIT_ALIAS.get(str(req.get("satuan") or "").strip().lower(), str(req.get("satuan") or "").strip().lower())

            r = bahan_map.get(bid)
            if r is None:
                return {"status": "error", "message": f"Bahan baku '{bid}' tidak ditemukan."}
            if jumlah <= 0:
                return {"status": "error", "message": f"Jumlah terbuang untuk {r.nama_bahan} harus lebih dari 0."}

            pakai, beli = r.unit_pakai, r.unit_beli
            conv = {("kg", "gram"): 1000.0, ("gram", "gram"): 1.0, ("liter", "ml"): 1000.0, ("ml", "ml"): 1.0}
            if (satuan, pakai) in conv:
                qty_pakai = jumlah * conv[(satuan, pakai)]
            elif satuan == pakai:
                qty_pakai = jumlah
            elif satuan == beli:
                qty_pakai = jumlah * float(r.isi_per_beli)
            else:
                ok = self._satuan_valid_bahan(pakai, beli)
                return {
                    "status": "error",
                    "message": f"Satuan '{satuan}' tidak cocok untuk {r.nama_bahan}. Gunakan: {', '.join(ok)}.",
                }

            hp = float(r.harga_per_satuan_pakai)
            loss = qty_pakai * hp
            total_kerugian += loss

            hlabel = "kg" if pakai == "gram" else ("liter" if pakai == "ml" else pakai)
            hshow = hp * 1000.0 if pakai in ("gram", "ml") else hp
            sv_item = hitung_severity_fuzzy(loss, self.S)

            rincian.append({
                "id_bahan": bid,
                "nama_bahan": str(r.nama_bahan).strip(),
                "jumlah_input": jumlah,
                "satuan_input": satuan,
                "qty_pakai": round(qty_pakai, 2),
                "unit_pakai": pakai,
                "harga_referensi": round(hshow),
                "satuan_referensi": hlabel,
                "kerugian": round(loss),
                "severity": sv_item,
            })

            if "daging paha giling" in str(r.nama_bahan).lower() and satuan in ("kg", "gram"):
                dada_df = self.bahan[self.bahan["nama_bahan"].str.contains("Dada Ayam", na=False)]
                if not dada_df.empty:
                    d = dada_df.iloc[0]
                    catatan.append(
                        f"Pembanding: bila yang dimaksud {d.nama_bahan} ({rp(d.harga_per_satuan_pakai * 1000)}/kg), "
                        f"kerugiannya sebesar {rp(qty_pakai * float(d.harga_per_satuan_pakai))}."
                    )

        sev_total = hitung_severity_fuzzy(total_kerugian, self.S)
        return {
            "status": "ok",
            "engine": "Fuzzy Logic",
            "data": {
                "total_kerugian": round(total_kerugian),
                "jumlah_item": len(rincian),
                "severity": sev_total,
                "median_hpp_acuan": round(self.S),
                "rincian": rincian,
                "catatan": catatan,
            },
        }

    def cek_waste_produk_ui(self, id_produk: str, jumlah: float, satuan: str = "paket") -> Dict[str, Any]:
        """Menghitung kerugian HPP produk jadi (paket atau pcs) + komponen biaya + Fuzzy Severity."""
        pid = str(id_produk or "").strip()
        qty = _safe_float(jumlah, 0.0)
        sat = "pcs" if str(satuan or "").strip().lower() == "pcs" else "paket"
        if qty <= 0:
            return {"status": "error", "message": "Jumlah produk terbuang harus lebih dari 0."}

        sub = self.risk_produk[self.risk_produk["id_produk"].astype(str).str.strip() == pid]
        if sub.empty:
            return {"status": "error", "message": f"Produk '{pid}' tidak ditemukan."}

        r = sub.iloc[0]
        isi = max(1, int(round(_safe_float(r.isi_produk, 1))))
        hpp_paket = float(r.total_hpp_aktual)
        hpp_pcs = float(r.hpp_aktual_per_pcs) if _safe_float(r.hpp_aktual_per_pcs) > 0 else (hpp_paket / isi)
        harga_paket = float(r.harga_produk)

        if sat == "pcs":
            faktor_paket = qty / isi
            loss = qty * hpp_pcs
            hp_satuan = hpp_pcs
            nilai_jual_hilang = qty * (harga_paket / isi)
            total_pcs = qty
        else:
            faktor_paket = qty
            loss = qty * hpp_paket
            hp_satuan = hpp_paket
            nilai_jual_hilang = qty * harga_paket
            total_pcs = qty * isi

        komponen = [
            {"nama": "Biaya Adonan", "nilai": round(_safe_float(getattr(r, "biaya_adonan_per_paket", 0)) * faktor_paket)},
            {"nama": "Biaya Kulit", "nilai": round(_safe_float(getattr(r, "biaya_kulit", 0)) * faktor_paket)},
            {"nama": "Biaya Saus & Topping", "nilai": round(_safe_float(getattr(r, "biaya_saus_topping", 0)) * faktor_paket)},
            {"nama": "Biaya Kemasan Pelengkap", "nilai": round(_safe_float(getattr(r, "biaya_kemasan_pelengkap", 0)) * faktor_paket)},
            {"nama": "Biaya Overhead Tambahan (5%)", "nilai": round(_safe_float(getattr(r, "biaya_tambahan_5pct", 0)) * faktor_paket)},
        ]

        sev = hitung_severity_fuzzy(loss, self.S)
        return {
            "status": "ok",
            "engine": "Fuzzy Logic",
            "data": {
                "id_produk": pid,
                "nama_produk": str(r.nama_produk).strip(),
                "kategori": str(r.kategori_produk).strip(),
                "paket": str(r.paket_produk).strip(),
                "isi": isi,
                "jumlah": qty,
                "satuan": sat,
                "total_pcs": round(total_pcs, 1),
                "hpp_per_paket": round(hpp_paket),
                "hpp_per_pcs": round(hpp_pcs),
                "hpp_satuan_dipakai": round(hp_satuan),
                "total_kerugian": round(loss),
                "nilai_jual_hilang": round(nilai_jual_hilang),
                "risk_score_produk": round(float(r.risk), 1),
                "risk_label_produk": label_risiko(float(r.risk)),
                "severity": sev,
                "komponen_hpp": komponen,
            },
        }

    def ambil_rekomendasi_ui(
        self,
        focus_type: Optional[str] = None,
        focus_value: Optional[str] = None,
    ) -> Dict[str, Any]:
        ft = str(focus_type or "umum").strip().lower()
        fv = str(focus_value or "").strip()

        if ft == "bahan" and fv:
            sub = self.bahan[self.bahan["id_bahan"].astype(str).str.strip() == fv]
            if sub.empty:
                sub = self.bahan[self.bahan["nama_bahan"].astype(str).str.lower().str.contains(fv.lower(), na=False)]
            if not sub.empty:
                rows = list(sub.itertuples())
                return {
                    "status": "ok",
                    "focus_type": "bahan",
                    "focus_label": str(rows[0].nama_bahan),
                    "items": self._poin_rekomendasi_bahan(rows),
                }

        if ft == "produk" and fv:
            cocok = [n for n in self.hpp["nama_produk"].unique() if str(n).strip().lower() == fv.lower()]
            if not cocok:
                cocok = [n for n in self.hpp["nama_produk"].unique() if fv.lower() in str(n).lower()]
            if cocok:
                return {
                    "status": "ok",
                    "focus_type": "produk",
                    "focus_label": str(cocok[0]),
                    "items": self._poin_rekomendasi_produk(str(cocok[0])),
                }

        return {
            "status": "ok",
            "focus_type": "umum",
            "focus_label": "Seluruh Usaha Dapoyumya",
            "items": self._poin_rekomendasi_umum(),
        }