"""
Agent Resep — Modul Inti 1: Knowledge Base & Input Parser
Menangani pemuatan basis pengetahuan resep & stok (MySQL 'dimsy' / Excel / CSV),
normalisasi angka Indonesia, pencocokan varian produk, dan parsing stok manual.
"""
from __future__ import annotations

import csv
import datetime
import io
import re
import zipfile
from dataclasses import dataclass, field
from datetime import date
from decimal import Decimal, ROUND_HALF_UP
from pathlib import Path
from typing import Any, Dict, Literal, Optional

import pandas as pd
from pydantic import BaseModel, Field

DISCRETE_UNITS = {"pcs", "butir", "lembar", "pasang"}


# =============================================================================
# 1. PARSER & FORMAT ANGKA INDONESIA
# =============================================================================
def parse_num(raw: Any) -> Optional[Decimal]:
    """'26,00'->26.00 | '24240,000'->24240 | 'Rp55.000'->55000 | ''->None."""
    s = str(raw if raw is not None else "").strip().replace("Rp", "").replace(" ", "")
    if not s:
        return None
    if "," in s:
        s = s.replace(".", "").replace(",", ".")
    elif re.fullmatch(r"\d{1,3}(\.\d{3})+", s):
        s = s.replace(".", "")
    try:
        return Decimal(s)
    except Exception:
        return None


def parse_date(raw: str) -> Optional[date]:
    try:
        return datetime.datetime.strptime(raw.strip(), "%d/%m/%Y").date()
    except Exception:
        return None


def to_decimal(val: Any) -> Optional[Decimal]:
    if val is None or (isinstance(val, float) and pd.isna(val)):
        return None
    if isinstance(val, Decimal):
        return val
    if isinstance(val, (int, float)):
        return Decimal(str(val))
    return parse_num(val)


def to_date(val: Any) -> Optional[date]:
    if val is None or (isinstance(val, float) and pd.isna(val)):
        return None
    if isinstance(val, (datetime.datetime, pd.Timestamp)):
        return val.date()
    if isinstance(val, date):
        return val
    return parse_date(str(val))


def fmt(x: Decimal | float | int | None, nd: int = 2) -> str:
    """Format angka gaya Indonesia: 1.234,5."""
    if x is None:
        return "-"
    d = Decimal(str(x)).quantize(Decimal(1).scaleb(-nd), rounding=ROUND_HALF_UP)
    s = f"{d:,.{nd}f}".replace(",", "_").replace(".", ",").replace("_", ".")
    if "," in s:
        s = s.rstrip("0").rstrip(",")
    return s


def num(d: Decimal, nd: int = 4) -> float:
    return float(round(d, nd))


# =============================================================================
# 2. STRUKTUR KNOWLEDGE BASE
# =============================================================================
@dataclass
class RecipeLine:
    ingredient_id: str
    ingredient: str
    group: str
    qty: Decimal
    unit: str
    note: str


@dataclass
class Recipe:
    product_id: str
    name: str
    series: str
    package: str
    yield_pcs: Decimal
    lines: list[RecipeLine] = field(default_factory=list)

    @property
    def label(self) -> str:
        pk = f" paket {self.package}" if self.package not in ("", "-") else ""
        return f"{self.name} [{self.series}{pk}, isi {int(self.yield_pcs)} pcs]"


@dataclass
class StockItem:
    ingredient_id: str
    name: str
    category: str
    stock: Optional[Decimal]
    unit: str
    minimum: Decimal
    updated: Optional[date]


