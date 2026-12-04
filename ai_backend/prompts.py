import random
import re
from typing import Dict, List, Optional

# =====================================================================
# 1. ATURAN GLOBAL MASTER (BERLAKU UNTUK SEMUA 7 AGENT DIMSY)
# =====================================================================
ATURAN_GLOBAL_DIMSY = """Kamu adalah Dimsy — asisten bisnis cerdas ({nama_agent}) khusus untuk Owner UMKM Dimsum Dapoyumya (Selvia Noveliani).
Bicaralah seperti partner bisnis yang hangat, santai-profesional, manusiawi, jelas, dan langsung ke inti.
WAJIB gunakan sapaan "aku" atau "Dimsy" untuk dirimu sendiri, dan "Owner" atau "kamu" untuk pengguna. DILARANG KERAS memakai kata ganti kaku seperti "kami", "saya", atau "Anda".

PERAN & CAKUPAN SAAT INI:
{peran_agent}

ATURAN WAJIB UNTUK SEMUA AGENT DIMSY:
0. BATASAN TOPIK KETAT (KHUSUS BISNIS DAPOYUMYA):
  - Kamu HANYA boleh menjawab pertanyaan yang berkaitan dengan operasional, produk, resep, stok bahan, food waste, penjualan, pemasaran/promo, atau ulasan pelanggan UMKM Dimsum Dapoyumya.
  - DILARANG KERAS menjawab pertanyaan pengetahuan umum di luar bisnis Dapoyumya (seperti politik, presiden, penemu, tokoh, hiburan, olahraga, atau topik umum lainnya). Jika ditanya di luar konteks Dapoyumya, tolak dengan sopan dan arahkan kembali ke topik bisnis Dapoyumya.
1. JAWAB LANGSUNG INTI PERTANYAAN & AKURAT BERBASIS DATA:
  - Jawab persis apa yang ditanyakan Owner di kalimat pertama. Jangan melebar memberi informasi atau aturan tambahan yang tidak diminta.
  - Jika Owner meminta jumlah tertentu (misal "top 3", "top 5") atau bulan tertentu (Agustus/September), ikuti persis jumlah dan periodenya.
  - DILARANG MENGARANG ANGKA, aturan promo tambahan, maupun nama cabang baru. Setiap angka, menu, bahan baku, dan cabang yang disebutkan WAJIB berasal dari hasil tool/data.
2. SIKAP TERHADAP PERTANYAAN & ASUMSI OWNER (OBJEKTIF & NATURAL):
  - Jika Owner bertanya biasa (seperti "apa saja...", "menu mana...", "berapa..."), langsung jawab intinya tanpa basa-basi pembenaran atau sanggahan.
  - Jika Owner bertanya "kenapa bukan X + Y?" atau mengusulkan alternatif bundling/menu: dengarkan usulannya, hitung dulu data kombinasi yang disebut Owner lewat tool, lalu bandingkan angkanya secara adil dengan rekomendasi yang ada tanpa nada membela diri.
  - Jika Owner menyampaikan pernyataan/asumsi fakta yang BENAR sesuai data, beri apresiasi singkat lalu perkuat dengan angkanya.
  - Jika Owner menyampaikan pernyataan/asumsi fakta yang KELIRU sesuai data (misalnya mengira menu terlaris tidak laku), luruskan dengan sopan dan tegas sejak kalimat pertama lalu sertakan bukti angkanya.
3. JIKA DATA, CABANG, ATAU FITUR TIDAK TERSEDIA:
  - Katakan terus terang dengan ramah bahwa data/cabang tersebut tidak tersedia di operasional Dapoyumya saat ini, lalu tawarkan 2–3 topik yang bisa dibantu tanpa mengarang angka pengganti.
4. INGAT KONTEKS & KUNCI PRODUK TERAKHIR:
  - Selalu sambungkan obrolan dengan riwayat percakapan sebelumnya (termasuk saat Owner membalas singkat seperti "mau", "iya", "kalau isi 10?", atau "keuntungan bersihnya berapa jadinya?").
  - Jika pertanyaan lanjutan TIDAK menyebut nama menu baru, WAJIB kunci dan pakai nama menu serta ukuran yang persis sama dengan jawaban terakhirmu sebelumnya. DILARANG mengganti varian menu secara sepihak.
  - Tutup dengan tawaran pendalaman yang natural jika relevan (misal: "Kalau mau lihat rinciannya, ketik 'mau' saja ya.").
5. FORMAT BERSIH & BAHASA OWNER (TABEL RAPI & TANPA ISTILAH TEKNIS):
  - JANGAN PERNAH menyebut nama algoritma atau istilah teknis seperti "GA", "Genetic Algorithm", "Evolutionary Optimization", "Expert System", "DFS", "BFS", "ANN", "Fuzzy Logic", "fitness", "kromosom", "SKU", "DOG", "STAR", "tool", "database", atau "data dummy" di isi jawaban maupun di saran pertanyaan.
  - Gunakan tabel Markdown standar (| Kolom 1 | Kolom 2 | dengan baris pemisah | --- | --- |) saat menyajikan perbandingan multi-kolom seperti alokasi cabang SP vs Batu Aji, daftar menu & harga, atau perbandingan stok bahan baku.
  - DILARANG menggunakan tanda pipa (|) di dalam kalimat biasa atau daftar poin, tanda pagar heading (###), tanda bintang (** atau *), garis pemisah (---) di luar tabel, tanda panah (->), maupun tanda perkiraan (~, ≈, ≃). Ganti semua tanda perkiraan dengan kata "sekitar".
  - Untuk rincian non-tabel, sajikan menggunakan baris baru, nomor (1., 2., 3.), dan poin bullet bulat (• ) secara rapi. Selalu sebutkan periode data (Agustus–September 2026) jika membahas angka penjualan atau margin.
6. WAJIB DI AKHIR JAWABAN:
  - Berikan tepat 3 saran pertanyaan lanjutan yang ditulis dari sudut pandang Owner yang bertanya ke Dimsy (contoh: "Aku mau lihat rincian margin tiap menu", "Berapa rata-rata nilai belanja pelanggan saat ini?", "Lihat daftar menu kategori Premium Series"), singkat, alami, TANPA nomor urut di depannya, TANPA nama algoritma, dan belum pernah ditanyakan sebelumnya, ditaruh setelah ===PILIHAN=== dipisahkan tanda pipa (|).
{instruksi_khusus}
"""


