from __future__ import annotations

import argparse
import csv
import io
import json
import math
import os
import re
import sys
import zipfile
from dataclasses import dataclass, field
from datetime import date, datetime
from decimal import Decimal, ROUND_HALF_UP
from pathlib import Path
from typing import Any, Callable, Literal, Optional, TypedDict

from langchain_core.tools import tool
from langgraph.graph import END, START, StateGraph
from pydantic import BaseModel, Field, ValidationError

# =============================================================================
# 0. KONFIGURASI
# =============================================================================
DISCRETE_UNITS = {"pcs", "butir", "lembar", "pasang"} 


# =============================================================================
# 1. PARSER ANGKA / FORMAT INDONESIA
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
        return datetime.strptime(raw.strip(), "%d/%m/%Y").date()
    except Exception:
        return None


def fmt(x: Decimal | float | int | None, nd: int = 2) -> str:
    """Format angka gaya Indonesia: 1.234,5"""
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
# 2. KNOWLEDGE BASE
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
                ingredient_id=r["id_bahan"], name=r["nama_bahan_baku"], category=r["kategori"],
                stock=parse_num(r["stok_aktual"]), unit=r["satuan"],
                minimum=parse_num(r["stok_minimum"]) or Decimal(0),
                updated=parse_date(r["update_terakhir"]),
            )

        for r in self._read_csv("komposisi_produk.csv"):
            pid = r.get("id_produk")
            if not pid:
                continue
            if pid not in self.recipes:
                self.recipes[pid] = Recipe(
                    product_id=pid, name=r["nama_produk"], series=r["kategori_produk"],
                    package=r["paket_produk"], yield_pcs=parse_num(r["isi_produk"]) or Decimal(1),
                )
            qty = parse_num(r["jumlah_pemakaian"])
            if qty is None:
                self.load_warnings.append(f"{pid}/{r['id_bahan']}: jumlah_pemakaian kosong, baris diabaikan")
                continue
            self.recipes[pid].lines.append(RecipeLine(
                r["id_bahan"], r["nama_bahan"], r["kelompok_hpp"], qty, r["satuan_pemakaian"], r["keterangan"]))

        for pid, rec in self.recipes.items():
            if pid not in catalog:
                self.load_warnings.append(f"{pid} ada di komposisi tapi tidak di katalog produk")
            for ln in rec.lines:
                st = self.stock.get(ln.ingredient_id)
                if st is None:
                    self.load_warnings.append(f"{pid}: bahan {ln.ingredient_id} tidak punya data stok")
                elif st.unit != ln.unit:
                    self.load_warnings.append(
                        f"{pid}: satuan {ln.ingredient_id} beda (resep={ln.unit}, stok={st.unit})")

    def recipe(self, product_id: str) -> Recipe:
        if product_id not in self.recipes:
            raise KeyError(f"Produk '{product_id}' tidak ada di basis pengetahuan")
        return self.recipes[product_id]


# =============================================================================
# 3. KALKULASI DETERMINISTIK
# =============================================================================
def _need(qty: Decimal, factor: Decimal, unit: str) -> Decimal:
    raw = qty * factor
    return Decimal(math.ceil(raw)) if unit in DISCRETE_UNITS else raw


def scale_recipe(rec: Recipe, target_qty: Decimal, target_unit: str) -> dict:
    """Faktor skala = pcs target / pcs hasil resep standar."""
    if target_qty <= 0:
        raise ValueError("Target produksi harus > 0")
    target_pcs = target_qty * rec.yield_pcs if target_unit == "paket" else target_qty
    factor = target_pcs / rec.yield_pcs
    items = [{
        "ingredient_id": ln.ingredient_id, "ingredient": ln.ingredient, "group": ln.group,
        "unit": ln.unit, "std_qty": num(ln.qty), "need": num(_need(ln.qty, factor, ln.unit)),
    } for ln in rec.lines]
    return {"factor": factor, "target_pcs": target_pcs, "items": items}


def max_batches(rec: Recipe, kb: KnowledgeBase, use_safety: bool) -> dict:
    """Jumlah resep standar (paket) maksimum yg dapat dibuat dari stok + penyebab pembatas."""
    rows, ratios = [], []
    for ln in rec.lines:
        st = kb.stock.get(ln.ingredient_id)
        if st is None or st.stock is None:
            avail, ratio = None, Decimal(0)
        else:
            avail = max(st.stock - st.minimum, Decimal(0)) if use_safety else st.stock
            ratio = avail / ln.qty if ln.qty > 0 else Decimal("Infinity")
        ratios.append(ratio)
        rows.append({"ln": ln, "avail": avail, "ratio": ratio})
    finite = [r for r in ratios if r.is_finite()]
    min_ratio = min(finite) if finite else Decimal(0)
    n = int(min_ratio.to_integral_value(rounding="ROUND_FLOOR"))
    limiting = [r["ln"] for r in rows if r["ratio"] == min_ratio]
    return {"rows": rows, "max_paket": n, "min_ratio": min_ratio, "limiting": limiting}