class KnowledgeBase:
    """Basis pengetahuan resep & stok dari folder CSV atau arsip ZIP."""

    def __init__(self, source: str | Path):
        self.source = Path(source)
        self.recipes: dict[str, Recipe] = {}
        self.stock: dict[str, StockItem] = {}
        self.load_warnings: list[str] = []
        self._load()

    def _read_csv(self, suffix: str) -> list[dict[str, str]]:
        if self.source.is_dir():
            hits = [p for p in self.source.rglob("*.csv") if p.name.endswith(suffix)]
            if not hits:
                raise FileNotFoundError(f"File '*{suffix}' tidak ditemukan di {self.source}")
            text = hits[0].read_text(encoding="utf-8-sig")
        elif zipfile.is_zipfile(self.source):
            with zipfile.ZipFile(self.source) as z:
                hits = [n for n in z.namelist() if n.endswith(suffix)]
                if not hits:
                    raise FileNotFoundError(f"File '*{suffix}' tidak ada di dalam {self.source}")
                text = z.read(hits[0]).decode("utf-8-sig")
        else:
            raise FileNotFoundError(f"Sumber data bukan folder/zip: {self.source}")
        rows = list(csv.DictReader(io.StringIO(text)))
        return [{(k or "").strip(): (v or "").strip() for k, v in r.items()} for r in rows]

    def _load(self) -> None:
        catalog = {r["id_produk"]: r for r in self._read_csv("fix_data_produk.csv") if r.get("id_produk")}

        for r in self._read_csv("stok_gudang_dummy.csv"):
            if not r.get("id_bahan"):
                continue
            self.stock[r["id_bahan"]] = StockItem(
                ingredient_id=r["id_bahan"],
                name=r["nama_bahan_baku"],
                category=r["kategori"],
                stock=parse_num(r["stok_aktual"]),
                unit=r["satuan"],
                minimum=parse_num(r["stok_minimum"]) or Decimal(0),
                updated=parse_date(r["update_terakhir"]),
            )

        for r in self._read_csv("komposisi_produk.csv"):
            pid = r.get("id_produk")
            if not pid:
                continue
            if pid not in self.recipes:
                self.recipes[pid] = Recipe(
                    product_id=pid,
                    name=r["nama_produk"],
                    series=r["kategori_produk"],
                    package=r["paket_produk"],
                    yield_pcs=parse_num(r["isi_produk"]) or Decimal(1),
                )
            qty = parse_num(r["jumlah_pemakaian"])
            if qty is None:
                self.load_warnings.append(f"{pid}/{r['id_bahan']}: jumlah_pemakaian kosong, baris diabaikan")
                continue
            self.recipes[pid].lines.append(
                RecipeLine(
                    r["id_bahan"],
                    r["nama_bahan"],
                    r["kelompok_hpp"],
                    qty,
                    r["satuan_pemakaian"],
                    r["keterangan"],
                )
            )

        for pid, rec in self.recipes.items():
            if pid not in catalog:
                self.load_warnings.append(f"{pid} ada di komposisi tapi tidak di katalog produk")

    def recipe(self, product_id: str) -> Recipe:
        if product_id not in self.recipes:
            raise KeyError(f"Produk '{product_id}' tidak ada di basis pengetahuan")
        return self.recipes[product_id]


