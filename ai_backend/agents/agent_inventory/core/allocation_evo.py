"""
Agent Inventori — Modul Inti 3: Evolutionary Optimization (Genetic Algorithm)
Mengoptimalkan pembagian paket produksi harian ke Stand SP & Stand Batu Aji
(atau fokus 1 stand tertentu) dengan batasan kapasitas dapur (pcs), kapasitas stand, dan stok bahan baku.
"""
from __future__ import annotations

import json
import os
import tempfile
from typing import Any, Dict, Optional

import numpy as np
import pandas as pd

from ai_backend.agents.agent_inventory.core.data_store import (
    FAKTOR_MAX,
    FAKTOR_MIN,
    KAP_BATU_AJI,
    KAP_SP,
    KOMP_BAHAN,
    POOL_MAX,
    POOL_MIN,
    POOL_STANDAR,
    REL,
    STAND,
    STATUS_BAHAN,
    STOK,
    STOK_BAHAN,
    kap,
    pj,
    pr,
    tanggal_stok_terbaru,
)


def normalisasi_stand(stand: Optional[str]) -> str:
    s = str(stand or "semua").strip().lower()
    if s in ("sp", "stand sp", "cabang sp"):
        return "SP"
    if s in ("batu aji", "batuaji", "stand batu aji", "cabang batu aji"):
        return "Batu Aji"
    return "semua"


def matriks_hari(pj_df, ids, stand):
    d = pj_df[pj_df["tempat"] == stand]
    m = d.pivot_table(index="tanggal", columns="id_produk", values="jumlah_terjual", aggfunc="sum", fill_value=0)
    return m.reindex(columns=ids, fill_value=0).values.astype(float)


def skenario(pj_df, ids, stand, faktor, S, rng):
    mw = matriks_hari(pj_df, ids, stand)
    return np.rint(mw[rng.integers(0, len(mw), S)] * faktor).astype(int)


class Masalah:
    def __init__(
        self,
        pj_df,
        pr_df,
        kap_df,
        pool_pcs=None,
        faktor_ramai=1.0,
        stand="semua",
        S=250,
        seed=0,
        w_habis=0.35,
        pakai_stok=True,
    ):
        self.pr = pr_df.reset_index(drop=True)
        self.ids = list(self.pr["id_produk"])
        self.n = len(self.ids)
        self.harga = self.pr["harga_produk"].values.astype(float)
        self.hpp = self.pr["hpp"].values.astype(float)
        self.isi = self.pr["isi_produk"].values.astype(float)
        self.g = w_habis
        self.faktor = faktor_ramai
        self.stand_target = normalisasi_stand(stand)

        rng = np.random.default_rng(seed)
        self.D = np.stack([skenario(pj_df, self.ids, st, faktor_ramai, S, rng) for st in STAND], axis=2)
        self.cap = np.array([KAP_SP, KAP_BATU_AJI], dtype=float)

        # Kunci stand yang tidak dipilih menjadi 0 agar 100% alokasi fokus ke stand target
        if self.stand_target == "SP":
            self.D[:, :, 1] = 0
            self.cap[1] = 0.0
            self.active_stands = [0]
        elif self.stand_target == "Batu Aji":
            self.D[:, :, 0] = 0
            self.cap[0] = 0.0
            self.active_stands = [1]
        else:
            self.active_stands = [0, 1]

        self.ub = self.D.max(0)
        self.mean = self.D.mean(0)
        self.pool = float(pool_pcs if pool_pcs else POOL_STANDAR)

        if pakai_stok:
            self.komp = KOMP_BAHAN.reindex(self.ids).fillna(0.0).values
            self.stok_b = STOK_BAHAN.values.astype(float)
            self.bahan_stok = list(KOMP_BAHAN.columns)
        else:
            self.komp = np.zeros((self.n, 0))
            self.stok_b = np.zeros(0)
            self.bahan_stok = []


