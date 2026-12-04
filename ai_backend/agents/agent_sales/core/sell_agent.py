"""
Dimsy - Sell Agent (Detra)
Algoritma: BFS (penelusuran riwayat penjualan) + ANN (prediksi permintaan dari hasil penelusuran BFS).
Semua angka dihitung oleh kode (pandas/numpy), bukan oleh LLM.
"""
import re, json, datetime
from collections import deque, defaultdict
import numpy as np
import pandas as pd

# ============================== 1. MUAT DATA ==============================
NAMA_BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September',
              'Oktober', 'November', 'Desember']
BULAN = {n.lower(): i for i, n in enumerate(NAMA_BULAN) if n}
GALAT_EXCEL = ('#VALUE!', '#REF!', '#N/A', '#DIV/0!', '#NAME?', '#NUM!', '#NULL!', 'NAN', 'NONE', 'NAT', '')

def _kosong(x):
    """True untuk sel kosong atau error rumus Excel (#VALUE!, #REF!, dst)."""
    if x is None: return True
    try:
        if pd.isna(x): return True
    except (TypeError, ValueError): pass
    return str(x).strip().upper() in GALAT_EXCEL

def _angka(x):
    """'Rp32.000' -> 32000.0 ; sel kosong/galat -> None."""
    if _kosong(x): return None
    if isinstance(x, (int, float, np.integer, np.floating)): return float(x)
    s = re.sub(r'[^\d]', '', str(x))
    return float(s) if s else None

def _tanggal(x, nama_bulan=None):
    """Baca tanggal dari datetime, 'YYYY-MM-DD' atau 'd/m/yyyy'. Format teks diperlakukan hari/bulan (d/m/yyyy).
    Jika kolom bulan valid dan bulan hasil baca tidak cocok sementara hari = bulan yang dimaksud, hari dan bulan ditukar.
    Berlaku sama untuk Excel dan CSV."""
    if _kosong(x): return None
    if isinstance(x, (datetime.datetime, pd.Timestamp)): th, bl, hr = x.year, x.month, x.day
    else:
        s = str(x).strip()
        m = re.match(r'(\d{4})-(\d{1,2})-(\d{1,2})', s)
        if m: th, bl, hr = int(m.group(1)), int(m.group(2)), int(m.group(3))
        else:
            m = re.match(r'(\d{1,2})/(\d{1,2})/(\d{4})', s)
            if not m: return None
            hr, bl, th = int(m.group(1)), int(m.group(2)), int(m.group(3))
    target = None if _kosong(nama_bulan) else BULAN.get(str(nama_bulan).strip().lower())
    if target and bl != target and hr == target: hr, bl = bl, hr
    try: return datetime.date(th, bl, hr)
    except ValueError: return None

def _baca_tabel(path, kolom_kunci, nama_sheet=None):
    """Baca CSV/Excel; cari baris header otomatis. Untuk Excel dipakai sheet 'fix_data_<nama_sheet>'."""
    if str(path).lower().endswith(('.xlsx', '.xlsm')):
        xl = pd.ExcelFile(path)
        cocok = [x for x in xl.sheet_names if nama_sheet and x.lower() == 'fix_data_' + nama_sheet]
        if not cocok:
            cocok = [x for x in xl.sheet_names if nama_sheet and x.lower() == nama_sheet]
        if not cocok: raise ValueError(f"Sheet 'fix_data_{nama_sheet}' tidak ada. Sheet tersedia: {xl.sheet_names}")
        raw = xl.parse(cocok[0], header=None, dtype=object)
    else:
        raw = pd.read_csv(path, header=None, dtype=object, skip_blank_lines=False)
    for i in range(min(len(raw), 20)):
        if kolom_kunci in [str(v).strip() for v in raw.iloc[i].tolist()]:
            df = raw.iloc[i + 1:].copy(); df.columns = [str(v).strip() for v in raw.iloc[i]]
            return df.reset_index(drop=True)
    raise ValueError(f"Kolom '{kolom_kunci}' tidak ditemukan di {path}")

def _rapi_tempat(x):
    t = re.sub(r'\s+', ' ', str(x)).strip()
    return {'sp': 'SP', 'batu aji': 'Batu Aji'}.get(t.lower(), t)

