"""
Agent Resep — Modul Inti 2: Expert System (Forward Chaining R1–R6) & Kalkulasi Produksi
Algoritma: Rule-Based Forward Chaining untuk diagnosis kelayakan produksi,
penentuan bahan pembatas, rekomendasi restok, serta simulasi stok manual.
"""
from __future__ import annotations

import math
from dataclasses import dataclass
from decimal import Decimal
from typing import Callable, Dict, Optional, TypedDict

from langchain_core.tools import tool
from langgraph.graph import END, START, StateGraph
from pydantic import ValidationError

from ai_backend.agents.agent_recipe.core.knowledge_base import (
    DISCRETE_UNITS,
    KnowledgeBase,
    Parsed,
    Recipe,
    fmt,
    has_product_hint,
    konversi_satuan_stok,
    num,
    parse_stok_manual_user,
    resolve_product,
    rule_parse,
    to_decimal,
)


# =============================================================================
# 1. KALKULASI DETERMINISTIK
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
    items = [
        {
            "ingredient_id": ln.ingredient_id,
            "ingredient": ln.ingredient,
            "group": ln.group,
            "unit": ln.unit,
            "std_qty": num(ln.qty),
            "need": num(_need(ln.qty, factor, ln.unit)),
        }
        for ln in rec.lines
    ]
    return {"factor": factor, "target_pcs": target_pcs, "items": items}


def max_batches(rec: Recipe, kb: KnowledgeBase, use_safety: bool) -> dict:
    """Jumlah resep standar (paket) maksimum dari stok aktual + penyebab pembatas."""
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
# 2. EXPERT SYSTEM (FORWARD CHAINING R1–R6)
# =============================================================================
@dataclass
class Rule:
    name: str
    applies_to: str
    condition: Callable[[dict, list[dict]], bool]
    action: Callable[[dict, list[dict]], list[dict]]


class InferenceEngine:
    """Forward chaining: ulangi sampai tidak ada aturan baru yang menyala."""

    def __init__(self, rules: list[Rule]):
        self.rules = rules

    def run(self, facts: list[dict]) -> tuple[list[dict], list[str]]:
        wm, fired, trace = list(facts), set(), []
        changed = True
        while changed:
            changed = False
            for f in list(wm):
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
    def ing_facts(wm):
        return [f for f in wm if f["type"] == "ingredient"]

    return [
        Rule(
            "R1_DATA_STOK_HILANG",
            "ingredient",
            lambda f, wm: f["stock"] is None,
            lambda f, wm: [_finding("KRITIS", "R1", f"Data stok {f['name']} tidak ada -> produksi dianggap tidak bisa.")],
        ),
        Rule(
            "R2_STOK_DI_BAWAH_MINIMUM",
            "ingredient",
            lambda f, wm: f["stock"] is not None and f["stock"] < f["minimum"],
            lambda f, wm: [
                _finding(
                    "PERINGATAN",
                    "R2",
                    f"{f['name']} sudah di bawah stok minimum ({fmt(f['stock'])} < {fmt(f['minimum'])} {f['unit']}).",
                )
            ],
        ),
        Rule(
            "R3_BAHAN_PEMBATAS",
            "ingredient",
            lambda f, wm: f["ratio"] == min(i["ratio"] for i in ing_facts(wm)),
            lambda f, wm: [
                {"type": "limiting", "ing": f},
                _finding(
                    "INFO",
                    "R3",
                    f"{f['name']} adalah bahan pembatas (stok {fmt(f['stock'])} {f['unit']}, butuh {fmt(f['per_batch'])} {f['unit']}/paket).",
                ),
            ],
        ),
        Rule(
            "R4_PRODUKSI_MAKS_MENEMBUS_MINIMUM",
            "ingredient",
            lambda f, wm: f["stock"] is not None
            and f["stock"] >= f["minimum"]
            and f["stock"] - f["per_batch"] * f["max_paket"] < f["minimum"]
            and f["max_paket"] > 0,
            lambda f, wm: [
                _finding(
                    "PERINGATAN",
                    "R4",
                    f"Produksi maksimum menyisakan {f['name']} {fmt(f['stock'] - f['per_batch'] * f['max_paket'])} "
                    f"{f['unit']}, di bawah stok minimum ({fmt(f['minimum'])}).",
                )
            ],
        ),
        Rule(
            "R5_KEKURANGAN_UNTUK_TARGET",
            "ingredient",
            lambda f, wm: f.get("target_need") is not None and (f["stock"] or Decimal(0)) < f["target_need"],
            lambda f, wm: [
                _finding(
                    "KRITIS",
                    "R5",
                    f"Untuk target, {f['name']} kurang {fmt(f['target_need'] - (f['stock'] or Decimal(0)))} {f['unit']} "
                    f"(butuh {fmt(f['target_need'])}, stok {fmt(f['stock'])}).",
                )
            ],
        ),
        Rule(
            "R6_REKOMENDASI_RESTOK",
            "limiting",
            lambda f, wm: True,
            lambda f, wm: [
                _finding(
                    "INFO",
                    "R6",
                    f"Rekomendasi: tambah stok {f['ing']['name']} minimal "
                    f"{fmt(f['ing']['per_batch'] * (f['ing']['max_paket'] + 1) - (f['ing']['stock'] or Decimal(0)))} "
                    f"{f['ing']['unit']} untuk menambah 1 paket produksi.",
                )
            ],
        ),
    ]


