import re
from decimal import Decimal
from typing import List, Optional

from langchain_core.messages import AIMessage, HumanMessage, SystemMessage
from langchain_core.tools import tool
from langchain_groq import ChatGroq
from langgraph.graph import END, START, MessagesState, StateGraph
from langgraph.prebuilt import ToolNode, tools_condition

from ai_backend.agents.agent_recipe.core.expert_system import (
    RESPONSE_KEYS,
    build_graph,
    diagnose,
    max_batches,
    scale_recipe,
    simulasi_stok_manual,
)
from ai_backend.agents.agent_recipe.core.knowledge_base import (
    DatabaseKnowledgeBase,
    Recipe,
    fmt,
    has_product_hint,
    num,
    parse_stok_manual_user,
    resolve_product,
    rule_parse,
)
from ai_backend.config_api import GROQ_API_KEY, GROQ_MODEL, TIMEOUT_DETIK
from ai_backend.prompts import bersihkan_format_jawaban, susun_prompt_agent

_KB = DatabaseKnowledgeBase()
_RMA_GRAPH = build_graph(_KB)


def _cari_resep_fleksibel(nama_produk: str, isi: Optional[int] = None, paket: Optional[str] = None) -> dict:
    q = re.sub(r"\s+", " ", str(nama_produk or "").strip())
    if not q:
        return {
            "status": "clarify",
            "message": "Sebutkan nama menu yang ingin dicek resep atau kebutuhan bahannya, misalnya 'Dimsum Original Premium isi 6' atau 'Dimsum Mentai Original isi 4'.",
        }

    if q.lower() in {"dimsum", "dimsum ayam"}:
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

    parsed = rule_parse(f"{q} {'isi ' + str(isi) if isi else ''} {'paket ' + paket if paket else ''}")
    if isi is not None:
        parsed.isi = isi
    if paket:
        parsed.paket_label = paket.upper()

    res = resolve_product(_KB, parsed)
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


# =====================================================================
# 5 LANGCHAIN TOOLS (Overview, Info Resep, Hitung Bahan, Kelayakan, Simulasi)
# =====================================================================
@tool
def tool_kapasitas_menu_hari_ini(
    kategori: Optional[str] = None,
    hanya_belum_bisa: bool = False,
) -> str:
    """
    [Fitur Overview - Kapasitas Menu Hari Ini] Menampilkan daftar kapasitas produksi maksimal (paket)
    dan bahan pembatas untuk seluruh menu hari ini atau berdasarkan kategori tertentu
    (misal 'Favorit Goreng', 'Premium Series', 'Reguler Series', 'Family Series').
    """
    data = ambil_overview_resep()
    if not data:
        return "Data kapasitas produksi menu hari ini belum tersedia."

    hasil = data
    if kategori and str(kategori).strip():
        q_kat = str(kategori).lower().strip()
        cocok = [m for m in data if q_kat in m["series"].lower()]
        if cocok:
            hasil = cocok
        else:
            daftar_kat = sorted({m["series"] for m in data})
            return f"Kategori '{kategori}' tidak ditemukan. Kategori yang tersedia: {', '.join(daftar_kat)}."

    if hanya_belum_bisa:
        hasil = [m for m in hasil if m["max_paket"] == 0]
        if not hasil:
            return "Semua menu pada kategori tersebut saat ini bisa diproduksi (tidak ada yang 0 paket)."

    hasil = sorted(hasil, key=lambda x: (-x["max_paket"], x["name"]))

    hitung_lim = {}
    for m in hasil:
        for l in m["limiting"]:
            hitung_lim[l] = hitung_lim.get(l, 0) + 1
    top_lim = sorted(hitung_lim.items(), key=lambda x: -x[1])[:3]

    judul = (
        f"Kapasitas produksi menu hari ini untuk kategori {hasil[0]['series']} ({len(hasil)} varian):"
        if kategori and hasil
        else f"Rekap kapasitas produksi {len(hasil)} menu hari ini (diurutkan dari yang paling siap diproduksi):"
    )
    baris = [
        judul + "\n",
        "| Menu | Isi | Maks Produksi | Bahan Pembatas |",
        "| --- | --- | --- | --- |",
    ]
    for m in hasil[:15]:
        lim_txt = ", ".join(m["limiting"]) if m["limiting"] else "-"
        baris.append(f"| {m['name']} | {m['yield_pcs']} pcs | {fmt(m['max_paket'], 0)} paket | {lim_txt} |")

    if top_lim:
        ringk_lim = ", ".join(f"{nama} ({jml} menu)" for nama, jml in top_lim)
        baris.append(f"\nBahan pembatas paling sering muncul: {ringk_lim}.")
    return "\n".join(baris)


