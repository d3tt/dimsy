<?php
/* KPI 6 · Margin Keuntungan · PIC: Eiric */
return [
    'no' => 6, 'theme' => 'red', 'icon' => 'bi-graph-up-arrow',
    'title' => 'Margin Keuntungan', 'short' => 'Margin',
    'pic' => 'Eiric', 'chart' => 'Line Chart',
    'desc' => 'Persentase laba bersih terhadap pendapatan penjualan.',
    'tableau' => [
        ['label' => 'Margin Keuntungan', 'name' => 'CHARTMAIN/Dashboard2', 'ratio' => 0.75, 'min' => 600, 'max' => 720],
    ],
    // Grafik mini di bagian atas laporan
    'mini' => [
        'foot' => 2, // angka di bawah kartu = isi 'stats' ke-3
        'type' => 'bars', 'caption' => 'Margin bersih per bulan (%)', 'show_values' => true, 'unit' => '%',
        'labels' => ['Agustus', 'September'],
        'values' => [23.3, 29.2],
    ],
    'stats' => [
        ['Margin bersih', '26,6%', 'laba bersih Rp14,47 jt'],
        ['Agustus → September', '23,3% → 29,2%', 'naik 5,9 poin'],
        ['Margin kotor', '50,1%', 'setelah biaya bahan baku'],
    ],
    'insights' => [
        'Setelah biaya bahan baku, margin kotor sekitar 50% (Rp27,25 jt). Biaya tetap Rp12,78 jt memotong hampir separuh laba kotor itu.',
        'Margin bersih naik 5,9 poin di September karena omzet naik sementara biaya tetap sedikit turun (Rp6,44 jt → Rp6,34 jt).',
        'Margin kotor per produk tertinggi: Dimsum Goreng Mentai isi 3 (61,4%). Terendah: Dimsum Original Reguler paket B isi 8 (33,5%).',
    ],
    'reco' => 'Tinjau harga atau resep Dimsum Original Reguler paket B, dan dorong penjualan menu bermargin tinggi seperti Goreng Mentai dan Mentai Spicy.',
];
