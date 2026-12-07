<?php
/**
 * @var array       $ringkasanAgent
 * @var int         $totalTabelDb
 * @var int         $agentAktifCount
 * @var int         $produkAktif
 * @var int         $jumlahKategori
 * @var int         $jumlahOutlet
 * @var array       $daftarOutlet
 * @var string|null $dbError
 */
$ringkasanAgent  = $ringkasanAgent  ?? [];
$totalTabelDb    = $totalTabelDb    ?? 0;
$agentAktifCount = $agentAktifCount ?? 0;
$produkAktif     = $produkAktif     ?? 0;
$jumlahKategori  = $jumlahKategori  ?? 0;
$jumlahOutlet    = $jumlahOutlet    ?? 0;
$daftarOutlet    = $daftarOutlet    ?? [];
$dbError         = $dbError         ?? null;
?>
<?= $this->extend('layout/template') ?>

<?= $this->section('content') ?>

<style>
    .ds-wrap {
        width: 100%;
        max-width: 1200px;
        margin: 0 auto;
        padding: 4px 0 32px 0;
    }

    /* Baris Atas: Kembali + Judul + Tombol Aksi Kanan */
    .ds-top-row {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 22px;
        flex-wrap: wrap;
    }
    .ds-top-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .ds-back-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.78rem;
        font-weight: 500;
        color: #78716c;
        text-decoration: none;
        padding: 5px 12px;
        border-radius: 50px;
        background: rgba(255, 255, 255, 0.85);
        border: 1px solid #ede7e0;
        margin-bottom: 10px;
        transition: all 0.18s ease;
    }
    .ds-back-pill:hover {
        color: #c2410c;
        border-color: #fdba74;
        background: #fff7ed;
    }
    .ds-page-title {
        font-size: 1.75rem;
        font-weight: 600;
        color: #1c1917;
        letter-spacing: -0.02em;
        margin: 0 0 4px 0;
        line-height: 1.2;
    }
    .ds-page-sub {
        font-size: 0.86rem;
        color: #78716c;
        margin: 0;
    }

    .ds-btn-export {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 9px 16px;
        border-radius: 12px;
        border: 1px solid #ede7e0;
        background: #ffffff;
        color: #292524;
        font-size: 0.8rem;
        font-weight: 500;
        cursor: pointer;
        box-shadow: 0 4px 14px rgba(28, 25, 23, 0.03);
        transition: all 0.18s ease;
    }
    .ds-btn-export:hover {
        border-color: #f6731c;
        background: #fff7ed;
        color: #c2410c;
    }

    .ds-btn-manage {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 9px 16px;
        border-radius: 12px;
        border: 1px solid #fecaca;
        background: #fef2f2;
        color: #b91c1c;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        box-shadow: 0 4px 14px rgba(185, 28, 28, 0.05);
        transition: all 0.18s ease;
    }
    .ds-btn-manage:hover {
        background: #c81e1e;
        border-color: #c81e1e;
        color: #ffffff;
    }
    .ds-btn-manage:hover .ds-manage-cnt {
        background: rgba(255, 255, 255, 0.22);
        color: #ffffff;
    }
    .ds-manage-cnt {
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.69rem;
        font-weight: 700;
        padding: 1px 7px;
        border-radius: 50px;
        background: #fee2e2;
        color: #b91c1c;
    }

    /* Alert jika koneksi DB belum siap */
    .ds-db-alert {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
        border-radius: 14px;
        padding: 12px 16px;
        font-size: 0.8rem;
        margin-bottom: 18px;
        display: flex;
        align-items: flex-start;
        gap: 10px;
    }

    /* Layout Utama: Filter Kiri + Konten Kanan */
    .ds-layout {
        display: grid;
        grid-template-columns: 238px 1fr;
        gap: 20px;
        align-items: start;
    }

    /* Kartu Filter Agent di Kiri */
    .ds-filter-card {
        background: #ffffff;
        border: 1px solid #ede7e0;
        border-radius: 18px;
        padding: 16px 14px;
        box-shadow: 0 4px 16px rgba(28, 25, 23, 0.03);
    }
    .ds-filter-heading {
        font-size: 0.72rem;
        font-weight: 600;
        color: #8c8279;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 0 10px 10px 10px;
    }
    .ds-filter-list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .ds-filter-btn {
        width: 100%;
        border: 1px solid transparent;
        background: transparent;
        border-radius: 11px;
        padding: 9px 11px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font-size: 0.8rem;
        font-weight: 500;
        color: #44403c;
        cursor: pointer;
        text-align: left;
        transition: all 0.16s ease;
    }
    .ds-filter-btn:hover {
        background: #fcfaf8;
        color: #1c1917;
    }
    .ds-filter-btn.is-active {
        background: #fff3eb;
        border-color: #fed7aa;
        color: #c2410c;
        font-weight: 600;
    }
    .ds-filter-count {
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.71rem;
        color: #8c8279;
        background: #f5f2ee;
        padding: 1px 7px;
        border-radius: 50px;
    }
    .ds-filter-btn.is-active .ds-filter-count {
        background: #ffedd5;
        color: #c2410c;
        font-weight: 600;
    }
    .ds-filter-count.is-empty {
        background: #fef2f2;
        color: #b91c1c;
    }

    /* 3 Kartu Ringkasan KPI */
    .ds-kpi-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
        margin-bottom: 18px;
    }
    .ds-kpi-card {
        background: #ffffff;
        border: 1px solid #ede7e0;
        border-radius: 18px;
        padding: 18px 20px;
        box-shadow: 0 4px 16px rgba(28, 25, 23, 0.03);
    }
    .ds-kpi-label {
        font-size: 0.76rem;
        font-weight: 500;
        color: #78716c;
        margin-bottom: 6px;
    }
    .ds-kpi-val {
        font-size: 1.7rem;
        font-weight: 600;
        color: #1c1917;
        line-height: 1.15;
    }
    .ds-kpi-sub {
        font-size: 0.74rem;
        color: #8c8279;
        margin-top: 5px;
    }

    /* Grid Bawah: Tabel Dataset + Panel Pembaruan */
    .ds-bottom-grid {
        display: grid;
        grid-template-columns: 1.65fr 1fr;
        gap: 18px;
        align-items: start;
    }

    .ds-card {
        background: #ffffff;
        border: 1px solid #ede7e0;
        border-radius: 18px;
        padding: 18px 20px 16px 20px;
        box-shadow: 0 4px 16px rgba(28, 25, 23, 0.03);
    }

    .ds-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
        flex-wrap: wrap;
    }
    .ds-pill-title {
        font-size: 0.78rem;
        font-weight: 600;
        color: #c2410c;
        background: #fff3eb;
        padding: 6px 13px;
        border-radius: 10px;
    }
    .ds-search {
        width: 210px;
        border: 1px solid #e7e2dc;
        border-radius: 10px;
        padding: 6px 12px;
        font-size: 0.78rem;
        color: #1c1917;
        outline: none;
        background: #fcfaf8;
        transition: border-color 0.16s ease, background 0.16s ease;
    }
    .ds-search:focus {
        border-color: #f6731c;
        background: #ffffff;
    }

    /* Tabel Dataset Asli */
    .ds-table-wrap {
        width: 100%;
        overflow-x: auto;
    }
    .ds-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.79rem;
    }
    .ds-table th {
        text-align: left;
        font-size: 0.73rem;
        font-weight: 500;
        color: #8c8279;
        padding: 8px 10px;
        border-bottom: 1px solid #f1ece6;
        white-space: nowrap;
    }
    .ds-table td {
        padding: 13px 10px;
        border-bottom: 1px solid #f5f1ec;
        color: #292524;
        vertical-align: top;
        line-height: 1.48;
    }
    .ds-table tbody tr:last-child td {
        border-bottom: none;
    }
    .ds-table tbody tr:hover {
        background: #fffaf5;
    }
    .ds-td-agent {
        font-weight: 600;
        color: #1c1917;
        white-space: nowrap;
    }
    .ds-td-algo {
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.71rem;
        color: #8c8279;
    }
    .ds-chip-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    /* Tombol Chip Tabel (Bisa Diklik untuk Lihat Detail Isi) */
    .ds-tbl-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.69rem;
        padding: 4px 10px;
        border-radius: 8px;
        background: #fcfaf8;
        border: 1px solid #ede7e0;
        color: #44403c;
        cursor: pointer;
        transition: all 0.16s ease;
    }
    .ds-tbl-chip i {
        font-size: 0.74rem;
        color: #a8a29e;
        transition: color 0.16s ease;
    }
    .ds-tbl-chip:hover {
        background: #fff3eb;
        border-color: #f6731c;
        color: #c2410c;
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(194, 65, 12, 0.09);
    }
    .ds-tbl-chip:hover i,
    .ds-tbl-chip:hover .ds-tbl-chip-rows {
        color: #c2410c;
    }
    .ds-tbl-chip-rows {
        color: #8c8279;
        font-size: 0.66rem;
    }

    .ds-badge-missing {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.72rem;
        font-weight: 500;
        color: #b45309;
        background: #fef3c7;
        border: 1px solid #fde68a;
        padding: 3px 10px;
        border-radius: 8px;
    }
    .ds-td-date {
        text-align: right;
        white-space: nowrap;
        font-size: 0.75rem;
        color: #78716c;
    }
    .ds-table-foot {
        margin-top: 12px;
        font-size: 0.72rem;
        color: #8c8279;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    /* Panel Kanan: Pembaruan & Riwayat Upload */
    .ds-upd-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 6px;
    }
    .ds-upd-title {
        font-size: 0.92rem;
        font-weight: 600;
        color: #1c1917;
    }
    .ds-upd-badge {
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.71rem;
        color: #c2410c;
        background: #fff3eb;
        border: 1px solid #fed7aa;
        padding: 2px 8px;
        border-radius: 50px;
    }
    .ds-upd-sub {
        font-size: 0.75rem;
        color: #78716c;
        line-height: 1.5;
        margin-bottom: 12px;
    }

    .ds-upload-drop {
        border: 1.5px dashed #fdba74;
        border-radius: 13px;
        background: #fffaf5;
        padding: 12px 13px;
        margin-bottom: 12px;
        cursor: pointer;
        transition: all 0.16s ease;
    }
    .ds-upload-drop:hover {
        border-color: #ea580c;
        background: #fff3eb;
    }
    .ds-upload-drop-title {
        font-size: 0.79rem;
        font-weight: 600;
        color: #1c1917;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .ds-upload-drop-sub {
        font-size: 0.71rem;
        color: #78716c;
        margin-top: 2px;
    }

    .ds-queue-box {
        display: flex;
        flex-direction: column;
        gap: 9px;
        margin-bottom: 14px;
        max-height: 290px;
        overflow-y: auto;
    }
    .ds-queue-item {
        background: #fcfaf8;
        border: 1px solid #ede7e0;
        border-radius: 13px;
        padding: 11px 12px;
    }
    .ds-queue-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 4px;
    }
    .ds-queue-name {
        font-size: 0.79rem;
        font-weight: 600;
        color: #1c1917;
        word-break: break-word;
    }
    .ds-queue-meta {
        font-size: 0.71rem;
        color: #57534e;
        line-height: 1.4;
    }

    .ds-empty-queue {
        text-align: center;
        padding: 18px 14px;
        background: #fcfaf8;
        border: 1px dashed #e5ddd4;
        border-radius: 13px;
        font-size: 0.76rem;
        color: #78716c;
        line-height: 1.5;
    }

    .ds-upd-actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        margin-bottom: 14px;
    }
    .ds-btn-sec {
        border: 1px solid #e5ddd4;
        background: #ffffff;
        color: #292524;
        font-size: 0.78rem;
        font-weight: 500;
        padding: 8px 12px;
        border-radius: 11px;
        cursor: pointer;
        text-align: center;
        text-decoration: none;
        transition: all 0.16s ease;
    }
    .ds-btn-sec:hover:not(:disabled) {
        border-color: #f6731c;
        background: #fff7ed;
        color: #c2410c;
    }
    .ds-btn-pri {
        border: none;
        background: #c2410c;
        color: #ffffff;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 8px 12px;
        border-radius: 11px;
        cursor: pointer;
        box-shadow: 0 5px 14px rgba(194, 65, 12, 0.2);
        transition: all 0.16s ease;
    }
    .ds-btn-pri:hover:not(:disabled) {
        background: #9a3412;
        transform: translateY(-1px);
    }
    .ds-btn-pri:disabled {
        opacity: 0.45;
        cursor: not-allowed;
        box-shadow: none;
    }

    /* Tombol Hapus (Soft & Danger) */
    .ds-btn-del-soft {
        border: 1px solid #fed7aa;
        background: #fff7ed;
        color: #c2410c;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 5px 11px;
        border-radius: 50px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .ds-btn-del-soft:hover:not(:disabled) {
        background: #ea580c;
        border-color: #ea580c;
        color: #ffffff;
    }
    .ds-btn-del-soft:disabled {
        opacity: 0.38;
        cursor: not-allowed;
    }

    .ds-btn-del-danger {
        border: 1px solid #fecaca;
        background: #fef2f2;
        color: #b91c1c;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 5px 11px;
        border-radius: 50px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .ds-btn-del-danger:hover:not(:disabled) {
        background: #c81e1e;
        border-color: #c81e1e;
        color: #ffffff;
    }
    .ds-btn-del-danger:disabled {
        opacity: 0.38;
        cursor: not-allowed;
    }

    .ds-badge-pill {
        display: inline-flex;
        align-items: center;
        font-size: 0.7rem;
        font-weight: 600;
        padding: 2px 9px;
        border-radius: 50px;
    }
    .ds-badge-warn { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }
    .ds-badge-muted { background: #f5f5f4; color: #78716c; }

    .ds-toast {
        padding: 9px 12px;
        border-radius: 11px;
        font-size: 0.76rem;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 7px;
    }
    .ds-toast[hidden] { display: none !important; }
    .ds-toast.is-ok { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
    .ds-toast.is-err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }

    .ds-db-status {
        padding-top: 12px;
        border-top: 1px solid #f1ece6;
        font-size: 0.74rem;
        color: #57534e;
        line-height: 1.5;
    }
    .ds-db-status-lbl {
        font-size: 0.71rem;
        color: #8c8279;
        margin-bottom: 3px;
    }

    /* =====================================================================
       MODAL DETAIL ISI TABEL & MODAL KELOLA DATA
       ===================================================================== */
    .ds-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 10500;
        background: rgba(28, 25, 23, 0.48);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }
    .ds-modal-backdrop.is-open {
        display: flex;
    }
    .ds-modal-card {
        width: min(1160px, 96vw);
        max-height: 88vh;
        background: #ffffff;
        border: 1px solid #ede7e0;
        border-radius: 22px;
        box-shadow: 0 24px 60px rgba(28, 25, 23, 0.22);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        animation: dsModalIn 0.18s ease-out forwards;
    }
    .ds-modal-card.is-kelola {
        width: min(860px, 95vw);
    }
    @keyframes dsModalIn {
        from { opacity: 0; transform: translateY(8px) scale(0.98); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .ds-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 16px 22px;
        border-bottom: 1px solid #f1ece6;
        background: #fcfaf8;
        flex-wrap: wrap;
    }
    .ds-modal-title-wrap {
        display: flex;
        align-items: center;
        gap: 11px;
    }
    .ds-modal-ico {
        width: 38px;
        height: 38px;
        border-radius: 11px;
        background: #fff3eb;
        color: #c2410c;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
    }
    .ds-modal-ico.is-danger {
        background: #fef2f2;
        color: #b91c1c;
    }
    .ds-modal-title {
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.96rem;
        font-weight: 700;
        color: #1c1917;
    }
    .ds-modal-meta {
        font-size: 0.74rem;
        color: #78716c;
        margin-top: 2px;
    }
    .ds-modal-tools {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .ds-modal-search {
        width: 210px;
        border: 1px solid #e7e2dc;
        border-radius: 10px;
        padding: 7px 12px;
        font-size: 0.78rem;
        color: #1c1917;
        outline: none;
        background: #ffffff;
    }
    .ds-modal-search:focus {
        border-color: #f6731c;
    }
    .ds-modal-close {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        border: 1px solid #e7e2dc;
        background: #ffffff;
        color: #57534e;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .ds-modal-close:hover {
        background: #fee2e2;
        border-color: #fecaca;
        color: #b91c1c;
    }

    /* Tab di dalam Modal Kelola Data */
    .ds-kelola-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 22px;
        background: #ffffff;
        border-bottom: 1px solid #f1ece6;
        flex-wrap: wrap;
    }
    .ds-kelola-tabs {
        display: inline-flex;
        gap: 4px;
        padding: 3px;
        background: #faf6f1;
        border: 1px solid #ede7e0;
        border-radius: 50px;
    }
    .ds-kelola-tab {
        border: none;
        background: transparent;
        color: #57534e;
        font-size: 0.77rem;
        font-weight: 600;
        padding: 6px 14px;
        border-radius: 50px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s ease;
    }
    .ds-kelola-tab:hover { color: #c2410c; }
    .ds-kelola-tab[aria-selected="true"] {
        background: linear-gradient(135deg, #c81e1e 0%, #ea580c 55%, #f59e0b 100%);
        color: #ffffff;
        box-shadow: 0 3px 10px rgba(200, 30, 30, 0.18);
    }

    .ds-modal-body {
        flex: 1;
        overflow: auto;
        padding: 0;
        background: #ffffff;
    }
    .ds-detail-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.77rem;
    }
    .ds-detail-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: #fff7ed;
        color: #9a3412;
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.71rem;
        font-weight: 600;
        text-align: left;
        padding: 10px 13px;
        border-bottom: 1px solid #fed7aa;
        white-space: nowrap;
    }
    .ds-detail-table tbody td {
        padding: 10px 13px;
        border-bottom: 1px solid #f5f1ec;
        color: #292524;
        vertical-align: middle;
        max-width: 320px;
        word-break: break-word;
    }
    .ds-detail-table tbody tr:hover {
        background: #fffaf5;
    }
    .ds-detail-num {
        color: #a8a29e;
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.71rem;
        width: 44px;
        text-align: center;
    }
    .ds-cell-null {
        color: #cbd5e1;
        font-style: italic;
    }

    .ds-modal-state {
        padding: 46px 20px;
        text-align: center;
        font-size: 0.84rem;
        color: #78716c;
    }

    .ds-modal-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 22px;
        border-top: 1px solid #f1ece6;
        background: #fcfaf8;
        flex-wrap: wrap;
    }
    .ds-page-info {
        font-size: 0.75rem;
        color: #78716c;
    }
    .ds-pager {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .ds-page-btn {
        border: 1px solid #e5ddd4;
        background: #ffffff;
        color: #292524;
        font-size: 0.76rem;
        font-weight: 500;
        padding: 6px 13px;
        border-radius: 9px;
        cursor: pointer;
        transition: all 0.16s ease;
    }
    .ds-page-btn:hover:not(:disabled) {
        border-color: #f6731c;
        background: #fff7ed;
        color: #c2410c;
    }
    .ds-page-btn:disabled {
        opacity: 0.4;
        cursor: not-allowed;
    }

    @media (max-width: 1080px) {
        .ds-layout { grid-template-columns: 1fr; }
        .ds-bottom-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 640px) {
        .ds-kpi-grid { grid-template-columns: 1fr; }
        .ds-modal-search { width: 100%; }
    }
</style>

<div class="ds-wrap">

    <div class="ds-top-row">
        <div>
            <a href="/chat" class="ds-back-pill">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali ke beranda</span>
            </a>
            <h1 id="dsTitle" class="ds-page-title">Semua data agent</h1>
            <p id="dsSubtitle" class="ds-page-sub">Ringkasan tabel asli di database MySQL <strong>dimsy</strong> untuk seluruh agent &amp; data pendukung</p>
        </div>

        <div class="ds-top-actions">
            <button type="button" class="ds-btn-manage" onclick="bukaModalKelolaData()">
                <i class="bi bi-trash3"></i>
                <span>Kelola &amp; Hapus Data</span>
                <span id="badgeKelolaTop" class="ds-manage-cnt" hidden>0</span>
            </button>
            <button type="button" class="ds-btn-export" onclick="unduhRingkasanCSV()">
                <i class="bi bi-download"></i>
                <span>Unduh ringkasan .csv</span>
            </button>
        </div>
    </div>

    <?php if (!empty($dbError)): ?>
        <div class="ds-db-alert">
            <i class="bi bi-exclamation-triangle-fill mt-1"></i>
            <div>
                <strong>Koneksi ke MySQL `dimsy` belum terhubung:</strong> <?= esc($dbError) ?><br>
                Pastikan MySQL XAMPP menyala dan konfigurasi <code>database.default.*</code> di file <code>.env</code> sudah mengarah ke database <code>dimsy</code>.
            </div>
        </div>
    <?php endif; ?>

    <div class="ds-layout">
        <!-- Filter Kiri -->
        <aside class="ds-filter-card">
            <div class="ds-filter-heading">Data agent</div>
            <ul id="dsFilterList" class="ds-filter-list"></ul>
        </aside>

        <!-- Konten Kanan -->
        <div>
            <!-- 3 Kartu Ringkasan -->
            <div class="ds-kpi-grid">
                <div class="ds-kpi-card">
                    <div class="ds-kpi-label">Tabel aktif di MySQL</div>
                    <div id="kpiDatasetVal" class="ds-kpi-val"><?= (int) $totalTabelDb ?></div>
                    <div id="kpiDatasetSub" class="ds-kpi-sub">dipakai <?= (int) $agentAktifCount ?> dari 7 agent</div>
                </div>
                <div class="ds-kpi-card">
                    <div class="ds-kpi-label">Produk aktif</div>
                    <div class="ds-kpi-val"><?= (int) $produkAktif ?></div>
                    <div class="ds-kpi-sub"><?= (int) $jumlahKategori ?> kategori seri menu (fix_data_produk)</div>
                </div>
                <div class="ds-kpi-card">
                    <div class="ds-kpi-label">Outlet</div>
                    <div class="ds-kpi-val"><?= (int) $jumlahOutlet ?></div>
                    <div class="ds-kpi-sub"><?= !empty($daftarOutlet) ? esc(implode(' dan ', $daftarOutlet)) : 'Belum terbaca' ?></div>
                </div>
            </div>

            <!-- Tabel Dataset + Panel Unggah Data -->
            <div class="ds-bottom-grid">
                <section class="ds-card">
                    <div class="ds-card-head">
                        <span id="dsTablePill" class="ds-pill-title">Dataset per agent</span>
                        <input type="text" id="dsSearchInput" class="ds-search"
                               placeholder="Cari agent atau nama tabel..." oninput="renderTabel()">
                    </div>

                    <div class="ds-table-wrap">
                        <table class="ds-table">
                            <thead>
                                <tr>
                                    <th>Agent</th>
                                    <th>Algoritma</th>
                                    <th>Tabel di MySQL (`dimsy`)</th>
                                    <th style="text-align:right;">Diperbarui</th>
                                </tr>
                            </thead>
                            <tbody id="dsTableBody"></tbody>
                        </table>
                    </div>

                    <div class="ds-table-foot">
                        <i class="bi bi-hand-index-thumb"></i>
                        <span>Klik nama tabel mana saja di atas (mis. <code>fix_data_produk</code>) untuk melihat detail isinya.</span>
                    </div>
                </section>

                <!-- Panel Kanan: Unggah Data Baru & Ringkasan Batch -->
                <aside class="ds-card">
                    <div class="ds-upd-head">
                        <div class="ds-upd-title">Pembaruan data</div>
                        <span id="dsUploadCountBadge" class="ds-upd-badge">0 file</span>
                    </div>
                    <div class="ds-upd-sub">
                        Unggah file baru (.xlsx / .csv) untuk pengujian. Setiap upload bisa dihapus kembali lewat tombol <strong>Kelola &amp; Hapus Data</strong> di kanan atas.
                    </div>

                    <input type="file" id="dsDirectFile" accept=".xlsx,.csv" hidden>
                    <div class="ds-upload-drop" onclick="document.getElementById('dsDirectFile').click()">
                        <div class="ds-upload-drop-title">
                            <i class="bi bi-cloud-arrow-up-fill" style="color:#ea580c;"></i>
                            <span id="dsDirectFileLabel">Pilih file .xlsx / .csv baru…</span>
                        </div>
                        <div class="ds-upload-drop-sub">Sheet otomatis masuk ke tabel MySQL yang sesuai</div>
                    </div>

                    <div id="dsUploadToast" class="ds-toast" hidden></div>

                    <div class="ds-upd-actions">
                        <button type="button" class="ds-btn-sec" onclick="document.getElementById('dsDirectFile').click()">Pilih file</button>
                        <button type="button" id="btnDirectUpload" class="ds-btn-pri" onclick="prosesUploadLangsung()" disabled>
                            Upload &amp; Simpan
                        </button>
                    </div>

                    <div id="dsQueueBox" class="ds-queue-box">
                        <div class="ds-empty-queue">Memuat riwayat unggahan…</div>
                    </div>

                    <div class="ds-db-status">
                        <div class="ds-db-status-lbl">Status sinkronisasi</div>
                        <div id="dsSyncInfo">
                            Terhubung ke database <strong>dimsy</strong> (<?= (int) $totalTabelDb ?> tabel aktif).
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </div>

</div>

<!-- MODAL KELOLA & HAPUS DATA (PER UPLOAD-AN & PER TABEL) -->
<div id="modalKelolaData" class="ds-modal-backdrop" onclick="tutupModalKelolaData()">
    <div class="ds-modal-card is-kelola" onclick="event.stopPropagation()">
        <div class="ds-modal-head">
            <div class="ds-modal-title-wrap">
                <div class="ds-modal-ico is-danger"><i class="bi bi-trash3"></i></div>
                <div>
                    <div class="ds-modal-title" style="font-family:'Poppins', sans-serif;">Kelola &amp; Hapus Data Sistem</div>
                    <div class="ds-modal-meta">Pilih data yang ingin dihapus berdasarkan sesi upload file atau per tabel MySQL</div>
                </div>
            </div>
            <button type="button" class="ds-modal-close" onclick="tutupModalKelolaData()" title="Tutup">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="ds-kelola-bar">
            <div class="ds-kelola-tabs" role="tablist">
                <button type="button" class="ds-kelola-tab" data-ktab="upload" aria-selected="true" onclick="pilihTabKelola('upload')">
                    <i class="bi bi-file-earmark-arrow-up"></i>
                    <span>Per Upload-an (<span id="tabCntUpload">0</span>)</span>
                </button>
                <button type="button" class="ds-kelola-tab" data-ktab="tabel" aria-selected="false" onclick="pilihTabKelola('tabel')">
                    <i class="bi bi-table"></i>
                    <span>Per Tabel (<span id="tabCntTabel">0</span>)</span>
                </button>
            </div>

            <input type="text" id="dsKelolaSearch" class="ds-modal-search"
                   placeholder="Cari nama file atau tabel..." oninput="renderIsiModalKelola()">
        </div>

        <div id="dsKelolaToast" class="ds-toast" style="margin:12px 22px 0 22px;" hidden></div>

        <div id="dsKelolaBody" class="ds-modal-body">
            <div class="ds-modal-state">Memuat daftar data…</div>
        </div>

        <div class="ds-modal-foot">
            <div class="ds-page-info">Data awal sistem tetap aman apabila hanya menghapus batch upload.</div>
            <button type="button" class="ds-btn-sec" onclick="tutupModalKelolaData()">Tutup</button>
        </div>
    </div>
</div>

<!-- MODAL DETAIL ISI TABEL -->
<div id="modalDetailTabel" class="ds-modal-backdrop" onclick="tutupModalDetailTabel()">
    <div class="ds-modal-card" onclick="event.stopPropagation()">
        <div class="ds-modal-head">
            <div class="ds-modal-title-wrap">
                <div class="ds-modal-ico"><i class="bi bi-table"></i></div>
                <div>
                    <div id="modalTblName" class="ds-modal-title">nama_tabel</div>
                    <div id="modalTblMeta" class="ds-modal-meta">Memuat data dari MySQL dimsy...</div>
                </div>
            </div>

            <div class="ds-modal-tools">
                <input type="text" id="modalTblSearch" class="ds-modal-search"
                       placeholder="Cari isi baris di tabel ini..." oninput="jadwalkanCariIsiTabel()">
                <button type="button" class="ds-btn-export" onclick="unduhTabelAktifCSV()" style="padding:7px 13px;">
                    <i class="bi bi-download"></i>
                    <span>Unduh .csv</span>
                </button>
                <button type="button" class="ds-btn-del-soft" style="padding:7px 12px;"
                        onclick="hapusDataTabel(tabelDetailAktif, 'upload_only')" title="Hapus hanya baris hasil upload baru di tabel ini">
                    <i class="bi bi-eraser"></i>
                    <span>Hapus Upload</span>
                </button>
                <button type="button" class="ds-btn-del-danger" style="padding:7px 12px;"
                        onclick="hapusDataTabel(tabelDetailAktif, 'all')" title="Kosongkan seluruh isi tabel ini">
                    <i class="bi bi-trash3"></i>
                    <span>Kosongkan Tabel</span>
                </button>
                <button type="button" class="ds-modal-close" onclick="tutupModalDetailTabel()" title="Tutup">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>

        <div id="modalTblBody" class="ds-modal-body">
            <div class="ds-modal-state">Memuat data tabel...</div>
        </div>

        <div class="ds-modal-foot">
            <div id="modalPageInfo" class="ds-page-info">Menampilkan 0 baris</div>
            <div class="ds-pager">
                <button type="button" id="btnPrevPage" class="ds-page-btn" onclick="gantiHalamanTabel(-1)" disabled>
                    <i class="bi bi-chevron-left"></i> Sebelumnya
                </button>
                <span id="modalPageIndicator" class="ds-page-info" style="font-weight:600; color:#1c1917;">1 / 1</span>
                <button type="button" id="btnNextPage" class="ds-page-btn" onclick="gantiHalamanTabel(1)" disabled>
                    Berikutnya <i class="bi bi-chevron-right"></i>
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
const RINGKASAN_AGENT   = <?= json_encode($ringkasanAgent, JSON_UNESCAPED_UNICODE) ?>;
const TOTAL_TABEL_DB    = <?= (int) $totalTabelDb ?>;
const AGENT_AKTIF_COUNT = <?= (int) $agentAktifCount ?>;

let agentDipilih = "semua";
let daftarUploadDb = [];
let daftarTabelManage = [];
let tabKelolaAktif = "upload";

// State untuk Modal Detail Isi Tabel
let tabelDetailAktif = "";
let halamanDetailAktif = 1;
let totalHalamanDetail = 1;
let timerCariTabel = null;

function escapeHtml(str) {
    return String(str ?? "").replace(/[&<>"']/g, m => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[m]);
}

function bukaModalDataSistem() {
    window.scrollTo({ top: 0, behavior: "smooth" });
}
function bukaModalPanduanAgent() {
    window.location.href = "/chat";
}

function tampilToastUpload(teks, ok = true) {
    const el = document.getElementById("dsUploadToast");
    el.hidden = false;
    el.className = "ds-toast " + (ok ? "is-ok" : "is-err");
    el.innerHTML = `<i class="bi ${ok ? "bi-check-circle-fill" : "bi-exclamation-triangle-fill"}"></i><span>${escapeHtml(teks)}</span>`;
}

function tampilToastKelola(teks, ok = true) {
    const el = document.getElementById("dsKelolaToast");
    el.hidden = false;
    el.className = "ds-toast " + (ok ? "is-ok" : "is-err");
    el.innerHTML = `<i class="bi ${ok ? "bi-check-circle-fill" : "bi-exclamation-triangle-fill"}"></i><span>${escapeHtml(teks)}</span>`;
}

function renderFilterKiri() {
    const ul = document.getElementById("dsFilterList");
    let html = `
        <li>
            <button type="button" class="ds-filter-btn ${agentDipilih === 'semua' ? 'is-active' : ''}"
                    onclick="pilihAgent('semua')">
                <span>Semua agent</span>
                <span class="ds-filter-count">${TOTAL_TABEL_DB}</span>
            </button>
        </li>
    `;

    RINGKASAN_AGENT.forEach(ag => {
        const kosong = ag.jumlah_dataset === 0;
        html += `
            <li>
                <button type="button" class="ds-filter-btn ${agentDipilih === ag.id ? 'is-active' : ''}"
                        onclick="pilihAgent('${ag.id}')">
                    <span>${escapeHtml(ag.nama)}</span>
                    <span class="ds-filter-count ${kosong ? 'is-empty' : ''}">${ag.jumlah_dataset}</span>
                </button>
            </li>
        `;
    });

    ul.innerHTML = html;
}

function pilihAgent(idAgent) {
    agentDipilih = idAgent;
    const titleEl = document.getElementById("dsTitle");
    const subEl = document.getElementById("dsSubtitle");
    const kpiVal = document.getElementById("kpiDatasetVal");
    const kpiSub = document.getElementById("kpiDatasetSub");
    const pill = document.getElementById("dsTablePill");

    if (idAgent === "semua") {
    titleEl.textContent = "Semua data agent";
    subEl.innerHTML = "Ringkasan tabel asli di database MySQL <strong>dimsy</strong> untuk seluruh agent &amp; data pendukung";
    kpiVal.textContent = TOTAL_TABEL_DB;
    kpiSub.textContent = `dipakai ${AGENT_AKTIF_COUNT} dari 7 agent`;
    pill.textContent = "Dataset per agent";
} else {
        const ag = RINGKASAN_AGENT.find(x => x.id === idAgent);
        titleEl.textContent = `Data ${ag.nama}`;
        subEl.textContent = `Algoritma ${ag.algoritma} • ${ag.total_baris.toLocaleString('id-ID')} total baris terdata`;
        kpiVal.textContent = ag.jumlah_dataset;
        kpiSub.textContent = ag.jumlah_dataset > 0 ? `tabel aktif di MySQL` : `belum ada tabel dimigrasi`;
        pill.textContent = `Tabel ${ag.nama}`;
    }

    renderFilterKiri();
    renderTabel();
}

function renderTabel() {
    const tbody = document.getElementById("dsTableBody");
    const q = (document.getElementById("dsSearchInput").value || "").trim().toLowerCase();

    let list = agentDipilih === "semua"
        ? RINGKASAN_AGENT
        : RINGKASAN_AGENT.filter(a => a.id === agentDipilih);

    if (q) {
        list = list.filter(a => {
            const namaTabel = a.tabel_tersedia.map(t => t.nama).join(" ").toLowerCase();
            return a.nama.toLowerCase().includes(q) ||
                   a.algoritma.toLowerCase().includes(q) ||
                   namaTabel.includes(q);
        });
    }

    if (list.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="4" style="text-align:center; color:#8c8279; padding:24px;">
                    Tidak ada agent atau tabel yang cocok dengan "${escapeHtml(q)}".
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = list.map(ag => {
        let isiDataset = "";
        if (ag.tabel_tersedia.length === 0) {
            isiDataset = `
                <span class="ds-badge-missing">
                    <i class="bi bi-clock-history"></i>
                    Belum dimigrasi ke MySQL
                </span>
            `;
        } else {
            isiDataset = `<div class="ds-chip-wrap">` +
                ag.tabel_tersedia.map(t => {
                    const liveRow = daftarTabelManage.find(x => x.nama_tabel === t.nama);
                    const jmlBaris = liveRow ? liveRow.total_baris : t.baris;
                    return `
                        <button type="button" class="ds-tbl-chip"
                                onclick="bukaDetailTabel('${escapeHtml(t.nama)}')"
                                title="Klik untuk melihat isi atau menghapus data ${escapeHtml(t.nama)}">
                            <i class="bi bi-eye"></i>
                            <span>${escapeHtml(t.nama)}</span>
                            <span class="ds-tbl-chip-rows">(${Number(jmlBaris).toLocaleString('id-ID')})</span>
                        </button>
                    `;
                }).join("") +
            `</div>`;
        }

        return `
            <tr>
                <td class="ds-td-agent">${escapeHtml(ag.nama)}</td>
                <td class="ds-td-algo">${escapeHtml(ag.algoritma)}</td>
                <td>${isiDataset}</td>
                <td class="ds-td-date">${escapeHtml(ag.diperbarui)}</td>
            </tr>
        `;
    }).join("");
}

/* ================= MODAL KELOLA & HAPUS DATA ================= */
function bukaModalKelolaData(tab = "upload") {
    document.getElementById("dsKelolaToast").hidden = true;
    document.getElementById("dsKelolaSearch").value = "";
    pilihTabKelola(tab);
    document.getElementById("modalKelolaData").classList.add("is-open");
}

function tutupModalKelolaData() {
    document.getElementById("modalKelolaData").classList.remove("is-open");
}

function pilihTabKelola(tab) {
    tabKelolaAktif = tab;
    document.querySelectorAll(".ds-kelola-tab").forEach(btn => {
        btn.setAttribute("aria-selected", String(btn.dataset.ktab === tab));
    });
    const searchEl = document.getElementById("dsKelolaSearch");
    searchEl.placeholder = tab === "upload" ? "Cari nama file upload..." : "Cari nama tabel MySQL...";
    renderIsiModalKelola();
}

function renderIsiModalKelola() {
    const bodyEl = document.getElementById("dsKelolaBody");
    const q = (document.getElementById("dsKelolaSearch").value || "").trim().toLowerCase();

    if (tabKelolaAktif === "upload") {
        const list = q
            ? daftarUploadDb.filter(u => u.nama_file.toLowerCase().includes(q) || (u.daftar_tabel || "").toLowerCase().includes(q))
            : daftarUploadDb;

        if (!list.length) {
            bodyEl.innerHTML = `<div class="ds-modal-state">Belum ada batch file upload tambahan di database.</div>`;
            return;
        }

        bodyEl.innerHTML = `
            <table class="ds-detail-table">
                <thead>
                    <tr>
                        <th class="ds-detail-num">#</th>
                        <th>Nama File Upload</th>
                        <th>Waktu</th>
                        <th>Tabel Terisi</th>
                        <th>Baris</th>
                        <th style="text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    ${list.map((u, i) => `
                        <tr>
                            <td class="ds-detail-num">${i + 1}</td>
                            <td>
                                <strong>${escapeHtml(u.nama_file)}</strong>
                                <div style="font-family:'JetBrains Mono', monospace; font-size:0.69rem; color:#78716c;">
                                    ${escapeHtml(u.id_upload)}
                                </div>
                            </td>
                            <td style="white-space:nowrap;">${escapeHtml(u.uploaded_at)}</td>
                            <td style="font-size:0.74rem; color:#57534e;">${escapeHtml(u.daftar_tabel || "-")}</td>
                            <td><strong>${Number(u.total_baris).toLocaleString('id-ID')}</strong></td>
                            <td style="text-align:right;">
                                <button type="button" class="ds-btn-del-danger"
                                        onclick="hapusBatchUpload('${escapeHtml(u.id_upload)}', '${escapeHtml(u.nama_file)}')">
                                    <i class="bi bi-trash3"></i>
                                    <span>Hapus Upload</span>
                                </button>
                            </td>
                        </tr>
                    `).join("")}
                </tbody>
            </table>
        `;
    } else {
        const list = q
            ? daftarTabelManage.filter(t => t.nama_tabel.toLowerCase().includes(q))
            : daftarTabelManage;

        if (!list.length) {
            bodyEl.innerHTML = `<div class="ds-modal-state">Tidak ada tabel yang cocok.</div>`;
            return;
        }

        bodyEl.innerHTML = `
            <table class="ds-detail-table">
                <thead>
                    <tr>
                        <th class="ds-detail-num">#</th>
                        <th>Nama Tabel MySQL</th>
                        <th>Data Awal</th>
                        <th>Data Upload</th>
                        <th>Total</th>
                        <th style="text-align:right;">Aksi Hapus</th>
                    </tr>
                </thead>
                <tbody>
                    ${list.map((t, i) => `
                        <tr>
                            <td class="ds-detail-num">${i + 1}</td>
                            <td>
                                <a href="javascript:void(0)" onclick="tutupModalKelolaData(); bukaDetailTabel('${escapeHtml(t.nama_tabel)}')"
                                   style="font-family:'JetBrains Mono', monospace; font-weight:600; color:#1c1917; text-decoration:none;">
                                    ${escapeHtml(t.nama_tabel)}
                                </a>
                            </td>
                            <td>${Number(t.baris_awal).toLocaleString('id-ID')}</td>
                            <td>
                                ${Number(t.baris_upload) > 0
                                    ? `<span class="ds-badge-pill ds-badge-warn">+${Number(t.baris_upload).toLocaleString('id-ID')}</span>`
                                    : `<span class="ds-badge-pill ds-badge-muted">0</span>`}
                            </td>
                            <td><strong>${Number(t.total_baris).toLocaleString('id-ID')}</strong></td>
                            <td style="text-align:right;">
                                <div style="display:inline-flex; gap:6px; flex-wrap:wrap; justify-content:flex-end;">
                                    <button type="button" class="ds-btn-del-soft"
                                            ${Number(t.baris_upload) === 0 ? 'disabled' : ''}
                                            onclick="hapusDataTabel('${escapeHtml(t.nama_tabel)}', 'upload_only')">
                                        <i class="bi bi-eraser"></i>
                                        <span>Hapus Upload</span>
                                    </button>
                                    <button type="button" class="ds-btn-del-danger"
                                            ${Number(t.total_baris) === 0 ? 'disabled' : ''}
                                            onclick="hapusDataTabel('${escapeHtml(t.nama_tabel)}', 'all')">
                                        <i class="bi bi-trash3"></i>
                                        <span>Kosongkan Tabel</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `).join("")}
                </tbody>
            </table>
        `;
    }
}

/* ================= UPLOAD & SINKRONISASI ================= */
const directFileInput = document.getElementById("dsDirectFile");
directFileInput.addEventListener("change", () => {
    const lbl = document.getElementById("dsDirectFileLabel");
    const btn = document.getElementById("btnDirectUpload");
    if (directFileInput.files && directFileInput.files[0]) {
        lbl.textContent = directFileInput.files[0].name;
        btn.disabled = false;
    } else {
        lbl.textContent = "Pilih file .xlsx / .csv baru…";
        btn.disabled = true;
    }
});

async function muatStatusSistem() {
    try {
        const res = await fetch("/api/data-sistem/status");
        if (!res.ok) return;

        const json = await res.json();
        if (json.status !== "ok") return;

        daftarUploadDb = Array.isArray(json.uploads) ? json.uploads : [];
        daftarTabelManage = Array.isArray(json.tables) ? json.tables : [];

        const topCnt = document.getElementById("badgeKelolaTop");
        if (topCnt) {
            topCnt.hidden = daftarUploadDb.length === 0;
            topCnt.textContent = String(daftarUploadDb.length);
        }

        const topBadge = document.getElementById("badgeJumlahData");
        if (topBadge && typeof TOTAL_TABEL_DB !== "undefined") {
            topBadge.textContent = String(TOTAL_TABEL_DB);
        }

        const tabUploadEl = document.getElementById("tabCntUpload");
        const tabTabelEl = document.getElementById("tabCntTabel");
        if (tabUploadEl) tabUploadEl.textContent = String(daftarUploadDb.length);
        if (tabTabelEl) tabTabelEl.textContent = String(daftarTabelManage.length);

        renderRiwayatUpload();
        renderTabel();

        const modalKelola = document.getElementById("modalKelolaData");
        if (modalKelola && modalKelola.classList.contains("is-open")) {
            renderIsiModalKelola();
        }
    } catch (e) {
        console.error("Gagal memuat status sistem:", e);
    }
}

function renderRiwayatUpload() {
    const box = document.getElementById("dsQueueBox");
    const badge = document.getElementById("dsUploadCountBadge");
    badge.textContent = `${daftarUploadDb.length} batch`;

    if (daftarUploadDb.length === 0) {
        box.innerHTML = `
            <div class="ds-empty-queue">
                <i class="bi bi-check2-circle d-block mb-1" style="font-size:1.3rem; color:#16a34a;"></i>
                Belum ada file upload tambahan di database.
            </div>
        `;
        return;
    }

    box.innerHTML = daftarUploadDb.map(u => `
        <div class="ds-queue-item">
            <div class="ds-queue-top">
                <span class="ds-queue-name">${escapeHtml(u.nama_file)}</span>
                <button type="button" class="ds-btn-del-danger" style="padding:3px 9px; font-size:0.69rem;"
                        onclick="hapusBatchUpload('${escapeHtml(u.id_upload)}', '${escapeHtml(u.nama_file)}')">
                    <i class="bi bi-trash3"></i>
                    <span>Hapus</span>
                </button>
            </div>
            <div class="ds-queue-meta">
                <strong>${Number(u.total_baris).toLocaleString('id-ID')} baris</strong> &bull; ${escapeHtml(u.uploaded_at)}<br>
                <span style="color:#78716c;">${escapeHtml(u.daftar_tabel || "")}</span>
            </div>
        </div>
    `).join("");
}

async function prosesUploadLangsung() {
    if (!directFileInput.files || !directFileInput.files[0]) return;
    const btn = document.getElementById("btnDirectUpload");
    btn.disabled = true;
    tampilToastUpload("Sedang membaca file & menyimpan ke MySQL…", true);

    const fd = new FormData();
    fd.append("file_data", directFileInput.files[0]);

    try {
        const res = await fetch("/data-sistem/upload", { method: "POST", body: fd });
        const json = await res.json();
        if (!res.ok || json.status !== "ok") throw new Error(json.message || "Gagal mengunggah data.");

        tampilToastUpload(json.message, true);
        directFileInput.value = "";
        document.getElementById("dsDirectFileLabel").textContent = "Pilih file .xlsx / .csv baru…";
        await muatStatusSistem();
    } catch (err) {
        tampilToastUpload(err.message, false);
        btn.disabled = false;
    }
}

async function hapusBatchUpload(idUpload, namaFile) {
    if (!confirm(`Hapus semua data yang berasal dari file "${namaFile}" (${idUpload})?\n\nData awal sistem tetap aman.`)) {
        return;
    }
    try {
        const res = await fetch("/data-sistem/hapus-upload", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ id_upload: idUpload })
        });
        const json = await res.json();
        if (!res.ok || json.status !== "ok") throw new Error(json.message || "Gagal menghapus upload.");

        tampilToastUpload(json.message, true);
        tampilToastKelola(json.message, true);
        await muatStatusSistem();
    } catch (err) {
        tampilToastUpload(err.message, false);
        tampilToastKelola(err.message, false);
    }
}

async function hapusDataTabel(namaTabel, mode) {
    if (!namaTabel) return;
    const labelAksi = mode === "all"
        ? `KOSONGKAN SELURUH ISI tabel "${namaTabel}"`
        : `hapus semua data hasil upload baru di tabel "${namaTabel}"`;
    if (!confirm(`Yakin ingin ${labelAksi}?`)) {
        return;
    }

    try {
        const res = await fetch("/data-sistem/hapus-tabel", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ nama_tabel: namaTabel, mode: mode })
        });
        const json = await res.json();
        if (!res.ok || json.status !== "ok") throw new Error(json.message || "Gagal menghapus data tabel.");

        tampilToastUpload(json.message, true);
        tampilToastKelola(json.message, true);
        await muatStatusSistem();
        if (document.getElementById("modalDetailTabel").classList.contains("is-open") && tabelDetailAktif === namaTabel) {
            muatIsiTabel();
        }
    } catch (err) {
        tampilToastUpload(err.message, false);
        tampilToastKelola(err.message, false);
    }
}

