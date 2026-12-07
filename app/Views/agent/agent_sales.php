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

    .as-wrap {
        width: 100%;
        max-width: 1240px;
        margin: 0 auto;
        padding: 4px 0 42px 0;
    }

    /* Header Halaman */
    .as-top-header { margin-bottom: 16px; }
    .as-back-pill {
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
    .as-back-pill:hover { color: var(--dy-red); border-color: #fdba74; background: #fff7ed; }

    .as-title-line { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .as-page-title {
        font-size: 1.78rem;
        font-weight: 700;
        color: var(--dy-ink);
        letter-spacing: -0.02em;
        margin: 0;
        line-height: 1.2;
    }
    .as-page-title span {
        background: var(--dy-grad-brand);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .as-algo-pill {
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.68rem;
        font-weight: 600;
        color: #c2410c;
        background: #fff3eb;
        border: 1px solid #fed7aa;
        padding: 4px 11px;
        border-radius: 50px;
    }

    /* Tombol Panduan di Header — Soft Emerald (Seragam) */
    .as-guide-trigger {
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
    .as-guide-trigger:hover {
        background: #0f9d76;
        border-color: #0f9d76;
        color: #ffffff;
        transform: translateY(-1px);
    }

    /* 1 Baris Catatan Dimsy Tanpa Kotak */
    .as-dimsy-line {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 6px;
        font-size: 0.83rem;
        color: #57534e;
        line-height: 1.45;
    }
    .as-dimsy-line img {
        width: 22px;
        height: 22px;
        object-fit: contain;
        flex-shrink: 0;
        transform-origin: center bottom;
    }
    .as-dimsy-line:hover img {
        animation: dyTuing 0.85s cubic-bezier(0.28, 0.84, 0.42, 1) infinite;
    }
    .as-dimsy-line strong { color: var(--dy-ink); font-weight: 600; }

    /* Baris Navigasi Tab (Kiri) + Kapsul Ringkasan (Kanan) */
    .as-nav-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 18px;
        flex-wrap: wrap;
    }
    .as-tabs {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        padding: 4px;
        border-radius: 50px;
        flex-wrap: wrap;
    }
    .as-tab-btn {
        border: none;
        background: transparent;
        color: #57534e;
        font-size: 0.79rem;
        font-weight: 500;
        padding: 8px 14px;
        border-radius: 50px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.16s ease;
    }
    .as-tab-btn:hover { color: var(--dy-red); background: #fff7ed; }
    .as-tab-btn[aria-current="page"] {
        background: var(--dy-grad-brand);
        color: #ffffff;
        font-weight: 600;
        box-shadow: 0 5px 14px rgba(200, 30, 30, 0.2);
    }

    /* Kapsul Ringkasan Minimalis */
    .as-summary-pill {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        background: rgba(255, 255, 255, 0.94);
        border: 1px solid var(--dy-border);
        border-radius: 50px;
        padding: 6px 14px;
        font-size: 0.78rem;
        color: #57534e;
        flex-wrap: wrap;
    }
    .as-summary-inline {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .as-summary-pill strong { color: var(--dy-ink); font-weight: 600; }
    .as-sum-sep { width: 1px; height: 13px; background: #e8ddd0; display: inline-block; }

    /* Workspace 2 Kolom: Konten Agent (Kiri) + Kolom Chat Sticky (Kanan) */
    .as-workspace {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 390px;
        gap: 20px;
        align-items: start;
    }
    .as-main-col { min-width: 0; }
    .as-chat-col {
        position: sticky;
        top: 84px;
        min-width: 0;
    }
    .as-chat-col #dyAgentChatBox { margin-top: 0; }

    .as-screen[hidden] { display: none !important; }

    /* Kartu Dasar & Hero */
    .as-card {
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 20px;
        padding: 18px 22px;
        margin-bottom: 14px;
    }
    .as-hero-card {
        position: relative;
        overflow: hidden;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 20px;
        padding: 20px 22px 18px 22px;
        margin-bottom: 14px;
    }
    .as-hero-card::before {
        content: "";
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3.5px;
        background: var(--dy-grad-brand);
    }

    /* Filter Chips & Search */
    .as-bar-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin: 0 0 14px 0;
        flex-wrap: wrap;
    }
    .as-chips { display: flex; gap: 7px; flex-wrap: wrap; }
    .as-chip {
        font-size: 0.77rem;
        font-weight: 500;
        padding: 6px 14px;
        border-radius: 50px;
        border: 1px solid var(--dy-border);
        background: #ffffff;
        color: #44403c;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .as-chip:hover { border-color: #fdba74; background: #fffaf5; color: var(--dy-orange); }
    .as-chip[aria-pressed="true"] {
        background: var(--dy-grad-brand);
        border-color: transparent;
        color: #ffffff;
        font-weight: 600;
    }

    .as-search-box {
        position: relative;
        display: flex;
        align-items: center;
        width: 245px;
    }
    .as-search-box.is-full { width: 100%; margin-bottom: 10px; }
    .as-search-ico {
        position: absolute;
        left: 13px;
        color: var(--dy-orange);
        font-size: 0.85rem;
        pointer-events: none;
    }
    .as-search-input {
        width: 100%;
        font-size: 0.8rem;
        padding: 8px 30px 8px 36px;
        border: 1px solid var(--dy-border);
        border-radius: 50px;
        background: #ffffff;
        color: var(--dy-ink);
        outline: none;
    }
    .as-search-input:focus { border-color: var(--dy-orange); }

    /* Badge */
    .as-badge {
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
    .as-ok { background: #ecfdf5; color: #047857; }
    .as-warn { background: #fff7ed; color: #c2410c; }
    .as-bad { background: #fef2f2; color: #b91c1c; }

    /* Grid KPI & Perbandingan Cabang */
    .as-kpi-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 14px; }
    .as-kpi {
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 16px;
        padding: 14px 16px;
    }
    .as-kpi-lbl { font-size: 0.72rem; color: var(--dy-muted); margin-bottom: 4px; }
    .as-kpi-val { font-size: 1.18rem; font-weight: 700; color: var(--dy-ink); line-height: 1.2; }
    .as-kpi-sub { font-size: 0.7rem; color: #8c8279; margin-top: 3px; }

    .as-compare-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; margin-bottom: 14px; }
    .as-stand-card {
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 20px;
        padding: 20px 22px;
    }
    .as-stand-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 6px; }
    .as-stand-name { font-size: 1rem; font-weight: 600; color: var(--dy-ink); }
    .as-stand-omzet {
        font-size: 1.7rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        color: var(--dy-ink);
        margin-bottom: 10px;
    }
    .as-stand-stats {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px solid var(--dy-line);
    }
    .as-stand-stats small { display: block; font-size: 0.71rem; color: var(--dy-muted); margin-bottom: 2px; }
    .as-stand-stats strong { font-size: 0.88rem; color: var(--dy-ink); font-weight: 600; }

    /* Bar Visual */
    .as-bar { height: 8px; border-radius: 50px; background: #f8f1e8; overflow: hidden; margin-top: 5px; }
    .as-bar i { display: block; height: 100%; border-radius: 50px; background: var(--dy-grad-brand); }
    .as-bar.is-amber i { background: linear-gradient(90deg, #f59e0b 0%, #fbbf24 100%); }

    /* Tabel Bersih */
    .as-card-title { font-size: 0.94rem; font-weight: 600; color: var(--dy-ink); margin: 0 0 10px 0; }
    .as-tbl { width: 100%; border-collapse: collapse; font-size: 0.8rem; }
    .as-tbl th {
        text-align: left;
        font-size: 0.72rem;
        font-weight: 600;
        color: #8c8279;
        padding: 8px 10px;
        border-bottom: 1px solid var(--dy-border);
        white-space: nowrap;
    }
    .as-tbl td { padding: 10px; border-bottom: 1px solid var(--dy-line); color: #292524; vertical-align: middle; }
    .as-tbl tbody tr:last-child td { border-bottom: none; }
    .as-tbl tbody tr:hover { background: #fffaf5; }

    /* Layout Stack Vertikal di Kolom Kiri (Riwayat & Prediksi) */
    .as-two-col { display: flex; flex-direction: column; gap: 14px; }

    .as-date-list {
        display: flex;
        flex-direction: column;
        gap: 6px;
        max-height: 260px;
        overflow-y: auto;
        padding-right: 4px;
    }
    .as-date-list::-webkit-scrollbar { width: 5px; }
    .as-date-list::-webkit-scrollbar-thumb { background: #eadbc9; border-radius: 10px; }

    .as-date-btn {
        width: 100%;
        text-align: left;
        background: #fffdfb;
        border: 1px solid var(--dy-border);
        border-radius: 13px;
        padding: 10px 13px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        transition: all 0.15s ease;
    }
    .as-date-btn:hover { border-color: #fdba74; background: #fff8f0; }
    .as-date-btn.is-active {
        background: #fff5ee;
        border-color: var(--dy-orange);
    }
    .as-date-main { font-size: 0.83rem; font-weight: 600; color: var(--dy-ink); }
    .as-date-sub { font-size: 0.72rem; color: var(--dy-muted); margin-top: 2px; }
    .as-date-right { text-align: right; flex-shrink: 0; }
    .as-date-omz { font-size: 0.8rem; font-weight: 700; color: var(--dy-red); }
    .as-date-pkt { font-size: 0.71rem; color: #57534e; }

    /* Baris Detail */
    .as-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 9px 0; border-bottom: 1px solid var(--dy-line); }
    .as-row:last-child { border-bottom: none; padding-bottom: 2px; }

    /* Form Input Prediksi ANN */
    .as-label { display: block; font-size: 0.76rem; font-weight: 600; color: #57534e; margin: 13px 0 6px 0; }
    .as-label:first-child { margin-top: 0; }
    .as-input, .as-select {
        width: 100%;
        font-size: 0.85rem;
        padding: 9px 12px;
        border: 1px solid var(--dy-border);
        border-radius: 12px;
        background: #fdfbf8;
        color: var(--dy-ink);
        outline: none;
    }
    .as-input:focus, .as-select:focus { border-color: var(--dy-orange); background: #ffffff; }
    .as-seg { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .as-seg .as-chip { text-align: center; border-radius: 12px; padding: 9px 12px; font-size: 0.81rem; }

    .as-btn-grad {
        width: 100%;
        border: none;
        border-radius: 50px;
        padding: 10px 18px;
        background: var(--dy-grad-brand);
        color: #ffffff;
        font-size: 0.82rem;
        font-weight: 600;
        cursor: pointer;
        margin-top: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
    }
    .as-btn-grad:hover { opacity: 0.93; }

    /* Hero Prediksi */
    .as-pred-grid { display: grid; grid-template-columns: 1.25fr 1fr; gap: 16px; align-items: center; }
    .as-pred-big {
        font-size: 2rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        line-height: 1.1;
        background: var(--dy-grad-brand);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin: 4px 0 8px 0;
    }
    .as-pred-stats { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .as-stat-box { background: #fcfaf8; border: 1px solid var(--dy-line); border-radius: 14px; padding: 12px 14px; }
    .as-stat-box small { display: block; font-size: 0.7rem; color: var(--dy-muted); margin-bottom: 3px; }
    .as-stat-box strong { font-size: 0.96rem; color: var(--dy-ink); }

    /* Insight Box Bersih */
    .as-insight-box {
        display: flex;
        align-items: flex-start;
        gap: 11px;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 16px;
        padding: 13px 16px;
        font-size: 0.8rem;
        color: #44403c;
        line-height: 1.5;
    }
    .as-insight-ico {
        width: 30px;
        height: 30px;
        border-radius: 9px;
        background: #fff3eb;
        color: var(--dy-orange);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .as-rank-num {
        width: 27px;
        height: 27px;
        border-radius: 8px;
        background: #fff3eb;
        color: var(--dy-red);
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.75rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .as-empty { text-align: center; color: var(--dy-muted); padding: 30px 16px; font-size: 0.83rem; }

    /* Modal Panduan Minimalis */
    .as-modal-backdrop {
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
    .as-modal-backdrop[hidden] { display: none !important; }
    .as-modal {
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
    .as-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 22px 12px;
    }
    .as-modal-title { font-size: 1.04rem; font-weight: 700; color: var(--dy-ink); margin: 0 0 2px; }
    .as-modal-sub { font-size: 0.76rem; color: var(--dy-muted); margin: 0; }
    .as-modal-close {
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
    .as-modal-close:hover { background: #fff7ed; color: var(--dy-red); border-color: #fdba74; }

    .as-modal-tabs {
        display: inline-flex;
        gap: 4px;
        margin: 0 22px 4px;
        padding: 3px;
        background: #faf6f1;
        border: 1px solid var(--dy-line);
        border-radius: 50px;
        width: fit-content;
    }
    .as-modal-tab {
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
    .as-modal-tab:hover { color: var(--dy-orange); }
    .as-modal-tab[aria-selected="true"] {
        background: var(--dy-grad-brand);
        color: #ffffff;
        box-shadow: 0 3px 10px rgba(200, 30, 30, 0.16);
    }

    .as-modal-body {
        padding: 14px 22px 18px;
        overflow-y: auto;
        flex: 1;
    }
    .as-guide-pane[hidden] { display: none !important; }

    /* Sub-tab 1: 4 Kartu Fitur Ringkas (2x2) */
    .as-guide-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .as-guide-box {
        background: #fcfaf8;
        border: 1px solid var(--dy-line);
        border-radius: 15px;
        padding: 13px 14px;
    }
    .as-guide-ico {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        background: #fff3eb;
        color: #c2410c;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.84rem;
        margin-bottom: 8px;
    }
    .as-guide-box h4 { font-size: 0.82rem; font-weight: 700; color: var(--dy-ink); margin: 0 0 3px; }
    .as-guide-box p { font-size: 0.73rem; color: #57534e; line-height: 1.46; margin: 0; }

    .as-guide-tip {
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
    .as-ex-list { display: grid; gap: 8px; }
    .as-example-card {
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
    .as-example-card:hover { border-color: #fed7aa; }
    .as-example-card h4 { font-size: 0.81rem; font-weight: 600; color: var(--dy-ink); margin: 0 0 2px; }
    .as-ex-path { font-size: 0.72rem; color: var(--dy-muted); }
    .as-try-btn {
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
    .as-try-btn:hover { background: var(--dy-grad-brand); border-color: transparent; color: #ffffff; }

    .as-prompt-sec {
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid var(--dy-line);
    }
    .as-prompt-lbl {
        font-size: 0.73rem;
        font-weight: 600;
        color: var(--dy-muted);
        margin-bottom: 8px;
    }
    .as-prompt-chips { display: flex; flex-wrap: wrap; gap: 7px; }
    .as-prompt-chip {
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
    .as-prompt-chip i { color: #ea580c; font-size: 0.72rem; }
    .as-prompt-chip:hover { border-color: #fdba74; background: #fff7ed; color: #c2410c; }
    .as-prompt-chip.is-copied { border-color: #86dfc1; background: #e6f7f1; color: #047857; }
    .as-prompt-chip.is-copied i { color: #047857; }

    /* Sub-tab 3: Daftar Aturan Ringkas */
    .as-rule-list { display: grid; gap: 6px; margin-bottom: 12px; }
    .as-rule-row {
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
    .as-formula-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; }
    .as-formula-box {
        background: #fffaf5;
        border: 1px solid #f5e2cf;
        border-radius: 12px;
        padding: 10px 12px;
        font-size: 0.73rem;
        color: #57534e;
        line-height: 1.45;
    }
    .as-formula-box strong { display: block; color: var(--dy-ink); font-size: 0.75rem; margin-bottom: 2px; }

    .as-modal-foot {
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
    .as-modal-foot a { color: #c2410c; font-weight: 600; text-decoration: none; }
    .as-modal-foot a:hover { text-decoration: underline; }

    @media (max-width: 1080px) {
        .as-workspace { grid-template-columns: 1fr; }
        .as-chat-col { position: static; }
        .as-kpi-grid { grid-template-columns: repeat(2, 1fr); }
        .as-compare-grid, .as-pred-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 680px) {
        .as-guide-grid, .as-formula-grid { grid-template-columns: 1fr; }
        .as-example-card, .as-rule-row { flex-direction: column; align-items: flex-start; }
    }
    @media (max-width: 640px) {
        .as-kpi-grid, .as-pred-stats { grid-template-columns: 1fr; }
        .as-search-box { width: 100%; }
    }
</style>

<div class="as-wrap">

    <!-- Header Halaman -->
    <div class="as-top-header">
        <a href="/chat" class="as-back-pill">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke beranda</span>
        </a>
        <div class="as-title-line">
            <h1 class="as-page-title">Agent <span>Sales</span></h1>
            <span class="as-algo-pill">BFS + ANN</span>
            <button type="button" class="as-guide-trigger" onclick="bukaModalPanduanAgent()">
                <i class="bi bi-book"></i>
                <span>Panduan &amp; Contoh</span>
            </button>
        </div>
        <div class="as-dimsy-line">
            <img src="/img/dimsy_mascot.png" alt="Dimsy">
            <span id="asDimsyNote">Memeriksa performa cabang dan validasi rekap…</span>
        </div>
    </div>

    <!-- Baris Tab Navigasi (Kiri) + Kapsul Ringkasan (Kanan) -->
    <div class="as-nav-bar">
        <nav class="as-tabs" id="asTabs" aria-label="Menu Agent Sales">
            <button type="button" class="as-tab-btn" data-go="perbandingan" aria-current="page">
                <i class="bi bi-bar-chart-line"></i>
                <span>Cabang &amp; Validasi</span>
            </button>
            <button type="button" class="as-tab-btn" data-go="riwayat">
                <i class="bi bi-clock-history"></i>
                <span>Riwayat (BFS)</span>
            </button>
            <button type="button" class="as-tab-btn" data-go="terlaris">
                <i class="bi bi-trophy"></i>
                <span>Produk Terlaris</span>
            </button>
            <button type="button" class="as-tab-btn" data-go="prediksi">
                <i class="bi bi-cpu"></i>
                <span>Prediksi (ANN)</span>
            </button>
        </nav>

        <div class="as-summary-pill">
            <span id="asSummaryInline" class="as-summary-inline">Memuat ringkasan…</span>
            <span class="as-sum-sep"></span>
            <span id="asValStatus" class="as-badge as-ok">...</span>
        </div>
    </div>

    <!-- WORKSPACE 2 KOLOM: KONTEN AGENT (KIRI) + KOLOM CHAT DIMSY PER TAB (KANAN) -->
    <div class="as-workspace">
        <div class="as-main-col">

            <!-- TAB 1: PERBANDINGAN CABANG & VALIDASI OMZET -->
            <section class="as-screen" id="s-perbandingan">
                <div class="as-bar-row">
                    <div class="as-chips" id="asBulanChips">
                        <button type="button" class="as-chip" data-bln="" aria-pressed="true">Semua Periode</button>
                        <button type="button" class="as-chip" data-bln="Agustus" aria-pressed="false">Agustus 2026</button>
                        <button type="button" class="as-chip" data-bln="September" aria-pressed="false">September 2026</button>
                    </div>
                </div>

                <div class="as-compare-grid" id="asCabangGrid"></div>

                <div class="as-card" style="margin-bottom:0;">
                    <h3 class="as-card-title">Validasi omzet bulanan</h3>
                    <div style="overflow-x:auto;">
                        <table class="as-tbl">
                            <thead>
                                <tr>
                                    <th>Bulan</th>
                                    <th>Omzet</th>
                                    <th>Rekap Keuangan</th>
                                    <th>Terjual</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="asValidasiBody">
                                <tr><td colspan="5" class="as-empty">Memuat data…</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- TAB 2: RIWAYAT PENJUALAN (BFS) + PASANGAN PRODUK -->
            <section class="as-screen" id="s-riwayat" hidden>
                <div class="as-two-col">
                    <div class="as-card" style="padding:16px; margin-bottom:0;">
                        <h2 class="as-card-title" style="margin-bottom:10px;">Pilih tanggal transaksi</h2>

                        <div class="as-search-box is-full">
                            <i class="bi bi-search as-search-ico"></i>
                            <input type="text" id="asDateSearch" class="as-search-input"
                                   placeholder="Cari tanggal (mis. 2026-09)..." oninput="renderDaftarTanggal()">
                        </div>

                        <div class="as-chips" id="asDateMonthChips" style="margin-bottom:10px;">
                            <button type="button" class="as-chip" data-m="" aria-pressed="true" style="padding:5px 11px; font-size:0.74rem;">Semua</button>
                            <button type="button" class="as-chip" data-m="Agustus" aria-pressed="false" style="padding:5px 11px; font-size:0.74rem;">Agustus</button>
                            <button type="button" class="as-chip" data-m="September" aria-pressed="false" style="padding:5px 11px; font-size:0.74rem;">September</button>
                        </div>

                        <div class="as-date-list" id="asDateList"></div>
                    </div>

                    <div>
                        <div id="asHistoryDetail">
                            <div class="as-card as-empty">Pilih tanggal di atas untuk menelusuri riwayat transaksi BFS.</div>
                        </div>

                        <div class="as-card" style="margin-bottom:0;">
                            <div class="as-bar-row" style="margin:0 0 10px 0;">
                                <h3 class="as-card-title" style="margin:0;">Sering dibeli bersama (BFS 2-Level)</h3>
                                <select id="asPairSelect" class="as-select" style="width:auto; min-width:230px; padding:7px 12px; font-size:0.79rem;" onchange="muatPasanganProduk()"></select>
                            </div>
                            <div id="asPairBody"><div class="as-empty">Pilih menu untuk melihat pasangan pembelian dalam 1 transaksi.</div></div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- TAB 3: PRODUK TERLARIS PER TEMPAT -->
            <section class="as-screen" id="s-terlaris" hidden>
                <div class="as-bar-row">
                    <div class="as-chips" id="asTopTempatChips">
                        <button type="button" class="as-chip" data-tp="" aria-pressed="true">Semua Cabang</button>
                        <button type="button" class="as-chip" data-tp="SP" aria-pressed="false">Stand SP</button>
                        <button type="button" class="as-chip" data-tp="Batu Aji" aria-pressed="false">Stand Batu Aji</button>
                    </div>

                    <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                        <div class="as-search-box" style="width:220px;">
                            <i class="bi bi-search as-search-ico"></i>
                            <input type="text" id="asTopSearch" class="as-search-input"
                                   placeholder="Cari nama menu..." oninput="renderTopTabel()">
                        </div>
                        <select id="asTopBulan" class="as-select" style="width:auto; padding:8px 13px; border-radius:50px; font-size:0.79rem;" onchange="muatTopProduk()">
                            <option value="">Semua Bulan</option>
                            <option value="Agustus">Agustus 2026</option>
                            <option value="September">September 2026</option>
                        </select>
                        <select id="asTopLimit" class="as-select" style="width:auto; padding:8px 13px; border-radius:50px; font-size:0.79rem;" onchange="muatTopProduk()">
                            <option value="5">Top 5</option>
                            <option value="10" selected>Top 10</option>
                            <option value="25">Semua Menu</option>
                        </select>
                    </div>
                </div>

                <div class="as-card" style="margin-bottom:0;">
                    <div id="asTopMeta" style="font-size:0.8rem; color:#78716c; margin-bottom:12px;">Memuat peringkat menu terlaris…</div>
                    <div style="overflow-x:auto;">
                        <table class="as-tbl">
                            <thead>
                                <tr>
                                    <th style="width:52px;">#</th>
                                    <th>Nama Produk</th>
                                    <th style="width:220px;">Volume &amp; Kontribusi</th>
                                    <th>Transaksi</th>
                                    <th style="text-align:right;">Total Omzet</th>
                                </tr>
                            </thead>
                            <tbody id="asTopBody"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- TAB 4: PREDIKSI PERMINTAAN (ANN) -->
            <section class="as-screen" id="s-prediksi" hidden>
                <div class="as-two-col">
                    <div class="as-card" style="margin-bottom:0;">
                        <h2 class="as-card-title" style="margin-bottom:12px;">Parameter prediksi ANN</h2>

                        <label class="as-label">Cabang / Stand</label>
                        <div class="as-seg" id="asPredStandSeg">
                            <button type="button" class="as-chip" data-st="SP" aria-pressed="true">Stand SP</button>
                            <button type="button" class="as-chip" data-st="Batu Aji" aria-pressed="false">Stand Batu Aji</button>
                        </div>

                        <label class="as-label" for="asPredDate">Tanggal yang diprediksi</label>
                        <input type="date" id="asPredDate" class="as-input" min="2026-10-01" value="2026-10-01">

                        <div class="as-chips" style="margin-top:9px;">
                            <button type="button" class="as-chip" style="padding:5px 11px; font-size:0.74rem;" onclick="setTglPrediksi('2026-10-01')">1 Okt (Kerja)</button>
                            <button type="button" class="as-chip" style="padding:5px 11px; font-size:0.74rem;" onclick="setTglPrediksi('2026-10-03')">3 Okt (Sabtu)</button>
                            <button type="button" class="as-chip" style="padding:5px 11px; font-size:0.74rem;" onclick="setTglPrediksi('2026-10-04')">4 Okt (Minggu)</button>
                        </div>

                        <label class="as-label" for="asPredTop">Jumlah menu ditampilkan</label>
                        <select id="asPredTop" class="as-select">
                            <option value="5">Top 5 Menu</option>
                            <option value="8" selected>Top 8 Menu</option>
                            <option value="12">Top 12 Menu</option>
                        </select>

                        <button type="button" class="as-btn-grad" onclick="jalankanPrediksiANN()">
                            <i class="bi bi-cpu"></i>
                            <span>Hitung Prediksi Permintaan</span>
                        </button>
                    </div>

                    <div id="asPredResult">
                        <div class="as-card as-empty" style="margin-bottom:0;">
                            Pilih cabang dan tanggal di atas, lalu klik <strong>Hitung Prediksi Permintaan</strong> untuk melihat estimasi permintaan harian dan membuka chat Prediksi (ANN).
                        </div>
                    </div>
                </div>
            </section>

        </div>

        <!-- KOLOM KANAN: CHAT DIMSY TERPISAH PER FUNGSI TAB -->
        <aside class="as-chat-col">
            <?= $this->include('layout/agent_chat_box') ?>
        </aside>
    </div>

    <!-- MODAL PANDUAN MINIMALIS: AGENT SALES -->
    <div id="asGuideModal" class="as-modal-backdrop" hidden onclick="if(event.target===this) tutupModalPanduanAgent()">
        <div class="as-modal" role="dialog" aria-modal="true" aria-labelledby="asGuideTitle">
            <div class="as-modal-head">
                <div>
                    <h2 id="asGuideTitle" class="as-modal-title">Panduan Agent Sales</h2>
                    <p class="as-modal-sub">Ringkasan fitur performa cabang, riwayat BFS, dan prediksi ANN.</p>
                </div>
                <button type="button" class="as-modal-close" onclick="tutupModalPanduanAgent()" aria-label="Tutup panduan">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="as-modal-tabs" role="tablist">
                <button type="button" class="as-modal-tab" data-gtab="cara" aria-selected="true" onclick="pilihTabPanduan('cara')">Fitur</button>
                <button type="button" class="as-modal-tab" data-gtab="contoh" aria-selected="false" onclick="pilihTabPanduan('contoh')">Contoh Cepat</button>
                <button type="button" class="as-modal-tab" data-gtab="aturan" aria-selected="false" onclick="pilihTabPanduan('aturan')">Aturan</button>
            </div>

            <div class="as-modal-body">

                <!-- Sub-tab 1: Fitur -->
                <div class="as-guide-pane" id="gp-as-cara">
                    <div class="as-guide-grid">
                        <div class="as-guide-box">
                            <span class="as-guide-ico"><i class="bi bi-bar-chart-line"></i></span>
                            <h4>Cabang &amp; Validasi</h4>
                            <p>Bandingkan pangsa omzet Stand SP vs Batu Aji dan cek kecocokan omzet dengan rekap keuangan bulanan.</p>
                        </div>
                        <div class="as-guide-box">
                            <span class="as-guide-ico"><i class="bi bi-clock-history"></i></span>
                            <h4>Riwayat (BFS)</h4>
                            <p>Telusuri rincian transaksi per tanggal beserta pasangan menu yang sering dibeli bersama dalam 1 struk.</p>
                        </div>
                        <div class="as-guide-box">
                            <span class="as-guide-ico"><i class="bi bi-trophy"></i></span>
                            <h4>Produk Terlaris</h4>
                            <p>Lihat peringkat menu dengan volume dan kontribusi omzet terbesar per cabang maupun per bulan.</p>
                        </div>
                        <div class="as-guide-box">
                            <span class="as-guide-ico"><i class="bi bi-cpu"></i></span>
                            <h4>Prediksi (ANN)</h4>
                            <p>Perkirakan permintaan paket &amp; estimasi omzet harian per cabang mulai 1 Oktober 2026 ke atas.</p>
                        </div>
                    </div>
                    <div class="as-guide-tip">
                        <i class="bi bi-lightbulb-fill"></i>
                        <span><strong>Tips:</strong> Setiap tab memiliki ruang chat Dimsy sendiri—tab <strong>Cabang &amp; Validasi</strong>, <strong>Riwayat (BFS)</strong>, dan <strong>Produk Terlaris</strong> langsung siap ditanya, sedangkan <strong>Prediksi (ANN)</strong> terbuka setelah tombol hitung diklik.</span>
                    </div>
                </div>

                <!-- Sub-tab 2: Contoh Cepat -->
                <div class="as-guide-pane" id="gp-as-contoh" hidden>
                    <div class="as-ex-list">
                        <div class="as-example-card">
                            <div>
                                <h4>Bandingkan performa cabang di bulan September</h4>
                                <div class="as-ex-path">Cabang &amp; Validasi &rarr; September 2026 &rarr; Cek Rekap</div>
                            </div>
                            <button type="button" class="as-try-btn" onclick="cobaContohSales('cabang_sep')">Coba &rarr;</button>
                        </div>

                        <div class="as-example-card">
                            <div>
                                <h4>Cek Top 5 menu terlaris di Stand Batu Aji</h4>
                                <div class="as-ex-path">Produk Terlaris &rarr; Stand Batu Aji &rarr; Top 5</div>
                            </div>
                            <button type="button" class="as-try-btn" onclick="cobaContohSales('top_batu_aji')">Coba &rarr;</button>
                        </div>

                        <div class="as-example-card">
                            <div>
                                <h4>Prediksi permintaan Stand SP hari Sabtu (3 Okt)</h4>
                                <div class="as-ex-path">Prediksi (ANN) &rarr; Stand SP &rarr; 3 Okt (Sabtu)</div>
                            </div>
                            <button type="button" class="as-try-btn" onclick="cobaContohSales('prediksi_sabtu')">Coba &rarr;</button>
                        </div>
                    </div>

                    <div class="as-prompt-sec">
                        <div class="as-prompt-lbl">Contoh tanya di Chat Agent Sales (klik untuk salin):</div>
                        <div class="as-prompt-chips">
                            <button type="button" class="as-prompt-chip" onclick="salinPromptSales(this, 'Bandingkan performa penjualan Stand SP dan Stand Batu Aji secara keseluruhan')">
                                <i class="bi bi-clipboard"></i><span>Cabang: Bandingkan SP vs Batu Aji</span>
                            </button>
                            <button type="button" class="as-prompt-chip" onclick="salinPromptSales(this, 'Menu apa saja yang paling sering dibeli bersama Dimsum Mentai Original?')">
                                <i class="bi bi-clipboard"></i><span>Riwayat: Pasangan beli Mentai Original</span>
                            </button>
                            <button type="button" class="as-prompt-chip" onclick="salinPromptSales(this, 'Top 5 produk terlaris di Stand SP selama Agustus–September 2026 apa saja?')">
                                <i class="bi bi-clipboard"></i><span>Terlaris: Top 5 Stand SP</span>
                            </button>
                            <button type="button" class="as-prompt-chip" onclick="salinPromptSales(this, 'Prediksi penjualan Stand SP tanggal 3 Oktober 2026')">
                                <i class="bi bi-clipboard"></i><span>Prediksi: Stand SP 3 Okt 2026</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Sub-tab 3: Aturan -->
                <div class="as-guide-pane" id="gp-as-aturan" hidden>
                    <div class="as-rule-list">
                        <div class="as-rule-row">
                            <span class="as-badge as-ok">Rekap Cocok</span>
                            <span>Total omzet transaksi harian sama dengan catatan rekap keuangan bulanan</span>
                        </div>
                        <div class="as-rule-row">
                            <span class="as-badge as-warn">Cek Rekap</span>
                            <span>Ada selisih antara transaksi harian dan rekap; perlu verifikasi catatan kas</span>
                        </div>
                    </div>

                    <div class="as-formula-grid">
                        <div class="as-formula-box">
                            <strong>Penelusuran BFS (2-Level)</strong>
                            Menghubungkan tanggal, transaksi, dan menu untuk rincian harian serta pasangan beli 1 struk.
                        </div>
                        <div class="as-formula-box">
                            <strong>Model Prediksi ANN</strong>
                            Dilatih 70% data awal &amp; diuji 30% akhir (MAE). Prediksi berlaku mulai 1 Okt 2026 dengan asumsi stand buka.
                        </div>
                    </div>
                </div>

            </div>

            <div class="as-modal-foot">
                <span>Data historis 2 Agt – 30 Sep 2026</span>
                <a href="javascript:void(0)" onclick="fokusKeChatSales()">Tanya di Chat Agent Sales &rarr;</a>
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
    $("#asGuideModal").hidden = false;
    document.body.style.overflow = "hidden";
}

function tutupModalPanduanAgent() {
    $("#asGuideModal").hidden = true;
    document.body.style.overflow = "";
}

function fokusKeChatSales() {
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
    document.querySelectorAll(".as-modal-tab").forEach((b) => {
        b.setAttribute("aria-selected", String(b.dataset.gtab === tab));
    });
    document.querySelectorAll(".as-guide-pane").forEach((p) => {
        p.hidden = p.id !== "gp-as-" + tab;
    });
}

function cobaContohSales(skenario) {
    tutupModalPanduanAgent();

    if (skenario === "cabang_sep") {
        filterBulanOverview = "September";
        document.querySelectorAll("#asBulanChips .as-chip").forEach((x) => {
            x.setAttribute("aria-pressed", String(x.dataset.bln === "September"));
        });
        goTab("perbandingan");
        muatOverview();
        return;
    }

    if (skenario === "top_batu_aji") {
        const alreadyLoaded = topItemsCache.length > 0;
        filterTopTempat = "Batu Aji";
        document.querySelectorAll("#asTopTempatChips .as-chip").forEach((x) => {
            x.setAttribute("aria-pressed", String(x.dataset.tp === "Batu Aji"));
        });
        $("#asTopBulan").value = "";
        $("#asTopLimit").value = "5";
        $("#asTopSearch").value = "";
        goTab("terlaris");
        if (alreadyLoaded) muatTopProduk();
        return;
    }

    if (skenario === "prediksi_sabtu") {
        predStand = "SP";
        document.querySelectorAll("#asPredStandSeg .as-chip").forEach((x) => {
            x.setAttribute("aria-pressed", String(x.dataset.st === "SP"));
        });
        $("#asPredDate").value = "2026-10-03";
        $("#asPredTop").value = "8";
        predLoaded = true;
        goTab("prediksi");
        jalankanPrediksiANN();
    }
}

function salinPromptSales(btn, teks) {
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
    if (e.key === "Escape" && !$("#asGuideModal").hidden) tutupModalPanduanAgent();
});

let overviewCache = null;
let daftarTanggal = [];
let produkList = [];
let topItemsCache = [];

let filterBulanOverview = "";
let filterBulanDate = "";
let selectedDate = "";
let filterTopTempat = "";
let predStand = "SP";
let predLoaded = false;

/* ---------- Navigasi 4 Tab ---------- */
function goTab(name) {
    document.querySelectorAll(".as-screen").forEach((s) => (s.hidden = s.id !== "s-" + name));
    document.querySelectorAll("#asTabs button").forEach((b) => {
        if (b.dataset.go !== name) b.removeAttribute("aria-current");
        else b.setAttribute("aria-current", "page");
    });
    DimsyAgentChat.switchMode(name);
    if (name === "riwayat" && selectedDate) muatDetailRiwayat(selectedDate);
    if (name === "terlaris" && !topItemsCache.length) muatTopProduk();
    window.scrollTo({ top: 0, behavior: "smooth" });
}
$("#asTabs").onclick = (e) => {
    const b = e.target.closest("[data-go]");
    if (b) goTab(b.dataset.go);
};

/* ---------- TAB 1: CABANG & VALIDASI OMZET ---------- */
$("#asBulanChips").onclick = (e) => {
    const c = e.target.closest("[data-bln]");
    if (!c) return;
    filterBulanOverview = c.dataset.bln;
    document.querySelectorAll("#asBulanChips .as-chip").forEach((x) => x.setAttribute("aria-pressed", String(x === c)));
    muatOverview();
};

async function muatOverview() {
    $("#asCabangGrid").innerHTML = `<div class="as-card" style="grid-column:1/-1;">${dimsyLoading("Memuat perbandingan cabang & validasi…")}</div>`;
    $("#asValidasiBody").innerHTML = `<tr><td colspan="5">${dimsyLoading("Memuat validasi omzet bulanan…")}</td></tr>`;
    try {
        const url = "/api/sales/overview" + (filterBulanOverview ? "?bulan=" + encodeURIComponent(filterBulanOverview) : "");
        const res = await fetch(url);
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Gagal memuat data penjualan.");

        overviewCache = json;
        if (!daftarTanggal.length && json.daftar_tanggal) {
            daftarTanggal = json.daftar_tanggal;
            selectedDate = daftarTanggal[0] ? daftarTanggal[0].tanggal : "";
            renderDaftarTanggal();
        }
        if (!produkList.length && json.produk_list) {
            produkList = json.produk_list;
            $("#asPairSelect").innerHTML = produkList.map((p) => `<option value="${esc(p)}">${esc(p)}</option>`).join("");
        }

        renderOverview();
    } catch (err) {
        $("#asSummaryInline").innerHTML = `<span style="color:#b91c1c;">${esc(err.message)}</span>`;
        $("#asDimsyNote").innerHTML = `<span style="color:#b91c1c;">Gagal memuat data penjualan.</span>`;
        $("#asCabangGrid").innerHTML = `<div class="as-card as-empty" style="grid-column:1/-1; color:#b91c1c;">${esc(err.message)}</div>`;
        $("#asValidasiBody").innerHTML = `<tr><td colspan="5" class="as-empty" style="color:#b91c1c;">Gagal memuat data.</td></tr>`;
    }
}

function renderOverview() {
    const s = overviewCache.summary || {};
    const cabang = overviewCache.cabang || [];
    const bulanan = overviewCache.bulanan || [];
    const validasi = overviewCache.validasi_omzet || [];

    $("#asSummaryInline").innerHTML = `
        <span><strong>${fmtRp(s.total_omzet)}</strong></span>
        <span class="as-sum-sep"></span>
        <span><strong>${nf0.format(s.total_paket)}</strong> paket</span>
        <span class="as-sum-sep"></span>
        <span><strong>${nf0.format(s.total_transaksi)}</strong> transaksi</span>
    `;

    const valBadge = $("#asValStatus");
    if (valBadge) {
        valBadge.className = "as-badge " + (s.validasi_semua_cocok ? "as-ok" : "as-warn");
        valBadge.textContent = s.validasi_semua_cocok ? "Rekap Cocok" : "Cek Rekap";
    }

    const totalOmzAll = Math.max(1, cabang.reduce((a, b) => a + b.omzet, 0));
    const topStand = cabang[0];
    const topShare = topStand ? nf1.format((topStand.omzet / totalOmzAll) * 100) : "0,0";

    $("#asDimsyNote").innerHTML =
        `<strong>Stand ${esc(s.cabang_unggul)}</strong> memimpin pangsa omzet (<strong>${topShare}%</strong>) ` +
        `periode ${esc(s.rentang_min)} s.d. ${esc(s.rentang_max)} &bull; ` +
        `Validasi rekap <strong>${s.validasi_semua_cocok ? "cocok 100%" : "perlu dicek"}</strong>`;

    $("#asCabangGrid").innerHTML = cabang.map((c, idx) => {
        const share = (c.omzet / totalOmzAll) * 100;
        const win = idx === 0;
        return `
            <div class="as-stand-card">
                <div class="as-stand-head">
                    <span class="as-stand-name">Stand ${esc(c.tempat)}</span>
                    <span class="as-badge ${win ? "as-ok" : "as-warn"}">${nf1.format(share)}%</span>
                </div>
                <div class="as-stand-omzet">${fmtRp(c.omzet)}</div>
                <div class="as-bar ${win ? "" : "is-amber"}"><i style="width:${Math.round(share)}%"></i></div>

                <div class="as-stand-stats">
                    <div><small>Terjual</small><strong>${nf0.format(c.paket)} paket</strong></div>
                    <div><small>Rata-rata / Hari</small><strong>${fmtRp(c.omzet_per_hari)}</strong></div>
                    <div><small>Rata-rata / Transaksi</small><strong>${fmtRp(c.rata2_transaksi)}</strong></div>
                </div>
            </div>
        `;
    }).join("");

    const valMap = {};
    validasi.forEach((v) => (valMap[v.bulan] = v));

    $("#asValidasiBody").innerHTML = bulanan.map((b) => {
        const v = valMap[b.bulan];
        const omzRek = v && v.omzet_rekap !== null ? fmtRp(v.omzet_rekap) : "-";
        const badgeCls = v ? (v.valid ? "as-ok" : "as-warn") : "as-warn";
        const statusTxt = v ? v.status : "Belum dicek";
        return `
            <tr>
                <td><strong>${esc(b.bulan)} 2026</strong></td>
                <td><strong>${fmtRp(b.omzet)}</strong></td>
                <td>${omzRek}</td>
                <td>${nf0.format(b.paket)} paket</td>
                <td><span class="as-badge ${badgeCls}">${esc(statusTxt)}</span></td>
            </tr>
        `;
    }).join("") || `<tr><td colspan="5" class="as-empty">Belum ada data bulanan.</td></tr>`;

    DimsyAgentChat.unlock(
        `Periode ${filterBulanOverview || "Agustus–September 2026"}: total omzet ${fmtRp(s.total_omzet)} (${nf0.format(s.total_paket)} paket, ${nf0.format(s.total_transaksi)} transaksi), cabang unggul Stand ${s.cabang_unggul}.`,
        "perbandingan"
    );
}

/* ---------- TAB 2: RIWAYAT PENJUALAN (BFS) ---------- */
$("#asDateMonthChips").onclick = (e) => {
    const c = e.target.closest("[data-m]");
    if (!c) return;
    filterBulanDate = c.dataset.m;
    document.querySelectorAll("#asDateMonthChips .as-chip").forEach((x) => x.setAttribute("aria-pressed", String(x === c)));
    renderDaftarTanggal();
};

function renderDaftarTanggal() {
    const q = ($("#asDateSearch").value || "").trim().toLowerCase();
    const list = daftarTanggal.filter((d) => {
        if (filterBulanDate && d.bulan !== filterBulanDate) return false;
        if (q && !(d.tanggal.includes(q) || d.bulan.toLowerCase().includes(q))) return false;
        return true;
    });

    if (!list.length) {
        $("#asDateList").innerHTML = `<div class="as-empty">Tanggal tidak ditemukan.</div>`;
        return;
    }

    $("#asDateList").innerHTML = list.map((d) => `
        <button type="button" class="as-date-btn ${d.tanggal === selectedDate ? "is-active" : ""}"
                onclick="pilihTanggal('${esc(d.tanggal)}')">
            <div>
                <div class="as-date-main">${esc(d.tanggal)}</div>
                <div class="as-date-sub">${esc(d.bulan)} &bull; ${d.transaksi} transaksi</div>
            </div>
            <div class="as-date-right">
                <div class="as-date-omz">${fmtRp(d.omzet)}</div>
                <div class="as-date-pkt">${nf0.format(d.paket)} paket</div>
            </div>
        </button>
    `).join("");
}

function pilihTanggal(tgl) {
    selectedDate = tgl;
    renderDaftarTanggal();
    muatDetailRiwayat(tgl);
}

async function muatDetailRiwayat(tgl) {
    $("#asHistoryDetail").innerHTML = `<div class="as-card">${dimsyLoading(`Menelusuri graf BFS untuk tanggal ${tgl}…`)}</div>`;
    try {
        const pairProd = $("#asPairSelect").value || "";
        const params = new URLSearchParams({ tanggal: tgl });
        if (pairProd) params.set("produk", pairProd);
        const res = await fetch("/api/sales/history?" + params.toString());
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Gagal memuat riwayat.");

        const d = json.data;
        const lokRows = Object.entries(d.omzet_per_lokasi || {}).map(([lok, omz]) => {
            const pkt = (d.paket_per_lokasi && d.paket_per_lokasi[lok]) || 0;
            const trx = (d.transaksi_per_lokasi && d.transaksi_per_lokasi[lok]) || 0;
            const pct = d.omzet > 0 ? Math.round((omz / d.omzet) * 100) : 0;
            return `
                <div class="as-row">
                    <div style="flex:1;">
                        <strong style="font-size:0.84rem;">Stand ${esc(lok)}</strong>
                        <span style="font-size:0.74rem; color:#78716c;"> &bull; ${nf0.format(pkt)} paket (${trx} transaksi)</span>
                        <div class="as-bar"><i style="width:${pct}%"></i></div>
                    </div>
                    <div style="font-weight:700; font-size:0.85rem;">${fmtRp(omz)}</div>
                </div>
            `;
        }).join("");

        const prodRows = (d.rincian_produk || []).map((p, i) => `
            <tr>
                <td><span class="as-rank-num">${i + 1}</span></td>
                <td><strong>${esc(p.produk)}</strong></td>
                <td>${nf0.format(p.paket)} paket</td>
                <td style="text-align:right;"><strong>${fmtRp(p.omzet)}</strong></td>
            </tr>
        `).join("");

        $("#asHistoryDetail").innerHTML = `
            <div class="as-hero-card">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:8px;">
                    <span class="as-badge as-ok">Penelusuran BFS &bull; ${esc(d.tanggal)}</span>
                    <span class="as-algo-pill">${(d.lokasi || []).map(l => "Stand " + l).join(" & ")}</span>
                </div>
                <div class="as-pred-grid">
                    <div>
                        <div style="font-size:0.76rem; font-weight:600; color:#c2410c;">Total Omzet Harian</div>
                        <div class="as-pred-big">${fmtRp(d.omzet)}</div>
                    </div>
                    <div class="as-pred-stats">
                        <div class="as-stat-box"><small>Total Transaksi</small><strong>${nf0.format(d.jumlah_transaksi)} transaksi</strong></div>
                        <div class="as-stat-box"><small>Total Terjual</small><strong>${nf0.format(d.total_paket)} paket</strong></div>
                    </div>
                </div>
            </div>

            <div class="as-card">
                <h3 class="as-card-title">Rincian omzet per cabang</h3>
                ${lokRows || '<div class="as-empty">Tidak ada data lokasi.</div>'}
            </div>

            <div class="as-card">
                <h3 class="as-card-title">Menu terjual pada ${esc(d.tanggal)} (${(d.rincian_produk || []).length} varian)</h3>
                <div style="overflow-x:auto;">
                    <table class="as-tbl">
                        <thead><tr><th style="width:46px;">#</th><th>Menu</th><th>Terjual</th><th style="text-align:right;">Omzet</th></tr></thead>
                        <tbody>${prodRows}</tbody>
                    </table>
                </div>
            </div>
        `;

        renderPasanganProduk(json.pasangan_produk);
        DimsyAgentChat.unlock(
            `Riwayat penjualan tanggal ${d.tanggal}: ${nf0.format(d.jumlah_transaksi)} transaksi, ${nf0.format(d.total_paket)} paket, total omzet ${fmtRp(d.omzet)}.`,
            "riwayat"
        );
    } catch (err) {
        $("#asHistoryDetail").innerHTML = `<div class="as-card" style="color:#b91c1c; font-size:0.84rem;">${esc(err.message)}</div>`;
    }
}

async function muatPasanganProduk() {
    const prod = $("#asPairSelect").value;
    if (!prod || !selectedDate) return;
    $("#asPairBody").innerHTML = dimsyLoading("Mencari pasangan menu 1 transaksi…");
    try {
        const params = new URLSearchParams({ tanggal: selectedDate, produk: prod });
        const res = await fetch("/api/sales/history?" + params.toString());
        const json = await res.json();
        if (json.status === "ok") renderPasanganProduk(json.pasangan_produk);
    } catch (e) {
        $("#asPairBody").innerHTML = `<div class="as-empty" style="color:#b91c1c;">Gagal memuat pasangan produk.</div>`;
    }
}

function renderPasanganProduk(pairData) {
    if (!pairData || !pairData.items || !pairData.items.length) {
        $("#asPairBody").innerHTML = `<div class="as-empty">Menu ini belum tercatat dibeli bersamaan dengan menu lain dalam 1 transaksi.</div>`;
        return;
    }
    if ($("#asPairSelect").value !== pairData.produk_acuan && produkList.includes(pairData.produk_acuan)) {
        $("#asPairSelect").value = pairData.produk_acuan;
    }
    $("#asPairBody").innerHTML = pairData.items.map((it, idx) => `
        <div class="as-row">
            <div><span class="as-rank-num" style="margin-right:8px;">${idx + 1}</span><strong style="font-size:0.84rem;">${esc(it.produk)}</strong></div>
            <span class="as-badge as-warn">${nf0.format(it.transaksi_bersama)} transaksi bersama</span>
        </div>
    `).join("");
}

/* ---------- TAB 3: PRODUK TERLARIS PER TEMPAT ---------- */
$("#asTopTempatChips").onclick = (e) => {
    const c = e.target.closest("[data-tp]");
    if (!c) return;
    filterTopTempat = c.dataset.tp;
    document.querySelectorAll("#asTopTempatChips .as-chip").forEach((x) => x.setAttribute("aria-pressed", String(x === c)));
    muatTopProduk();
};

async function muatTopProduk() {
    const bln = $("#asTopBulan").value;
    const lim = $("#asTopLimit").value;
    const params = new URLSearchParams({ top: lim });
    if (filterTopTempat) params.set("tempat", filterTopTempat);
    if (bln) params.set("bulan", bln);

    $("#asTopBody").innerHTML = `<tr><td colspan="5">${dimsyLoading("Memuat peringkat menu terlaris…")}</td></tr>`;
    try {
        const res = await fetch("/api/sales/top?" + params.toString());
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Gagal memuat produk terlaris.");

        topItemsCache = json.items || [];
        const tpLbl = filterTopTempat ? `Stand ${filterTopTempat}` : "Seluruh Cabang (SP & Batu Aji)";
        const blnLbl = bln ? `Bulan ${bln} 2026` : "Periode Agustus–September 2026";
        $("#asTopMeta").innerHTML = `Menampilkan <strong>Top ${topItemsCache.length}</strong> di <strong>${esc(tpLbl)}</strong> (${esc(blnLbl)}) &bull; Total cakupan: <strong>${nf0.format(json.total_paket_scope)} paket</strong> (${fmtRp(json.total_omzet_scope)}).`;
        renderTopTabel();
        DimsyAgentChat.unlock(
            `Top ${topItemsCache.length} produk terlaris di ${tpLbl} (${blnLbl}), total ${nf0.format(json.total_paket_scope)} paket (${fmtRp(json.total_omzet_scope)}).`,
            "terlaris"
        );
    } catch (err) {
        $("#asTopBody").innerHTML = `<tr><td colspan="5" class="as-empty" style="color:#b91c1c;">${esc(err.message)}</td></tr>`;
    }
}

function renderTopTabel() {
    const q = ($("#asTopSearch").value || "").trim().toLowerCase();
    const list = q ? topItemsCache.filter((x) => x.produk.toLowerCase().includes(q)) : topItemsCache;
    if (!list.length) {
        $("#asTopBody").innerHTML = `<tr><td colspan="5" class="as-empty">Tidak ada menu yang cocok.</td></tr>`;
        return;
    }
    const maxPkt = Math.max(1, ...list.map((x) => x.paket));
    $("#asTopBody").innerHTML = list.map((it) => `
        <tr>
            <td><span class="as-rank-num">${it.peringkat}</span></td>
            <td><strong>${esc(it.produk)}</strong></td>
            <td>
                <div style="display:flex; justify-content:space-between; font-size:0.76rem;">
                    <strong>${nf0.format(it.paket)} paket</strong>
                    <span style="color:#78716c;">${nf1.format(it.kontribusi_pct)}%</span>
                </div>
                <div class="as-bar"><i style="width:${Math.round((it.paket / maxPkt) * 100)}%"></i></div>
            </td>
            <td>${nf0.format(it.transaksi)} transaksi</td>
            <td style="text-align:right;"><strong>${fmtRp(it.omzet)}</strong></td>
        </tr>
    `).join("");
}

/* ---------- TAB 4: PREDIKSI PERMINTAAN (ANN) ---------- */
$("#asPredStandSeg").onclick = (e) => {
    const b = e.target.closest("[data-st]");
    if (!b) return;
    predStand = b.dataset.st;
    document.querySelectorAll("#asPredStandSeg .as-chip").forEach((x) => x.setAttribute("aria-pressed", String(x === b)));
    jalankanPrediksiANN();
};

function setTglPrediksi(tgl) {
    $("#asPredDate").value = tgl;
    jalankanPrediksiANN();
}

async function jalankanPrediksiANN() {
    const MIN_PRED_DATE = "2026-10-01";
    const tgl = ($("#asPredDate").value || "").trim();
    const top = parseInt($("#asPredTop").value, 10) || 8;

    if (!tgl || tgl < MIN_PRED_DATE) {
        $("#asPredResult").innerHTML = `
            <div class="as-card" style="color:#b91c1c; font-size:0.84rem; display:flex; align-items:flex-start; gap:8px; margin-bottom:0;">
                <i class="bi bi-exclamation-circle-fill" style="margin-top:2px; flex-shrink:0;"></i>
                <div>
                    Tanggal <strong>${esc(tgl || "-")}</strong> tidak dapat diprediksi.
                    Data historis Dapoyumya mencakup <strong>2026-08-02 s.d. 2026-09-30</strong> (dapat dilihat di tab <em>Riwayat (BFS)</em>), sehingga prediksi permintaan hanya tersedia mulai <strong>${MIN_PRED_DATE}</strong> ke atas.
                </div>
            </div>
        `;
        return;
    }

    $("#asPredResult").innerHTML = `<div class="as-card" style="margin-bottom:0;">${dimsyLoading(`Menjalankan model ANN untuk Stand ${predStand} (${tgl})…`)}</div>`;

    try {
        const res = await fetch("/api/sales/predict", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ tempat: predStand, tanggal: tgl, top: top })
        });
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Prediksi gagal.");

        predLoaded = true;
        const d = json.data;
        const ev = d.evaluasi || {};
        DimsyAgentChat.unlock(
            `Prediksi Stand ${d.tempat} tanggal ${d.tanggal} (${d.jenis_hari}): sekitar ${nf0.format(d.total_paket_bulat)} paket, estimasi omzet ${fmtRp(d.omzet)} (historis ${nf1.format(d.rata_historis_paket)} paket).`,
            "prediksi"
        );

        const maxP = Math.max(0.1, ...(d.top_detail || []).map((x) => x.paket));

        const rowsHtml = (d.top_detail || []).map((it, idx) => `
            <tr>
                <td><span class="as-rank-num">${idx + 1}</span></td>
                <td><strong>${esc(it.produk)}</strong></td>
                <td style="width:200px;">
                    <div style="font-size:0.78rem; font-weight:600;">${nf1.format(it.paket)} paket</div>
                    <div class="as-bar"><i style="width:${Math.round((it.paket / maxP) * 100)}%"></i></div>
                </td>
                <td style="text-align:right;"><strong>${fmtRp(it.omzet)}</strong></td>
            </tr>
        `).join("");

        $("#asPredResult").innerHTML = `
            <div class="as-hero-card">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:10px;">
                    <span class="as-badge as-ok">Stand ${esc(d.tempat)} &bull; ${esc(d.jenis_hari)}</span>
                    <span class="as-algo-pill">${esc(d.tanggal)} (asumsi stand buka)</span>
                </div>

                <div class="as-pred-grid">
                    <div>
                        <div style="font-size:0.76rem; font-weight:600; color:#c2410c;">Estimasi Permintaan Harian (ANN)</div>
                        <div class="as-pred-big">${nf0.format(d.total_paket_bulat)} paket</div>
                        <div style="font-size:0.82rem; color:#57534e;">Estimasi omzet: <strong>${fmtRp(d.omzet)}</strong></div>
                    </div>

                    <div class="as-pred-stats">
                        <div class="as-stat-box">
                            <small>Rata-Rata Historis (${esc(d.jenis_hari)})</small>
                            <strong>${nf1.format(d.rata_historis_paket)} paket</strong>
                        </div>
                        <div class="as-stat-box">
                            <small>Omzet Historis (${esc(d.jenis_hari)})</small>
                            <strong>${fmtRp(d.rata_historis_omzet)}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="as-kpi-grid">
                <div class="as-kpi">
                    <div class="as-kpi-lbl">Galat Rata-Rata Model (MAE ANN)</div>
                    <div class="as-kpi-val">${nf2.format(ev.mae_ann || 0)} paket</div>
                    <div class="as-kpi-sub">per produk per hari uji</div>
                </div>
                <div class="as-kpi">
                    <div class="as-kpi-lbl">Pembanding Historis (MAE Baseline)</div>
                    <div class="as-kpi-val">${nf2.format(ev.mae_historis || 0)} paket</div>
                    <div class="as-kpi-sub">rata-rata per produk-hari</div>
                </div>
                <div class="as-kpi">
                    <div class="as-kpi-lbl">Data Latih / Uji (BFS Grid)</div>
                    <div class="as-kpi-val">${nf0.format(ev.n_latih || 0)} / ${nf0.format(ev.n_uji || 0)}</div>
                    <div class="as-kpi-sub">70% awal latih &bull; 30% akhir uji</div>
                </div>
            </div>

            <div class="as-card">
                <h3 class="as-card-title">Perkiraan permintaan per menu tertinggi</h3>
                <div style="overflow-x:auto;">
                    <table class="as-tbl">
                        <thead><tr><th style="width:46px;">#</th><th>Menu</th><th>Prediksi Paket</th><th style="text-align:right;">Estimasi Omzet</th></tr></thead>
                        <tbody>${rowsHtml}</tbody>
                    </table>
                </div>
            </div>

            <div class="as-insight-box">
                <div class="as-insight-ico"><i class="bi bi-info-circle-fill"></i></div>
                <div>
                    <strong>Catatan Akurasi:</strong> Model ANN dilatih dari tabel harian hasil penelusuran BFS pada data operasional 2 bulan (Agustus–September 2026). Gunakan hasil ini sebagai perkiraan kasar pendukung keputusan stok dan produksi harian.
                </div>
            </div>
        `;
    } catch (err) {
        $("#asPredResult").innerHTML = `<div class="as-card" style="color:#b91c1c; font-size:0.84rem; margin-bottom:0;">${esc(err.message)}</div>`;
    }
}

/* ---------- Inisialisasi 4 Ruang Chat Terpisah Per Fungsi Tab ---------- */
DimsyAgentChat.initModes({
    agentKey: "sales",
    defaultMode: "perbandingan",
    modes: {
        perbandingan: {
            featureKey: "perbandingan",
            agentName: "Cabang & Validasi",
            subtitle: "Khusus perbandingan Stand SP vs Batu Aji & tren omzet bulanan",
            lockMessage: "Memuat data Cabang & Validasi…",
            placeholder: "Tanyakan perbandingan cabang atau omzet bulanan…",
            welcomeMessage: "Halo Owner! Dimsy sudah baca perbandingan omzet Stand SP, Stand Batu Aji, dan validasi bulanan di sebelah kiri. Mau cek perbandingan mana?",
            prompts: [
                "Bagaimana perbandingan omzet Agustus dan September 2026?",
                "Bandingkan performa penjualan Stand SP dan Stand Batu Aji secara keseluruhan",
                "Cabang mana yang rata-rata omzet hariannya lebih tinggi pada bulan September?"
            ]
        },
        riwayat: {
            featureKey: "riwayat",
            agentName: "Riwayat (BFS)",
            subtitle: "Khusus transaksi harian per tanggal & pasangan beli 1 struk",
            lockMessage: "Pilih tanggal di sebelah kiri untuk membuka chat <strong>Riwayat (BFS)</strong>.",
            placeholder: "Tanyakan riwayat tanggal atau pasangan menu…",
            welcomeMessage: "Halo Owner! Dimsy sudah baca rincian transaksi tanggal yang kamu pilih. Mau cek rincian cabang atau pasangan menu yang sering dibeli bersama?",
            prompts: [
                "Menu apa saja yang paling sering dibeli bersama Dimsum Mentai Original?",
                "Bagaimana rincian omzet Stand SP dan Batu Aji pada tanggal yang sedang aku pilih?",
                "Menu apa yang paling banyak terjual pada tanggal yang sedang dibuka ini?"
            ]
        },
        terlaris: {
            featureKey: "terlaris",
            agentName: "Produk Terlaris",
            subtitle: "Khusus peringkat menu terlaris & kontribusi omzet per cabang",
            lockMessage: "Memuat peringkat Produk Terlaris…",
            placeholder: "Tanyakan peringkat menu terlaris…",
            welcomeMessage: "Halo Owner! Dimsy sudah baca peringkat produk terlaris sesuai filter di sebelah kiri. Mau bandingkan juara 1 Stand SP dan Batu Aji?",
            prompts: [
                "Top 5 produk terlaris di Stand SP selama Agustus–September 2026 apa saja?",
                "Top 5 produk terlaris di Stand Batu Aji selama Agustus–September 2026 apa saja?",
                "Apakah menu juara 1 di Stand SP dan Stand Batu Aji sama atau berbeda?"
            ]
        },
        prediksi: {
            featureKey: "prediksi",
            agentName: "Prediksi (ANN)",
            subtitle: "Khusus estimasi permintaan paket & omzet harian mulai 1 Okt 2026",
            lockMessage: "Pilih cabang dan tanggal di kiri lalu klik <strong>Hitung Prediksi Permintaan</strong> dulu ya untuk membuka chat <strong>Prediksi (ANN)</strong>.",
            placeholder: "Tanyakan hasil prediksi permintaan ini…",
            welcomeMessage: "Halo Owner! Dimsy sudah terima hasil prediksi permintaan di sebelah kiri. Mau bahas menu terlarisnya atau bandingkan dengan hari lain?",
            prompts: [
                "Menu apa yang diperkirakan paling laris dari hasil prediksi ini?",
                "Seberapa jauh perbedaan hasil prediksi ini dibanding rata-rata historisnya?",
                "Prediksi penjualan Stand Batu Aji tanggal 3 Oktober 2026"
            ]
        }
    }
});

muatOverview();
</script>
<?= $this->endSection() ?>