@tool
def tool_info_resep_produk(
    nama_produk: str,
    isi: Optional[int] = None,
    paket: Optional[str] = None,
) -> str:
    """[Fitur 1 - Informasi Resep & Takaran] Menampilkan bahan, takaran per paket, dan isi pcs satu menu."""
    cari = _cari_resep_fleksibel(nama_produk, isi=isi, paket=paket)
    if cari["status"] != "ok":
        return cari["message"]

    rec: Recipe = cari["recipe"]
    baris = [f"Resep standar {rec.label} (menghasilkan {int(rec.yield_pcs)} pcs per paket):\n"]
    for idx, ln in enumerate(rec.lines, start=1):
        baris.append(f"{idx}. {ln.ingredient}: {fmt(ln.qty)} {ln.unit}")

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
    """[Fitur 2 - Kalkulasi Kebutuhan Bahan Produksi] Menghitung takaran bahan untuk target pcs/paket."""
    if target_qty <= 0:
        return "Target jumlah produksi harus lebih dari 0."

    cari = _cari_resep_fleksibel(nama_produk, isi=isi, paket=paket)
    if cari["status"] != "ok":
        return cari["message"]

    rec: Recipe = cari["recipe"]
    unit_norm = "paket" if str(target_unit).lower().strip() in ("paket", "porsi", "box", "pack") else "pcs"
    sc = scale_recipe(rec, Decimal(str(target_qty)), unit_norm)

    baris = [
        f"Kebutuhan bahan baku untuk memproduksi {fmt(target_qty)} {unit_norm} "
        f"({fmt(int(round(sc['target_pcs'])), 0)} pcs) {rec.label}:\n"
        f"• Faktor skala resep: {fmt(sc['factor'], 2)}x dari resep standar ({int(rec.yield_pcs)} pcs/paket)\n"
    ]
    for idx, item in enumerate(sc["items"], start=1):
        st = _KB.stock.get(item["ingredient_id"])
        stok_info = f", stok gudang {fmt(st.stock)} {st.unit}" if (st and st.stock is not None) else ""
        baris.append(
            f"{idx}. {item['ingredient']}: butuh {fmt(item['need'])} {item['unit']} "
            f"(standar {fmt(item['std_qty'])} {item['unit']}/paket{stok_info})"
        )

    baris.append("\nCatatan: Bahan satuan kemasan/lembar (seperti kulit dimsum dan box) otomatis dibulatkan ke atas.")
    return "\n".join(baris)