ENGINE = InferenceEngine(build_rule_base())


def diagnose(rec: Recipe, kb: KnowledgeBase, mx: dict, target_scaled: Optional[dict]) -> tuple[list[dict], list[str]]:
    need_by_id = {i["ingredient_id"]: Decimal(str(i["need"])) for i in target_scaled["items"]} if target_scaled else {}
    facts: list[dict] = []
    for r in mx["rows"]:
        ln, st = r["ln"], kb.stock.get(r["ln"].ingredient_id)
        stock = st.stock if st else None
        facts.append({
            "type": "ingredient",
            "id": ln.ingredient_id,
            "name": ln.ingredient,
            "unit": ln.unit,
            "stock": stock,
            "minimum": st.minimum if st else Decimal(0),
            "per_batch": ln.qty,
            "ratio": r["ratio"],
            "max_paket": mx["max_paket"],
            "target_need": need_by_id.get(ln.ingredient_id),
        })
    return ENGINE.run(facts)


# =============================================================================
# 3. SIMULASI STOK MANUAL TERSTRUKTUR (FITUR 3B)
# =============================================================================
def simulasi_stok_manual(kb: KnowledgeBase, params: dict) -> dict:
    """Menghitung kapasitas maksimal paket & pcs dari stok manual (form bahan maupun teks bebas)."""
    pid = str(params.get("product_id") or "").strip()
    nama_produk = str(params.get("nama_produk") or "").strip()
    daftar_stok_teks = str(params.get("daftar_stok_teks") or "").strip()
    manual_items = params.get("manual_items") or []

    rec: Optional[Recipe] = None
    if pid:
        rec = kb.recipes.get(pid)
        if rec is None:
            return {
                "status": "error",
                "intent": "simulate_manual",
                "error": {"code": "PRODUCT_NOT_FOUND", "message": f"Produk '{pid}' tidak ditemukan."},
            }
    elif nama_produk:
        res = resolve_product(kb, rule_parse(nama_produk))
        if res["status"] == "ok":
            rec = kb.recipe(res["product_id"])
        else:
            return {
                "status": "error",
                "intent": "simulate_manual",
                "error": {"code": "PRODUCT_NOT_FOUND", "message": res.get("message", "Produk tidak ditemukan.")},
            }
    else:
        for fallback_pid in ("PROD-001", "PROD-002", "PROD-008"):
            if fallback_pid in kb.recipes:
                rec = kb.recipes[fallback_pid]
                break
        if rec is None and kb.recipes:
            rec = next(iter(kb.recipes.values()))

    if rec is None:
        return {
            "status": "error",
            "intent": "simulate_manual",
            "error": {"code": "NO_RECIPE", "message": "Data resep belum tersedia."},
        }

    stok_user: Dict[str, tuple] = {}
    if isinstance(manual_items, list) and manual_items:
        for item in manual_items:
            if not isinstance(item, dict):
                continue
            bid = str(item.get("ingredient_id") or "").strip()
            qty_dec = to_decimal(str(item.get("qty") if item.get("qty") is not None else ""))
            if not bid or qty_dec is None or qty_dec <= 0:
                continue
            st = kb.stock.get(bid)
            if st is None:
                continue
            sat_in = str(item.get("unit") or st.unit).strip()
            qty_konv = konversi_satuan_stok(qty_dec, sat_in, st.unit)
            if qty_konv is None:
                return {
                    "status": "error",
                    "intent": "simulate_manual",
                    "error": {
                        "code": "UNIT_MISMATCH",
                        "message": f"Satuan '{sat_in}' untuk {st.name} tidak kompatibel dengan satuan resep ({st.unit}).",
                    },
                }
            stok_user[bid] = (st.name, qty_konv, st.unit)
    elif daftar_stok_teks:
        stok_user = parse_stok_manual_user(daftar_stok_teks, kb)

    if not stok_user:
        return {
            "status": "error",
            "intent": "simulate_manual",
            "error": {
                "code": "EMPTY_STOCK_INPUT",
                "message": "Masukkan minimal satu bahan dengan jumlah yang valid (contoh: Daging Paha Giling 2 kg, Kulit Dimsum 150 pcs).",
            },
        }

    matched = []
    unmentioned = []
    for ln in rec.lines:
        if ln.ingredient_id in stok_user:
            nama_b, qty_ada, sat = stok_user[ln.ingredient_id]
            qty_konv = konversi_satuan_stok(qty_ada, sat, ln.unit)
            if qty_konv is None:
                continue
            rasio = qty_konv / ln.qty if ln.qty > 0 else Decimal(0)
            maks_pkt = int(rasio.to_integral_value(rounding="ROUND_FLOOR"))
            maks_pcs = maks_pkt * int(rec.yield_pcs)
            matched.append({
                "ingredient_id": ln.ingredient_id,
                "ingredient": ln.ingredient or nama_b,
                "available": num(qty_konv),
                "unit": ln.unit,
                "per_paket": num(ln.qty),
                "max_paket": maks_pkt,
                "max_pcs": maks_pcs,
                "is_limiting": False,
            })
        else:
            unmentioned.append({
                "ingredient_id": ln.ingredient_id,
                "ingredient": ln.ingredient,
                "per_paket": num(ln.qty),
                "unit": ln.unit,
            })

    if not matched:
        return {
            "status": "error",
            "intent": "simulate_manual",
            "error": {
                "code": "NO_MATCHING_INGREDIENTS",
                "message": f"Bahan yang dimasukkan belum cocok dengan komposisi {rec.label}. Pilih atau sebutkan bahan yang dipakai pada resep ini.",
            },
        }

    matched.sort(key=lambda x: (x["max_paket"], x["max_pcs"]))
    min_pkt = matched[0]["max_paket"]
    min_pcs = matched[0]["max_pcs"]
    limiting = []
    for m in matched:
        if m["max_paket"] == min_pkt:
            m["is_limiting"] = True
            limiting.append({
                "ingredient_id": m["ingredient_id"],
                "ingredient": m["ingredient"],
                "available": m["available"],
                "unit": m["unit"],
                "per_paket": m["per_paket"],
                "max_paket": m["max_paket"],
                "max_pcs": m["max_pcs"],
            })

    return {
        "status": "ok",
        "intent": "simulate_manual",
        "product_id": rec.product_id,
        "data": {
            "status": "ok",
            "product_id": rec.product_id,
            "label": rec.label,
            "yield_pcs": int(rec.yield_pcs),
            "max_paket": min_pkt,
            "max_pcs": min_pcs,
            "limiting": limiting,
            "matched": matched,
            "unmentioned": unmentioned,
        },
    }


