"""
Dimsy - Agent 4: Stock & Allocation Agent (Core Logic - Lionel v2)
Algoritma: Rule-based Status Stok + DFS (Dampak Bahan) + Evolutionary Optimization (Alokasi Stand).
"""
import json
import os
import tempfile
from collections import defaultdict

import numpy as np
import pandas as pd

from ai_backend.data_loader import (
    cari_file_data,
    muat_data_produk,
    muat_hpp_produk,
    muat_komposisi_produk,
    muat_penjualan_produk,
    muat_stok_gudang,
    muat_stok_kapasitas,
)

STAND = ["SP", "Batu Aji"]
POOL_MIN, POOL_MAX, FAKTOR_MIN, FAKTOR_MAX = 50, 3000, 0.3, 3.0


def muat_data(path=None):
    try:
        pj = muat_penjualan_produk().copy()
        pr = muat_data_produk().copy()
        hp = muat_hpp_produk()[["id_produk", "total_hpp_aktual"]].copy()
        kap_df = muat_stok_kapasitas().copy()
    except Exception:
        excel_path = path or cari_file_data("stok_gudang_dummy")
        pj = pd.read_excel(excel_path, "fix_data_penjualan_produk")
        pr = pd.read_excel(excel_path, "fix_data_produk")
        hp = pd.read_excel(excel_path, "hpp_produk_aktual")[["id_produk", "total_hpp_aktual"]]
        kap_df = pd.read_excel(excel_path, "stok_kapasitas_dummy")

    pj["tempat"] = pj["tempat_penjualan"].astype(str).str.strip()
    pj["tanggal"] = pd.to_datetime(pj["tanggal_penjualan"]).dt.normalize()
    pj = pj[pj["tanggal"].dt.month != 10].copy()

    pr = pr.merge(hp, on="id_produk", how="left")
    pr["hpp"] = pr["total_hpp_aktual"].astype(float)

    kap = kap_df.set_index("nama_parameter")["nilai_parameter"]
    return pj, pr, kap


def muat_stok(path=None):
    try:
        sg = muat_stok_gudang().copy()
    except Exception:
        excel_path = path or cari_file_data("stok_gudang_dummy")
        sg = pd.read_excel(excel_path, "stok_gudang_dummy")

    sg = sg.rename(
        columns={
            "nama_bahan_baku": "bahan",
            "stok_aktual": "stok",
            "stok_minimum": "minimum",
            "status_stok": "status_sheet",
            "update_terakhir": "update",
        }
    )
    sg["stok"] = pd.to_numeric(sg["stok"], errors="coerce").fillna(0.0)
    sg["minimum"] = pd.to_numeric(sg["minimum"], errors="coerce").replace(0, np.nan)
    sg["update"] = pd.to_datetime(sg["update"])
    sg["rasio"] = (sg.stok / sg.minimum).fillna(0.0)
    sg["status"] = np.select([sg.rasio < 1, sg.rasio < 1.5], ["Kritis", "Waspada"], "Aman")
    return sg.reset_index(drop=True)


def muat_komposisi(path=None, pr=None):
    try:
        k = muat_komposisi_produk().copy()
    except Exception:
        excel_path = path or cari_file_data("komposisi_produk")
        k = pd.read_excel(excel_path, "komposisi_produk")

    k["jumlah_pemakaian"] = pd.to_numeric(k.jumlah_pemakaian, errors="coerce")
    komp = k.pivot_table(
        index="id_produk", columns="id_bahan", values="jumlah_pemakaian", aggfunc="sum", fill_value=0
    )
    rel = (
        k[["id_produk", "id_bahan"]]
        .drop_duplicates()
        .merge(pr[["id_produk", "kategori_produk", "nama_produk", "isi_produk"]], on="id_produk")
    )
    return komp, rel, k.drop_duplicates("id_bahan").set_index("id_bahan").satuan_pemakaian


pj, pr, kap = muat_data()
STOK = muat_stok()
KOMP_BAHAN, REL, SATUAN_PAKAI = muat_komposisi(pr=pr)
STOK_BAHAN = STOK.set_index("id_bahan").stok.reindex(KOMP_BAHAN.columns)

STATUS_BAHAN = STOK.set_index("id_bahan").status.to_dict()
KAT_BAHAN = STOK.set_index("id_bahan").kategori.to_dict()
NAMA_BAHAN = STOK.set_index("id_bahan").bahan.to_dict()


def bangun_pohon(rel):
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


def dfs(pohon, awal, tahan=None):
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


