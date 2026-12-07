from __future__ import annotations

from typing import Any, Dict, List, Literal, Optional, TypedDict

from langgraph.graph import END, START, StateGraph

from ai_backend.agents.agent_foodwaste.agent import (
    ambil_overview_foodwaste,
    ambil_rekomendasi_foodwaste,
    proses_agent_foodwaste,
    proses_cek_bahan_foodwaste,
    proses_cek_produk_foodwaste,
)
from ai_backend.agents.agent_inventory.agent import (
    ambil_dampak_inventori,
    ambil_overview_inventori,
    proses_agent_inventory,
    proses_alokasi_inventori,
)
from ai_backend.agents.agent_marketing.agent import (
    ambil_event_marketing,
    ambil_overview_marketing,
    proses_agent_marketing,
    proses_bundling_marketing,
    proses_diskon_bundling_marketing,
    proses_promo_marketing,
)
from ai_backend.agents.agent_product.agent import (
    ambil_catalog_produk,
    proses_agent_product,
    proses_simulasi_produk,
)
from ai_backend.agents.agent_recipe.agent import (
    ambil_overview_resep,
    ambil_products_resep,
    ambil_stock_resep,
    proses_agent_recipe,
    proses_structured_resep,
    simulasi_stok_manual_terstruktur,
)
from ai_backend.agents.agent_sales.agent import (
    ambil_overview_sales,
    ambil_riwayat_sales,
    ambil_top_produk_sales,
    proses_agent_sales,
    proses_prediksi_sales,
)
from ai_backend.agents.agent_sentiment.agent import (
    ambil_overview_sentimen,
    proses_agent_sentiment,
    proses_analisis_ulasan_sentimen,
)


AGENT_AKTIF = ["product", "marketing", "inventory", "sales", "foodwaste", "recipe", "sentiment"]


class DimsyMasterState(TypedDict, total=False):
    mode: Literal["chat", "structured"]
    target_agent: str
    action: str
    pesan: str
    p_norm: str
    riwayat: List[dict]
    payload: Dict[str, Any]
    result: Any


def _router_node(state: DimsyMasterState) -> DimsyMasterState:
    return state


def _route_to_agent(state: DimsyMasterState) -> str:
    target = str(state.get("target_agent") or "")
    mapping = {
        "product": "node_product",
        "recipe": "node_recipe",
        "marketing": "node_marketing",
        "inventory": "node_inventory",
        "sales": "node_sales",
        "foodwaste": "node_foodwaste",
        "sentiment": "node_sentiment"
    }
    return mapping.get(target, "node_fallback")


def _node_product(state: DimsyMasterState) -> DimsyMasterState:
    if state.get("mode") == "structured":
        act = state.get("action")
        p = state.get("payload") or {}
        if act == "simulate":
            return {"result": proses_simulasi_produk(p)}
        return {
            "result": ambil_catalog_produk(
                kategori=p.get("kategori"),
                kata_kunci=p.get("kata_kunci") or p.get("q"),
                max_harga=p.get("max_harga"),
            )
        }
    return {
        "result": proses_agent_product(
            pesan=state.get("pesan", ""),
            p_norm=state.get("p_norm", ""),
            riwayat=state.get("riwayat") or [],
        )
    }


def _node_recipe(state: DimsyMasterState) -> DimsyMasterState:
    if state.get("mode") == "structured":
        act = state.get("action")
        p = state.get("payload") or {}
        if act == "products":
            return {"result": ambil_products_resep()}
        if act == "overview":
            return {"result": ambil_overview_resep()}
        if act == "stock":
            return {"result": ambil_stock_resep()}
        if act == "simulate_manual":
            return {"result": simulasi_stok_manual_terstruktur(p)}
        return {"result": proses_structured_resep(p)}
    return {
        "result": proses_agent_recipe(
            pesan=state.get("pesan", ""),
            p_norm=state.get("p_norm", ""),
            riwayat=state.get("riwayat") or [],
        )
    }


def _node_marketing(state: DimsyMasterState) -> DimsyMasterState:
    if state.get("mode") == "structured":
        act = state.get("action")
        p = state.get("payload") or {}
        if act == "bundling":
            return {"result": proses_bundling_marketing(p)}
        if act == "discount":
            return {"result": proses_diskon_bundling_marketing(p)}
        if act == "promo":
            return {"result": proses_promo_marketing(p)}
        if act == "event":
            return {"result": ambil_event_marketing(event_name=p.get("event"))}
        return {"result": ambil_overview_marketing()}
    return {
        "result": proses_agent_marketing(
            pesan=state.get("pesan", ""),
            p_norm=state.get("p_norm", ""),
            riwayat=state.get("riwayat") or [],
        )
    }