def muat_penjualan(path):
    """Muat & bersihkan data penjualan. Kolom 'bulan' DIHITUNG ULANG dari tanggal (tidak percaya kolom mentah yang bisa
    berisi #VALUE!). Baris tanpa tanggal valid dibuang dan dicatat di df.attrs['dibuang']."""
    d = _baca_tabel(path, 'tanggal_penjualan', 'penjualan_produk')
    bln_mentah = d['bulan'] if 'bulan' in d.columns else pd.Series([None] * len(d), index=d.index)
    tgl = [_tanggal(t, b) for t, b in zip(d['tanggal_penjualan'], bln_mentah)]
    out = pd.DataFrame({
        'tanggal': tgl,
        'waktu': d['waktu_penjualan'].map(lambda v: None if _kosong(v) else str(v).strip()),
        'tempat': d['tempat_penjualan'].map(_rapi_tempat),
        'kategori': d['kategori_produk'].map(lambda v: None if _kosong(v) else str(v).strip()),
        'produk': d['nama_produk'].map(lambda v: None if _kosong(v) else str(v).strip()),
        'paket': d['paket_produk'], 'isi': d['isi_produk'].map(_angka),
        'jumlah': d['jumlah_terjual'].map(_angka), 'harga': d['harga_produk'].map(_angka),
        'total': d['total_penjualan'].map(_angka),
        'minggu': d['minggu_ke-'].map(lambda v: None if _kosong(v) else str(v).strip()) if 'minggu_ke-' in d.columns else None,
        'id_transaksi_asli': d['id_transaksi'].map(lambda v: None if _kosong(v) else str(v).strip())})
    valid = out.tanggal.notna() & out.produk.notna() & out.tempat.notna()
    dibuang = int((~valid).sum()); out = out[valid].copy()
    out['total'] = out['total'].fillna(out['jumlah'] * out['harga'])
    out['bulan'] = [NAMA_BULAN[t.month] for t in out.tanggal]
    out['id_transaksi'] = [f"{t:%Y%m%d}-{i}" for t, i in zip(out.tanggal, out.id_transaksi_asli.fillna('?'))]
    out = out.sort_values(['tanggal', 'id_transaksi']).reset_index(drop=True)
    out.attrs['dibuang'] = dibuang
    return out

def cek_kualitas_data(df):
    """Daftar masalah data yang perlu diperiksa (daftar kosong = bersih)."""
    m = []
    if df.attrs.get('dibuang'): m.append(f"{df.attrs['dibuang']} baris dibuang karena tanggal/produk/tempat tidak valid")
    n = int(df.id_transaksi_asli.isna().sum())
    if n: m.append(f"{n} baris tanpa id_transaksi (transaksi bisa tergabung salah)")
    n = int((df.produk.str.lower() == 'tidak ketemu').sum())
    if n: m.append(f"{n} baris produk 'Tidak Ketemu'")
    n = int((df.total.fillna(0) <= 0).sum())
    if n: m.append(f"{n} baris dengan total penjualan 0/kosong")
    n = int((abs(df.jumlah * df.harga - df.total) > 1).sum())
    if n: m.append(f"{n} baris total tidak sama dengan jumlah x harga")
    return m

def muat_rekap_omzet(path):
    """Omzet per bulan dari rekap_keuangan: file Excel (sheet 'rekap_keuangan') atau CSV rekap_keuangan. None -> None."""
    if not path: return None
    if str(path).lower().endswith(('.xlsx', '.xlsm')): r = pd.read_excel(path, sheet_name='rekap_keuangan')
    else: r = pd.read_csv(path)
    baris = r[r['keterangan_rekap_keuangan'].astype(str).str.contains('Omzet', case=False)].iloc[0]
    return {c.split('_')[0].capitalize(): _angka(baris[c]) for c in r.columns if c.split('_')[0].lower() in BULAN}

def validasi_omzet(df, rekap):
    cek = df.groupby('bulan').total.sum().to_frame('omzet_data')
    cek['omzet_rekap'] = cek.index.map(rekap)
    cek['selisih'] = cek.omzet_data - cek.omzet_rekap
    return cek