def matriks_hari(pj_df, ids, stand):
    d = pj_df[pj_df.tempat == stand]
    m = d.pivot_table(index="tanggal", columns="id_produk", values="jumlah_terjual", aggfunc="sum", fill_value=0)
    return m.reindex(columns=ids, fill_value=0).values.astype(float)


def skenario(pj_df, ids, stand, faktor, S, rng):
    mw = matriks_hari(pj_df, ids, stand)
    return np.rint(mw[rng.integers(0, len(mw), S)] * faktor).astype(int)


POOL_STANDAR = float(kap["estimasi_produksi_dapur_weekday"])


class Masalah:
    def __init__(s, pj_df, pr_df, kap_df, pool_pcs=None, faktor_ramai=1.0, S=250, seed=0, w_habis=0.35, pakai_stok=True):
        s.pr = pr_df.reset_index(drop=True)
        s.ids = list(s.pr.id_produk)
        s.n = len(s.ids)
        s.harga = s.pr.harga_produk.values.astype(float)
        s.hpp = s.pr.hpp.values.astype(float)
        s.isi = s.pr.isi_produk.values.astype(float)
        s.g = w_habis
        s.faktor = faktor_ramai
        rng = np.random.default_rng(seed)
        s.D = np.stack([skenario(pj_df, s.ids, st, faktor_ramai, S, rng) for st in STAND], axis=2)
        s.ub = s.D.max(0)
        s.mean = s.D.mean(0)
        s.cap = np.array([kap_df["kapasitas_maks_stand_sp"], kap_df["kapasitas_maks_stand_batu_aji"]], float)
        s.pool = float(pool_pcs if pool_pcs else POOL_STANDAR)
        if pakai_stok:
            s.komp = KOMP_BAHAN.reindex(s.ids).fillna(0).values
            s.stok_b = STOK_BAHAN.values.astype(float)
            s.bahan_stok = list(KOMP_BAHAN.columns)
        else:
            s.komp = np.zeros((s.n, 0))
            s.stok_b = np.zeros(0)
            s.bahan_stok = []


def perbaiki(A, m):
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


def fitness_pop(P, m):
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


def ga(m, ukuran=150, generasi=500, p_cx=0.9, p_mut=0.06, elit=3, k_turn=3, sabar=120, seed=42):
    rng = np.random.default_rng(seed)
    n = m.n
    aktif = m.ub > 0
    P = np.stack(
        [
            perbaiki(np.rint(m.mean * rng.uniform(0.1, 0.9) * rng.uniform(0.5, 1.5, (n, 2))).astype(int), m)
            for _ in range(ukuran)
        ]
    )
    riw, terbaik, tanpa = [], -1e18, 0
    best = P[0].copy()
    for g in range(generasi):
        f = fitness_pop(P, m)
        i = int(f.argmax())
        riw.append((f.max(), f.mean()))
        if f.max() > terbaik + 1e-6:
            terbaik, best, tanpa = f.max(), P[i].copy(), 0
        else:
            tanpa += 1
        if tanpa >= sabar:
            break
        baru = [P[j].copy() for j in np.argsort(-f)[:elit]]
        while len(baru) < ukuran:
            a = P[max(rng.integers(0, ukuran, k_turn), key=lambda z: f[z])]
            b = P[max(rng.integers(0, ukuran, k_turn), key=lambda z: f[z])]
            if rng.random() < p_cx:
                c = np.where((rng.random(n) < 0.5)[:, None], a, b)
            else:
                c = a.copy()
            c = c.astype(int).copy()
            skala = 2 if g < generasi * 0.5 else 1
            c = c + ((rng.random((n, 2)) < p_mut) & aktif) * rng.integers(-skala, skala + 1, (n, 2))
            if rng.random() < 0.4:
                i1, s1 = rng.integers(n), rng.integers(2)
                d = min(rng.integers(1, 3), c[i1, s1])
                c[i1, s1] -= d
                c[i1, 1 - s1] += d
            if rng.random() < 0.4:
                i1, i2, s1 = rng.integers(n), rng.integers(n), rng.integers(2)
                if c[i1, s1] > 0:
                    c[i1, s1] -= 1
                    c[i2, s1] += 1
            baru.append(perbaiki(c, m))
        P = np.stack(baru)
    return best, np.array(riw)


def metrik(A, m):
    sold = np.minimum(A[None], m.D)
    pend = (sold * m.harga[None, :, None]).sum((1, 2)).mean()
    biaya = (A * m.hpp[:, None]).sum()
    return dict(
        laba_bersih=pend - biaya,
        tingkat_layanan=sold.sum() / m.D.sum(),
        pcs_dipakai=(A * m.isi[:, None]).sum(),
        paket_SP=int(A[:, 0].sum()),
        paket_BatuAji=int(A[:, 1].sum()),
    )


