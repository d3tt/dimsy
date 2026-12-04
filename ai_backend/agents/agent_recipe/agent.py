import datetime
import math
import os
import re
import sys
from decimal import Decimal
from typing import Dict, List, Optional

import pandas as pd
from langchain_core.messages import AIMessage, HumanMessage, SystemMessage
from langchain_core.tools import tool
from langchain_groq import ChatGroq
from langgraph.graph import END, START, MessagesState, StateGraph
from langgraph.prebuilt import ToolNode, tools_condition

from ai_backend.config_api import GROQ_API_KEY, GROQ_MODEL, TIMEOUT_DETIK
from ai_backend.data_loader import (
    cari_file_data,
    muat_data_produk,
    muat_komposisi_produk,
    muat_stok_gudang,
)
from ai_backend.prompts import bersihkan_format_jawaban, susun_prompt_agent

DIR_RECIPE = os.path.dirname(os.path.abspath(__file__))
DIR_CORE = os.path.join(DIR_RECIPE, "core")
if DIR_CORE not in sys.path:
    sys.path.insert(0, DIR_CORE)

import recipe_management_agent as _rma  # type: ignore


def _to_decimal(val) -> Optional[Decimal]:
    if val is None or (isinstance(val, float) and pd.isna(val)):
        return None
    if isinstance(val, Decimal):
        return val
    if isinstance(val, (int, float)):
        return Decimal(str(val))
    return _rma.parse_num(val)


def _to_date(val) -> Optional[datetime.date]:
    if val is None or (isinstance(val, float) and pd.isna(val)):
        return None
    if isinstance(val, (datetime.datetime, pd.Timestamp)):
        return val.date()
    if isinstance(val, datetime.date):
        return val
    return _rma.parse_date(str(val))


class DatabaseKnowledgeBase(_rma.KnowledgeBase):
    """Adaptor KnowledgeBase Richie yang memuat data dari MySQL 'dimsy' via data_loader."""

    def __init__(self, source: str = "mysql://dimsy"):
        self.source = source
        self.recipes: dict[str, _rma.Recipe] = {}
        self.stock: dict[str, _rma.StockItem] = {}
        self.load_warnings: list[str] = []
        self._load()

    def _load(self) -> None:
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
            self.stock[bid] = _rma.StockItem(
                ingredient_id=bid,
                name=str(r.get("nama_bahan_baku") or "").strip(),
                category=str(r.get("kategori") or "").strip(),
                stock=_to_decimal(r.get("stok_aktual")),
                unit=str(r.get("satuan") or "").strip(),
                minimum=_to_decimal(r.get("stok_minimum")) or Decimal(0),
                updated=_to_date(r.get("update_terakhir")),
            )

        for _, r in df_komp.iterrows():
            pid = str(r.get("id_produk") or "").strip()
            if not pid or pid.lower() == "nan":
                continue
            if pid not in self.recipes:
                self.recipes[pid] = _rma.Recipe(
                    product_id=pid,
                    name=str(r.get("nama_produk") or "").strip(),
                    series=str(r.get("kategori_produk") or "").strip(),
                    package=str(r.get("paket_produk") or "-").strip(),
                    yield_pcs=_to_decimal(r.get("isi_produk")) or Decimal(1),
                )
            qty = _to_decimal(r.get("jumlah_pemakaian"))
            if qty is None:
                continue
            self.recipes[pid].lines.append(
                _rma.RecipeLine(
                    ingredient_id=str(r.get("id_bahan") or "").strip(),
                    ingredient=str(r.get("nama_bahan") or "").strip(),
                    group=str(r.get("kelompok_hpp") or "").strip(),
                    qty=qty,
                    unit=str(r.get("satuan_pemakaian") or "").strip(),
                    note=str(r.get("keterangan") or "").strip(),
                )
            )

        for pid, rec in self.recipes.items():
            if pid not in catalog:
                self.load_warnings.append(f"{pid} ada di komposisi tapi tidak di katalog produk")


_KB = DatabaseKnowledgeBase()


