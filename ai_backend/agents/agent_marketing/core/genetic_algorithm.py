"""
Agent Marketing — Modul Inti 1: Genetic Algorithm Product Bundling
Menggabungkan aturan batasan (constraints), evaluasi fitness (70% profit + 30% popularitas),
algoritma genetika (Top 5 paket beragam), dan pencarian kombinasi berfilter.
"""
from __future__ import annotations

import random
from itertools import combinations
from typing import Any, Dict, List, Optional

import pandas as pd

# =====================================================================
# 1. ATURAN DASAR & KONFIGURASI GENETIC ALGORITHM
# =====================================================================
MIN_PRODUCTS_PER_BUNDLE = 2
MAX_PRODUCTS_PER_BUNDLE = 3
MIN_PROFIT = 5000.0
MAX_FAMILY_PRODUCTS = 1
TOP_RECOMMENDATIONS = 5
DISCOUNT_RATE = 0.0
PROFIT_WEIGHT = 0.70
POPULARITY_WEIGHT = 0.30
MAX_SHARED_PRODUCTS = 1

POPULATION_SIZE = 100
GENERATIONS = 100
MUTATION_RATE = 0.10
RANDOM_SEED = 42


# =====================================================================
# 2. EVALUASI FITNESS BUNDLING BERDASARKAN HPP AKTUAL
# =====================================================================
def evaluate_bundle(products: pd.DataFrame, selected_indices) -> Optional[Dict[str, Any]]:
    if len(selected_indices) != len(set(selected_indices)):
        return None
    if not MIN_PRODUCTS_PER_BUNDLE <= len(selected_indices) <= MAX_PRODUCTS_PER_BUNDLE:
        return None

    bundle = products.iloc[list(selected_indices)].copy()
    required = {"nama_produk", "kategori", "harga_jual", "hpp", "total_terjual"}
    if required - set(bundle.columns):
        raise ValueError(f"Kolom dataset GA tidak lengkap: {sorted(required - set(bundle.columns))}")

    for col in ("harga_jual", "hpp", "total_terjual"):
        bundle[col] = pd.to_numeric(bundle[col], errors="coerce")
    if bundle[["harga_jual", "hpp", "total_terjual"]].isna().any().any():
        return None
    if (bundle["harga_jual"] <= 0).any() or (bundle["hpp"] < 0).any():
        return None

    family_count = int(bundle["kategori"].astype(str).str.strip().eq("Family Series").sum())
    if family_count > MAX_FAMILY_PRODUCTS:
        return None

    normal_price = float(bundle["harga_jual"].sum())
    total_hpp = float(bundle["hpp"].sum())
    popularity = float(bundle["total_terjual"].clip(lower=0).sum())
    profit = normal_price - total_hpp
    if profit < MIN_PROFIT:
        return None

    all_profit = (
        pd.to_numeric(products["harga_jual"], errors="coerce")
        - pd.to_numeric(products["hpp"], errors="coerce")
    ).clip(lower=0)
    all_pop = pd.to_numeric(products["total_terjual"], errors="coerce").clip(lower=0)
    max_profit = float(all_profit.nlargest(MAX_PRODUCTS_PER_BUNDLE).sum())
    max_pop = float(all_pop.nlargest(MAX_PRODUCTS_PER_BUNDLE).sum())

    profit_score = min(max(profit / max_profit if max_profit else 0.0, 0.0), 1.0)
    popularity_score = min(max(popularity / max_pop if max_pop else 0.0, 0.0), 1.0)
    fitness = 100.0 * (PROFIT_WEIGHT * profit_score + POPULARITY_WEIGHT * popularity_score)

    return {
        "id_produk": bundle.get("id_produk", pd.Series(dtype=str)).astype(str).tolist(),
        "produk": bundle["nama_produk"].astype(str).tolist(),
        "kategori": bundle["kategori"].astype(str).tolist(),
        "jumlah_produk": int(len(bundle)),
        "jumlah_family": family_count,
        "total_harga_normal": normal_price,
        "total_hpp": total_hpp,
        "harga_bundling": normal_price,
        "estimasi_laba": profit,
        "total_popularitas": popularity,
        "profit_score": float(profit_score),
        "popularity_score": float(popularity_score),
        "fitness": float(fitness),
        "margin_normal": profit / normal_price if normal_price else 0.0,
    }