# ============================== 2. BFS ==============================
def bangun_graf(df):
    """Graf tak berarah: TANGGAL - TRANSAKSI - PRODUK, dan TRANSAKSI - LOKASI."""
    graf = defaultdict(set)
    def edge(a, b): graf[a].add(b); graf[b].add(a)
    for r in df.itertuples():
        t = f"TGL:{r.tanggal:%Y-%m-%d}"; x = f"TRX:{r.id_transaksi}"
        edge(t, x); edge(x, f"PRD:{r.produk}"); edge(x, f"LOK:{r.tempat}")
    return graf

def bfs(graf, awal, maks_level=3):
    """BFS klasik (antrian FIFO). Mengembalikan {node: level} dan {node: induk}."""
    if awal not in graf: raise KeyError(f"Node '{awal}' tidak ada di graf")
    level = {awal: 0}; induk = {awal: None}; antrian = deque([awal])
    while antrian:
        n = antrian.popleft()
        if level[n] >= maks_level: continue
        for tetangga in sorted(graf[n]):
            if tetangga not in level:
                level[tetangga] = level[n] + 1; induk[tetangga] = n; antrian.append(tetangga)
    return level, induk

def jalur_terpendek(graf, a, b):
    level, induk = bfs(graf, a, maks_level=10**6)
    if b not in level: return None
    p = []; n = b
    while n is not None: p.append(n); n = induk[n]
    return p[::-1]

def telusuri_riwayat(df, tanggal, maks_level=3, graf=None):
    """BFS dari satu tanggal: transaksi (L1) -> produk & lokasi (L2)."""
    graf = graf if graf is not None else bangun_graf(df)
    level, _ = bfs(graf, f"TGL:{tanggal}", maks_level)
    prod = sorted(n[4:] for n, l in level.items() if l == 2 and n.startswith('PRD:'))
    lok = sorted(n[4:] for n, l in level.items() if l == 2 and n.startswith('LOK:'))
    d = df[df.tanggal == pd.to_datetime(tanggal).date()]
    return dict(tanggal=str(tanggal), jumlah_transaksi=sum(1 for l in level.values() if l == 1),
                produk_terlibat=prod, lokasi=lok, total_paket=float(d.jumlah.sum()), omzet=float(d.total.sum()),
                omzet_per_lokasi=d.groupby('tempat').total.sum().to_dict(),
                top_produk=d.groupby('produk').jumlah.sum().sort_values(ascending=False).head(3).to_dict())

def produk_dibeli_bersama(df, produk, top=5, graf=None):
    """BFS 2 level dari produk: produk -> transaksi -> produk lain."""
    graf = graf if graf is not None else bangun_graf(df)
    awal = f"PRD:{produk}"; level, _ = bfs(graf, awal, 2)
    hasil = {n[4:]: len(graf[n] & graf[awal]) for n, l in level.items() if l == 2 and n.startswith('PRD:')}
    return dict(sorted(hasil.items(), key=lambda kv: -kv[1])[:top])

# ============================== 3. PERBANDINGAN TEMPAT ==============================
def bandingkan_tempat(df, bulan=None):
    d = df if bulan is None else df[df.bulan.astype(str).str.lower() == str(bulan).lower()]
    if d.empty: raise KeyError(f"Tidak ada data untuk bulan '{bulan}'")
    t = d.groupby('tempat').agg(omzet=('total', 'sum'), paket=('jumlah', 'sum'),
                                transaksi=('id_transaksi', 'nunique'), hari_jual=('tanggal', 'nunique'))
    t['omzet_per_hari_jual'] = t.omzet / t.hari_jual
    t['rata2_per_transaksi'] = t.omzet / t.transaksi
    return t

def produk_terlaris(df, tempat=None, top=5, bulan=None):
    d = df
    if tempat: d = d[d.tempat.str.lower() == tempat.lower()]
    if bulan: d = d[d.bulan.astype(str).str.lower() == str(bulan).lower()]
    if d.empty: raise KeyError("Tidak ada data untuk " + (f"tempat {tempat}" if tempat else "semua tempat") + (f" pada bulan {bulan}" if bulan else ""))
    return d.groupby('produk').agg(paket=('jumlah', 'sum'), omzet=('total', 'sum')) \
            .sort_values(['paket', 'omzet'], ascending=False).head(top)