/* ================= FUNGSI MODAL DETAIL ISI TABEL ================= */
function bukaDetailTabel(namaTabel) {
    tabelDetailAktif = namaTabel;
    halamanDetailAktif = 1;
    document.getElementById("modalTblName").textContent = namaTabel;
    document.getElementById("modalTblSearch").value = "";
    document.getElementById("modalDetailTabel").classList.add("is-open");
    muatIsiTabel();
}

function tutupModalDetailTabel() {
    document.getElementById("modalDetailTabel").classList.remove("is-open");
}

function jadwalkanCariIsiTabel() {
    if (timerCariTabel) clearTimeout(timerCariTabel);
    timerCariTabel = setTimeout(() => {
        halamanDetailAktif = 1;
        muatIsiTabel();
    }, 260);
}

function gantiHalamanTabel(delta) {
    const target = halamanDetailAktif + delta;
    if (target < 1 || target > totalHalamanDetail) return;
    halamanDetailAktif = target;
    muatIsiTabel();
}

async function muatIsiTabel() {
    const bodyEl = document.getElementById("modalTblBody");
    const metaEl = document.getElementById("modalTblMeta");
    const q = (document.getElementById("modalTblSearch").value || "").trim();

    bodyEl.innerHTML = `<div class="ds-modal-state">Memuat data <strong>${escapeHtml(tabelDetailAktif)}</strong>...</div>`;

    try {
        const params = new URLSearchParams({
            page: String(halamanDetailAktif),
            limit: "50",
            q: q
        });
        const res = await fetch(`/data-sistem/tabel/${encodeURIComponent(tabelDetailAktif)}?${params.toString()}`);
        const data = await res.json();

        if (!res.ok || data.status !== "success") {
            throw new Error(data.message || "Gagal mengambil data tabel.");
        }

        totalHalamanDetail = data.total_pages || 1;
        halamanDetailAktif = data.page || 1;

        metaEl.textContent = `${data.total.toLocaleString('id-ID')} baris ditemukan • ${data.columns.length} kolom`;

        const startIdx = data.total === 0 ? 0 : ((halamanDetailAktif - 1) * data.limit) + 1;
        const endIdx = Math.min(data.total, halamanDetailAktif * data.limit);

        document.getElementById("modalPageInfo").textContent =
            data.total === 0
                ? "Tidak ada baris yang cocok"
                : `Menampilkan baris ${startIdx.toLocaleString('id-ID')}–${endIdx.toLocaleString('id-ID')} dari ${data.total.toLocaleString('id-ID')}`;

        document.getElementById("modalPageIndicator").textContent = `${halamanDetailAktif} / ${totalHalamanDetail}`;
        document.getElementById("btnPrevPage").disabled = halamanDetailAktif <= 1;
        document.getElementById("btnNextPage").disabled = halamanDetailAktif >= totalHalamanDetail;

        if (!data.rows || data.rows.length === 0) {
            bodyEl.innerHTML = `<div class="ds-modal-state">Tidak ada data yang cocok dengan pencarian "${escapeHtml(q)}".</div>`;
            return;
        }

        let html = `<table class="ds-detail-table"><thead><tr><th class="ds-detail-num">#</th>`;
        data.columns.forEach(col => {
            html += `<th>${escapeHtml(col)}</th>`;
        });
        html += `</tr></thead><tbody>`;

        data.rows.forEach((row, i) => {
            const nomor = startIdx + i;
            html += `<tr><td class="ds-detail-num">${nomor}</td>`;
            data.columns.forEach(col => {
                const val = row[col];
                if (val === null || val === undefined || val === "") {
                    html += `<td><span class="ds-cell-null">-</span></td>`;
                } else {
                    html += `<td>${escapeHtml(val)}</td>`;
                }
            });
            html += `</tr>`;
        });

        html += `</tbody></table>`;
        bodyEl.innerHTML = html;
        bodyEl.scrollTop = 0;
    } catch (err) {
        metaEl.textContent = "Gagal memuat data";
        bodyEl.innerHTML = `<div class="ds-modal-state" style="color:#b91c1c;">${escapeHtml(err.message)}</div>`;
    }
}