def perbaiki(A, m: Masalah):
    A = np.minimum(np.clip(A, 0, None), m.ub).astype(int)
    for j in (0, 1):
        t = A[:, j].sum()
        if t > m.cap[j]:
            A[:, j] = np.floor(A[:, j] * m.cap[j] / t).astype(int)
    pcs = (A * m.isi[:, None]).sum()
    if pcs > m.pool:
        A = np.floor(A * m.pool / pcs).astype(int)
    for b in range(m.komp.shape[1]):
        butuh = (A.sum(1) * m.komp[:, b]).sum()
        if butuh > m.stok_b[b]:
            baris = m.komp[:, b] > 0
            A[baris] = np.floor(A[baris] * m.stok_b[b] / butuh).astype(int)
    return A


def fitness_pop(P, m: Masalah):
    sold = np.minimum(P[:, None], m.D[None])
    pendapatan = (sold * m.harga[None, None, :, None]).sum((2, 3)).mean(1)
    biaya = (P * m.hpp[None, :, None]).sum((1, 2))
    pcs = (P * m.isi[None, :, None]).sum((1, 2))
    butuh = np.einsum("pn,nb->pb", P.sum(2), m.komp)
    penalti = (
        np.maximum(pcs - m.pool, 0) * 1e4
        + np.maximum(P.sum(1) - m.cap[None, :], 0).sum(1) * 1e4
        + np.maximum(butuh - m.stok_b[None], 0).sum(1) * 10
    )
    return (1 + m.g) * pendapatan - biaya - penalti


def ga(m: Masalah, ukuran=110, generasi=300, p_cx=0.9, p_mut=0.06, elit=3, k_turn=3, sabar=80, seed=42):
    rng = np.random.default_rng(seed)
    n = m.n
    aktif = m.ub > 0
    P = np.stack([
        perbaiki(np.rint(m.mean * rng.uniform(0.1, 0.9) * rng.uniform(0.5, 1.5, (n, 2))).astype(int), m)
        for _ in range(ukuran)
    ])
    riw, terbaik, tanpa = [], -1e18, 0
    best = P[0].copy()
    multi_stand = len(m.active_stands) == 2

    for g in range(generasi):
        f = fitness_pop(P, m)
        i = int(f.argmax())
        riw.append((float(f.max()), float(f.mean())))
        if f.max() > terbaik + 1e-6:
            terbaik, best, tanpa = float(f.max()), P[i].copy(), 0
        else:
            tanpa += 1
        if tanpa >= sabar:
            break

        baru = [P[j].copy() for j in np.argsort(-f)[:elit]]
        while len(baru) < ukuran:
            a = P[max(rng.integers(0, ukuran, k_turn), key=lambda z: f[z])]
            b = P[max(rng.integers(0, ukuran, k_turn), key=lambda z: f[z])]
            c = np.where((rng.random(n) < 0.5)[:, None], a, b).astype(int).copy() if rng.random() < p_cx else a.copy()
            skala = 2 if g < generasi * 0.5 else 1
            c = c + ((rng.random((n, 2)) < p_mut) & aktif) * rng.integers(-skala, skala + 1, (n, 2))
            if multi_stand and rng.random() < 0.4:
                i1, s1 = rng.integers(n), rng.integers(2)
                d = min(rng.integers(1, 3), c[i1, s1])
                c[i1, s1] -= d
                c[i1, 1 - s1] += d
            if rng.random() < 0.4:
                i1, i2 = rng.integers(n), rng.integers(n)
                s1 = int(rng.integers(2)) if multi_stand else m.active_stands[0]
                if c[i1, s1] > 0:
                    c[i1, s1] -= 1
                    c[i2, s1] += 1
            baru.append(perbaiki(c, m))
        P = np.stack(baru)

    return best, np.array(riw)