@tool
def tool_cek_kelayakan_produksi_gudang(
    nama_produk: str,
    target_qty: Optional[float] = None,
    target_unit: str = "paket",
    isi: Optional[int] = None,
    paket: Optional[str] = None,
) -> str:
    """[Fitur 3A - Cek Kelayakan Produksi dari Stok Gudang] Menghitung maks paket/pcs & bahan pembatas."""
    cari = _cari_resep_fleksibel(nama_produk, isi=isi, paket=paket)
    if cari["status"] != "ok":
        return cari["message"]

    rec: Recipe = cari["recipe"]
    unit_norm = "paket" if str(target_unit).lower().strip() in ("paket", "porsi", "box", "pack") else "pcs"
    target_scaled = scale_recipe(rec, Decimal(str(target_qty)), unit_norm) if target_qty and target_qty > 0 else None

    mx = max_batches(rec, _KB, use_safety=False)
    mx_safe = max_batches(rec, _KB, use_safety=True)
    findings, _ = diagnose(rec, _KB, mx, target_scaled)

    pembatas = ", ".join(l.ingredient for l in mx["limiting"])
    maks_pcs = mx["max_paket"] * int(rec.yield_pcs)
    aman_pcs = mx_safe["max_paket"] * int(rec.yield_pcs)

    baris = [
        f"Hasil pengecekan kelayakan produksi {rec.label} berdasarkan stok gudang saat ini:\n",
        f"• Kapasitas produksi maksimum (habiskan stok): {fmt(mx['max_paket'], 0)} paket ({fmt(maks_pcs, 0)} pcs)",
        f"• Kapasitas produksi aman (menjaga batas stok minimum): {fmt(mx_safe['max_paket'], 0)} paket ({fmt(aman_pcs, 0)} pcs)",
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
            f"• Status untuk target {fmt(target_qty)} {unit_norm} ({fmt(int(round(target_scaled['target_pcs'])), 0)} pcs): {status_target}"
        )

    need_by_id = {i["ingredient_id"]: Decimal(str(i["need"])) for i in target_scaled["items"]} if target_scaled else {}
    urut_bahan = sorted(mx["rows"], key=lambda r: (not r["ratio"].is_finite(), r["ratio"]))

    if target_scaled:
        baris.append(
            f"\nRincian kecukupan seluruh {len(urut_bahan)} bahan untuk target "
            f"{fmt(target_qty)} {unit_norm} ({fmt(int(round(target_scaled['target_pcs'])), 0)} pcs):"
        )
        baris.append("| Bahan | Stok Gudang | Kebutuhan | Status |")
        baris.append("| --- | --- | --- | --- |")
        for r in urut_bahan:
            ln = r["ln"]
            st = _KB.stock.get(ln.ingredient_id)
            stok_val = st.stock if st and st.stock is not None else None
            butuh_val = need_by_id.get(ln.ingredient_id, Decimal(0))
            if stok_val is None:
                status_str, stok_txt = "Data stok kosong", "-"
            elif stok_val >= butuh_val:
                status_str, stok_txt = "Cukup", f"{fmt(stok_val)} {ln.unit}"
            else:
                status_str, stok_txt = f"Kurang {fmt(butuh_val - stok_val)} {ln.unit}", f"{fmt(stok_val)} {ln.unit}"
            baris.append(f"| {ln.ingredient} | {stok_txt} | {fmt(butuh_val)} {ln.unit} | {status_str} |")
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
                f"| {ln.ingredient} | {fmt(stok_val)} {ln.unit} | {fmt(ln.qty)} {ln.unit} | {fmt(maks_pkt_bhn, 0)} paket |"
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
    """[Fitur 3B - Simulasi Produksi dari Stok Manual] Menghitung kapasitas maksimal dari bahan yang disebutkan user."""
    hasil = simulasi_stok_manual(_KB, {"daftar_stok_teks": daftar_stok_teks, "nama_produk": nama_produk})
    if hasil["status"] != "ok":
        return hasil["error"]["message"]

    d = hasil["data"]
    lim = d["limiting"][0]
    baris = [
        f"Simulasi kapasitas produksi untuk {d['label']} berdasarkan bahan yang kamu sebutkan:\n",
        f"• Maksimal bisa diproduksi: {fmt(d['max_paket'], 0)} paket ({fmt(d['max_pcs'], 0)} pcs)",
        f"• Bahan pembatas utama: {lim['ingredient']} (tersedia {fmt(lim['available'])} {lim['unit']}, cukup untuk {fmt(lim['max_pcs'], 0)} pcs)\n",
        "Perbandingan kecukupan tiap bahan yang disebutkan:",
    ]
    for m in d["matched"]:
        baris.append(
            f"• {m['ingredient']}: tersedia {fmt(m['available'])} {m['unit']} "
            f"(kebutuhan {fmt(m['per_paket'])} {m['unit']}/paket) — cukup untuk {fmt(m['max_paket'], 0)} paket ({fmt(m['max_pcs'], 0)} pcs)"
        )
    baris.append("\nCatatan: Perhitungan ini berasumsi bahan pelengkap dan kemasan lainnya tersedia mencukupi.")
    return "\n".join(baris)


TOOLS_RECIPE = [
    tool_kapasitas_menu_hari_ini,
    tool_info_resep_produk,
    tool_hitung_kebutuhan_bahan,
    tool_cek_kelayakan_produksi_gudang,
    tool_simulasi_produksi_stok_manual,
]