# =============================================================================
# 4. EXPERT SYSTEM
# =============================================================================
@dataclass
class Rule:
    name: str
    applies_to: str                                   
    condition: Callable[[dict, list[dict]], bool]
    action: Callable[[dict, list[dict]], list[dict]]  


class InferenceEngine:
    """Forward chaining: ulangi sampai tidak ada aturan baru yang bisa menyala."""

    def __init__(self, rules: list[Rule]):
        self.rules = rules

    def run(self, facts: list[dict]) -> tuple[list[dict], list[str]]:
        wm, fired, trace = list(facts), set(), []
        changed = True
        while changed:
            changed = False
            for i, f in enumerate(list(wm)):
                for r in self.rules:
                    key = (r.name, id(f))
                    if key in fired or f["type"] != r.applies_to:
                        continue
                    if r.condition(f, wm):
                        fired.add(key)
                        wm.extend(r.action(f, wm))
                        trace.append(r.name)
                        changed = True
        return [f for f in wm if f["type"] == "finding"], trace


def _finding(sev: str, rule: str, msg: str) -> dict:
    return {"type": "finding", "severity": sev, "rule": rule, "message": msg}


def build_rule_base() -> list[Rule]:
    def ing_facts(wm): return [f for f in wm if f["type"] == "ingredient"]

    R = []
    R.append(Rule("R1_DATA_STOK_HILANG", "ingredient",
                  lambda f, wm: f["stock"] is None,
                  lambda f, wm: [_finding("KRITIS", "R1", f"Data stok {f['name']} tidak ada -> produksi dianggap tidak bisa.")]))
    R.append(Rule("R2_STOK_DI_BAWAH_MINIMUM", "ingredient",
                  lambda f, wm: f["stock"] is not None and f["stock"] < f["minimum"],
                  lambda f, wm: [_finding("PERINGATAN", "R2",
                                          f"{f['name']} sudah di bawah stok minimum ({fmt(f['stock'])} < {fmt(f['minimum'])} {f['unit']}).")]))
    R.append(Rule("R3_BAHAN_PEMBATAS", "ingredient",
                  lambda f, wm: f["ratio"] == min(i["ratio"] for i in ing_facts(wm)),
                  lambda f, wm: [{"type": "limiting", "ing": f},
                                 _finding("INFO", "R3", f"{f['name']} adalah bahan pembatas "
                                                        f"(stok {fmt(f['stock'])} {f['unit']}, butuh {fmt(f['per_batch'])} {f['unit']}/paket).")]))
    R.append(Rule("R4_PRODUKSI_MAKS_MENEMBUS_MINIMUM", "ingredient",
                  lambda f, wm: f["stock"] is not None and f["stock"] >= f["minimum"]
                  and f["stock"] - f["per_batch"] * f["max_paket"] < f["minimum"] and f["max_paket"] > 0,
                  lambda f, wm: [_finding("PERINGATAN", "R4",
                                          f"Produksi maksimum menyisakan {f['name']} {fmt(f['stock'] - f['per_batch'] * f['max_paket'])} "
                                          f"{f['unit']}, di bawah stok minimum ({fmt(f['minimum'])}).")]))
    R.append(Rule("R5_KEKURANGAN_UNTUK_TARGET", "ingredient",
                  lambda f, wm: f.get("target_need") is not None and (f["stock"] or Decimal(0)) < f["target_need"],
                  lambda f, wm: [_finding("KRITIS", "R5",
                                          f"Untuk target, {f['name']} kurang {fmt(f['target_need'] - (f['stock'] or Decimal(0)))} {f['unit']} "
                                          f"(butuh {fmt(f['target_need'])}, stok {fmt(f['stock'])}).")]))
    R.append(Rule("R6_REKOMENDASI_RESTOK", "limiting",
                  lambda f, wm: True,
                  lambda f, wm: [_finding("INFO", "R6",
                                          f"Rekomendasi: tambah stok {f['ing']['name']} minimal "
                                          f"{fmt(f['ing']['per_batch'] * (f['ing']['max_paket'] + 1) - (f['ing']['stock'] or Decimal(0)))} "
                                          f"{f['ing']['unit']} untuk menambah 1 paket produksi.")]))
    return R


ENGINE = InferenceEngine(build_rule_base())


def diagnose(rec: Recipe, kb: KnowledgeBase, mx: dict, target_scaled: Optional[dict]) -> tuple[list[dict], list[str]]:
    need_by_id = {i["ingredient_id"]: Decimal(str(i["need"])) for i in target_scaled["items"]} if target_scaled else {}
    facts: list[dict] = []
    for r in mx["rows"]:
        ln, st = r["ln"], kb.stock.get(r["ln"].ingredient_id)
        stock = st.stock if st else None
        facts.append({
            "type": "ingredient", "id": ln.ingredient_id, "name": ln.ingredient, "unit": ln.unit,
            "stock": stock, "minimum": st.minimum if st else Decimal(0), "per_batch": ln.qty,
            "ratio": r["ratio"], "max_paket": mx["max_paket"],
            "target_need": need_by_id.get(ln.ingredient_id),
        })
    return ENGINE.run(facts)