def _cari_resep_fleksibel(nama_produk: str, isi: Optional[int] = None, paket: Optional[str] = None) -> dict:
    """Mencocokkan nama menu dari pertanyaan user ke daftar resep di KnowledgeBase."""
    q = re.sub(r"\s+", " ", str(nama_produk or "").strip())
    if not q:
        return {
            "status": "clarify",
            "message": "Sebutkan nama menu yang ingin dicek resep atau kebutuhan bahannya, misalnya 'Dimsum Original Premium isi 6' atau 'Dimsum Mentai Original isi 4'.",
        }

    if q.lower() in {"dimsum", "dimsum ayam", "siomay", "siomay ayam"}:
        contoh = [
            "• Dimsum Original Premium (isi 6 / 8 / 10 / 16 pcs)",
            "• Dimsum Original Reguler Paket A (isi 4 pcs) / Paket B (isi 5 pcs)",
            "• Dimsum Mentai Original (isi 4 / 6 / 8 / 16 pcs)",
            "• Dimsum Goreng Keju (isi 3 pcs)",
        ]
        return {
            "status": "clarify",
            "message": (
                "Hampir seluruh varian menu Dapoyumya berbahan dasar daging ayam. "
                "Varian mana yang ingin kamu cek resepnya?\n" + "\n".join(contoh)
            ),
        }

    parsed = _rma.rule_parse(
        f"{q} {'isi ' + str(isi) if isi else ''} {'paket ' + paket if paket else ''}"
    )
    if isi is not None:
        parsed.isi = isi
    if paket:
        parsed.paket_label = paket.upper()

    res = _rma.resolve_product(_KB, parsed)
    if res["status"] == "ok":
        return {"status": "ok", "recipe": _KB.recipe(res["product_id"])}

    cands = res.get("candidates") or []
    if cands:
        uniq_names = {(c["label"].split("[")[0].strip()) for c in cands}
        if len(uniq_names) == 1:
            rec_utama = _KB.recipe(cands[0]["product_id"])
            lainnya = [c["label"] for c in cands[1:4]]
            return {"status": "ok", "recipe": rec_utama, "varian_lain": lainnya}

        baris = ["Ada beberapa menu yang mirip, maksud kamu yang mana?"]
        for c in cands[:6]:
            baris.append(f"• {c['label']}")
        return {"status": "clarify", "message": "\n".join(baris)}

    return {
        "status": "clarify",
        "message": res.get("message") or f"Menu '{nama_produk}' belum ditemukan di data komposisi Dapoyumya.",
    }


def _konversi_satuan_stok(nilai: Decimal, satuan_input: str, satuan_resep: str) -> Optional[Decimal]:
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
    if (u_in, u_rec) in konv:
        return nilai * konv[(u_in, u_rec)]
    return None


def _parse_stok_manual_user(teks: str) -> Dict[str, tuple]:
    """
    Mengekstrak input stok manual dari user, misalnya:
    'Stok saya ayam 2 kg, kulit dimsum 150 pcs' -> {id_bahan: (nama_bahan, qty_dalam_satuan_resep, unit_resep)}
    """
    low = teks.lower()
    low = low.replace("daging ayam", "daging paha giling").replace("ayam giling", "daging paha giling")
    if "ayam" in low and "daging" not in low:
        low = re.sub(r"\bayam\b", "daging paha giling", low)

    pat = r"([a-z\s]{2,35}?)\s+(\d+(?:[.,]\d+)?)\s*(kilogram|kilo|kg|gram|gr|g|liter|ml|l|pcs|buah|butir|pack|botol|bungkus|lembar|pasang|ikat|papan)\b"
    hasil: Dict[str, tuple] = {}

    for m in re.finditer(pat, low):
        kandidat_nama = re.sub(r"\b(stok|saya|punya|ada|kalau|jika|dengan|dan|sebanyak)\b", " ", m.group(1)).strip()
        if not kandidat_nama:
            continue
        jumlah = _to_decimal(m.group(2))
        satuan = m.group(3)
        if jumlah is None or jumlah <= 0:
            continue

        toks = set(re.findall(r"[a-z]+", kandidat_nama))
        if not toks:
            continue

        cocok_list = []
        for bid, st in _KB.stock.items():
            st_toks = set(re.findall(r"[a-z]+", st.name.lower()))
            skor = len(toks & st_toks) / len(toks)
            if skor >= 0.5:
                cocok_list.append((skor, st))

        cocok_list.sort(key=lambda x: -x[0])
        for _, st in cocok_list[:2]:
            qty_konv = _konversi_satuan_stok(jumlah, satuan, st.unit)
            if qty_konv is not None:
                hasil[st.ingredient_id] = (st.name, qty_konv, st.unit)

    return hasil