# ============================== 4. ANN: PREDIKSI PERMINTAAN ==============================
# Alur gabungan: BFS dari node LOKASI menemukan hari jual (tanggal) dan produk milik tiap tempat,
# lalu hasilnya menjadi tabel latih ANN (MLP satu lapis tersembunyi) yang memprediksi jumlah paket terjual.
class MLP:
    """Jaringan saraf tiruan sederhana: input -> 1 lapis tersembunyi (tanh) -> output. Dilatih dengan gradient descent."""
    def __init__(self, n_in, n_h=8, lr=0.2, epoch=800, l2=1e-3, seed=0):
        r = np.random.RandomState(seed)
        self.W1 = r.randn(n_in, n_h) * np.sqrt(1 / n_in); self.b1 = np.zeros(n_h)
        self.W2 = r.randn(n_h, 1) * np.sqrt(1 / n_h); self.b2 = np.zeros(1)
        self.lr, self.epoch, self.l2 = lr, epoch, l2
    def _maju(self, X):
        self.H = np.tanh(X @ self.W1 + self.b1); return (self.H @ self.W2 + self.b2).ravel()
    def fit(self, X, y):
        n = len(y)
        for _ in range(self.epoch):
            e = (self._maju(X) - y)[:, None] / n
            gW2 = self.H.T @ e + self.l2 * self.W2; gb2 = e.sum(0)
            dH = (e @ self.W2.T) * (1 - self.H ** 2)
            gW1 = X.T @ dH + self.l2 * self.W1; gb1 = dH.sum(0)
            self.W2 -= self.lr * gW2; self.b2 -= self.lr * gb2; self.W1 -= self.lr * gW1; self.b1 -= self.lr * gb1
        return self
    def predict(self, X): return self._maju(X)

def grid_dari_bfs(df, graf=None):
    """BFS dari tiap LOK:<tempat> (3 level): hari jual = node TGL level 2, produk = node PRD level 2.
    Mengisi 0 paket untuk produk yang tidak terjual pada hari jual tersebut."""
    graf = graf if graf is not None else bangun_graf(df); baris = []
    for t in sorted(df.tempat.unique()):
        level, _ = bfs(graf, f"LOK:{t}", 3)
        hari = sorted(n[4:] for n, l in level.items() if n.startswith('TGL:') and l == 2)
        prod = sorted(n[4:] for n, l in level.items() if n.startswith('PRD:') and l == 2)
        agg = df[df.tempat == t].groupby([df.tanggal.astype(str), 'produk']).jumlah.sum()
        for h in hari:
            for p in prod: baris.append((t, h, p, float(agg.get((h, p), 0.0))))
    g = pd.DataFrame(baris, columns=['tempat', 'tanggal', 'produk', 'jumlah'])
    g['tanggal'] = pd.to_datetime(g.tanggal); g['akhir'] = (g.tanggal.dt.dayofweek >= 5).astype(float)
    return g

class ModelPermintaan:
    """Prediksi jumlah paket per produk per hari jual. Ensemble beberapa ANN dengan seed berbeda agar stabil."""
    def __init__(self, n_seed=5, n_h=8, epoch=800):
        self.n_seed, self.n_h, self.epoch = n_seed, n_h, epoch
    def _fitur(self, r):
        nt, npd = len(self.tempat), len(self.produk); X = np.zeros((len(r), nt + npd + 1 + nt))
        for i, (t, p, a) in enumerate(zip(r.tempat, r.produk, r.akhir)):
            ti = self.tempat.index(t); X[i, ti] = 1; X[i, nt + self.produk.index(p)] = 1
            X[i, nt + npd] = a; X[i, nt + npd + 1 + ti] = a
        return X
    def fit(self, g):
        self.tempat = sorted(g.tempat.unique()); self.produk = sorted(g.produk.unique())
        X, y = self._fitur(g), np.log1p(g.jumlah.values)
        self.nets = [MLP(X.shape[1], self.n_h, epoch=self.epoch, seed=s).fit(X, y) for s in range(self.n_seed)]
        return self
    def predict(self, r):
        X = self._fitur(r)
        return np.clip(np.mean([np.expm1(n.predict(X)) for n in self.nets], axis=0), 0, None)