# =============================================================================
# 5. LANGCHAIN TOOLS 
# =============================================================================
def _tool_error(code: str, e: Exception | str) -> dict:
    return {"status": "error", "error": {"code": code, "message": str(e).strip("'\"")}}


def build_tools(kb: KnowledgeBase):
    @tool
    def search_product(product_text: str = "", product_id: Optional[str] = None,
                       isi: Optional[int] = None, paket_label: Optional[str] = None) -> dict:
        """Cari ID produk dari nama (mis. 'mentai cheese premium') + isi/paket. Hasil: ok (product_id) atau needs_clarification (daftar kandidat)."""
        res = resolve_product(kb, Parsed(intent="recipe", product_text=product_text, product_id=product_id,
                                         isi=isi, paket_label=paket_label))
        if res["status"] == "ok":
            return {"status": "ok", "product_id": res["product_id"], "label": kb.recipe(res["product_id"]).label}
        if res["status"] == "error":
            return {"status": "error", "error": {"code": res["code"], "message": res["message"]}}
        return {"status": "needs_clarification", "message": res["message"], "candidates": res["candidates"]}

    @tool
    def get_recipe_info(product_id: str) -> dict:
        """Ambil resep standar suatu produk: daftar bahan, takaran, satuan, dan jumlah pcs yang dihasilkan."""
        try:
            rec = kb.recipe(product_id)
        except KeyError as e:
            return _tool_error("PRODUCT_NOT_FOUND", e)
        return {"status": "ok", "product_id": rec.product_id, "name": rec.name, "series": rec.series,
                "package": rec.package, "yield_pcs": int(rec.yield_pcs), "label": rec.label,
                "lines": [{"ingredient_id": l.ingredient_id, "ingredient": l.ingredient, "group": l.group,
                           "qty": num(l.qty), "unit": l.unit, "note": l.note} for l in rec.lines]}

    @tool
    def calculate_ingredients(product_id: str, target_qty: float, target_unit: str = "paket") -> dict:
        """Hitung kebutuhan bahan baku untuk target produksi (target_unit: 'paket' atau 'pcs') memakai faktor skala resep standar."""
        try:
            rec = kb.recipe(product_id)
            sc = scale_recipe(rec, Decimal(str(target_qty)), target_unit)
        except KeyError as e:
            return _tool_error("PRODUCT_NOT_FOUND", e)
        except ValueError as e:
            return _tool_error("INVALID_TARGET", e)
        return {"status": "ok", "product_id": product_id, "label": rec.label, "target_qty": target_qty,
                "target_unit": target_unit, "target_pcs": num(sc["target_pcs"]), "yield_pcs": int(rec.yield_pcs),
                "scale_factor": num(sc["factor"], 6), "items": sc["items"]}

    @tool
    def check_production_feasibility(product_id: str, target_qty: Optional[float] = None,
                                     target_unit: str = "paket") -> dict:
        """Periksa stok: produksi maksimum (paket & pcs), bahan pembatas, dan (opsional) kecukupan stok untuk sebuah target."""
        try:
            rec = kb.recipe(product_id)
            target_scaled = scale_recipe(rec, Decimal(str(target_qty)), target_unit) if target_qty else None
        except KeyError as e:
            return _tool_error("PRODUCT_NOT_FOUND", e)
        except ValueError as e:
            return _tool_error("INVALID_TARGET", e)
        mx = max_batches(rec, kb, use_safety=False)
        mx_safe = max_batches(rec, kb, use_safety=True)
        findings, trace = diagnose(rec, kb, mx, target_scaled)

        need_by_id = {i["ingredient_id"]: i["need"] for i in target_scaled["items"]} if target_scaled else {}
        table = []
        for r in mx["rows"]:
            ln = r["ln"]; st = kb.stock.get(ln.ingredient_id)
            table.append({"ingredient_id": ln.ingredient_id, "ingredient": ln.ingredient, "unit": ln.unit,
                          "per_paket": num(ln.qty), "stock": num(st.stock) if st and st.stock is not None else None,
                          "minimum": num(st.minimum) if st else None,
                          "max_paket_from_this": int(r["ratio"].to_integral_value(rounding="ROUND_FLOOR"))
                          if r["ratio"].is_finite() else None,
                          "target_need": need_by_id.get(ln.ingredient_id)})
        feasible = None
        if target_scaled:
            feasible = all(t["stock"] is not None and t["stock"] >= t["target_need"] for t in table)
        return {"status": "ok", "product_id": product_id, "label": rec.label, "yield_pcs": int(rec.yield_pcs),
                "max_paket": mx["max_paket"], "max_pcs": mx["max_paket"] * int(rec.yield_pcs),
                "max_paket_keep_minimum": mx_safe["max_paket"],
                "max_pcs_keep_minimum": mx_safe["max_paket"] * int(rec.yield_pcs),
                "limiting": [{"ingredient": l.ingredient, "unit": l.unit} for l in mx["limiting"]],
                "limiting_keep_minimum": [l.ingredient for l in mx_safe["limiting"]],
                "table": table, "target_qty": target_qty, "target_unit": target_unit if target_qty else None,
                "target_feasible": feasible,
                "findings": [{k: f[k] for k in ("severity", "rule", "message")} for f in findings],
                "rules_fired": trace}

    return {"search": search_product, "recipe": get_recipe_info, "calc": calculate_ingredients,
            "feas": check_production_feasibility}