def metrik(A, m: Masalah) -> Dict[str, Any]:
    sold = np.minimum(A[None], m.D)
    pend = (sold * m.harga[None, :, None]).sum((1, 2)).mean()
    biaya = (A * m.hpp[:, None]).sum()
    return {
        "laba_bersih": float(pend - biaya),
        "tingkat_layanan": float(sold.sum() / max(1, m.D.sum())),
        "pcs_dipakai": int((A * m.isi[:, None]).sum()),
        "pcs_SP": int((A[:, 0] * m.isi).sum()),
        "pcs_BatuAji": int((A[:, 1] * m.isi).sum()),
        "paket_SP": int(A[:, 0].sum()),
        "paket_BatuAji": int(A[:, 1].sum()),
    }


def jalankan_optimasi(pool_pcs=None, faktor_ramai=1.0, stand="semua", w_habis=0.35, seed=42) -> Dict[str, Any]:
    m = Masalah(
        pj,
        pr,
        kap,
        pool_pcs=pool_pcs,
        faktor_ramai=faktor_ramai,
        stand=stand,
        w_habis=w_habis,
        seed=seed,
    )
    A, riw = ga(m, seed=seed, ukuran=110, generasi=300, sabar=80)
    return {"m": m, "A": A, "metrik": metrik(A, m), "generasi_dijalankan": len(riw)}


def laporan_stok(H: Dict[str, Any]) -> pd.DataFrame:
    m, A = H["m"], H["A"]
    t = STOK.set_index("id_bahan").loc[m.bahan_stok, ["bahan", "satuan", "stok", "minimum"]].copy()
    t["dipakai"] = (A.sum(1) @ m.komp).round(0)
    t["sisa"] = t["stok"] - t["dipakai"]
    t["persen_stok_terpakai"] = np.where(t["stok"] > 0, (t["dipakai"] / t["stok"] * 100.0).round(1), 0.0)
    t["status_sisa"] = np.where(t["sisa"] < t["minimum"], "di bawah minimum -> perlu belanja", "aman")
    return t


def peringatan_bahan(H: Dict[str, Any]) -> pd.DataFrame:
    paket = pd.Series(H["A"].sum(1), index=H["m"].ids)
    r = REL[
        REL["id_bahan"].map(STATUS_BAHAN).isin(["Kritis", "Waspada"])
        & REL["id_produk"].map(paket).fillna(0).gt(0)
    ].copy()
    if r.empty:
        return pd.DataFrame(columns=["bahan", "status", "produk_dalam_rekomendasi", "total_paket"])
    r["paket"] = r["id_produk"].map(paket)
    t = r.groupby("id_bahan").agg(produk_dalam_rekomendasi=("id_produk", "nunique"), total_paket=("paket", "sum"))
    t.insert(0, "bahan", t.index.map(STOK.set_index("id_bahan")["bahan"]))
    t.insert(1, "status", t.index.map(STATUS_BAHAN))
    return t.sort_values("total_paket", ascending=False)


def tabel_alokasi(H: Dict[str, Any]) -> pd.DataFrame:
    m, A = H["m"], H["A"]
    t = pd.DataFrame({
        "id_produk": m.ids,
        "kategori": m.pr["kategori_produk"].values,
        "produk": m.pr["nama_produk"].values,
        "isi_pcs": m.isi.astype(int),
        "paket_SP": A[:, 0],
        "paket_BatuAji": A[:, 1],
    })
    t["total_paket"] = t["paket_SP"] + t["paket_BatuAji"]
    t["pcs"] = t["total_paket"] * t["isi_pcs"]
    t["label"] = t["produk"].str.replace("Dimsum ", "", regex=False) + " (" + t["isi_pcs"].astype(str) + " pcs)"
    return t.sort_values("pcs", ascending=False).reset_index(drop=True)


_CACHE_OBJ: Dict[tuple, Dict[str, Any]] = {}
CACHE_STOK_PATH = os.path.join(tempfile.gettempdir(), "dimsy_stok_alokasi_v4_mysql_cache.json")


def _db_signature() -> str:
    try:
        return f"{tanggal_stok_terbaru()}|{float(STOK['stok'].sum()):.2f}"
    except Exception:
        return ""


