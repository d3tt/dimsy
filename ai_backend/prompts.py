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
    "product_catalog": [
        "Lihat daftar menu di kategori Premium Series beserta harganya",
        "Lihat daftar menu di kategori Reguler Series",
        "Lihat daftar menu kategori Favorit Goreng",
        "Menu apa saja yang harganya di bawah Rp25.000?",
        "Varian menu apa saja yang tersedia dalam kategori Family Series?",
        "Ada berapa total varian menu di katalog Dapoyumya saat ini?",
        "Menu dimsum keju atau mozarella apa saja yang ada di katalog?",
        "Produk mana yang harganya paling terjangkau di katalog saat ini?",
        "Varian isi 6 pcs tersedia untuk menu apa saja?",
        "Menu mentai apa saja yang tersedia beserta pilihan isinya?",
    ],
    "product_diagnosis": [
        "Kenapa performa menu yang aku pilih ini masuk status tersebut?",
        "Menu apa saja yang performanya tinggi dan paling diminati saat ini?",
        "Menu mana saja yang performanya sedang atau stabil?",
        "Menu mana saja yang performanya rendah dan kurang diminati?",
        "Kenapa menu yang laris ini margin kotornya masih di bawah 50%?",
        "Varian mana saja yang penjualannya masih 0 paket?",
        "Top 3 menu paling diminati di kategori Premium Series apa saja?",
        "Top 3 menu paling diminati di kategori Reguler Series apa saja?",
        "Menu kategori Favorit Goreng mana yang performanya paling menonjol?",
        "Apa penyebab tren penjualan menu ini naik atau turun dari Agustus ke September?",
        "Kenapa menu dengan performa rendah perlu dievaluasi dulu sebelum dihapus?",
        "Strategi apa yang cocok untuk menaikkan menu yang performanya masih sedang?",
    ],
    "product_simulate": [
        "Apakah rekomendasi harga jual dari simulasi ini sudah ideal untuk pelanggan?",
        "Kalau ukuran isinya dinaikkan ke 10 pcs, berapa perkiraan harga dan labanya?",
        "Kalau ukuran isinya dibuat 8 pcs, berapa estimasi HPP dan harga jualnya?",
        "Bagaimana dampak kenaikan HPP terhadap margin hasil simulasi ini?",
        "Apakah margin hasil simulasi ini masih aman kalau dikasih potongan harga 10%?",
        "Berapa laba kotor per paket jika harga jual dibulatkan ke bawah Rp1.000?",
        "Kalau dibandingkan dengan ukuran eksisting, apakah harga ukuran baru ini lebih hemat per pcs?",
        "Batas harga jual paling rendah yang masih aman untuk ukuran simulasi ini berapa?",
        "Kalau target margin ingin dijaga di atas 55%, harga jual idealnya jadi berapa?",
        "Ukuran isi berapa pcs yang paling menarik untuk paket yang lebih besar?",
        "Apakah HPP per pcs untuk ukuran baru ini lebih efisien dari paket kecil?",
        "Berapa selisih laba per paket kalau harga jual dinaikkan Rp2.000?",
        "Kalau buat varian Mentai Cheese Premium isi 12 pcs, estimasi harganya berapa?",
        "Bagaimana cara memposisikan harga ukuran baru ini agar tidak mematikan paket reguler?",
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
    "marketing_bundling": [
        "Rekomendasi 5 paket bundling terbaik untuk menaikkan penjualan apa ya?",
        "Kalau Paket Bundling 1 dikasih diskon 10%, berapa harga promo dan margin-nya?",
        "Berapa batas diskon maksimal yang aman untuk Paket Bundling 2?",
        "Kenapa Paket Bundling 1 lebih unggul dibanding Paket Bundling 2?",
        "Produk apa saja yang paling menguntungkan untuk dijadikan paket bundling?",
        "Kalau aku gabungkan Dimsum Mentai Original dan Dimsum Goreng Keju, laba kotornya berapa?",
        "Apakah Paket Bundling 1 masih aman kalau dikasih diskon 15%?",
        "Bagaimana dampak perubahan harga jual terhadap peringkat paket bundling?",
    ],
    "marketing_promo": [
        "Berapa rata-rata nilai belanja pelanggan (AOV) per transaksi saat ini?",
        "Bagaimana aturan promo aktif Dapoyumya saat ini?",
        "Produk apa saja yang paling sering dibeli bersamaan dalam satu transaksi?",
        "Kalau minimum belanja Rp50.000 dengan diskon 5%, berapa transaksi yang lolos cek margin?",
        "Kalau minimum belanja Rp100.000 dengan diskon 10%, berapa transaksi yang lolos penuh?",
        "Menu apa saja yang paling aman diberi diskon tanpa merusak batas margin?",
        "Berapa batas diskon maksimal yang aman untuk menu terlaris saat ini?",
        "Kenapa AOV tidak dijadikan satu-satunya penentu kelayakan promo?",
    ],
    "marketing_event": [
        "Menu apa saja yang paling cocok dipromosikan untuk kampanye akhir pekan?",
        "Menu apa yang paling menguntungkan saat momen gajian (Payday)?",
        "Bagaimana perkiraan kebutuhan penjualan dan ide promo untuk minggu depan?",
        "Momen promo apa saja yang terdeteksi dalam 7 hari ke depan?",
        "Menu apa saja yang paling laris saat momen Tanggal Kembar?",
        "Apakah sudah ada data historis penjualan untuk kampanye Ramadan?",
        "Menu apa yang margin-nya paling tinggi di momen akhir pekan?",
        "Ide kampanye promo apa yang paling pas untuk akhir pekan ini?",
    ],
    "inventory_stok": [
        "Bahan baku apa saja yang saat ini berstatus Kritis dan harus segera dibeli?",
        "Bahan baku apa saja yang berstatus Waspada dan mulai mendekati batas minimum?",
        "Bahan baku kategori kemasan apa saja yang stoknya sedang menipis?",
        "Berapa sisa stok daging ayam dan kulit dimsum di gudang saat ini?",
        "Bahan baku mana yang stoknya paling aman di gudang saat ini?",
        "Dari semua bahan Kritis saat ini, mana yang paling mendesak untuk direstok duluan?",
        "Tampilkan ringkasan seluruh bahan baku yang bermasalah (Kritis dan Waspada)",
        "Berapa sisa stok Box Packaging Size M dan batas minimumnya?",
    ],
    "inventory_dampak": [
        "Kalau Box Packaging Size M habis, varian menu apa saja yang terdampak?",
        "Kalau Kulit Dimsum Premium habis, berapa banyak menu yang tidak bisa dijual?",
        "Kalau Daging Paha Giling (Reguler) habis, menu apa saja yang terdampak?",
        "Kalau Saus Keju Special habis, varian menu mana saja yang terpengaruh?",
        "Kalau Daun Bawang habis, menu apa saja yang ikut terdampak?",
        "Kalau Mayonnaise Kewpie habis, menu apa saja yang terdampak?",
        "Kenapa bahan yang sedang aku pilih ini memengaruhi banyak varian menu?",
        "Apakah bahan yang sedang dibuka ini berstatus Kritis atau Waspada saat ini?",
    ],
    "inventory_alokasi": [
        "Produksi hari ini 461 pcs, bagaimana pembagian ideal ke Stand SP dan Batu Aji?",
        "Kalau besok diperkirakan ramai (1,5x) dengan produksi 600 pcs, bagaimana alokasinya?",
        "Kalau produksi 300 pcs saat kondisi sepi (0,8x), bagaimana pembagian ke SP dan Batu Aji?",
        "Bagaimana alokasi produksi 461 pcs jika difokuskan khusus untuk Stand SP saja?",
        "Bagaimana alokasi produksi 300 pcs jika difokuskan khusus untuk Stand Batu Aji saja?",
        "Bahan baku apa saja yang sisanya turun di bawah minimum dari rencana alokasi ini?",
        "Kenapa porsi alokasi Stand SP lebih besar dibanding Stand Batu Aji?",
        "Kalau produksi dinaikkan ke 1.000 pcs saat ramai, bahan apa yang harus segera dibeli?",
    ],
    "sales": [
        "Bagaimana perbandingan omzet Agustus dan September 2026?",
        "Bandingkan penjualan Stand Batu Aji dan Stand SP",
        "Produk terlaris di Stand SP apa saja?",
        "Telusuri riwayat penjualan tanggal 20 September 2026",
        "Prediksi penjualan Stand SP tanggal 3 Oktober 2026",
    ],
    "sales_perbandingan": [
        "Bagaimana perbandingan omzet Agustus dan September 2026?",
        "Bandingkan performa penjualan Stand SP dan Stand Batu Aji secara keseluruhan",
        "Cabang mana yang rata-rata omzet hariannya lebih tinggi pada bulan September?",
        "Cabang mana yang rata-rata nilai per transaksinya lebih besar?",
        "Apakah omzet bulan September 2026 naik atau turun dibanding Agustus 2026?",
        "Bandingkan penjualan Stand SP dan Stand Batu Aji khusus bulan Agustus 2026",
        "Bandingkan penjualan Stand SP dan Stand Batu Aji khusus bulan September 2026",
        "Cabang mana yang jumlah hari bukanya lebih banyak selama Agustus–September 2026?",
    ],
    "sales_riwayat": [
        "Telusuri riwayat penjualan tanggal 20 September 2026",
        "Menu apa saja yang paling sering dibeli bersama Dimsum Mentai Original?",
        "Menu apa saja yang paling sering dibeli bersama Dimsum Goreng Keju?",
        "Bagaimana rincian omzet Stand SP dan Batu Aji pada tanggal yang sedang aku pilih?",
        "Telusuri riwayat penjualan tanggal 15 September 2026",
        "Telusuri riwayat penjualan tanggal 30 September 2026",
        "Menu apa yang paling banyak terjual pada tanggal yang sedang dibuka ini?",
        "Menu apa yang sering dibeli satu transaksi dengan Dimsum Original Premium?",
    ],
    "sales_terlaris": [
        "Top 5 produk terlaris di Stand SP selama Agustus–September 2026 apa saja?",
        "Top 5 produk terlaris di Stand Batu Aji selama Agustus–September 2026 apa saja?",
        "Top 5 menu terlaris di seluruh cabang pada bulan September 2026 apa saja?",
        "Top 5 menu terlaris di seluruh cabang pada bulan Agustus 2026 apa saja?",
        "Menu apa yang paling banyak menyumbang omzet di Stand SP?",
        "Menu apa yang paling banyak menyumbang omzet di Stand Batu Aji?",
        "Apakah menu juara 1 di Stand SP dan Stand Batu Aji sama atau berbeda?",
        "Top 3 menu terlaris di Stand SP khusus bulan September 2026 apa saja?",
    ],
    "sales_prediksi": [
        "Prediksi penjualan Stand SP tanggal 3 Oktober 2026",
        "Prediksi penjualan Stand Batu Aji tanggal 3 Oktober 2026",
        "Prediksi penjualan Stand SP tanggal 1 Oktober 2026",
        "Prediksi penjualan Stand Batu Aji tanggal 4 Oktober 2026",
        "Menu apa yang diperkirakan paling laris dari hasil prediksi ini?",
        "Bandingkan perkiraan permintaan hari kerja dan akhir pekan di Stand SP",
        "Seberapa jauh perbedaan hasil prediksi ini dibanding rata-rata historisnya?",
        "Berapa estimasi omzet harian Stand Batu Aji untuk akhir pekan 3 Oktober 2026?",
    ],
    "foodwaste_bahan": [
        "Jika 500 gram daging ayam terbuang, berapa estimasi kerugiannya?",
        "Jika 1 kg daging paha giling terbuang, berapa kerugiannya?",
        "Jika 250 gram mayonnaise kewpie terbuang, berapa estimasi kerugiannya?",
        "Jika 50 pcs kulit dimsum terbuang, berapa kerugian biayanya?",
        "Jika 500 gram saus keju dan 200 gram daun bawang terbuang, total ruginya berapa?",
        "Kenapa bahan yang sedang aku hitung ini masuk tingkat kerugian tersebut?",
        "Bahan baku apa yang paling besar dampak kerugiannya kalau terbuang?",
        "Bagaimana cara menekan pemborosan untuk bahan yang sedang aku cek ini?",
    ],
    "foodwaste_produk": [
        "Jika 5 paket Dimsum Mentai Original isi 4 pcs terbuang, berapa kerugian HPP-nya?",
        "Jika 3 paket Dimsum Original Premium isi 6 pcs tidak terjual, berapa ruginya?",
        "Jika 10 pcs Dimsum Goreng Keju gagal produksi, berapa biaya yang terbuang?",
        "Jika 2 paket Dimsum Spicy Cheese Family isi 16 pcs terbuang, berapa kerugiannya?",
        "Dari hasil perhitungan ini, komponen HPP mana yang paling besar terbuang?",
        "Berapa potensi nilai jual yang ikut hilang dari produk terbuang ini?",
        "Menu apa saja yang kerugian HPP per paketnya paling besar jika terbuang?",
        "Bagaimana cara mengurangi sisa tidak terjual pada menu yang sedang aku cek ini?",
    ],
    "foodwaste_rekomendasi": [
        "Bagaimana strategi utama mengurangi risiko food waste di Dapoyumya?",
        "Bahan baku apa saja yang paling berisiko menimbulkan kerugian food waste?",
        "Varian menu apa saja yang paling berisiko tinggi jika tidak terjual?",
        "Bagaimana cara mengurangi pemborosan pada daging ayam di dapur?",
        "Bagaimana cara mengurangi sisa tidak terjual pada Dimsum Mentai Original?",
        "Kenapa penerapan FEFO penting untuk bahan baku berbiaya tinggi?",
        "Menu ber-HPP tinggi mana saja yang batch produksinya perlu paling dijaga?",
        "Langkah pencatatan harian apa yang paling efektif untuk menekan food waste?",
    ],
    "recipe": [
        "Apa saja bahan dan takaran untuk Dimsum Original Premium isi 6 pcs?",
        "Berapa kebutuhan bahan baku untuk membuat 100 pcs Dimsum Mentai Original?",
        "Berapa paket maksimal Dimsum Original Premium isi 6 pcs yang bisa dibuat dari stok gudang?",
        "Stok saya daging ayam 2 kg dan kulit dimsum 150 pcs, bisa buat dimsum berapa?",
    ],
    "recipe_beranda": [
        "Menu apa saja yang kapasitas produksinya paling banyak hari ini?",
        "Menu mana saja yang saat ini belum bisa diproduksi karena stok habis?",
        "Bahan baku apa yang paling sering jadi pembatas produksi hari ini?",
        "Berapa paket maksimal Dimsum Original Premium isi 6 pcs yang bisa dibuat hari ini?",
        "Berapa paket maksimal Dimsum Mentai Original isi 4 pcs yang bisa dibuat hari ini?",
        "Menu kategori Favorit Goreng mana yang paling siap diproduksi hari ini?",
        "Menu kategori Family Series mana yang stok bahannya paling aman hari ini?",
        "Kenapa sebagian menu kapasitas produksinya terbatas hari ini?",
    ],
    "recipe_produksi": [
        "Apa saja bahan dan takaran standar untuk menu yang sedang aku pilih ini?",
        "Kalau target produksinya dinaikkan jadi 50 paket, apakah stok gudang masih cukup?",
        "Bahan apa yang paling dulu habis kalau aku produksi menu ini dalam jumlah banyak?",
        "Berapa kebutuhan daging ayam dan kulit dimsum untuk membuat 100 pcs menu ini?",
        "Kenapa status rencana produksi ini butuh restok atau belum cukup?",
        "Berapa minimal tambahan stok bahan pembatas supaya bisa nambah 10 paket lagi?",
        "Bandingkan kebutuhan bahan untuk 20 paket dan 50 paket menu ini",
        "Apakah bahan kemasan untuk target produksi ini sudah mencukupi?",
    ],
    "recipe_simulasi": [
        "Dari hasil simulasi stok manual ini, bahan mana yang paling membatasi produksi?",
        "Kalau stok daging ayamnya ditambah 1 kg lagi, bisa nambah jadi berapa paket?",
        "Kalau stok kulit dimsumnya ditambah 100 pcs lagi, kapasitas produksinya jadi berapa?",
        "Stok saya daging ayam 2 kg dan kulit dimsum 150 pcs, bisa buat dimsum berapa?",
        "Stok saya daging ayam 500 gram dan kulit dimsum 80 pcs, bisa bikin berapa paket?",
        "Bahan pelengkap apa saja yang tetap harus disiapkan selain bahan yang aku masukkan tadi?",
        "Bagaimana cara memaksimalkan sisa bahan yang masih banyak di hasil simulasi ini?",
        "Kalau pakai stok manual tadi untuk Dimsum Mentai Original isi 4 pcs, bisa jadi berapa paket?",
    ],
    "recipe_stok": [
        "Bahan baku apa saja yang stoknya sedang menipis di bawah batas minimum?",
        "Bahan baku mana yang stoknya paling aman saat ini?",
        "Bahan apa yang paling mendesak untuk segera dibelanjakan sebelum produksi?",
        "Berapa stok daging ayam dan kulit dimsum yang tersedia saat ini?",
        "Berapa stok saus mentai dan keju yang tersisa saat ini?",
        "Bahan kemasan apa saja yang stoknya mulai mendekati batas minimum?",
        "Ada berapa total bahan baku yang tercatat untuk produksi resep Dapoyumya?",
        "Kalau bahan yang menipis tidak segera ditambah, menu apa yang paling terpengaruh?",
    ],
    "sentiment": [
        "Bagaimana ringkasan sentimen ulasan pelanggan Dapoyumya saat ini?",
        "Aspek atau produk apa yang paling banyak mendapat keluhan pelanggan?",
        "Apa rekomendasi evaluasi prioritas dari ulasan pelanggan saat ini?",
        "Bagaimana perbandingan ulasan pelanggan Stand SP dan Stand Batu Aji?",
        "Kategori produk mana yang tingkat keluhan negatifnya paling tinggi?",
        "Menu apa saja yang paling sering mendapat pujian positif dari pelanggan?",
        "Apa keluhan utama pelanggan terkait kemasan dan bagaimana cara memperbaikinya?",
        "Bagaimana penilaian pelanggan terhadap rasa dan saus dimsum saat ini?",
        "Produk mana saja yang keluhan negatifnya sudah melewati batas 25%?",
        "Langkah apa yang paling cepat dilakukan agar ulasan netral naik jadi positif?",
        "Bagaimana cara membalas pelanggan yang kecewa agar tetap mau beli lagi?",
        "Aspek pelayanan atau porsi mana yang paling perlu diperhatikan saat ini?",
        "Apakah ada perbedaan pola keluhan antara kategori Family Series dan Premium Series?",
        "Dari hasil ulasan ini, menu apa yang paling aman dijadikan andalan promosi?",
    ],
    "sentiment_uji": [
        "Kenapa ulasan yang baru aku uji masuk kategori sentimen tersebut?",
        "Bagaimana cara membalas pelanggan yang menulis ulasan ini?",
        "Langkah perbaikan cepat apa yang cocok untuk ulasan yang baru diuji?",
        "Kalau pelanggan menulis 'enak tapi porsinya dikit', masuk sentimen apa?",
        "Kalau pelanggan menulis 'saus mentainya tumpah dan box penyok', masuk sentimen apa?",
        "Kalau pelanggan menulis 'rasanya biasa aja tapi masih oke', masuk sentimen apa?",
        "Apakah ulasan yang baru diuji ini perlu segera ditindaklanjuti ke tim dapur?",
        "Kata atau bagian mana dari ulasan ini yang paling memengaruhi hasil sentimennya?",
        "Bagaimana cara menjaga agar pelanggan yang memberi ulasan netral naik jadi positif?",
        "Kalau pelanggan komplain dimsum dingin saat sampai, respon terbaiknya gimana?",
    ],
    "sentiment_ringkasan": [
        "Bagaimana ringkasan sentimen ulasan pelanggan Dapoyumya saat ini?",
        "Aspek apa yang paling banyak mendapat keluhan pelanggan?",
        "Produk mana saja yang keluhan negatifnya sudah melewati batas 25%?",
        "Bagaimana perbandingan sentimen pelanggan Stand SP dan Stand Batu Aji?",
        "Kategori produk mana yang tingkat keluhan negatifnya paling tinggi?",
        "Apa rekomendasi evaluasi prioritas dari rekap ulasan saat ini?",
        "Aspek pelayanan atau kemasan mana yang paling perlu dibenahi duluan?",
        "Apakah ada perbedaan pola keluhan antara Premium Series dan Reguler Series?",
        "Dari rekap ulasan ini, kategori mana yang performanya paling baik?",
        "Berapa persentase ulasan positif, netral, dan negatif secara keseluruhan?",
    ],
    "sentiment_ulasan": [
        "Menu apa saja yang paling sering mendapat pujian positif dari pelanggan?",
        "Apa keluhan utama pelanggan terkait kemasan di daftar ulasan?",
        "Bagaimana penilaian pelanggan terhadap rasa dan saus dimsum di ulasan?",
        "Keluhan apa saja yang paling sering muncul dari pelanggan Stand SP?",
        "Keluhan apa saja yang paling sering muncul dari pelanggan Stand Batu Aji?",
        "Dari daftar ulasan yang ada, menu apa yang paling aman dijadikan andalan promosi?",
        "Apakah banyak pelanggan yang mengeluhkan porsi atau ukuran dimsum?",
        "Apa pujian yang paling sering ditulis pelanggan untuk produk Dapoyumya?",
        "Keluhan terkait pelayanan apa saja yang tercatat di daftar ulasan?",
        "Produk mana yang paling banyak diulas oleh pelanggan sejauh ini?",
    ],
}