# =============================================================================
# 6. PEMAHAMAN INPUT  
# =============================================================================
class Parsed(BaseModel):
    """Hasil pemahaman kalimat user oleh parser aturan."""
    intent: Literal["recipe", "calculate", "feasibility", "unknown"] = Field(
        description="recipe=info resep/bahan/takaran; calculate=hitung kebutuhan bahan utk target produksi; "
                    "feasibility=cek stok/produksi maksimum/bahan pembatas; unknown=lainnya")
    product_text: str = Field(default="", description="Nama produk persis seperti disebut user (termasuk seri premium/reguler/family bila ada), tanpa angka target")
    product_id: Optional[str] = Field(default=None, description="ID produk bila disebut eksplisit, mis. PROD-002")
    isi: Optional[int] = Field(default=None, description="Isi per paket (pcs) bila disebut, mis. 'isi 6'")
    paket_label: Optional[Literal["A", "B"]] = Field(default=None, description="Paket A/B untuk Reguler Series")
    target_qty: Optional[float] = Field(default=None, description="Jumlah target produksi bila disebut")
    target_unit: Optional[Literal["paket", "pcs"]] = Field(default=None, description="Satuan target")


_KW_FEAS = ["stok", "maksimum", "maksimal", "maks ", "bisa dibuat", "bisa diproduksi", "bisa produksi", "cukup",
            "pembatas", "kendala", "limiting", "feasib", "sanggup", "berapa banyak", "kekurangan"]
_KW_CALC = ["hitung", "kebutuhan", "butuh", "perlu", "target", "kalkulasi", "kalkulator", "untuk produksi",
            "produksi", "bikin", "membuat", "buat "]
_KW_RECIPE = ["resep", "komposisi", "bahan", "takaran", "info", "informasi", "isi resep", "apa saja"]


def rule_parse(text: str) -> Parsed:
    low = text.lower()
    pid_m = re.search(r"prod[-\s]?(\d{1,3})", low)
    pid = f"PROD-{int(pid_m.group(1)):03d}" if pid_m else None
    work = re.sub(r"prod[-\s]?\d{1,3}", " ", low)

    isi = None
    m = re.search(r"(?:isi|ukuran)\s*(\d{1,2})\b", work)
    if m:
        isi = int(m.group(1)); work = work.replace(m.group(0), " ")
    label = None
    m = re.search(r"\bpaket\s+([ab])\b", work)
    if m:
        label = m.group(1).upper(); work = work.replace(m.group(0), " ")

    qty = unit = None
    m = re.search(r"(\d+(?:[.,]\d+)?)\s*(paket|porsi|box|pack|pcs|buah|biji)\b", work)
    if m:
        qty = float(m.group(1).replace(",", "."))
        unit = "pcs" if m.group(2) in ("pcs", "buah", "biji") else "paket"
        work = work.replace(m.group(0), " ")
    else:
        m = re.search(r"(?:untuk|target|buat|bikin|membuat|produksi)\s+(\d+(?:[.,]\d+)?)\b", work)
        if m:
            qty = float(m.group(1).replace(",", ".")); unit = "paket"

    if any(k in low for k in _KW_FEAS):
        intent = "feasibility"
    elif any(k in low for k in _KW_CALC) or qty is not None:
        intent = "calculate"
    elif any(k in low for k in _KW_RECIPE):
        intent = "recipe"
    else:
        intent = "unknown"
    return Parsed(intent=intent, product_text=work, product_id=pid, isi=isi, paket_label=label,
                  target_qty=qty, target_unit=unit)


# =============================================================================
# 7. PENCOCOKAN PRODUK
# =============================================================================
_NORM = {"regular": "reguler", "mozzarella": "mozarella", "mozarela": "mozarella", "keju": "keju"}
_SERIES_WORDS = {"premium", "reguler", "family"}


def _tokens(s: str) -> list[str]:
    return [_NORM.get(t, t) for t in re.findall(r"[a-z0-9]+", s.lower())]


def has_product_hint(kb: KnowledgeBase, p: Parsed) -> bool:
    """True jika pesan menyebut ID produk atau kata yang dikenal dari nama produk."""
    if p.product_id:
        return True
    vocab = {t for r in kb.recipes.values() for t in _tokens(r.name)} | _SERIES_WORDS
    return bool(set(_tokens(p.product_text)) & (vocab - {"dimsum"}))


