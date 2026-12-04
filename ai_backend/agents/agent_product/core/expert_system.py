import math
import pandas as pd


def diagnosa_performa_produk(df_hpp: pd.DataFrame) -> dict:
    """
    Expert System (IF-THEN Rules) untuk mendiagnosa performa 36 varian produk
    berdasarkan volume terjual (Agustus-September) dan margin kotor aktual.
    """
    hasil = []
    for r in df_hpp.itertuples():
        vol_ags = int(r.terjual_agustus) if pd.notna(r.terjual_agustus) else 0
        vol_sep = int(r.terjual_september) if pd.notna(r.terjual_september) else 0
        total_vol = vol_ags + vol_sep
        harga = int(round(float(r.harga_produk)))
        hpp = float(r.total_hpp_aktual)
        margin = float(r.gross_margin_aktual)
        omzet = total_vol * harga

        if total_vol >= 50 and margin >= 0.50:
            kelas = "Menu Unggulan"
            rekomendasi = "Pertahankan sebagai andalan katalog dan jaga konsistensi kualitasnya."
        elif total_vol >= 50 and margin < 0.50:
            kelas = "Laris tapi Margin Tipis"
            rekomendasi = "Sangat diminati, namun margin kotor di bawah 50%; pertimbangkan penyesuaian harga tipis atau efisiensi kemasan."
        elif total_vol < 20 and margin >= 0.50:
            kelas = "Menu Potensial"
            rekomendasi = "Keuntungan per porsi tinggi (>=50%) tapi penjualan masih sedikit; tonjolkan di posisi utama daftar menu."
        elif total_vol < 20 and margin < 0.50:
            kelas = "Perlu Evaluasi"
            rekomendasi = "Penjualan rendah dan margin tipis (<50%); evaluasi ulang harga jual atau pertimbangkan penyederhanaan varian."
        else:
            kelas = "Menu Stabil"
            rekomendasi = "Performa menengah dan stabil; pantau berkala tanpa perlu perubahan mendesak."

        label_paket = f"Paket {r.paket_produk} " if str(r.paket_produk).strip() not in ("-", "nan", "") else ""
        hasil.append({
            "id_produk": str(r.id_produk).strip(),
            "kategori": str(r.kategori_produk).strip(),
            "nama_produk": str(r.nama_produk).strip(),
            "nama_lengkap": f"{str(r.nama_produk).strip()} {label_paket}({int(r.isi_produk)} pcs)".strip(),
            "paket": str(r.paket_produk).strip(),
            "isi": int(r.isi_produk),
            "harga": harga,
            "hpp": int(round(hpp)),
            "hpp_per_pcs": int(round(float(r.hpp_aktual_per_pcs))),
            "margin_pct": round(margin * 100, 1),
            "terjual_agustus": vol_ags,
            "terjual_september": vol_sep,
            "total_terjual": total_vol,
            "total_omzet": omzet,
            "kelas": kelas,
            "rekomendasi": rekomendasi,
        })

    hasil.sort(key=lambda x: (-x["total_terjual"], -x["margin_pct"]))
    for idx, item in enumerate(hasil, start=1):
        item["peringkat"] = idx

    urutan_kelas = [
        "Menu Unggulan",
        "Laris tapi Margin Tipis",
        "Menu Potensial",
        "Menu Stabil",
        "Perlu Evaluasi",
    ]
    ringkasan_kelas = {
        k: sum(1 for x in hasil if x["kelas"] == k)
        for k in urutan_kelas
    }

    return {
        "total_varian": len(hasil),
        "total_terjual_paket": sum(x["total_terjual"] for x in hasil),
        "rata_rata_margin_pct": round(sum(x["margin_pct"] for x in hasil) / len(hasil), 1),
        "ringkasan_kelas": ringkasan_kelas,
        "produk": hasil,
    }