function unduhTabelAktifCSV() {
    if (!tabelDetailAktif) return;
    const q = (document.getElementById("modalTblSearch").value || "").trim();
    const params = new URLSearchParams({ export: "csv", q: q });
    window.location.href = `/data-sistem/tabel/${encodeURIComponent(tabelDetailAktif)}?${params.toString()}`;
}

function unduhRingkasanCSV() {
    const lines = ["Agent,Algoritma,Tabel_MySQL,Diperbarui"];
    RINGKASAN_AGENT.forEach(ag => {
        const tbl = ag.tabel_tersedia.length
            ? ag.tabel_tersedia.map(t => `${t.nama} (${t.baris} baris)`).join("; ")
            : "Belum dimigrasi";
        lines.push(`"${ag.nama}","${ag.algoritma}","${tbl}","${ag.diperbarui}"`);
    });
    const blob = new Blob([lines.join("\n")], { type: "text/csv;charset=utf-8;" });
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = "data_sistem_dimsy.csv";
    a.click();
    URL.revokeObjectURL(url);
}

document.addEventListener("DOMContentLoaded", () => {
    renderFilterKiri();
    renderTabel();
    muatStatusSistem();
});

document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
        tutupModalDetailTabel();
        tutupModalKelolaData();
    }
});
</script>
<?= $this->endSection() ?>