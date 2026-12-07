"""
Agent Sales (Detra Prima Hendri) — Modul Inti 2: ANN (Sales Intelligence)
Algoritma: Multi-Layer Perceptron (MLP) ensemble yang dilatih dari grid hasil BFS
untuk memprediksi permintaan paket per produk dan estimasi omzet harian tiap cabang.
"""
from __future__ import annotations

from typing import Optional

import numpy as np
import pandas as pd

from ai_backend.agents.agent_sales.core.sales_bfs import bangun_graf, bfs


class MLP:
    """Jaringan saraf tiruan sederhana: input -> 1 lapis tersembunyi (tanh) -> output."""

    def __init__(self, n_in: int, n_h: int = 8, lr: float = 0.2, epoch: int = 800, l2: float = 1e-3, seed: int = 0):
        r = np.random.RandomState(seed)
        self.W1 = r.randn(n_in, n_h) * np.sqrt(1 / n_in)
        self.b1 = np.zeros(n_h)
        self.W2 = r.randn(n_h, 1) * np.sqrt(1 / n_h)
        self.b2 = np.zeros(1)
        self.lr, self.epoch, self.l2 = lr, epoch, l2

    def _maju(self, X: np.ndarray) -> np.ndarray:
        self.H = np.tanh(X @ self.W1 + self.b1)
        return (self.H @ self.W2 + self.b2).ravel()

    def fit(self, X: np.ndarray, y: np.ndarray) -> "MLP":
        n = len(y)
        for _ in range(self.epoch):
            e = (self._maju(X) - y)[:, None] / n
            gW2 = self.H.T @ e + self.l2 * self.W2
            gb2 = e.sum(0)
            dH = (e @ self.W2.T) * (1 - self.H ** 2)
            gW1 = X.T @ dH + self.l2 * self.W1
            gb1 = dH.sum(0)
            self.W2 -= self.lr * gW2
            self.b2 -= self.lr * gb2
            self.W1 -= self.lr * gW1
            self.b1 -= self.lr * gb1
        return self

    def predict(self, X: np.ndarray) -> np.ndarray:
        return self._maju(X)


def grid_dari_bfs(df: pd.DataFrame, graf: Optional[dict] = None) -> pd.DataFrame:
    """BFS 3 level dari tiap LOK:<tempat> untuk menyusun tabel latih harian × produk."""
    graf = graf if graf is not None else bangun_graf(df)
    baris = []
    for t in sorted(df.tempat.unique()):
        level, _ = bfs(graf, f"LOK:{t}", 3)
        hari = sorted(n[4:] for n, lv in level.items() if n.startswith("TGL:") and lv == 2)
        prod = sorted(n[4:] for n, lv in level.items() if n.startswith("PRD:") and lv == 2)
        agg = df[df.tempat == t].groupby([df.tanggal.astype(str), "produk"]).jumlah.sum()
        for h in hari:
            for p in prod:
                baris.append((t, h, p, float(agg.get((h, p), 0.0))))
    g = pd.DataFrame(baris, columns=["tempat", "tanggal", "produk", "jumlah"])
    g["tanggal"] = pd.to_datetime(g.tanggal)
    g["akhir"] = (g.tanggal.dt.dayofweek >= 5).astype(float)
    return g