def _hitung_atau_ambil_cache(pool_int: int, faktor: float, stand_key: str) -> Dict[str, Any]:
    kunci = (stand_key, pool_int, round(faktor, 2))
    sig = _db_signature()

    if kunci == ("semua", 0, 1.0) and kunci not in _CACHE_OBJ and os.path.exists(CACHE_STOK_PATH):
        try:
            with open(CACHE_STOK_PATH, "r", encoding="utf-8") as f:
                cached = json.load(f)
            if cached.get("sig") == sig and isinstance(cached.get("data"), dict):
                _CACHE_OBJ[kunci] = cached["data"]
                return cached["data"]
        except Exception:
            pass

    if kunci in _CACHE_OBJ:
        return _CACHE_OBJ[kunci]

    H = jalankan_optimasi(pool_pcs=pool_int or None, faktor_ramai=faktor, stand=stand_key)
    t = tabel_alokasi(H)
    mt = H["metrik"]
    pw = peringatan_bahan(H)
    lt = laporan_stok(H)

    data = {
        "stand_target": stand_key,
        "produksi_pcs": int(H["m"].pool),
        "pcs_dipakai": int(mt["pcs_dipakai"]),
        "pcs_SP": int(mt["pcs_SP"]),
        "pcs_BatuAji": int(mt["pcs_BatuAji"]),
        "kapasitas_SP": int(round(KAP_SP)),
        "kapasitas_BatuAji": int(round(KAP_BATU_AJI)),
        "faktor_ramai": round(faktor, 2),
        "generasi_dijalankan": int(H["generasi_dijalankan"]),
        "total_paket_SP": int(t["paket_SP"].sum()),
        "total_paket_BatuAji": int(t["paket_BatuAji"].sum()),
        "total_paket": int(t["total_paket"].sum()),
        "estimasi_laba_per_hari": round(float(mt["laba_bersih"])),
        "persen_permintaan_terlayani": round(float(mt["tingkat_layanan"]) * 100.0, 1),
        "rekomendasi_semua": [
            {
                "id_produk": str(r.id_produk),
                "kategori": str(r.kategori),
                "produk": str(r.label),
                "nama_lengkap": str(r.produk),
                "isi_pcs": int(r.isi_pcs),
                "SP": int(r.paket_SP),
                "BatuAji": int(r.paket_BatuAji),
                "total_paket": int(r.total_paket),
                "pcs": int(r.pcs),
            }
            for r in t[t["total_paket"] > 0].itertuples()
        ],
        "cek_stok_bahan": [
            {
                "id_bahan": str(r.Index),
                "bahan": str(r.bahan),
                "satuan": str(r.satuan),
                "stok": int(round(float(r.stok))),
                "minimum": 0 if pd.isna(r.minimum) else int(round(float(r.minimum))),
                "dipakai": int(round(float(r.dipakai))),
                "sisa": int(round(float(r.sisa))),
                "persen_terpakai": round(float(r.persen_stok_terpakai), 1),
                "status": str(r.status_sisa),
            }
            for r in lt[(lt["status_sisa"] != "aman") | (lt["persen_stok_terpakai"] >= 30)]
            .sort_values(["status_sisa", "persen_stok_terpakai"], ascending=[False, False])
            .head(12)
            .itertuples()
        ],
        "bahan_perlu_dibeli": [
            {
                "id_bahan": str(r.Index),
                "bahan": str(r.bahan),
                "status": str(r.status),
                "produk_dalam_rekomendasi": int(r.produk_dalam_rekomendasi),
                "total_paket": int(r.total_paket),
            }
            for r in pw.itertuples()
        ],
        "tanggal_stok": tanggal_stok_terbaru(),
    }

    _CACHE_OBJ[kunci] = data
    if kunci == ("semua", 0, 1.0):
        try:
            with open(CACHE_STOK_PATH, "w", encoding="utf-8") as f:
                json.dump({"sig": sig, "data": data}, f, ensure_ascii=False)
        except Exception:
            pass
    return data


