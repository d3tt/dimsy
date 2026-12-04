"""
Dimsy - Food Waste Agent (Core Logic - Eiric)
Metode: Fuzzy Logic (Sugeno) • Data: data_bahanbaku, hpp_produk_aktual, komposisi_produk.
"""
import difflib
import re
import pandas as pd


def rp(x):
    return "Rp" + f"{int(round(x)):,}".replace(",", ".")


def num(s):
    s = s.strip()
    if re.fullmatch(r"\d{1,3}(\.\d{3})+", s):
        return float(s.replace(".", ""))
    return float(s.replace(",", "."))


def trap(x, a, b, c, d):
    """Fungsi keanggotaan trapesium (segitiga bila b == c)."""
    if b <= x <= c:
        return 1.0
    if x < b:
        return 0.0 if x <= a else (x - a) / (b - a)
    return 0.0 if x >= d else (d - x) / (d - c)


def levels(values):
    """3 himpunan fuzzy (Rendah/Sedang/Tinggi) dari persentil data."""
    s = pd.Series(values).astype(float)
    lo, p25, p50, p75, hi = s.min(), s.quantile(0.25), s.quantile(0.5), s.quantile(0.75), s.max()
    return {
        "rendah": lambda x: trap(x, lo - 1, lo - 1, p25, p50),
        "sedang": lambda x: trap(x, p25, p50, p50, p75),
        "tinggi": lambda x: trap(x, p50, p75, hi + 1, hi + 1),
    }


def sugeno(rules):
    """rules = [(kekuatan_aturan, nilai_output)] -> skor 0-100."""
    w = sum(r[0] for r in rules)
    return sum(r[0] * r[1] for r in rules) / w if w else 0.0


def label(score, cuts=(35, 65), names=("Rendah", "Sedang", "Tinggi")):
    return names[0] if score < cuts[0] else names[1] if score < cuts[1] else names[2]


