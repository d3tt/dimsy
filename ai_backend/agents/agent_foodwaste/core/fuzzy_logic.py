"""
Agent Food Waste — Modul Inti 1: Fuzzy Logic Engine (Sugeno)
Fungsi keanggotaan trapesium, himpunan persentil, inferensi Sugeno (0–100),
penilaian tingkat keparahan kerugian, serta penilaian risiko bahan baku dan produk.
"""
from __future__ import annotations

from typing import Callable, Dict, Iterable, List, Tuple

import pandas as pd


def trap(x: float, a: float, b: float, c: float, d: float) -> float:
    """Fungsi keanggotaan trapesium (segitiga bila b == c)."""
    if b <= x <= c:
        return 1.0
    if x < b:
        return 0.0 if x <= a else (x - a) / (b - a)
    return 0.0 if x >= d else (d - x) / (d - c)


def levels(values: Iterable[float]) -> Dict[str, Callable[[float], float]]:
    """Membentuk 3 himpunan fuzzy (rendah/sedang/tinggi) dari persentil data."""
    s = pd.Series(list(values)).astype(float)
    lo, p25, p50, p75, hi = (
        float(s.min()),
        float(s.quantile(0.25)),
        float(s.quantile(0.50)),
        float(s.quantile(0.75)),
        float(s.max()),
    )
    return {
        "rendah": lambda x: trap(x, lo - 1, lo - 1, p25, p50),
        "sedang": lambda x: trap(x, p25, p50, p50, p75),
        "tinggi": lambda x: trap(x, p50, p75, hi + 1, hi + 1),
    }


def sugeno(rules: List[Tuple[float, float]]) -> float:
    """Defuzzifikasi Sugeno: [(kekuatan_aturan, nilai_output)] -> skor 0–100."""
    w = sum(r[0] for r in rules)
    return sum(r[0] * r[1] for r in rules) / w if w else 0.0


def label_risiko(
    score: float,
    cuts: Tuple[float, float] = (35.0, 65.0),
    names: Tuple[str, str, str] = ("Rendah", "Sedang", "Tinggi"),
) -> str:
    return names[0] if score < cuts[0] else names[1] if score < cuts[1] else names[2]


def hitung_severity_fuzzy(loss: float, skala_hpp: float) -> dict:
    """Menilai tingkat keparahan kerugian (Kecil/Sedang/Besar) relatif terhadap median HPP paket."""
    s = max(1.0, float(skala_hpp))
    r = max(0.0, float(loss)) / s
    mu = {
        "Kecil": trap(r, 0.0, 0.0, 0.5, 1.5),
        "Sedang": trap(r, 0.5, 1.5, 3.0, 6.0),
        "Besar": trap(r, 3.0, 6.0, 1e9, 1e9 + 1.0),
    }
    score = sugeno([(mu["Kecil"], 15.0), (mu["Sedang"], 50.0), (mu["Besar"], 90.0)])
    top = max(mu, key=mu.get)
    return {
        "label": top,
        "derajat": round(float(mu[top]), 2),
        "skor": round(float(score), 1),
        "rasio_hpp": round(r, 2),
        "keanggotaan": {k: round(float(v), 2) for k, v in mu.items()},
    }


def hitung_risiko_bahan_fuzzy(df_bahan_agg: pd.DataFrame) -> pd.DataFrame:
    """
    Menghitung skor risiko food waste per bahan baku berdasarkan:
    - share (% porsi biaya bahan terhadap total biaya bahan aktual)
    - breadth (% luas pemakaian bahan di seluruh 36 varian menu)
    """
    g = df_bahan_agg.copy()
    sh = {
        "rendah": lambda x: trap(x, 0, 0, 1, 3),
        "sedang": lambda x: trap(x, 1, 5, 5, 12),
        "tinggi": lambda x: trap(x, 5, 15, 100, 101),
    }
    br = levels(g["breadth"])
    rules_b = {
        ("tinggi", "tinggi"): 95.0,
        ("tinggi", "sedang"): 92.0,
        ("tinggi", "rendah"): 90.0,
        ("sedang", "tinggi"): 70.0,
        ("sedang", "sedang"): 55.0,
        ("sedang", "rendah"): 45.0,
        ("rendah", "tinggi"): 35.0,
        ("rendah", "sedang"): 25.0,
        ("rendah", "rendah"): 15.0,
    }
    g["risk"] = [
        sugeno([(min(sh[a](float(r.share)), br[b](float(r.breadth))), z) for (a, b), z in rules_b.items()])
        for r in g.itertuples()
    ]
    g["risk_r"] = g["risk"].round(0)
    return g.sort_values(["risk_r", "spend"], ascending=False)


def hitung_risiko_produk_fuzzy(df_hpp: pd.DataFrame) -> pd.DataFrame:
    """
    Menghitung skor risiko food waste per varian menu berdasarkan:
    - total_hpp_aktual (biaya produksi per paket)
    - terjual_total (kecepatan perputaran penjualan Agustus–September)
    """
    h = df_hpp.copy()
    hp = levels(h["total_hpp_aktual"])
    vo = levels(h["terjual_total"])
    rules_p = {
        ("tinggi", "rendah"): 95.0,
        ("tinggi", "sedang"): 75.0,
        ("tinggi", "tinggi"): 65.0,
        ("sedang", "rendah"): 65.0,
        ("sedang", "sedang"): 45.0,
        ("sedang", "tinggi"): 40.0,
        ("rendah", "rendah"): 35.0,
        ("rendah", "sedang"): 20.0,
        ("rendah", "tinggi"): 15.0,
    }
    h["risk"] = [
        sugeno([(min(hp[a](float(r.total_hpp_aktual)), vo[b](float(r.terjual_total))), z) for (a, b), z in rules_p.items()])
        for r in h.itertuples()
    ]
    h["risk_r"] = h["risk"].round(0)
    return h.sort_values(["risk_r", "total_hpp_aktual"], ascending=False)