# =====================================================================
# 4 LANGCHAIN TOOLS (Info Resep, Hitung Kebutuhan Bahan,
#                    Cek Kelayakan Stok Gudang, Simulasi Stok Manual)
# =====================================================================

@tool
def tool_info_resep_produk(
    nama_produk: str,
    isi: Optional[int] = None,
    paket: Optional[str] = None,
) -> str:
    """
    [Fitur 1 - Informasi Resep & Takaran] Menampilkan daftar bahan baku, takaran per paket,
    dan jumlah pcs yang dihasilkan untuk satu varian menu Dapoyumya.
    """
    cari = _cari_resep_fleksibel(nama_produk, isi=isi, paket=paket)
    if cari["status"] != "ok":
        return cari["message"]

    rec: _rma.Recipe = cari["recipe"]
    baris = [
        f"Resep standar {rec.label} (menghasilkan {int(rec.yield_pcs)} pcs per paket):\n"
    ]
    for idx, ln in enumerate(rec.lines, start=1):
        baris.append(f"{idx}. {ln.ingredient}: {_rma.fmt(ln.qty)} {ln.unit}")

    if cari.get("varian_lain"):
        baris.append(
            "\nCatatan: Menu ini juga tersedia dalam ukuran lain ("
            + ", ".join(cari["varian_lain"])
            + "). Sebutkan ukuran isi jika ingin melihat takaran varian lainnya."
        )
    return "\n".join(baris)


@tool
def tool_hitung_kebutuhan_bahan(
    nama_produk: str,
    target_qty: float,
    target_unit: str = "pcs",
    isi: Optional[int] = None,
    paket: Optional[str] = None,
) -> str:
    """
    [Fitur 2 - Kalkulasi Kebutuhan Bahan Produksi] Menghitung rincian takaran seluruh bahan baku
    yang dibutuhkan untuk memproduksi target jumlah tertentu ('pcs' atau 'paket').
    """
    if target_qty <= 0:
        return "Target jumlah produksi harus lebih dari 0."

    cari = _cari_resep_fleksibel(nama_produk, isi=isi, paket=paket)
    if cari["status"] != "ok":
        return cari["message"]

    rec: _rma.Recipe = cari["recipe"]
    unit_norm = "paket" if str(target_unit).lower().strip() in ("paket", "porsi", "box", "pack") else "pcs"
    sc = _rma.scale_recipe(rec, Decimal(str(target_qty)), unit_norm)

    baris = [
        f"Kebutuhan bahan baku untuk memproduksi {_rma.fmt(target_qty)} {unit_norm} "
        f"({_rma.fmt(int(round(sc['target_pcs'])), 0)} pcs) {rec.label}:\n"
        f"• Faktor skala resep: {_rma.fmt(sc['factor'], 2)}x dari resep standar ({int(rec.yield_pcs)} pcs/paket)\n"
    ]
    for idx, item in enumerate(sc["items"], start=1):
        baris.append(
            f"{idx}. {item['ingredient']}: {_rma.fmt(item['need'])} {item['unit']} "
            f"(standar {_rma.fmt(item['std_qty'])} {item['unit']}/paket)"
        )

    baris.append(
        "\nCatatan: Bahan satuan kemasan/lembar (seperti kulit dimsum dan box) otomatis dibulatkan ke atas."
    )
    return "\n".join(baris)


