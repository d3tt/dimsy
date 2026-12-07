import pandas as pd


def bangun_pohon_katalog(df_produk: pd.DataFrame) -> dict:
    """
    Membangun struktur pohon katalog:
    Kategori -> Nama Produk -> List Varian (id_produk, paket, isi, harga, harga_per_pcs)
    """
    pohon = {}
    for r in df_produk.itertuples():
        kat = str(r.kategori_produk).strip()
        nama = str(r.nama_produk).strip()
        varian = {
            "id_produk": str(r.id_produk).strip(),
            "paket": str(r.paket_produk).strip(),
            "isi": int(r.isi_produk),
            "satuan": str(r.satuan_isi_produk).strip(),
            "harga": int(round(float(r.harga_produk))),
            "harga_per_pcs": int(round(float(r.harga_produk_per_pcs))),
        }
        pohon.setdefault(kat, {}).setdefault(nama, []).append(varian)
    return pohon


def dfs_telusuri_katalog(
    pohon: dict,
    kategori: str = None,
    kata_kunci: str = None,
    max_harga: int = None
) -> list:
    """
    Algoritma Depth-First Search (DFS) untuk menelusuri pohon katalog menu secara mendalam.
    """
    hasil = []

    def _dfs(node, path):
        if isinstance(node, dict):
            for key, child in node.items():
                if len(path) == 0 and kategori and key.lower() != kategori.lower():
                    continue
                _dfs(child, path + [key])
        elif isinstance(node, list):
            kat_node, nama_node = path[0], path[1]
            for v in node:
                if kata_kunci and kata_kunci.lower() not in f"{kat_node} {nama_node} {v['id_produk']}".lower():
                    continue
                if max_harga is not None and v["harga"] > max_harga:
                    continue
                hasil.append({
                    "kategori": kat_node,
                    "nama_produk": nama_node,
                    **v
                })

    _dfs(pohon, [])
    return hasil


def ringkas_pohon_katalog(pohon: dict) -> str:
    """Menyusun ringkasan struktur katalog hasil DFS untuk konteks LLM."""
    baris = ["STRUKTUR KATALOG MENU DAPOYUMYA (36 SKU — DFS):"]
    for kat, produk_dict in pohon.items():
        total_varian = sum(len(v) for v in produk_dict.values())
        baris.append(f"\nKategori {kat} ({total_varian} varian):")
        for nama, varian_list in produk_dict.items():
            detail = ", ".join(
                f"{'Paket ' + v['paket'] + ' ' if v['paket'] not in ('-', 'nan', '') else ''}"
                f"isi {v['isi']} {v['satuan']} = Rp{v['harga']:,} (Rp{v['harga_per_pcs']:,}/pcs)"
                for v in varian_list
            ).replace(",", ".")
            baris.append(f"- {nama}: {detail}")
    return "\n".join(baris)