def jalankan_optimasi(pool_pcs=None, faktor_ramai=1.0, w_habis=0.35, seed=42):
    m = Masalah(pj, pr, kap, pool_pcs=pool_pcs, faktor_ramai=faktor_ramai, w_habis=w_habis, seed=seed)
    A, _ = ga(m, seed=seed, ukuran=110, generasi=300, sabar=80)
    return dict(m=m, A=A, metrik=metrik(A, m))


def laporan_stok(H):
    m, A = H["m"], H["A"]
    t = STOK.set_index("id_bahan").loc[m.bahan_stok, ["bahan", "satuan", "stok", "minimum"]].copy()
    t["dipakai"] = (A.sum(1) @ m.komp).round(0)
    t["sisa"] = t.stok - t.dipakai
    t["persen_stok_terpakai"] = (t.dipakai / t.stok * 100).round(1)
    t["status_sisa"] = np.where(t.sisa < t.minimum, "di bawah minimum -> perlu belanja", "aman")
    return t


def peringatan_bahan(H):
    paket = pd.Series(H["A"].sum(1), index=H["m"].ids)
    r = REL[REL.id_bahan.map(STATUS_BAHAN).isin(["Kritis", "Waspada"]) & REL.id_produk.map(paket).fillna(0).gt(0)].copy()
    r["paket"] = r.id_produk.map(paket)
    t = r.groupby("id_bahan").agg(produk_dalam_rekomendasi=("id_produk", "nunique"), total_paket=("paket", "sum"))
    t.insert(0, "bahan", t.index.map(STOK.set_index("id_bahan").bahan))
    t.insert(1, "status", t.index.map(STATUS_BAHAN))
    return t.sort_values("total_paket", ascending=False)


def tabel_alokasi(H):
    m, A = H["m"], H["A"]
    t = pd.DataFrame(
        {
            "id_produk": m.ids,
            "produk": m.pr.nama_produk.values,
            "isi_pcs": m.isi.astype(int),
            "paket_SP": A[:, 0],
            "paket_BatuAji": A[:, 1],
        }
    )
    t["total_paket"] = t.paket_SP + t.paket_BatuAji
    t["pcs"] = t.total_paket * t.isi_pcs
    t["label"] = t.produk.str.replace("Dimsum ", "", regex=False) + " (" + t.isi_pcs.astype(str) + " pcs)"
    return t.sort_values("pcs", ascending=False).reset_index(drop=True)


_CACHE = {}
CACHE_STOK_PATH = os.path.join(tempfile.gettempdir(), "dimsy_stok_alokasi_v2_mysql_cache.json")


def _db_signature():
    try:
        max_upd = str(STOK["update"].max())
        total_stok = float(STOK["stok"].sum())
        return f"{max_upd}|{total_stok:.2f}"
    except Exception:
        return ""