@tool
def tool_cek_kelayakan_produksi_gudang(
    nama_produk: str,
    target_qty: Optional[float] = None,
    target_unit: str = "paket",
    isi: Optional[int] = None,
    paket: Optional[str] = None,
) -> str:
    """
    [Fitur 3A - Cek Kelayakan Produksi dari Stok Gudang] Mengecek berapa paket & pcs maksimum
    satu menu yang bisa diproduksi berdasarkan stok gudang saat ini, bahan pembatas utamanya,
    serta kecukupan seluruh bahan baku di gudang untuk target produksi tertentu.
    """
    cari = _cari_resep_fleksibel(nama_produk, isi=isi, paket=paket)
    if cari["status"] != "ok":
        return cari["message"]

    rec: _rma.Recipe = cari["recipe"]
    unit_norm = "paket" if str(target_unit).lower().strip() in ("paket", "porsi", "box", "pack") else "pcs"
    target_scaled = (
        _rma.scale_recipe(rec, Decimal(str(target_qty)), unit_norm)
        if target_qty and target_qty > 0
        else None
    )

    mx = _rma.max_batches(rec, _KB, use_safety=False)
    mx_safe = _rma.max_batches(rec, _KB, use_safety=True)
    findings, _ = _rma.diagnose(rec, _KB, mx, target_scaled)

    pembatas = ", ".join(l.ingredient for l in mx["limiting"])
    maks_pcs = mx["max_paket"] * int(rec.yield_pcs)
    aman_pcs = mx_safe["max_paket"] * int(rec.yield_pcs)

    baris = [
        f"Hasil pengecekan kelayakan produksi {rec.label} berdasarkan stok gudang saat ini:\n",
        f"• Kapasitas produksi maksimum (habiskan stok): {_rma.fmt(mx['max_paket'], 0)} paket ({_rma.fmt(maks_pcs, 0)} pcs)",
        f"• Kapasitas produksi aman (menjaga batas stok minimum): {_rma.fmt(mx_safe['max_paket'], 0)} paket ({_rma.fmt(aman_pcs, 0)} pcs)",
        f"• Bahan pembatas utama: {pembatas}",
    ]

    if target_scaled:
        status_target = (
            "CUKUP (seluruh bahan tersedia)"
            if all(
                (_KB.stock.get(i["ingredient_id"]) is not None)
                and (_KB.stock[i["ingredient_id"]].stock or Decimal(0)) >= Decimal(str(i["need"]))
                for i in target_scaled["items"]
            )
            else "BELUM CUKUP (ada bahan yang kurang)"
        )
        baris.append(
            f"• Status untuk target {_rma.fmt(target_qty)} {unit_norm} ({_rma.fmt(int(round(target_scaled['target_pcs'])), 0)} pcs): {status_target}"
        )

    need_by_id = {i["ingredient_id"]: Decimal(str(i["need"])) for i in target_scaled["items"]} if target_scaled else {}
    urut_bahan = sorted(
        mx["rows"],
        key=lambda r: (not r["ratio"].is_finite(), r["ratio"]),
    )

    if target_scaled:
        baris.append(
            f"\nRincian kecukupan seluruh {len(urut_bahan)} bahan untuk target "
            f"{_rma.fmt(target_qty)} {unit_norm} ({_rma.fmt(int(round(target_scaled['target_pcs'])), 0)} pcs):"
        )
        baris.append("| Bahan | Stok Gudang | Kebutuhan | Status |")
        baris.append("| --- | --- | --- | --- |")
        for r in urut_bahan:
            ln = r["ln"]
            st = _KB.stock.get(ln.ingredient_id)
            stok_val = st.stock if st and st.stock is not None else None
            butuh_val = need_by_id.get(ln.ingredient_id, Decimal(0))
            if stok_val is None:
                status_str = "Data stok kosong"
                stok_txt = "-"
            elif stok_val >= butuh_val:
                status_str = "Cukup"
                stok_txt = f"{_rma.fmt(stok_val)} {ln.unit}"
            else:
                kurang = butuh_val - stok_val
                status_str = f"Kurang {_rma.fmt(kurang)} {ln.unit}"
                stok_txt = f"{_rma.fmt(stok_val)} {ln.unit}"
            baris.append(f"| {ln.ingredient} | {stok_txt} | {_rma.fmt(butuh_val)} {ln.unit} | {status_str} |")
    else:
        baris.append(f"\nRincian kecukupan seluruh {len(urut_bahan)} bahan di stok gudang:")
        baris.append("| Bahan | Stok Gudang | Butuh/Paket | Cukup Untuk |")
        baris.append("| --- | --- | --- | --- |")
        for r in urut_bahan:
            ln = r["ln"]
            st = _KB.stock.get(ln.ingredient_id)
            stok_val = st.stock if st and st.stock is not None else Decimal(0)
            maks_pkt_bhn = int(r["ratio"].to_integral_value(rounding="ROUND_FLOOR")) if r["ratio"].is_finite() else 0
            baris.append(
                f"| {ln.ingredient} | {_rma.fmt(stok_val)} {ln.unit} | {_rma.fmt(ln.qty)} {ln.unit} | {_rma.fmt(maks_pkt_bhn, 0)} paket |"
            )

    catatan_penting = [f["message"] for f in findings if f["severity"] in ("KRITIS", "PERINGATAN")]
    if catatan_penting:
        baris.append("\nPerhatian stok bahan baku:")
        for msg in catatan_penting[:4]:
            baris.append(f"• {msg}")

    return "\n".join(baris)