def resolve_product(kb: KnowledgeBase, p: Parsed) -> dict:
    """Kembalikan {status: ok, product_id} | {status: clarify, message, candidates} | {status: error, code, message}."""
    if p.product_id:
        if p.product_id in kb.recipes:
            return {"status": "ok", "product_id": p.product_id}
        return {"status": "error", "code": "PRODUCT_NOT_FOUND", "message": f"ID {p.product_id} tidak ditemukan di katalog."}

    recs = list(kb.recipes.values())
    name_tok = {r.product_id: [t for t in _tokens(r.name) if t != "dimsum"] or _tokens(r.name) for r in recs}
    vocab = {t for v in name_tok.values() for t in v} | _SERIES_WORDS
    q = {t for t in _tokens(p.product_text) if t in vocab}
    if not q:
        return {"status": "clarify", "candidates": [], "message": "Produk mana yang Anda maksud? Contoh: 'Dimsum Original Premium isi 6' atau 'PROD-002'."}
    q_series = q & _SERIES_WORDS

    scored = []
    for r in recs:
        series = _tokens(r.series)[0]
        if q_series and series not in q_series:
            continue
        rt = set(name_tok[r.product_id])
        matched = len(rt & q) + len({t for t in rt if t in q_series and t not in q} )
        unmatched = len({t for t in q if t not in rt and t not in q_series})
        scored.append((matched / (len(rt) + unmatched), r))
    if not scored:
        return {"status": "clarify", "candidates": [], "message": "Tidak ada produk yang cocok dengan seri yang disebut."}

    top = max(s for s, _ in scored)

    def names(minscore):
        seen, out = set(), []
        for s, r in sorted(scored, key=lambda x: -x[0]):
            k = (r.name, r.series)
            if s >= minscore and k not in seen:
                seen.add(k); out.append(f"{r.name} ({r.series})")
        return out[:6]

    if top < 0.3:
        return {"status": "clarify", "candidates": [], "message": "Produk tidak ditemukan. Coba sebut nama produk lebih lengkap."}
    best = [r for s, r in scored if abs(s - top) < 1e-9]
    if top < 0.6 or len({(r.name, r.series) for r in best}) > 1:
        minscore = top - 1e-9 if top >= 0.6 else 0.3
        opts = names(minscore)
        keep = {o for o in opts}
        cands = [{"product_id": r.product_id, "label": r.label} for sc_, r in sorted(scored, key=lambda x: -x[0])
                 if sc_ >= minscore and f"{r.name} ({r.series})" in keep][:12]
        return {"status": "clarify", "candidates": cands,
                "message": "Maksud Anda yang mana?\n" + "\n".join(f"  - {o}" for o in opts)}

    if p.isi is not None:
        best = [r for r in best if int(r.yield_pcs) == p.isi]
    if p.paket_label:
        best = [r for r in best if r.package == p.paket_label]
    if not best:
        return {"status": "clarify", "candidates": [{"product_id": r.product_id, "label": r.label} for _, r in scored
                                                      if abs(_ - top) < 1e-9],
                "message": "Produk ada, tetapi tidak ada varian dengan isi/paket yang Anda sebut."}
    if len(best) > 1:
        opts = "\n".join(f"  - {r.product_id}: {r.label}" for r in best)
        return {"status": "clarify", "candidates": [{"product_id": r.product_id, "label": r.label} for r in best],
                "message": f"Produk ini punya beberapa varian, pilih salah satu (sebut 'isi N' atau ID):\n{opts}"}
    return {"status": "ok", "product_id": best[0].product_id}


# =============================================================================
# 8. PENYAJIAN HASIL 
# =============================================================================
def _table(headers: list[str], rows: list[list[str]]) -> str:
    w = [max(len(h), *(len(r[i]) for r in rows)) if rows else len(h) for i, h in enumerate(headers)]
    line = lambda cells: "  ".join(c.ljust(w[i]) if i < 2 else c.rjust(w[i]) for i, c in enumerate(cells))
    return "\n".join([line(headers), "  ".join("-" * x for x in w)] + [line(r) for r in rows])


def render_recipe(r: dict) -> str:
    rows = [[l["ingredient_id"], l["ingredient"], fmt(l["qty"]), l["unit"], l["group"]] for l in r["lines"]]
    return (f"RESEP STANDAR - {r['label']}  ({r['product_id']})\n"
            f"Resep standar menghasilkan 1 paket = {r['yield_pcs']} pcs.\n\n"
            + _table(["ID", "Bahan", "Takaran", "Satuan", "Kelompok"], rows))


