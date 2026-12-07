"""
Agent Marketing — Modul Inti 2: Rule-Based Promo, Pricing & Momentum Analytics
Menggabungkan aturan promo, kalkulasi diskon bundling, analisis AOV & promo bersyarat,
rekomendasi diskon aman per produk, pasangan dibeli bersama, serta analisis event historis.
"""
from __future__ import annotations

import math
from datetime import date, datetime
from itertools import combinations
from typing import Any, Dict, List, Optional

import pandas as pd

# =====================================================================
# 1. ATURAN PROMO & DEFINISI EVENT MOMENTUM
# =====================================================================
DEFAULT_PROMO_CONFIG = {
    "minimum_transaction": 100000.0,
    "minimum_margin_percent": 25.0,
    "maximum_discount_percent": 10.0,
}

RAMADAN_DATE_RANGES: Dict[str, tuple[str, str]] = {}
MIN_SALES_FOR_MARGIN = 5

EVENTS = {
    "payday": {
        "name": "Promo Gajian",
        "description": "Momentum sekitar tanggal gajian (tanggal 25–28 tiap bulan)",
        "start_day": 25,
        "end_day": 28,
    },
    "double_date": {
        "name": "Tanggal Kembar",
        "description": "Kampanye pada tanggal dan bulan kembar (mis. 8.8, 9.9, 12.12)",
    },
    "weekend": {
        "name": "Weekend Dimsum Treat",
        "description": "Kampanye akhir pekan (Sabtu & Minggu)",
    },
    "ramadan": {
        "name": "Ramadan Dimsum Sharing",
        "description": "Kampanye khusus bulan Ramadan",
    },
}


def validasi_konfigurasi_promo(konfigurasi: dict) -> Dict[str, float]:
    try:
        minimum_transaksi = float(konfigurasi["minimum_transaction"])
        minimum_margin = float(konfigurasi["minimum_margin_percent"])
        maksimum_diskon = float(konfigurasi["maximum_discount_percent"])
    except (KeyError, TypeError, ValueError) as err:
        raise ValueError(
            "Konfigurasi promo harus memiliki minimum transaksi, minimum margin, dan maksimal diskon yang valid."
        ) from err

    if minimum_transaksi < 0:
        raise ValueError("Minimum transaksi tidak boleh negatif.")
    if not 0 <= minimum_margin < 100:
        raise ValueError("Minimum margin harus berada di antara 0 dan 99 persen.")
    if not 0 <= maksimum_diskon <= 100:
        raise ValueError("Maksimal diskon harus berada di antara 0 dan 100 persen.")

    return {
        "minimum_transaction": minimum_transaksi,
        "minimum_margin_percent": minimum_margin,
        "maximum_discount_percent": maksimum_diskon,
    }


def detect_events(target_date=None) -> List[Dict[str, Any]]:
    if target_date is None:
        d = date.today()
    elif isinstance(target_date, datetime):
        d = target_date.date()
    elif isinstance(target_date, date):
        d = target_date
    else:
        d = date.fromisoformat(str(target_date)[:10])

    events = []
    if d.day in (25, 26, 27, 28):
        events.append("payday")
    if d.day == d.month:
        events.append("double_date")
    if d.weekday() >= 5:
        events.append("weekend")

    ramadan_range = RAMADAN_DATE_RANGES.get(str(d.year))
    if ramadan_range:
        start, end = (date.fromisoformat(x) for x in ramadan_range)
        if start <= d <= end:
            events.append("ramadan")

    return [{"event_key": key, **EVENTS[key]} for key in events]


def evaluate_transaction(amount: float, margin_percent: float, config: Optional[dict] = None) -> Dict[str, Any]:
    cfg = {**DEFAULT_PROMO_CONFIG, **(config or {})}
    reasons = []
    if float(amount) < float(cfg["minimum_transaction"]):
        reasons.append("Nilai transaksi belum mencapai minimum pembelian.")
    if float(margin_percent) < float(cfg["minimum_margin_percent"]):
        reasons.append("Margin transaksi di bawah batas minimum.")
    return {"eligible": not reasons, "reasons": reasons, "config": cfg}


def recommend_event_campaign(event_key: str) -> Dict[str, Any]:
    if event_key not in EVENTS:
        raise ValueError(f"Event tidak dikenal: {event_key}")
    return {"event_key": event_key, **EVENTS[event_key]}


