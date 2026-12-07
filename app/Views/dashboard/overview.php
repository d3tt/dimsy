<?php
/**
 * Tab 1: Bento Dashboard 7 KPI Interaktif (Slicer + 4 Headline Cards + 7 Cross-Filtered Charts)
 * @var array  $ringkasan
 * @var string $periode
 * @var array  $kpis
 */
$ringkasan = $ringkasan ?? ['pembuka' => '', 'sorotan' => []];
$periode   = $periode   ?? '';
$kpis      = $kpis      ?? [];
?>

<!-- 1. Slicer Bar Interaktif (Filter Bulan, Cabang, Sesi, Kategori) -->
<div class="db-slicer-bar" aria-label="Filter interaktif dashboard">
    <div class="db-slicer-groups">
        <div class="db-slicer-group">
            <span class="db-slicer-lbl">Bulan</span>
            <button type="button" class="db-slicer-btn" data-slicer-bulan="all" aria-pressed="true" onclick="setFilter('bulan','all')">Semua</button>
            <button type="button" class="db-slicer-btn" data-slicer-bulan="Agustus" aria-pressed="false" onclick="setFilter('bulan','Agustus')">Agustus</button>
            <button type="button" class="db-slicer-btn" data-slicer-bulan="September" aria-pressed="false" onclick="setFilter('bulan','September')">September</button>
        </div>

        <span class="db-slicer-sep"></span>

        <div class="db-slicer-group">
            <span class="db-slicer-lbl">Cabang</span>
            <button type="button" class="db-slicer-btn" data-slicer-stand="all" aria-pressed="true" onclick="setFilter('stand','all')">Semua</button>
            <button type="button" class="db-slicer-btn" data-slicer-stand="Stand SP" aria-pressed="false" onclick="setFilter('stand','Stand SP')">Stand SP</button>
            <button type="button" class="db-slicer-btn" data-slicer-stand="Stand Batu Aji" aria-pressed="false" onclick="setFilter('stand','Stand Batu Aji')">Batu Aji</button>
        </div>

        <span class="db-slicer-sep"></span>

        <div class="db-slicer-group">
            <span class="db-slicer-lbl">Sesi</span>
            <button type="button" class="db-slicer-btn" data-slicer-sesi="all" aria-pressed="true" onclick="setFilter('sesi','all')">Semua</button>
            <button type="button" class="db-slicer-btn" data-slicer-sesi="Pagi" aria-pressed="false" onclick="setFilter('sesi','Pagi')">Pagi</button>
            <button type="button" class="db-slicer-btn" data-slicer-sesi="Sore" aria-pressed="false" onclick="setFilter('sesi','Sore')">Sore</button>
        </div>

        <span class="db-slicer-sep"></span>

        <div class="db-slicer-group">
            <span class="db-slicer-lbl">Kategori</span>
            <select id="slicerKategori" class="db-slicer-select" onchange="setFilter('kategori', this.value)">
                <option value="all">Semua Kategori</option>
                <option value="Premium">Premium Series</option>
                <option value="Reguler">Reguler Series</option>
                <option value="Favorit Goreng">Favorit Goreng</option>
                <option value="Family">Family Series</option>
            </select>
        </div>
    </div>

    <button type="button" id="btnResetFilters" class="db-reset-btn" onclick="resetAllFilters()" hidden>
        <i class="bi bi-arrow-counterclockwise"></i>
        <span>Reset Filter</span>
    </button>
</div>

<!-- Banner Filter Aktif (muncul otomatis saat ada filter/klik grafik) -->
<div id="activeFilterBar" class="db-active-filters" hidden></div>

