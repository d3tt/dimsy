<?php
/* KPI 1 · Total Pendapatan Penjualan · PIC: Nabila
 * Link Tableau ditempel di bagian 'tableau' di bawah. */
return [
    'no' => 1, 'theme' => 'red', 'icon' => 'bi-cash-stack',
    'title' => 'Total Pendapatan Penjualan', 'short' => 'Pendapatan',
    'pic' => 'Nabila', 'chart' => 'Bar Chart',
    'desc' => 'Akumulasi pendapatan kotor penjualan dimsum per periode.',
    // ================================================================
    //  >>> TEMPEL LINK TABLEAU DI SINI <<<
    //  Tempel LINK-nya (bukan embed code) di antara tanda kutip ' '.
    //  Boleh link dari address bar profil Tableau, atau dari Share > Link.
    //  Punya lebih dari 1 chart? Tambah baris baru dengan format yang sama.
    // ================================================================
    'tableau' => [
        'https://public.tableau.com/views/Dimsy/Dashboard1',
    ],
    // Grafik mini di bagian atas laporan
    'mini' => [
        'type' => 'bars', 'caption' => 'Omzet per minggu (Rp jt)',
        'labels' => ['Agu 1', 'Agu 3', 'Agu 4', 'Agu 5', 'Sep 1', 'Sep 2', 'Sep 3', 'Sep 4', 'Sep 5'],
        'values' => [6.12, 4.37, 10.37, 2.97, 8.58, 6.13, 7.96, 6.23, 1.64],
    ],
    'stats' => [
        ['Total omzet', 'Rp54,36 jt', '2 Agustus – 30 September 2026'],
        ['Omzet September', 'Rp30,52 jt', '+28,0% dari Agustus (Rp23,84 jt)'],
        ['Minggu terbaik', 'Rp10,37 jt', 'Agustus minggu ke-4 · 292 transaksi'],
    ],
    'insights' => [
        'Omzet September naik 28% dibanding Agustus, dari Rp23,84 jt menjadi Rp30,52 jt.',
        'Kenaikan itu terutama datang dari jumlah hari jualan yang naik dua kali lipat (12 → 24 hari). Omzet rata-rata per hari jualan justru turun dari Rp1,99 jt menjadi Rp1,27 jt.',
        'Puncak mingguan ada di minggu ke-4 Agustus (Rp10,37 jt), hampir dua kali minggu lainnya.',
    ],
    'reco' => 'Pantau omzet per hari jualan, bukan hanya total bulanan, supaya tambahan hari jualan tidak menutupi turunnya penjualan harian.',
];
