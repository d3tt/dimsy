<?php
/**
 * @var array $tablesMysql
 * @var int   $totalTabelDb
 */
$tablesMysql  = $tablesMysql  ?? [];
$totalTabelDb = $totalTabelDb ?? count($tablesMysql);
?>
<?= $this->extend('layout/template') ?>

<?= $this->section('content') ?>

<style>
    .dn-hub-container {
        width: 100%;
        max-width: 1060px;
        margin: 0 auto;
        padding: 10px 0 22px 0;
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    /* Hero Heading + Maskot */
    .dn-hub-hero {
        text-align: center;
        margin-bottom: 24px;
        max-width: 680px;
    }
    .dn-hub-mascot {
        width: 62px;
        height: auto;
        margin: 0 auto 8px auto;
        display: block;
        filter: drop-shadow(0 8px 16px rgba(246, 115, 28, 0.22));
        animation: floatMascotHub 3s ease-in-out infinite;
    }
    @keyframes floatMascotHub {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-5px); }
    }
    .dn-hub-title {
        font-size: 2rem;
        font-weight: 600;
        color: #1c1917;
        letter-spacing: -0.02em;
        margin: 0 0 8px 0;
    }
    .dn-hub-subtitle {
        font-size: 0.9rem;
        color: #78716c;
        margin: 0;
        line-height: 1.55;
    }

    /* =====================================================================
       KELOMPOK AGENT (2 GRUP FUNGSI: 4 KOMERSIAL + 3 OPERASIONAL)
       ===================================================================== */
    .dn-agent-group {
        width: 100%;
        margin-bottom: 22px;
    }
    .dn-agent-group.is-last {
        margin-bottom: 30px;
    }

    .dn-group-head {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 12px;
        flex-wrap: wrap;
    }
    .dn-group-pill {
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.69rem;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 50px;
        background: #fff3eb;
        color: #c2410c;
        border: 1px solid #fed7aa;
        letter-spacing: 0.02em;
    }
    .dn-agent-group.is-ops .dn-group-pill {
        background: #e6f7f1;
        color: #047857;
        border-color: #86dfc1;
    }
    .dn-group-title {
        font-size: 0.86rem;
        font-weight: 600;
        color: #1c1917;
    }
    .dn-group-sub {
        font-size: 0.75rem;
        color: #8c8279;
    }
    .dn-group-line {
        flex: 1;
        height: 1px;
        background: #efe6dc;
        min-width: 24px;
    }

    .dn-agents-row {
        width: 100%;
        display: grid;
        gap: 16px;
    }
    .dn-agents-row.cols-4 {
        grid-template-columns: repeat(4, 1fr);
    }
    .dn-agents-row.cols-3 {
        grid-template-columns: repeat(3, 1fr);
    }

    .dn-agent-card {
        background: #ffffff;
        border: 1px solid #ede7e0;
        border-radius: 18px;
        padding: 18px 18px 16px 18px;
        text-decoration: none;
        color: inherit;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 158px;
        box-shadow: 0 4px 16px rgba(28, 25, 23, 0.03);
        transition:
            transform 0.22s cubic-bezier(0.22, 1, 0.36, 1),
            border-color 0.22s ease,
            box-shadow 0.22s ease;
    }
    .dn-agent-card:hover {
        transform: translateY(-4px);
        border-color: #f6731c;
        box-shadow: 0 14px 30px rgba(185, 28, 28, 0.09);
    }
    .dn-agent-group.is-ops .dn-agent-card:hover {
        border-color: #10b981;
        box-shadow: 0 14px 30px rgba(4, 120, 87, 0.09);
    }

    .dn-agent-card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 14px;
    }
    .dn-agent-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: #fff3eb;
        color: #c2410c;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
        transition: background 0.2s ease, color 0.2s ease;
    }
    .dn-agent-card:hover .dn-agent-icon {
        background: linear-gradient(135deg, #b91c1c 0%, #f6731c 100%);
        color: #ffffff;
    }
    .dn-agent-group.is-ops .dn-agent-icon {
        background: #e6f7f1;
        color: #047857;
    }
    .dn-agent-group.is-ops .dn-agent-card:hover .dn-agent-icon {
        background: linear-gradient(135deg, #047857 0%, #10b981 100%);
        color: #ffffff;
    }

    .dn-agent-algo {
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.67rem;
        font-weight: 500;
        color: #8c8279;
        text-align: right;
        line-height: 1.25;
    }

    .dn-agent-name {
        font-size: 0.93rem;
        font-weight: 600;
        color: #1c1917;
        margin-bottom: 5px;
        line-height: 1.3;
    }
    .dn-agent-desc {
        font-size: 0.76rem;
        color: #78716c;
        line-height: 1.48;
        margin-bottom: 12px;
    }

    .dn-agent-enter {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.74rem;
        font-weight: 600;
        color: #c2410c;
        opacity: 0.8;
        transition: opacity 0.2s ease, transform 0.2s ease;
    }
    .dn-agent-group.is-ops .dn-agent-enter {
        color: #047857;
    }
    .dn-agent-card:hover .dn-agent-enter {
        opacity: 1;
        transform: translateX(3px);
    }

    /* =====================================================================
       KOTAK UPLOAD DATA
       ===================================================================== */
    .dn-upload-card {
        width: 100%;
        max-width: 780px;
        background: #ffffff;
        border: 1.5px solid #ede7e0;
        border-radius: 20px;
        padding: 18px 20px 16px 20px;
        box-shadow: 0 8px 26px rgba(28, 25, 23, 0.04);
        transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
    }
    .dn-upload-card.is-dragover {
        border-color: #f6731c;
        border-style: dashed;
        background: #fffaf5;
        box-shadow: 0 12px 30px rgba(246, 115, 28, 0.12);
    }

    .dn-upload-dropzone {
        border: 1.5px dashed #e5ddd4;
        border-radius: 14px;
        padding: 16px 18px;
        background: #fcfaf8;
        cursor: pointer;
        transition: border-color 0.18s ease, background 0.18s ease;
    }
    .dn-upload-dropzone:hover {
        border-color: #fdba74;
        background: #fff7ed;
    }

    .dn-dropzone-empty {
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .dn-dropzone-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        background: #ffedd5;
        color: #c2410c;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }
    .dn-dropzone-title {
        font-size: 0.86rem;
        font-weight: 600;
        color: #292524;
    }
    .dn-dropzone-sub {
        font-size: 0.75rem;
        color: #78716c;
        margin-top: 2px;
    }

    .dn-file-chips-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 12px;
    }
    .dn-file-chips-wrap:empty {
        display: none;
    }
    .dn-file-chip {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #ffffff;
        border: 1px solid #e7ded5;
        border-radius: 10px;
        padding: 6px 11px;
        font-size: 0.77rem;
        color: #292524;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.03);
    }
    .dn-file-chip i.bi-file-earmark-spreadsheet {
        color: #15803d;
        font-size: 0.92rem;
    }
    .dn-file-chip-meta {
        color: #78716c;
        font-size: 0.72rem;
    }
    .dn-file-chip-remove {
        border: none;
        background: transparent;
        color: #a8a29e;
        padding: 0 2px;
        cursor: pointer;
        line-height: 1;
        font-size: 0.9rem;
    }
    .dn-file-chip-remove:hover {
        color: #dc2626;
    }

    /* Bar Progres Upload */
    .dn-upload-progress-box {
        display: none;
        margin-top: 12px;
        padding: 10px 14px;
        border-radius: 12px;
        background: #fff7ed;
        border: 1px solid #fed7aa;
    }
    .dn-upload-progress-box.is-visible {
        display: block;
    }
    .dn-upload-progress-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.75rem;
        font-weight: 600;
        color: #9a3412;
        margin-bottom: 6px;
    }
    .dn-progress-track {
        width: 100%;
        height: 6px;
        border-radius: 50px;
        background: #ffedd5;
        overflow: hidden;
    }
    .dn-progress-fill {
        width: 0%;
        height: 100%;
        border-radius: 50px;
        background: linear-gradient(90deg, #b91c1c 0%, #f6731c 100%);
        transition: width 0.25s ease;
    }

    /* Footer Bar di Dalam Kartu Upload */
    .dn-upload-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: 14px;
        flex-wrap: wrap;
    }
    .dn-upload-hint {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.75rem;
        color: #8c8279;
    }
    .dn-upload-hint strong {
        color: #292524;
        font-weight: 600;
    }

    .dn-btn-submit-upload {
        border: none;
        background: #c2410c;
        color: #ffffff;
        font-size: 0.82rem;
        font-weight: 600;
        padding: 9px 20px;
        border-radius: 11px;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        cursor: pointer;
        box-shadow: 0 6px 16px rgba(194, 65, 12, 0.22);
        transition: all 0.18s ease;
    }
    .dn-btn-submit-upload:hover:not(:disabled) {
        background: #9a3412;
        transform: translateY(-1px);
    }
    .dn-btn-submit-upload:disabled {
        background: #e7e2dc;
        color: #a8a29e;
        box-shadow: none;
        cursor: not-allowed;
    }

    /* Toast Notifikasi Upload */
    .dn-upload-status {
        margin-top: 10px;
        font-size: 0.77rem;
        display: none;
        align-items: center;
        gap: 7px;
        padding: 8px 12px;
        border-radius: 10px;
    }
    .dn-upload-status.is-success {
        display: flex;
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #166534;
    }
    .dn-upload-status.is-error {
        display: flex;
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }

    /* =====================================================================
       MODAL DATA SISTEM & PANDUAN 7 AGENT
       ===================================================================== */
    .dn-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 10500;
        background: rgba(28, 25, 23, 0.42);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }
    .dn-modal-backdrop.is-open {
        display: flex;
    }
    .dn-modal-panel {
        width: min(680px, 96vw);
        max-height: 84vh;
        background: #ffffff;
        border: 1px solid #ede7e0;
        border-radius: 22px;
        box-shadow: 0 24px 60px rgba(28, 25, 23, 0.18);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        animation: modalIn 0.18s ease-out forwards;
    }
    .dn-modal-panel.is-wide {
        width: min(900px, 96vw);
    }
    @keyframes modalIn {
        from { opacity: 0; transform: translateY(8px) scale(0.98); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .dn-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 22px;
        border-bottom: 1px solid #f1ece6;
        background: #fcfaf8;
    }
    .dn-modal-head-title {
        font-size: 0.96rem;
        font-weight: 700;
        color: #1c1917;
    }
    .dn-modal-head-sub {
        font-size: 0.75rem;
        color: #78716c;
        margin-top: 2px;
    }
    .dn-modal-close {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        border: 1px solid #e7e2dc;
        background: #ffffff;
        color: #57534e;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .dn-modal-close:hover {
        background: #fee2e2;
        border-color: #fecaca;
        color: #b91c1c;
    }
    .dn-modal-body {
        padding: 18px 22px 22px 22px;
        overflow-y: auto;
    }
    .dn-modal-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 13px 22px;
        border-top: 1px solid #f1ece6;
        background: #fcfaf8;
    }
    .dn-modal-foot-note {
        font-size: 0.74rem;
        color: #78716c;
    }
    .dn-btn-detail-data {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 8px 16px;
        border-radius: 10px;
        background: #c2410c;
        color: #ffffff;
        font-size: 0.79rem;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        transition: background 0.18s ease, transform 0.18s ease;
    }
    .dn-btn-detail-data:hover {
        background: #9a3412;
        color: #ffffff;
        transform: translateY(-1px);
    }

    /* Daftar File & Tabel di Modal Data Sistem */
    .dn-sys-section-label {
        font-size: 0.72rem;
        font-weight: 600;
        color: #8c8279;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin: 4px 0 9px 0;
    }
    .dn-sys-section-label.has-gap {
        margin-top: 16px;
    }
    .dn-sys-file-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 11px 14px;
        border: 1px solid #f1ece6;
        border-radius: 14px;
        margin-bottom: 9px;
        background: #ffffff;
    }
    .dn-sys-file-left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }
    .dn-sys-file-ico {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: #f0fdf4;
        color: #15803d;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
    }
    .dn-sys-file-ico.is-mysql {
        background: #fff3eb;
        color: #c2410c;
    }
    .dn-sys-file-name {
        font-size: 0.84rem;
        font-weight: 600;
        color: #1c1917;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .dn-sys-file-name.is-mono {
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.79rem;
    }
    .dn-sys-file-meta {
        font-size: 0.73rem;
        color: #78716c;
    }
    .dn-sys-badge-ok {
        font-size: 0.7rem;
        font-weight: 600;
        color: #15803d;
        background: #dcfce7;
        padding: 3px 10px;
        border-radius: 50px;
        white-space: nowrap;
    }

    /* Grid Panduan 7 Agent Berkelompok */
    .dn-guide-sec-label {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #c2410c;
        margin: 0 0 9px 0;
    }
    .dn-guide-sec-label.is-ops {
        color: #047857;
        margin-top: 16px;
    }
    .dn-guide-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }
    .dn-guide-item {
        border: 1px solid #f1ece6;
        border-radius: 14px;
        padding: 12px 14px;
        background: #fcfaf8;
        text-decoration: none;
        color: inherit;
        display: flex;
        flex-direction: column;
        gap: 4px;
        transition: border-color 0.16s ease, background 0.16s ease;
    }
    .dn-guide-item:hover {
        border-color: #fdba74;
        background: #fff8f2;
    }
    .dn-guide-item.is-ops:hover {
        border-color: #86dfc1;
        background: #f2fbf7;
    }
    .dn-guide-item-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .dn-guide-item-title {
        font-size: 0.83rem;
        font-weight: 700;
        color: #1c1917;
    }
    .dn-guide-item-desc {
        font-size: 0.74rem;
        color: #57534e;
        line-height: 1.45;
    }

    @media (max-width: 991.98px) {
        .dn-agents-row.cols-4,
        .dn-agents-row.cols-3 {
            grid-template-columns: repeat(2, 1fr);
        }
        .dn-guide-grid {
            grid-template-columns: 1fr;
        }
    }
    @media (max-width: 575.98px) {
        .dn-hub-title {
            font-size: 1.5rem;
        }
        .dn-agents-row.cols-4,
        .dn-agents-row.cols-3 {
            grid-template-columns: 1fr;
        }
        .dn-group-line {
            display: none;
        }
        .dn-modal-foot {
            flex-direction: column;
            align-items: stretch;
            text-align: center;
        }
    }