class DatabaseKnowledgeBase(KnowledgeBase):
    """Adaptor KnowledgeBase yang memuat data dari MySQL 'dimsy' via data_loader."""

    def __init__(self, source: str = "mysql://dimsy"):
        self.source = source
        self.recipes: dict[str, Recipe] = {}
        self.stock: dict[str, StockItem] = {}
        self.load_warnings: list[str] = []
        self._load()

    def _load(self) -> None:
        from ai_backend.data_loader import (
            cari_file_data,
            muat_data_produk,
            muat_komposisi_produk,
            muat_stok_gudang,
        )

        try:
            df_prod = muat_data_produk()
            df_stok = muat_stok_gudang()
            df_komp = muat_komposisi_produk()
        except Exception:
            path_excel = cari_file_data("komposisi_produk")
            xl = pd.ExcelFile(path_excel)
            df_prod = xl.parse("fix_data_produk")
            df_stok = xl.parse("stok_gudang_dummy")
            df_komp = xl.parse("komposisi_produk")

        catalog = {
            str(r["id_produk"]).strip(): r
            for _, r in df_prod.iterrows()
            if pd.notna(r.get("id_produk"))
        }

        for _, r in df_stok.iterrows():
            bid = str(r.get("id_bahan") or "").strip()
            if not bid or bid.lower() == "nan":
                continue
            self.stock[bid] = StockItem(
                ingredient_id=bid,
                name=str(r.get("nama_bahan_baku") or "").strip(),
                category=str(r.get("kategori") or "").strip(),
                stock=to_decimal(r.get("stok_aktual")),
                unit=str(r.get("satuan") or "").strip(),
                minimum=to_decimal(r.get("stok_minimum")) or Decimal(0),
                updated=to_date(r.get("update_terakhir")),
            )

        for _, r in df_komp.iterrows():
            pid = str(r.get("id_produk") or "").strip()
            if not pid or pid.lower() == "nan":
                continue
            if pid not in self.recipes:
                self.recipes[pid] = Recipe(
                    product_id=pid,
                    name=str(r.get("nama_produk") or "").strip(),
                    series=str(r.get("kategori_produk") or "").strip(),
                    package=str(r.get("paket_produk") or "-").strip(),
                    yield_pcs=to_decimal(r.get("isi_produk")) or Decimal(1),
                )
            qty = to_decimal(r.get("jumlah_pemakaian"))
            if qty is None:
                continue
            self.recipes[pid].lines.append(
                RecipeLine(
                    ingredient_id=str(r.get("id_bahan") or "").strip(),
                    ingredient=str(r.get("nama_bahan") or "").strip(),
                    group=str(r.get("kelompok_hpp") or "").strip(),
                    qty=qty,
                    unit=str(r.get("satuan_pemakaian") or "").strip(),
                    note=str(r.get("keterangan") or "").strip(),
                )
            )

        for pid in self.recipes:
            if pid not in catalog:
                self.load_warnings.append(f"{pid} ada di komposisi tapi tidak di katalog produk")


# =============================================================================
# 3. PEMAHAMAN INPUT & PENCOCOKAN PRODUK
# =============================================================================
class Parsed(BaseModel):
    intent: Literal["recipe", "calculate", "feasibility", "unknown"] = Field(
        description="recipe=info resep/bahan/takaran; calculate=hitung kebutuhan bahan; "
        "feasibility=cek stok/produksi maksimum/bahan pembatas; unknown=lainnya"
    )
    product_text: str = Field(default="")
    product_id: Optional[str] = Field(default=None)
    isi: Optional[int] = Field(default=None)
    paket_label: Optional[Literal["A", "B"]] = Field(default=None)
    target_qty: Optional[float] = Field(default=None)
    target_unit: Optional[Literal["paket", "pcs"]] = Field(default=None)


_KW_FEAS = [
    "stok", "maksimum", "maksimal", "maks ", "bisa dibuat", "bisa diproduksi",
    "bisa produksi", "cukup", "pembatas", "kendala", "limiting", "feasib",
    "sanggup", "berapa banyak", "kekurangan",
]
_KW_CALC = [
    "hitung", "kebutuhan", "butuh", "perlu", "target", "kalkulasi",
    "kalkulator", "untuk produksi", "produksi", "bikin", "membuat", "buat ",
]
_KW_RECIPE = ["resep", "komposisi", "bahan", "takaran", "info", "informasi", "isi resep", "apa saja"]

_NORM = {"regular": "reguler", "mozzarella": "mozarella", "mozarela": "mozarella", "keju": "keju"}
_SERIES_WORDS = {"premium", "reguler", "family"}