def estimasi_harga_varian_baru(
    df_produk: pd.DataFrame,
    df_hpp: pd.DataFrame,
    nama_produk: str,
    isi_baru: int,
    kategori: str = None,
    target_margin: float = 0.50
) -> dict:
    """
    Expert System (IF-THEN Rules) untuk mensimulasikan harga jual varian/ukuran baru
    agar konsisten dengan tangga harga katalog dan tetap aman di atas target margin 50%.
    """
    df_m = df_produk.merge(
        df_hpp[["id_produk", "hpp_aktual_per_pcs", "gross_margin_aktual"]],
        on="id_produk",
        how="left"
    )

    cocok = df_m[df_m["nama_produk"].str.lower().str.contains(nama_produk.lower(), na=False)]
    if kategori:
        cocok_kat = cocok[cocok["kategori_produk"].str.lower().str.contains(kategori.lower(), na=False)]
        if not cocok_kat.empty:
            cocok = cocok_kat

    if not cocok.empty:
        cocok = cocok.assign(selisih_isi=(cocok["isi_produk"] - isi_baru).abs()).sort_values("selisih_isi")
        ref = cocok.iloc[0]
        kat_terpilih = str(ref["kategori_produk"])
        sumber_ref = f"varian eksisting {ref['nama_produk']} isi {int(ref['isi_produk'])} pcs ({kat_terpilih})"
        ref_hpp_pcs = float(ref["hpp_aktual_per_pcs"])
        ref_harga_pcs = float(ref["harga_produk_per_pcs"])
        ref_isi = int(ref["isi_produk"])
    else:
        kat_terpilih = kategori or "Premium Series"
        sub_kat = df_m[df_m["kategori_produk"].str.lower().str.contains(kat_terpilih.lower(), na=False)]
        if sub_kat.empty:
            sub_kat = df_m
        sumber_ref = f"rata-rata kategori {kat_terpilih}"
        ref_hpp_pcs = float(sub_kat["hpp_aktual_per_pcs"].mean())
        ref_harga_pcs = float(sub_kat["harga_produk_per_pcs"].mean())
        ref_isi = int(round(sub_kat["isi_produk"].median()))

    if isi_baru > ref_isi:
        faktor_tangga = 0.97
        aturan_tangga = "Ukuran lebih besar dari referensi, sehingga diterapkan efisiensi 3% per pcs agar harga per pcs lebih hemat."
    elif isi_baru < ref_isi:
        faktor_tangga = 1.04
        aturan_tangga = "Ukuran lebih kecil dari referensi, sehingga diterapkan penyesuaian 4% per pcs untuk menutup porsi biaya kemasan."
    else:
        faktor_tangga = 1.00
        aturan_tangga = "Ukuran sama dengan varian referensi."

    est_hpp_paket = ref_hpp_pcs * isi_baru
    est_hpp_paket_bulat = int(round(est_hpp_paket))
    est_hpp_per_pcs = int(round(ref_hpp_pcs))

    harga_min_margin = int(math.ceil((est_hpp_paket / (1.0 - target_margin)) / 1000.0) * 1000)
    harga_konsisten = int(round((ref_harga_pcs * faktor_tangga * isi_baru) / 1000.0) * 1000)
    harga_rekomendasi = max(harga_min_margin, harga_konsisten)

    est_laba_kotor_paket = harga_rekomendasi - est_hpp_paket_bulat
    est_laba_kotor_per_pcs = int(round(est_laba_kotor_paket / isi_baru))
    est_margin_pct = round((est_laba_kotor_paket / harga_rekomendasi) * 100, 1)

    target_persen = int(round(target_margin * 100))
    if harga_min_margin > harga_konsisten:
        pemicu_harga = (
            f"Harga diangkat ke Rp{harga_min_margin:,} untuk menjaga margin tetap aman di atas target minimal {target_persen}%."
        ).replace(",", ".")
    else:
        pemicu_harga = (
            f"Harga mengikuti tangga harga katalog (Rp{harga_konsisten:,}) karena proyeksi marginnya sudah aman di atas target minimal {target_persen}%."
        ).replace(",", ".")

    return {
        "nama_produk": nama_produk,
        "kategori": kat_terpilih,
        "isi_baru": isi_baru,
        "sumber_referensi": sumber_ref,
        "estimasi_hpp_per_pcs": est_hpp_per_pcs,
        "estimasi_hpp_paket": est_hpp_paket_bulat,
        "harga_min_margin": harga_min_margin,
        "harga_konsisten_katalog": harga_konsisten,
        "harga_rekomendasi": harga_rekomendasi,
        "harga_per_pcs": int(round(harga_rekomendasi / isi_baru)),
        "estimasi_laba_kotor_paket": est_laba_kotor_paket,
        "estimasi_laba_kotor_per_pcs": est_laba_kotor_per_pcs,
        "estimasi_margin_pct": est_margin_pct,
        "aturan_diterapkan": aturan_tangga,
        "pemicu_harga": pemicu_harga,
    }