# =====================================================================
# 2. KALKULASI HARGA & DISKON BUNDLING
# =====================================================================
def calculate_bundle_price(
    normal_price: float,
    total_hpp: float,
    discount_percent: float = 0.0,
    minimum_margin_percent: float = 25.0,
    max_discount_percent: float = 30.0,
) -> Dict[str, Any]:
    normal_price = float(normal_price)
    total_hpp = float(total_hpp)
    discount_percent = float(discount_percent)
    minimum_margin_percent = float(minimum_margin_percent)
    max_discount_percent = float(max_discount_percent)

    if normal_price <= 0 or total_hpp < 0:
        raise ValueError("Harga normal harus > 0 dan HPP tidak boleh negatif.")
    if not 0 <= discount_percent <= 100 or not 0 <= minimum_margin_percent < 100 or not 0 <= max_discount_percent <= 100:
        raise ValueError("Persentase diskon, margin, dan batas diskon harus berada pada rentang yang valid.")

    discount_amount = normal_price * discount_percent / 100.0
    promo_price = normal_price - discount_amount
    profit = promo_price - total_hpp
    margin = (profit / promo_price * 100.0) if promo_price > 0 else -100.0

    min_price_for_margin = total_hpp / (1.0 - minimum_margin_percent / 100.0)
    max_allowed_discount = max(0.0, min(max_discount_percent, (1.0 - min_price_for_margin / normal_price) * 100.0))
    if total_hpp / normal_price * 100.0 > (100.0 - minimum_margin_percent):
        max_allowed_discount = 0.0

    eligible = margin >= minimum_margin_percent and discount_percent <= max_discount_percent
    return {
        "normal_price": round(normal_price, 2),
        "total_hpp": round(total_hpp, 2),
        "discount_percent": round(discount_percent, 2),
        "discount_amount": round(discount_amount, 2),
        "promo_price": round(promo_price, 2),
        "estimated_profit": round(profit, 2),
        "margin_percent": round(margin, 2),
        "minimum_margin_percent": minimum_margin_percent,
        "max_allowed_discount_percent": round(max_allowed_discount, 2),
        "eligible": bool(eligible),
        "message": (
            "Diskon aman dan memenuhi batas margin minimal."
            if eligible
            else "Diskon menurunkan margin di bawah batas minimal atau melewati batas diskon."
        ),
    }


# =====================================================================
# 3. ANALITIK TRANSAKSI, AOV, PROMO BERSYARAT & EVENT HISTORIS
# =====================================================================
def _to_number(series: pd.Series) -> pd.Series:
    return pd.to_numeric(series, errors="coerce").fillna(0.0)


def normalisasi_data_marketing(sales: pd.DataFrame, products: pd.DataFrame):
    sales = sales.copy()
    products = products.copy()

    for col in ("jumlah_terjual", "harga_jual", "total_transaksi_produk"):
        if col in sales.columns:
            sales[col] = _to_number(sales[col])
    products["hpp"] = _to_number(products["hpp"])

    if "tanggal_penjualan" in sales.columns:
        sales["tanggal_penjualan"] = pd.to_datetime(sales["tanggal_penjualan"], errors="coerce")
    else:
        sales["tanggal_penjualan"] = pd.NaT

    for col in ("nama_produk", "kategori", "paket", "isi"):
        if col not in products.columns:
            products[col] = "-"
        if col not in sales.columns and col == "nama_produk":
            sales[col] = ""

    sales["id_produk"] = sales["id_produk"].astype("string").str.strip()
    sales["id_transaksi"] = sales["id_transaksi"].astype("string").str.strip()
    products["id_produk"] = products["id_produk"].astype("string").str.strip()

    sales = sales.dropna(subset=["id_transaksi", "id_produk"])
    products = products.dropna(subset=["id_produk"])
    sales = sales[(sales["id_transaksi"] != "") & (sales["id_produk"] != "")].copy()
    products = products[products["id_produk"] != ""].drop_duplicates(subset=["id_produk"], keep="first").copy()

    joined = sales.merge(
        products[["id_produk", "hpp", "nama_produk", "kategori", "paket", "isi"]],
        on="id_produk",
        how="left",
        suffixes=("", "_katalog"),
    )
    joined["hpp"] = _to_number(joined["hpp"])
    if "nama_produk_katalog" in joined.columns:
        joined["nama_produk"] = joined["nama_produk"].replace("", pd.NA).fillna(joined["nama_produk_katalog"])
    joined["nama_produk"] = joined["nama_produk"].replace("", pd.NA).fillna(joined["id_produk"])
    joined["jumlah_terjual"] = _to_number(joined["jumlah_terjual"])
    joined["total_transaksi_produk"] = _to_number(joined["total_transaksi_produk"])
    joined["estimasi_hpp"] = joined["hpp"] * joined["jumlah_terjual"]
    return sales, products, joined