<!-- 2. Executive Strip: 4 Kartu Angka Utama (Berubah Real-Time Mengikuti Filter) -->
<div class="db-headline-grid">
    <div class="db-stat-card" onclick="bukaKpiTableau(1)" title="Klik untuk melihat Detail Tableau KPI 1">
        <div class="db-stat-top">
            <span class="db-stat-lbl">Total Omzet</span>
            <span class="db-stat-ico"><i class="bi bi-cash-stack"></i></span>
        </div>
        <div class="db-stat-val" id="hlOmzetVal">Rp54,36 jt</div>
        <div class="db-stat-sub" id="hlOmzetSub">Memuat ringkasan…</div>
    </div>

    <div class="db-stat-card" onclick="bukaKpiTableau(2)" title="Klik untuk melihat Detail Tableau KPI 2">
        <div class="db-stat-top">
            <span class="db-stat-lbl">Total Paket Terjual</span>
            <span class="db-stat-ico"><i class="bi bi-bag-check"></i></span>
        </div>
        <div class="db-stat-val" id="hlPaketVal">2.011 paket</div>
        <div class="db-stat-sub" id="hlPaketSub">Memuat ringkasan…</div>
    </div>

    <div class="db-stat-card" onclick="bukaKpiTableau(4)" title="Klik untuk melihat Detail Tableau KPI 4">
        <div class="db-stat-top">
            <span class="db-stat-lbl">Rata-rata Belanja (AOV)</span>
            <span class="db-stat-ico"><i class="bi bi-basket"></i></span>
        </div>
        <div class="db-stat-val" id="hlAovVal">Rp34.018</div>
        <div class="db-stat-sub" id="hlAovSub">Memuat ringkasan…</div>
    </div>

    <div class="db-stat-card" onclick="bukaKpiTableau(6)" title="Klik untuk melihat Detail Tableau KPI 6">
        <div class="db-stat-top">
            <span class="db-stat-lbl" id="hlMarginLbl">Margin Keuntungan Bersih</span>
            <span class="db-stat-ico"><i class="bi bi-graph-up-arrow"></i></span>
        </div>
        <div class="db-stat-val" id="hlMarginVal">26,6%</div>
        <div class="db-stat-sub" id="hlMarginSub">Memuat ringkasan…</div>
    </div>
</div>

<!-- 3. Baris Sorotan Cepat (Klik langsung menyaring dashboard sesuai temuan) -->
<div class="db-alert-strip">
    <span class="db-alert-label">
        <i class="bi bi-lightning-charge-fill" style="color:#ea580c;"></i>
        Sorotan Cepat (klik untuk filter):
    </span>
    <div class="db-alert-chips">
        <button type="button" class="db-sorotan-chip" onclick="applySorotanPreset('sep')">
            <i class="bi bi-calendar-month"></i>
            <span>Fokus September 2026</span>
        </button>
        <button type="button" class="db-sorotan-chip" onclick="applySorotanPreset('sepi')">
            <i class="bi bi-calendar-x"></i>
            <span>Cek Hari Sepi (Kamis)</span>
        </button>
        <button type="button" class="db-sorotan-chip" onclick="applySorotanPreset('batuaji')">
            <i class="bi bi-graph-up-arrow"></i>
            <span>Batu Aji Tumbuh +78,6%</span>
        </button>
    </div>
</div>

