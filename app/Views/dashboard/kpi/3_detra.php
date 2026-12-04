<?php
/* KPI 3 · Tren Penjualan Berdasarkan Waktu · PIC: Detra
 *
 * Contoh pengisian chart Tableau:
 *   'name'  => 'NamaWorkbook/NamaSheet'  (dari embed code, param "name")
 *   'title' => judul kecil di atas chart
 *   'ratio' => tinggi / lebar, 'min' & 'max' => batas tinggi chart (px)
 * 'layout' => 'stack' menampilkan semua chart berurutan ke bawah,
 *             'tabs'  menampilkannya sebagai tab (lihat 7_lionel.php).
 */
return [
    'no' => 3, 'theme' => 'orange', 'icon' => 'bi-graph-up',
    'title' => 'Tren Penjualan Berdasarkan Waktu', 'short' => 'Tren Waktu',
    'pic' => 'Detra', 'chart' => 'Line Chart',
    'desc' => 'Pola naik-turun penjualan dari waktu ke waktu (harian dan per hari dalam seminggu).',
    'layout' => 'stack',
    'tableau_full' => 'https://public.tableau.com/views/KPI-d/TrenPenjualanBerdasarkanWaktu',
    'tableau' => [
        ['label' => 'Tren Harian', 'title' => 'Tren Omzet Harian (Agustus–September 2026)', 'name' => 'KPI-d/TrenHarian', 'filter' => 'publish=yes', 'ratio' => 0.5, 'min' => 420, 'max' => 560],
        ['label' => 'Pola Hari', 'title' => 'Rata-rata Omzet per Hari dalam Seminggu', 'name' => 'KPI-d/PolaHari', 'filter' => 'publish=yes', 'ratio' => 0.5, 'min' => 420, 'max' => 560],
    ],
    // Grafik mini di bagian atas laporan (versi kecil dari chart 3.1 Tren Harian)
    'mini' => [
        'type' => 'area', 'caption' => 'Omzet harian · 2 Agu – 30 Sep',
        'values' => [4423000, 1701000, 2760000, 1610000, 3055000, 3435000, 2097000, 595000, 668000, 521000, 1700000, 1274000,
                     489000, 284000, 683000, 514000, 3297000, 3311000, 782000, 2977000, 486000, 1880000, 333000, 343000,
                     508000, 2196000, 4134000, 443000, 472000, 342000, 305000, 561000, 2170000, 2377000, 1266000, 369000],
    ],
    'stats' => [
        ['Hari terkuat', 'Rp3,10 jt', 'rata-rata omzet per hari Minggu'],
        ['Sesi pagi', '67,7%', 'dari omzet · 1.100 transaksi'],
        ['Tanggal tertinggi', 'Rp4,42 jt', 'Minggu, 2 Agustus 2026'],
    ],
    'insights' => [
        'Akhir pekan paling ramai: hari Minggu rata-rata Rp3,10 jt per hari dan Sabtu Rp1,92 jt. Kamis paling sepi (Rp450 rb per hari).',
        'Omzet harian naik-turun tajam: puncaknya 2 Agustus (Rp4,42 jt) dan 20 September (Rp4,13 jt), keduanya hari Minggu.',
        'Sesi pagi menyumbang 67,7% omzet (Rp36,82 jt), sesi sore 32,3%.',
        'Agustus tidak punya data minggu ke-2, jadi ada celah tanggal di awal tren harian.',
    ],
    'reco' => 'Fokuskan stok dan tenaga di Sabtu–Minggu pagi, dan coba promo khusus untuk hari Kamis–Jumat yang sepi.',
];
