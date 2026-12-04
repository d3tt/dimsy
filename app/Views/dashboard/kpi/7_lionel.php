<?php
/* KPI 7 · Distribusi Penjualan per Lokasi · PIC: Lionel
 * Dua versi chart ditampilkan sebagai tab ('layout' => 'tabs').
 * Versi 1 memakai link "shared", jadi diisi lewat 'path', 'img' dan 'open'. */
return [
    'no' => 7, 'theme' => 'orange', 'icon' => 'bi-geo-alt',
    'title' => 'Distribusi Penjualan per Lokasi', 'short' => 'Lokasi',
    'pic' => 'Lionel', 'chart' => 'Pie Chart',
    'desc' => 'Perbandingan persentase pendapatan cabang Stand SP dan Batu Aji.',
    'layout' => 'tabs',
    'tableau' => [
        ['label' => 'Versi 1', 'path' => 'shared/QQXJR6PK6', 'img' => 'QQ/QQXJR6PK6', 'open' => 'https://public.tableau.com/shared/QQXJR6PK6', 'filter' => 'publish=yes', 'lang' => 'en-GB', 'ratio' => 0.75, 'min' => 600, 'max' => 720],
        ['label' => 'Versi 2', 'name' => 'KPIOnelsz/Dashboard3', 'filter' => 'publish=yes', 'lang' => 'en-GB', 'ratio' => 0.75, 'min' => 600, 'max' => 720],
    ],
    // Grafik mini di bagian atas laporan
    'mini' => [
        'foot' => 2, // angka di bawah kartu = isi 'stats' ke-3
        'type' => 'stack', 'caption' => 'Porsi omzet per cabang',
        'labels' => ['Stand SP', 'Batu Aji'],
        'values' => [70.9, 29.1],
    ],
    'stats' => [
        ['Stand SP', '70,9%', 'omzet Rp38,52 jt · 1.147 transaksi'],
        ['Batu Aji', '29,1%', 'omzet Rp15,84 jt · 451 transaksi'],
        ['Pertumbuhan Batu Aji', '+78,6%', 'Rp5,68 jt → Rp10,15 jt (SP +12,2%)'],
    ],
    'insights' => [
        'Stand SP masih menjadi tulang punggung dengan 70,9% omzet.',
        'Batu Aji tumbuh jauh lebih cepat: omzet naik 78,6% di September, sementara Stand SP naik 12,2%.',
        'Catatan data: 22 transaksi September tercatat sebagai " Batu Aji" (dengan spasi di depan). Kalau tidak dibersihkan, chart bisa menampilkan 3 lokasi.',
    ],
    'reco' => 'Tambah alokasi stok dan promosi di Batu Aji untuk menjaga pertumbuhannya, dan rapikan penulisan nama lokasi di data sumber.',
];
