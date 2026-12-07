<?php
/**
 * @var int $totalTabelDb
 */
$totalTabelDb = $totalTabelDb ?? 0;
?>
<?= $this->extend('layout/template') ?>

<?= $this->section('content') ?>

<style>
    :root {
        --dy-grad-brand: linear-gradient(135deg, #c81e1e 0%, #ea580c 55%, #f59e0b 100%);
        --dy-red: #c81e1e;
        --dy-orange: #ea580c;
        --dy-ink: #1c1917;
        --dy-muted: #78716c;
        --dy-border: #efe5d8;
        --dy-line: #f5eee6;
    }

    .am-wrap {
        width: 100%;
        max-width: 1240px;
        margin: 0 auto;
        padding: 4px 0 42px 0;
    }

    /* Header Halaman */
    .am-top-header { margin-bottom: 16px; }
    .am-back-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.77rem;
        font-weight: 500;
        color: #78716c;
        text-decoration: none;
        padding: 5px 13px;
        border-radius: 50px;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        margin-bottom: 10px;
        transition: all 0.16s ease;
    }
    .am-back-pill:hover { color: var(--dy-red); border-color: #fdba74; background: #fff7ed; }

    .am-title-line { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .am-page-title {
        font-size: 1.78rem;
        font-weight: 700;
        color: var(--dy-ink);
        letter-spacing: -0.02em;
        margin: 0;
        line-height: 1.2;
    }
    .am-page-title span {
        background: var(--dy-grad-brand);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .am-algo-pill {
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.68rem;
        font-weight: 600;
        color: #c2410c;
        background: #fff3eb;
        border: 1px solid #fed7aa;
        padding: 4px 11px;
        border-radius: 50px;
    }

    /* Tombol Panduan di Header — Soft Emerald */
    .am-guide-trigger {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.74rem;
        font-weight: 600;
        color: #047857;
        background: #e6f7f1;
        border: 1px solid #86dfc1;
        padding: 4px 12px;
        border-radius: 50px;
        cursor: pointer;
        transition: all 0.16s ease;
    }
    .am-guide-trigger:hover {
        background: #0f9d76;
        border-color: #0f9d76;
        color: #ffffff;
        transform: translateY(-1px);
    }

    /* 1 Baris Catatan Dimsy Tanpa Kotak */
    .am-dimsy-line {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 6px;
        font-size: 0.83rem;
        color: #57534e;
        line-height: 1.45;
    }
    .am-dimsy-line img {
        width: 22px;
        height: 22px;
        object-fit: contain;
        flex-shrink: 0;
        transform-origin: center bottom;
    }
    .am-dimsy-line:hover img {
        animation: dyTuing 0.85s cubic-bezier(0.28, 0.84, 0.42, 1) infinite;
    }
    .am-dimsy-line strong { color: var(--dy-ink); font-weight: 600; }

    /* Baris Navigasi Tab (Kiri) + Kapsul Ringkasan (Kanan) */
    .am-nav-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 18px;
        flex-wrap: wrap;
    }
    .am-tabs {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        padding: 4px;
        border-radius: 50px;
        flex-wrap: wrap;
    }
    .am-tab-btn {
        border: none;
        background: transparent;
        color: #57534e;
        font-size: 0.79rem;
        font-weight: 500;
        padding: 8px 15px;
        border-radius: 50px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.16s ease;
    }
    .am-tab-btn:hover { color: var(--dy-red); background: #fff7ed; }
    .am-tab-btn[aria-current="page"] {
        background: var(--dy-grad-brand);
        color: #ffffff;
        font-weight: 600;
        box-shadow: 0 5px 14px rgba(200, 30, 30, 0.2);
    }

    /* Kapsul Ringkasan */
    .am-summary-pill {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        background: rgba(255, 255, 255, 0.94);
        border: 1px solid var(--dy-border);
        border-radius: 50px;
        padding: 7px 15px;
        font-size: 0.78rem;
        color: #57534e;
        flex-wrap: wrap;
    }
    .am-summary-pill strong { color: var(--dy-ink); font-weight: 600; }
    .am-sum-sep { width: 1px; height: 13px; background: #e8ddd0; display: inline-block; }

    /* Workspace 2 Kolom: Konten Agent (Kiri) + Kolom Chat Sticky (Kanan) */
    .am-workspace {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 390px;
        gap: 20px;
        align-items: start;
    }
    .am-main-col { min-width: 0; }
    .am-chat-col {
        position: sticky;
        top: 84px;
        min-width: 0;
    }
    .am-chat-col #dyAgentChatBox { margin-top: 0; }

    .am-screen[hidden] { display: none !important; }

    /* Kartu Dasar & Hero */
    .am-card {
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 20px;
        padding: 18px 22px;
        margin-bottom: 14px;
    }
    .am-hero-card {
        position: relative;
        overflow: hidden;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 20px;
        padding: 20px 22px 18px 22px;
        margin-bottom: 14px;
    }
    .am-hero-card::before {
        content: "";
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3.5px;
        background: var(--dy-grad-brand);
    }

    /* Baris Filter & Chips */
    .am-bar-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin: 0 0 14px 0;
        flex-wrap: wrap;
    }
    .am-chips { display: flex; gap: 6px; flex-wrap: wrap; }
    .am-chip {
        font-size: 0.77rem;
        font-weight: 500;
        padding: 6px 13px;
        border-radius: 50px;
        border: 1px solid var(--dy-border);
        background: #ffffff;
        color: #44403c;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .am-chip:hover { border-color: #fdba74; background: #fffaf5; color: var(--dy-orange); }
    .am-chip[aria-pressed="true"] {
        background: var(--dy-grad-brand);
        border-color: transparent;
        color: #ffffff;
        font-weight: 600;
    }

    .am-pill-select {
        font-size: 0.78rem;
        padding: 7px 13px;
        border: 1px solid var(--dy-border);
        border-radius: 50px;
        background: #ffffff;
        color: #292524;
        outline: none;
        cursor: pointer;
    }
    .am-pill-select:focus { border-color: var(--dy-orange); }

    /* Layout Stack Vertikal di Kolom Kiri */
    .am-two-col, .am-two-col-left { display: flex; flex-direction: column; gap: 14px; }
    .am-ev-grid { display: grid; grid-template-columns: 1fr; gap: 12px; margin-bottom: 14px; }
    .am-card-title { font-size: 0.94rem; font-weight: 600; color: var(--dy-ink); margin: 0 0 10px 0; }

    /* Kartu Paket Bundling (Tab 1) */
    .am-bundle-list { display: flex; flex-direction: column; gap: 11px; }
    .am-bundle-card {
        width: 100%;
        text-align: left;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 18px;
        padding: 16px 18px;
        cursor: pointer;
        transition: transform 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease;
    }
    .am-bundle-card:hover { border-color: #fb923c; background: #fffdfb; }
    .am-bundle-card.is-selected {
        border-color: var(--dy-orange);
        background: #fffaf5;
        box-shadow: 0 8px 20px rgba(234, 88, 12, 0.09);
    }
    .am-bundle-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 6px;
    }
    .am-bundle-name { font-size: 0.94rem; font-weight: 600; color: var(--dy-ink); line-height: 1.4; margin-bottom: 8px; }
    .am-bundle-meta {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
        padding-top: 10px;
        border-top: 1px solid var(--dy-line);
    }
    .am-bundle-meta small { display: block; font-size: 0.69rem; color: var(--dy-muted); margin-bottom: 2px; }
    .am-bundle-meta strong { font-size: 0.84rem; color: var(--dy-ink); }

    /* Badge */
    .am-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.71rem;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 50px;
        width: fit-content;
        white-space: nowrap;
    }
    .am-ok { background: #ecfdf5; color: #047857; }
    .am-warn { background: #fff7ed; color: #c2410c; }
    .am-bad { background: #fef2f2; color: #b91c1c; }

    /* Form Controls */
    .am-label { display: block; font-size: 0.76rem; font-weight: 600; color: #57534e; margin: 12px 0 5px 0; }
    .am-label:first-child { margin-top: 0; }
    .am-select, .am-input {
        width: 100%;
        font-size: 0.84rem;
        padding: 9px 12px;
        border: 1px solid var(--dy-border);
        border-radius: 12px;
        background: #fdfbf8;
        color: var(--dy-ink);
        outline: none;
    }
    .am-select:focus, .am-input:focus { border-color: var(--dy-orange); background: #ffffff; }
    .am-form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 12px; align-items: end; }
    .am-form-row .am-label { margin-top: 0; font-size: 0.74rem; }

    .am-btn-grad {
        width: 100%;
        border: none;
        border-radius: 50px;
        padding: 10px 16px;
        background: var(--dy-grad-brand);
        color: #ffffff;
        font-size: 0.81rem;
        font-weight: 600;
        cursor: pointer;
        margin-top: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        transition: opacity 0.16s ease;
    }
    .am-btn-grad:hover { opacity: 0.93; }

    .am-btn-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 10px; }
    .am-btn-outline {
        width: 100%;
        border: 1px solid var(--dy-border);
        border-radius: 50px;
        padding: 9px 14px;
        background: #ffffff;
        color: #44403c;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: all 0.15s ease;
    }
    .am-btn-outline:hover { border-color: #fdba74; background: #fff7ed; color: var(--dy-red); }

    /* Hero Angka Besar & Stat */
    .am-big-grad {
        font-size: 1.95rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        line-height: 1.12;
        background: var(--dy-grad-brand);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin: 6px 0 6px 0;
    }
    .am-stat-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 10px; }
    .am-stat-grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-top: 10px; }
    .am-stat-box { background: #fcfaf8; border: 1px solid var(--dy-line); border-radius: 14px; padding: 12px 14px; }
    .am-stat-box small { display: block; font-size: 0.7rem; color: var(--dy-muted); margin-bottom: 3px; }
    .am-stat-box strong { font-size: 0.95rem; color: var(--dy-ink); }

    .am-note {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        padding: 10px 13px;
        border-radius: 12px;
        background: #fcfaf8;
        border: 1px solid var(--dy-line);
        font-size: 0.79rem;
        color: #44403c;
        line-height: 1.5;
        margin-top: 10px;
    }
    .am-note i { color: var(--dy-orange); margin-top: 2px; flex-shrink: 0; }

    /* Tabel */
    .am-tbl { width: 100%; border-collapse: collapse; font-size: 0.8rem; }
    .am-tbl th {
        text-align: left;
        font-size: 0.71rem;
        font-weight: 600;
        color: #8c8279;
        padding: 8px 10px;
        border-bottom: 1px solid var(--dy-border);
        white-space: nowrap;
    }
    .am-tbl td { padding: 10px; border-bottom: 1px solid var(--dy-line); color: #292524; vertical-align: middle; }
    .am-tbl tbody tr:last-child td { border-bottom: none; }
    .am-tbl tbody tr:hover { background: #fffaf5; }

    .am-rank-num {
        width: 26px;
        height: 26px;
        border-radius: 8px;
        background: #fff3eb;
        color: var(--dy-red);
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.74rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .am-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 9px 0; border-bottom: 1px solid var(--dy-line); font-size: 0.82rem; }
    .am-row:last-child { border-bottom: none; padding-bottom: 2px; }

    .am-empty { text-align: center; color: var(--dy-muted); padding: 26px 16px; font-size: 0.83rem; }

    /* Modal Panduan Minimalis */
    .am-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 1050;
        background: rgba(28, 25, 23, 0.36);
        backdrop-filter: blur(4px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 18px;
    }
    .am-modal-backdrop[hidden] { display: none !important; }
    .am-modal {
        width: 100%;
        max-width: 650px;
        max-height: 86vh;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 22px;
        box-shadow: 0 22px 50px rgba(28, 25, 23, 0.14);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    .am-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 22px 12px;
    }
    .am-modal-title { font-size: 1.04rem; font-weight: 700; color: var(--dy-ink); margin: 0 0 2px; }
    .am-modal-sub { font-size: 0.76rem; color: var(--dy-muted); margin: 0; }
    .am-modal-close {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        border: 1px solid var(--dy-border);
        background: #ffffff;
        color: #78716c;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
    }
    .am-modal-close:hover { background: #fff7ed; color: var(--dy-red); border-color: #fdba74; }

    .am-modal-tabs {
        display: inline-flex;
        gap: 4px;
        margin: 0 22px 4px;
        padding: 3px;
        background: #faf6f1;
        border: 1px solid var(--dy-line);
        border-radius: 50px;
        width: fit-content;
    }
    .am-modal-tab {
        border: none;
        background: transparent;
        color: #57534e;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 6px 14px;
        border-radius: 50px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .am-modal-tab:hover { color: var(--dy-orange); }
    .am-modal-tab[aria-selected="true"] {
        background: var(--dy-grad-brand);
        color: #ffffff;
        box-shadow: 0 3px 10px rgba(200, 30, 30, 0.16);
    }

    .am-modal-body {
        padding: 14px 22px 18px;
        overflow-y: auto;
        flex: 1;
    }
    .am-guide-pane[hidden] { display: none !important; }

    /* Sub-tab 1: 3 Kartu Fitur Ringkas */
    .am-guide-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
    .am-guide-box {
        background: #fcfaf8;
        border: 1px solid var(--dy-line);
        border-radius: 15px;
        padding: 14px;
    }
    .am-guide-ico {
        width: 30px;
        height: 30px;
        border-radius: 9px;
        background: #fff3eb;
        color: #c2410c;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.88rem;
        margin-bottom: 9px;
    }
    .am-guide-box h4 { font-size: 0.83rem; font-weight: 700; color: var(--dy-ink); margin: 0 0 4px; }
    .am-guide-box p { font-size: 0.74rem; color: #57534e; line-height: 1.48; margin: 0; }

    .am-guide-tip {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 12px;
        padding: 9px 13px;
        border-radius: 12px;
        background: #e6f7f1;
        color: #065f46;
        font-size: 0.75rem;
    }

    /* Sub-tab 2: Contoh Ringkas 1 Baris + Chip Prompt */
    .am-ex-list { display: grid; gap: 8px; }
    .am-example-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: #fcfaf8;
        border: 1px solid var(--dy-line);
        border-radius: 14px;
        padding: 11px 14px;
        transition: border-color 0.15s ease;
    }
    .am-example-card:hover { border-color: #fed7aa; }
    .am-example-card h4 { font-size: 0.81rem; font-weight: 600; color: var(--dy-ink); margin: 0 0 2px; }
    .am-ex-path { font-size: 0.72rem; color: var(--dy-muted); }
    .am-try-btn {
        border: 1px solid #fed7aa;
        background: #ffffff;
        color: #c2410c;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 5px 12px;
        border-radius: 50px;
        cursor: pointer;
        white-space: nowrap;
        flex-shrink: 0;
        transition: all 0.15s ease;
    }
    .am-try-btn:hover { background: var(--dy-grad-brand); border-color: transparent; color: #ffffff; }

    .am-prompt-sec {
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid var(--dy-line);
    }
    .am-prompt-lbl {
        font-size: 0.73rem;
        font-weight: 600;
        color: var(--dy-muted);
        margin-bottom: 8px;
    }
    .am-prompt-chips { display: flex; flex-wrap: wrap; gap: 7px; }
    .am-prompt-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: 1px solid var(--dy-border);
        background: #ffffff;
        color: #44403c;
        font-size: 0.73rem;
        padding: 6px 12px;
        border-radius: 50px;
        cursor: pointer;
        text-align: left;
        transition: all 0.15s ease;
    }
    .am-prompt-chip i { color: #ea580c; font-size: 0.72rem; }
    .am-prompt-chip:hover { border-color: #fdba74; background: #fff7ed; color: #c2410c; }
    .am-prompt-chip.is-copied { border-color: #86dfc1; background: #e6f7f1; color: #047857; }
    .am-prompt-chip.is-copied i { color: #047857; }

    /* Sub-tab 3: Daftar Aturan Ringkas */
    .am-rule-list { display: grid; gap: 6px; margin-bottom: 12px; }
    .am-rule-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 8px 12px;
        background: #fcfaf8;
        border: 1px solid var(--dy-line);
        border-radius: 12px;
        font-size: 0.75rem;
        color: #44403c;
    }
    .am-formula-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; }
    .am-formula-box {
        background: #fffaf5;
        border: 1px solid #f5e2cf;
        border-radius: 12px;
        padding: 10px 12px;
        font-size: 0.73rem;
        color: #57534e;
        line-height: 1.45;
    }
    .am-formula-box strong { display: block; color: var(--dy-ink); font-size: 0.75rem; margin-bottom: 2px; }

    .am-modal-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 11px 22px;
        border-top: 1px solid var(--dy-line);
        background: #fcfaf8;
        font-size: 0.74rem;
        color: var(--dy-muted);
    }
    .am-modal-foot a { color: #c2410c; font-weight: 600; text-decoration: none; }
    .am-modal-foot a:hover { text-decoration: underline; }

    @media (max-width: 1080px) {
        .am-workspace { grid-template-columns: 1fr; }
        .am-chat-col { position: static; }
        .am-bundle-meta { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 680px) {
        .am-guide-grid, .am-formula-grid { grid-template-columns: 1fr; }
        .am-example-card, .am-rule-row { flex-direction: column; align-items: flex-start; }
    }
    @media (max-width: 640px) {
        .am-stat-grid, .am-stat-grid-3, .am-form-row, .am-btn-row { grid-template-columns: 1fr; }
    }
</style>

<div class="am-wrap">

    <!-- Header Halaman -->
    <div class="am-top-header">
        <a href="/chat" class="am-back-pill">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke beranda</span>
        </a>
        <div class="am-title-line">
            <h1 class="am-page-title">Agent <span>Marketing</span></h1>
            <span class="am-algo-pill">Genetic Algorithm + Rule-Based</span>
            <button type="button" class="am-guide-trigger" onclick="bukaModalPanduanAgent()">
                <i class="bi bi-book"></i>
                <span>Panduan &amp; Contoh</span>
            </button>
        </div>
        <div class="am-dimsy-line">
            <img src="/img/dimsy_mascot.png" alt="Dimsy">
            <span id="amDimsyNote">Memuat rekomendasi bundling Genetic Algorithm, AOV &amp; aturan promo…</span>
        </div>
    </div>

    <!-- Baris Navigasi Tab (Kiri) + Kapsul Ringkasan (Kanan) -->
    <div class="am-nav-bar">
        <nav class="am-tabs" id="amTabs" aria-label="Menu Agent Marketing">
            <button type="button" class="am-tab-btn" data-go="bundling" aria-current="page">
                <i class="bi bi-boxes"></i>
                <span>Bundling (GA)</span>
            </button>
            <button type="button" class="am-tab-btn" data-go="promo">
                <i class="bi bi-percent"></i>
                <span>Aturan Promo &amp; AOV</span>
            </button>
            <button type="button" class="am-tab-btn" data-go="event">
                <i class="bi bi-calendar-event"></i>
                <span>Kampanye Event</span>
            </button>
        </nav>

        <div id="amSummaryPill" class="am-summary-pill">
            Memuat ringkasan…
        </div>
    </div>

    <!-- WORKSPACE 2 KOLOM: KONTEN AGENT (KIRI) + KOLOM CHAT DIMSY PER TAB (KANAN) -->
    <div class="am-workspace">
        <div class="am-main-col">

            <!-- TAB 1: REKOMENDASI BUNDLING (GA) + SIMULASI DISKON -->
            <section class="am-screen" id="s-bundling">
                <div class="am-bar-row">
                    <div class="am-chips" id="amPrioChips">
                        <button type="button" class="am-chip" data-pr="seimbang" aria-pressed="true">Top 5 GA (Seimbang)</button>
                        <button type="button" class="am-chip" data-pr="popularitas" aria-pressed="false">Terlaris</button>
                        <button type="button" class="am-chip" data-pr="laba_tertinggi" aria-pressed="false">Laba Tertinggi</button>
                        <button type="button" class="am-chip" data-pr="hpp_terendah" aria-pressed="false">Modal HPP Rendah</button>
                    </div>

                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <select id="amJmlProduk" class="am-pill-select" onchange="muatBundling()">
                            <option value="0">2–3 Produk (Otomatis)</option>
                            <option value="2">Tepat 2 Produk</option>
                            <option value="3">Tepat 3 Produk</option>
                        </select>
                        <select id="amMaksFamily" class="am-pill-select" onchange="muatBundling()">
                            <option value="1">Maks 1 Family Series</option>
                            <option value="0">Tanpa Family Series</option>
                        </select>
                    </div>
                </div>

                <div class="am-two-col">
                    <div class="am-card" style="margin-bottom:0;">
                        <h2 class="am-card-title" style="margin-bottom:6px;">Simulasi diskon paket bundling</h2>
                        <div id="amSelBundleName" style="font-size:0.79rem; color:#78716c; margin-bottom:12px;">
                            Klik salah satu paket di bawah untuk menyimulasikan harga promo.
                        </div>

                        <label class="am-label" for="amDiscPct">Persentase diskon (%)</label>
                        <input type="number" id="amDiscPct" class="am-input" min="0" max="30" step="1" value="10" oninput="jadwalkanSimDiskon()">

                        <div class="am-chips" style="margin-top:8px;">
                            <button type="button" class="am-chip" style="padding:4px 10px; font-size:0.73rem;" onclick="setDiskon(5)">5%</button>
                            <button type="button" class="am-chip" style="padding:4px 10px; font-size:0.73rem;" onclick="setDiskon(10)">10%</button>
                            <button type="button" class="am-chip" style="padding:4px 10px; font-size:0.73rem;" onclick="setDiskon(15)">15%</button>
                            <button type="button" class="am-chip" style="padding:4px 10px; font-size:0.73rem;" onclick="setDiskon(20)">20%</button>
                        </div>

                        <div id="amDiscResult" style="margin-top:14px;">
                            <div class="am-empty">Memuat simulasi diskon…</div>
                        </div>
                    </div>

                    <div class="am-bundle-list" id="amBundleList"></div>
                </div>
            </section>

            <!-- TAB 2: ATURAN PROMO OWNER, AOV & PASANGAN PRODUK -->
            <section class="am-screen" id="s-promo" hidden>
                <div class="am-two-col-left">
                    <div class="am-card" style="margin-bottom:0;">
                        <h2 class="am-card-title" style="margin-bottom:4px;">Pengaturan aturan promo Owner</h2>
                        <div id="amActiveRuleNote" style="font-size:0.75rem; color:#78716c; margin-bottom:12px;">Memuat aturan aktif…</div>

                        <label class="am-label" for="amMinTx">Minimum transaksi (Rp)</label>
                        <input type="number" id="amMinTx" class="am-input" min="0" step="5000" value="100000">

                        <div class="am-form-row">
                            <div>
                                <label class="am-label" for="amMinMargin">Minimum margin (%)</label>
                                <input type="number" id="amMinMargin" class="am-input" min="0" max="90" step="1" value="25">
                            </div>
                            <div>
                                <label class="am-label" for="amMaxDisc">Maksimal diskon (%)</label>
                                <input type="number" id="amMaxDisc" class="am-input" min="0" max="100" step="1" value="10">
                            </div>
                        </div>

                        <hr style="border:none; border-top:1px solid var(--dy-line); margin:15px 0 12px 0;">

                        <label class="am-label" for="amSimDisc" style="margin-top:0;">Diskon yang disimulasikan (%)</label>
                        <input type="number" id="amSimDisc" class="am-input" min="0" max="100" step="1" value="10">
                        <div class="am-chips" style="margin-top:7px;">
                            <button type="button" class="am-chip" style="padding:4px 10px; font-size:0.72rem;" onclick="setSimDiskon(0)">0%</button>
                            <button type="button" class="am-chip" style="padding:4px 10px; font-size:0.72rem;" onclick="setSimDiskon(5)">5%</button>
                            <button type="button" class="am-chip" style="padding:4px 10px; font-size:0.72rem;" onclick="setSimDiskon(8)">8%</button>
                            <button type="button" class="am-chip" style="padding:4px 10px; font-size:0.72rem;" onclick="setSimDiskon('max')">Sesuai Maks</button>
                        </div>

                        <label class="am-label" for="amGiftProd">Hadiah produk gratis (opsional)</label>
                        <select id="amGiftProd" class="am-select">
                            <option value="">Tanpa hadiah gratis</option>
                        </select>

                        <button type="button" class="am-btn-grad" onclick="kirimAturanPromo('simulate')">
                            <i class="bi bi-play-fill"></i>
                            <span>Simulasi Sementara (Tidak Disimpan)</span>
                        </button>

                        <div class="am-btn-row">
                            <button type="button" class="am-btn-outline" onclick="kirimAturanPromo('save')">
                                <i class="bi bi-check2-circle"></i><span>Simpan Aturan Aktif</span>
                            </button>
                            <button type="button" class="am-btn-outline" onclick="kirimAturanPromo('reset')">
                                <i class="bi bi-arrow-counterclockwise"></i><span>Reset Default</span>
                            </button>
                        </div>
                    </div>

                    <div>
                        <div id="amPromoResult">
                            <div class="am-card am-empty">Memuat evaluasi AOV &amp; promo bersyarat…</div>
                        </div>

                        <div class="am-card">
                            <h3 class="am-card-title">Pasangan menu paling sering dibeli bersama</h3>
                            <div id="amPairList"></div>
                        </div>

                        <div class="am-card" style="margin-bottom:0;">
                            <h3 class="am-card-title">Rekomendasi diskon aman per produk</h3>
                            <div style="overflow-x:auto;">
                                <table class="am-tbl">
                                    <thead>
                                        <tr>
                                            <th>Menu</th>
                                            <th>Margin Awal</th>
                                            <th>Maks Diskon Aman</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody id="amSafeDiscBody"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- TAB 3: KAMPANYE MOMENTUM / EVENT & KALENDER MINGGUAN -->
            <section class="am-screen" id="s-event" hidden>
                <div class="am-bar-row">
                    <div class="am-chips" id="amEventChips">
                        <button type="button" class="am-chip" data-ev="weekend" aria-pressed="true">Akhir Pekan (Weekend)</button>
                        <button type="button" class="am-chip" data-ev="payday" aria-pressed="false">Promo Gajian (Payday)</button>
                        <button type="button" class="am-chip" data-ev="double_date" aria-pressed="false">Tanggal Kembar</button>
                        <button type="button" class="am-chip" data-ev="ramadan" aria-pressed="false">Ramadan</button>
                    </div>
                </div>

                <div id="amEventDetail">
                    <div class="am-card am-empty" style="margin-bottom:0;">Memuat analisis kampanye momentum historis…</div>
                </div>
            </section>

        </div>

        <!-- KOLOM KANAN: CHAT DIMSY TERPISAH PER FUNGSI TAB -->
        <aside class="am-chat-col">
            <?= $this->include('layout/agent_chat_box') ?>
        </aside>
    </div>

    <!-- MODAL PANDUAN MINIMALIS: AGENT MARKETING -->
    <div id="amGuideModal" class="am-modal-backdrop" hidden onclick="if(event.target===this) tutupModalPanduanAgent()">
        <div class="am-modal" role="dialog" aria-modal="true" aria-labelledby="amGuideTitle">
            <div class="am-modal-head">
                <div>
                    <h2 id="amGuideTitle" class="am-modal-title">Panduan Agent Marketing</h2>
                    <p class="am-modal-sub">Ringkasan fitur bundling GA, aturan promo aman, dan kampanye event.</p>
                </div>
                <button type="button" class="am-modal-close" onclick="tutupModalPanduanAgent()" aria-label="Tutup panduan">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="am-modal-tabs" role="tablist">
                <button type="button" class="am-modal-tab" data-gtab="cara" aria-selected="true" onclick="pilihTabPanduan('cara')">Fitur</button>
                <button type="button" class="am-modal-tab" data-gtab="contoh" aria-selected="false" onclick="pilihTabPanduan('contoh')">Contoh Cepat</button>
                <button type="button" class="am-modal-tab" data-gtab="aturan" aria-selected="false" onclick="pilihTabPanduan('aturan')">Aturan</button>
            </div>

            <div class="am-modal-body">

                <!-- Sub-tab 1: Fitur -->
                <div class="am-guide-pane" id="gp-cara">
                    <div class="am-guide-grid">
                        <div class="am-guide-box">
                            <span class="am-guide-ico"><i class="bi bi-boxes"></i></span>
                            <h4>Bundling (GA)</h4>
                            <p>Susun paket 2–3 menu berdasarkan prioritas (seimbang, terlaris, laba, HPP), lalu uji diskon di panel atasnya.</p>
                        </div>
                        <div class="am-guide-box">
                            <span class="am-guide-ico"><i class="bi bi-percent"></i></span>
                            <h4>Aturan Promo &amp; AOV</h4>
                            <p>Uji syarat min. belanja, min. margin, diskon, &amp; hadiah gratis untuk melihat berapa transaksi yang lolos.</p>
                        </div>
                        <div class="am-guide-box">
                            <span class="am-guide-ico"><i class="bi bi-calendar-event"></i></span>
                            <h4>Kampanye Event</h4>
                            <p>Cek menu terlaris &amp; paling menguntungkan di momen Weekend, Payday, atau Tanggal Kembar plus proyeksi 7 hari.</p>
                        </div>
                    </div>
                    <div class="am-guide-tip">
                        <i class="bi bi-lightbulb-fill"></i>
                        <span><strong>Tips:</strong> Setiap tab memiliki ruang chat Dimsy sendiri—tab <strong>Bundling (GA)</strong> &amp; <strong>Aturan Promo &amp; AOV</strong> terbuka setelah kamu pilih paket / jalankan simulasi, sedangkan <strong>Kampanye Event</strong> langsung siap ditanya.</span>
                    </div>
                </div>

                <!-- Sub-tab 2: Contoh Cepat -->
                <div class="am-guide-pane" id="gp-contoh" hidden>
                    <div class="am-ex-list">
                        <div class="am-example-card">
                            <div>
                                <h4>Uji bundling laba tertinggi + diskon 10%</h4>
                                <div class="am-ex-path">Bundling (GA) &rarr; Laba Tertinggi &rarr; Simulasi Diskon 10%</div>
                            </div>
                            <button type="button" class="am-try-btn" onclick="cobaContohMarketing('bundling_laba')">Coba &rarr;</button>
                        </div>

                        <div class="am-example-card">
                            <div>
                                <h4>Simulasi promo min. belanja Rp 50.000 (diskon 5%)</h4>
                                <div class="am-ex-path">Aturan Promo &amp; AOV &rarr; Min Rp 50.000 &rarr; Diskon 5%</div>
                            </div>
                            <button type="button" class="am-try-btn" onclick="cobaContohMarketing('promo_50k')">Coba &rarr;</button>
                        </div>

                        <div class="am-example-card">
                            <div>
                                <h4>Cek menu andalan untuk promo Akhir Pekan</h4>
                                <div class="am-ex-path">Kampanye Event &rarr; Akhir Pekan (Weekend) &rarr; Top 5 &amp; Kalender</div>
                            </div>
                            <button type="button" class="am-try-btn" onclick="cobaContohMarketing('event_weekend')">Coba &rarr;</button>
                        </div>
                    </div>

                    <div class="am-prompt-sec">
                        <div class="am-prompt-lbl">Contoh tanya di Chat Agent Marketing (klik untuk salin):</div>
                        <div class="am-prompt-chips">
                            <button type="button" class="am-prompt-chip" onclick="salinPromptMarketing(this, 'Kalau Paket Bundling 1 dikasih diskon 10%, berapa harga promo dan margin-nya?')">
                                <i class="bi bi-clipboard"></i><span>Bundling: Simulasi diskon 10%</span>
                            </button>
                            <button type="button" class="am-prompt-chip" onclick="salinPromptMarketing(this, 'Kalau minimum belanja Rp50.000 dengan diskon 5%, berapa transaksi yang lolos cek margin?')">
                                <i class="bi bi-clipboard"></i><span>Promo: Min. Rp50.000 diskon 5%</span>
                            </button>
                            <button type="button" class="am-prompt-chip" onclick="salinPromptMarketing(this, 'Menu apa saja yang paling cocok dipromosikan untuk kampanye akhir pekan?')">
                                <i class="bi bi-clipboard"></i><span>Event: Menu terbaik Weekend</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Sub-tab 3: Aturan -->
                <div class="am-guide-pane" id="gp-aturan" hidden>
                    <div class="am-rule-list">
                        <div class="am-rule-row">
                            <span class="am-badge am-ok">Aman &amp; Layak Promo</span>
                            <span>Margin setelah diskon &ge; batas minimal &amp; &le; maks diskon Owner</span>
                        </div>
                        <div class="am-rule-row">
                            <span class="am-badge am-warn">Melebihi Maks Aturan</span>
                            <span>Margin masih aman, tetapi diskon melewati batas maks Owner</span>
                        </div>
                        <div class="am-rule-row">
                            <span class="am-badge am-bad">Margin Di Bawah Batas</span>
                            <span>Diskon menekan margin di bawah target minimal; promo ditolak</span>
                        </div>
                    </div>

                    <div class="am-formula-grid">
                        <div class="am-formula-box">
                            <strong>Evaluasi Promo 2 Tahap</strong>
                            Tahap 1 cek minimum belanja; Tahap 2 cek sisa margin setelah diskon &amp; HPP hadiah gratis.
                        </div>
                        <div class="am-formula-box">
                            <strong>Indikator AOV</strong>
                            Rata-rata belanja per transaksi dipakai sebagai target <em>upsell</em>, bukan penentu tunggal promo.
                        </div>
                    </div>
                </div>

            </div>

            <div class="am-modal-foot">
                <span>Data periode Agustus–September 2026</span>
                <a href="javascript:void(0)" onclick="fokusKeChatMarketing()">Tanya di Chat Agent Marketing &rarr;</a>
            </div>
        </div>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
const $ = (s) => document.querySelector(s);
const nf0 = new Intl.NumberFormat("id-ID", { maximumFractionDigits: 0 });
const nf1 = new Intl.NumberFormat("id-ID", { minimumFractionDigits: 1, maximumFractionDigits: 1 });
const nf2 = new Intl.NumberFormat("id-ID", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const fmtRp = (x) => "Rp " + nf0.format(Math.round(Number(x || 0)));
const esc = (s) => String(s ?? "").replace(/[&<>"]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));

function bukaModalDataSistem() { window.location.href = "/data-sistem"; }

function bukaModalPanduanAgent(tab = "cara") {
    pilihTabPanduan(tab);
    $("#amGuideModal").hidden = false;
    document.body.style.overflow = "hidden";
}

function tutupModalPanduanAgent() {
    $("#amGuideModal").hidden = true;
    document.body.style.overflow = "";
}

function fokusKeChatMarketing() {
    tutupModalPanduanAgent();
    const chatBox = document.getElementById("dyAgentChatBox");
    const inputEl = document.getElementById("dycInput");
    if (chatBox) {
        chatBox.scrollIntoView({ behavior: "smooth", block: "nearest" });
        chatBox.style.transition = "box-shadow 0.25s ease";
        chatBox.style.boxShadow = "0 0 0 3px rgba(234, 88, 12, 0.28)";
        setTimeout(() => { chatBox.style.boxShadow = ""; }, 1200);
    }
    if (inputEl && !inputEl.disabled) {
        setTimeout(() => inputEl.focus(), 250);
    }
}

function pilihTabPanduan(tab) {
    document.querySelectorAll(".am-modal-tab").forEach((b) => {
        b.setAttribute("aria-selected", String(b.dataset.gtab === tab));
    });
    document.querySelectorAll(".am-guide-pane").forEach((p) => {
        p.hidden = p.id !== "gp-" + tab;
    });
}

function cobaContohMarketing(skenario) {
    tutupModalPanduanAgent();

    if (skenario === "bundling_laba") {
        activePrioritas = "laba_tertinggi";
        document.querySelectorAll("#amPrioChips .am-chip").forEach((x) => {
            x.setAttribute("aria-pressed", String(x.dataset.pr === "laba_tertinggi"));
        });
        $("#amDiscPct").value = 10;
        goTab("bundling");
        muatBundling(true);
        return;
    }

    if (skenario === "promo_50k") {
        $("#amMinTx").value = 50000;
        if ((parseFloat($("#amMaxDisc").value) || 0) < 5) {
            $("#amMaxDisc").value = 10;
        }
        $("#amSimDisc").value = 5;
        goTab("promo");
        kirimAturanPromo("simulate");
        return;
    }

    if (skenario === "event_weekend") {
        activeEvent = "weekend";
        document.querySelectorAll("#amEventChips .am-chip").forEach((x) => {
            x.setAttribute("aria-pressed", String(x.dataset.ev === "weekend"));
        });
        goTab("event");
        muatEvent();
    }
}

function salinPromptMarketing(btn, teks) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(teks);
    }
    const span = btn.querySelector("span");
    const icon = btn.querySelector("i");
    const asli = span ? span.textContent : "";
    btn.classList.add("is-copied");
    if (span) span.textContent = "Tersalin!";
    if (icon) icon.className = "bi bi-check2";
    setTimeout(() => {
        btn.classList.remove("is-copied");
        if (span) span.textContent = asli;
        if (icon) icon.className = "bi bi-clipboard";
    }, 1400);
}

document.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && !$("#amGuideModal").hidden) tutupModalPanduanAgent();
});

let overviewData = null;
let bundleItems = [];
let selectedBundleIdx = 0;
let activePrioritas = "seimbang";
let activeEvent = "weekend";
let eventLoaded = false;
let discTimer = null;

/* ---------- Navigasi 3 Tab ---------- */
function goTab(name) {
    document.querySelectorAll(".am-screen").forEach((s) => (s.hidden = s.id !== "s-" + name));
    document.querySelectorAll("#amTabs button").forEach((b) => {
        if (b.dataset.go !== name) b.removeAttribute("aria-current");
        else b.setAttribute("aria-current", "page");
    });
    DimsyAgentChat.switchMode(name);
    if (name === "event" && !eventLoaded) muatEvent();
    window.scrollTo({ top: 0, behavior: "smooth" });
}
$("#amTabs").onclick = (e) => {
    const b = e.target.closest("[data-go]");
    if (b) goTab(b.dataset.go);
};

/* ---------- Header & Ringkasan ---------- */
function renderHeader() {
    const s = overviewData.summary || {};
    const cfg = overviewData.promo_config || {};
    $("#amSummaryPill").innerHTML = `
        <span>AOV <strong>${fmtRp(s.aov)}</strong></span>
        <span class="am-sum-sep"></span>
        <span>Margin <strong style="color:#047857;">${nf1.format(s.estimasi_margin_kotor_percent)}%</strong></span>
        <span class="am-sum-sep"></span>
        <span><strong>${bundleItems.length}</strong> paket GA</span>
    `;
    $("#amDimsyNote").innerHTML =
        `Rata-rata belanja <strong>${fmtRp(s.aov)}</strong> dari <strong>${nf0.format(s.total_transaksi)} transaksi</strong> ` +
        `&bull; Aturan promo aktif: min <strong>${fmtRp(cfg.minimum_transaction)}</strong>, margin &ge; <strong>${cfg.minimum_margin_percent}%</strong>, maks diskon <strong>${cfg.maximum_discount_percent}%</strong>`;
}

/* ---------- TAB 1: BUNDLING (GA) & SIMULASI DISKON ---------- */
$("#amPrioChips").onclick = (e) => {
    const b = e.target.closest("[data-pr]");
    if (!b) return;
    activePrioritas = b.dataset.pr;
    document.querySelectorAll("#amPrioChips .am-chip").forEach((x) => x.setAttribute("aria-pressed", String(x === b)));
    muatBundling(true);
};

async function muatBundling(unlockChat = true) {
    $("#amBundleList").innerHTML = `<div class="am-card">${dimsyLoading("Menyusun kombinasi paket bundling…")}</div>`;
    try {
        const res = await fetch("/api/marketing/bundling", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                jumlah_produk: parseInt($("#amJmlProduk").value, 10) || 0,
                maks_family: parseInt($("#amMaksFamily").value, 10),
                prioritas: activePrioritas,
                top_n: 5,
            })
        });
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Gagal memuat bundling.");
        bundleItems = json.items || [];
        selectedBundleIdx = 0;
        renderBundles(unlockChat);
    } catch (err) {
        $("#amBundleList").innerHTML = `<div class="am-card" style="color:#b91c1c; font-size:0.83rem;">${esc(err.message)}</div>`;
    }
}

function renderBundles(unlockChat = false) {
    if (!bundleItems.length) {
        $("#amBundleList").innerHTML = `<div class="am-card am-empty">Tidak ditemukan paket bundling yang memenuhi kriteria filter.</div>`;
        $("#amDiscResult").innerHTML = `<div class="am-empty">Pilih paket bundling terlebih dahulu.</div>`;
        return;
    }

    $("#amBundleList").innerHTML = bundleItems.map((b, idx) => `
        <button type="button" class="am-bundle-card ${idx === selectedBundleIdx ? "is-selected" : ""}" onclick="pilihBundling(${idx})">
            <div class="am-bundle-top">
                <div style="display:flex; align-items:center; gap:7px; flex-wrap:wrap;">
                    <span class="am-badge am-ok">Paket Bundling #${b.peringkat}</span>
                    <span class="am-algo-pill">${esc(b.sumber_skor)}: ${nf2.format(b.fitness)}</span>
                </div>
                <span style="font-size:0.73rem; color:#78716c;">${b.jumlah_produk} produk &bull; ${b.jumlah_family ? b.jumlah_family + " Family Series" : "Non-Family"}</span>
            </div>
            <div class="am-bundle-name">${esc(b.label_gabungan)}</div>
            <div class="am-bundle-meta">
                <div><small>Harga Normal</small><strong>${fmtRp(b.total_harga_normal)}</strong></div>
                <div><small>Total HPP</small><strong>${fmtRp(b.total_hpp)}</strong></div>
                <div><small>Estimasi Laba</small><strong style="color:#047857;">${fmtRp(b.estimasi_laba)} (${nf1.format(b.margin_normal_pct)}%)</strong></div>
                <div><small>Popularitas</small><strong>${nf0.format(b.total_popularitas)} paket</strong></div>
            </div>
        </button>
    `).join("");

    jalankanSimDiskon(unlockChat);
}

function pilihBundling(idx) {
    selectedBundleIdx = idx;
    renderBundles(true);
    window.scrollTo({ top: 180, behavior: "smooth" });
}

function setDiskon(val) {
    $("#amDiscPct").value = val;
    jalankanSimDiskon(true);
}

function jadwalkanSimDiskon() {
    clearTimeout(discTimer);
    discTimer = setTimeout(() => jalankanSimDiskon(true), 200);
}

async function jalankanSimDiskon(unlockChat = false) {
    const b = bundleItems[selectedBundleIdx];
    if (!b) return;
    $("#amSelBundleName").innerHTML = `<strong>Paket #${b.peringkat}:</strong> ${esc(b.label_gabungan)}`;
    $("#amDiscResult").innerHTML = dimsyLoading("Menghitung harga promo & margin…");

    const pct = parseFloat($("#amDiscPct").value) || 0;
    try {
        const res = await fetch("/api/marketing/discount", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                normal_price: b.total_harga_normal,
                total_hpp: b.total_hpp,
                discount_percent: pct,
            })
        });
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Simulasi diskon gagal.");

        const d = json.data;
        if (unlockChat) {
            DimsyAgentChat.unlock(
                `Paket Bundling #${b.peringkat} (${b.label_gabungan}), harga normal ${fmtRp(d.normal_price)}, diskon ${d.discount_percent}%, harga promo ${fmtRp(d.promo_price)}, margin ${nf1.format(d.margin_percent)}% (batas aman s.d. ${nf1.format(d.max_allowed_discount_percent)}%).`,
                "bundling"
            );
        }

        const badgeCls = d.eligible ? (d.melebihi_aturan_owner ? "am-warn" : "am-ok") : "am-bad";
        const badgeTxt = !d.eligible
            ? "Margin Di Bawah Batas"
            : (d.melebihi_aturan_owner ? `Melebihi Maks Aturan (${d.owner_max_discount_percent}%)` : "Aman & Layak Promo");

        $("#amDiscResult").innerHTML = `
            <span class="am-badge ${badgeCls}">${badgeTxt}</span>
            <div class="am-big-grad">${fmtRp(d.promo_price)}</div>
            <div style="font-size:0.78rem; color:#57534e;">
                Hemat <strong>${fmtRp(d.discount_amount)}</strong> dari harga normal ${fmtRp(d.normal_price)}
            </div>

            <div class="am-stat-grid">
                <div class="am-stat-box">
                    <small>Laba Setelah Diskon</small>
                    <strong>${fmtRp(d.estimated_profit)}</strong>
                    <div style="font-size:0.7rem; color:#047857; margin-top:2px;">Margin ${nf1.format(d.margin_percent)}%</div>
                </div>
                <div class="am-stat-box">
                    <small>Batas Diskon Aman</small>
                    <strong>s.d. ${nf1.format(d.max_allowed_discount_percent)}%</strong>
                    <div style="font-size:0.7rem; color:#78716c; margin-top:2px;">Min margin ${d.minimum_margin_percent}%</div>
                </div>
            </div>

            <div class="am-note">
                <i class="bi bi-info-circle-fill"></i>
                <div>${esc(d.message)}${d.melebihi_aturan_owner ? ` Catatan: aturan promo aktif Owner saat ini membatasi diskon hingga ${d.owner_max_discount_percent}%.` : ""}</div>
            </div>
        `;
    } catch (err) {
        $("#amDiscResult").innerHTML = `<div style="color:#b91c1c; font-size:0.82rem;">${esc(err.message)}</div>`;
    }
}

/* ---------- TAB 2: ATURAN PROMO OWNER & AOV ---------- */
function isiFormPromo(cfg, simDisc = null) {
    if (!cfg) return;
    $("#amMinTx").value = Math.round(cfg.minimum_transaction);
    $("#amMinMargin").value = cfg.minimum_margin_percent;
    $("#amMaxDisc").value = cfg.maximum_discount_percent;
    $("#amSimDisc").value = simDisc !== null ? simDisc : cfg.maximum_discount_percent;
    $("#amActiveRuleNote").innerHTML =
        `Aturan aktif tersimpan: min <strong>${fmtRp(cfg.minimum_transaction)}</strong> &bull; ` +
        `margin &ge; <strong>${cfg.minimum_margin_percent}%</strong> &bull; maks diskon <strong>${cfg.maximum_discount_percent}%</strong>`;
}

function setSimDiskon(val) {
    const maks = parseFloat($("#amMaxDisc").value) || 0;
    $("#amSimDisc").value = val === "max" ? maks : Math.min(val, maks);
    kirimAturanPromo("simulate");
}

function renderPromoDashboard(promo, pesan, isSaved, safeList, unlockChat = false) {
    const s = overviewData.summary || {};
    const cfg = promo.config || overviewData.promo_config || {};
    const memenuhiMin = Number(promo.jumlah_transaksi_memenuhi_minimum || 0);
    const lolosPenuh = Number(promo.transactions_eligible_after_margin_check || 0);
    const ditolakMargin = Number(promo.transactions_rejected_after_margin_check || 0);
    const totalTx = Number(promo.total_transaksi || 0);

    const badgeCls = isSaved ? "am-ok" : "am-warn";
    const badgeTxt = isSaved ? "Aturan Aktif" : "Mode Simulasi (Belum Disimpan)";
    const heroZero = lolosPenuh === 0;

    $("#amPromoResult").innerHTML = `
        <div class="am-hero-card">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                <span class="am-badge ${badgeCls}">${badgeTxt}</span>
                <span class="am-algo-pill">Diskon simulasi: ${nf1.format(promo.discount_percent)}% (maks ${nf1.format(cfg.maximum_discount_percent)}%)</span>
            </div>

            <div class="am-big-grad" style="${heroZero ? "background:none; -webkit-text-fill-color:#b91c1c; color:#b91c1c;" : ""}">
                ${nf0.format(lolosPenuh)} transaksi lolos penuh
            </div>
            <div style="font-size:0.81rem; color:#57534e; line-height:1.5;">
                Dari <strong>${nf0.format(totalTx)} total transaksi</strong>, sebanyak <strong>${nf0.format(memenuhiMin)} transaksi</strong> memenuhi minimum belanja <strong>${fmtRp(cfg.minimum_transaction)}</strong>, dan <strong>${nf0.format(lolosPenuh)} transaksi</strong> benar-benar lolos seluruh syarat promo setelah diskon <strong>${nf1.format(promo.discount_percent)}%</strong> &amp; cek margin &ge; <strong>${cfg.minimum_margin_percent}%</strong>.
            </div>

            <div class="am-stat-grid-3">
                <div class="am-stat-box">
                    <small>Memenuhi Min. Belanja</small>
                    <strong>${nf0.format(memenuhiMin)} transaksi</strong>
                    <div style="font-size:0.7rem; color:#78716c; margin-top:2px;">Tahap 1 (&ge; ${fmtRp(cfg.minimum_transaction)})</div>
                </div>
                <div class="am-stat-box">
                    <small>Ditolak Cek Margin</small>
                    <strong style="color:${ditolakMargin > 0 ? "#b91c1c" : "#047857"};">${nf0.format(ditolakMargin)} transaksi</strong>
                    <div style="font-size:0.7rem; color:#78716c; margin-top:2px;">Margin &lt; ${cfg.minimum_margin_percent}% setelah promo</div>
                </div>
                <div class="am-stat-box">
                    <small>Rata-Rata Margin Lolos</small>
                    <strong style="color:${lolosPenuh > 0 ? "#047857" : "#78716c"};">${nf1.format(promo.average_promo_margin_eligible_percent)}%</strong>
                    <div style="font-size:0.7rem; color:#78716c; margin-top:2px;">Batas minimal ${cfg.minimum_margin_percent}%</div>
                </div>
            </div>

            <div class="am-note">
                <i class="bi bi-graph-up-arrow"></i>
                <div>
                    <strong>Indikator AOV (${fmtRp(s.aov)}):</strong> Rata-rata nilai belanja per transaksi digunakan sebagai acuan target <em>upsell</em>, bukan penentu tunggal kelayakan promo. Evaluasi promo tetap dilakukan pada masing-masing transaksi individual.
                </div>
            </div>

            ${pesan ? `<div class="am-note"><i class="bi bi-info-circle-fill"></i><div>${esc(pesan)}${promo.gift_product_name ? ` Biaya HPP hadiah (${esc(promo.gift_product_name)}): ${fmtRp(promo.estimated_gift_hpp)}/transaksi.` : ""}</div></div>` : ""}
        </div>
    `;

    const rows = (safeList || []).slice(0, 12).map((r) => `
        <tr>
            <td>
                <strong>${esc(r.nama_produk)}</strong>
                <div style="font-size:0.72rem; color:#78716c;">${esc(r.kategori)} &bull; ${nf0.format(r.total_terjual)} paket terjual</div>
            </td>
            <td>${nf1.format(r.margin_awal_percent)}%</td>
            <td><strong>${nf1.format(r.rekomendasi_diskon_maksimum_percent)}%</strong></td>
            <td><span class="am-badge ${r.rekomendasi_diskon_maksimum_percent > 0 ? "am-ok" : "am-bad"}">${esc(r.status)}</span></td>
        </tr>
    `).join("");
    $("#amSafeDiscBody").innerHTML = rows || `<tr><td colspan="4" class="am-empty">Belum ada data produk.</td></tr>`;

    if (unlockChat) {
        DimsyAgentChat.unlock(
            `AOV ${fmtRp(s.aov)}, aturan min belanja ${fmtRp(cfg.minimum_transaction)}, diskon ${nf1.format(promo.discount_percent)}%, min margin ${cfg.minimum_margin_percent}% -> ${nf0.format(lolosPenuh)} dari ${nf0.format(totalTx)} transaksi lolos penuh.`,
            "promo"
        );
    }
}

async function kirimAturanPromo(action) {
    const simDiscVal = $("#amSimDisc").value === "" ? null : parseFloat($("#amSimDisc").value);
    const maxDiscVal = parseFloat($("#amMaxDisc").value);

    if (action === "simulate" && simDiscVal !== null && (simDiscVal < 0 || simDiscVal > maxDiscVal)) {
        $("#amPromoResult").innerHTML = `
            <div class="am-card" style="color:#b91c1c; font-size:0.83rem;">
                Diskon simulasi (<strong>${simDiscVal}%</strong>) melebihi batas maksimal diskon (<strong>${maxDiscVal}%</strong>). Sesuaikan nilai diskon simulasi atau naikkan batas maksimal diskon.
            </div>
        `;
        return;
    }

    $("#amPromoResult").innerHTML = `<div class="am-card">${dimsyLoading(action === "save" ? "Menyimpan aturan promo aktif…" : (action === "reset" ? "Mengembalikan aturan default…" : "Menyimulasikan aturan promo…"))}</div>`;
    try {
        const res = await fetch("/api/marketing/promo", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                action: action,
                minimum_transaction: parseFloat($("#amMinTx").value),
                minimum_margin_percent: parseFloat($("#amMinMargin").value),
                maximum_discount_percent: maxDiscVal,
                discount_percent: action === "reset" ? null : simDiscVal,
                gift_product_id: $("#amGiftProd").value,
                gift_quantity: 1,
            })
        });
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Gagal memproses aturan promo.");

        if (json.config_aktif) {
            overviewData.promo_config = json.config_aktif;
            renderHeader();
        }
        if (json.tersimpan) {
            isiFormPromo(json.config_aktif, json.data ? json.data.discount_percent : null);
            jalankanSimDiskon(false);
        }
        renderPromoDashboard(json.data, json.pesan, json.tersimpan, json.diskon_aman_produk, true);
    } catch (err) {
        $("#amPromoResult").innerHTML = `<div class="am-card" style="color:#b91c1c; font-size:0.83rem;">${esc(err.message)}</div>`;
    }
}

/* ---------- TAB 3: KAMPANYE EVENT & KALENDER MINGGUAN ---------- */
$("#amEventChips").onclick = (e) => {
    const b = e.target.closest("[data-ev]");
    if (!b) return;
    activeEvent = b.dataset.ev;
    document.querySelectorAll("#amEventChips .am-chip").forEach((x) => x.setAttribute("aria-pressed", String(x === b)));
    muatEvent();
};

async function muatEvent() {
    $("#amEventDetail").innerHTML = `<div class="am-card" style="margin-bottom:0;">${dimsyLoading("Menganalisis data historis event & kalender mingguan…")}</div>`;
    try {
        const res = await fetch("/api/marketing/event?event=" + encodeURIComponent(activeEvent));
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Gagal memuat kampanye event.");

        eventLoaded = true;
        const ev = json.event || {};
        const an = json.analisis;
        const kal = json.kalender_mingguan || {};

        DimsyAgentChat.unlock(
            `Kampanye ${ev.name || activeEvent}: ${an ? nf0.format(an.historical_transaction_count) + " transaksi historis" : "belum ada data historis"}, proyeksi 7 hari ke depan sekitar ${nf0.format(kal.estimasi_mingguan)} paket.`,
            "event"
        );

        const renderTopCard = (judul, list, metricFn) => `
            <div class="am-card" style="margin-bottom:0;">
                <h3 class="am-card-title">${judul}</h3>
                ${(list && list.length) ? list.map((p, i) => `
                    <div class="am-row">
                        <div>
                            <span class="am-rank-num" style="margin-right:7px;">${i + 1}</span>
                            <strong style="font-size:0.81rem;">${esc(p.nama_produk)}</strong>
                        </div>
                        <span style="font-size:0.78rem; font-weight:600; color:#c2410c; white-space:nowrap;">${metricFn(p)}</span>
                    </div>
                `).join("") : `<div class="am-empty">Belum ada data memenuhi syarat.</div>`}
            </div>
        `;

        const eventBody = (!an || an.historical_transaction_count === 0)
            ? `<div class="am-card am-empty">${esc((an && an.note) || "Belum tersedia data historis untuk event ini pada periode Agustus–September 2026.")}</div>`
            : `
                <div class="am-ev-grid">
                    ${renderTopCard("Top 5 Terlaris", an.most_popular, (p) => nf0.format(p.total_terjual) + " paket")}
                    ${renderTopCard("Top 5 Laba Tertinggi", an.highest_profit, (p) => fmtRp(p.estimasi_laba_kotor))}
                    ${renderTopCard("Top 5 Margin Tertinggi", an.highest_margin, (p) => nf1.format(p.margin_percent) + "%")}
                </div>
            `;

        $("#amEventDetail").innerHTML = `
            <div class="am-hero-card">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                    <span class="am-badge am-ok">${esc(ev.name || activeEvent)}</span>
                    ${json.tanggal_referensi ? `<span class="am-algo-pill">Referensi: ${esc(json.tanggal_referensi)}</span>` : ""}
                </div>
                <div class="am-big-grad">${an ? nf0.format(an.historical_transaction_count) + " transaksi historis" : "Belum ada data historis"}</div>
                <div style="font-size:0.81rem; color:#57534e;">
                    ${esc(ev.description || "")}${an && an.historical_revenue ? ` &bull; Pendapatan historis: <strong>${fmtRp(an.historical_revenue)}</strong>` : ""}
                </div>
            </div>

            ${eventBody}

            <div class="am-card" style="margin-bottom:0;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:10px;">
                    <h3 class="am-card-title" style="margin:0;">Kalender 7 hari ke depan &amp; perkiraan mingguan</h3>
                    <span class="am-algo-pill">${esc(kal.rentang_label || "-")}</span>
                </div>
                <div style="font-size:0.81rem; color:#57534e; margin-bottom:10px;">
                    Momen terdeteksi: <strong>${(kal.momen_terdeteksi || []).length ? esc(kal.momen_terdeteksi.join(", ")) : "Hari biasa (weekday reguler)"}</strong>
                    &bull; Estimasi target 7 hari: <strong>sekitar ${nf0.format(kal.estimasi_mingguan)} paket</strong>
                </div>
                ${(kal.top5 || []).map((t, i) => `
                    <div class="am-row">
                        <div>
                            <span class="am-rank-num" style="margin-right:8px;">${i + 1}</span>
                            <strong>${esc(t.nama_produk)}</strong>
                            <span style="font-size:0.74rem; color:#78716c;"> (${t.isi_produk} pcs &bull; ${esc(t.kategori)})</span>
                        </div>
                        <span class="am-badge am-warn">~${t.estimasi_minggu} paket/minggu</span>
                    </div>
                `).join("")}
            </div>
        `;
    } catch (err) {
        $("#amEventDetail").innerHTML = `<div class="am-card" style="color:#b91c1c; font-size:0.83rem; margin-bottom:0;">${esc(err.message)}</div>`;
    }
}

/* ---------- Inisialisasi 3 Ruang Chat Terpisah Per Fungsi Tab ---------- */
DimsyAgentChat.initModes({
    agentKey: "marketing",
    defaultMode: "bundling",
    modes: {
        bundling: {
            featureKey: "bundling",
            agentName: "Bundling (GA)",
            subtitle: "Khusus paket bundling, simulasi diskon & kombinasi menu custom",
            lockMessage: "Pilih salah satu paket bundling atau atur diskon di sebelah kiri dulu ya untuk membuka chat <strong>Bundling (GA)</strong>.",
            placeholder: "Tanyakan paket bundling atau simulasi diskon…",
            welcomeMessage: "Halo Owner! Dimsy sudah baca paket bundling dan simulasi diskon di sebelah kiri. Mau uji diskon lain atau coba kombinasi menu custom?",
            prompts: [
                "Kalau Paket Bundling 1 dikasih diskon 10%, berapa harga promo dan margin-nya?",
                "Kenapa Paket Bundling 1 lebih unggul dibanding Paket Bundling 2?",
                "Kalau aku gabungkan Dimsum Mentai Original dan Dimsum Goreng Keju, laba kotornya berapa?"
            ]
        },
        promo: {
            featureKey: "promo",
            agentName: "Aturan Promo & AOV",
            subtitle: "Khusus aturan promo bersyarat, AOV, pasangan beli & diskon aman",
            lockMessage: "Atur parameter promo di sebelah kiri lalu klik <strong>Simulasi Sementara</strong> atau <strong>Simpan Aturan Aktif</strong> dulu ya untuk membuka chat <strong>Aturan Promo &amp; AOV</strong>.",
            placeholder: "Tanyakan aturan promo, AOV, atau pasangan produk…",
            welcomeMessage: "Halo Owner! Dimsy sudah baca indikator AOV dan simulasi aturan promo di sebelah kiri. Mau uji minimum belanja atau cek diskon aman per menu?",
            prompts: [
                "Berapa rata-rata nilai belanja pelanggan (AOV) per transaksi saat ini?",
                "Produk apa saja yang paling sering dibeli bersamaan dalam satu transaksi?",
                "Kalau minimum belanja Rp50.000 dengan diskon 5%, berapa transaksi yang lolos cek margin?"
            ]
        },
        event: {
            featureKey: "event",
            agentName: "Kampanye Event",
            subtitle: "Khusus kampanye Weekend, Payday, Tanggal Kembar & kalender 7 hari",
            lockMessage: "Memuat analisis Kampanye Event…",
            placeholder: "Tanyakan ide kampanye event atau proyeksi minggu depan…",
            welcomeMessage: "Halo Owner! Dimsy sudah baca data historis event dan kalender 7 hari ke depan di sebelah kiri. Mau cek menu andalan untuk promo minggu depan?",
            prompts: [
                "Menu apa saja yang paling cocok dipromosikan untuk kampanye akhir pekan?",
                "Bagaimana perkiraan kebutuhan penjualan dan ide promo untuk minggu depan?",
                "Menu apa yang paling menguntungkan saat momen gajian (Payday)?"
            ]
        }
    }
});

/* ---------- Inisialisasi Data ---------- */
(async () => {
    $("#amBundleList").innerHTML = `<div class="am-card">${dimsyLoading("Memuat 5 paket bundling Genetic Algorithm…")}</div>`;
    try {
        const res = await fetch("/api/marketing/overview");
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Gagal memuat Agent Marketing.");

        overviewData = json;
        bundleItems = json.bundling_ga || [];
        selectedBundleIdx = 0;

        $("#amGiftProd").innerHTML = `<option value="">Tanpa hadiah gratis</option>` +
            (json.produk_list || []).map((p) => `<option value="${esc(p.id_produk)}">${esc(p.label)} (HPP ${fmtRp(p.hpp)})</option>`).join("");

        $("#amPairList").innerHTML = (json.pasangan_bersama || []).slice(0, 6).map((p, i) => `
            <div class="am-row">
                <div><span class="am-rank-num" style="margin-right:8px;">${i + 1}</span><strong>${esc(p.produk_1)}</strong> + <strong>${esc(p.produk_2)}</strong></div>
                <span class="am-badge am-warn">${nf0.format(p.jumlah_transaksi_bersama)} transaksi</span>
            </div>
        `).join("") || `<div class="am-empty">Belum ada data pasangan produk.</div>`;

        renderHeader();
        renderBundles(false);
        isiFormPromo(json.promo_config, json.conditional_promo ? json.conditional_promo.discount_percent : null);
        renderPromoDashboard(json.conditional_promo, "", true, json.diskon_aman_produk, false);
    } catch (err) {
        $("#amDimsyNote").innerHTML = `<span style="color:#b91c1c;">${esc(err.message)}</span>`;
        $("#amSummaryPill").innerHTML = `<span style="color:#b91c1c;">Server AI offline</span>`;
        $("#amBundleList").innerHTML = `<div class="am-card am-empty" style="color:#b91c1c;">${esc(err.message)}</div>`;
    }
})();
</script>
<?= $this->endSection() ?>