</style>

<div class="dn-hub-container">

    <!-- Judul Utama + Maskot -->
    <div class="dn-hub-hero">
        <img src="/img/dimsy_mascot.png" alt="Maskot Dimsy" class="dn-hub-mascot">
        <h1 class="dn-hub-title">Mau dibantu soal apa hari ini?</h1>
        <p class="dn-hub-subtitle">
            Pilih salah satu dari 7 agent spesialis Dapoyumya sesuai fokus analisisnya, atau unggah data terbaru ke sistem.
        </p>
    </div>

    <!-- KELOMPOK 1: CUSTOMER, PRODUCT & REVENUE (4 AGENT) -->
    <section class="dn-agent-group">
        <div class="dn-group-head">
            <span class="dn-group-pill">01</span>
            <span class="dn-group-title">Customer, Product &amp; Revenue</span>
            <span class="dn-group-sub">&bull; Ulasan pelanggan, katalog menu, omzet &amp; promo</span>
            <span class="dn-group-line"></span>
        </div>

        <div class="dn-agents-row cols-4">
            <!-- 1. Agent Sentiment -->
            <a href="/agent/sentimen" class="dn-agent-card">
                <div>
                    <div class="dn-agent-card-top">
                        <div class="dn-agent-icon"><i class="bi bi-chat-square-heart"></i></div>
                        <span class="dn-agent-algo">TF-IDF + Naive Bayes</span>
                    </div>
                    <div class="dn-agent-name">Agent Sentiment</div>
                    <div class="dn-agent-desc">Ringkasan ulasan pelanggan, tingkat kepuasan, dan identifikasi keluhan utama</div>
                </div>
                <div class="dn-agent-enter">Masuk agent <i class="bi bi-arrow-right"></i></div>
            </a>

            <!-- 2. Agent Product -->
            <a href="/agent/produk" class="dn-agent-card">
                <div>
                    <div class="dn-agent-card-top">
                        <div class="dn-agent-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 18h20"/>
                                <path d="M4 18a8 8 0 0 1 16 0"/>
                                <path d="M12 10V7"/>
                                <path d="M10 7h4"/>
                            </svg>
                        </div>
                        <span class="dn-agent-algo">DFS + Expert System</span>
                    </div>
                    <div class="dn-agent-name">Agent Product</div>
                    <div class="dn-agent-desc">Katalog 36 varian menu, diagnosis performa margin &amp; simulasi harga ukuran baru</div>
                </div>
                <div class="dn-agent-enter">Masuk agent <i class="bi bi-arrow-right"></i></div>
            </a>

            <!-- 3. Agent Sales -->
            <a href="/agent/sales" class="dn-agent-card">
                <div>
                    <div class="dn-agent-card-top">
                        <div class="dn-agent-icon"><i class="bi bi-graph-up-arrow"></i></div>
                        <span class="dn-agent-algo">BFS + ANN</span>
                    </div>
                    <div class="dn-agent-name">Agent Sales</div>
                    <div class="dn-agent-desc">Riwayat omzet harian, banding Stand SP vs Batu Aji, menu terlaris &amp; prediksi</div>
                </div>
                <div class="dn-agent-enter">Masuk agent <i class="bi bi-arrow-right"></i></div>
            </a>

            <!-- 4. Agent Marketing -->
            <a href="/agent/marketing" class="dn-agent-card">
                <div>
                    <div class="dn-agent-card-top">
                        <div class="dn-agent-icon"><i class="bi bi-megaphone"></i></div>
                        <span class="dn-agent-algo">GA + Rule-Based</span>
                    </div>
                    <div class="dn-agent-name">Agent Marketing</div>
                    <div class="dn-agent-desc">Rekomendasi paket bundling, simulasi aturan promo aman &amp; kampanye momen</div>
                </div>
                <div class="dn-agent-enter">Masuk agent <i class="bi bi-arrow-right"></i></div>
            </a>
        </div>
    </section>

    <!-- KELOMPOK 2: KITCHEN, INVENTORY & WASTE (3 AGENT) -->
    <section class="dn-agent-group is-ops is-last">
        <div class="dn-group-head">
            <span class="dn-group-pill">02</span>
            <span class="dn-group-title">Kitchen, Inventory &amp; Waste</span>
            <span class="dn-group-sub">&bull; Dapur produksi, stok bahan &amp; pencegahan waste</span>
            <span class="dn-group-line"></span>
        </div>

        <div class="dn-agents-row cols-3">
            <!-- 5. Agent Recipe -->
            <a href="/agent/resep" class="dn-agent-card">
                <div>
                    <div class="dn-agent-card-top">
                        <div class="dn-agent-icon"><i class="bi bi-journal-text"></i></div>
                        <span class="dn-agent-algo">Expert System</span>
                    </div>
                    <div class="dn-agent-name">Agent Recipe</div>
                    <div class="dn-agent-desc">Takaran bahan baku standar, rencana produksi harian &amp; simulasi stok manual</div>
                </div>
                <div class="dn-agent-enter">Masuk agent <i class="bi bi-arrow-right"></i></div>
            </a>

            <!-- 6. Agent Inventory -->
            <a href="/agent/inventori" class="dn-agent-card">
                <div>
                    <div class="dn-agent-card-top">
                        <div class="dn-agent-icon"><i class="bi bi-shop"></i></div>
                        <span class="dn-agent-algo">DFS + Evolutionary</span>
                    </div>
                    <div class="dn-agent-name">Agent Inventory</div>
                    <div class="dn-agent-desc">Pantau stok bahan kritis, dampak stok habis ke menu &amp; alokasi ke SP dan Batu Aji</div>
                </div>
                <div class="dn-agent-enter">Masuk agent <i class="bi bi-arrow-right"></i></div>
            </a>

            <!-- 7. Agent Food Waste -->
            <a href="/agent/foodwaste" class="dn-agent-card">
                <div>
                    <div class="dn-agent-card-top">
                        <div class="dn-agent-icon"><i class="bi bi-recycle"></i></div>
                        <span class="dn-agent-algo">Fuzzy Logic</span>
                    </div>
                    <div class="dn-agent-name">Agent Food Waste</div>
                    <div class="dn-agent-desc">Estimasi kerugian bahan atau paket terbuang, skor risiko &amp; strategi pencegahan</div>
                </div>
                <div class="dn-agent-enter">Masuk agent <i class="bi bi-arrow-right"></i></div>
            </a>
        </div>
    </section>

    <!-- Kotak Upload Data -->
    <div id="uploadCard" class="dn-upload-card">
        <input type="file" id="fileDataInput" accept=".xlsx,.xls,.csv" multiple hidden onchange="handlePilihFile(event)">

        <div id="uploadDropzone" class="dn-upload-dropzone" onclick="document.getElementById('fileDataInput').click()">
            <div class="dn-dropzone-empty">
                <div class="dn-dropzone-icon">
                    <i class="bi bi-cloud-arrow-up"></i>
                </div>
                <div>
                    <div class="dn-dropzone-title">Klik atau seret file data baru ke sini</div>
                    <div class="dn-dropzone-sub">File yang diunggah akan masuk ke Data Sistem untuk digunakan oleh ketujuh agent</div>
                </div>
            </div>

            <!-- Daftar Chip File Terpilih -->
            <div id="fileChipsWrap" class="dn-file-chips-wrap" onclick="event.stopPropagation()"></div>
        </div>

        <!-- Bar Progres Validasi -->
        <div id="uploadProgressBox" class="dn-upload-progress-box">
            <div class="dn-upload-progress-top">
                <span id="uploadProgressLabel">Mengunggah &amp; memvalidasi data ke MySQL...</span>
                <span id="uploadProgressPct">0%</span>
            </div>
            <div class="dn-progress-track">
                <div id="uploadProgressFill" class="dn-progress-fill"></div>
            </div>
        </div>

        <!-- Pesan Status Upload -->
        <div id="uploadStatusMsg" class="dn-upload-status"></div>

        <!-- Baris Footer Upload -->
        <div class="dn-upload-footer">
            <span id="uploadHintText" class="dn-upload-hint">
                <i class="bi bi-file-earmark-spreadsheet"></i>
                <span>.xlsx atau .csv &bull; langsung tersimpan ke MySQL &amp; Data Sistem</span>
            </span>

            <button type="button" id="btnSubmitUpload" class="dn-btn-submit-upload" onclick="prosesUploadData()" disabled>
                <i class="bi bi-check2-circle"></i>
                <span>Validasi &amp; Simpan</span>
            </button>
        </div>
    </div>