def evaluasi_ann(df, graf=None, porsi_latih=0.7):
    """Uji berdasarkan waktu: 70% hari awal tiap tempat untuk melatih, 30% hari akhir untuk menguji.
    Dibandingkan dengan (a) rata-rata historis per tempat-produk-jenis hari dan (b) tebakan 0. Satuan: paket per produk per hari."""
    g = grid_dari_bfs(df, graf); latih, uji = [], []
    for t, gt in g.groupby('tempat'):
        hari = sorted(gt.tanggal.unique()); batas = hari[int(len(hari) * porsi_latih)]
        latih.append(gt[gt.tanggal < batas]); uji.append(gt[gt.tanggal >= batas])
    latih, uji = pd.concat(latih), pd.concat(uji)
    p_ann = ModelPermintaan().fit(latih).predict(uji)
    r1 = latih.groupby(['tempat', 'produk', 'akhir']).jumlah.mean(); r2 = latih.groupby(['tempat', 'produk']).jumlah.mean()
    p_base = np.array([r1.get((a, b, c), r2.get((a, b), 0.0)) for a, b, c in zip(uji.tempat, uji.produk, uji.akhir)])
    y = uji.jumlah.values
    return dict(MAE_ANN=float(np.abs(p_ann - y).mean()), MAE_rata2_historis=float(np.abs(p_base - y).mean()),
                MAE_tebak_nol=float(np.abs(y).mean()), n_uji=int(len(uji)), n_latih=int(len(latih)))

def ramal_permintaan(model, df, tempat, tanggal, top=5):
    """Prediksi paket per produk untuk satu hari jual di sebuah tempat (dengan asumsi stand buka)."""
    if tempat not in model.tempat: raise KeyError(f"Tempat '{tempat}' tidak ada. Pilihan: {model.tempat}")
    tgl = pd.to_datetime(tanggal); akhir = float(tgl.dayofweek >= 5)
    r = pd.DataFrame({'tempat': tempat, 'produk': model.produk, 'akhir': akhir, 'tanggal': tgl})
    r['paket'] = model.predict(r)
    harga = df[df.tempat == tempat].groupby('produk').harga.median()
    r['omzet'] = r.paket * r.produk.map(harga).fillna(df.harga.median())
    r = r.sort_values('paket', ascending=False)
    return dict(tempat=tempat, tanggal=str(tgl.date()), jenis_hari='akhir pekan' if akhir else 'hari kerja',
                total_paket=float(r.paket.sum()), omzet=float(r.omzet.sum()),
                top=[(p, float(v)) for p, v in zip(r.produk.head(top), r.paket.head(top))])

# ============================== 5. FORMAT & ROUTER (tanpa LLM) ==============================
def rp(x): return "Rp" + f"{x:,.0f}".replace(',', '.')

def _cari_tempat(q):
    if 'batu aji' in q: return 'Batu Aji'
    if re.search(r'\bsp\b', q): return 'SP'
    return None

def _cari_tanggal(q, tahun_default):
    """Kembalikan (tanggal atau None, ada_teks_tanggal). Tanggal mustahil (31 september) -> (None, True)."""
    m = re.search(r'(\d{4})-(\d{1,2})-(\d{1,2})', q)
    if m: th, bl, hr = int(m.group(1)), int(m.group(2)), int(m.group(3))
    else:
        m = re.search(r'(\d{1,2})\s+(' + '|'.join(BULAN) + r')(?:\s+(\d{4}))?', q)
        if not m: return None, False
        th, bl, hr = int(m.group(3) or tahun_default), BULAN[m.group(2)], int(m.group(1))
    try: return datetime.date(th, bl, hr), True
    except ValueError: return None, True

def _cari_bulan(q):
    for b in BULAN:
        if re.search(r'\b' + b + r'\b', q): return b.capitalize()
    return None