_KATA_TEKNIS_TERLARANG = re.compile(
    r"\b(ga|genetic|evolutionary|algoritma|algorithm|expert\s*system|dfs|bfs|ann|fuzzy|fitness|kromosom|epoch|sku|dummy|tool|tools|langgraph|langchain|tf-idf|tfidf|naive\s*bayes)\b",
    re.IGNORECASE,
)


def _norm_kunci_saran(teks: str) -> str:
    """Normalisasi kunci perbandingan pertanyaan agar tanda baca tidak memicu duplikat."""
    return re.sub(r"\s+", " ", re.sub(r"[?!.,\"']+", "", str(teks or "").lower())).strip()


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
    t = re.sub(r"(?<=\d)[\u00a0\u2007\u2009\u200a\u202f](?=\d{3}\b)", ".", t)
    t = re.sub(r"[\u00a0\u2007\u2009\u200a\u202f]", " ", t)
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
    Menghasilkan hingga 3 saran pertanyaan yang diacak setiap giliran,
    bersih dari nomor & istilah teknis, menghindari saran yang baru saja tampil,
    dan TIDAK pernah memunculkan ulang pertanyaan yang sudah pernah ditanyakan.
    """
    riwayat = riwayat or []
    sudah_ditanya = set()
    baru_ditampilkan = set()

    for idx, item in enumerate(riwayat):
        if item.get("pertanyaan"):
            sudah_ditanya.add(_norm_kunci_saran(item["pertanyaan"]))
        if idx >= len(riwayat) - 4:
            for s in item.get("saran_lanjutan", []) or []:
                baru_ditampilkan.add(_norm_kunci_saran(s))

    if p_norm:
        sudah_ditanya.add(_norm_kunci_saran(p_norm))

    terpakai = sudah_ditanya | baru_ditampilkan

    prioritas_bersih: List[str] = []
    for s in saran_prioritas or []:
        sb = _bersihkan_teks_saran(s)
        if sb:
            prioritas_bersih.append(sb)

    def _ambil_segar(daftar: List[str], blokir: set, sudah_dipilih: set) -> Optional[str]:
        calon = []
        for x in daftar:
            xb = _bersihkan_teks_saran(x)
            k = _norm_kunci_saran(xb)
            if xb and k not in blokir and k not in sudah_dipilih:
                calon.append(xb)
        return random.choice(calon) if calon else None

    hasil: List[str] = []
    dipilih = set()

    # Slot 1: 1 saran segar dari hasil LLM atau bank agent yang sedang aktif
    kandidat_utama = prioritas_bersih + list(BANK_SARAN_PER_AGENT.get(agent_saat_ini, []))
    random.shuffle(kandidat_utama)
    s1 = _ambil_segar(kandidat_utama, terpakai, dipilih)
    if s1:
        hasil.append(s1)
        dipilih.add(_norm_kunci_saran(s1))

    # Slot 2 & 3: Mix dari agent aktif lainnya (bila mode multi-agent)
    agen_lain = [a for a in agent_aktif if a != agent_saat_ini and a in BANK_SARAN_PER_AGENT]
    random.shuffle(agen_lain)
    for ag in agen_lain:
        if len(hasil) >= 3:
            break
        s_lain = _ambil_segar(BANK_SARAN_PER_AGENT[ag], terpakai, dipilih)
        if s_lain:
            hasil.append(s_lain)
            dipilih.add(_norm_kunci_saran(s_lain))

    # Lengkapi sisa slot secara acak (hindari sudah_ditanya & baru_ditampilkan)
    semua_kandidat = list(prioritas_bersih)
    for ag in agent_aktif:
        semua_kandidat.extend(BANK_SARAN_PER_AGENT.get(ag, []))
    random.shuffle(semua_kandidat)

    for s in semua_kandidat:
        if len(hasil) >= 3:
            break
        sb = _bersihkan_teks_saran(s)
        k = _norm_kunci_saran(sb)
        if sb and k not in terpakai and k not in dipilih:
            hasil.append(sb)
            dipilih.add(k)

    # Fallback bila bank hampir habis: tetap dilarang memunculkan yang sudah pernah ditanyakan
    if len(hasil) < 3:
        random.shuffle(semua_kandidat)
        for s in semua_kandidat:
            if len(hasil) >= 3:
                break
            sb = _bersihkan_teks_saran(s)
            k = _norm_kunci_saran(sb)
            if sb and k not in sudah_ditanya and k not in dipilih:
                hasil.append(sb)
                dipilih.add(k)

    return hasil[:3]