# =============================================================================
# 4. STRUCTURED GRAPH (LANGGRAPH EXPERT SYSTEM PIPELINE)
# =============================================================================
def _tool_error(code: str, e: Exception | str) -> dict:
    return {"status": "error", "error": {"code": code, "message": str(e).strip("'\"")}}


def build_tools(kb: KnowledgeBase):
    @tool
    def get_recipe_info(product_id: str) -> dict:
        """Ambil resep standar suatu produk."""
        try:
            rec = kb.recipe(product_id)
        except KeyError as e:
            return _tool_error("PRODUCT_NOT_FOUND", e)
        return {
            "status": "ok",
            "product_id": rec.product_id,
            "name": rec.name,
            "series": rec.series,
            "package": rec.package,
            "yield_pcs": int(rec.yield_pcs),
            "label": rec.label,
            "lines": [
                {
                    "ingredient_id": l.ingredient_id,
                    "ingredient": l.ingredient,
                    "group": l.group,
                    "qty": num(l.qty),
                    "unit": l.unit,
                    "note": l.note,
                }
                for l in rec.lines
            ],
        }

    @tool
    def calculate_ingredients(product_id: str, target_qty: float, target_unit: str = "paket") -> dict:
        """Hitung kebutuhan bahan baku untuk target produksi."""
        try:
            rec = kb.recipe(product_id)
            sc = scale_recipe(rec, Decimal(str(target_qty)), target_unit)
        except KeyError as e:
            return _tool_error("PRODUCT_NOT_FOUND", e)
        except ValueError as e:
            return _tool_error("INVALID_TARGET", e)
        return {
            "status": "ok",
            "product_id": product_id,
            "label": rec.label,
            "target_qty": target_qty,
            "target_unit": target_unit,
            "target_pcs": num(sc["target_pcs"]),
            "yield_pcs": int(rec.yield_pcs),
            "scale_factor": num(sc["factor"], 6),
            "items": sc["items"],
        }

    @tool
    def check_production_feasibility(product_id: str, target_qty: Optional[float] = None, target_unit: str = "paket") -> dict:
        """Periksa stok gudang, produksi maksimum, bahan pembatas, dan inferensi R1–R6."""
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
            ln = r["ln"]
            st = kb.stock.get(ln.ingredient_id)
            table.append({
                "ingredient_id": ln.ingredient_id,
                "ingredient": ln.ingredient,
                "unit": ln.unit,
                "per_paket": num(ln.qty),
                "stock": num(st.stock) if st and st.stock is not None else None,
                "minimum": num(st.minimum) if st else None,
                "max_paket_from_this": int(r["ratio"].to_integral_value(rounding="ROUND_FLOOR")) if r["ratio"].is_finite() else None,
                "target_need": need_by_id.get(ln.ingredient_id),
            })
        feasible = None
        if target_scaled:
            feasible = all(t["stock"] is not None and t["stock"] >= t["target_need"] for t in table)
        return {
            "status": "ok",
            "product_id": product_id,
            "label": rec.label,
            "yield_pcs": int(rec.yield_pcs),
            "max_paket": mx["max_paket"],
            "max_pcs": mx["max_paket"] * int(rec.yield_pcs),
            "max_paket_keep_minimum": mx_safe["max_paket"],
            "max_pcs_keep_minimum": mx_safe["max_paket"] * int(rec.yield_pcs),
            "limiting": [{"ingredient": l.ingredient, "unit": l.unit} for l in mx["limiting"]],
            "limiting_keep_minimum": [l.ingredient for l in mx_safe["limiting"]],
            "table": table,
            "target_qty": target_qty,
            "target_unit": target_unit if target_qty else None,
            "target_feasible": feasible,
            "findings": [{k: f[k] for k in ("severity", "rule", "message")} for f in findings],
            "rules_fired": trace,
        }

    return {"recipe": get_recipe_info, "calc": calculate_ingredients, "feas": check_production_feasibility}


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
    """Graf pipeline terstruktur Expert System Agent Resep."""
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
                if pending and (p.intent == "unknown" or not has_product_hint(kb, p)):
                    p = rule_parse(text + " " + pending)
            else:
                return {
                    **base,
                    "pending_text": "",
                    "status": "error",
                    "intent": "unknown",
                    "answer": "Pesan kosong.",
                    "error": {"code": "EMPTY_INPUT", "message": "Berikan user_input atau params."},
                }
        except ValidationError as e:
            return {
                **base,
                "pending_text": "",
                "status": "error",
                "intent": "unknown",
                "answer": "Parameter tidak valid.",
                "error": {"code": "INVALID_PARAMS", "message": str(e)},
            }
        if p.intent == "unknown" and not has_product_hint(kb, p):
            return {**base, "pending_text": "", "status": "out_of_scope", "intent": "unknown", "answer": ""}
        return {**base, "status": _CONTINUE, "intent": p.intent, "parsed": p.model_dump()}

    def resolve(state: AgentState) -> AgentState:
        p = Parsed(**state["parsed"])
        intent = p.intent if p.intent != "unknown" else "recipe"
        text_mode = not state.get("params")
        pend = ((state.get("pending_text") or "") + " " + state.get("user_input", "")).strip()[-400:] if text_mode else ""

        res = resolve_product(kb, p)
        if res["status"] == "error":
            return {
                "status": "error",
                "intent": intent,
                "answer": res["message"],
                "pending_text": "",
                "error": {"code": res["code"], "message": res["message"]},
            }
        if res["status"] == "clarify":
            return {
                "status": "needs_clarification",
                "intent": intent,
                "answer": res["message"],
                "pending_text": pend,
                "clarification": {"message": res["message"], "candidates": res["candidates"], "missing": ["product"]},
            }
        pid = res["product_id"]
        if p.target_qty is not None and p.target_qty <= 0:
            return {
                "status": "error",
                "intent": intent,
                "product_id": pid,
                "answer": "Target produksi harus lebih dari 0.",
                "pending_text": "",
                "error": {"code": "INVALID_TARGET", "message": "target_qty harus > 0"},
            }
        if intent == "calculate" and not p.target_qty:
            msg = f"Berapa target produksi {kb.recipe(pid).label}? (mis. '20 paket' atau '100 pcs')"
            return {
                "status": "needs_clarification",
                "intent": intent,
                "product_id": pid,
                "answer": msg,
                "pending_text": pend,
                "clarification": {"message": msg, "candidates": [], "missing": ["target_qty"]},
            }
        return {"status": _CONTINUE, "intent": intent, "product_id": pid}

    def after_understand(state: AgentState) -> str:
        return "resolve_product" if state["status"] == _CONTINUE else "end"

    def after_resolve(state: AgentState) -> str:
        if state["status"] != _CONTINUE:
            return "end"
        return {"calculate": "calculate", "feasibility": "feasibility"}.get(state["intent"], "recipe")

    def finish(r: dict) -> AgentState:
        if r.get("status") == "error":
            return {"status": "error", "error": r["error"], "answer": r["error"]["message"], "pending_text": ""}
        return {"status": "ok", "data": r, "answer": "", "pending_text": ""}

    def n_recipe(state: AgentState) -> AgentState:
        return finish(tools["recipe"].invoke({"product_id": state["product_id"]}))

    def n_calc(state: AgentState) -> AgentState:
        p = state["parsed"]
        return finish(
            tools["calc"].invoke({
                "product_id": state["product_id"],
                "target_qty": p["target_qty"],
                "target_unit": p["target_unit"] or "paket",
            })
        )

    def n_feas(state: AgentState) -> AgentState:
        p = state["parsed"]
        args = {"product_id": state["product_id"], "target_unit": p["target_unit"] or "paket"}
        if p["target_qty"]:
            args["target_qty"] = p["target_qty"]
        return finish(tools["feas"].invoke(args))

    g = StateGraph(AgentState)
    g.add_node("understand", understand)
    g.add_node("resolve_product", resolve)
    g.add_node("retrieve_recipe", n_recipe)
    g.add_node("calculate_ingredients", n_calc)
    g.add_node("check_feasibility", n_feas)
    g.add_edge(START, "understand")
    g.add_conditional_edges("understand", after_understand, {"resolve_product": "resolve_product", "end": END})
    g.add_conditional_edges(
        "resolve_product",
        after_resolve,
        {"recipe": "retrieve_recipe", "calculate": "calculate_ingredients", "feasibility": "check_feasibility", "end": END},
    )
    for n in ("retrieve_recipe", "calculate_ingredients", "check_feasibility"):
        g.add_edge(n, END)
    return g.compile(checkpointer=checkpointer)