class SellAgent:
    """Agent kategori SELL. tanya(...) memilih tool berdasarkan maksud pertanyaan, lalu kode yang menghitung."""
    def __init__(self, path):
        self.path = path; self.df = muat_penjualan(path); self.graf = bangun_graf(self.df)
        self._model = None   # ANN dilatih saat pertama kali dibutuhkan (hemat waktu start-up)
        self.tahun = int(self.df.tanggal.max().year)
        self.produk_list = sorted(self.df.produk.unique())

    @property
    def model(self):
        if self._model is None: self._model = ModelPermintaan().fit(grid_dari_bfs(self.df, self.graf))
        return self._model

    # ---- tool ----
    def tool_riwayat(self, tanggal):
        try: h = telusuri_riwayat(self.df, str(tanggal), graf=self.graf)
        except KeyError:
            return (f"Tidak ada penjualan pada {tanggal}. Data tersedia {self.df.tanggal.min()} s.d. {self.df.tanggal.max()}.")
        per = ", ".join(f"{k}: {rp(v)}" for k, v in h['omzet_per_lokasi'].items())
        top = ", ".join(f"{k} ({int(v)} paket)" for k, v in h['top_produk'].items())
        return (f"Riwayat {h['tanggal']} (BFS): {h['jumlah_transaksi']} transaksi, {int(h['total_paket'])} paket, omzet {rp(h['omzet'])}.\n"
                f"Per lokasi -> {per}.\nProduk teratas -> {top}.")

    def tool_bandingkan(self, bulan=None):
        try: t = bandingkan_tempat(self.df, bulan)
        except KeyError as e: return str(e.args[0])
        judul = f"Perbandingan Batu Aji vs SP{' bulan ' + bulan if bulan else ''}:"
        baris = [f"- {i}: omzet {rp(r.omzet)}, {int(r.paket)} paket, {int(r.transaksi)} transaksi, {int(r.hari_jual)} hari jual "
                 f"(rata-rata {rp(r.omzet_per_hari_jual)}/hari jual)" for i, r in t.iterrows()]
        unggul = t.omzet.idxmax()
        return judul + "\n" + "\n".join(baris) + f"\nOmzet tertinggi: {unggul}."

    def tool_terlaris(self, tempat=None, bulan=None, top=5):
        try: t = produk_terlaris(self.df, tempat, top, bulan)
        except KeyError as e: return str(e.args[0])
        baris = [f"{n}. {i} - {int(r.paket)} paket ({rp(r.omzet)})" for n, (i, r) in enumerate(t.iterrows(), 1)]
        return f"Produk terlaris{' di ' + tempat if tempat else ''}{' bulan ' + bulan if bulan else ''}:\n" + "\n".join(baris)

    def tool_bersama(self, produk):
        cocok = [p for p in self.produk_list if p.lower() == produk.lower()] or \
                [p for p in self.produk_list if produk.lower() in p.lower()]
        if not cocok: return f"Produk '{produk}' tidak ditemukan. Produk yang ada: {', '.join(self.produk_list)}"
        p = cocok[0]; h = produk_dibeli_bersama(self.df, p, graf=self.graf)
        if not h: return f"{p} belum pernah dibeli bersama produk lain dalam satu transaksi."
        return f"Paling sering dibeli bersama {p} (BFS 2 level): " + ", ".join(f"{k} ({v}x)" for k, v in h.items())

    def tool_ramal(self, tempat, tanggal):
        try: r = ramal_permintaan(self.model, self.df, tempat, tanggal)
        except KeyError as e: return str(e.args[0])
        if not hasattr(self, '_eval'): self._eval = evaluasi_ann(self.df, self.graf)
        e = self._eval; top = ", ".join(f"{p} ({v:.1f})" for p, v in r['top'])
        return (f"Prediksi permintaan {r['tempat']} pada {r['tanggal']} ({r['jenis_hari']}, jika stand buka), memakai ANN dari hasil BFS:\n"
                f"Total sekitar {r['total_paket']:.0f} paket, estimasi omzet {rp(r['omzet'])}.\nProduk teratas (paket): {top}.\n"
                f"Catatan: pada data uji, galat rata-rata ANN {e['MAE_ANN']:.2f} paket per produk per hari "
                f"(rata-rata historis {e['MAE_rata2_historis']:.2f}). Data baru sekitar 2 bulan, jadi ini perkiraan kasar, bukan kepastian.")

    # ---- router ----
    def tanya(self, pertanyaan):
        q = re.sub(r'\s+', ' ', str(pertanyaan).lower()).strip()
        tempat = _cari_tempat(q); tgl, ada_tgl = _cari_tanggal(q, self.tahun); bulan = _cari_bulan(q)
        if ada_tgl and tgl is None: return "Tanggal tidak valid. Gunakan format 2026-09-20 atau '20 september'."
        if re.search(r'prediksi|ramal|perkiraan|forecast|estimasi|\bakan\b', q):
            if not tempat: return "Sebutkan tempatnya (Batu Aji atau SP) dan tanggalnya, contoh: 'Prediksi penjualan SP 2026-10-03'."
            if not tgl: return "Sebutkan tanggalnya, contoh: 'Prediksi penjualan SP 2026-10-03' atau '3 oktober'."
            return self.tool_ramal(tempat, tgl)
        if re.search(r'bersama|sering dibeli|sekeranjang', q):
            for p in self.produk_list:
                if p.lower() in q: return self.tool_bersama(p)
            return "Sebutkan nama produknya, contoh: 'Produk apa yang sering dibeli bersama Dimsum Goreng Keju?'"
        if re.search(r'laris|paling laku|paling banyak|terbanyak|\btop\b', q):
            return self.tool_terlaris(tempat, bulan)
        if re.search(r'bandingkan|banding|\bvs\b|versus|perbandingan|lebih (tinggi|unggul|besar)', q):
            return self.tool_bandingkan(bulan)
        if tgl or re.search(r'riwayat|telusuri|penjualan', q):
            if not tgl: return "Sebutkan tanggalnya, contoh: 'Telusuri penjualan 2026-09-20'."
            return self.tool_riwayat(tgl)
        return ("Saya agent Sell. Contoh pertanyaan: 'Telusuri penjualan 2026-09-20', 'Bandingkan penjualan Batu Aji dan SP', "
                "'Produk terlaris di SP', 'Apa yang sering dibeli bersama Dimsum Goreng Keju?', 'Prediksi penjualan SP 2026-10-03'.")