def rule_parse(text: str) -> Parsed:
    low = text.lower()
    pid_m = re.search(r"prod[-\s]?(\d{1,3})", low)
    pid = f"PROD-{int(pid_m.group(1)):03d}" if pid_m else None
    work = re.sub(r"prod[-\s]?\d{1,3}", " ", low)

    isi = None
    m = re.search(r"(?:isi|ukuran)\s*(\d{1,2})\b", work)
    if m:
        isi = int(m.group(1))
        work = work.replace(m.group(0), " ")
    label = None
    m = re.search(r"\bpaket\s+([ab])\b", work)
    if m:
        label = m.group(1).upper()
        work = work.replace(m.group(0), " ")

    qty = unit = None
    m = re.search(r"(\d+(?:[.,]\d+)?)\s*(paket|porsi|box|pack|pcs|buah|biji)\b", work)
    if m:
        qty = float(m.group(1).replace(",", "."))
        unit = "pcs" if m.group(2) in ("pcs", "buah", "biji") else "paket"
        work = work.replace(m.group(0), " ")
    else:
        m = re.search(r"(?:untuk|target|buat|bikin|membuat|produksi)\s+(\d+(?:[.,]\d+)?)\b", work)
        if m:
            qty = float(m.group(1).replace(",", "."))
            unit = "paket"

    if any(k in low for k in _KW_FEAS):
        intent = "feasibility"
    elif any(k in low for k in _KW_CALC) or qty is not None:
        intent = "calculate"
    elif any(k in low for k in _KW_RECIPE):
        intent = "recipe"
    else:
        intent = "unknown"

    return Parsed(
        intent=intent,
        product_text=work,
        product_id=pid,
        isi=isi,
        paket_label=label,
        target_qty=qty,
        target_unit=unit,
    )


def _tokens(s: str) -> list[str]:
    return [_NORM.get(t, t) for t in re.findall(r"[a-z0-9]+", s.lower())]


def has_product_hint(kb: KnowledgeBase, p: Parsed) -> bool:
    if p.product_id:
        return True
    vocab = {t for r in kb.recipes.values() for t in _tokens(r.name) if not t.isdigit()} | _SERIES_WORDS
    return bool(set(_tokens(p.product_text)) & (vocab - {"dimsum"}))


def resolve_product(kb: KnowledgeBase, p: Parsed) -> dict:
    if p.product_id:
        if p.product_id in kb.recipes:
            return {"status": "ok", "product_id": p.product_id}
        return {"status": "error", "code": "PRODUCT_NOT_FOUND", "message": f"ID {p.product_id} tidak ditemukan di katalog."}

    recs = list(kb.recipes.values())
    name_tok = {r.product_id: [t for t in _tokens(r.name) if t != "dimsum" and not t.isdigit()] or _tokens(r.name) for r in recs}
    vocab = {t for v in name_tok.values() for t in v} | _SERIES_WORDS
    q = {t for t in _tokens(p.product_text) if t in vocab}
    if not q:
        return {
            "status": "clarify",
            "candidates": [],
            "message": "Produk mana yang Anda maksud? Contoh: 'Dimsum Original Premium isi 6' atau 'PROD-002'.",
        }
    q_series = q & _SERIES_WORDS

    scored = []
    for r in recs:
        series = _tokens(r.series)[0]
        if q_series and series not in q_series:
            continue
        rt = set(name_tok[r.product_id])
        matched = len(rt & q) + len({t for t in rt if t in q_series and t not in q})
        unmatched = len({t for t in q if t not in rt and t not in q_series})
        scored.append((matched / (len(rt) + unmatched), r))
    if not scored:
        return {"status": "clarify", "candidates": [], "message": "Tidak ada produk yang cocok dengan seri yang disebut."}

    top = max(s for s, _ in scored)

    def names(minscore: float) -> list[str]:
        seen, out = set(), []
        for s, r in sorted(scored, key=lambda x: -x[0]):
            k = (r.name, r.series)
            if s >= minscore and k not in seen:
                seen.add(k)
                out.append(f"{r.name} ({r.series})")
        return out[:6]

    if top < 0.3:
        return {"status": "clarify", "candidates": [], "message": "Produk tidak ditemukan. Coba sebut nama produk lebih lengkap."}
    best = [r for s, r in scored if abs(s - top) < 1e-9]
    if top < 0.6 or len({(r.name, r.series) for r in best}) > 1:
        minscore = top - 1e-9 if top >= 0.6 else 0.3
        opts = names(minscore)
        keep = set(opts)
        cands = [
            {"product_id": r.product_id, "label": r.label}
            for sc_, r in sorted(scored, key=lambda x: -x[0])
            if sc_ >= minscore and f"{r.name} ({r.series})" in keep
        ][:12]
        return {
            "status": "clarify",
            "candidates": cands,
            "message": "Maksud Anda yang mana?\n" + "\n".join(f"  - {o}" for o in opts),
        }

    if p.isi is not None:
        best = [r for r in best if int(r.yield_pcs) == p.isi]
    if p.paket_label:
        best = [r for r in best if r.package == p.paket_label]
    if not best:
        return {
            "status": "clarify",
            "candidates": [{"product_id": r.product_id, "label": r.label} for s, r in scored if abs(s - top) < 1e-9],
            "message": "Produk ada, tetapi tidak ada varian dengan isi/paket yang Anda sebut.",
        }
    if len(best) > 1:
        opts = "\n".join(f"  - {r.product_id}: {r.label}" for r in best)
        return {
            "status": "clarify",
            "candidates": [{"product_id": r.product_id, "label": r.label} for r in best],
            "message": f"Produk ini punya beberapa varian, pilih salah satu (sebut 'isi N' atau ID):\n{opts}",
        }
    return {"status": "ok", "product_id": best[0].product_id}