def marketing_analysis(sales: pd.DataFrame, products: pd.DataFrame) -> Dict[str, Any]:
    valid, _, joined = normalisasi_data_marketing(sales, products)
    tx_totals = valid.groupby("id_transaksi")["total_transaksi_produk"].sum()
    revenue = float(valid["total_transaksi_produk"].sum())
    aov = float(tx_totals.mean()) if not tx_totals.empty else 0.0
    cogs = float(joined["estimasi_hpp"].sum())
    gross_profit = revenue - cogs
    margin = (gross_profit / revenue * 100.0) if revenue > 0 else 0.0

    popular = valid.groupby("id_produk", as_index=False).agg(jumlah_terjual=("jumlah_terjual", "sum"))
    names = joined[["id_produk", "nama_produk", "kategori"]].drop_duplicates("id_produk")
    popular = popular.merge(names, on="id_produk", how="left").sort_values("jumlah_terjual", ascending=False)

    return {
        "total_transaksi": int(valid["id_transaksi"].nunique()),
        "total_pendapatan": round(revenue, 2),
        "aov": round(aov, 2),
        "estimasi_hpp": round(cogs, 2),
        "estimasi_laba_kotor": round(gross_profit, 2),
        "estimasi_margin_kotor_percent": round(margin, 2),
        "produk_terlaris": popular.head(10).to_dict(orient="records"),
    }


def rekomendasi_diskon_aman(
    sales: pd.DataFrame,
    products: pd.DataFrame,
    minimum_margin_percent: Optional[float] = None,
    maximum_discount_percent: Optional[float] = None,
) -> List[Dict[str, Any]]:
    _, _, joined = normalisasi_data_marketing(sales, products)
    min_margin = float(
        DEFAULT_PROMO_CONFIG["minimum_margin_percent"]
        if minimum_margin_percent is None else minimum_margin_percent
    )
    max_discount = float(
        DEFAULT_PROMO_CONFIG["maximum_discount_percent"]
        if maximum_discount_percent is None else maximum_discount_percent
    )
    if not 0 <= min_margin < 100:
        raise ValueError("minimum_margin_percent harus >= 0 dan < 100.")
    if not 0 <= max_discount <= 100:
        raise ValueError("maximum_discount_percent harus berada pada 0 sampai 100.")

    grouped = joined.groupby("id_produk", as_index=False).agg(
        nama_produk=("nama_produk", "first"),
        kategori=("kategori", "first"),
        total_terjual=("jumlah_terjual", "sum"),
        total_pendapatan=("total_transaksi_produk", "sum"),
        total_hpp=("estimasi_hpp", "sum"),
    )
    results = []
    for row in grouped.to_dict(orient="records"):
        qty = float(row["total_terjual"])
        revenue = float(row["total_pendapatan"])
        hpp_total = float(row["total_hpp"])
        if qty <= 0 or revenue <= 0:
            continue
        avg_price = revenue / qty
        hpp_pkg = hpp_total / qty
        base_margin = (avg_price - hpp_pkg) / avg_price * 100.0
        if base_margin < min_margin:
            safe_discount = 0.0
            status = "Margin di bawah batas minimum"
        else:
            raw_disc = (1.0 - hpp_pkg / (avg_price * (1.0 - min_margin / 100.0))) * 100.0
            safe_discount = max(0.0, min(max_discount, math.floor(raw_disc * 100.0) / 100.0))
            status = "Aman untuk diskon"
        results.append({
            "id_produk": str(row["id_produk"]),
            "nama_produk": str(row["nama_produk"]),
            "kategori": str(row["kategori"]),
            "total_terjual": int(round(qty)),
            "harga_jual_rata_rata": round(avg_price, 2),
            "hpp_per_paket": round(hpp_pkg, 2),
            "margin_awal_percent": round(base_margin, 2),
            "rekomendasi_diskon_maksimum_percent": round(safe_discount, 2),
            "status": status,
        })
    return sorted(results, key=lambda x: (-x["rekomendasi_diskon_maksimum_percent"], -x["total_terjual"]))