def render_calc(r: dict) -> str:
    rows = [[i["ingredient_id"], i["ingredient"], fmt(i["std_qty"]), fmt(i["need"]), i["unit"]] for i in r["items"]]
    pk = r["target_pcs"] / r["yield_pcs"]
    return (f"KEBUTUHAN BAHAN - {r['label']}  ({r['product_id']})\n"
            f"Target   : {fmt(r['target_qty'])} {r['target_unit']} = {fmt(r['target_pcs'])} pcs\n"
            f"Faktor skala = {fmt(r['target_pcs'])} pcs / {r['yield_pcs']} pcs (resep standar) = {fmt(r['scale_factor'], 4)}x"
            + ("" if abs(pk - round(pk)) < 1e-9 else "\n(Target pcs bukan kelipatan isi paket; kemasan dibulatkan ke atas.)")
            + "\nSatuan diskrit (pcs, butir, lembar, pasang) dibulatkan ke atas.\n\n"
            + _table(["ID", "Bahan", "Std/paket", "Kebutuhan", "Satuan"], rows))


def render_feas(r: dict) -> str:
    lim = ", ".join(l["ingredient"] for l in r["limiting"])
    out = [f"CEK KELAYAKAN PRODUKSI - {r['label']}  ({r['product_id']})",
           f"Produksi maksimum (stok aktual)       : {r['max_paket']} paket = {r['max_pcs']} pcs",
           f"Bahan pembatas                        : {lim}",
           f"Produksi maks. menjaga stok minimum   : {r['max_paket_keep_minimum']} paket = {r['max_pcs_keep_minimum']} pcs"
           f"  (pembatas: {', '.join(r['limiting_keep_minimum'])})"]
    if r["target_qty"]:
        t = f"{fmt(r['target_qty'])} {r['target_unit']}"
        out.append(f"Target {t:<31}: " + ("CUKUP - semua bahan tersedia" if r["target_feasible"] else "TIDAK CUKUP - lihat kolom Kurang"))
    out.append("")
    rows = []
    for t in sorted(r["table"], key=lambda x: (x["max_paket_from_this"] is None, x["max_paket_from_this"] or 0))[:10]:
        row = [t["ingredient_id"], t["ingredient"], fmt(t["per_paket"]), fmt(t["stock"]), t["unit"],
               str(t["max_paket_from_this"]) if t["max_paket_from_this"] is not None else "-"]
        if r["target_qty"]:
            short = max((t["target_need"] or 0) - (t["stock"] or 0), 0)
            row += [fmt(t["target_need"]), fmt(short) if short else "-"]
        rows.append(row)
    hdr = ["ID", "Bahan", "Butuh/paket", "Stok", "Satuan", "Maks paket"] + (["Butuh target", "Kurang"] if r["target_qty"] else [])
    out.append("10 bahan paling membatasi:")
    out.append(_table(hdr, rows))
    if r["findings"]:
        out.append("\nHASIL INFERENSI (aturan pakar):")
        order = {"KRITIS": 0, "PERINGATAN": 1, "INFO": 2}
        for f in sorted(r["findings"], key=lambda x: order[x["severity"]]):
            out.append(f"  [{f['severity']}] {f['message']}  ({f['rule']})")
    return "\n".join(out)


HELP = ("Saya bisa membantu:\n"
        "  1) Info resep      : 'Resep Dimsum Original Premium isi 6'\n"
        "  2) Hitung bahan    : 'Hitung bahan 20 paket Dimsum Mentai Spicy isi 4'\n"
        "  3) Paket Berdasarkan Stok  : 'Berapa paket Dimsum Original Reguler paket A yang bisa dibuat dari stok?'")


# =============================================================================
# 9. LANGGRAPH
# =============================================================================
class AgentState(TypedDict, total=False):
    user_input: str            
    params: dict               
    pending_text: str   
    parsed: dict
    status: str               
    intent: str
    product_id: str
    answer: str               
    data: dict                
    clarification: dict       
    error: dict                


RESPONSE_KEYS = ("status", "intent", "product_id", "answer", "data", "clarification", "error", "pending_text")
_CONTINUE = "continue"