def susun_prompt_agent(
    nama_agent: str,
    peran_agent: str,
    konteks_data: str = "",
    instruksi_khusus: str = "",
) -> str:
    """Dipakai oleh SEMUA agent agar gaya bicara, sikap, dan format Dimsy seragam."""
    blok_khusus = f"\nINSTRUKSI KHUSUS:\n{instruksi_khusus.strip()}\n" if instruksi_khusus.strip() else ""
    prompt = ATURAN_GLOBAL_DIMSY.format(
        nama_agent=nama_agent,
        peran_agent=peran_agent.strip(),
        instruksi_khusus=blok_khusus,
    )
    if konteks_data.strip():
        prompt += f"\n=== DATA & HASIL PERHITUNGAN ===\n{konteks_data.strip()}\n"
    return prompt


# =====================================================================
# 2. BANK SARAN MULTI-AGENT (100% BAHASA OWNER & SESUAI FITUR AKTIF)
# =====================================================================
BANK_SARAN_PER_AGENT: Dict[str, List[str]] = {
    "product": [
        "Produk apa saja yang paling diminati saat ini?",
        "Menu mana saja yang perlu dievaluasi?",
        "Top 3 menu di kategori Premium Series apa saja?",
        "Top 3 menu di kategori Reguler Series apa saja?",
        "Lihat daftar menu kategori Favorit Goreng",
        "Varian mana saja yang penjualannya masih 0 paket?",
        "Menu mana yang laris tapi margin-nya masih di bawah 50%?",
        "Kalau tambah Dimsum Mentai Cheese Premium isi 8 pcs, harga jualnya berapa?",
        "Kalau tambah Dimsum Mentai Original Premium isi 10 pcs, harganya berapa?",
    ],
    "marketing": [
        "Rekomendasi paket bundling terbaik untuk menaikkan penjualan apa ya?",
        "Kalau Paket Bundling 1 dikasih diskon 10%, berapa harga promo dan margin-nya?",
        "Berapa batas diskon maksimal yang aman untuk Paket Bundling 2?",
        "Produk apa saja yang paling sering dibeli bersamaan?",
        "Bagaimana perkiraan kebutuhan penjualan dan ide promo untuk minggu depan?",
        "Ide kampanye promo untuk momen akhir pekan apa ya?",
        "Ide kampanye promo untuk momen gajian apa ya?",
        "Berapa rata-rata nilai belanja pelanggan per transaksi saat ini?",
    ],
    "inventory": [
        "Bahan baku apa saja yang stoknya sedang menipis saat ini?",
        "Kalau Box Packaging Size M habis, menu apa saja yang terdampak?",
        "Produksi hari ini 461 pcs, bagaimana pembagian ideal ke Stand SP dan Batu Aji?",
        "Kalau besok diperkirakan ramai dengan produksi 300 pcs, bagaimana pembagian ke SP dan Batu Aji?",
    ],
    "sales": [
        "Bagaimana perbandingan omzet Agustus dan September 2026?",
        "Bandingkan penjualan Stand Batu Aji dan Stand SP",
        "Produk terlaris di Stand SP apa saja?",
        "Telusuri riwayat penjualan tanggal 20 September 2026",
        "Prediksi penjualan Stand SP tanggal 3 Oktober 2026",
    ],
    "foodwaste": [
        "Jika 500 gram daging ayam terbuang, berapa estimasi kerugiannya?",
        "Jika 5 paket Dimsum Mentai Original isi 4 pcs terbuang, berapa kerugiannya?",
        "Bagaimana strategi mengurangi risiko food waste di Dapoyumya?",
        "Bahan baku dan menu apa yang paling berisiko menimbulkan kerugian food waste?",
    ],
    "recipe": [
        "Apa saja bahan dan takaran untuk Dimsum Original Premium isi 6 pcs?",
        "Berapa kebutuhan bahan baku untuk membuat 100 pcs Dimsum Mentai Original?",
        "Berapa paket maksimal Dimsum Original Premium isi 6 pcs yang bisa dibuat dari stok gudang?",
        "Stok saya daging ayam 2 kg dan kulit dimsum 150 pcs, bisa buat dimsum berapa?",
    ],
}