# =====================================================================
# 3. OPERATOR GENETIC ALGORITHM (SELECTION, CROSSOVER, MUTATION)
# =====================================================================
def _create_individual(total_products: int, rng: random.Random) -> list[int]:
    jumlah = rng.randint(MIN_PRODUCTS_PER_BUNDLE, MAX_PRODUCTS_PER_BUNDLE)
    return rng.sample(range(total_products), jumlah)


def _selection(population: list[list[int]], fitness_fn, rng: random.Random) -> list[int]:
    candidates = rng.sample(population, min(3, len(population)))
    return max(candidates, key=fitness_fn)


def _crossover(parent1: list[int], parent2: list[int], total_products: int, rng: random.Random) -> list[int]:
    combined = list(set(parent1 + parent2))
    rng.shuffle(combined)
    jumlah = rng.randint(MIN_PRODUCTS_PER_BUNDLE, MAX_PRODUCTS_PER_BUNDLE)
    if len(combined) < jumlah:
        available = list(set(range(total_products)) - set(combined))
        combined.extend(rng.sample(available, min(jumlah - len(combined), len(available))))
    return combined[:jumlah]


def _mutation(individual: list[int], total_products: int, rng: random.Random) -> list[int]:
    child = individual.copy()
    if rng.random() < MUTATION_RATE:
        available = list(set(range(total_products)) - set(child))
        if available:
            if len(child) < MAX_PRODUCTS_PER_BUNDLE and rng.random() < 0.5:
                child.append(rng.choice(available))
            elif len(child) > MIN_PRODUCTS_PER_BUNDLE:
                child.pop(rng.randrange(len(child)))
            else:
                child[rng.randrange(len(child))] = rng.choice(available)
    return child


def _select_diverse_recommendations(
    products: pd.DataFrame,
    candidate_pool: Dict[tuple, Dict[str, Any]],
    top_n: int = TOP_RECOMMENDATIONS,
) -> List[Dict[str, Any]]:
    sorted_candidates = sorted(
        candidate_pool.items(),
        key=lambda item: item[1]["fitness"],
        reverse=True,
    )
    selected = []
    for indices, result in sorted_candidates:
        if len(selected) >= top_n:
            break
        current_names = set(products.iloc[list(indices)]["nama_produk"].astype(str).str.strip().tolist())
        terlalu_mirip = False
        for old_indices, _ in selected:
            old_names = set(products.iloc[list(old_indices)]["nama_produk"].astype(str).str.strip().tolist())
            if len(current_names & old_names) > MAX_SHARED_PRODUCTS:
                terlalu_mirip = True
                break
        if not terlalu_mirip:
            selected.append((indices, result))
    return [result for _, result in selected]


def run_genetic_algorithm(products: pd.DataFrame, top_n: int = TOP_RECOMMENDATIONS) -> List[Dict[str, Any]]:
    """Menjalankan Genetic Algorithm untuk menghasilkan Top 5 rekomendasi bundling beragam."""
    if not {"nama_produk", "kategori", "harga_jual", "hpp", "total_terjual"}.issubset(products.columns):
        raise ValueError("Dataset GA belum memiliki kolom wajib.")

    products = products.reset_index(drop=True)
    total_products = len(products)
    if total_products < MIN_PRODUCTS_PER_BUNDLE:
        return []

    rng = random.Random(RANDOM_SEED)
    memo: Dict[tuple, Optional[Dict[str, Any]]] = {}

    def _eval(ind: list[int]) -> Optional[Dict[str, Any]]:
        key = tuple(sorted(ind))
        if key not in memo:
            memo[key] = evaluate_bundle(products, ind)
        return memo[key]

    def _fit(ind: list[int]) -> float:
        res = _eval(ind)
        return float(res["fitness"]) if res is not None else 0.0

    population = [_create_individual(total_products, rng) for _ in range(POPULATION_SIZE)]
    candidate_pool: Dict[tuple, Dict[str, Any]] = {}

    for _ in range(GENERATIONS):
        for ind in population:
            res = _eval(ind)
            if res is not None:
                candidate_pool[tuple(sorted(ind))] = res

        best_ind = max(population, key=_fit)
        new_population = [best_ind.copy()]

        while len(new_population) < POPULATION_SIZE:
            p1 = _selection(population, _fit, rng)
            p2 = _selection(population, _fit, rng)
            child = _mutation(_crossover(p1, p2, total_products, rng), total_products, rng)
            new_population.append(child)

        population = new_population

    for ind in population:
        res = _eval(ind)
        if res is not None:
            candidate_pool[tuple(sorted(ind))] = res

    return _select_diverse_recommendations(products, candidate_pool, top_n=top_n)