def conditional_promo(
    sales: pd.DataFrame,
    products: pd.DataFrame,
    minimum_transaction: Optional[float] = None,
    gift_product_id: Optional[str] = None,
    gift_quantity: int = 1,
    discount_percent: float = 0.0,
    minimum_margin_percent: Optional[float] = None,
    maximum_discount_percent: Optional[float] = None,
) -> Dict[str, Any]:
    _, prod_norm, joined = normalisasi_data_marketing(sales, products)
    minimum_transaction = float(
        DEFAULT_PROMO_CONFIG["minimum_transaction"]
        if minimum_transaction is None else minimum_transaction
    )
    minimum_margin_percent = float(
        DEFAULT_PROMO_CONFIG["minimum_margin_percent"]
        if minimum_margin_percent is None else minimum_margin_percent
    )
    maximum_discount_percent = float(
        DEFAULT_PROMO_CONFIG["maximum_discount_percent"]
        if maximum_discount_percent is None else maximum_discount_percent
    )
    discount_percent = float(discount_percent)
    gift_quantity = int(gift_quantity)

    if discount_percent < 0 or discount_percent > maximum_discount_percent:
        raise ValueError(f"Diskon harus berada pada rentang 0 sampai {maximum_discount_percent:.1f}%.")
    if gift_quantity < 0:
        raise ValueError("Jumlah hadiah tidak boleh negatif.")

    gift_cost = 0.0
    gift_name = None
    if gift_product_id:
        match = prod_norm[prod_norm["id_produk"] == str(gift_product_id).strip()]
        if match.empty:
            raise ValueError("ID produk hadiah tidak ditemukan.")
        gift_cost = float(match.iloc[0]["hpp"]) * gift_quantity
        gift_name = str(match.iloc[0]["nama_produk"])

    tx = joined.groupby("id_transaksi", as_index=False).agg(
        total_transaksi=("total_transaksi_produk", "sum"),
        total_hpp=("estimasi_hpp", "sum"),
    )
    qualifying = tx[tx["total_transaksi"] >= minimum_transaction].copy()
    qualifying["pendapatan_setelah_diskon"] = qualifying["total_transaksi"] * (1.0 - discount_percent / 100.0)
    qualifying["total_biaya_promo"] = qualifying["total_hpp"] + gift_cost
    qualifying["margin_setelah_promo_percent"] = qualifying.apply(
        lambda r: (
            (r["pendapatan_setelah_diskon"] - r["total_biaya_promo"])
            / r["pendapatan_setelah_diskon"] * 100.0
            if r["pendapatan_setelah_diskon"] > 0 else -100.0
        ),
        axis=1,
    )
    eligible = qualifying[qualifying["margin_setelah_promo_percent"] >= minimum_margin_percent]
    rejected = qualifying[~qualifying.index.isin(eligible.index)]

    summary = marketing_analysis(sales, products)
    return {
        "aov": summary["aov"],
        "minimum_transaction": minimum_transaction,
        "jumlah_transaksi_memenuhi_minimum": int(len(qualifying)),
        "total_transaksi": int(tx["id_transaksi"].nunique()),
        "gift_product_id": gift_product_id,
        "gift_product_name": gift_name,
        "gift_quantity": gift_quantity,
        "estimated_gift_hpp": round(gift_cost, 2),
        "discount_percent": discount_percent,
        "minimum_margin_percent": minimum_margin_percent,
        "maximum_discount_percent": maximum_discount_percent,
        "transactions_meeting_minimum": int(len(qualifying)),
        "transactions_eligible_after_margin_check": int(len(eligible)),
        "transactions_rejected_after_margin_check": int(len(rejected)),
        "average_promo_margin_eligible_percent": round(float(eligible["margin_setelah_promo_percent"].mean()), 2)
        if not eligible.empty else 0.0,
        "config": {
            "minimum_transaction": minimum_transaction,
            "minimum_margin_percent": minimum_margin_percent,
            "maximum_discount_percent": maximum_discount_percent,
        },
    }