def _node_inventory(state: DimsyMasterState) -> DimsyMasterState:
    if state.get("mode") == "structured":
        act = state.get("action")
        p = state.get("payload") or {}
        if act == "overview":
            return {"result": ambil_overview_inventori()}
        if act == "impact":
            return {
                "result": ambil_dampak_inventori(
                    id_bahan=p.get("id_bahan"),
                    nama_bahan=p.get("nama_bahan") or p.get("q"),
                )
            }
        if act == "allocate":
            return {"result": proses_alokasi_inventori(p)}
    return {
        "result": proses_agent_inventory(
            pesan=state.get("pesan", ""),
            p_norm=state.get("p_norm", ""),
            riwayat=state.get("riwayat") or [],
        )
    }


def _node_sales(state: DimsyMasterState) -> DimsyMasterState:
    if state.get("mode") == "structured":
        act = state.get("action")
        p = state.get("payload") or {}
        if act == "overview":
            return {"result": ambil_overview_sales(bulan=p.get("bulan"))}
        if act == "history":
            return {
                "result": ambil_riwayat_sales(
                    tanggal=p.get("tanggal"),
                    produk_bersama=p.get("produk"),
                )
            }
        if act == "top":
            return {
                "result": ambil_top_produk_sales(
                    tempat=p.get("tempat"),
                    bulan=p.get("bulan"),
                    top=int(p.get("top") or 10),
                )
            }
        if act == "predict":
            return {"result": proses_prediksi_sales(p)}
    return {
        "result": proses_agent_sales(
            pesan=state.get("pesan", ""),
            p_norm=state.get("p_norm", ""),
            riwayat=state.get("riwayat") or [],
        )
    }


def _node_foodwaste(state: DimsyMasterState) -> DimsyMasterState:
    if state.get("mode") == "structured":
        act = state.get("action")
        p = state.get("payload") or {}
        if act == "overview":
            return {"result": ambil_overview_foodwaste()}
        if act == "check_bahan":
            return {"result": proses_cek_bahan_foodwaste(p)}
        if act == "check_produk":
            return {"result": proses_cek_produk_foodwaste(p)}
        if act == "recommend":
            return {
                "result": ambil_rekomendasi_foodwaste(
                    focus_type=p.get("focus_type"),
                    focus_value=p.get("focus_value"),
                )
            }
    return {
        "result": proses_agent_foodwaste(
            pesan=state.get("pesan", ""),
            p_norm=state.get("p_norm", ""),
            riwayat=state.get("riwayat") or [],
        )
    }

def _node_sentiment(state: DimsyMasterState) -> DimsyMasterState:
    if state.get("mode") == "structured":
        act = state.get("action")
        p = state.get("payload") or {}
        if act == "analyze":
            return {"result": proses_analisis_ulasan_sentimen(p)}
        return {"result": ambil_overview_sentimen()}
    return {
        "result": proses_agent_sentiment(
            pesan=state.get("pesan", ""),
            p_norm=state.get("p_norm", ""),
            riwayat=state.get("riwayat") or [],
        )
    }

def _node_fallback(state: DimsyMasterState) -> DimsyMasterState:
    return {
        "result": {
            "status": "error",
            "jawaban": "Agent tujuan belum aktif di Master Graph.",
            "saran_lanjutan": [],
        }
    }


def _bangun_master_graph():
    g = StateGraph(DimsyMasterState)
    g.add_node("router", _router_node)
    g.add_node("node_product", _node_product)
    g.add_node("node_recipe", _node_recipe)
    g.add_node("node_marketing", _node_marketing)
    g.add_node("node_inventory", _node_inventory)
    g.add_node("node_sales", _node_sales)
    g.add_node("node_foodwaste", _node_foodwaste)
    g.add_node("node_fallback", _node_fallback)
    g.add_node("node_sentiment", _node_sentiment)

    g.add_edge(START, "router")
    g.add_conditional_edges(
        "router",
        _route_to_agent,
        {
            "node_product": "node_product",
            "node_recipe": "node_recipe",
            "node_marketing": "node_marketing",
            "node_inventory": "node_inventory",
            "node_sales": "node_sales",
            "node_foodwaste": "node_foodwaste",
            "node_sentiment": "node_sentiment",
            "node_fallback": "node_fallback",
        },
    )
    for node_name in (
        "node_product",
        "node_recipe",
        "node_marketing",
        "node_inventory",
        "node_sales",
        "node_foodwaste",
        "node_sentiment",
        "node_fallback",
    ):
        g.add_edge(node_name, END)

    return g.compile()


DIMSY_MASTER_GRAPH = _bangun_master_graph()


def jalankan_agent_chat(target_agent: str, pesan: str, p_norm: str, riwayat: Optional[List[dict]] = None) -> dict:
    out = DIMSY_MASTER_GRAPH.invoke({
        "mode": "chat",
        "target_agent": target_agent,
        "pesan": pesan,
        "p_norm": p_norm,
        "riwayat": riwayat or [],
    })
    return out["result"]


def jalankan_agent_structured(target_agent: str, action: str, payload: Optional[Dict[str, Any]] = None) -> Any:
    out = DIMSY_MASTER_GRAPH.invoke({
        "mode": "structured",
        "target_agent": target_agent,
        "action": action,
        "payload": payload or {},
    })
    return out["result"]