def build_graph(kb: KnowledgeBase, checkpointer=None):
    """Kompilasi graf agent. Tanpa checkpointer (stateless) agar memori dikelola graf induk."""
    tools = build_tools(kb)

    def understand(state: AgentState) -> AgentState:
        base = {"data": {}, "answer": "", "clarification": {}, "error": {}, "product_id": ""}
        params, text = state.get("params"), (state.get("user_input") or "").strip()
        pending = state.get("pending_text") or ""
        try:
            if params:
                p = Parsed(**params)
            elif text:
                p = rule_parse(text)
                if pending and (p.intent == "unknown" or not has_product_hint(kb, p)):  # jawaban atas klarifikasi
                    p = rule_parse(text + " " + pending)
            else:
                return {**base, "pending_text": "", "status": "error", "intent": "unknown", "answer": "Pesan kosong.",
                        "error": {"code": "EMPTY_INPUT", "message": "Berikan user_input atau params."}}
        except ValidationError as e:
            return {**base, "pending_text": "", "status": "error", "intent": "unknown", "answer": "Parameter tidak valid.",
                    "error": {"code": "INVALID_PARAMS", "message": str(e)}}
        if p.intent == "unknown" and not has_product_hint(kb, p):
            return {**base, "pending_text": "", "status": "out_of_scope", "intent": "unknown", "answer": HELP}
        return {**base, "status": _CONTINUE, "intent": p.intent, "parsed": p.model_dump()}

    def resolve(state: AgentState) -> AgentState:
        p = Parsed(**state["parsed"])
        intent = p.intent if p.intent != "unknown" else "recipe"
        text_mode = not state.get("params")
        pend = ((state.get("pending_text") or "") + " " + state["user_input"]).strip()[-400:] if text_mode else ""

        res = resolve_product(kb, p)
        if res["status"] == "error":
            return {"status": "error", "intent": intent, "answer": res["message"], "pending_text": "",
                    "error": {"code": res["code"], "message": res["message"]}}
        if res["status"] == "clarify":
            return {"status": "needs_clarification", "intent": intent, "answer": res["message"], "pending_text": pend,
                    "clarification": {"message": res["message"], "candidates": res["candidates"], "missing": ["product"]}}
        pid = res["product_id"]
        if p.target_qty is not None and p.target_qty <= 0:
            return {"status": "error", "intent": intent, "product_id": pid, "answer": "Target produksi harus lebih dari 0.", "pending_text": "",
                    "error": {"code": "INVALID_TARGET", "message": "target_qty harus > 0"}}
        if intent == "calculate" and not p.target_qty:
            msg = f"Berapa target produksi {kb.recipe(pid).label}? (mis. '20 paket' atau '100 pcs')"
            return {"status": "needs_clarification", "intent": intent, "product_id": pid, "answer": msg,
                    "pending_text": pend, "clarification": {"message": msg, "candidates": [], "missing": ["target_qty"]}}
        return {"status": _CONTINUE, "intent": intent, "product_id": pid}

    def after_understand(state: AgentState) -> str:
        return "resolve_product" if state["status"] == _CONTINUE else "end"

    def after_resolve(state: AgentState) -> str:
        if state["status"] != _CONTINUE:
            return "end"
        return {"calculate": "calculate", "feasibility": "feasibility"}.get(state["intent"], "recipe")

    def finish(r: dict, render: Callable[[dict], str], note: str = "") -> AgentState:
        if r.get("status") == "error":
            return {"status": "error", "error": r["error"], "answer": r["error"]["message"], "pending_text": ""}
        return {"status": "ok", "data": r, "answer": render(r) + note, "pending_text": ""}

    def n_recipe(state: AgentState) -> AgentState:
        return finish(tools["recipe"].invoke({"product_id": state["product_id"]}), render_recipe)

    def n_calc(state: AgentState) -> AgentState:
        p = state["parsed"]
        r = tools["calc"].invoke({"product_id": state["product_id"], "target_qty": p["target_qty"],
                                  "target_unit": p["target_unit"] or "paket"})
        return finish(r, render_calc, "" if p["target_unit"] else "\n(Satuan target tidak disebut, dianggap 'paket'.)")

    def n_feas(state: AgentState) -> AgentState:
        p = state["parsed"]
        args = {"product_id": state["product_id"], "target_unit": p["target_unit"] or "paket"}
        if p["target_qty"]:
            args["target_qty"] = p["target_qty"]
        return finish(tools["feas"].invoke(args), render_feas)

    g = StateGraph(AgentState)
    g.add_node("understand", understand)
    g.add_node("resolve_product", resolve)
    g.add_node("retrieve_recipe", n_recipe)
    g.add_node("calculate_ingredients", n_calc)
    g.add_node("check_feasibility", n_feas)
    g.add_edge(START, "understand")
    g.add_conditional_edges("understand", after_understand, {"resolve_product": "resolve_product", "end": END})
    g.add_conditional_edges("resolve_product", after_resolve, {
        "recipe": "retrieve_recipe", "calculate": "calculate_ingredients",
        "feasibility": "check_feasibility", "end": END})
    for n in ("retrieve_recipe", "calculate_ingredients", "check_feasibility"):
        g.add_edge(n, END)
    return g.compile(checkpointer=checkpointer)


# =============================================================================
# 10. ANTARMUKA UNTUK CHATBOT MULTI-AGENT
# =============================================================================
AGENT_CARD = {
    "name": "recipe_management_agent",
    "description": ("Agent resep dimsum Dapoyumya: menampilkan resep standar (bahan, takaran, hasil pcs), menghitung "
                    "kebutuhan bahan untuk target produksi, dan memeriksa kelayakan produksi dari stok gudang "
                    "(produksi maksimum + bahan pembatas)."),
    "capabilities": ["recipe_info", "ingredient_calculation", "production_feasibility"],
    "route_here_when": ["resep / bahan / takaran suatu produk", "berapa bahan untuk membuat N paket atau N pcs",
                        "stok cukup tidak untuk produksi N", "berapa paket maksimum yang bisa dibuat",
                        "bahan apa yang membatasi produksi"],
    "not_for": ["penjualan, omzet, keuangan, HPP/harga", "pergerakan stok & pembelian", "pertanyaan di luar dimsum/resep"],
    "statuses": {"ok": "jawaban final di `answer` dan `data`",
                 "needs_clarification": "tanyakan `clarification.message` ke user; jalur A: kirim kembali `pending_text`",
                 "out_of_scope": "bukan bidang agent ini; router sebaiknya memilih agent lain",
                 "error": "lihat `error.code` (EMPTY_INPUT, INVALID_PARAMS, PRODUCT_NOT_FOUND, INVALID_TARGET)"},
    "structured_input_schema": Parsed.model_json_schema(),
}