def hitung_pasangan_bersama(df_sales: pd.DataFrame, top_n: int = 10) -> List[Dict[str, Any]]:
    valid = df_sales[df_sales["id_transaksi"].astype(str).str.strip() != ""]
    baskets = valid.groupby("id_transaksi")["nama_produk"].apply(lambda x: sorted(set(x)))
    pair_counts: Dict[tuple, int] = {}
    for items in baskets:
        for pair in combinations(items, 2):
            pair_counts[pair] = pair_counts.get(pair, 0) + 1
    return [
        {"produk_1": pair[0], "produk_2": pair[1], "jumlah_transaksi_bersama": int(count)}
        for pair, count in sorted(pair_counts.items(), key=lambda x: x[1], reverse=True)[:top_n]
    ]


def _mask_event_dates(dates: pd.Series, event_key: str, year: int) -> pd.Series:
    d = pd.to_datetime(dates, errors="coerce")
    if event_key == "payday":
        return d.dt.day.between(25, 28)
    if event_key == "double_date":
        return d.dt.day == d.dt.month
    if event_key == "weekend":
        return d.dt.weekday >= 5
    if event_key == "ramadan":
        date_range = RAMADAN_DATE_RANGES.get(str(year))
        if not date_range:
            return pd.Series(False, index=d.index)
        start, end = (pd.Timestamp(x) for x in date_range)
        return d.between(start, end)
    return pd.Series(False, index=d.index)


def momentum_marketing(sales: pd.DataFrame, products: pd.DataFrame, target_date=None) -> Dict[str, Any]:
    _, _, joined = normalisasi_data_marketing(sales, products)
    events = detect_events(target_date)
    target = pd.Timestamp.today().normalize() if target_date is None else pd.Timestamp(target_date).normalize()

    campaigns = [recommend_event_campaign(e["event_key"]) for e in events]
    event_results = []
    for ev in events:
        ek = ev["event_key"]
        hist = joined[_mask_event_dates(joined["tanggal_penjualan"], ek, target.year)].copy()
        if hist.empty:
            event_results.append({
                "event_key": ek,
                "name": ev["name"],
                "description": ev.get("description", "-"),
                "historical_transaction_count": 0,
                "historical_revenue": 0.0,
                "most_popular": [],
                "highest_profit": [],
                "highest_margin": [],
                "margin_recommendation_rule": {"minimum_sales": MIN_SALES_FOR_MARGIN, "eligible_products": 0},
                "note": "Belum ada data historis yang cocok untuk event ini.",
            })
            continue

        ps = hist.groupby("id_produk", as_index=False).agg(
            nama_produk=("nama_produk", "first"),
            kategori=("kategori", "first"),
            total_terjual=("jumlah_terjual", "sum"),
            total_pendapatan=("total_transaksi_produk", "sum"),
            total_hpp=("estimasi_hpp", "sum"),
        )
        ps["estimasi_laba_kotor"] = ps["total_pendapatan"] - ps["total_hpp"]
        ps["margin_percent"] = ps.apply(
            lambda r: round(r["estimasi_laba_kotor"] / r["total_pendapatan"] * 100.0, 2)
            if r["total_pendapatan"] > 0 else 0.0,
            axis=1,
        )
        popular = ps.sort_values("total_terjual", ascending=False).head(5)
        profitable = ps.sort_values("estimasi_laba_kotor", ascending=False).head(5)
        margin_cand = ps[ps["total_terjual"] >= MIN_SALES_FOR_MARGIN]
        highest_margin = margin_cand.sort_values("margin_percent", ascending=False).head(5)

        event_results.append({
            "event_key": ek,
            "name": ev["name"],
            "description": ev.get("description", "-"),
            "historical_transaction_count": int(hist["id_transaksi"].nunique()),
            "historical_revenue": round(float(hist["total_transaksi_produk"].sum()), 2),
            "most_popular": popular.to_dict(orient="records"),
            "highest_profit": profitable.to_dict(orient="records"),
            "highest_margin": highest_margin.to_dict(orient="records"),
            "margin_recommendation_rule": {
                "minimum_sales": MIN_SALES_FOR_MARGIN,
                "eligible_products": int(len(margin_cand)),
            },
        })

    return {
        "target_date": target.date().isoformat(),
        "detected_events": events,
        "campaigns": campaigns,
        "event_analysis": event_results,
    }