def konversi_satuan_stok(nilai: Decimal, satuan_input: str, satuan_resep: str) -> Optional[Decimal]:
    u_in = satuan_input.lower().strip()
    u_rec = satuan_resep.lower().strip()
    alias = {
        "kilogram": "kg", "kilo": "kg", "gr": "gram", "g": "gram",
        "l": "liter", "buah": "pcs", "biji": "pcs",
    }
    u_in = alias.get(u_in, u_in)
    u_rec = alias.get(u_rec, u_rec)

    if u_in == u_rec:
        return nilai
    konv = {
        ("kg", "gram"): Decimal(1000),
        ("gram", "kg"): Decimal("0.001"),
        ("liter", "ml"): Decimal(1000),
        ("ml", "liter"): Decimal("0.001"),
    }
    return nilai * konv[(u_in, u_rec)] if (u_in, u_rec) in konv else None


def parse_stok_manual_user(teks: str, kb: KnowledgeBase) -> Dict[str, tuple]:
    """Ekstrak stok manual dari teks bebas user menjadi {id_bahan: (nama, qty_resep, unit_resep)}."""
    low = teks.lower()
    low = re.sub(r"\([^)]*\)", " ", low)
    low = re.sub(r"\b1/2\s*kg\b", " ", low)
    low = re.sub(r"\s+", " ", low).strip()
    low = low.replace("daging ayam", "daging paha giling").replace("ayam giling", "daging paha giling")
    if "ayam" in low and "daging" not in low:
        low = re.sub(r"\bayam\b", "daging paha giling", low)

    pat = r"([a-z\s]{2,45}?)\s+(\d+(?:[.,]\d+)?)\s*(kilogram|kilo|kg|gram|gr|g|liter|ml|l|pcs|buah|butir|pack|botol|bungkus|lembar|pasang|ikat|papan)\b"
    hasil: Dict[str, tuple] = {}

    for m in re.finditer(pat, low):
        kandidat_nama = re.sub(
            r"\b(stok|saya|punya|ada|kalau|jika|dengan|dan|sebanyak|ditambah|tambah|nambah|kurangi|dikurangi|lagi|menjadi|jadi)\b",
            " ",
            m.group(1),
        ).strip()
        kandidat_nama = re.sub(r"\b(kulit|daging|ayam|dimsum|tepung|keju|saus|minyak)nya\b", r"\1", kandidat_nama)
        if not kandidat_nama:
            continue
        jumlah = to_decimal(m.group(2))
        satuan = m.group(3)
        if jumlah is None or jumlah <= 0:
            continue

        toks = set(re.findall(r"[a-z]+", kandidat_nama))
        if not toks:
            continue

        cocok_list = []
        for st in kb.stock.values():
            st_toks = set(re.findall(r"[a-z]+", st.name.lower()))
            skor = len(toks & st_toks) / len(toks)
            if skor >= 0.5:
                cocok_list.append((skor, st))

        cocok_list.sort(key=lambda x: -x[0])
        for _, st in cocok_list[:2]:
            qty_konv = konversi_satuan_stok(jumlah, satuan, st.unit)
            if qty_konv is not None:
                hasil[st.ingredient_id] = (st.name, qty_konv, st.unit)

    return hasil