<!-- 4. Bento Grid 7 Grafik KPI Interaktif (3 Baris Sejajar) -->
<div class="db-bento-grid">

    <!-- KPI 1: Total Pendapatan Penjualan -->
    <article class="db-chart-card db-span-7" id="cardKpi1">
        <div class="db-chart-head">
            <div style="min-width:0;">
                <div class="db-chart-meta">
                    <span class="db-kpi-tag">KPI 01</span>
                    <span class="db-pic-txt">PIC: Nabila</span>
                </div>
                <h2 class="db-chart-title">Total Pendapatan Penjualan</h2>
                <div class="db-chart-sub" id="subKpi1">Omzet per minggu (Rp jt) · klik batang untuk filter</div>
            </div>
            <div class="db-card-controls">
                <div class="db-mini-seg">
                    <button type="button" class="is-on" onclick="setCardMode('m1','minggu',this)">Mingguan</button>
                    <button type="button" onclick="setCardMode('m1','bulan',this)">Bulanan</button>
                </div>
                <button type="button" class="db-open-tbl-btn" onclick="bukaKpiTableau(1)">
                    <span>Tableau</span><i class="bi bi-arrow-up-right"></i>
                </button>
            </div>
        </div>
        <div class="db-canvas-box"><canvas id="bentoChart-1"></canvas></div>
        <div class="db-chart-foot">
            <span id="footKpi1L">Memuat…</span>
            <span class="db-badge-soft" id="footKpi1R">-</span>
        </div>
    </article>

    <!-- KPI 2: Frekuensi Penjualan Produk -->
    <article class="db-chart-card db-span-5" id="cardKpi2">
        <div class="db-chart-head">
            <div style="min-width:0;">
                <div class="db-chart-meta">
                    <span class="db-kpi-tag">KPI 02</span>
                    <span class="db-pic-txt">PIC: Richie</span>
                </div>
                <h2 class="db-chart-title">Frekuensi Penjualan Produk</h2>
                <div class="db-chart-sub" id="subKpi2">Top 6 menu · klik menu untuk filter</div>
            </div>
            <div class="db-card-controls">
                <div class="db-mini-seg">
                    <button type="button" class="is-on" onclick="setCardMode('m2','transaksi',this)">Transaksi</button>
                    <button type="button" onclick="setCardMode('m2','paket',this)">Paket</button>
                </div>
                <button type="button" class="db-open-tbl-btn" onclick="bukaKpiTableau(2)">
                    <span>Tableau</span><i class="bi bi-arrow-up-right"></i>
                </button>
            </div>
        </div>
        <div class="db-canvas-box"><canvas id="bentoChart-2"></canvas></div>
        <div class="db-chart-foot">
            <span id="footKpi2L">Memuat…</span>
            <span class="db-badge-soft" id="footKpi2R">-</span>
        </div>
    </article>

    <!-- KPI 3: Tren Penjualan Berdasarkan Waktu -->
    <article class="db-chart-card db-span-7" id="cardKpi3">
        <div class="db-chart-head">
            <div style="min-width:0;">
                <div class="db-chart-meta">
                    <span class="db-kpi-tag">KPI 03</span>
                    <span class="db-pic-txt">PIC: Detra</span>
                </div>
                <h2 class="db-chart-title">Tren Penjualan Berdasarkan Waktu</h2>
                <div class="db-chart-sub" id="subKpi3">Fluktuasi omzet harian</div>
            </div>
            <div class="db-card-controls">
                <div class="db-mini-seg" id="segM3">
                    <button type="button" data-m="harian" class="is-on" onclick="setCardMode('m3','harian',this)">Harian</button>
                    <button type="button" data-m="hari" onclick="setCardMode('m3','hari',this)">Pola Hari</button>
                </div>
                <button type="button" class="db-open-tbl-btn" onclick="bukaKpiTableau(3)">
                    <span>Tableau</span><i class="bi bi-arrow-up-right"></i>
                </button>
            </div>
        </div>
        <div class="db-canvas-box"><canvas id="bentoChart-3"></canvas></div>
        <div class="db-chart-foot">
            <span id="footKpi3L">Memuat…</span>
            <span class="db-badge-soft" id="footKpi3R">-</span>
        </div>
    </article>

    <!-- KPI 4: Rata-rata Nilai Penjualan (AOV) -->
    <article class="db-chart-card db-span-5" id="cardKpi4">
        <div class="db-chart-head">
            <div style="min-width:0;">
                <div class="db-chart-meta">
                    <span class="db-kpi-tag">KPI 04</span>
                    <span class="db-pic-txt">PIC: Rafi</span>
                </div>
                <h2 class="db-chart-title">Rata-rata Nilai Penjualan (AOV)</h2>
                <div class="db-chart-sub" id="subKpi4">Rata-rata belanja per minggu</div>
            </div>
            <div class="db-card-controls">
                <div class="db-mini-seg">
                    <button type="button" class="is-on" onclick="setCardMode('m4','minggu',this)">Mingguan</button>
                    <button type="button" onclick="setCardMode('m4','cabang',this)">Cabang</button>
                </div>
                <button type="button" class="db-open-tbl-btn" onclick="bukaKpiTableau(4)">
                    <span>Tableau</span><i class="bi bi-arrow-up-right"></i>
                </button>
            </div>
        </div>
        <div class="db-canvas-box"><canvas id="bentoChart-4"></canvas></div>
        <div class="db-chart-foot">
            <span id="footKpi4L">Memuat…</span>
            <span class="db-badge-soft" id="footKpi4R">-</span>
        </div>
    </article>

    <!-- KPI 5: Performa Penjualan Produk (Kategori) -->
    <article class="db-chart-card db-span-4" id="cardKpi5">
        <div class="db-chart-head">
            <div style="min-width:0;">
                <div class="db-chart-meta">
                    <span class="db-kpi-tag">KPI 05</span>
                    <span class="db-pic-txt">PIC: Fatinah</span>
                </div>
                <h2 class="db-chart-title">Performa Penjualan Produk</h2>
                <div class="db-chart-sub">Porsi omzet per kategori · klik untuk filter</div>
            </div>
            <div class="db-card-controls">
                <button type="button" class="db-open-tbl-btn" onclick="bukaKpiTableau(5)">
                    <span>Tableau</span><i class="bi bi-arrow-up-right"></i>
                </button>
            </div>
        </div>
        <div class="db-canvas-box is-donut"><canvas id="bentoChart-5"></canvas></div>
        <div class="db-chart-foot">
            <span id="footKpi5L">Memuat…</span>
            <span class="db-badge-soft" id="footKpi5R">-</span>
        </div>
    </article>

    <!-- KPI 6: Margin Keuntungan -->
    <article class="db-chart-card db-span-4" id="cardKpi6">
        <div class="db-chart-head">
            <div style="min-width:0;">
                <div class="db-chart-meta">
                    <span class="db-kpi-tag">KPI 06</span>
                    <span class="db-pic-txt">PIC: Eiric</span>
                </div>
                <h2 class="db-chart-title">Margin Keuntungan</h2>
                <div class="db-chart-sub" id="subKpi6">Margin bersih per bulan (%)</div>
            </div>
            <div class="db-card-controls">
                <div class="db-mini-seg">
                    <button type="button" class="is-on" onclick="setCardMode('m6','bulan',this)">Bulan</button>
                    <button type="button" onclick="setCardMode('m6','kategori',this)">Kategori</button>
                </div>
                <button type="button" class="db-open-tbl-btn" onclick="bukaKpiTableau(6)">
                    <span>Tableau</span><i class="bi bi-arrow-up-right"></i>
                </button>
            </div>
        </div>
        <div class="db-canvas-box"><canvas id="bentoChart-6"></canvas></div>
        <div class="db-chart-foot">
            <span id="footKpi6L">Memuat…</span>
            <span class="db-badge-soft" id="footKpi6R">-</span>
        </div>
    </article>

    <!-- KPI 7: Distribusi Penjualan per Lokasi -->
    <article class="db-chart-card db-span-4" id="cardKpi7">
        <div class="db-chart-head">
            <div style="min-width:0;">
                <div class="db-chart-meta">
                    <span class="db-kpi-tag">KPI 07</span>
                    <span class="db-pic-txt">PIC: Lionel</span>
                </div>
                <h2 class="db-chart-title">Distribusi Penjualan Lokasi</h2>
                <div class="db-chart-sub">Porsi omzet SP vs Batu Aji · klik untuk filter</div>
            </div>
            <div class="db-card-controls">
                <button type="button" class="db-open-tbl-btn" onclick="bukaKpiTableau(7)">
                    <span>Tableau</span><i class="bi bi-arrow-up-right"></i>
                </button>
            </div>
        </div>
        <div class="db-canvas-box is-donut"><canvas id="bentoChart-7"></canvas></div>
        <div class="db-chart-foot">
            <span id="footKpi7L">Memuat…</span>
            <span class="db-badge-soft" id="footKpi7R">-</span>
        </div>
    </article>

</div>