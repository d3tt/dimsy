"""
Agent Inventori — Modul Inti 2: Depth-First Search (DFS) Dampak Bahan Baku
Membangun pohon relasi GUDANG -> KATEGORI -> BAHAN -> MENU -> VARIAN dan
menelusuri varian produk yang terdampak apabila suatu bahan baku habis/menipis.
"""
from __future__ import annotations

import json
from collections import defaultdict
from typing import Any, Dict, List, Optional

from ai_backend.agents.agent_inventory.core.data_store import (
    KAT_BAHAN,
    NAMA_BAHAN,
    REL,
    STATUS_BAHAN,
    STOK,
    pr,
)


def bangun_pohon(rel) -> Dict[str, List[str]]:
    p = defaultdict(set)
    p["GUDANG"] = {"KAT:" + k for k in set(KAT_BAHAN.values())}
    for b, kat in KAT_BAHAN.items():
        p["KAT:" + kat].add("BHN:" + b)
    for r in rel.itertuples():
        menu = f"MENU:{r.id_bahan}|{r.kategori_produk} · {r.nama_produk}"
        p["BHN:" + r.id_bahan].add(menu)
        p[menu].add(f"VAR:{r.id_bahan}|{r.id_produk}")
    return {k: sorted(v) for k, v in p.items()}


POHON = bangun_pohon(REL)


def dfs(pohon: Dict[str, List[str]], awal: str, tahan=None):
    urut, tumpukan, kunjung = [], [(awal, 0)], set()
    while tumpukan:
        n, d = tumpukan.pop()
        if n in kunjung:
            continue
        kunjung.add(n)
        urut.append((n, d))
        for anak in reversed(pohon.get(n, [])):
            if tahan is None or not tahan(anak):
                tumpukan.append((anak, d + 1))
    return urut


def _telusuri_satu_bahan_dfs(id_bahan: str) -> Dict[str, Any]:
    jejak = dfs(POHON, "BHN:" + id_bahan)
    menu_dict: Dict[str, List[str]] = defaultdict(list)
    menu_detail: Dict[str, Dict[str, Any]] = {}

    for node, _ in jejak:
        if node.startswith("VAR:"):
            pid = node.split("|", 1)[1]
            sub = REL[(REL["id_bahan"] == id_bahan) & (REL["id_produk"] == pid)]
            if sub.empty:
                continue
            r = sub.iloc[0]
            kunci_menu = f"{r['kategori_produk']} · {r['nama_produk']}"
            isi_int = int(round(float(r["isi_produk"])))
            pk = str(r.get("paket_produk", "-")).strip()
            label_var = f"{isi_int} pcs" + (f" (Paket {pk})" if pk not in ("", "-") else "")
            menu_dict[kunci_menu].append(label_var)

            if kunci_menu not in menu_detail:
                menu_detail[kunci_menu] = {
                    "kategori": str(r["kategori_produk"]),
                    "nama_produk": str(r["nama_produk"]),
                    "varian": [],
                }
            menu_detail[kunci_menu]["varian"].append({
                "id_produk": str(pid),
                "isi_pcs": isi_int,
                "paket": pk,
                "harga_produk": int(round(float(r["harga_produk"]))),
                "label": label_var,
            })

    for md in menu_detail.values():
        md["varian"].sort(key=lambda x: x["isi_pcs"])

    stok_row = STOK[STOK["id_bahan"] == id_bahan]
    stok_val = int(round(float(stok_row.iloc[0]["stok"]))) if not stok_row.empty else 0
    min_val = int(round(float(stok_row.iloc[0]["minimum"]))) if (not stok_row.empty and stok_row.iloc[0]["minimum"] == stok_row.iloc[0]["minimum"]) else 0
    satuan = str(stok_row.iloc[0]["satuan"]) if not stok_row.empty else ""
    rasio = round(float(stok_row.iloc[0]["rasio"]), 2) if not stok_row.empty else 0.0

    jml_var = sum(len(v) for v in menu_dict.values())
    total_var = len(pr)

    return {
        "id_bahan": id_bahan,
        "bahan": NAMA_BAHAN.get(id_bahan, id_bahan),
        "kategori": KAT_BAHAN.get(id_bahan, "-"),
        "status": STATUS_BAHAN.get(id_bahan, "Aman"),
        "stok": stok_val,
        "minimum": min_val,
        "satuan": satuan,
        "rasio": rasio,
        "jumlah_varian_terdampak": jml_var,
        "dari_total_varian": total_var,
        "persen_terdampak": round((jml_var / max(1, total_var)) * 100.0, 1),
        "simpul_dikunjungi_dfs": len(jejak),
        "menu_terdampak": dict(menu_dict),
        "daftar_menu": sorted(menu_detail.values(), key=lambda x: (x["kategori"], x["nama_produk"])),
    }


def hitung_jumlah_terdampak_per_bahan() -> Dict[str, int]:
    """Menghitung jumlah varian produk terdampak per bahan baku memakai DFS."""
    out: Dict[str, int] = {}
    for bid in NAMA_BAHAN:
        out[bid] = sum(1 for n, _ in dfs(POHON, "BHN:" + bid) if n.startswith("VAR:"))
    return out


def dampak_bahan_data(id_bahan: Optional[str] = None, nama_bahan: Optional[str] = None) -> Dict[str, Any]:
    bid = str(id_bahan or "").strip()
    if bid and bid in NAMA_BAHAN:
        return {"status": "ok", "engine": "DFS", "data": _telusuri_satu_bahan_dfs(bid)}

    nama = str(nama_bahan or "").strip()
    if len(nama) < 2:
        return {"status": "error", "message": "Pilih bahan baku atau ketik minimal 2 huruf nama bahan."}

    cocok = [b for b, n in NAMA_BAHAN.items() if nama.lower() in n.lower()]
    if not cocok:
        return {"status": "error", "message": f"Bahan '{nama}' tidak ditemukan di data stok gudang Dapoyumya."}

    return {
        "status": "ok",
        "engine": "DFS",
        "data": _telusuri_satu_bahan_dfs(cocok[0]),
        "kandidat_lain": [
            {"id_bahan": b, "bahan": NAMA_BAHAN[b]} for b in cocok[1:5]
        ],
    }


def dampak_bahan_json(nama_bahan: str) -> str:
    nama = str(nama_bahan or "").strip()
    if len(nama) < 3:
        return "Sebutkan nama bahannya (minimal 3 huruf), misalnya Box Packaging Size M atau Saus Keju Special."
    cocok = [b for b, n in NAMA_BAHAN.items() if nama.lower() in n.lower()]
    if not cocok:
        return f"Bahan '{nama}' tidak ditemukan di data stok gudang Dapoyumya."
    hasil = []
    for b in cocok[:3]:
        d = _telusuri_satu_bahan_dfs(b)
        hasil.append({
            "bahan": d["bahan"],
            "status": d["status"],
            "jumlah_varian_terdampak": d["jumlah_varian_terdampak"],
            "dari_total_varian": d["dari_total_varian"],
            "menu_terdampak": d["menu_terdampak"],
        })
    return json.dumps({"hasil": hasil}, ensure_ascii=False)