</div>

<!-- Modal Data Sistem -->
<div id="modalDataSistem" class="dn-modal-backdrop" onclick="tutupModalDataSistem()">
    <div class="dn-modal-panel" onclick="event.stopPropagation()">
        <div class="dn-modal-head">
            <div>
                <div class="dn-modal-head-title">Data Sistem Dapoyumya</div>
                <div class="dn-modal-head-sub">Ringkasan tabel aktif di MySQL <strong>dimsy</strong> serta riwayat upload yang tersimpan</div>
            </div>
            <button type="button" class="dn-modal-close" onclick="tutupModalDataSistem()" title="Tutup">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div id="daftarDataSistemBody" class="dn-modal-body"></div>
        <div class="dn-modal-foot">
            <span class="dn-modal-foot-note">Kelola dataset per agent &amp; hapus data per upload / per tabel</span>
            <a href="/data-sistem" class="dn-btn-detail-data">
                <span>Detail Data Sistem</span>
                <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>
</div>

<!-- Modal Panduan 7 Agent -->
<div id="modalPanduanAgent" class="dn-modal-backdrop" onclick="tutupModalPanduanAgent()">
    <div class="dn-modal-panel is-wide" onclick="event.stopPropagation()">
        <div class="dn-modal-head">
            <div>
                <div class="dn-modal-head-title">Panduan 7 Agent Dimsy AI</div>
                <div class="dn-modal-head-sub">Klik agent mana pun untuk langsung masuk ke ruang kerja &amp; panduan detailnya</div>
            </div>
            <button type="button" class="dn-modal-close" onclick="tutupModalPanduanAgent()" title="Tutup">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="dn-modal-body">
            <div class="dn-guide-sec-label">01 &bull; Customer, Product &amp; Revenue</div>
            <div class="dn-guide-grid">
                <a href="/agent/sentimen" class="dn-guide-item">
                    <div class="dn-guide-item-head">
                        <span class="dn-guide-item-title">01 &bull; Agent Sentiment</span>
                        <span class="dn-agent-algo">TF-IDF + Naive Bayes</span>
                    </div>
                    <div class="dn-guide-item-desc">Ringkas sentimen ulasan pelanggan, evaluasi per aspek keluhan, dan uji klasifikasi ulasan baru.</div>
                </a>
                <a href="/agent/produk" class="dn-guide-item">
                    <div class="dn-guide-item-head">
                        <span class="dn-guide-item-title">02 &bull; Agent Product</span>
                        <span class="dn-agent-algo">DFS + Expert System</span>
                    </div>
                    <div class="dn-guide-item-desc">Telusuri katalog 36 varian, diagnosis margin kotor tiap menu, dan simulasikan harga ukuran isi baru.</div>
                </a>
                <a href="/agent/sales" class="dn-guide-item">
                    <div class="dn-guide-item-head">
                        <span class="dn-guide-item-title">03 &bull; Agent Sales</span>
                        <span class="dn-agent-algo">BFS + ANN</span>
                    </div>
                    <div class="dn-guide-item-desc">Bandingkan performa Stand SP vs Batu Aji, cek riwayat transaksi harian, menu terlaris, dan prediksi ANN.</div>
                </a>
                <a href="/agent/marketing" class="dn-guide-item">
                    <div class="dn-guide-item-head">
                        <span class="dn-guide-item-title">04 &bull; Agent Marketing</span>
                        <span class="dn-agent-algo">GA + Rule-Based</span>
                    </div>
                    <div class="dn-guide-item-desc">Susun paket bundling optimal, uji syarat promo terhadap margin &amp; AOV, serta rencanakan kampanye momen.</div>
                </a>
            </div>

            <div class="dn-guide-sec-label is-ops">02 &bull; Kitchen, Inventory &amp; Waste</div>
            <div class="dn-guide-grid">
                <a href="/agent/resep" class="dn-guide-item is-ops">
                    <div class="dn-guide-item-head">
                        <span class="dn-guide-item-title">05 &bull; Agent Recipe</span>
                        <span class="dn-agent-algo">Expert System</span>
                    </div>
                    <div class="dn-guide-item-desc">Cek kapasitas menu hari ini, hitung kebutuhan bahan per target produksi, dan uji simulasi stok manual.</div>
                </a>
                <a href="/agent/inventori" class="dn-guide-item is-ops">
                    <div class="dn-guide-item-head">
                        <span class="dn-guide-item-title">06 &bull; Agent Inventory</span>
                        <span class="dn-agent-algo">DFS + Evolutionary</span>
                    </div>
                    <div class="dn-guide-item-desc">Pantau stok bahan kritis &amp; waspada, telusuri dampak ke varian menu, dan optimalkan alokasi ke Stand SP &amp; Batu Aji.</div>
                </a>
                <a href="/agent/foodwaste" class="dn-guide-item is-ops">
                    <div class="dn-guide-item-head">
                        <span class="dn-guide-item-title">07 &bull; Agent Food Waste</span>
                        <span class="dn-agent-algo">Fuzzy Logic</span>
                    </div>
                    <div class="dn-guide-item-desc">Hitung estimasi kerugian bahan atau produk terbuang, cek peringkat risiko, dan susun langkah pencegahan.</div>
                </a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