SYSTEM_PROMPT_RECIPE = susun_prompt_agent(
    nama_agent="Agent Recipe",
    peran_agent=(
        "- Menu Hari Ini: mengecek kapasitas produksi maksimal tiap menu dari stok gudang serta bahan pembatasnya.\n"
        "- Produksi: menampilkan rincian takaran resep standar, kebutuhan bahan per target pcs/paket, dan kelayakan stok.\n"
        "- Simulasi Stok: menghitung kapasitas maksimal produksi dari stok bahan yang diinput manual oleh Owner."
    ),
    instruksi_khusus=(
        "1. SELALU panggil tool yang sesuai sebelum menjawab. DILARANG mengarang takaran gram/pcs atau angka stok sendiri.\n"
        "2. DILARANG KERAS menyebut kode aturan atau istilah teknis seperti 'R1', 'R2', 'R3', 'R4', 'R5', 'R6', 'Forward Chaining', 'Expert System', 'KnowledgeBase', atau 'komposisi_produk' kepada Owner.\n"
        "3. Jika Owner menanyakan kapasitas produksi menu hari ini secara umum, perbandingan antar menu, menu paling siap/terbanyak diproduksi, menu yang belum bisa dibuat, bahan pembatas utama hari ini, atau kapasitas per kategori (seperti Favorit Goreng, Premium Series, Reguler Series, Family Series), WAJIB panggil tool_kapasitas_menu_hari_ini.\n"
        "4. Jika Owner menanyakan resep atau bahan apa saja yang dipakai suatu menu, panggil tool_info_resep_produk.\n"
        "5. Jika Owner menanyakan kebutuhan bahan untuk target produksi tertentu (termasuk pertanyaan singkat seperti 'dagingnya butuh berapa' atau 'kulitnya cukup?'), baca menu, ukuran isi, dan target jumlah dari [Konteks hasil form] lalu panggil tool_hitung_kebutuhan_bahan.\n"
        "6. HANYA panggil tool_simulasi_produksi_stok_manual jika Owner secara eksplisit menyebutkan jumlah stok bahan miliknya sendiri (misal 'stok saya ayam 2 kg').\n"
        "7. Jika Owner mengecek kapasitas produksi satu menu spesifik dari stok gudang, panggil tool_cek_kelayakan_produksi_gudang.\n"
        "8. SINKRONISASI TAB & KONTEKS FORM AKTIF: Perhatikan blok [Fokus tab aktif] dan [Konteks hasil form] di awal pesan. Tetap jawab sesuai fokus tab aktif dan tulis angka ribuan menggunakan titik (contoh: 22.256 gram)."
    ),
)


def _bangun_graph_recipe():
    llm = ChatGroq(
        api_key=GROQ_API_KEY.strip(),
        model=GROQ_MODEL,
        temperature=0.1,
        timeout=TIMEOUT_DETIK,
        max_retries=1,
    ).bind_tools(TOOLS_RECIPE)

    def node_agent(state: MessagesState):
        pesan_sistem = [SystemMessage(content=SYSTEM_PROMPT_RECIPE)]
        respons = llm.invoke(pesan_sistem + state["messages"])
        return {"messages": [respons]}

    builder = StateGraph(MessagesState)
    builder.add_node("agent_recipe", node_agent)
    builder.add_node("tools_recipe", ToolNode(TOOLS_RECIPE))

    builder.add_edge(START, "agent_recipe")
    builder.add_conditional_edges("agent_recipe", tools_condition, {"tools": "tools_recipe", END: END})
    builder.add_edge("tools_recipe", "agent_recipe")
    return builder.compile()


GRAPH_RECIPE = _bangun_graph_recipe()


def _ekstrak_tanya_asli_recipe(pesan: str) -> str:
    if "Pertanyaan Owner:" in pesan:
        return pesan.split("Pertanyaan Owner:", 1)[1].strip()
    return pesan.strip()