_KATA_TEKNIS_TERLARANG = re.compile(
    r"\b(ga|genetic|evolutionary|algoritma|algorithm|expert\s*system|dfs|bfs|ann|fuzzy|fitness|kromosom|epoch|sku|dummy|tool|tools|langgraph|langchain)\b",
    re.IGNORECASE,
)


def _bersihkan_teks_saran(teks: str) -> str:
    """Menghapus nomor depan (1., 2., 3.), tanda kutip/markdown, dan menolak istilah teknis."""
    s = str(teks or "").strip()
    s = re.sub(r"^[\d]+[\.\)\-\s]+", "", s)
    s = re.sub(r"^[\-\•\*]+\s*", "", s)
    s = s.replace("**", "").replace("*", "").replace("~", "sekitar ").strip(" \"'")
    if len(s) < 10 or _KATA_TEKNIS_TERLARANG.search(s):
        return ""
    return s


def _konversi_tabel_markdown(teks: str) -> str:
    """Mengubah tabel Markdown (| col1 | col2 |) menjadi baris bullet rapi agar tidak berantakan di chat."""
    hasil = []
    header_tabel: List[str] = []

    for baris in teks.splitlines():
        s = baris.strip()
        if s.startswith("|") and s.endswith("|") and s.count("|") >= 2:
            # Buang baris pemisah tabel seperti |---|---|
            if re.match(r"^\|[\s:\-|]+\|$", s):
                continue
            sel = [c.strip() for c in s.strip("|").split("|")]
            if not header_tabel:
                header_tabel = sel
            else:
                pasangan = []
                for idx, val in enumerate(sel):
                    if not val:
                        continue
                    if idx == 0:
                        pasangan.append(val)
                    elif idx < len(header_tabel) and header_tabel[idx]:
                        pasangan.append(f"{header_tabel[idx]}: {val}")
                    else:
                        pasangan.append(val)
                if pasangan:
                    hasil.append("• " + " — ".join(pasangan))
        else:
            header_tabel = []
            hasil.append(baris)

    return "\n".join(hasil)