const API_UPLOAD_URL = "/data-sistem/upload";
const API_STATUS_URL = "/api/data-sistem/status";
const TOTAL_TABEL_SISTEM = <?= (int) $totalTabelDb ?>;
const TABEL_MYSQL = <?= json_encode(array_values($tablesMysql), JSON_UNESCAPED_UNICODE) ?>;

let antreanFileUpload = [];
let riwayatUploadDb = [];

function escapeHtml(str) {
    return String(str ?? "").replace(/[&<>"']/g, m => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[m]);
}

function formatUkuranFile(bytes) {
    if (bytes < 1024) return bytes + " B";
    if (bytes < 1048576) return (bytes / 1024).toFixed(1) + " KB";
    return (bytes / 1048576).toFixed(2) + " MB";
}

function hitungBarisCSV(file) {
    return new Promise((resolve) => {
        if (!file.name.toLowerCase().endsWith(".csv")) {
            resolve(null);
            return;
        }
        const reader = new FileReader();
        reader.onload = (e) => {
            const lines = String(e.target.result || "").split(/\r?\n/).filter(l => l.trim() !== "");
            resolve(Math.max(0, lines.length - 1));
        };
        reader.onerror = () => resolve(null);
        reader.readAsText(file);
    });
}

async function tambahFileKeAntrean(fileList) {
    const allowedExt = [".xlsx", ".csv"];
    sembunyikanStatusUpload();

    for (const file of Array.from(fileList)) {
        const lower = file.name.toLowerCase();
        const valid = allowedExt.some(ext => lower.endsWith(ext));
        if (!valid) {
            tampilkanStatusUpload("error", `Format file "${file.name}" tidak didukung. Gunakan file .xlsx atau .csv.`);
            continue;
        }
        const sudahAda = antreanFileUpload.some(item => item.file.name === file.name && item.file.size === file.size);
        if (sudahAda) continue;

        const jumlahBaris = await hitungBarisCSV(file);
        antreanFileUpload.push({
            id: "f_" + Date.now() + "_" + Math.random().toString(36).slice(2, 6),
            file: file,
            baris: jumlahBaris
        });
    }
    renderFileChips();
}

function handlePilihFile(event) {
    if (event.target.files && event.target.files.length > 0) {
        tambahFileKeAntrean(event.target.files);
    }
    event.target.value = "";
}

function hapusFileAntrean(idFile) {
    antreanFileUpload = antreanFileUpload.filter(item => item.id !== idFile);
    renderFileChips();
}

function renderFileChips() {
    const wrap = document.getElementById("fileChipsWrap");
    const btnSubmit = document.getElementById("btnSubmitUpload");
    const hintText = document.getElementById("uploadHintText");

    btnSubmit.disabled = antreanFileUpload.length === 0;

    if (hintText) {
        hintText.innerHTML = antreanFileUpload.length > 0
            ? `<i class="bi bi-check2-square" style="color:#c2410c;"></i><span><strong>${antreanFileUpload.length} file</strong> siap divalidasi &amp; disimpan ke MySQL</span>`
            : `<i class="bi bi-file-earmark-spreadsheet"></i><span>.xlsx atau .csv &bull; langsung tersimpan ke MySQL &amp; Data Sistem</span>`;
    }

    wrap.innerHTML = antreanFileUpload.map(item => {
        const meta = item.baris !== null
            ? `${item.baris} baris`
            : formatUkuranFile(item.file.size);
        return `
            <div class="dn-file-chip">
                <i class="bi bi-file-earmark-spreadsheet"></i>
                <span>${escapeHtml(item.file.name)}</span>
                <span class="dn-file-chip-meta">${escapeHtml(meta)}</span>
                <button type="button" class="dn-file-chip-remove" onclick="hapusFileAntrean('${item.id}')" title="Hapus file">
                    <i class="bi bi-x"></i>
                </button>
            </div>
        `;
    }).join("");
}

function tampilkanStatusUpload(tipe, pesan) {
    const el = document.getElementById("uploadStatusMsg");
    el.className = "dn-upload-status " + (tipe === "success" ? "is-success" : "is-error");
    const ikon = tipe === "success" ? "bi-check-circle-fill" : "bi-exclamation-triangle-fill";
    el.innerHTML = `<i class="bi ${ikon}"></i><span>${escapeHtml(pesan)}</span>`;
}

function sembunyikanStatusUpload() {
    const el = document.getElementById("uploadStatusMsg");
    el.className = "dn-upload-status";
    el.innerHTML = "";
}

async function prosesUploadData() {
    if (antreanFileUpload.length === 0) return;

    const btnSubmit = document.getElementById("btnSubmitUpload");
    const progressBox = document.getElementById("uploadProgressBox");
    const progressFill = document.getElementById("uploadProgressFill");
    const progressPct = document.getElementById("uploadProgressPct");
    const progressLabel = document.getElementById("uploadProgressLabel");

    btnSubmit.disabled = true;
    sembunyikanStatusUpload();
    progressBox.classList.add("is-visible");
    progressFill.style.width = "35%";
    progressPct.textContent = "35%";
    progressLabel.textContent = "Mengunggah & menyimpan ke database MySQL...";

    let suksesCount = 0;
    let totalBarisMasuk = 0;
    const errors = [];

    for (let i = 0; i < antreanFileUpload.length; i++) {
        const item = antreanFileUpload[i];
        const formData = new FormData();
        formData.append("file_data", item.file);

        try {
            const res = await fetch(API_UPLOAD_URL, {
                method: "POST",
                body: formData
            });
            const json = await res.json();
            if (!res.ok || json.status !== "ok") {
                errors.push(`${item.file.name}: ${json.message || "Gagal diproses."}`);
            } else {
                suksesCount++;
                totalBarisMasuk += Number(json.total_baris || 0);
            }
        } catch (err) {
            errors.push(`${item.file.name}: ${err.message}`);
        }

        const pct = Math.round(((i + 1) / antreanFileUpload.length) * 100);
        progressFill.style.width = `${pct}%`;
        progressPct.textContent = `${pct}%`;
    }

    await sinkronStatusDatabase();

    setTimeout(() => {
        progressBox.classList.remove("is-visible");
        progressFill.style.width = "0%";

        if (suksesCount > 0) {
            antreanFileUpload = [];
            renderFileChips();
            tampilkanStatusUpload(
                "success",
                `${suksesCount} file (${totalBarisMasuk.toLocaleString("id-ID")} baris) tersimpan di MySQL & muncul di Data Sistem.`
            );
        }
        if (errors.length > 0) {
            tampilkanStatusUpload("error", errors.join(" | "));
            btnSubmit.disabled = antreanFileUpload.length === 0;
        }
    }, 350);
}

async function sinkronStatusDatabase() {
    try {
        const res = await fetch(API_STATUS_URL);
        if (!res.ok) return;
        const json = await res.json();
        if (json.status === "ok") {
            riwayatUploadDb = Array.isArray(json.uploads) ? json.uploads : [];
            renderDaftarDataSistem();
        }
    } catch (e) {
        console.error(e);
    }
    const badge = document.getElementById("badgeJumlahData");
    if (badge) badge.textContent = String(TOTAL_TABEL_SISTEM);
}

function renderDaftarDataSistem() {
    const body = document.getElementById("daftarDataSistemBody");
    if (!body) return;

    let html = "";

    if (riwayatUploadDb.length > 0) {
        html += `<div class="dn-sys-section-label">Batch Upload Tersimpan di MySQL (${riwayatUploadDb.length})</div>`;
        html += riwayatUploadDb.map(u => `
            <div class="dn-sys-file-item">
                <div class="dn-sys-file-left">
                    <div class="dn-sys-file-ico"><i class="bi bi-file-earmark-spreadsheet"></i></div>
                    <div style="min-width: 0;">
                        <div class="dn-sys-file-name" title="${escapeHtml(u.nama_file)}">${escapeHtml(u.nama_file)}</div>
                        <div class="dn-sys-file-meta">${Number(u.total_baris).toLocaleString("id-ID")} baris &bull; ${escapeHtml(u.uploaded_at)}</div>
                    </div>
                </div>
                <span class="dn-sys-badge-ok">${escapeHtml(u.id_upload)}</span>
            </div>
        `).join("");
    }

    if (TABEL_MYSQL.length > 0) {
        html += `<div class="dn-sys-section-label ${riwayatUploadDb.length > 0 ? "has-gap" : ""}">Tabel Aktif di MySQL dimsy (${TABEL_MYSQL.length})</div>`;
        html += TABEL_MYSQL.map(tbl => `
            <div class="dn-sys-file-item">
                <div class="dn-sys-file-left">
                    <div class="dn-sys-file-ico is-mysql"><i class="bi bi-table"></i></div>
                    <div style="min-width: 0;">
                        <div class="dn-sys-file-name is-mono" title="${escapeHtml(tbl.nama)}">${escapeHtml(tbl.nama)}</div>
                        <div class="dn-sys-file-meta">${Number(tbl.baris).toLocaleString("id-ID")} baris &bull; Diperbarui ${escapeHtml(tbl.diperbarui)}</div>
                    </div>
                </div>
                <span class="dn-sys-badge-ok">Aktif di MySQL</span>
            </div>
        `).join("");
    }

    if (!html) {
        html = `
            <div class="text-center py-4 text-muted" style="font-size: 0.84rem;">
                <i class="bi bi-folder2-open d-block mb-2" style="font-size: 1.8rem; color: #d6d3d1;"></i>
                Belum ada tabel di database atau file yang diunggah ke Data Sistem.
            </div>
        `;
    }

    body.innerHTML = html;
}

function bukaModalDataSistem() {
    sinkronStatusDatabase();
    renderDaftarDataSistem();
    document.getElementById("modalDataSistem").classList.add("is-open");
}
function tutupModalDataSistem() {
    document.getElementById("modalDataSistem").classList.remove("is-open");
}

function bukaModalPanduanAgent() {
    document.getElementById("modalPanduanAgent").classList.add("is-open");
}
function tutupModalPanduanAgent() {
    document.getElementById("modalPanduanAgent").classList.remove("is-open");
}

document.addEventListener("DOMContentLoaded", () => {
    sinkronStatusDatabase();

    const uploadCard = document.getElementById("uploadCard");
    ["dragenter", "dragover"].forEach(ev => {
        uploadCard.addEventListener(ev, (e) => {
            e.preventDefault();
            e.stopPropagation();
            uploadCard.classList.add("is-dragover");
        });
    });
    ["dragleave", "drop"].forEach(ev => {
        uploadCard.addEventListener(ev, (e) => {
            e.preventDefault();
            e.stopPropagation();
            uploadCard.classList.remove("is-dragover");
        });
    });
    uploadCard.addEventListener("drop", (e) => {
        if (e.dataTransfer && e.dataTransfer.files.length > 0) {
            tambahFileKeAntrean(e.dataTransfer.files);
        }
    });
});

document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
        tutupModalDataSistem();
        tutupModalPanduanAgent();
    }
});
</script>
<?= $this->endSection() ?>