def _ekstrak_konteks_form_recipe(pesan: str) -> dict:
    info = {
        "fokus": "beranda",
        "nama_produk": None,
        "isi": None,
        "paket": None,
        "target_qty": None,
        "target_unit": "paket",
    }
    low = str(pesan or "").lower()
    if "mode=produksi" in low:
        info["fokus"] = "produksi"
    elif "mode=simulasi" in low:
        info["fokus"] = "simulasi"
    elif "mode=stok" in low:
        info["fokus"] = "stok"

    m_ctx = re.search(r"\[konteks hasil form[^\]]*:\s*(.+?)\]", pesan, flags=re.IGNORECASE)
    if m_ctx:
        ctx_txt = m_ctx.group(1)
        m_prod = re.search(r"(?:rencana produksi|simulasi stok manual)\s+([^\[\],]+)", ctx_txt, flags=re.IGNORECASE)
        if m_prod:
            info["nama_produk"] = m_prod.group(1).strip()
        m_isi = re.search(r"\bisi\s*(\d+)\s*pcs\b", ctx_txt, flags=re.IGNORECASE)
        if m_isi:
            info["isi"] = int(m_isi.group(1))
        m_pkt = re.search(r"\bpaket\s+([ab])\b", ctx_txt, flags=re.IGNORECASE)
        if m_pkt:
            info["paket"] = m_pkt.group(1).upper()
        m_tgt = re.search(r"\btarget\s+([\d.,]+)\s*(paket|pcs)\b", ctx_txt, flags=re.IGNORECASE)
        if m_tgt:
            info["target_qty"] = float(m_tgt.group(1).replace(".", "").replace(",", "."))
            info["target_unit"] = m_tgt.group(2).lower()
    return info


def _ekstrak_konteks_recipe_riwayat(riwayat: List[dict]) -> dict:
    konteks = {"nama_produk": None, "isi": None, "paket": None, "target_qty": None, "target_unit": "paket"}
    for item in riwayat[-4:]:
        for teks in (item.get("pertanyaan") or "", item.get("jawaban") or ""):
            p = rule_parse(teks.lower())
            if has_product_hint(_KB, p) and p.product_text.strip():
                konteks["nama_produk"] = p.product_text.strip()
            if p.isi:
                konteks["isi"] = p.isi
            if p.paket_label:
                konteks["paket"] = p.paket_label
            if p.target_qty:
                konteks["target_qty"] = p.target_qty
                konteks["target_unit"] = p.target_unit or "paket"
    return konteks


def _ringkas_riwayat_recipe(teks: str) -> str:
    baris = [b.strip() for b in str(teks or "").splitlines() if b.strip() and not b.strip().startswith("|")]
    return " ".join(baris)[:320]


def _fallback_lokal_recipe(pesan: str, p_norm: str, riwayat: Optional[List[dict]] = None) -> str:
    riwayat = riwayat or []
    tanya_asli = _ekstrak_tanya_asli_recipe(pesan)
    ctx_form = _ekstrak_konteks_form_recipe(pesan)

    if ctx_form["fokus"] == "simulasi" or any(k in p_norm for k in ["stok saya", "punya stok"]):
        if parse_stok_manual_user(tanya_asli, _KB):
            return tool_simulasi_produksi_stok_manual.invoke({
                "daftar_stok_teks": tanya_asli,
                "nama_produk": ctx_form["nama_produk"],
            })

    if ctx_form["fokus"] == "beranda" and any(
        k in p_norm
        for k in [
            "kategori", "favorit goreng", "premium series", "reguler series", "family series",
            "paling banyak", "paling siap", "belum bisa", "sering jadi pembatas",
        ]
    ):
        kat_terdeteksi = None
        for kat in ("Favorit Goreng", "Premium Series", "Reguler Series", "Family Series"):
            if kat.lower() in p_norm:
                kat_terdeteksi = kat
                break
        return tool_kapasitas_menu_hari_ini.invoke({
            "kategori": kat_terdeteksi,
            "hanya_belum_bisa": "belum bisa" in p_norm or "stok habis" in p_norm,
        })

    k_lalu = _ekstrak_konteks_recipe_riwayat(riwayat)
    p = rule_parse(p_norm)
    nama_menu = (p.product_text.strip() if has_product_hint(_KB, p) else None) or ctx_form["nama_produk"] or k_lalu["nama_produk"] or "Dimsum Original Premium"
    isi_menu = p.isi or ctx_form["isi"] or k_lalu["isi"]
    paket_menu = p.paket_label or ctx_form["paket"] or k_lalu["paket"]
    qty_target = p.target_qty or ctx_form["target_qty"] or k_lalu["target_qty"]
    unit_target = p.target_unit or ctx_form["target_unit"] or k_lalu["target_unit"] or "paket"

    if any(k in p_norm for k in ["bisa buat", "bisa bikin", "bisa dibuat", "bisa diproduksi", "kelayakan", "pembatas", "cukup"]):
        return tool_cek_kelayakan_produksi_gudang.invoke({
            "nama_produk": nama_menu,
            "target_qty": qty_target,
            "target_unit": unit_target,
            "isi": isi_menu,
            "paket": paket_menu,
        })

    if qty_target:
        return tool_hitung_kebutuhan_bahan.invoke({
            "nama_produk": nama_menu,
            "target_qty": qty_target,
            "target_unit": unit_target,
            "isi": isi_menu,
            "paket": paket_menu,
        })

    return tool_info_resep_produk.invoke({"nama_produk": nama_menu, "isi": isi_menu, "paket": paket_menu})