def alokasi_stand_json(pool_pcs=None, faktor_ramai=1.0, top=10):
    try:
        pool = None if pool_pcs in (None, "") else float(pool_pcs)
        faktor = 1.0 if faktor_ramai in (None, "") else float(faktor_ramai)
        top = 10 if top in (None, "") else max(1, min(int(float(top)), 30))
    except (TypeError, ValueError, OverflowError):
        return "Masukan harus berupa angka: jumlah produksi (pcs) dan tingkat keramaian (0,3-3,0)."

    if pool is not None and not (POOL_MIN <= pool <= POOL_MAX):
        return f"Jumlah produksi tidak masuk akal (isi antara {POOL_MIN} sampai {POOL_MAX} pcs, atau kosongkan untuk kapasitas dapur standar 461 pcs)."
    if not (FAKTOR_MIN <= faktor <= FAKTOR_MAX):
        return "Tingkat keramaian tidak masuk akal (isi antara 0,3 sampai 3,0; contoh: 1,0 normal, 1,5 ramai)."

    pool_int = int(pool) if pool is not None else 0
    if pool_int == int(round(POOL_STANDAR)):
        pool_int = 0

    kunci = (pool_int, round(faktor, 2))
    sig = _db_signature()
    if kunci == (0, 1.0) and kunci not in _CACHE and os.path.exists(CACHE_STOK_PATH):
        try:
            with open(CACHE_STOK_PATH, "r", encoding="utf-8") as f:
                cached = json.load(f)
            if cached.get("sig") == sig and isinstance(cached.get("payload"), str):
                _CACHE[kunci] = cached["payload"]
                return cached["payload"]
        except Exception:
            pass

    if kunci in _CACHE:
        return _CACHE[kunci]

    H = jalankan_optimasi(pool_pcs=pool_int or None, faktor_ramai=faktor)
    t = tabel_alokasi(H)
    mt = H["metrik"]
    pw = peringatan_bahan(H)
    lt = laporan_stok(H)

    payload = json.dumps(
        dict(
            produksi_pcs=int(H["m"].pool),
            pcs_dipakai=int(mt["pcs_dipakai"]),
            faktor_ramai=faktor,
            total_paket_SP=int(t.paket_SP.sum()),
            total_paket_BatuAji=int(t.paket_BatuAji.sum()),
            estimasi_laba_per_hari=round(float(mt["laba_bersih"])),
            persen_permintaan_terlayani=round(float(mt["tingkat_layanan"]) * 100, 1),
            rekomendasi=[
                dict(produk=r.label, SP=int(r.paket_SP), BatuAji=int(r.paket_BatuAji))
                for r in t[t.total_paket > 0].head(top).itertuples()
            ],
            cek_stok_bahan=[
                dict(
                    bahan=r.bahan,
                    satuan=r.satuan,
                    stok=int(r.stok),
                    minimum=int(r.minimum),
                    dipakai=int(r.dipakai),
                    sisa=int(r.sisa),
                    status=r.status_sisa,
                )
                for r in lt[(lt.status_sisa != "aman") | (lt.persen_stok_terpakai >= 30)]
                .sort_values("persen_stok_terpakai", ascending=False)
                .head(10)
                .itertuples()
            ],
            bahan_perlu_dibeli=[
                dict(bahan=r.bahan, status=r.status, produk_dalam_rekomendasi=int(r.produk_dalam_rekomendasi))
                for r in pw.itertuples()
            ],
            tanggal_stok=str(STOK["update"].max().date()),
        ),
        ensure_ascii=False,
    )
    _CACHE[kunci] = payload
    if kunci == (0, 1.0):
        try:
            with open(CACHE_STOK_PATH, "w", encoding="utf-8") as f:
                json.dump({"sig": sig, "payload": payload}, f, ensure_ascii=False)
        except Exception:
            pass
    return payload


def status_stok_json(hanya_bermasalah=True):
    t = STOK[STOK.status != "Aman"] if hanya_bermasalah else STOK
    return json.dumps(
        dict(
            tanggal_stok=str(STOK["update"].max().date()),
            jumlah_bahan=len(STOK),
            bahan=[
                dict(bahan=r.bahan, stok=int(r.stok), minimum=int(r.minimum), satuan=r.satuan, status=r.status)
                for r in t.sort_values("rasio").itertuples()
            ],
        ),
        ensure_ascii=False,
    )


def dampak_bahan_json(nama_bahan):
    nama = str(nama_bahan or "").strip()
    if len(nama) < 3:
        return "Sebutkan nama bahannya (minimal 3 huruf), misalnya Box Packaging Size M atau Saus Keju Special."
    cocok = [b for b, n in NAMA_BAHAN.items() if nama.lower() in n.lower()]
    if not cocok:
        return f"Bahan '{nama}' tidak ditemukan di data stok gudang Dapoyumya."
    hasil = []
    for b in cocok[:3]:
        menu = defaultdict(list)
        for n, _ in dfs(POHON, "BHN:" + b):
            if n.startswith("VAR:"):
                pid = n.split("|", 1)[1]
                r = REL[(REL.id_bahan == b) & (REL.id_produk == pid)].iloc[0]
                menu[f"{r.kategori_produk} · {r.nama_produk}"].append(f"{int(r.isi_produk)} pcs")
        hasil.append(
            dict(
                bahan=NAMA_BAHAN[b],
                status=STATUS_BAHAN[b],
                jumlah_varian_terdampak=sum(len(v) for v in menu.values()),
                dari_total_varian=len(pr),
                menu_terdampak=dict(menu),
            )
        )
    return json.dumps(dict(hasil=hasil), ensure_ascii=False)


def di_luar_cakupan_json(topik=""):
    return json.dumps(
        dict(
            status="di_luar_cakupan",
            topik=str(topik or "")[:100],
            pesan=(
                "Maaf, permintaan tersebut di luar cakupan layanan stok dan alokasi cabang Dapoyumya. "
                "Saat ini Dapoyumya hanya memiliki 2 cabang resmi (Stand SP dan Stand Batu Aji), "
                "dan bagian ini khusus menangani pengecekan stok bahan baku, dampak bahan yang menipis, "
                "serta pembagian alokasi produksi (50 sampai 3.000 pcs) ke Stand SP dan Batu Aji."
            ),
        ),
        ensure_ascii=False,
    )