@tool
def tool_simulasi_produksi_stok_manual(
    daftar_stok_teks: str,
    nama_produk: Optional[str] = None,
) -> str:
    """
    [Fitur 3B - Simulasi Produksi dari Stok yang Disebutkan User] Menghitung berapa maksimal
    paket dan pcs yang bisa dibuat apabila Owner menyebutkan jumlah bahan yang tersedia secara manual
    (misalnya: 'Stok saya ayam 2 kg, kulit dimsum 150 pcs. Bisa buat dimsum berapa?').
    """
    stok_user = _parse_stok_manual_user(daftar_stok_teks)
    if not stok_user:
        return (
            "Sebutkan jumlah dan satuan bahan yang tersedia secara jelas, misalnya: "
            "'Stok saya daging ayam 2 kg, kulit dimsum 150 pcs. Bisa buat Dimsum Original Premium berapa?'"
        )

    kandidat_resep: List[_rma.Recipe] = []
    if nama_produk:
        cari = _cari_resep_fleksibel(nama_produk)
        if cari["status"] == "ok":
            kandidat_resep = [cari["recipe"]]

    if not kandidat_resep:
        for pid in ("PROD-001", "PROD-002", "PROD-008"):
            if pid in _KB.recipes:
                kandidat_resep.append(_KB.recipes[pid])

    rec = kandidat_resep[0]
    batas_per_bahan = []
    for ln in rec.lines:
        if ln.ingredient_id in stok_user:
            nama_b, qty_ada, sat = stok_user[ln.ingredient_id]
            rasio = qty_ada / ln.qty if ln.qty > 0 else Decimal(0)
            maks_pkt = int(rasio.to_integral_value(rounding="ROUND_FLOOR"))
            maks_pcs = maks_pkt * int(rec.yield_pcs)
            batas_per_bahan.append((maks_pcs, maks_pkt, nama_b, qty_ada, sat, ln.qty))

    if not batas_per_bahan:
        return (
            f"Bahan yang disebutkan belum cocok dengan komposisi {rec.label}. "
            "Coba sebutkan bahan utama seperti daging ayam (kg/gram) dan kulit dimsum (pcs)."
        )

    batas_per_bahan.sort(key=lambda x: x[0])
    min_pcs, min_pkt, pembatas_nama, pembatas_qty, pembatas_sat, _ = batas_per_bahan[0]

    baris = [
        f"Simulasi kapasitas produksi untuk {rec.label} berdasarkan bahan yang kamu sebutkan:\n",
        f"• Maksimal bisa diproduksi: {_rma.fmt(min_pkt, 0)} paket ({_rma.fmt(min_pcs, 0)} pcs)",
        f"• Bahan pembatas utama: {pembatas_nama} (tersedia {_rma.fmt(pembatas_qty)} {pembatas_sat}, cukup untuk {_rma.fmt(min_pcs, 0)} pcs)\n",
        "Perbandingan kecukupan tiap bahan yang disebutkan:"
    ]
    for m_pcs, m_pkt, nm, q_ada, sat, q_pkt in batas_per_bahan:
        baris.append(
            f"• {nm}: tersedia {_rma.fmt(q_ada)} {sat} (kebutuhan {_rma.fmt(q_pkt)} {sat}/paket) — cukup untuk {_rma.fmt(m_pkt, 0)} paket ({_rma.fmt(m_pcs, 0)} pcs)"
        )

    baris.append("\nCatatan: Perhitungan ini berasumsi bahan pelengkap dan kemasan lainnya tersedia mencukupi.")
    return "\n".join(baris)