class ModelPermintaan:
    """Ensemble beberapa MLP dengan seed berbeda untuk kestabilan prediksi permintaan harian."""

    def __init__(self, n_seed: int = 5, n_h: int = 8, epoch: int = 800):
        self.n_seed, self.n_h, self.epoch = n_seed, n_h, epoch
        self.tempat: list[str] = []
        self.produk: list[str] = []
        self.nets: list[MLP] = []

    def _fitur(self, r: pd.DataFrame) -> np.ndarray:
        nt, npd = len(self.tempat), len(self.produk)
        X = np.zeros((len(r), nt + npd + 1 + nt))
        for i, (t, p, a) in enumerate(zip(r.tempat, r.produk, r.akhir)):
            ti = self.tempat.index(t)
            X[i, ti] = 1
            X[i, nt + self.produk.index(p)] = 1
            X[i, nt + npd] = a
            X[i, nt + npd + 1 + ti] = a
        return X

    def fit(self, g: pd.DataFrame) -> "ModelPermintaan":
        self.tempat = sorted(g.tempat.unique())
        self.produk = sorted(g.produk.unique())
        X, y = self._fitur(g), np.log1p(g.jumlah.values)
        self.nets = [MLP(X.shape[1], self.n_h, epoch=self.epoch, seed=s).fit(X, y) for s in range(self.n_seed)]
        return self

    def predict(self, r: pd.DataFrame) -> np.ndarray:
        X = self._fitur(r)
        return np.clip(np.mean([np.expm1(n.predict(X)) for n in self.nets], axis=0), 0, None)


def evaluasi_ann(df: pd.DataFrame, graf: Optional[dict] = None, porsi_latih: float = 0.7) -> dict:
    """Uji temporal: 70% hari awal tiap cabang untuk latih, 30% hari akhir untuk uji."""
    g = grid_dari_bfs(df, graf)
    latih, uji = [], []
    for _, gt in g.groupby("tempat"):
        hari = sorted(gt.tanggal.unique())
        batas = hari[int(len(hari) * porsi_latih)]
        latih.append(gt[gt.tanggal < batas])
        uji.append(gt[gt.tanggal >= batas])
    latih_df, uji_df = pd.concat(latih), pd.concat(uji)
    p_ann = ModelPermintaan().fit(latih_df).predict(uji_df)
    r1 = latih_df.groupby(["tempat", "produk", "akhir"]).jumlah.mean()
    r2 = latih_df.groupby(["tempat", "produk"]).jumlah.mean()
    p_base = np.array([r1.get((a, b, c), r2.get((a, b), 0.0)) for a, b, c in zip(uji_df.tempat, uji_df.produk, uji_df.akhir)])
    y = uji_df.jumlah.values
    return {
        "MAE_ANN": float(np.abs(p_ann - y).mean()),
        "MAE_rata2_historis": float(np.abs(p_base - y).mean()),
        "MAE_tebak_nol": float(np.abs(y).mean()),
        "n_uji": int(len(uji_df)),
        "n_latih": int(len(latih_df)),
    }


def ramal_permintaan(model: ModelPermintaan, df: pd.DataFrame, tempat: str, tanggal, top: int = 5) -> dict:
    """Memprediksi permintaan paket per menu dan estimasi omzet untuk satu hari jual di cabang."""
    if tempat not in model.tempat:
        raise KeyError(f"Tempat '{tempat}' tidak ada. Pilihan: {model.tempat}")
    tgl = pd.to_datetime(tanggal)
    akhir = float(tgl.dayofweek >= 5)
    r = pd.DataFrame({"tempat": tempat, "produk": model.produk, "akhir": akhir, "tanggal": tgl})
    r["paket"] = model.predict(r)
    harga = df[df.tempat == tempat].groupby("produk").harga.median()
    r["omzet"] = r.paket * r.produk.map(harga).fillna(df.harga.median())
    r = r.sort_values("paket", ascending=False)

    top_df = r.head(top)
    return {
        "tempat": tempat,
        "tanggal": str(tgl.date()),
        "jenis_hari": "akhir pekan" if akhir else "hari kerja",
        "total_paket": float(r.paket.sum()),
        "omzet": float(r.omzet.sum()),
        "top": [(p, float(v)) for p, v in zip(top_df.produk, top_df.paket)],
        "top_detail": [
            {"produk": p, "paket": round(float(v), 1), "omzet": round(float(o))}
            for p, v, o in zip(top_df.produk, top_df.paket, top_df.omzet)
        ],
    }