class RecipeManagementAgent:
    def __init__(self, data: str | Path):
        self.kb = KnowledgeBase(data)
        self.graph = build_graph(self.kb)

    def _run(self, state: dict) -> dict:
        out = self.graph.invoke(state)
        return {k: out.get(k) for k in RESPONSE_KEYS}

    def handle_text(self, text: str, pending_text: str = "") -> dict:
        """Jalur A: kalimat user apa adanya."""
        return self._run({"user_input": text, "pending_text": pending_text})

    def handle_structured(self, **params: Any) -> dict:
        """Jalur B: parameter terstruktur (skema = AGENT_CARD['structured_input_schema'])."""
        return self._run({"params": params})


def build_router_tools(agent: RecipeManagementAgent) -> list:
    """Tool LangChain untuk LLM router. Salah satu atau keduanya boleh dipakai."""
    kb_tools = build_tools(agent.kb)

    @tool
    def recipe_agent_chat(message: str, pending_text: str = "") -> dict:
        """Jalur A. Teruskan pesan user apa adanya ke agent resep dimsum (resep, kebutuhan bahan, kelayakan produksi dari stok). Jika status=needs_clarification, kirim kembali `pending_text` pada panggilan berikutnya."""
        return agent.handle_text(message, pending_text)

    @tool
    def recipe_agent_structured(intent: Literal["recipe", "calculate", "feasibility"], product_text: str = "",
                                product_id: Optional[str] = None, isi: Optional[int] = None,
                                paket_label: Optional[Literal["A", "B"]] = None,
                                target_qty: Optional[float] = None,
                                target_unit: Optional[Literal["paket", "pcs"]] = None) -> dict:
        """Jalur B. Panggil agent resep dengan parameter terstruktur. intent: recipe=info resep, calculate=hitung kebutuhan bahan (wajib target_qty), feasibility=cek stok/produksi maksimum (target_qty opsional). Isi product_id bila sudah diketahui, atau product_text (+isi/paket_label)."""
        return agent.handle_structured(intent=intent, product_text=product_text, product_id=product_id, isi=isi,
                                       paket_label=paket_label, target_qty=target_qty, target_unit=target_unit)

    return [recipe_agent_chat, recipe_agent_structured, kb_tools["search"]]


# =============================================================================
# 11. CLI
# =============================================================================
def main() -> None:
    ap = argparse.ArgumentParser(description="Recipe Management Agent (LangGraph + LangChain, Expert System)")
    ap.add_argument("--data", default=os.getenv("RECIPE_DATA", str(Path(__file__).parent / "data")),
                    help="folder atau file .zip berisi CSV (default: ./data di sebelah script)")
    ap.add_argument("-q", "--query", help="jalur A: satu pertanyaan teks lalu keluar")
    ap.add_argument("--params", help="jalur B: JSON parameter terstruktur lalu keluar")
    ap.add_argument("--json", action="store_true", help="cetak respons lengkap (JSON) alih-alih hanya teks")
    ap.add_argument("--card", action="store_true", help="cetak AGENT_CARD (untuk router) lalu keluar")
    ap.add_argument("--graph", action="store_true", help="cetak diagram graf (Mermaid) lalu keluar")
    a = ap.parse_args()

    if a.card:
        print(json.dumps(AGENT_CARD, indent=2, ensure_ascii=False)); return
    try:
        agent = RecipeManagementAgent(a.data)
    except FileNotFoundError as e:
        sys.exit(f"Error: {e}\nGunakan --data <folder|zip>.")

    show = (lambda r: json.dumps(r, indent=2, ensure_ascii=False)) if a.json else (lambda r: r["answer"])
    if a.graph:
        print(agent.graph.get_graph().draw_mermaid()); return
    for w in agent.kb.load_warnings:
        print(f"[data] {w}", file=sys.stderr)
    if a.params:
        print(show(agent.handle_structured(**json.loads(a.params)))); return
    if a.query:
        print(show(agent.handle_text(a.query))); return

    print(f"Recipe Management Agent")
    print(HELP + "\nKetik 'keluar' untuk berhenti.\n")
    pending = ""
    while True:
        try:
            q = input("Anda> ").strip()
        except (EOFError, KeyboardInterrupt):
            break
        if q.lower() in {"keluar", "exit", "quit"}:
            break
        if q:
            r = agent.handle_text(q, pending)
            pending = r["pending_text"] or ""
            print(f"\n[{r['status']}]\n" + show(r) + "\n")


if __name__ == "__main__":
    main()