# ============================== 6. TOOL LANGCHAIN (opsional) ==============================
def buat_tool_langchain(agent):
    """Bungkus fungsi agent menjadi tool LangChain agar bisa dipasang ke LangChain/LangGraph kelompok."""
    from langchain_core.tools import tool

    @tool
    def telusuri_riwayat_penjualan(tanggal: str) -> str:
        """Telusuri riwayat penjualan satu tanggal (format YYYY-MM-DD) memakai BFS pada graf tanggal-transaksi-produk."""
        return agent.tool_riwayat(tanggal)

    @tool
    def bandingkan_penjualan_tempat(bulan: str = "") -> str:
        """Bandingkan penjualan Batu Aji dan SP. Isi bulan (mis. 'September') atau kosongkan untuk seluruh periode."""
        return agent.tool_bandingkan(bulan or None)

    @tool
    def produk_terlaris_tempat(tempat: str = "", bulan: str = "") -> str:
        """Produk terlaris. tempat: 'Batu Aji' atau 'SP' (kosong = semua tempat); bulan opsional."""
        return agent.tool_terlaris(tempat or None, bulan or None)

    @tool
    def produk_sering_dibeli_bersama(nama_produk: str) -> str:
        """Produk yang paling sering dibeli bersama satu produk dalam transaksi yang sama (BFS 2 level)."""
        return agent.tool_bersama(nama_produk)

    @tool
    def prediksi_permintaan_tempat(tempat: str, tanggal: str) -> str:
        """Prediksi permintaan (paket per produk) dan estimasi omzet satu hari jual di Batu Aji atau SP pada tanggal tertentu (YYYY-MM-DD), memakai ANN yang dilatih dari hasil BFS."""
        return agent.tool_ramal(tempat, tanggal)

    return [telusuri_riwayat_penjualan, bandingkan_penjualan_tempat, produk_terlaris_tempat,
            produk_sering_dibeli_bersama, prediksi_permintaan_tempat]


# ============================== 7. INFO UNTUK PENDAFTARAN AGENT ==============================
INFO_AGENT = {
    'nama': 'Sales Agent', 'pemilik': 'Detra Prima Hendri', 'algoritma': ['BFS', 'ANN'],
    'deskripsi': 'Penelusuran riwayat penjualan (BFS), perbandingan Batu Aji vs SP, produk terlaris, prediksi permintaan (ANN).',
    'kata_kunci': ['riwayat penjualan', 'telusuri', 'penjualan tanggal', 'bandingkan penjualan', 'batu aji', 'sp',
                   'produk terlaris', 'paling laku', 'dibeli bersama', 'prediksi', 'ramal', 'permintaan'],
}
