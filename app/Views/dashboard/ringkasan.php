<?php
/* Isi bagian atas laporan (overview).
 * Angka dihitung dari database `dimsy` (fix_data_penjualan_produk, rekap_keuangan, hpp_produk_aktual). */
return [
    'periode'      => '2 Agustus – 30 September 2026',

    // Kalimat pembuka. **teks** = dicetak tebal.
    'pembuka' => 'Selama dua bulan, Dapoyumya mencatat **1.598 transaksi** dengan omzet **Rp54,36 jt** dan laba bersih **Rp14,47 jt** (margin 26,6%). Ada tiga hal yang perlu Ibu perhatikan:',

    // Sorotan: [jenis (warn|good), ikon, teks, link ke KPI]
    'sorotan' => [
        ['warn', 'bi-arrow-down-right', 'Omzet per hari jualan turun 36% di September', '#kpi-1'],
        ['warn', 'bi-calendar-x',       'Kamis–Jumat paling sepi',                     '#kpi-3'],
        ['good', 'bi-graph-up-arrow',   'Batu Aji tumbuh 78,6%',                        '#kpi-7'],
    ],
];
