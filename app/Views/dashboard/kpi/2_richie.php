<?php
/* KPI 2 · Frekuensi Penjualan Produk · PIC: Richie
 * Link Tableau ditempel di bagian 'tableau' di bawah. */
return [
    'no' => 2, 'theme' => 'orange', 'icon' => 'bi-bag-check',
    'title' => 'Frekuensi Penjualan Produk', 'short' => 'Produk Terlaris',
    'pic' => 'Richie', 'chart' => 'Bar Chart',
    'desc' => 'Jumlah transaksi dan kuantitas terjual per varian menu.',
    // ================================================================
    //  >>> TEMPEL LINK TABLEAU DI SINI <<<
    //  Tempel LINK-nya (bukan embed code) di antara tanda kutip ' '.
    //  Boleh link dari address bar profil Tableau, atau dari Share > Link.
    //  Punya lebih dari 1 chart? Tambah baris baru dengan format yang sama.
    // ================================================================
    'tableau' => [
        'https://public.tableau.com/app/profile/richie.wisely/viz/Produk_Terlaris/Sheet13?publish=yes',
    ],
    // Grafik mini di bagian atas laporan
    'mini' => [
        'type' => 'hbars', 'caption' => 'Top 5 menu (jumlah transaksi)',
        'labels' => ['Mentai Original', 'Goreng Keju', 'Mentai Reguler', 'Original Premium', 'Mentai Cheese'],
        'values' => [374, 368, 293, 167, 166],
    ],
    'stats' => [
        ['Paket terjual', '2.011', 'dari 1.598 transaksi'],
        ['Paling sering dibeli', '374 transaksi', 'Dimsum Mentai Original'],
        ['Paket terbanyak', '464 paket', 'Dimsum Goreng Keju'],
    ],
    'insights' => [
        'Menurut jumlah transaksi, tiga menu paling sering dibeli adalah Dimsum Mentai Original (374 transaksi), Dimsum Goreng Keju (368) dan Dimsum Mentai Reguler (293).',
        'Kalau dihitung per paket, Goreng Keju justru unggul (464 paket vs 442 Mentai Original) karena pembelinya sering mengambil lebih dari satu paket sekaligus.',
        'Menu Family hampir tidak bergerak: Dimsum Mix Family 1 paket, Dimsum Cheese Family 2 paket. Gyoza Original juga hanya 2 paket.',
    ],
    'reco' => 'Jaga stok bahan untuk tiga menu terlaris, lalu evaluasi menu Family dan Gyoza: ubah porsi/harga atau masukkan ke paket bundling.',
];