TOOLS_RECIPE = [
    tool_info_resep_produk,
    tool_hitung_kebutuhan_bahan,
    tool_cek_kelayakan_produksi_gudang,
    tool_simulasi_produksi_stok_manual,
]

SYSTEM_PROMPT_RECIPE = susun_prompt_agent(
    nama_agent="Manajemen Resep, Takaran Bahan & Kelayakan Produksi",
    peran_agent=(
        "- Menampilkan rincian komposisi bahan baku dan takaran standar untuk setiap varian menu Dapoyumya.\n"
        "- Menghitung kebutuhan bahan baku secara presisi berdasarkan target jumlah produksi (dalam satuan pcs atau paket).\n"
        "- Mengecek kelayakan produksi serta kapasitas maksimal paket/pcs yang bisa dibuat dari stok gudang maupun dari stok bahan yang disebutkan Owner secara langsung, sekaligus mengidentifikasi bahan pembatasnya."
    ),
    instruksi_khusus=(
        "1. SELALU panggil tool yang sesuai sebelum menjawab. DILARANG mengarang takaran gram/pcs atau komposisi resep sendiri.\n"
        "2. DILARANG KERAS menyebut kode aturan atau istilah teknis seperti 'R1', 'R2', 'R3', 'R4', 'R5', 'R6', 'Forward Chaining', 'Expert System', 'KnowledgeBase', 'InferenceEngine', atau 'komposisi_produk' kepada Owner.\n"
        "3. Jika Owner menanyakan resep atau bahan apa saja yang dipakai suatu menu, panggil tool_info_resep_produk.\n"
        "4. Jika Owner menanyakan kebutuhan bahan untuk target produksi tertentu (misal '100 pcs' atau '20 paket'), panggil tool_hitung_kebutuhan_bahan.\n"
        "5. Jika Owner menyebutkan stok bahannya sendiri secara manual (misal 'Stok saya ayam 2 kg, kulit dimsum 150 pcs, bisa buat berapa?'), panggil tool_simulasi_produksi_stok_manual.\n"
        "6. Jika Owner mengecek berapa paket/pcs yang bisa diproduksi dari stok gudang atau menanyakan apakah bahan lainnya sudah cukup untuk target tertentu, panggil tool_cek_kelayakan_produksi_gudang dan tampilkan status kecukupan seluruh bahan dalam tabel rapi.\n"
        "7. Tulis angka ribuan menggunakan titik (contoh: 31.200 gram, 1.200 pcs) dan koma untuk desimal. Jangan pernah memisahkan angka ribuan dengan spasi."
    ),
)


def _bangun_graph_recipe():
    llm = ChatGroq(
        api_key=GROQ_API_KEY.strip(),
        model=GROQ_MODEL,
        temperature=0.1,
        timeout=TIMEOUT_DETIK,
        max_retries=0,
    ).bind_tools(TOOLS_RECIPE)

    def node_agent(state: MessagesState):
        pesan_sistem = [SystemMessage(content=SYSTEM_PROMPT_RECIPE)]
        respons = llm.invoke(pesan_sistem + state["messages"])
        return {"messages": [respons]}

    builder = StateGraph(MessagesState)
    builder.add_node("agent_recipe", node_agent)
    builder.add_node("tools_recipe", ToolNode(TOOLS_RECIPE))

    builder.add_edge(START, "agent_recipe")
    builder.add_conditional_edges(
        "agent_recipe",
        tools_condition,
        {"tools": "tools_recipe", END: END},
    )
    builder.add_edge("tools_recipe", "agent_recipe")
    return builder.compile()


