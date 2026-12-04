"""Evaluasi fitness bundling berdasarkan HPP aktual (rupiah)."""
import pandas as pd
from constraints import (MAX_PRODUCTS_PER_BUNDLE, MIN_PRODUCTS_PER_BUNDLE, MIN_PROFIT,
                         MAX_FAMILY_PRODUCTS, PROFIT_WEIGHT, POPULARITY_WEIGHT)

def evaluate_bundle(products, selected_indices):
    if len(selected_indices) != len(set(selected_indices)):
        return None
    if not MIN_PRODUCTS_PER_BUNDLE <= len(selected_indices) <= MAX_PRODUCTS_PER_BUNDLE:
        return None
    bundle = products.iloc[list(selected_indices)].copy()
    required = {"nama_produk", "kategori", "harga_jual", "hpp", "total_terjual"}
    if required - set(bundle.columns):
        raise ValueError(f"Kolom dataset GA tidak lengkap: {sorted(required-set(bundle.columns))}")
    for col in ["harga_jual", "hpp", "total_terjual"]:
        bundle[col] = pd.to_numeric(bundle[col], errors="coerce")
    if bundle[["harga_jual", "hpp", "total_terjual"]].isna().any().any():
        return None
    if (bundle["harga_jual"] <= 0).any() or (bundle["hpp"] < 0).any():
        return None
    family_count = bundle["kategori"].astype(str).str.strip().eq("Family Series").sum()
    if family_count > MAX_FAMILY_PRODUCTS:
        return None
    normal_price = float(bundle["harga_jual"].sum())
    total_hpp = float(bundle["hpp"].sum())
    popularity = float(bundle["total_terjual"].clip(lower=0).sum())
    profit = normal_price - total_hpp
    if profit < MIN_PROFIT:
        return None
    all_profit = (pd.to_numeric(products["harga_jual"], errors="coerce") - pd.to_numeric(products["hpp"], errors="coerce")).clip(lower=0)
    all_pop = pd.to_numeric(products["total_terjual"], errors="coerce").clip(lower=0)
    max_profit = float(all_profit.nlargest(MAX_PRODUCTS_PER_BUNDLE).sum())
    max_pop = float(all_pop.nlargest(MAX_PRODUCTS_PER_BUNDLE).sum())
    profit_score = min(max(profit / max_profit if max_profit else 0, 0), 1)
    popularity_score = min(max(popularity / max_pop if max_pop else 0, 0), 1)
    fitness = 100 * (PROFIT_WEIGHT * profit_score + POPULARITY_WEIGHT * popularity_score)
    return {"id_produk": bundle.get("id_produk", pd.Series(dtype=str)).astype(str).tolist(),
            "produk": bundle["nama_produk"].astype(str).tolist(),
            "kategori": bundle["kategori"].astype(str).tolist(),
            "jumlah_produk": int(len(bundle)), "jumlah_family": int(family_count),
            "total_harga_normal": normal_price, "total_hpp": total_hpp,
            "harga_bundling": normal_price, "estimasi_laba": profit,
            "total_popularitas": popularity, "profit_score": profit_score,
            "popularity_score": popularity_score, "fitness": float(fitness),
            "margin_normal": profit / normal_price if normal_price else 0}