def alokasi_stand_data(
    pool_pcs=None,
    faktor_ramai=1.0,
    top: int = 12,
    stand: Optional[str] = "semua",
) -> Dict[str, Any]:
    try:
        pool = None if pool_pcs in (None, "") else float(pool_pcs)
        faktor = 1.0 if faktor_ramai in (None, "") else float(faktor_ramai)
        top_n = 12 if top in (None, "") else max(1, min(int(float(top)), 36))
    except (TypeError, ValueError, OverflowError):
        return {"status": "error", "message": "Masukan harus berupa angka: jumlah produksi (pcs) dan tingkat keramaian (0,3–3,0)."}

    if pool is not None and not (POOL_MIN <= pool <= POOL_MAX):
        return {
            "status": "error",
            "message": f"Jumlah produksi harus antara {POOL_MIN} sampai {POOL_MAX} pcs (atau kosongkan untuk standar {int(round(POOL_STANDAR))} pcs).",
        }
    if not (FAKTOR_MIN <= faktor <= FAKTOR_MAX):
        return {
            "status": "error",
            "message": "Tingkat keramaian harus antara 0,3 sampai 3,0 (contoh: 0,8 sepi, 1,0 normal, 1,5 ramai).",
        }

    stand_key = normalisasi_stand(stand)
    pool_int = int(round(pool)) if pool is not None else 0
    if pool_int == int(round(POOL_STANDAR)):
        pool_int = 0

    raw = _hitung_atau_ambil_cache(pool_int, faktor, stand_key)
    hasil = dict(raw)
    hasil["rekomendasi"] = raw["rekomendasi_semua"][:top_n]
    hasil["total_varian_dialokasikan"] = len(raw["rekomendasi_semua"])
    return {"status": "ok", "engine": "Evolutionary Optimization", "data": hasil}


def alokasi_stand_json(
    pool_pcs=None,
    faktor_ramai=1.0,
    top: int = 10,
    stand: Optional[str] = "semua",
) -> str:
    res = alokasi_stand_data(pool_pcs=pool_pcs, faktor_ramai=faktor_ramai, top=top, stand=stand)
    if res["status"] != "ok":
        return res["message"]
    d = res["data"]
    return json.dumps(
        {
            "stand_target": d["stand_target"],
            "produksi_pcs": d["produksi_pcs"],
            "pcs_dipakai": d["pcs_dipakai"],
            "faktor_ramai": d["faktor_ramai"],
            "total_paket_SP": d["total_paket_SP"],
            "total_paket_BatuAji": d["total_paket_BatuAji"],
            "estimasi_laba_per_hari": d["estimasi_laba_per_hari"],
            "persen_permintaan_terlayani": d["persen_permintaan_terlayani"],
            "rekomendasi": [
                {"produk": r["produk"], "SP": r["SP"], "BatuAji": r["BatuAji"]}
                for r in d["rekomendasi"]
            ],
            "cek_stok_bahan": d["cek_stok_bahan"],
            "bahan_perlu_dibeli": d["bahan_perlu_dibeli"],
            "tanggal_stok": d["tanggal_stok"],
        },
        ensure_ascii=False,
    )


def di_luar_cakupan_json(topik: str = "") -> str:
    return json.dumps(
        {
            "status": "di_luar_cakupan",
            "topik": str(topik or "")[:100],
            "pesan": (
                "Maaf, permintaan tersebut di luar cakupan layanan stok dan alokasi cabang Dapoyumya. "
                "Saat ini Dapoyumya hanya memiliki 2 cabang resmi (Stand SP dan Stand Batu Aji), "
                "dan bagian ini khusus menangani pengecekan stok bahan baku, dampak bahan yang menipis, "
                "serta pembagian alokasi produksi (50 sampai 3.000 pcs) ke Stand SP dan Batu Aji."
            ),
        },
        ensure_ascii=False,
    )