class WasteAgent:
    UNIT_ALIAS = {
        "kg": "kg", "kilogram": "kg", "kilo": "kg", "gram": "gram", "gr": "gram", "g": "gram",
        "liter": "liter", "l": "liter", "ml": "ml", "pcs": "pcs", "buah": "pcs", "butir": "butir",
        "pack": "pack", "paket": "paket", "porsi": "paket", "box": "paket", "botol": "botol",
        "bungkus": "bungkus", "lembar": "lembar", "pasang": "pasang", "ikat": "ikat", "papan": "papan",
    }
    STOP = set(
        """jika kalau bila berapa berapakah kerugian kerugiannya rugi terbuang dibuang buang basi rusak gagal
        yang saya kami ada dan dari ini itu adalah sebanyak untuk hitung tolong pada di sisa nya apa kena
        total estimasi isi dengan akibat karena sebesar""".split()
    )
    PHRASE = {
        "daging ayam": "daging paha giling",
        "ayam giling": "daging paha giling",
        "mozarella": "mozzarella",
        "cabai": "cabe",
        "mayo ": "mayonnaise ",
    }
    REC_KW = (
        "cara", "bagaimana", "rekomendasi", "saran", "mengurangi", "kurangi", "tips", "strategi",
        "prioritas", "berisiko", "menghindari", "mencegah", "solusi",
    )

    def __init__(self, source=None):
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
            b = b.dropna(subset=["id_bahan"])
        self.bahan = b.rename(
            columns={"isi": "unit_beli", "satuan_beli": "isi_per_beli", "satuan": "unit_pakai"}
        ).reset_index(drop=True)
        for col in ["harga_beli", "isi_per_beli", "harga_per_satuan_pakai"]:
            if col in self.bahan.columns:
                self.bahan[col] = pd.to_numeric(self.bahan[col], errors="coerce")
        if "harga_per_satuan_pakai" not in self.bahan.columns or self.bahan["harga_per_satuan_pakai"].isna().all():
            self.bahan["harga_per_satuan_pakai"] = self.bahan["harga_beli"] / self.bahan["isi_per_beli"]

        if "id_hpp" in hpp_df.columns:
            hpp_df = hpp_df.dropna(subset=["id_hpp"])
        self.hpp = hpp_df.reset_index(drop=True)
        if "id_produk" in komp_df.columns:
            komp_df = komp_df.dropna(subset=["id_produk"])
        self.komp = komp_df.reset_index(drop=True)

        self.hpp["terjual_total"] = self.hpp.terjual_agustus + self.hpp.terjual_september
        self.S = float(self.hpp.total_hpp_aktual.median())
        self._build_risk()

    def severity(self, loss):
        r = loss / self.S
        mu = {
            "Kecil": trap(r, 0, 0, 0.5, 1.5),
            "Sedang": trap(r, 0.5, 1.5, 3, 6),
            "Besar": trap(r, 3, 6, 1e9, 1e9 + 1),
        }
        score = sugeno([(mu["Kecil"], 15), (mu["Sedang"], 50), (mu["Besar"], 90)])
        top = max(mu, key=mu.get)
        return top, mu[top], score

    def _sev_line(self, loss):
        lab, mu, score = self.severity(loss)
        return f"• Tingkat kerugian: {lab} (derajat {mu:.2f}, skor {score:.0f}/100)."

    def _build_risk(self):
        sold = self.hpp.set_index("id_produk").terjual_total
        k = self.komp.copy()
        k["spend"] = k.biaya_bahan_per_paket * k.id_produk.map(sold).fillna(0)
        g = k.groupby("id_bahan").agg(spend=("spend", "sum"), n_prod=("id_produk", "nunique"))
        g["share"] = g.spend / g.spend.sum() * 100
        g["breadth"] = g.n_prod / self.hpp.id_produk.nunique() * 100
        g = g.join(self.bahan.set_index("id_bahan")[["nama_bahan", "harga_per_satuan_pakai", "unit_pakai"]])
        sh = {
            "rendah": lambda x: trap(x, 0, 0, 1, 3),
            "sedang": lambda x: trap(x, 1, 5, 5, 12),
            "tinggi": lambda x: trap(x, 5, 15, 100, 101),
        }
        br = levels(g.breadth)
        R = {
            ("tinggi", "tinggi"): 95, ("tinggi", "sedang"): 92, ("tinggi", "rendah"): 90,
            ("sedang", "tinggi"): 70, ("sedang", "sedang"): 55, ("sedang", "rendah"): 45,
            ("rendah", "tinggi"): 35, ("rendah", "sedang"): 25, ("rendah", "rendah"): 15,
        }
        g["risk"] = [
            sugeno([(min(sh[a](r.share), br[b](r.breadth)), z) for (a, b), z in R.items()])
            for r in g.itertuples()
        ]
        g["risk_r"] = g.risk.round(0)
        self.risk_bahan = g.sort_values(["risk_r", "spend"], ascending=False)

        h = self.hpp
        hp, vo = levels(h.total_hpp_aktual), levels(h.terjual_total)
        P = {
            ("tinggi", "rendah"): 95, ("tinggi", "sedang"): 75, ("tinggi", "tinggi"): 65,
            ("sedang", "rendah"): 65, ("sedang", "sedang"): 45, ("sedang", "tinggi"): 40,
            ("rendah", "rendah"): 35, ("rendah", "sedang"): 20, ("rendah", "tinggi"): 15,
        }
        h["risk"] = [
            sugeno([(min(hp[a](r.total_hpp_aktual), vo[b](r.terjual_total)), z) for (a, b), z in P.items()])
            for r in h.itertuples()
        ]
        h["risk_r"] = h.risk.round(0)
        self.risk_produk = h.sort_values(["risk_r", "total_hpp_aktual"], ascending=False)

    def _quantities(self, text):
        pat = r"(\d+(?:[.,]\d+)*)\s*(kilogram|kilo|kg|gram|gr|g|liter|ml|l|pcs|buah|butir|pack|paket|porsi|box|botol|bungkus|lembar|pasang|ikat|papan)\b"
        return [(num(m.group(1)), self.UNIT_ALIAS[m.group(2)], m.span()) for m in re.finditer(pat, text)]

    def _clean_tokens(self, text, drop_spans=()):
        chars = list(text)
        for a, b in drop_spans:
            for i in range(a, b):
                chars[i] = " "
        t = re.sub(r"\d+(?:[.,]\d+)*", " ", "".join(chars))
        return [w for w in re.findall(r"[a-z]+", t) if w not in self.STOP and w not in self.UNIT_ALIAS]

    @staticmethod
    def _score(q, name):
        nt = set(re.findall(r"[a-z]+", name.lower()))
        qs = set(q)
        if not qs:
            return 0.0
        hit = sum(1 for w in qs if w in nt or difflib.get_close_matches(w, nt, 1, 0.84))
        return (hit / len(qs)) * 0.6 + (hit / max(len(nt), 1)) * 0.4

    def ask(self, text):
        t = " " + text.lower().strip() + " "
        for a, b in self.PHRASE.items():
            t = t.replace(a, b)
        qty = self._quantities(t)
        if any(w in t for w in self.REC_KW) and not qty:
            return self.recommend()
        if not qty:
            return (
                "Sebutkan jumlah dan satuan bahan atau produk yang terbuang. "
                "Contoh: 'Jika 500 gram daging ayam terbuang, berapa kerugiannya?' "
                "atau 'Jika 5 paket Dimsum Mentai Original isi 4 pcs terbuang?'."
            )
        m_isi = re.search(r"isi\s*(\d+)", t)
        isi = int(m_isi.group(1)) if m_isi else None
        spans = [m_isi.span()] if m_isi else []
        qty = [q for q in qty if not (m_isi and q[2][0] >= m_isi.start() and q[2][1] <= m_isi.end())]
        if not qty:
            return "Jumlah yang terbuang belum terbaca. Sebutkan angka dan satuannya, misalnya 5 paket atau 500 gram."
        amount, unit, span = qty[0]
        toks = self._clean_tokens(t, spans + [span])
        m_pk = re.search(r"(?:paket|tipe|varian)\s+([ab])\b", t)
        paket = m_pk.group(1).upper() if m_pk else None

        prod_hit = self._match_products(toks, isi, paket)
        bahan_hit = self._match_bahan(toks)
        weight_unit = unit in ("kg", "gram", "liter", "ml")
        prefer_prod = unit == "paket" or (
            not weight_unit and prod_hit and (not bahan_hit or prod_hit[0][0] >= bahan_hit[0][0])
        )
        if weight_unit and bahan_hit:
            return self._waste_bahan(amount, unit, bahan_hit, text)
        if prod_hit and (prefer_prod or not bahan_hit):
            return self._waste_produk(amount, unit, prod_hit)
        if bahan_hit:
            return self._waste_bahan(amount, unit, bahan_hit, text)
        return "Nama bahan atau produk belum dikenali di data Dapoyumya. Contoh: Daging Paha Giling, Dimsum Mentai Original."

    def _match_bahan(self, toks):
        sc = sorted(((self._score(toks, r.nama_bahan), r) for r in self.bahan.itertuples()), key=lambda x: -x[0])
        sc = [(s, r) for s, r in sc if s >= 0.45]
        return [(s, r) for s, r in sc if s >= sc[0][0] - 0.02] if sc else []

    def _waste_bahan(self, amount, unit, hits, raw):
        r0 = hits[0][1]
        pakai = r0.unit_pakai
        conv = {("kg", "gram"): 1000, ("gram", "gram"): 1, ("liter", "ml"): 1000, ("ml", "ml"): 1}
        if (unit, pakai) in conv:
            qty = amount * conv[(unit, pakai)]
        elif unit in ("pack", "botol", "bungkus", "papan", "ikat", "lembar", "pasang", "pcs", "butir"):
            qty = amount * (r0.isi_per_beli if unit == r0.unit_beli else 1)
        else:
            return f"Satuan {unit} tidak cocok dengan bahan {r0.nama_bahan} (satuan pakai: {pakai}). Gunakan satuan {pakai}."
        groups = {}
        for _, r in hits:
            groups.setdefault(round(r.harga_per_satuan_pakai, 4), []).append(r)
        out = []
        for hp, rows in groups.items():
            r = rows[0]
            names = " / ".join(x.nama_bahan for x in rows)
            loss = qty * hp
            harga_txt = (
                f"{rp(hp * 1000)} per {'kg' if pakai == 'gram' else 'liter'}"
                if pakai in ("gram", "ml")
                else f"{rp(hp)} per {pakai}"
            )
            jml = f"{qty:,.0f}".replace(",", ".")
            out.append(
                (
                    loss,
                    f"Berdasarkan data harga bahan baku Dapoyumya, harga {names} adalah {harga_txt} "
                    f"(beli {rp(r.harga_beli)} per {r.unit_beli} isi {int(r.isi_per_beli)} {pakai}).\n"
                    f"• Bahan terbuang: {jml} {pakai}\n"
                    f"• Harga satuan: {harga_txt}\n"
                    f"• Total kerugian: {rp(loss)}\n" + self._sev_line(loss),
                )
            )
        txt = "\n\n".join(o[1] for o in out)
        if "daging paha giling" in " ".join(h[1].nama_bahan.lower() for h in hits) and unit in ("kg", "gram"):
            dada_df = self.bahan[self.bahan.nama_bahan.str.contains("Dada Ayam", na=False)]
            if not dada_df.empty:
                d = dada_df.iloc[0]
                txt += (
                    f"\n\nCatatan: jika yang dimaksud adalah {d.nama_bahan}, harga {rp(d.harga_per_satuan_pakai * 1000)} per kg, "
                    f"maka estimasi kerugiannya adalah {rp(qty * d.harga_per_satuan_pakai)}."
                )
        return txt + f"\n\nJadi, estimasi kerugian akibat bahan baku yang terbuang adalah {rp(out[0][0])}."

    def _match_products(self, toks, isi, paket):
        sc = sorted(((self._score(toks, n), n) for n in self.hpp.nama_produk.unique()), reverse=True)
        sc = [(s, n) for s, n in sc if s >= 0.5]
        if not sc:
            return []
        top = sc[0][0]
        df = self.hpp[self.hpp.nama_produk.isin([n for s, n in sc if s >= top - 0.02])]
        if isi and len(df[df.isi_produk == isi]):
            df = df[df.isi_produk == isi]
        if paket and len(df[df.paket_produk == paket]):
            df = df[df.paket_produk == paket]
        return [(top, r) for r in df.itertuples()]

    def _waste_produk(self, amount, unit, hits):
        rows = [r for _, r in hits][:6]
        lines, tot = [], []
        for r in rows:
            pk = f" paket {r.paket_produk}" if r.paket_produk != "-" else ""
            nm = f"{r.nama_produk}{pk} isi {int(r.isi_produk)} pcs"
            if unit == "pcs":
                loss = amount * r.hpp_aktual_per_pcs
                lines.append(f"• {nm}: HPP {rp(r.hpp_aktual_per_pcs)}/pcs x {amount:g} pcs = {rp(loss)}")
            else:
                loss = amount * r.total_hpp_aktual
                lines.append(f"• {nm}: HPP {rp(r.total_hpp_aktual)}/paket x {amount:g} paket = {rp(loss)}")
            tot.append(loss)
        if len(rows) == 1:
            r, loss = rows[0], tot[0]
            sat = "pcs" if unit == "pcs" else "paket"
            hp = r.hpp_aktual_per_pcs if unit == "pcs" else r.total_hpp_aktual
            pk = f" paket {r.paket_produk}" if r.paket_produk != "-" else ""
            return (
                f"Berdasarkan data HPP aktual Dapoyumya, HPP {r.nama_produk}{pk} isi {int(r.isi_produk)} pcs "
                f"sebesar {rp(r.total_hpp_aktual)} per paket (sudah termasuk biaya tambahan 5%).\n"
                f"• Produk terbuang: {amount:g} {sat}\n"
                f"• HPP per {sat}: {rp(hp)}\n"
                f"• Total kerugian HPP: {rp(loss)}\n" + self._sev_line(loss)
                + f"\n\nJadi, estimasi biaya produksi yang terbuang adalah {rp(loss)}."
                + (f" (Nilai jual yang ikut hilang: {rp(amount * r.harga_produk)}.)" if unit != "pcs" else "")
            )
        return (
            "Ada beberapa varian yang cocok karena ukuran isi atau paket belum disebutkan:\n"
            + "\n".join(lines)
            + f"\n\nEstimasi rentang kerugian: {rp(min(tot))} sampai {rp(max(tot))}. "
            "Sebutkan ukuran isi (misalnya isi 6 pcs) untuk angka yang lebih spesifik."
        )

    def recommend(self):
        rb, rpd = self.risk_bahan.head(3), self.risk_produk.head(3)
        top = self.risk_bahan.iloc[0]
        top_b = ", ".join(
            f"{r.nama_bahan} ({r.share:.0f}% porsi biaya, risiko {label(r.risk)} {r.risk:.0f}/100)"
            for r in rb.itertuples()
        )
        fefo = ", ".join(
            f"{r.nama_bahan} ({rp(r.harga_per_satuan_pakai)}/{r.unit_pakai})"
            for r in self.risk_bahan.head(5).itertuples()
        )
        lows = self.risk_produk[self.risk_produk.terjual_total <= self.risk_produk.terjual_total.quantile(0.25)].head(3)
        lw = ", ".join(
            f"{r.nama_produk} isi {int(r.isi_produk)} (terjual {int(r.terjual_total)} paket, HPP {rp(r.total_hpp_aktual)})"
            for r in lows.itertuples()
        )
        tp = ", ".join(
            f"{r.nama_produk}{'' if r.paket_produk == '-' else ' ' + r.paket_produk} isi {int(r.isi_produk)} "
            f"(risiko {label(r.risk)} {r.risk:.0f}/100; rugi {rp(r.total_hpp_aktual)}/paket terbuang)"
            for r in rpd.itertuples()
        )
        return "\n\n".join(
            [
                "Rekomendasi pengendalian food waste berdasarkan data komposisi, harga bahan baku, dan HPP aktual "
                "(periode Agustus–September 2026):\n"
                "Catatan: Data belum memuat catatan pembuangan harian, sehingga tingkat risiko dihitung dari porsi biaya bahan, "
                "luas pemakaian antar-menu, nilai HPP, dan volume penjualan.",
                f"1. Gunakan bahan sesuai takaran resep. Bahan paling sensitif: {top_b}. "
                f"Kelebihan takaran 10% pada {top.nama_bahan} setara sekitar {rp(top.spend * 0.10)} selama dua bulan.",
                f"2. Terapkan FEFO (dahulukan bahan yang lebih cepat kedaluwarsa), terutama bahan bernilai tinggi: {fefo}.",
                "3. Catat pembuangan bahan harian (dalam gram/ml) agar kerugian nyata tiap bahan bisa dipantau secara rutin.",
                f"4. Sesuaikan jumlah produksi batch. Kurangi produksi berlebih pada menu ber-HPP tinggi dengan penjualan lambat: {lw}.",
                f"5. Awasi produk dengan potensi kerugian terbesar jika terbuang: {tp}.",
            ]
        )