# =====================================================================
# 4. PENCARIAN BUNDLING DENGAN FILTER DINAMIS OWNER
# =====================================================================
def cari_bundling_dengan_filter(
    df_produk_bundling: pd.DataFrame,
    jumlah_produk: int = 0,
    min_keuntungan: float = MIN_PROFIT,
    maks_family: int = MAX_FAMILY_PRODUCTS,
    prioritas: str = "seimbang",
    top_n: int = TOP_RECOMMENDATIONS,
    hindari_nama_kembar: bool = True,
) -> List[Dict[str, Any]]:
    """Pencarian kombinasi bundling eksak sesuai filter khusus dari Owner."""
    df = df_produk_bundling.copy()
    if maks_family == 0:
        df = df[df["kategori"] != "Family Series"].reset_index(drop=True)

    n = len(df)
    if n < 2:
        return []

    ukuran_list = [jumlah_produk] if jumlah_produk in (2, 3) else [MIN_PRODUCTS_PER_BUNDLE, MAX_PRODUCTS_PER_BUNDLE]
    max_k = max(ukuran_list)

    ids = df["id_produk"].tolist()
    names = df["nama_produk"].tolist()
    labels = df["label_tampil"].tolist()
    kats = df["kategori"].tolist()
    prices = df["harga_jual"].tolist()
    hpps = df["hpp"].tolist()
    pops = [max(0.0, float(x)) for x in df["total_terjual"].tolist()]
    profits = [p - h for p, h in zip(prices, hpps)]

    max_profit = sum(sorted([max(0.0, x) for x in profits], reverse=True)[:max_k]) or 1.0
    max_pop = sum(sorted(pops, reverse=True)[:max_k]) or 1.0

    kandidat = []
    for k in ukuran_list:
        if n < k:
            continue
        for idxs in combinations(range(n), k):
            if hindari_nama_kembar and len({names[i] for i in idxs}) < k:
                continue
            fam_count = sum(1 for i in idxs if kats[i] == "Family Series")
            if maks_family >= 0 and fam_count > maks_family:
                continue

            tot_harga = sum(prices[i] for i in idxs)
            tot_hpp = sum(hpps[i] for i in idxs)
            tot_laba = tot_harga - tot_hpp
            if tot_laba < float(min_keuntungan):
                continue

            tot_pop = sum(pops[i] for i in idxs)
            p_score = min(max(tot_laba / max_profit, 0.0), 1.0)
            pop_score = min(max(tot_pop / max_pop, 0.0), 1.0)
            skor = 100.0 * (PROFIT_WEIGHT * p_score + POPULARITY_WEIGHT * pop_score)

            kandidat.append({
                "id_produk": [ids[i] for i in idxs],
                "produk": [names[i] for i in idxs],
                "label_produk": [labels[i] for i in idxs],
                "kategori": [kats[i] for i in idxs],
                "jumlah_produk": k,
                "jumlah_family": fam_count,
                "total_harga_normal": tot_harga,
                "total_hpp": tot_hpp,
                "estimasi_laba": tot_laba,
                "total_popularitas": tot_pop,
                "skor": round(float(skor), 2),
                "margin_normal": tot_laba / tot_harga if tot_harga else 0.0,
            })

    if not kandidat:
        return []

    mode = str(prioritas or "seimbang").lower().strip()
    if mode in ("popularitas", "populer", "terlaris"):
        kandidat.sort(key=lambda x: (x["total_popularitas"], x["estimasi_laba"]), reverse=True)
    elif mode in ("hpp_terendah", "hpp", "termurah", "modal_rendah"):
        kandidat.sort(key=lambda x: (x["total_hpp"], -x["estimasi_laba"]))
    elif mode in ("laba_tertinggi", "laba", "profit"):
        kandidat.sort(key=lambda x: (x["estimasi_laba"], x["total_popularitas"]), reverse=True)
    else:
        kandidat.sort(key=lambda x: x["skor"], reverse=True)

    terpilih = []
    for cand in kandidat:
        if len(terpilih) >= top_n:
            break
        set_nama = set(cand["produk"])
        if any(len(set_nama & set(old["produk"])) > MAX_SHARED_PRODUCTS for old in terpilih):
            continue
        terpilih.append(cand)
    return terpilih