def proses_agent_recipe(pesan: str, p_norm: str, riwayat: Optional[List[dict]] = None) -> dict:
    """Entry point chat Agent Resep berbasis LangChain + LangGraph."""
    riwayat = riwayat or []
    try:
        messages = []
        for item in riwayat[-3:]:
            if item.get("pertanyaan"):
                messages.append(HumanMessage(content=str(item["pertanyaan"])[:220]))
            if item.get("jawaban"):
                messages.append(AIMessage(content=_ringkas_riwayat_recipe(item["jawaban"])))
        messages.append(HumanMessage(content=pesan))

        hasil_graph = GRAPH_RECIPE.invoke({"messages": messages})
        teks_akhir = str(hasil_graph["messages"][-1].content or "").strip()

        saran_llm = []
        if "===PILIHAN===" in teks_akhir:
            bagian = teks_akhir.split("===PILIHAN===")
            jawaban_bersih = bersihkan_format_jawaban(bagian[0])
            opsi = [x.strip() for x in bagian[1].replace("\n", "|").split("|") if x.strip()]
            if len(opsi) >= 2:
                saran_llm = opsi[:3]
        else:
            jawaban_bersih = bersihkan_format_jawaban(teks_akhir)

        if not jawaban_bersih:
            raise ValueError("Jawaban kosong dari model.")

        return {"jawaban": jawaban_bersih, "saran_lanjutan": saran_llm}
    except Exception as e:
        print(f"[LangGraph Recipe Fallback] Gagal memanggil LLM Groq ({e})")
        return {"jawaban": bersihkan_format_jawaban(_fallback_lokal_recipe(pesan, p_norm, riwayat)), "saran_lanjutan": []}


# =====================================================================
# ADAPTOR TERSTRUKTUR — HALAMAN AGENT RESEP (/api/resep/*)
# =====================================================================
def ambil_products_resep() -> list[dict]:
    return [
        {
            "product_id": r.product_id,
            "name": r.name,
            "series": r.series,
            "package": r.package,
            "yield_pcs": int(r.yield_pcs),
        }
        for r in _KB.recipes.values()
    ]


def ambil_overview_resep() -> list[dict]:
    hasil = []
    for r in _KB.recipes.values():
        mx = max_batches(r, _KB, use_safety=False)
        low = [
            ln.ingredient
            for ln in r.lines
            if (st := _KB.stock.get(ln.ingredient_id)) is not None
            and st.stock is not None
            and st.stock < st.minimum
        ]
        hasil.append({
            "product_id": r.product_id,
            "name": r.name,
            "series": r.series,
            "package": r.package,
            "yield_pcs": int(r.yield_pcs),
            "max_paket": mx["max_paket"],
            "limiting": list(dict.fromkeys(l.ingredient for l in mx["limiting"])),
            "low": list(dict.fromkeys(low)),
        })
    return hasil


def ambil_stock_resep() -> list[dict]:
    return [
        {
            "ingredient_id": s.ingredient_id,
            "name": s.name,
            "category": s.category,
            "stock": num(s.stock) if s.stock is not None else None,
            "unit": s.unit,
            "minimum": num(s.minimum),
        }
        for s in _KB.stock.values()
    ]


def simulasi_stok_manual_terstruktur(params: dict) -> dict:
    return simulasi_stok_manual(_KB, params)


def proses_structured_resep(params: dict) -> dict:
    if (params.get("intent") or "").strip() == "simulate_manual":
        return simulasi_stok_manual(_KB, params)
    out = _RMA_GRAPH.invoke({"params": params})
    return {k: out.get(k) for k in RESPONSE_KEYS}