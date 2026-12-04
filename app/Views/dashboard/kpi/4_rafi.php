<?php
/* KPI 4 · Rata-rata Nilai Penjualan (AOV) · PIC: Rafi
 * Link Tableau ditempel di bagian 'tableau' di bawah. */
return [
    'no' => 4, 'theme' => 'yellow', 'icon' => 'bi-basket',
    'title' => 'Rata-rata Nilai Penjualan (AOV)', 'short' => 'AOV',
    'pic' => 'Rafi', 'chart' => 'Line Chart',
    'desc' => 'Rata-rata nominal belanja per transaksi.',
    // ================================================================
    //  >>> TEMPEL LINK TABLEAU DI SINI <<<
    //  Tempel LINK-nya (bukan embed code) di antara tanda kutip ' '.
    //  Boleh link dari address bar profil Tableau, atau dari Share > Link.
    //  Punya lebih dari 1 chart? Tambah baris baru dengan format yang sama.
    // ================================================================
    'tableau' => [
        '',
    ],
    // Grafik mini di bagian atas laporan
    'mini' => [
        'type' => 'area', 'caption' => 'Rata-rata belanja per minggu (Rp)',
        'labels' => ['Agu 1', 'Agu 3', 'Agu 4', 'Agu 5', 'Sep 1', 'Sep 2', 'Sep 3', 'Sep 4', 'Sep 5'],
        'values' => [40827, 30775, 35517, 29446, 34589, 34410, 34150, 29652, 37159],
    ],
    'stats' => [
        ['AOV keseluruhan', 'Rp34.018', 'per transaksi'],
        ['Agustus → September', 'Rp34.801 → Rp33.430', 'turun 3,9%'],
        ['Per cabang', 'Batu Aji Rp35.118', 'Stand SP Rp33.586'],
    ],
    'insights' => [
        'Rata-rata belanja stabil di kisaran Rp33–35 rb per transaksi, dengan rata-rata 1,26 paket per transaksi.',
        'AOV sedikit turun di September ketika jumlah transaksi naik (685 → 913).',
        'Pembeli di Batu Aji belanja sedikit lebih banyak per transaksi dibanding Stand SP.',
    ],
    'reco' => 'Naikkan AOV dengan upsell di kasir, misalnya tawaran tambah satu paket Goreng Keju atau paket bundling 2 menu.',
];