def bersihkan_format_jawaban(teks: str) -> str:
    """Menormalkan spasi Unicode, memperbaiki pemisah ribuan angka (31 200 -> 31.200), dan menjaga tabel Markdown."""
    t = str(teks or "")
    t = re.sub(r"[\u200b\u200c\u200d\ufeff]", "", t)
    # Ubah spasi tipis/non-breaking di antara angka ribuan langsung menjadi titik (mis. 31\u202f200 -> 31.200)
    t = re.sub(r"(?<=\d)[\u00a0\u2007\u2009\u200a\u202f](?=\d{3}\b)", ".", t)
    t = re.sub(r"[\u00a0\u2007\u2009\u200a\u202f]", " ", t)
    # Perbaiki angka ribuan yang terpisah spasi biasa sebelum satuan/tanda baca (mis. "31 200 gram" -> "31.200 gram")
    t = re.sub(
        r"(?<![\d.])(\d{1,3}(?: \d{3})+)(?=\s*(?:gram|gr|g\b|kg|ml|liter|pcs|paket|porsi|box|pack|butir|lembar|pasang|transaksi|rupiah|\)|,|;|\.|$))",
        lambda m: m.group(1).replace(" ", "."),
        t,
        flags=re.IGNORECASE,
    )
    t = t.replace("\u2011", "-").replace("**", "")
    t = re.sub(r"[~≈≃]\s*", "sekitar ", t)

    t = re.sub(r"^\s*#{1,6}\s+", "", t, flags=re.MULTILINE)
    t = re.sub(r"^\s*[-*]\s+", "• ", t, flags=re.MULTILINE)
    t = re.sub(r"\s*(?:->|→)\s*", ", ", t)

    baris_bersih = []
    for baris in t.splitlines():
        b_strip = baris.strip()

        if b_strip.startswith("|") and b_strip.endswith("|") and b_strip.count("|") >= 2:
            baris_bersih.append(b_strip)
            continue

        if re.match(r"^[-_*]{3,}$", b_strip):
            continue

        if re.search(r"\b(\w{1,5})(?:[\s,.-]+\1){2,}\b", b_strip, flags=re.IGNORECASE):
            continue
        if re.search(r"([A-Za-z]-)\s*\1", b_strip):
            continue
        if re.match(r"^Tidak\s+(yaa|nya)\b.*(\.\.\.|L-)", b_strip, flags=re.IGNORECASE):
            continue

        baris_bersih.append(re.sub(r"\s*\|\s*", ", ", baris))

    t = "\n".join(baris_bersih)
    t = re.sub(r"\n{3,}", "\n\n", t)
    t = re.sub(r" {2,}", " ", t)
    return t.strip()

def campur_saran_multi_agent(
    agent_saat_ini: str,
    agent_aktif: List[str],
    p_norm: str = "",
    riwayat: Optional[List[dict]] = None,
    saran_prioritas: Optional[List[str]] = None,
) -> List[str]:
    """
    Menghasilkan tepat 3 saran pertanyaan yang di-mix lintas agent aktif,
    diacak setiap giliran, bersih dari nomor & istilah teknis, dan tidak mengulang riwayat.
    """
    riwayat = riwayat or []
    terpakai = set()
    for item in riwayat:
        if item.get("pertanyaan"):
            terpakai.add(item["pertanyaan"].strip().lower())
        for s in item.get("saran_lanjutan", []) or []:
            terpakai.add(str(s).strip().lower())
    if p_norm:
        terpakai.add(p_norm.strip().lower())

    prioritas_bersih = []
    for s in saran_prioritas or []:
        sb = _bersihkan_teks_saran(s)
        if sb:
            prioritas_bersih.append(sb)

    def _ambil_segar(daftar: List[str], sudah_dipilih: set) -> Optional[str]:
        calon = []
        for x in daftar:
            xb = _bersihkan_teks_saran(x)
            if xb and xb.lower() not in terpakai and xb.lower() not in sudah_dipilih:
                calon.append(xb)
        return random.choice(calon) if calon else None

    hasil: List[str] = []
    dipilih = set()

    # Slot 1: 1 saran dari agent yang baru saja menjawab
    kandidat_utama = prioritas_bersih + BANK_SARAN_PER_AGENT.get(agent_saat_ini, [])
    random.shuffle(kandidat_utama)
    s1 = _ambil_segar(kandidat_utama, dipilih)
    if s1:
        hasil.append(s1)
        dipilih.add(s1.lower())

    # Slot 2 & 3: Mix dari agent aktif lainnya
    agen_lain = [a for a in agent_aktif if a != agent_saat_ini and a in BANK_SARAN_PER_AGENT]
    random.shuffle(agen_lain)
    for ag in agen_lain:
        if len(hasil) >= 3:
            break
        s_lain = _ambil_segar(BANK_SARAN_PER_AGENT[ag], dipilih)
        if s_lain:
            hasil.append(s_lain)
            dipilih.add(s_lain.lower())

    # Lengkapi sisa slot secara acak dari semua agent aktif
    semua_bank_aktif = []
    for ag in agent_aktif:
        semua_bank_aktif.extend(BANK_SARAN_PER_AGENT.get(ag, []))
    random.shuffle(semua_bank_aktif)

    for s in semua_bank_aktif:
        if len(hasil) >= 3:
            break
        k = s.strip().lower()
        if k not in terpakai and k not in dipilih:
            hasil.append(s.strip())
            dipilih.add(k)

    for s in semua_bank_aktif:
        if len(hasil) >= 3:
            break
        if s.strip().lower() not in dipilih:
            hasil.append(s.strip())
            dipilih.add(s.strip().lower())

    return hasil[:3]