GRAPH_RECIPE = _bangun_graph_recipe()


def _ekstrak_konteks_recipe_riwayat(riwayat: List[dict]) -> dict:
    konteks = {"nama_produk": None, "isi": None, "paket": None, "target_qty": None, "target_unit": "paket"}
    for item in riwayat[-4:]:
        for teks in (item.get("pertanyaan") or "", item.get("jawaban") or ""):
            p = _rma.rule_parse(teks.lower())
            if _rma.has_product_hint(_KB, p) and p.product_text.strip():
                konteks["nama_produk"] = p.product_text.strip()
            if p.isi:
                konteks["isi"] = p.isi
            if p.paket_label:
                konteks["paket"] = p.paket_label
            if p.target_qty:
                konteks["target_qty"] = p.target_qty
                konteks["target_unit"] = p.target_unit or "paket"
    return konteks


def _fallback_lokal_recipe(pesan: str, p_norm: str, riwayat: Optional[List[dict]] = None) -> str:
    riwayat = riwayat or []
    if _parse_stok_manual_user(pesan):
        return tool_simulasi_produksi_stok_manual.invoke({"daftar_stok_teks": pesan})

    k_lalu = _ekstrak_konteks_recipe_riwayat(riwayat)
    p = _rma.rule_parse(p_norm)
    nama_menu = (p.product_text.strip() if _rma.has_product_hint(_KB, p) else None) or k_lalu["nama_produk"] or "Dimsum Original Premium"
    isi_menu = p.isi or k_lalu["isi"]
    paket_menu = p.paket_label or k_lalu["paket"]

    if any(k in p_norm for k in ["bisa buat", "bisa bikin", "bisa dibuat", "bisa diproduksi", "kelayakan", "pembatas", "cukup"]):
        return tool_cek_kelayakan_produksi_gudang.invoke({
            "nama_produk": nama_menu,
            "target_qty": p.target_qty or k_lalu["target_qty"],
            "target_unit": p.target_unit or k_lalu["target_unit"] or "paket",
            "isi": isi_menu,
            "paket": paket_menu,
        })

    if p.target_qty:
        return tool_hitung_kebutuhan_bahan.invoke({
            "nama_produk": nama_menu,
            "target_qty": p.target_qty,
            "target_unit": p.target_unit or "paket",
            "isi": isi_menu,
            "paket": paket_menu,
        })

    return tool_info_resep_produk.invoke({
        "nama_produk": nama_menu,
        "isi": isi_menu,
        "paket": paket_menu,
    })


def proses_agent_recipe(pesan: str, p_norm: str, riwayat: Optional[List[dict]] = None) -> dict:
    """Entry point Agent Recipe & Production Feasibility (Richie) berbasis LangChain + LangGraph."""
    riwayat = riwayat or []

    try:
        messages = []
        for item in riwayat[-2:]:
            if item.get("pertanyaan"):
                messages.append(HumanMessage(content=str(item["pertanyaan"])[:250]))
            if item.get("jawaban"):
                messages.append(AIMessage(content=str(item["jawaban"])[:500]))
        messages.append(HumanMessage(content=pesan))

        hasil_graph = GRAPH_RECIPE.invoke({"messages": messages})
        teks_akhir = hasil_graph["messages"][-1].content.strip()

        saran_llm = []
        if "===PILIHAN===" in teks_akhir:
            bagian = teks_akhir.split("===PILIHAN===")
            jawaban_bersih = bersihkan_format_jawaban(bagian[0])
            opsi = [x.strip() for x in bagian[1].replace("\n", "|").split("|") if x.strip()]
            if len(opsi) >= 2:
                saran_llm = opsi[:3]
        else:
            jawaban_bersih = bersihkan_format_jawaban(teks_akhir)

        return {"jawaban": jawaban_bersih, "saran_lanjutan": saran_llm}

    except Exception as e:
        print(f"[LangGraph Recipe Fallback] Gagal memanggil LLM Groq ({e})")
        return {"jawaban": bersihkan_format_jawaban(_fallback_lokal_recipe(pesan, p_norm, riwayat)), "saran_lanjutan": []}