<?php
/* KPI 5 · Performa Penjualan Produk · PIC: Fatinah */
return [
    'no' => 5, 'theme' => 'yellow', 'icon' => 'bi-pie-chart',
    'title' => 'Performa Penjualan Produk', 'short' => 'Kontribusi Menu',
    'pic' => 'Fatinah', 'chart' => 'Pie Chart',
    'desc' => 'Proporsi kontribusi tiap kategori dan menu terhadap total penjualan.',
    'tableau' => [
        ['label' => 'Performa per Kategori', 'name' => 'KPIvisdatfrd/KPI-PerformaPenjualanProduk', 'filter' => 'publish=yes', 'ratio' => 0.641, 'min' => 520, 'max' => 640],
    ],
    // Grafik mini di bagian atas laporan
    'mini' => [
        'foot' => 2, // angka di bawah kartu = isi 'stats' ke-3
        'type' => 'pie', 'caption' => 'Porsi omzet per kategori',
        'labels' => ['Premium', 'Reguler', 'Favorit Goreng', 'Family'],
        'values' => [42.9, 32.5, 21.8, 2.9],
    ],
    'stats' => [
        ['Premium Series', '42,9%', 'omzet Rp23,30 jt'],
        ['Reguler Series', '32,5%', 'Favorit Goreng 21,8%'],
        ['Menu penyumbang terbesar', '24,4%', 'Dimsum Mentai Original · Rp13,28 jt'],
    ],
    'insights' => [
        'Premium Series menjadi sumber omzet terbesar (42,9%), disusul Reguler Series (32,5%) dan Favorit Goreng (21,8%).',
        'Favorit Goreng paling sering dibeli per paket, tapi harganya lebih rendah sehingga kontribusi omzetnya hanya 21,8%.',
        'Family Series hanya 2,9% omzet (20 paket).',
    ],
    'reco' => 'Pertahankan Mentai Original sebagai menu andalan, dan pakai Favorit Goreng sebagai pemancing untuk paket bersama Premium Series.',
];
