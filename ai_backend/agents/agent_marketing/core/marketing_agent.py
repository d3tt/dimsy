"""Analisis Marketing Agent menggunakan data penjualan dan HPP aktual."""
from pathlib import Path
import pandas as pd
from marketing_rules import detect_events, evaluate_transaction, recommend_event_campaign, DEFAULT_PROMO_CONFIG
from bundle_pricing import calculate_bundle_price
BASE_DIR=Path(__file__).resolve().parent
DATA_DIR=BASE_DIR/"data"
SALES_PATH=DATA_DIR/"data_penjualan_bersih.csv"
PRODUCT_PATH=DATA_DIR/"dataset_ga_hasil_cleaning.csv"

def load_marketing_data():
    if not SALES_PATH.exists() or not PRODUCT_PATH.exists(): raise FileNotFoundError("Data cleaning belum dijalankan. Jalankan data_cleaning.py terlebih dahulu.")
    sales=pd.read_csv(SALES_PATH); products=pd.read_csv(PRODUCT_PATH)
    sales["tanggal_penjualan"]=pd.to_datetime(sales["tanggal_penjualan"], errors="coerce")
    for c in ["jumlah_terjual","harga_jual","total_transaksi_produk"]:
        if c in sales: sales[c]=pd.to_numeric(sales[c],errors="coerce").fillna(0)
    return sales, products
def marketing_analysis():
    sales, products=load_marketing_data()
    valid=sales.dropna(subset=["id_transaksi","id_produk"]).copy()
    tx=valid.groupby("id_transaksi")["total_transaksi_produk"].sum()
    revenue=float(valid["total_transaksi_produk"].sum()); aov=float(tx.mean()) if len(tx) else 0
    joined=valid.merge(products[["id_produk","hpp","nama_produk","harga_jual","kategori"]],on="id_produk",how="left",suffixes=("","_catalog"))
    # HPP pada sheet adalah per paket; jumlah terjual pada data penjualan merupakan kuantitas paket.
    joined["estimasi_hpp"]=joined["hpp"]*joined["jumlah_terjual"]
    gross_profit=float((joined["total_transaksi_produk"]-joined["estimasi_hpp"]).sum())
    margin=gross_profit/revenue*100 if revenue else 0
    popular=(valid.groupby(["id_produk","nama_produk"],as_index=False)["jumlah_terjual"].sum().sort_values("jumlah_terjual",ascending=False))
    return {"total_transaksi":int(valid["id_transaksi"].nunique()),"total_pendapatan":round(revenue,2),"aov":round(aov,2),"estimasi_laba_kotor":round(gross_profit,2),"estimasi_margin_kotor_percent":round(margin,2),"produk_terlaris":popular.head(10).to_dict(orient="records"),"catatan":"Estimasi HPP mengalikan HPP per paket dengan jumlah paket terjual; validasi satuan perlu dilakukan bersama pemilik data."}
def conditional_promo(minimum_transaction=100000, gift_product_id=None, gift_quantity=3, discount_percent=0, minimum_margin_percent=25):
    sales, products=load_marketing_data(); summary=marketing_analysis()
    cfg={"minimum_transaction":float(minimum_transaction),"minimum_margin_percent":float(minimum_margin_percent)}
    if gift_product_id:
        match=products[products["id_produk"].astype(str)==str(gift_product_id)]
        if match.empty: raise ValueError("ID produk hadiah tidak ditemukan.")
        gift=match.iloc[0]; gift_cost=float(gift["hpp"])*int(gift_quantity)
    else: gift_cost=0
    tx=sales.groupby("id_transaksi",as_index=False)["total_transaksi_produk"].sum()
    qualifying=tx[tx["total_transaksi_produk"]>=float(minimum_transaction)]
    return {"aov":summary["aov"],"minimum_transaction":float(minimum_transaction),"jumlah_transaksi_memenuhi_minimum":int(len(qualifying)),"total_transaksi":int(len(tx)),"gift_product_id":gift_product_id,"gift_quantity":int(gift_quantity),"estimated_gift_hpp":round(gift_cost,2),"discount_percent":float(discount_percent),"minimum_margin_percent":float(minimum_margin_percent),"note":"Kelayakan transaksi individual dihitung terpisah dari AOV. Validasi margin per transaksi/promo perlu dilakukan sebelum promo diaktifkan."}
def momentum_marketing(target_date=None):
    sales,products=load_marketing_data(); events=detect_events(target_date)
    popular=sales.groupby(["id_produk","nama_produk"],as_index=False)["jumlah_terjual"].sum().sort_values("jumlah_terjual",ascending=False).head(5)
    return {"detected_events":events,"recommended_products":popular.to_dict(orient="records"),"campaigns":[recommend_event_campaign(e["event_key"]) for e in events],"note":"Rekomendasi produk memakai agregasi penjualan keseluruhan; analisis tren per event memerlukan rentang historis event yang memadai."}
