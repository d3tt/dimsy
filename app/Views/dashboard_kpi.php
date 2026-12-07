<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dapoyumya | Dashboard 7 KPI Visdat</title>

    <!-- Ikon Tab Browser Maskot Dimsy -->
    <link rel="icon" type="image/png" href="/img/dimsy_mascot.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        * {
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        body {
            margin: 0;
            background-color: #f8fafc;
            color: #1e293b;
            background-image: radial-gradient(circle at 50% 0%, rgba(254, 215, 170, 0.28) 0%, transparent 60%);
        }

        /* Topbar Navigasi Dashboard */
        .dash-navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid #fed7aa;
            padding: 12px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .dash-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: #740000;
            font-weight: 700;
            font-size: 1.02rem;
        }
        .dash-brand img {
            width: 34px;
            height: 34px;
            object-fit: contain;
        }
        .dash-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn-nav-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 0.78rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-home {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            color: #475569;
        }
        .btn-home:hover {
            background: #f1f5f9;
            color: #1e293b;
        }
        .btn-ai {
            background: linear-gradient(135deg, #b91c1c 0%, #f6731c 65%, #fbbf24 100%);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(246, 115, 28, 0.25);
        }
        .btn-ai:hover {
            transform: translateY(-1px);
            color: #ffffff;
        }

        /* Profil Owner Dropdown */
        .dn-profile-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #ffffff;
            border: 1px solid #fed7aa;
            padding: 4px 6px 4px 12px;
            border-radius: 50px;
            cursor: pointer;
        }
        .dn-profile-menu {
            width: 250px;
            border-radius: 18px;
            border: 1px solid #fed7aa;
            box-shadow: 0 14px 35px rgba(15, 23, 42, 0.10);
            padding: 16px;
            margin-top: 8px !important;
        }

        /* Kontainer Dashboard */
        .dash-container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 28px 24px 60px 24px;
        }

        /* Kartu Panel KPI */
        .kpi-panel {
            background: #ffffff;
            border-radius: 20px;
            padding: 20px 22px;
            height: 100%;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
            display: flex;
            flex-direction: column;
            transition: transform 0.2s ease;
        }
        .kpi-panel:hover {
            transform: translateY(-2px);
        }
        .theme-red { border: 1px solid #fecaca; border-top: 4px solid #b91c1c; }
        .theme-orange { border: 1px solid #fed7aa; border-top: 4px solid #ea580c; }
        .theme-yellow { border: 1px solid #fef08a; border-top: 4px solid #ca8a04; }

        .kpi-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }
        .kpi-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 2px;
        }
        .kpi-subtitle {
            font-size: 0.75rem;
            color: #64748b;
        }
        .kpi-badge {
            font-size: 0.68rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 50px;
            white-space: nowrap;
        }
        .badge-red { background: #fee2e2; color: #b91c1c; }
        .badge-orange { background: #ffedd5; color: #c2410c; }
        .badge-yellow { background: #fef9c3; color: #854d0e; }

        .chart-wrapper {
            position: relative;
            flex: 1;
            min-height: 230px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .chart-wrapper-pie {
            position: relative;
            flex: 1;
            min-height: 220px;
            max-height: 240px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body>

    <!-- Navbar Atas -->
    <header class="dash-navbar">
        <a href="/" class="dash-brand">
            <img src="/img/logo_dapoyumya.png" alt="Logo">
            <span>Dapoyumya • Dashboard KPI</span>
        </a>

        <div class="dash-actions">
            <a href="/" class="btn-nav-pill btn-home">
                <i class="bi bi-house-door"></i> Beranda
            </a>
            <a href="/chat" class="btn-nav-pill btn-ai">
                <i class="bi bi-stars"></i> Tanya Dimsy AI
            </a>

            <!-- Profil Owner -->
            <div class="dropdown">
                <button class="dn-profile-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="fw-semibold small d-none d-sm-inline">Owner</span>
                    <img src="/img/dimsy_mascot.png" class="rounded-circle" style="width: 28px; height: 28px; object-fit: contain; background: #fff7ed;" alt="Owner">
                </button>
                <div class="dropdown-menu dropdown-menu-end dn-profile-menu">
                    <div class="d-flex align-items-center gap-3 pb-3 mb-2 border-bottom">
                        <img src="/img/dimsy_mascot.png" style="width: 42px; height: 42px; object-fit: contain; background: #fff7ed; border-radius: 10px; padding: 4px;" alt="Owner">
                        <div>
                            <div class="fw-bold text-dark" style="font-size: 0.86rem;">Selvia Noveliani</div>
                            <span class="badge rounded-pill" style="background: #fee2e2; color: #b91c1c; font-size: 0.66rem;">Owner Dapoyumya</span>
                        </div>
                    </div>
                    <div class="small text-muted" style="font-size: 0.75rem;">
                        <div><i class="bi bi-shop text-warning me-2"></i>Cabang: Stand SP & Batu Aji</div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Konten Utama: 7 KPI Visualisasi Data -->
    <main class="dash-container">

        <div class="d-flex flex-wrap align-items-center justify-content-between mb-4">
            <div>
                <h4 class="fw-bold mb-1">Dashboard Evaluasi 7 KPI Dapoyumya</h4>
                <p class="text-muted small mb-0">Visualisasi Data Performa Penjualan, Produk, Margin & Distribusi Cabang</p>
            </div>
            <span class="badge rounded-pill px-3 py-2" style="background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa;">
                <i class="bi bi-bar-chart-steps me-1"></i> 7 Indikator Kinerja Utama (KPI)
            </span>
        </div>

        <!-- BARIS 1: KPI 1 (Nabila - Bar Chart) & KPI 2 (Richie - Bar Chart) -->
        <div class="row g-4 mb-4">
            <!-- KPI 1: Nabila -->
            <div class="col-lg-6">
                <div class="kpi-panel theme-red">
                    <div class="kpi-header">
                        <div>
                            <div class="kpi-title">1. Total Pendapatan Penjualan</div>
                            <div class="kpi-subtitle">Akumulasi pendapatan kotor penjualan dimsum (PIC: Nabila)</div>
                        </div>
                        <span class="kpi-badge badge-red"><i class="bi bi-bar-chart-fill me-1"></i>Bar Chart</span>
                    </div>
                    <div class="chart-wrapper">
                        <canvas id="chartKpi1"></canvas>
                    </div>
                </div>
            </div>

            <!-- KPI 2: Richie -->
            <div class="col-lg-6">
                <div class="kpi-panel theme-orange">
                    <div class="kpi-header">
                        <div>
                            <div class="kpi-title">2. Frekuensi Penjualan Produk</div>
                            <div class="kpi-subtitle">Jumlah transaksi / kuantitas terjual per varian menu (PIC: Richie)</div>
                        </div>
                        <span class="kpi-badge badge-orange"><i class="bi bi-bar-chart-fill me-1"></i>Bar Chart</span>
                    </div>
                    <div class="chart-wrapper">
                        <canvas id="chartKpi2"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- BARIS 2: KPI 3 (Detra - Line Chart) & KPI 4 (Rafi - Line Chart) -->
        <div class="row g-4 mb-4">
            <!-- KPI 3: Detra -->
            <div class="col-lg-6">
                <div class="kpi-panel theme-orange">
                    <div class="kpi-header">
                        <div>
                            <div class="kpi-title">3. Tren Penjualan Berdasarkan Waktu</div>
                            <div class="kpi-subtitle">Pola fluktuasi penjualan dari waktu ke waktu (PIC: Detra)</div>
                        </div>
                        <span class="kpi-badge badge-orange"><i class="bi bi-graph-up me-1"></i>Line Chart</span>
                    </div>
                    <div class="chart-wrapper">
                        <canvas id="chartKpi3"></canvas>
                    </div>
                </div>
            </div>

            <!-- KPI 4: Rafi -->
            <div class="col-lg-6">
                <div class="kpi-panel theme-yellow">
                    <div class="kpi-header">
                        <div>
                            <div class="kpi-title">4. Rata-rata Nilai Penjualan (AOV)</div>
                            <div class="kpi-subtitle">Rata-rata nominal belanja per transaksi/hari (PIC: Rafi)</div>
                        </div>
                        <span class="kpi-badge badge-yellow"><i class="bi bi-graph-up me-1"></i>Line Chart</span>
                    </div>
                    <div class="chart-wrapper">
                        <canvas id="chartKpi4"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- BARIS 3: KPI 6 (Eiric - Line Chart) -->
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="kpi-panel theme-red">
                    <div class="kpi-header">
                        <div>
                            <div class="kpi-title">6. Margin Keuntungan</div>
                            <div class="kpi-subtitle">Persentase / nilai laba bersih terhadap pendapatan penjualan (PIC: Eiric)</div>
                        </div>
                        <span class="kpi-badge badge-red"><i class="bi bi-graph-up-arrow me-1"></i>Line Chart</span>
                    </div>
                    <div class="chart-wrapper" style="min-height: 210px;">
                        <canvas id="chartKpi6"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- BARIS 4: KPI 5 (Fatinah - Pie Chart) & KPI 7 (Lionel - Pie Chart) -->
        <div class="row g-4">
            <!-- KPI 5: Fatinah -->
            <div class="col-lg-6">
                <div class="kpi-panel theme-yellow">
                    <div class="kpi-header">
                        <div>
                            <div class="kpi-title">5. Performa Penjualan Produk</div>
                            <div class="kpi-subtitle">Proporsi kontribusi tiap menu terhadap total penjualan (PIC: Fatinah)</div>
                        </div>
                        <span class="kpi-badge badge-yellow"><i class="bi bi-pie-chart-fill me-1"></i>Pie Chart</span>
                    </div>
                    <div class="chart-wrapper-pie">
                        <canvas id="chartKpi5"></canvas>
                    </div>
                </div>
            </div>

            <!-- KPI 7: Lionel -->
            <div class="col-lg-6">
                <div class="kpi-panel theme-orange">
                    <div class="kpi-header">
                        <div>
                            <div class="kpi-title">7. Distribusi Penjualan per Lokasi (% Pendapatan)</div>
                            <div class="kpi-subtitle">Perbandingan persentase pendapatan cabang Stand SP vs Batu Aji (PIC: Lionel)</div>
                        </div>
                        <span class="kpi-badge badge-orange"><i class="bi bi-pie-chart-fill me-1"></i>Pie Chart</span>
                    </div>
                    <div class="chart-wrapper-pie">
                        <canvas id="chartKpi7"></canvas>
                    </div>
                </div>
            </div>
        </div>

    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <!-- Script Kerangka Awal Chart.js (Siap Diisi Data Asli Kelompok) -->
    <script>
        const palette = {
            red: '#b91c1c',
            redSoft: 'rgba(185, 28, 28, 0.15)',
            orange: '#f6731c',
            orangeSoft: 'rgba(246, 115, 28, 0.15)',
            yellow: '#eab308',
            yellowSoft: 'rgba(234, 179, 8, 0.18)',
            amber: '#d97706'
        };

        // 1. KPI Nabila: Total Pendapatan Penjualan (Bar Chart)
        new Chart(document.getElementById('chartKpi1'), {
            type: 'bar',
            data: {
                labels: ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4'],
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: [0, 0, 0, 0], // <-- Nabila tinggal isi datanya di sini
                    backgroundColor: palette.red,
                    borderRadius: 8
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });

        // 2. KPI Richie: Frekuensi Penjualan Produk (Bar Chart)
        new Chart(document.getElementById('chartKpi2'), {
            type: 'bar',
            data: {
                labels: ['Dimsum Ayam', 'Dimsum Mentai', 'Dimsum Udang', 'Lumpia Kulit Tahu'],
                datasets: [{
                    label: 'Frekuensi Terjual (Porsi)',
                    data: [0, 0, 0, 0], // <-- Richie tinggal isi datanya di sini
                    backgroundColor: palette.orange,
                    borderRadius: 8
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });

        // 3. KPI Detra: Tren Penjualan Berdasarkan Waktu (Line Chart)
        new Chart(document.getElementById('chartKpi3'), {
            type: 'line',
            data: {
                labels: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
                datasets: [{
                    label: 'Tren Penjualan',
                    data: [0, 0, 0, 0, 0, 0, 0], // <-- Detra tinggal isi datanya di sini
                    borderColor: palette.orange,
                    backgroundColor: palette.orangeSoft,
                    fill: true,
                    tension: 0.35
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });

        // 4. KPI Rafi: Rata-rata Nilai Penjualan (Line Chart)
        new Chart(document.getElementById('chartKpi4'), {
            type: 'line',
            data: {
                labels: ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4'],
                datasets: [{
                    label: 'Rata-rata Nilai Penjualan (Rp)',
                    data: [0, 0, 0, 0], // <-- Rafi tinggal isi datanya di sini
                    borderColor: palette.yellow,
                    backgroundColor: palette.yellowSoft,
                    fill: true,
                    tension: 0.35
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });

        // 5. KPI Fatinah: Performa Penjualan Produk (Pie Chart)
        new Chart(document.getElementById('chartKpi5'), {
            type: 'pie',
            data: {
                labels: ['Dimsum Ayam', 'Dimsum Mentai', 'Dimsum Udang', 'Lainnya'],
                datasets: [{
                    data: [25, 25, 25, 25], // <-- Fatinah tinggal isi datanya di sini
                    backgroundColor: [palette.red, palette.orange, palette.yellow, '#fed7aa']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });

        // 6. KPI Eiric: Margin Keuntungan (Line Chart)
        new Chart(document.getElementById('chartKpi6'), {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun'],
                datasets: [{
                    label: 'Margin Keuntungan (%)',
                    data: [0, 0, 0, 0, 0, 0], // <-- Eiric tinggal isi datanya di sini
                    borderColor: palette.red,
                    backgroundColor: palette.redSoft,
                    fill: true,
                    tension: 0.35
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });

        // 7. KPI Lionel: Distribusi Penjualan per Lokasi - % Pendapatan (Pie Chart)
        new Chart(document.getElementById('chartKpi7'), {
            type: 'pie',
            data: {
                labels: ['Stand SP (%)', 'Batu Aji (%)'],
                datasets: [{
                    data: [50, 50], // <-- Lionel tinggal isi datanya di sini
                    backgroundColor: [palette.red, palette.orange]
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    </script>
</body>
</html>