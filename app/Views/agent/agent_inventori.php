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

    .ai-wrap {
        width: 100%;
        max-width: 1240px;
        margin: 0 auto;
        padding: 4px 0 42px 0;
    }

    /* Header Halaman */
    .ai-top-header { margin-bottom: 16px; }
    .ai-back-pill {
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
    .ai-back-pill:hover { color: var(--dy-red); border-color: #fdba74; background: #fff7ed; }

    .ai-title-line { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .ai-page-title {
        font-size: 1.78rem;
        font-weight: 700;
        color: var(--dy-ink);
        letter-spacing: -0.02em;
        margin: 0;
        line-height: 1.2;
    }
    .ai-page-title span {
        background: var(--dy-grad-brand);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .ai-algo-pill {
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
    .ai-guide-trigger {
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
    .ai-guide-trigger:hover {
        background: #0f9d76;
        border-color: #0f9d76;
        color: #ffffff;
        transform: translateY(-1px);
    }

    /* 1 Baris Catatan Dimsy Tanpa Kotak */
    .ai-dimsy-line {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 6px;
        font-size: 0.83rem;
        color: #57534e;
        line-height: 1.45;
    }
    .ai-dimsy-line img {
        width: 22px;
        height: 22px;
        object-fit: contain;
        flex-shrink: 0;
        transform-origin: center bottom;
    }
    .ai-dimsy-line:hover img {
        animation: dyTuing 0.85s cubic-bezier(0.28, 0.84, 0.42, 1) infinite;
    }
    .ai-dimsy-line strong { color: var(--dy-ink); font-weight: 600; }

    /* Baris Navigasi Tab (Kiri) + Kapsul Ringkasan (Kanan) */
    .ai-nav-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 18px;
        flex-wrap: wrap;
    }
    .ai-tabs {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        padding: 4px;
        border-radius: 50px;
        flex-wrap: wrap;
    }
    .ai-tab-btn {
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
    .ai-tab-btn:hover { color: var(--dy-red); background: #fff7ed; }
    .ai-tab-btn[aria-current="page"] {
        background: var(--dy-grad-brand);
        color: #ffffff;
        font-weight: 600;
        box-shadow: 0 5px 14px rgba(200, 30, 30, 0.2);
    }

    /* Kapsul Ringkasan */
    .ai-summary-pill {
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
    .ai-summary-pill strong { color: var(--dy-ink); font-weight: 600; }
    .ai-sum-sep { width: 1px; height: 13px; background: #e8ddd0; display: inline-block; }

    /* Workspace 2 Kolom: Konten Agent (Kiri) + Kolom Chat Sticky (Kanan) */
    .ai-workspace {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 390px;
        gap: 20px;
        align-items: start;
    }
    .ai-main-col { min-width: 0; }
    .ai-chat-col {
        position: sticky;
        top: 84px;
        min-width: 0;
    }
    .ai-chat-col #dyAgentChatBox { margin-top: 0; }

    .ai-screen[hidden] { display: none !important; }

    /* Kartu Dasar & Hero */
    .ai-card {
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 20px;
        padding: 18px 22px;
        margin-bottom: 14px;
    }
    .ai-hero-card {
        position: relative;
        overflow: hidden;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 20px;
        padding: 20px 22px 18px 22px;
        margin-bottom: 14px;
    }
    .ai-hero-card::before {
        content: "";
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3.5px;
        background: var(--dy-grad-brand);
    }

    /* Filter Chips & Search */
    .ai-bar-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin: 0 0 14px 0;
        flex-wrap: wrap;
    }
    .ai-chips { display: flex; gap: 6px; flex-wrap: wrap; }
    .ai-chip {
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
    .ai-chip:hover { border-color: #fdba74; background: #fffaf5; color: var(--dy-orange); }
    .ai-chip[aria-pressed="true"] {
        background: var(--dy-grad-brand);
        border-color: transparent;
        color: #ffffff;
        font-weight: 600;
    }

    .ai-filter-tools { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .ai-search-box { position: relative; display: flex; align-items: center; width: 220px; }
    .ai-search-box.is-full { width: 100%; margin-bottom: 10px; }
    .ai-search-ico { position: absolute; left: 13px; color: var(--dy-orange); font-size: 0.85rem; pointer-events: none; }
    .ai-search-input {
        width: 100%;
        font-size: 0.8rem;
        padding: 8px 14px 8px 36px;
        border: 1px solid var(--dy-border);
        border-radius: 50px;
        background: #ffffff;
        color: var(--dy-ink);
        outline: none;
    }
    .ai-search-input:focus { border-color: var(--dy-orange); }

    .ai-pill-select {
        font-size: 0.79rem;
        padding: 8px 14px;
        border: 1px solid var(--dy-border);
        border-radius: 50px;
        background: #ffffff;
        color: #292524;
        outline: none;
        cursor: pointer;
    }
    .ai-pill-select:focus { border-color: var(--dy-orange); }

    /* Grid 2 Kolom Card Status Stok (Proporsional di Samping Chat) */
    .ai-stock-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 13px; }
    .ai-stock-card {
        text-align: left;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 18px;
        padding: 15px 17px;
        cursor: pointer;
        display: flex;
        flex-direction: column;
        gap: 5px;
        transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
    }
    .ai-stock-card:hover {
        transform: translateY(-2px);
        border-color: #fb923c;
        box-shadow: 0 10px 22px rgba(200, 30, 30, 0.08);
    }
    .ai-stock-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
    .ai-stock-name { font-size: 0.9rem; font-weight: 600; color: var(--dy-ink); line-height: 1.3; }
    .ai-stock-sub { font-size: 0.73rem; color: var(--dy-muted); }
    .ai-stock-big { font-size: 1.44rem; font-weight: 700; color: var(--dy-ink); line-height: 1.15; margin: 4px 0 3px 0; }
    .ai-stock-big span { font-size: 0.78rem; font-weight: 500; color: var(--dy-muted); }
    .ai-stock-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-top: 7px;
        padding-top: 9px;
        border-top: 1px solid var(--dy-line);
        font-size: 0.73rem;
        color: #57534e;
    }

    /* Badge Status */
    .ai-badge {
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
    .ai-ok { background: #ecfdf5; color: #047857; }
    .ai-warn { background: #fff7ed; color: #c2410c; }
    .ai-bad { background: #fef2f2; color: #b91c1c; }

    /* Progress Bar */
    .ai-bar { height: 7px; border-radius: 50px; background: #f8f1e8; overflow: hidden; margin-top: 4px; }
    .ai-bar i { display: block; height: 100%; border-radius: 50px; background: var(--dy-grad-brand); }
    .ai-bar.is-ok i { background: #10b981; }
    .ai-bar.is-warn i { background: linear-gradient(90deg, #f59e0b 0%, #fbbf24 100%); }

    /* Layout Stack Vertikal di Kolom Kiri (Dampak DFS & Alokasi EVO) */
    .ai-two-col { display: flex; flex-direction: column; gap: 14px; }
    .ai-card-title { font-size: 0.94rem; font-weight: 600; color: var(--dy-ink); margin: 0 0 10px 0; }

    /* Pemilih Cabang / Stand Tujuan (Tab 3) */
    .ai-stand-picker {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
    }
    .ai-stand-opt {
        border: 1px solid var(--dy-border);
        border-radius: 12px;
        background: #fdfbf8;
        color: #44403c;
        font-size: 0.79rem;
        font-weight: 600;
        padding: 9px 12px;
        cursor: pointer;
        text-align: center;
        transition: all 0.16s ease;
    }
    .ai-stand-opt.is-full { grid-column: 1 / -1; }
    .ai-stand-opt:hover { border-color: #fdba74; background: #fff7ed; color: var(--dy-red); }
    .ai-stand-opt[aria-pressed="true"] {
        background: var(--dy-grad-brand);
        border-color: transparent;
        color: #ffffff;
        box-shadow: 0 5px 14px rgba(200, 30, 30, 0.18);
    }

    /* Daftar Pilih Bahan (Tab 2) */
    .ai-bhn-list {
        display: flex;
        flex-direction: column;
        gap: 6px;
        max-height: 250px;
        overflow-y: auto;
        padding-right: 4px;
    }
    .ai-bhn-list::-webkit-scrollbar { width: 5px; }
    .ai-bhn-list::-webkit-scrollbar-thumb { background: #eadbc9; border-radius: 10px; }

    .ai-bhn-item {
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
    .ai-bhn-item:hover { border-color: #fdba74; background: #fff8f0; }
    .ai-bhn-item.is-selected { background: #fff5ee; border-color: var(--dy-orange); }
    .ai-bhn-item-name { font-size: 0.82rem; font-weight: 600; color: var(--dy-ink); line-height: 1.3; }
    .ai-bhn-item-sub { font-size: 0.72rem; color: var(--dy-muted); margin-top: 2px; }
    .ai-bhn-item-right { text-align: right; flex-shrink: 0; }

    /* Hero Dampak & Alokasi */
    .ai-hero-grid { display: grid; grid-template-columns: 1.25fr 1fr; gap: 16px; align-items: center; }
    .ai-big-grad {
        font-size: 1.9rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        line-height: 1.1;
        background: var(--dy-grad-brand);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin: 4px 0 6px 0;
    }
    .ai-stat-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .ai-stat-box { background: #fcfaf8; border: 1px solid var(--dy-line); border-radius: 14px; padding: 12px 14px; }
    .ai-stat-box small { display: block; font-size: 0.7rem; color: var(--dy-muted); margin-bottom: 3px; }
    .ai-stat-box strong { font-size: 0.95rem; color: var(--dy-ink); }

    /* Daftar Menu Terdampak */
    .ai-menu-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        padding: 10px 0;
        border-bottom: 1px solid var(--dy-line);
    }
    .ai-menu-row:last-child { border-bottom: none; padding-bottom: 2px; }
    .ai-var-pills { display: flex; flex-wrap: wrap; gap: 5px; justify-content: flex-end; }
    .ai-var-pill {
        font-size: 0.71rem;
        font-weight: 500;
        padding: 3px 9px;
        border-radius: 50px;
        background: #fcfaf8;
        border: 1px solid var(--dy-border);
        color: #44403c;
        white-space: nowrap;
    }

    /* Form Alokasi EVO */
    .ai-label { display: block; font-size: 0.76rem; font-weight: 600; color: #57534e; margin: 13px 0 6px 0; }
    .ai-label:first-child { margin-top: 0; }
    .ai-select, .ai-num-input {
        width: 100%;
        font-size: 0.85rem;
        padding: 9px 12px;
        border: 1px solid var(--dy-border);
        border-radius: 12px;
        background: #fdfbf8;
        color: var(--dy-ink);
        outline: none;
    }
    .ai-select:focus, .ai-num-input:focus { border-color: var(--dy-orange); background: #ffffff; }

    .ai-stepper { display: flex; gap: 8px; align-items: stretch; }
    .ai-stepper .ai-num-input { text-align: center; font-size: 1.2rem; font-weight: 700; padding: 7px 10px; }
    .ai-step-btn {
        width: 44px;
        flex: none;
        border: 1px solid var(--dy-border);
        border-radius: 12px;
        background: #ffffff;
        color: var(--dy-ink);
        font-size: 1.3rem;
        font-weight: 600;
        cursor: pointer;
    }
    .ai-step-btn:hover { border-color: var(--dy-orange); background: #fff7ed; color: var(--dy-red); }

    .ai-btn-grad {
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
        transition: opacity 0.16s ease;
    }
    .ai-btn-grad:hover { opacity: 0.93; }
    .ai-hint { font-size: 0.74rem; color: var(--dy-muted); margin: 6px 0 0 0; line-height: 1.45; }

    /* Kartu Split Stand */
    .ai-stand-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px; }
    .ai-stand-grid.is-single { grid-template-columns: 1fr; }
    .ai-stand-box {
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 18px;
        padding: 16px 18px;
    }
    .ai-stand-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px; }
    .ai-stand-val { font-size: 1.45rem; font-weight: 700; color: var(--dy-ink); line-height: 1.2; }
    .ai-stand-sub { font-size: 0.73rem; color: var(--dy-muted); margin-top: 3px; }

    /* Tabel Bersih */
    .ai-tbl { width: 100%; border-collapse: collapse; font-size: 0.8rem; }
    .ai-tbl th {
        text-align: left;
        font-size: 0.71rem;
        font-weight: 600;
        color: #8c8279;
        padding: 8px 10px;
        border-bottom: 1px solid var(--dy-border);
        white-space: nowrap;
    }
    .ai-tbl td { padding: 10px; border-bottom: 1px solid var(--dy-line); color: #292524; vertical-align: middle; }
    .ai-tbl tbody tr:last-child td { border-bottom: none; }
    .ai-tbl tbody tr:hover { background: #fffaf5; }

    .ai-rank-num {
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

    /* Box Ringkasan Bahan Kritis & Waspada */
    .ai-warn-box {
        background: #fcfaf8;
        border: 1px solid var(--dy-line);
        border-radius: 14px;
        padding: 13px 15px;
        margin-top: 14px;
    }
    .ai-warn-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 10px;
        font-size: 0.78rem;
        font-weight: 600;
        color: #44403c;
    }
    .ai-warn-head i { color: var(--dy-orange); margin-right: 6px; }
    .ai-warn-group {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding-top: 8px;
        border-top: 1px solid var(--dy-line);
    }
    .ai-warn-group:first-of-type { padding-top: 0; border-top: none; }
    .ai-warn-group + .ai-warn-group { margin-top: 8px; }
    .ai-warn-lbl {
        width: 68px;
        flex-shrink: 0;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        padding-top: 5px;
    }
    .ai-warn-lbl.is-bad { color: #b91c1c; }
    .ai-warn-lbl.is-warn { color: #c2410c; }
    .ai-warn-tags { display: flex; flex-wrap: wrap; gap: 6px; flex: 1; }
    .ai-warn-tag {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.74rem;
        font-weight: 500;
        padding: 4px 10px;
        border-radius: 50px;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        color: var(--dy-ink);
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .ai-warn-tag:hover { border-color: #fb923c; background: #fff7ed; color: var(--dy-red); }
    .ai-warn-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; }
    .ai-warn-tag.is-bad .ai-warn-dot { background: #dc2626; }
    .ai-warn-tag.is-warn .ai-warn-dot { background: #f59e0b; }

    .ai-empty { text-align: center; color: var(--dy-muted); padding: 28px 16px; font-size: 0.83rem; }

    /* Modal Panduan Minimalis */
    .ai-modal-backdrop {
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
    .ai-modal-backdrop[hidden] { display: none !important; }
    .ai-modal {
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
    .ai-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 22px 12px;
    }
    .ai-modal-title { font-size: 1.04rem; font-weight: 700; color: var(--dy-ink); margin: 0 0 2px; }
    .ai-modal-sub { font-size: 0.76rem; color: var(--dy-muted); margin: 0; }
    .ai-modal-close {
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
    .ai-modal-close:hover { background: #fff7ed; color: var(--dy-red); border-color: #fdba74; }

    .ai-modal-tabs {
        display: inline-flex;
        gap: 4px;
        margin: 0 22px 4px;
        padding: 3px;
        background: #faf6f1;
        border: 1px solid var(--dy-line);
        border-radius: 50px;
        width: fit-content;
    }
    .ai-modal-tab {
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
    .ai-modal-tab:hover { color: var(--dy-orange); }
    .ai-modal-tab[aria-selected="true"] {
        background: var(--dy-grad-brand);
        color: #ffffff;
        box-shadow: 0 3px 10px rgba(200, 30, 30, 0.16);
    }

    .ai-modal-body {
        padding: 14px 22px 18px;
        overflow-y: auto;
        flex: 1;
    }
    .ai-guide-pane[hidden] { display: none !important; }

    /* Sub-tab 1: 3 Kartu Fitur Ringkas */
    .ai-guide-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
    .ai-guide-box {
        background: #fcfaf8;
        border: 1px solid var(--dy-line);
        border-radius: 15px;
        padding: 14px;
    }
    .ai-guide-ico {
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
    .ai-guide-box h4 { font-size: 0.83rem; font-weight: 700; color: var(--dy-ink); margin: 0 0 4px; }
    .ai-guide-box p { font-size: 0.74rem; color: #57534e; line-height: 1.48; margin: 0; }

    .ai-guide-tip {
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
    .ai-ex-list { display: grid; gap: 8px; }
    .ai-example-card {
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
    .ai-example-card:hover { border-color: #fed7aa; }
    .ai-example-card h4 { font-size: 0.81rem; font-weight: 600; color: var(--dy-ink); margin: 0 0 2px; }
    .ai-ex-path { font-size: 0.72rem; color: var(--dy-muted); }
    .ai-try-btn {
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
    .ai-try-btn:hover { background: var(--dy-grad-brand); border-color: transparent; color: #ffffff; }

    .ai-prompt-sec {
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid var(--dy-line);
    }
    .ai-prompt-lbl {
        font-size: 0.73rem;
        font-weight: 600;
        color: var(--dy-muted);
        margin-bottom: 8px;
    }
    .ai-prompt-chips { display: flex; flex-wrap: wrap; gap: 7px; }
    .ai-prompt-chip {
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
    .ai-prompt-chip i { color: #ea580c; font-size: 0.72rem; }
    .ai-prompt-chip:hover { border-color: #fdba74; background: #fff7ed; color: #c2410c; }
    .ai-prompt-chip.is-copied { border-color: #86dfc1; background: #e6f7f1; color: #047857; }
    .ai-prompt-chip.is-copied i { color: #047857; }

    /* Sub-tab 3: Daftar Aturan Ringkas */
    .ai-rule-list { display: grid; gap: 6px; margin-bottom: 12px; }
    .ai-rule-row {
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
    .ai-formula-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; }
    .ai-formula-box {
        background: #fffaf5;
        border: 1px solid #f5e2cf;
        border-radius: 12px;
        padding: 10px 12px;
        font-size: 0.73rem;
        color: #57534e;
        line-height: 1.45;
    }
    .ai-formula-box strong { display: block; color: var(--dy-ink); font-size: 0.75rem; margin-bottom: 2px; }

    .ai-modal-foot {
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
    .ai-modal-foot a { color: #c2410c; font-weight: 600; text-decoration: none; }
    .ai-modal-foot a:hover { text-decoration: underline; }

    @media (max-width: 1080px) {
        .ai-workspace { grid-template-columns: 1fr; }
        .ai-chat-col { position: static; }
        .ai-hero-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 680px) {
        .ai-guide-grid, .ai-formula-grid { grid-template-columns: 1fr; }
        .ai-example-card, .ai-rule-row { flex-direction: column; align-items: flex-start; }
    }
    @media (max-width: 640px) {
        .ai-stock-grid, .ai-stand-grid, .ai-stat-grid { grid-template-columns: 1fr; }
        .ai-search-box { width: 100%; }
        .ai-warn-group { flex-direction: column; gap: 5px; }
        .ai-warn-lbl { width: auto; padding-top: 0; }
    }
</style>

<div class="ai-wrap">

    <!-- Header Halaman -->
    <div class="ai-top-header">
        <a href="/chat" class="ai-back-pill">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke beranda</span>
        </a>
        <div class="ai-title-line">
            <h1 class="ai-page-title">Agent <span>Inventory</span></h1>
            <span class="ai-algo-pill">DFS + Evolutionary Optimization</span>
            <button type="button" class="ai-guide-trigger" onclick="bukaModalPanduanAgent()">
                <i class="bi bi-book"></i>
                <span>Panduan &amp; Contoh</span>
            </button>
        </div>
        <div class="ai-dimsy-line">
            <img src="/img/dimsy_mascot.png" alt="Dimsy">
            <span id="aiDimsyNote">Memeriksa status stok gudang, dampak bahan &amp; kapasitas stand…</span>
        </div>
    </div>

    <!-- Baris Tab Navigasi (Kiri) + Kapsul Ringkasan (Kanan) -->
    <div class="ai-nav-bar">
        <nav class="ai-tabs" id="aiTabs" aria-label="Menu Agent Inventory">
            <button type="button" class="ai-tab-btn" data-go="stok" aria-current="page">
                <i class="bi bi-box-seam"></i>
                <span>Status Stok Bahan</span>
            </button>
            <button type="button" class="ai-tab-btn" data-go="dampak">
                <i class="bi bi-diagram-3"></i>
                <span>Dampak Bahan (DFS)</span>
            </button>
            <button type="button" class="ai-tab-btn" data-go="alokasi">
                <i class="bi bi-truck"></i>
                <span>Alokasi Stand (EVO)</span>
            </button>
        </nav>

        <div id="aiSummaryPill" class="ai-summary-pill">
            Memuat ringkasan…
        </div>
    </div>

    <!-- WORKSPACE 2 KOLOM: KONTEN AGENT (KIRI) + KOLOM CHAT DIMSY PER TAB (KANAN) -->
    <div class="ai-workspace">
        <div class="ai-main-col">

            <!-- TAB 1: CEK STATUS STOK BAHAN -->
            <section class="ai-screen" id="s-stok">
                <div class="ai-bar-row">
                    <div class="ai-chips" id="aiStatusChips"></div>
                    <div class="ai-filter-tools">
                        <div class="ai-search-box">
                            <i class="bi bi-search ai-search-ico"></i>
                            <input type="text" id="aiStockSearch" class="ai-search-input"
                                   placeholder="Cari bahan baku..." oninput="renderStokGrid()">
                        </div>
                        <select id="aiKatSelect" class="ai-pill-select" onchange="renderStokGrid()">
                            <option value="">Semua kategori</option>
                        </select>
                    </div>
                </div>

                <div class="ai-stock-grid" id="aiStockGrid"></div>
            </section>

            <!-- TAB 2: PENELUSURAN DAMPAK BAHAN (DFS) -->
            <section class="ai-screen" id="s-dampak" hidden>
                <div class="ai-two-col">
                    <div class="ai-card" style="padding:16px; margin-bottom:0;">
                        <h2 class="ai-card-title" style="margin-bottom:10px;">Pilih bahan baku</h2>

                        <div class="ai-search-box is-full">
                            <i class="bi bi-search ai-search-ico"></i>
                            <input type="text" id="aiImpactSearch" class="ai-search-input"
                                   placeholder="Cari nama bahan..." oninput="renderImpactList()">
                        </div>

                        <div class="ai-chips" id="aiImpactStatusChips" style="margin-bottom:10px;"></div>
                        <div class="ai-bhn-list" id="aiImpactList"></div>
                    </div>

                    <div id="aiImpactDetail">
                        <div class="ai-card ai-empty" style="margin-bottom:0;">Pilih bahan baku di atas untuk menelusuri menu terdampak via DFS.</div>
                    </div>
                </div>
            </section>

            <!-- TAB 3: ALOKASI PRODUK KE STAND (EVOLUTIONARY OPTIMIZATION) -->
            <section class="ai-screen" id="s-alokasi" hidden>
                <div class="ai-two-col">
                    <div class="ai-card" style="margin-bottom:0;">
                        <h2 class="ai-card-title" style="margin-bottom:12px;">Parameter alokasi stand</h2>

                        <label class="ai-label">Cabang / Stand tujuan</label>
                        <div class="ai-stand-picker" id="aiStandPicker">
                            <button type="button" class="ai-stand-opt is-full" data-stand="semua" aria-pressed="true">
                                Kedua Stand (SP &amp; Batu Aji)
                            </button>
                            <button type="button" class="ai-stand-opt" data-stand="SP" aria-pressed="false">
                                Stand SP
                            </button>
                            <button type="button" class="ai-stand-opt" data-stand="Batu Aji" aria-pressed="false">
                                Stand Batu Aji
                            </button>
                        </div>

                        <label class="ai-label" for="aiPoolPcs">Total produksi dapur (pcs)</label>
                        <div class="ai-stepper">
                            <button type="button" class="ai-step-btn" onclick="ubahPool(-50)">&minus;</button>
                            <input id="aiPoolPcs" class="ai-num-input" type="number" min="50" max="3000" step="10" value="461">
                            <button type="button" class="ai-step-btn" onclick="ubahPool(50)">+</button>
                        </div>
                        <div class="ai-chips" style="margin-top:9px;">
                            <button type="button" class="ai-chip" onclick="setPool(300)">300 pcs</button>
                            <button type="button" class="ai-chip" onclick="setPool(461)">461 (Standar)</button>
                            <button type="button" class="ai-chip" onclick="setPool(600)">600 pcs</button>
                            <button type="button" class="ai-chip" onclick="setPool(1000)">1.000 pcs</button>
                        </div>
                        <p class="ai-hint">Rentang valid: 50 – 3.000 pcs. Standar dapur weekday: 461 pcs.</p>

                        <label class="ai-label" for="aiFaktor">Tingkat keramaian (faktor permintaan)</label>
                        <div class="ai-stepper">
                            <button type="button" class="ai-step-btn" onclick="ubahFaktor(-0.1)">&minus;</button>
                            <input id="aiFaktor" class="ai-num-input" type="number" min="0.3" max="3.0" step="0.1" value="1.0">
                            <button type="button" class="ai-step-btn" onclick="ubahFaktor(0.1)">+</button>
                        </div>
                        <div class="ai-chips" style="margin-top:9px;">
                            <button type="button" class="ai-chip" onclick="setFaktor(0.8)">0,8x Sepi</button>
                            <button type="button" class="ai-chip" onclick="setFaktor(1.0)">1,0x Normal</button>
                            <button type="button" class="ai-chip" onclick="setFaktor(1.5)">1,5x Ramai</button>
                            <button type="button" class="ai-chip" onclick="setFaktor(2.0)">2,0x Padat</button>
                        </div>

                        <label class="ai-label" for="aiTopAlloc">Jumlah varian ditampilkan</label>
                        <select id="aiTopAlloc" class="ai-select">
                            <option value="8">Top 8 Varian</option>
                            <option value="12" selected>Top 12 Varian</option>
                            <option value="36">Semua Varian Dialokasikan</option>
                        </select>

                        <button type="button" class="ai-btn-grad" onclick="jalankanAlokasi()">
                            <i class="bi bi-cpu"></i>
                            <span>Hitung Optimasi Alokasi</span>
                        </button>
                    </div>

                    <div id="aiAllocResult">
                        <div class="ai-card ai-empty" style="margin-bottom:0;">
                            Atur stand tujuan, total produksi (pcs), dan tingkat keramaian di atas, lalu klik <strong>Hitung Optimasi Alokasi</strong> untuk melihat rekomendasi pembagian dan membuka chat Alokasi Stand.
                        </div>
                    </div>
                </div>
            </section>

        </div>

        <!-- KOLOM KANAN: CHAT DIMSY TERPISAH PER FUNGSI TAB -->
        <aside class="ai-chat-col">
            <?= $this->include('layout/agent_chat_box') ?>
        </aside>
    </div>

    <!-- MODAL PANDUAN MINIMALIS: AGENT INVENTORY -->
    <div id="aiGuideModal" class="ai-modal-backdrop" hidden onclick="if(event.target===this) tutupModalPanduanAgent()">
        <div class="ai-modal" role="dialog" aria-modal="true" aria-labelledby="aiGuideTitle">
            <div class="ai-modal-head">
                <div>
                    <h2 id="aiGuideTitle" class="ai-modal-title">Panduan Agent Inventory</h2>
                    <p class="ai-modal-sub">Ringkasan status stok bahan, penelusuran dampak DFS, dan alokasi stand.</p>
                </div>
                <button type="button" class="ai-modal-close" onclick="tutupModalPanduanAgent()" aria-label="Tutup panduan">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="ai-modal-tabs" role="tablist">
                <button type="button" class="ai-modal-tab" data-gtab="cara" aria-selected="true" onclick="pilihTabPanduan('cara')">Fitur</button>
                <button type="button" class="ai-modal-tab" data-gtab="contoh" aria-selected="false" onclick="pilihTabPanduan('contoh')">Contoh Cepat</button>
                <button type="button" class="ai-modal-tab" data-gtab="aturan" aria-selected="false" onclick="pilihTabPanduan('aturan')">Aturan</button>
            </div>

            <div class="ai-modal-body">

                <!-- Sub-tab 1: Fitur -->
                <div class="ai-guide-pane" id="gp-ai-cara">
                    <div class="ai-guide-grid">
                        <div class="ai-guide-box">
                            <span class="ai-guide-ico"><i class="bi bi-box-seam"></i></span>
                            <h4>Status Stok Bahan</h4>
                            <p>Pantau bahan Kritis, Waspada, dan Aman berdasarkan kategori. Klik kartu bahan untuk cek dampak menu.</p>
                        </div>
                        <div class="ai-guide-box">
                            <span class="ai-guide-ico"><i class="bi bi-diagram-3"></i></span>
                            <h4>Dampak Bahan (DFS)</h4>
                            <p>Telusuri berapa varian menu yang terdampak jika satu bahan habis beserta rasio stok terhadap minimum.</p>
                        </div>
                        <div class="ai-guide-box">
                            <span class="ai-guide-ico"><i class="bi bi-truck"></i></span>
                            <h4>Alokasi Stand (EVO)</h4>
                            <p>Optimalkan pembagian produksi dapur (pcs) ke Stand SP &amp; Batu Aji sesuai tingkat keramaian.</p>
                        </div>
                    </div>
                    <div class="ai-guide-tip">
                        <i class="bi bi-lightbulb-fill"></i>
                        <span><strong>Tips:</strong> Setiap tab memiliki ruang chat Dimsy sendiri—tab <strong>Status Stok Bahan</strong> &amp; <strong>Dampak Bahan (DFS)</strong> langsung siap ditanya, sedangkan <strong>Alokasi Stand (EVO)</strong> terbuka setelah tombol hitung diklik.</span>
                    </div>
                </div>

                <!-- Sub-tab 2: Contoh Cepat -->
                <div class="ai-guide-pane" id="gp-ai-contoh" hidden>
                    <div class="ai-ex-list">
                        <div class="ai-example-card">
                            <div>
                                <h4>Cek daftar bahan baku berstatus Kritis</h4>
                                <div class="ai-ex-path">Status Stok Bahan &rarr; Filter Kritis</div>
                            </div>
                            <button type="button" class="ai-try-btn" onclick="cobaContohInventori('cek_kritis')">Coba &rarr;</button>
                        </div>

                        <div class="ai-example-card">
                            <div>
                                <h4>Telusuri dampak menu dari bahan kritis teratas</h4>
                                <div class="ai-ex-path">Dampak Bahan (DFS) &rarr; Bahan Kritis &rarr; Varian Terdampak</div>
                            </div>
                            <button type="button" class="ai-try-btn" onclick="cobaContohInventori('dampak_kritis')">Coba &rarr;</button>
                        </div>

                        <div class="ai-example-card">
                            <div>
                                <h4>Optimasi alokasi 600 pcs saat kondisi ramai (1,5x)</h4>
                                <div class="ai-ex-path">Alokasi Stand (EVO) &rarr; Kedua Stand &rarr; 600 pcs · 1,5x</div>
                            </div>
                            <button type="button" class="ai-try-btn" onclick="cobaContohInventori('alokasi_ramai')">Coba &rarr;</button>
                        </div>
                    </div>

                    <div class="ai-prompt-sec">
                        <div class="ai-prompt-lbl">Contoh tanya di Chat Agent Inventory (klik untuk salin):</div>
                        <div class="ai-prompt-chips">
                            <button type="button" class="ai-prompt-chip" onclick="salinPromptInventori(this, 'Bahan baku apa saja yang saat ini berstatus Kritis dan harus segera dibeli?')">
                                <i class="bi bi-clipboard"></i><span>Stok: Bahan baku Kritis saat ini</span>
                            </button>
                            <button type="button" class="ai-prompt-chip" onclick="salinPromptInventori(this, 'Kalau Box Packaging Size M habis, varian menu apa saja yang terdampak?')">
                                <i class="bi bi-clipboard"></i><span>Dampak: Jika Box Size M habis</span>
                            </button>
                            <button type="button" class="ai-prompt-chip" onclick="salinPromptInventori(this, 'Kalau besok diperkirakan ramai (1,5x) dengan produksi 600 pcs, bagaimana alokasinya?')">
                                <i class="bi bi-clipboard"></i><span>Alokasi: 600 pcs saat ramai 1,5x</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Sub-tab 3: Aturan -->
                <div class="ai-guide-pane" id="gp-ai-aturan" hidden>
                    <div class="ai-rule-list">
                        <div class="ai-rule-row">
                            <span class="ai-badge ai-bad">Kritis</span>
                            <span>Rasio stok &lt; 1,0x batas minimum; prioritas belanja segera</span>
                        </div>
                        <div class="ai-rule-row">
                            <span class="ai-badge ai-warn">Waspada</span>
                            <span>Rasio stok 1,0x – 1,49x batas minimum; siapkan jadwal restok</span>
                        </div>
                        <div class="ai-rule-row">
                            <span class="ai-badge ai-ok">Aman</span>
                            <span>Rasio stok &ge; 1,5x batas minimum; stok gudang mencukupi</span>
                        </div>
                    </div>

                    <div class="ai-formula-grid">
                        <div class="ai-formula-box">
                            <strong>Penelusuran Dampak (DFS)</strong>
                            Menelusuri graf bahan ke resep &amp; 36 varian menu untuk menghitung persentase katalog terdampak.
                        </div>
                        <div class="ai-formula-box">
                            <strong>Optimasi Alokasi (EVO)</strong>
                            Membagi 50–3.000 pcs (standar 461 pcs) memaksimalkan laba &amp; permintaan sesuai faktor 0,3x–3,0x.
                        </div>
                    </div>
                </div>

            </div>

            <div class="ai-modal-foot">
                <span>Stok gudang &amp; alokasi Stand SP – Batu Aji</span>
                <a href="javascript:void(0)" onclick="fokusKeChatInventori()">Tanya di Chat Agent Inventory &rarr;</a>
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
const fmtRp = (x) => "Rp " + nf0.format(Math.round(Number(x || 0)));
const esc = (s) => String(s ?? "").replace(/[&<>"]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));

function bukaModalDataSistem() { window.location.href = "/data-sistem"; }

function bukaModalPanduanAgent(tab = "cara") {
    pilihTabPanduan(tab);
    $("#aiGuideModal").hidden = false;
    document.body.style.overflow = "hidden";
}

function tutupModalPanduanAgent() {
    $("#aiGuideModal").hidden = true;
    document.body.style.overflow = "";
}

function fokusKeChatInventori() {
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
    document.querySelectorAll(".ai-modal-tab").forEach((b) => {
        b.setAttribute("aria-selected", String(b.dataset.gtab === tab));
    });
    document.querySelectorAll(".ai-guide-pane").forEach((p) => {
        p.hidden = p.id !== "gp-ai-" + tab;
    });
}

function cobaContohInventori(skenario) {
    tutupModalPanduanAgent();

    if (skenario === "cek_kritis") {
        filterStatusStok = "Kritis";
        $("#aiStockSearch").value = "";
        $("#aiKatSelect").value = "";
        goTab("stok");
        renderStatusChips();
        renderStokGrid();
        return;
    }

    if (skenario === "dampak_kritis") {
        const kritisItem = bahanList.find((b) => b.status === "Kritis") || bahanList[0];
        filterStatusImpact = kritisItem && kritisItem.status === "Kritis" ? "Kritis" : "";
        $("#aiImpactSearch").value = "";
        if (kritisItem) selectedBahanId = kritisItem.id_bahan;
        goTab("dampak");
        return;
    }

    if (skenario === "alokasi_ramai") {
        targetStand = "semua";
        document.querySelectorAll("#aiStandPicker .ai-stand-opt").forEach((x) => {
            x.setAttribute("aria-pressed", String(x.dataset.stand === "semua"));
        });
        $("#aiPoolPcs").value = 600;
        $("#aiFaktor").value = "1.5";
        $("#aiTopAlloc").value = "12";
        goTab("alokasi");
        jalankanAlokasi();
    }
}

function salinPromptInventori(btn, teks) {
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
    if (e.key === "Escape" && !$("#aiGuideModal").hidden) tutupModalPanduanAgent();
});

let bahanList = [];
let summaryData = null;
let filterStatusStok = "";
let filterStatusImpact = "";
let selectedBahanId = "";
let targetStand = "semua";
let allocLoaded = false;

function statusBadgeCls(st) {
    if (st === "Kritis") return "ai-bad";
    if (st === "Waspada") return "ai-warn";
    return "ai-ok";
}
function statusBarCls(st) {
    if (st === "Kritis") return "";
    if (st === "Waspada") return "is-warn";
    return "is-ok";
}
function labelTargetStand(st) {
    if (st === "SP") return "Stand SP";
    if (st === "Batu Aji") return "Stand Batu Aji";
    return "Stand SP & Batu Aji";
}

/* ---------- Navigasi 3 Tab ---------- */
function goTab(name) {
    document.querySelectorAll(".ai-screen").forEach((s) => (s.hidden = s.id !== "s-" + name));
    document.querySelectorAll("#aiTabs button").forEach((b) => {
        if (b.dataset.go !== name) b.removeAttribute("aria-current");
        else b.setAttribute("aria-current", "page");
    });
    DimsyAgentChat.switchMode(name);
    if (name === "dampak") {
        renderImpactStatusChips();
        renderImpactList();
        if (selectedBahanId) muatDampakBahan(selectedBahanId);
    }
    window.scrollTo({ top: 0, behavior: "smooth" });
}
$("#aiTabs").onclick = (e) => {
    const b = e.target.closest("[data-go]");
    if (b) goTab(b.dataset.go);
};

/* ---------- Header Ringkasan & Catatan Dimsy ---------- */
function renderHeaderMeta() {
    if (!summaryData) return;
    $("#aiSummaryPill").innerHTML = `
        <span><strong>${summaryData.jumlah_bahan}</strong> bahan</span>
        <span class="ai-sum-sep"></span>
        <span><strong style="color:#b91c1c;">${summaryData.jumlah_kritis}</strong> kritis</span>
        <span class="ai-sum-sep"></span>
        <span><strong style="color:#c2410c;">${summaryData.jumlah_waspada}</strong> waspada</span>
        <span class="ai-sum-sep"></span>
        <span><strong style="color:#047857;">${summaryData.jumlah_aman}</strong> aman</span>
    `;

    const topK = (summaryData.bahan_kritis_teratas || []).join(", ");
    $("#aiDimsyNote").innerHTML =
        `Stok per <strong>${esc(summaryData.tanggal_stok)}</strong>: ` +
        `<strong>${summaryData.jumlah_kritis} kritis</strong> &amp; <strong>${summaryData.jumlah_waspada} waspada</strong>` +
        (topK ? ` &bull; Prioritas restok: <strong>${esc(topK)}</strong>` : " &bull; Semua stok dalam kondisi aman");
}

/* ---------- TAB 1: STATUS STOK BAHAN (CARD GRID 2 KOLOM) ---------- */
function buildKategoriDropdown() {
    const kats = [...new Set(bahanList.map((b) => b.kategori))].sort();
    $("#aiKatSelect").innerHTML = `<option value="">Semua kategori</option>` +
        kats.map((k) => `<option value="${esc(k)}">${esc(k)}</option>`).join("");
}

function renderStatusChips() {
    const statuses = ["", "Kritis", "Waspada", "Aman"];
    $("#aiStatusChips").innerHTML = statuses.map((st) => {
        const cnt = st ? bahanList.filter((b) => b.status === st).length : bahanList.length;
        return `<button type="button" class="ai-chip" data-st="${esc(st)}" aria-pressed="${filterStatusStok === st}">${st || "Semua"} (${cnt})</button>`;
    }).join("");
}

$("#aiStatusChips").onclick = (e) => {
    const c = e.target.closest("[data-st]");
    if (c) {
        filterStatusStok = c.dataset.st;
        renderStatusChips();
        renderStokGrid();
    }
};

function renderStokGrid() {
    const q = ($("#aiStockSearch").value || "").trim().toLowerCase();
    const kat = $("#aiKatSelect").value;

    const list = bahanList.filter((b) => {
        if (filterStatusStok && b.status !== filterStatusStok) return false;
        if (kat && b.kategori !== kat) return false;
        if (q && !(b.bahan.toLowerCase().includes(q) || b.id_bahan.toLowerCase().includes(q) || b.kategori.toLowerCase().includes(q))) return false;
        return true;
    });

    if (!list.length) {
        $("#aiStockGrid").innerHTML = `<div class="ai-card ai-empty" style="grid-column:1/-1;">Tidak ada bahan baku yang cocok dengan filter.</div>`;
        return;
    }

    $("#aiStockGrid").innerHTML = list.map((b) => {
        const pct = b.minimum > 0 ? Math.min(100, Math.round((b.stok / (b.minimum * 2)) * 100)) : 100;
        return `
            <button type="button" class="ai-stock-card" onclick="bukaDampakBahan('${esc(b.id_bahan)}')">
                <div class="ai-stock-top">
                    <span class="ai-stock-name">${esc(b.bahan)}</span>
                    <span class="ai-badge ${statusBadgeCls(b.status)}">${esc(b.status)}</span>
                </div>
                <span class="ai-stock-sub">${esc(b.kategori)} &bull; ${esc(b.id_bahan)}</span>
                <div class="ai-stock-big">${nf0.format(b.stok)} <span>${esc(b.satuan)}</span></div>
                <div class="ai-bar ${statusBarCls(b.status)}"><i style="width:${pct}%"></i></div>
                <div class="ai-stock-foot">
                    <span>Min: <strong>${nf0.format(b.minimum)} ${esc(b.satuan)}</strong></span>
                    <span style="color:#c2410c; font-weight:600;">${b.jumlah_varian_terdampak} varian menu</span>
                </div>
            </button>
        `;
    }).join("");
}

function bukaDampakBahan(bid) {
    selectedBahanId = bid;
    filterStatusImpact = "";
    $("#aiImpactSearch").value = "";
    goTab("dampak");
}

/* ---------- TAB 2: PENELUSURAN DAMPAK BAHAN (DFS) ---------- */
function renderImpactStatusChips() {
    const statuses = ["", "Kritis", "Waspada", "Aman"];
    $("#aiImpactStatusChips").innerHTML = statuses.map((st) => {
        const cnt = st ? bahanList.filter((b) => b.status === st).length : bahanList.length;
        return `<button type="button" class="ai-chip" style="padding:4px 10px; font-size:0.72rem;" data-ist="${esc(st)}" aria-pressed="${filterStatusImpact === st}">${st || "Semua"} (${cnt})</button>`;
    }).join("");
}

$("#aiImpactStatusChips").onclick = (e) => {
    const c = e.target.closest("[data-ist]");
    if (c) {
        filterStatusImpact = c.dataset.ist;
        renderImpactStatusChips();
        renderImpactList();
    }
};

function renderImpactList() {
    const q = ($("#aiImpactSearch").value || "").trim().toLowerCase();
    const list = bahanList.filter((b) => {
        if (filterStatusImpact && b.status !== filterStatusImpact) return false;
        if (q && !(b.bahan.toLowerCase().includes(q) || b.id_bahan.toLowerCase().includes(q))) return false;
        return true;
    });

    if (!list.length) {
        $("#aiImpactList").innerHTML = `<div class="ai-empty">Bahan baku tidak ditemukan.</div>`;
        return;
    }

    if (!list.some((x) => x.id_bahan === selectedBahanId)) {
        selectedBahanId = list[0].id_bahan;
        muatDampakBahan(selectedBahanId);
    }

    $("#aiImpactList").innerHTML = list.map((b) => `
        <button type="button" class="ai-bhn-item ${b.id_bahan === selectedBahanId ? "is-selected" : ""}"
                onclick="pilihImpactBahan('${esc(b.id_bahan)}')">
            <div style="min-width:0;">
                <div class="ai-bhn-item-name">${esc(b.bahan)}</div>
                <div class="ai-bhn-item-sub">${nf0.format(b.stok)} / ${nf0.format(b.minimum)} ${esc(b.satuan)}</div>
            </div>
            <div class="ai-bhn-item-right">
                <span class="ai-badge ${statusBadgeCls(b.status)}">${esc(b.status)}</span>
                <div style="font-size:0.7rem; color:#78716c; margin-top:3px;">${b.jumlah_varian_terdampak} varian</div>
            </div>
        </button>
    `).join("");
}

function pilihImpactBahan(bid) {
    selectedBahanId = bid;
    renderImpactList();
    muatDampakBahan(bid);
}

async function muatDampakBahan(bid) {
    $("#aiImpactDetail").innerHTML = `<div class="ai-card" style="margin-bottom:0;">${dimsyLoading("Menelusuri pohon dampak bahan baku (DFS)…")}</div>`;
    try {
        const res = await fetch("/api/inventori/impact?id_bahan=" + encodeURIComponent(bid));
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Gagal menelusuri dampak bahan.");

        const d = json.data;
        DimsyAgentChat.unlock(
            `Bahan ${d.bahan} (status ${d.status}, stok ${nf0.format(d.stok)}/${nf0.format(d.minimum)} ${d.satuan}): berdampak pada ${d.jumlah_varian_terdampak} dari ${d.dari_total_varian} varian menu (${nf1.format(d.persen_terdampak)}%).`,
            "dampak"
        );

        const menuRows = (d.daftar_menu || []).map((m) => `
            <div class="ai-menu-row">
                <div>
                    <div style="font-size:0.84rem; font-weight:600; color:#1c1917;">${esc(m.nama_produk)}</div>
                    <div style="font-size:0.73rem; color:#78716c;">${esc(m.kategori)}</div>
                </div>
                <div class="ai-var-pills">
                    ${(m.varian || []).map((v) => `<span class="ai-var-pill">${esc(v.label)}</span>`).join("")}
                </div>
            </div>
        `).join("");

        $("#aiImpactDetail").innerHTML = `
            <div class="ai-hero-card">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:8px;">
                    <span class="ai-badge ${statusBadgeCls(d.status)}">Status Stok: ${esc(d.status)}</span>
                    <span class="ai-algo-pill">${esc(d.id_bahan)} &bull; ${esc(d.kategori)}</span>
                </div>

                <div class="ai-hero-grid">
                    <div>
                        <div style="font-size:0.76rem; font-weight:600; color:#c2410c;">Dampak Jika ${esc(d.bahan)} Habis</div>
                        <div class="ai-big-grad">${d.jumlah_varian_terdampak} dari ${d.dari_total_varian} varian</div>
                        <div style="font-size:0.79rem; color:#57534e;">
                            Memengaruhi <strong>${nf1.format(d.persen_terdampak)}%</strong> katalog menu Dapoyumya (${(d.daftar_menu || []).length} kelompok menu)
                        </div>
                    </div>

                    <div class="ai-stat-grid">
                        <div class="ai-stat-box">
                            <small>Stok Aktual</small>
                            <strong>${nf0.format(d.stok)} ${esc(d.satuan)}</strong>
                            <div style="font-size:0.69rem; color:#8c8279; margin-top:2px;">Minimum ${nf0.format(d.minimum)} ${esc(d.satuan)}</div>
                        </div>
                        <div class="ai-stat-box">
                            <small>Rasio vs Minimum</small>
                            <strong style="color:${d.rasio < 1 ? "#b91c1c" : (d.rasio < 1.5 ? "#c2410c" : "#047857")};">${nf1.format(d.rasio)}x</strong>
                            <div style="font-size:0.69rem; color:#8c8279; margin-top:2px;">${d.simpul_dikunjungi_dfs} simpul DFS</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="ai-card" style="margin-bottom:0;">
                <h3 class="ai-card-title">Daftar menu &amp; varian terdampak (${d.jumlah_varian_terdampak} varian)</h3>
                ${menuRows || '<div class="ai-empty">Bahan ini tidak terhubung langsung ke varian menu pada tabel komposisi.</div>'}
            </div>
        `;
    } catch (err) {
        $("#aiImpactDetail").innerHTML = `<div class="ai-card" style="color:#b91c1c; font-size:0.84rem; margin-bottom:0;">${esc(err.message)}</div>`;
    }
}

/* ---------- TAB 3: ALOKASI PRODUK KE STAND (EVOLUTIONARY OPTIMIZATION) ---------- */
$("#aiStandPicker").onclick = (e) => {
    const b = e.target.closest("[data-stand]");
    if (!b) return;
    targetStand = b.dataset.stand;
    document.querySelectorAll("#aiStandPicker .ai-stand-opt").forEach((x) => {
        x.setAttribute("aria-pressed", String(x === b));
    });
    jalankanAlokasi();
};

function ubahPool(delta) {
    const el = $("#aiPoolPcs");
    el.value = Math.min(3000, Math.max(50, (parseInt(el.value, 10) || 461) + delta));
}
function setPool(v) {
    $("#aiPoolPcs").value = v;
    jalankanAlokasi();
}
function ubahFaktor(delta) {
    const el = $("#aiFaktor");
    const next = Math.min(3.0, Math.max(0.3, (parseFloat(el.value) || 1.0) + delta));
    el.value = next.toFixed(1);
}
function setFaktor(v) {
    $("#aiFaktor").value = v.toFixed(1);
    jalankanAlokasi();
}

async function jalankanAlokasi() {
    const pool = parseInt($("#aiPoolPcs").value, 10) || 461;
    const faktor = parseFloat($("#aiFaktor").value) || 1.0;
    const top = parseInt($("#aiTopAlloc").value, 10) || 12;

    $("#aiAllocResult").innerHTML = `<div class="ai-card" style="margin-bottom:0;">${dimsyLoading(`Mengoptimalkan alokasi ${nf0.format(pool)} pcs untuk ${labelTargetStand(targetStand)}…`)}</div>`;

    try {
        const res = await fetch("/api/inventori/allocate", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                pool_pcs: pool,
                faktor_ramai: faktor,
                top: top,
                stand: targetStand,
            })
        });
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Gagal menghitung alokasi stand.");

        allocLoaded = true;
        const d = json.data;
        const stMode = d.stand_target || targetStand;
        const isSingle = stMode === "SP" || stMode === "Batu Aji";
        const totPkt = Math.max(1, d.total_paket);
        const pctSp = Math.round((d.total_paket_SP / totPkt) * 100);
        const pctBa = 100 - pctSp;

        DimsyAgentChat.unlock(
            `Alokasi ${nf0.format(d.produksi_pcs)} pcs (${labelTargetStand(stMode)}, faktor ${nf1.format(d.faktor_ramai)}x): SP ${d.total_paket_SP} paket, Batu Aji ${d.total_paket_BatuAji} paket, estimasi laba ${fmtRp(d.estimasi_laba_per_hari)}, permintaan terlayani ${nf1.format(d.persen_permintaan_terlayani)}%.`,
            "alokasi"
        );

        let statBox2Html = "";
        if (!isSingle) {
            statBox2Html = `
                <div class="ai-stat-box">
                    <small>Porsi Stand SP vs Batu Aji</small>
                    <strong>${pctSp}% / ${pctBa}%</strong>
                    <div style="font-size:0.69rem; color:#8c8279; margin-top:2px;">${d.total_paket_SP} vs ${d.total_paket_BatuAji} paket</div>
                </div>
            `;
        } else {
            const pktAktif = stMode === "SP" ? d.total_paket_SP : d.total_paket_BatuAji;
            const kapAktif = stMode === "SP" ? d.kapasitas_SP : d.kapasitas_BatuAji;
            const pctKap = Math.min(100, Math.round((pktAktif / Math.max(1, kapAktif)) * 100));
            statBox2Html = `
                <div class="ai-stat-box">
                    <small>Kapasitas ${esc(labelTargetStand(stMode))}</small>
                    <strong>${pktAktif} / ${kapAktif} paket</strong>
                    <div class="ai-bar ${stMode === "SP" ? "" : "is-warn"}"><i style="width:${pctKap}%"></i></div>
                </div>
            `;
        }

        let standCardsHtml = "";
        if (!isSingle) {
            standCardsHtml = `
                <div class="ai-stand-grid">
                    <div class="ai-stand-box">
                        <div class="ai-stand-head">
                            <strong style="font-size:0.9rem;">Stand SP</strong>
                            <span class="ai-badge ai-ok">${pctSp}%</span>
                        </div>
                        <div class="ai-stand-val">${nf0.format(d.total_paket_SP)} paket</div>
                        <div class="ai-stand-sub">${nf0.format(d.pcs_SP)} pcs &bull; Kapasitas maks ${d.kapasitas_SP} paket</div>
                        <div class="ai-bar"><i style="width:${Math.min(100, Math.round((d.total_paket_SP / Math.max(1, d.kapasitas_SP)) * 100))}%"></i></div>
                    </div>

                    <div class="ai-stand-box">
                        <div class="ai-stand-head">
                            <strong style="font-size:0.9rem;">Stand Batu Aji</strong>
                            <span class="ai-badge ai-warn">${pctBa}%</span>
                        </div>
                        <div class="ai-stand-val">${nf0.format(d.total_paket_BatuAji)} paket</div>
                        <div class="ai-stand-sub">${nf0.format(d.pcs_BatuAji)} pcs &bull; Kapasitas maks ${d.kapasitas_BatuAji} paket</div>
                        <div class="ai-bar is-warn"><i style="width:${Math.min(100, Math.round((d.total_paket_BatuAji / Math.max(1, d.kapasitas_BatuAji)) * 100))}%"></i></div>
                    </div>
                </div>
            `;
        } else {
            const isSp = stMode === "SP";
            const pktVal = isSp ? d.total_paket_SP : d.total_paket_BatuAji;
            const pcsVal = isSp ? d.pcs_SP : d.pcs_BatuAji;
            const kapVal = isSp ? d.kapasitas_SP : d.kapasitas_BatuAji;
            const pctKap = Math.min(100, Math.round((pktVal / Math.max(1, kapVal)) * 100));
            standCardsHtml = `
                <div class="ai-stand-grid is-single">
                    <div class="ai-stand-box">
                        <div class="ai-stand-head">
                            <strong style="font-size:0.94rem;">Fokus Alokasi: ${esc(labelTargetStand(stMode))}</strong>
                            <span class="ai-badge ${isSp ? "ai-ok" : "ai-warn"}">100% ke ${esc(labelTargetStand(stMode))}</span>
                        </div>
                        <div class="ai-stand-val">${nf0.format(pktVal)} paket <span style="font-size:0.85rem; font-weight:500; color:#78716c;">(${nf0.format(pcsVal)} pcs)</span></div>
                        <div class="ai-stand-sub">Kapasitas maks ${esc(labelTargetStand(stMode))}: ${kapVal} paket (${pctKap}% terisi) &bull; Cabang lainnya tidak dialokasikan</div>
                        <div class="ai-bar ${isSp ? "" : "is-warn"}"><i style="width:${pctKap}%"></i></div>
                    </div>
                </div>
            `;
        }

        let allocHeadHtml = "";
        let allocRowsHtml = "";
        if (!isSingle) {
            allocHeadHtml = `
                <tr>
                    <th style="width:44px;">#</th>
                    <th>Varian Menu</th>
                    <th>Stand SP</th>
                    <th>Stand Batu Aji</th>
                    <th style="text-align:right;">Total</th>
                </tr>
            `;
            allocRowsHtml = (d.rekomendasi || []).map((r, i) => `
                <tr>
                    <td><span class="ai-rank-num">${i + 1}</span></td>
                    <td>
                        <strong>${esc(r.produk)}</strong>
                        <div style="font-size:0.72rem; color:#78716c;">${esc(r.kategori)}</div>
                    </td>
                    <td><strong>${r.SP} paket</strong></td>
                    <td><strong>${r.BatuAji} paket</strong></td>
                    <td style="text-align:right;">${r.total_paket} paket <span style="color:#78716c;">(${nf0.format(r.pcs)} pcs)</span></td>
                </tr>
            `).join("") || '<tr><td colspan="5" class="ai-empty">Belum ada alokasi produk.</td></tr>';
        } else {
            const colKey = stMode === "SP" ? "SP" : "BatuAji";
            allocHeadHtml = `
                <tr>
                    <th style="width:44px;">#</th>
                    <th>Varian Menu</th>
                    <th>Alokasi ${esc(labelTargetStand(stMode))}</th>
                    <th style="text-align:right;">Total Pcs</th>
                </tr>
            `;
            allocRowsHtml = (d.rekomendasi || []).map((r, i) => `
                <tr>
                    <td><span class="ai-rank-num">${i + 1}</span></td>
                    <td>
                        <strong>${esc(r.produk)}</strong>
                        <div style="font-size:0.72rem; color:#78716c;">${esc(r.kategori)}</div>
                    </td>
                    <td><strong>${r[colKey]} paket</strong></td>
                    <td style="text-align:right;"><strong>${nf0.format(r.pcs)} pcs</strong></td>
                </tr>
            `).join("") || '<tr><td colspan="4" class="ai-empty">Belum ada alokasi produk.</td></tr>';
        }

        const stokRows = (d.cek_stok_bahan || []).map((b) => {
            const needBuy = b.status !== "aman";
            return `
                <tr>
                    <td><strong>${esc(b.bahan)}</strong></td>
                    <td>${nf0.format(b.dipakai)} ${esc(b.satuan)}</td>
                    <td><strong>${nf0.format(b.sisa)} ${esc(b.satuan)}</strong></td>
                    <td>${nf0.format(b.minimum)} ${esc(b.satuan)}</td>
                    <td><span class="ai-badge ${needBuy ? "ai-bad" : "ai-ok"}">${needBuy ? "Perlu Belanja" : "Aman"}</span></td>
                </tr>
            `;
        }).join("");

        const listWarn = d.bahan_perlu_dibeli || [];
        const kritisTerpakai = listWarn.filter((x) => x.status === "Kritis");
        const waspadaTerpakai = listWarn.filter((x) => x.status === "Waspada");

        const renderWarnTags = (arr, cls) => arr.map((x) => `
            <button type="button" class="ai-warn-tag ${cls}" onclick="bukaDampakBahan('${esc(x.id_bahan)}')" title="Klik untuk cek menu terdampak">
                <span class="ai-warn-dot"></span>
                <span>${esc(x.bahan)}</span>
            </button>
        `).join("");

        const warnBoxHtml = listWarn.length ? `
            <div class="ai-warn-box">
                <div class="ai-warn-head">
                    <span><i class="bi bi-exclamation-circle-fill"></i>Bahan berstatus Kritis / Waspada yang terpakai</span>
                    <span style="font-size:0.72rem; font-weight:500; color:#78716c;">
                        ${kritisTerpakai.length} kritis &bull; ${waspadaTerpakai.length} waspada (klik bahan untuk cek dampak)
                    </span>
                </div>
                ${kritisTerpakai.length ? `
                    <div class="ai-warn-group">
                        <span class="ai-warn-lbl is-bad">Kritis</span>
                        <div class="ai-warn-tags">${renderWarnTags(kritisTerpakai, "is-bad")}</div>
                    </div>
                ` : ""}
                ${waspadaTerpakai.length ? `
                    <div class="ai-warn-group">
                        <span class="ai-warn-lbl is-warn">Waspada</span>
                        <div class="ai-warn-tags">${renderWarnTags(waspadaTerpakai, "is-warn")}</div>
                    </div>
                ` : ""}
            </div>
        ` : `
            <div class="ai-warn-box" style="display:flex; align-items:center; gap:8px; font-size:0.8rem; color:#047857;">
                <i class="bi bi-check-circle-fill"></i>
                <span>Seluruh bahan baku yang terpakai pada rencana alokasi ini berstatus Aman.</span>
            </div>
        `;

        $("#aiAllocResult").innerHTML = `
            <div class="ai-hero-card">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:8px;">
                    <span class="ai-badge ai-ok">${esc(labelTargetStand(stMode))} &bull; Faktor ${nf1.format(d.faktor_ramai)}x</span>
                    <span class="ai-algo-pill">Terpakai ${nf0.format(d.pcs_dipakai)} / ${nf0.format(d.produksi_pcs)} pcs</span>
                </div>

                <div class="ai-hero-grid">
                    <div>
                        <div style="font-size:0.76rem; font-weight:600; color:#c2410c;">Estimasi Laba Kotor Harian</div>
                        <div class="ai-big-grad">${fmtRp(d.estimasi_laba_per_hari)}</div>
                        <div style="font-size:0.79rem; color:#57534e;">
                            Total <strong>${nf0.format(d.total_paket)} paket</strong> (${d.total_varian_dialokasikan} varian) &bull; Stok per ${esc(d.tanggal_stok)}
                        </div>
                    </div>

                    <div class="ai-stat-grid">
                        <div class="ai-stat-box">
                            <small>Permintaan Terlayani</small>
                            <strong>${nf1.format(d.persen_permintaan_terlayani)}%</strong>
                            <div class="ai-bar is-ok"><i style="width:${Math.min(100, Math.round(d.persen_permintaan_terlayani))}%"></i></div>
                        </div>
                        ${statBox2Html}
                    </div>
                </div>
            </div>

            ${standCardsHtml}

            <div class="ai-card">
                <h3 class="ai-card-title">
                    Rekomendasi alokasi produk ${isSingle ? "khusus " + esc(labelTargetStand(stMode)) : "ke 2 cabang"} (${(d.rekomendasi || []).length} varian)
                </h3>
                <div style="overflow-x:auto;">
                    <table class="ai-tbl">
                        <thead>${allocHeadHtml}</thead>
                        <tbody>${allocRowsHtml}</tbody>
                    </table>
                </div>
            </div>

            <div class="ai-card" style="margin-bottom:0;">
                <h3 class="ai-card-title">Cek kecukupan &amp; sisa stok bahan setelah produksi</h3>
                <div style="overflow-x:auto;">
                    <table class="ai-tbl">
                        <thead>
                            <tr>
                                <th>Bahan Baku</th>
                                <th>Terpakai</th>
                                <th>Sisa Stok</th>
                                <th>Minimum</th>
                                <th>Status Sisa</th>
                            </tr>
                        </thead>
                        <tbody>${stokRows || '<tr><td colspan="5" class="ai-empty">Seluruh bahan baku tersisa aman di atas batas minimum.</td></tr>'}</tbody>
                    </table>
                </div>
                ${warnBoxHtml}
            </div>
        `;
    } catch (err) {
        $("#aiAllocResult").innerHTML = `<div class="ai-card" style="color:#b91c1c; font-size:0.84rem; margin-bottom:0;">${esc(err.message)}</div>`;
    }
}

/* ---------- Inisialisasi 3 Ruang Chat Terpisah Per Fungsi Tab ---------- */
DimsyAgentChat.initModes({
    agentKey: "inventory",
    defaultMode: "stok",
    modes: {
        stok: {
            featureKey: "stok",
            agentName: "Status Stok Bahan",
            subtitle: "Khusus status stok gudang (Kritis/Waspada/Aman) & prioritas restok",
            lockMessage: "Memuat data Status Stok Bahan…",
            placeholder: "Tanyakan status stok gudang atau prioritas restok…",
            welcomeMessage: "Halo Owner! Dimsy sudah baca posisi stok gudang saat ini di sebelah kiri. Mau cek bahan mana yang Kritis atau paling mendesak dibelanjakan?",
            prompts: [
                "Bahan baku apa saja yang saat ini berstatus Kritis dan harus segera dibeli?",
                "Bahan baku apa saja yang berstatus Waspada dan mulai mendekati batas minimum?",
                "Berapa sisa stok Box Packaging Size M dan batas minimumnya?"
            ]
        },
        dampak: {
            featureKey: "dampak",
            agentName: "Dampak Bahan (DFS)",
            subtitle: "Khusus penelusuran menu & varian terdampak jika bahan baku habis",
            lockMessage: "Pilih bahan baku di sebelah kiri untuk membuka chat <strong>Dampak Bahan (DFS)</strong>.",
            placeholder: "Tanyakan dampak jika suatu bahan habis…",
            welcomeMessage: "Halo Owner! Dimsy sudah telusuri daftar menu yang terdampak untuk bahan yang kamu pilih. Mau cek dampak bahan lainnya?",
            prompts: [
                "Kalau Box Packaging Size M habis, varian menu apa saja yang terdampak?",
                "Kalau Kulit Dimsum Premium habis, berapa banyak menu yang tidak bisa dijual?",
                "Kenapa bahan yang sedang aku pilih ini memengaruhi banyak varian menu?"
            ]
        },
        alokasi: {
            featureKey: "alokasi",
            agentName: "Alokasi Stand (EVO)",
            subtitle: "Khusus pembagian produksi ke Stand SP & Batu Aji + cek sisa stok",
            lockMessage: "Atur parameter alokasi di kiri lalu klik <strong>Hitung Optimasi Alokasi</strong> dulu ya untuk membuka chat <strong>Alokasi Stand (EVO)</strong>.",
            placeholder: "Tanyakan hasil alokasi Stand SP & Batu Aji…",
            welcomeMessage: "Halo Owner! Dimsy sudah baca hasil optimasi alokasi stand di sebelah kiri. Mau uji jumlah produksi lain atau cek sisa bahan yang perlu dibeli?",
            prompts: [
                "Bahan baku apa saja yang sisanya turun di bawah minimum dari rencana alokasi ini?",
                "Kalau besok diperkirakan ramai (1,5x) dengan produksi 600 pcs, bagaimana alokasinya?",
                "Kenapa porsi alokasi Stand SP lebih besar dibanding Stand Batu Aji?"
            ]
        }
    }
});

/* ---------- Inisialisasi Data ---------- */
(async () => {
    $("#aiStockGrid").innerHTML = `<div class="ai-card" style="grid-column:1/-1;">${dimsyLoading("Memuat status stok gudang Dapoyumya…")}</div>`;
    try {
        const res = await fetch("/api/inventori/overview");
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Gagal memuat Agent Inventory.");

        summaryData = json.summary || null;
        bahanList = json.bahan || [];
        if (bahanList.length > 0) selectedBahanId = bahanList[0].id_bahan;
        if (summaryData && summaryData.pool_standar) {
            $("#aiPoolPcs").value = summaryData.pool_standar;
        }

        renderHeaderMeta();
        buildKategoriDropdown();
        renderStatusChips();
        renderStokGrid();

        if (summaryData) {
            DimsyAgentChat.unlock(
                `Stok gudang per ${summaryData.tanggal_stok}: ${summaryData.jumlah_bahan} bahan (${summaryData.jumlah_kritis} Kritis, ${summaryData.jumlah_waspada} Waspada, ${summaryData.jumlah_aman} Aman).`,
                "stok"
            );
        }
    } catch (err) {
        $("#aiDimsyNote").innerHTML = `<span style="color:#b91c1c;">${esc(err.message)}</span>`;
        $("#aiSummaryPill").innerHTML = `<span style="color:#b91c1c;">Server AI offline</span>`;
        $("#aiStockGrid").innerHTML = `<div class="ai-card ai-empty" style="grid-column:1/-1; color:#b91c1c;">${esc(err.message)}</div>`;
    }
})();
</script>
<?= $this->endSection() ?>