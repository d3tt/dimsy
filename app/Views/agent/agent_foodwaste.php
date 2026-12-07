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

    .af-wrap {
        width: 100%;
        max-width: 1240px;
        margin: 0 auto;
        padding: 4px 0 42px 0;
    }

    /* Header Halaman */
    .af-top-header { margin-bottom: 16px; }
    .af-back-pill {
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
    .af-back-pill:hover { color: var(--dy-red); border-color: #fdba74; background: #fff7ed; }

    .af-title-line { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .af-page-title {
        font-size: 1.78rem;
        font-weight: 700;
        color: var(--dy-ink);
        letter-spacing: -0.02em;
        margin: 0;
        line-height: 1.2;
    }
    .af-page-title span {
        background: var(--dy-grad-brand);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .af-algo-pill {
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
    .af-guide-trigger {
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
    .af-guide-trigger:hover {
        background: #0f9d76;
        border-color: #0f9d76;
        color: #ffffff;
        transform: translateY(-1px);
    }

    /* 1 Baris Catatan Dimsy Tanpa Kotak */
    .af-dimsy-line {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 6px;
        font-size: 0.83rem;
        color: #57534e;
        line-height: 1.45;
    }
    .af-dimsy-line img {
        width: 22px;
        height: 22px;
        object-fit: contain;
        flex-shrink: 0;
        transform-origin: center bottom;
    }
    .af-dimsy-line:hover img {
        animation: dyTuing 0.85s cubic-bezier(0.28, 0.84, 0.42, 1) infinite;
    }
    .af-dimsy-line strong { color: var(--dy-ink); font-weight: 600; }

    /* Baris Tab Navigasi (Kiri) + Kapsul Ringkasan (Kanan) */
    .af-nav-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 18px;
        flex-wrap: wrap;
    }
    .af-tabs {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        padding: 4px;
        border-radius: 50px;
        flex-wrap: wrap;
    }
    .af-tab-btn {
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
    .af-tab-btn:hover { color: var(--dy-red); background: #fff7ed; }
    .af-tab-btn[aria-current="page"] {
        background: var(--dy-grad-brand);
        color: #ffffff;
        font-weight: 600;
        box-shadow: 0 5px 14px rgba(200, 30, 30, 0.2);
    }

    /* Kapsul Ringkasan */
    .af-summary-pill {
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
    .af-summary-pill strong { color: var(--dy-ink); font-weight: 600; }
    .af-sum-sep { width: 1px; height: 13px; background: #e8ddd0; display: inline-block; }

    /* Workspace 2 Kolom: Konten Agent (Kiri) + Kolom Chat Sticky (Kanan) */
    .af-workspace {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 390px;
        gap: 20px;
        align-items: start;
    }
    .af-main-col { min-width: 0; }
    .af-chat-col {
        position: sticky;
        top: 84px;
        min-width: 0;
    }
    .af-chat-col #dyAgentChatBox { margin-top: 0; }

    .af-screen[hidden] { display: none !important; }

    /* Kartu Dasar & Hero */
    .af-card {
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 20px;
        padding: 18px 22px;
        margin-bottom: 14px;
    }
    .af-hero-card {
        position: relative;
        overflow: hidden;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 20px;
        padding: 20px 22px 18px 22px;
        margin-bottom: 14px;
    }
    .af-hero-card::before {
        content: "";
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3.5px;
        background: var(--dy-grad-brand);
    }

    /* Stack Vertikal di Kolom Kiri */
    .af-two-col { display: flex; flex-direction: column; gap: 14px; }
    .af-card-title { font-size: 0.94rem; font-weight: 600; color: var(--dy-ink); margin: 0 0 10px 0; }

    /* Form Controls */
    .af-label { display: block; font-size: 0.76rem; font-weight: 600; color: #57534e; margin: 13px 0 6px 0; }
    .af-label:first-child { margin-top: 0; }
    .af-select, .af-input {
        width: 100%;
        font-size: 0.85rem;
        padding: 9px 12px;
        border: 1px solid var(--dy-border);
        border-radius: 12px;
        background: #fdfbf8;
        color: var(--dy-ink);
        outline: none;
    }
    .af-select:focus, .af-input:focus { border-color: var(--dy-orange); background: #ffffff; }

    .af-stepper { display: flex; gap: 8px; align-items: stretch; }
    .af-stepper .af-input { text-align: center; font-size: 1.2rem; font-weight: 700; padding: 7px 10px; }
    .af-step-btn {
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
    .af-step-btn:hover { border-color: var(--dy-orange); background: #fff7ed; color: var(--dy-red); }

    .af-chips { display: flex; gap: 6px; flex-wrap: wrap; }
    .af-chip {
        font-size: 0.76rem;
        font-weight: 500;
        padding: 5px 13px;
        border-radius: 50px;
        border: 1px solid var(--dy-border);
        background: #ffffff;
        color: #44403c;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .af-chip:hover { border-color: #fdba74; background: #fffaf5; color: var(--dy-orange); }
    .af-chip[aria-pressed="true"] {
        background: var(--dy-grad-brand);
        border-color: transparent;
        color: #ffffff;
        font-weight: 600;
    }

    .af-seg { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .af-seg .af-chip { text-align: center; border-radius: 12px; padding: 9px 12px; font-size: 0.81rem; }

    .af-btn-grad {
        width: 100%;
        border: none;
        border-radius: 50px;
        padding: 10px 18px;
        background: var(--dy-grad-brand);
        color: #ffffff;
        font-size: 0.82rem;
        font-weight: 600;
        cursor: pointer;
        margin-top: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        transition: opacity 0.16s ease;
    }
    .af-btn-grad:hover { opacity: 0.93; }

    .af-btn-outline {
        width: 100%;
        border: 1px dashed #fdba74;
        border-radius: 12px;
        padding: 9px 14px;
        background: #fffaf5;
        color: #c2410c;
        font-size: 0.79rem;
        font-weight: 600;
        cursor: pointer;
        margin-top: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: all 0.15s ease;
    }
    .af-btn-outline:hover { background: #fff1e6; border-color: var(--dy-orange); }

    .af-hint { font-size: 0.75rem; color: var(--dy-muted); margin: 6px 0 0 0; line-height: 1.45; }

    /* Keranjang Multi-Bahan */
    .af-bag-list { margin-top: 12px; border-top: 1px solid var(--dy-line); padding-top: 10px; }
    .af-bag-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 7px 0;
        border-bottom: 1px solid var(--dy-line);
        font-size: 0.79rem;
    }
    .af-bag-item:last-child { border-bottom: none; }
    .af-bag-del {
        border: none;
        background: #fef2f2;
        color: var(--dy-red);
        width: 24px;
        height: 24px;
        border-radius: 50%;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    /* Badge & Status Fuzzy */
    .af-badge {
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
    .af-ok { background: #ecfdf5; color: #047857; }
    .af-warn { background: #fff7ed; color: #c2410c; }
    .af-bad { background: #fef2f2; color: #b91c1c; }

    /* Hero Hasil Kerugian */
    .af-loss-grid { display: grid; grid-template-columns: 1.2fr 1fr; gap: 16px; align-items: center; }
    .af-loss-big {
        font-size: 1.95rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        line-height: 1.1;
        background: var(--dy-grad-brand);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin: 4px 0 6px 0;
    }
    .af-stat-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .af-stat-box { background: #fcfaf8; border: 1px solid var(--dy-line); border-radius: 14px; padding: 12px 14px; }
    .af-stat-box small { display: block; font-size: 0.7rem; color: var(--dy-muted); margin-bottom: 3px; }
    .af-stat-box strong { font-size: 0.95rem; color: var(--dy-ink); }

    /* Bar Skor Fuzzy */
    .af-bar { height: 8px; border-radius: 50px; background: #f8f1e8; overflow: hidden; margin-top: 6px; }
    .af-bar i { display: block; height: 100%; border-radius: 50px; background: var(--dy-grad-brand); }
    .af-bar.is-ok i { background: #10b981; }
    .af-bar.is-warn i { background: linear-gradient(90deg, #f59e0b 0%, #fbbf24 100%); }

    /* Daftar Baris & Tabel */
    .af-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 9px 0; border-bottom: 1px solid var(--dy-line); font-size: 0.82rem; }
    .af-row:last-child { border-bottom: none; padding-bottom: 2px; }

    .af-tbl { width: 100%; border-collapse: collapse; font-size: 0.8rem; }
    .af-tbl th {
        text-align: left;
        font-size: 0.71rem;
        font-weight: 600;
        color: #8c8279;
        padding: 8px 10px;
        border-bottom: 1px solid var(--dy-border);
        white-space: nowrap;
    }
    .af-tbl td { padding: 10px; border-bottom: 1px solid var(--dy-line); color: #292524; vertical-align: middle; }
    .af-tbl tbody tr:last-child td { border-bottom: none; }
    .af-tbl tbody tr:hover { background: #fffaf5; }

    /* Daftar 5 Rekomendasi */
    .af-rec-list { display: flex; flex-direction: column; gap: 10px; }
    .af-rec-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 12px 14px;
        background: #fcfaf8;
        border: 1px solid var(--dy-line);
        border-radius: 14px;
    }
    .af-rec-num {
        width: 28px;
        height: 28px;
        border-radius: 9px;
        background: #fff3eb;
        color: var(--dy-red);
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.76rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-top: 1px;
    }
    .af-rec-title { font-size: 0.85rem; font-weight: 600; color: var(--dy-ink); margin-bottom: 2px; }
    .af-rec-desc { font-size: 0.8rem; color: #57534e; line-height: 1.5; margin: 0; }

    /* Search & Baris Filter Risiko */
    .af-bar-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px; flex-wrap: wrap; }
    .af-search-box { position: relative; display: flex; align-items: center; width: 225px; }
    .af-search-ico { position: absolute; left: 13px; color: var(--dy-orange); font-size: 0.85rem; pointer-events: none; }
    .af-search-input {
        width: 100%;
        font-size: 0.8rem;
        padding: 8px 14px 8px 36px;
        border: 1px solid var(--dy-border);
        border-radius: 50px;
        background: #ffffff;
        color: var(--dy-ink);
        outline: none;
    }
    .af-search-input:focus { border-color: var(--dy-orange); }

    .af-action-link {
        border: none;
        background: #fff3eb;
        color: #c2410c;
        font-size: 0.73rem;
        font-weight: 600;
        padding: 5px 11px;
        border-radius: 50px;
        cursor: pointer;
        white-space: nowrap;
    }
    .af-action-link:hover { background: #ffedd5; color: var(--dy-red); }

    .af-note-line {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        background: #fcfaf8;
        border: 1px solid var(--dy-line);
        border-radius: 12px;
        padding: 10px 13px;
        margin-top: 12px;
        font-size: 0.79rem;
        color: #44403c;
        line-height: 1.5;
    }
    .af-note-line i { color: var(--dy-orange); margin-top: 2px; }

    .af-empty { text-align: center; color: var(--dy-muted); padding: 28px 16px; font-size: 0.83rem; }

    /* Modal Panduan Minimalis */
    .af-modal-backdrop {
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
    .af-modal-backdrop[hidden] { display: none !important; }
    .af-modal {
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
    .af-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 22px 12px;
    }
    .af-modal-title { font-size: 1.04rem; font-weight: 700; color: var(--dy-ink); margin: 0 0 2px; }
    .af-modal-sub { font-size: 0.76rem; color: var(--dy-muted); margin: 0; }
    .af-modal-close {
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
    .af-modal-close:hover { background: #fff7ed; color: var(--dy-red); border-color: #fdba74; }

    .af-modal-tabs {
        display: inline-flex;
        gap: 4px;
        margin: 0 22px 4px;
        padding: 3px;
        background: #faf6f1;
        border: 1px solid var(--dy-line);
        border-radius: 50px;
        width: fit-content;
    }
    .af-modal-tab {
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
    .af-modal-tab:hover { color: var(--dy-orange); }
    .af-modal-tab[aria-selected="true"] {
        background: var(--dy-grad-brand);
        color: #ffffff;
        box-shadow: 0 3px 10px rgba(200, 30, 30, 0.16);
    }

    .af-modal-body {
        padding: 14px 22px 18px;
        overflow-y: auto;
        flex: 1;
    }
    .af-guide-pane[hidden] { display: none !important; }

    /* Sub-tab 1: 3 Kartu Fitur Ringkas */
    .af-guide-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
    .af-guide-box {
        background: #fcfaf8;
        border: 1px solid var(--dy-line);
        border-radius: 15px;
        padding: 14px;
    }
    .af-guide-ico {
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
    .af-guide-box h4 { font-size: 0.83rem; font-weight: 700; color: var(--dy-ink); margin: 0 0 4px; }
    .af-guide-box p { font-size: 0.74rem; color: #57534e; line-height: 1.48; margin: 0; }

    .af-guide-tip {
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
    .af-ex-list { display: grid; gap: 8px; }
    .af-example-card {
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
    .af-example-card:hover { border-color: #fed7aa; }
    .af-example-card h4 { font-size: 0.81rem; font-weight: 600; color: var(--dy-ink); margin: 0 0 2px; }
    .af-ex-path { font-size: 0.72rem; color: var(--dy-muted); }
    .af-try-btn {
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
    .af-try-btn:hover { background: var(--dy-grad-brand); border-color: transparent; color: #ffffff; }

    .af-prompt-sec {
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid var(--dy-line);
    }
    .af-prompt-lbl {
        font-size: 0.73rem;
        font-weight: 600;
        color: var(--dy-muted);
        margin-bottom: 8px;
    }
    .af-prompt-chips { display: flex; flex-wrap: wrap; gap: 7px; }
    .af-prompt-chip {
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
    .af-prompt-chip i { color: #ea580c; font-size: 0.72rem; }
    .af-prompt-chip:hover { border-color: #fdba74; background: #fff7ed; color: #c2410c; }
    .af-prompt-chip.is-copied { border-color: #86dfc1; background: #e6f7f1; color: #047857; }
    .af-prompt-chip.is-copied i { color: #047857; }

    /* Sub-tab 3: Daftar Aturan Ringkas */
    .af-rule-list { display: grid; gap: 6px; margin-bottom: 12px; }
    .af-rule-row {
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
    .af-formula-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; }
    .af-formula-box {
        background: #fffaf5;
        border: 1px solid #f5e2cf;
        border-radius: 12px;
        padding: 10px 12px;
        font-size: 0.73rem;
        color: #57534e;
        line-height: 1.45;
    }
    .af-formula-box strong { display: block; color: var(--dy-ink); font-size: 0.75rem; margin-bottom: 2px; }

    .af-modal-foot {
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
    .af-modal-foot a { color: #c2410c; font-weight: 600; text-decoration: none; }
    .af-modal-foot a:hover { text-decoration: underline; }

    @media (max-width: 1080px) {
        .af-workspace { grid-template-columns: 1fr; }
        .af-chat-col { position: static; }
        .af-loss-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 680px) {
        .af-guide-grid, .af-formula-grid { grid-template-columns: 1fr; }
        .af-example-card, .af-rule-row { flex-direction: column; align-items: flex-start; }
    }
    @media (max-width: 640px) {
        .af-stat-grid { grid-template-columns: 1fr; }
        .af-search-box { width: 100%; }
    }
</style>

<div class="af-wrap">

    <!-- Header Halaman -->
    <div class="af-top-header">
        <a href="/chat" class="af-back-pill">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke beranda</span>
        </a>
        <div class="af-title-line">
            <h1 class="af-page-title">Agent <span>Food Waste</span></h1>
            <span class="af-algo-pill">Fuzzy Logic</span>
            <button type="button" class="af-guide-trigger" onclick="bukaModalPanduanAgent()">
                <i class="bi bi-book"></i>
                <span>Panduan &amp; Contoh</span>
            </button>
        </div>
        <div class="af-dimsy-line">
            <img src="/img/dimsy_mascot.png" alt="Dimsy">
            <span id="afDimsyNote">Menganalisis tingkat risiko bahan baku dan produk Dapoyumya…</span>
        </div>
    </div>

    <!-- Baris Tab Navigasi (Kiri) + Kapsul Ringkasan (Kanan) -->
    <div class="af-nav-bar">
        <nav class="af-tabs" id="afTabs" aria-label="Menu Agent Food Waste">
            <button type="button" class="af-tab-btn" data-go="bahan" aria-current="page">
                <i class="bi bi-basket"></i>
                <span>Bahan Terbuang</span>
            </button>
            <button type="button" class="af-tab-btn" data-go="produk">
                <i class="bi bi-box-seam"></i>
                <span>Produk Terbuang</span>
            </button>
            <button type="button" class="af-tab-btn" data-go="rekomendasi">
                <i class="bi bi-shield-check"></i>
                <span>Rekomendasi &amp; Risiko</span>
            </button>
        </nav>

        <div id="afSummaryPill" class="af-summary-pill">
            Memuat ringkasan…
        </div>
    </div>

    <!-- WORKSPACE 2 KOLOM: KONTEN AGENT (KIRI) + KOLOM CHAT DIMSY PER TAB (KANAN) -->
    <div class="af-workspace">
        <div class="af-main-col">

            <!-- TAB 1: INGREDIENT WASTE CHECK -->
            <section class="af-screen" id="s-bahan">
                <div class="af-two-col">
                    <div class="af-card" style="margin-bottom:0;">
                        <h2 class="af-card-title" style="margin-bottom:12px;">Hitung kerugian bahan baku</h2>

                        <label class="af-label" for="afBahanSelect">Pilih bahan baku</label>
                        <select id="afBahanSelect" class="af-select" onchange="onGantiBahan(false)"></select>
                        <p class="af-hint" id="afBahanInfo"></p>

                        <label class="af-label" for="afBahanUnit">Satuan</label>
                        <select id="afBahanUnit" class="af-select" onchange="onGantiSatuanBahan()"></select>

                        <label class="af-label" for="afBahanQty">Jumlah terbuang</label>
                        <div class="af-stepper">
                            <button type="button" class="af-step-btn" onclick="ubahQtyBahan(-1)">&minus;</button>
                            <input id="afBahanQty" class="af-input" type="number" min="0.1" step="any" value="500" oninput="jadwalkanCekBahan()">
                            <button type="button" class="af-step-btn" onclick="ubahQtyBahan(1)">+</button>
                        </div>
                        <div class="af-chips" id="afQuickBahan" style="margin-top:9px;"></div>

                        <button type="button" class="af-btn-grad" onclick="jalankanCekBahan(true)">
                            <i class="bi bi-calculator"></i>
                            <span>Hitung Kerugian Bahan</span>
                        </button>

                        <button type="button" class="af-btn-outline" onclick="tambahKeDaftarBahan()">
                            <i class="bi bi-plus-circle"></i>
                            <span>Tambah ke daftar gabungan (multi-bahan)</span>
                        </button>

                        <div id="afBagWrap" class="af-bag-list" hidden>
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                                <span style="font-size:0.75rem; font-weight:600; color:#57534e;">Daftar bahan terbuang (<span id="afBagCount">0</span>)</span>
                                <button type="button" style="border:none; background:none; color:#c81e1e; font-size:0.73rem; font-weight:600; cursor:pointer;" onclick="kosongkanDaftarBahan()">Reset</button>
                            </div>
                            <div id="afBagList"></div>
                        </div>
                    </div>

                    <div id="afBahanResult">
                        <div class="af-card af-empty" style="margin-bottom:0;">Pilih bahan baku dan atur jumlah terbuang di atas, lalu klik <strong>Hitung Kerugian Bahan</strong>.</div>
                    </div>
                </div>
            </section>

            <!-- TAB 2: PRODUCT WASTE CHECK -->
            <section class="af-screen" id="s-produk" hidden>
                <div class="af-two-col">
                    <div class="af-card" style="margin-bottom:0;">
                        <h2 class="af-card-title" style="margin-bottom:12px;">Hitung kerugian produk jadi</h2>

                        <label class="af-label" for="afProdMenu">Menu</label>
                        <select id="afProdMenu" class="af-select" onchange="onGantiProdMenu()"></select>

                        <label class="af-label" for="afProdVarian">Varian ukuran / paket</label>
                        <select id="afProdVarian" class="af-select" onchange="onGantiProdVarian()"></select>
                        <p class="af-hint" id="afProdInfo"></p>

                        <label class="af-label">Satuan terbuang</label>
                        <div class="af-seg" id="afProdUnitSeg">
                            <button type="button" class="af-chip" data-u="paket" aria-pressed="true">Paket</button>
                            <button type="button" class="af-chip" data-u="pcs" aria-pressed="false">Pcs</button>
                        </div>

                        <label class="af-label" for="afProdQty">Jumlah terbuang</label>
                        <div class="af-stepper">
                            <button type="button" class="af-step-btn" onclick="ubahQtyProd(-1)">&minus;</button>
                            <input id="afProdQty" class="af-input" type="number" min="1" max="500" value="5" oninput="jadwalkanCekProduk()">
                            <button type="button" class="af-step-btn" onclick="ubahQtyProd(1)">+</button>
                        </div>
                        <div class="af-chips" id="afQuickProd" style="margin-top:9px;"></div>

                        <button type="button" class="af-btn-grad" onclick="jalankanCekProduk(true)">
                            <i class="bi bi-calculator"></i>
                            <span>Hitung Kerugian Produk</span>
                        </button>
                    </div>

                    <div id="afProdResult">
                        <div class="af-card af-empty" style="margin-bottom:0;">Pilih menu dan jumlah terbuang di atas, lalu klik <strong>Hitung Kerugian Produk</strong>.</div>
                    </div>
                </div>
            </section>

            <!-- TAB 3: WASTE REDUCTION RECOMMENDATION & RISK RANKING -->
            <section class="af-screen" id="s-rekomendasi" hidden>
                <div class="af-card">
                    <div class="af-bar-row" style="margin-bottom:14px;">
                        <div class="af-chips" id="afRecModeChips">
                            <button type="button" class="af-chip" data-m="umum" aria-pressed="true">Seluruh Usaha</button>
                            <button type="button" class="af-chip" data-m="bahan" aria-pressed="false">Fokus Bahan Tertentu</button>
                            <button type="button" class="af-chip" data-m="produk" aria-pressed="false">Fokus Menu Tertentu</button>
                        </div>
                        <select id="afRecFocusSelect" class="af-select" style="width:auto; min-width:250px; padding:7px 12px; font-size:0.8rem;" hidden onchange="muatRekomendasi()"></select>
                    </div>

                    <h3 class="af-card-title" id="afRecTitle">Rekomendasi pengurangan food waste — Seluruh Usaha Dapoyumya</h3>
                    <div class="af-rec-list" id="afRecList"></div>
                </div>

                <div class="af-card" style="margin-bottom:0;">
                    <div class="af-bar-row">
                        <div class="af-chips" id="afRiskTabChips">
                            <button type="button" class="af-chip" data-r="bahan" aria-pressed="true">Risiko Bahan Baku</button>
                            <button type="button" class="af-chip" data-r="produk" aria-pressed="false">Risiko Varian Menu</button>
                        </div>
                        <div class="af-search-box">
                            <i class="bi bi-search af-search-ico"></i>
                            <input type="text" id="afRiskSearch" class="af-search-input"
                                   placeholder="Cari bahan atau menu..." oninput="renderRiskTable()">
                        </div>
                    </div>

                    <div style="overflow-x:auto;">
                        <table class="af-tbl">
                            <thead id="afRiskHead"></thead>
                            <tbody id="afRiskBody"></tbody>
                        </table>
                    </div>
                </div>
            </section>

        </div>

        <!-- KOLOM KANAN: CHAT DIMSY TERPISAH PER FUNGSI TAB -->
        <aside class="af-chat-col">
            <?= $this->include('layout/agent_chat_box') ?>
        </aside>
    </div>

    <!-- MODAL PANDUAN MINIMALIS: AGENT FOOD WASTE -->
    <div id="afGuideModal" class="af-modal-backdrop" hidden onclick="if(event.target===this) tutupModalPanduanAgent()">
        <div class="af-modal" role="dialog" aria-modal="true" aria-labelledby="afGuideTitle">
            <div class="af-modal-head">
                <div>
                    <h2 id="afGuideTitle" class="af-modal-title">Panduan Agent Food Waste</h2>
                    <p class="af-modal-sub">Ringkasan hitung rugi bahan, produk jadi, dan skor risiko Fuzzy Logic.</p>
                </div>
                <button type="button" class="af-modal-close" onclick="tutupModalPanduanAgent()" aria-label="Tutup panduan">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="af-modal-tabs" role="tablist">
                <button type="button" class="af-modal-tab" data-gtab="cara" aria-selected="true" onclick="pilihTabPanduan('cara')">Fitur</button>
                <button type="button" class="af-modal-tab" data-gtab="contoh" aria-selected="false" onclick="pilihTabPanduan('contoh')">Contoh Cepat</button>
                <button type="button" class="af-modal-tab" data-gtab="aturan" aria-selected="false" onclick="pilihTabPanduan('aturan')">Aturan</button>
            </div>

            <div class="af-modal-body">

                <!-- Sub-tab 1: Fitur -->
                <div class="af-guide-pane" id="gp-af-cara">
                    <div class="af-guide-grid">
                        <div class="af-guide-box">
                            <span class="af-guide-ico"><i class="bi bi-basket"></i></span>
                            <h4>Bahan Terbuang</h4>
                            <p>Hitung estimasi rugi 1 bahan atau gabungan multi-bahan berdasarkan harga acuan dan skor Fuzzy Sugeno.</p>
                        </div>
                        <div class="af-guide-box">
                            <span class="af-guide-ico"><i class="bi bi-box-seam"></i></span>
                            <h4>Produk Terbuang</h4>
                            <p>Cek kerugian biaya produksi (HPP) beserta nilai jual yang ikut hilang saat paket atau pcs menu terbuang.</p>
                        </div>
                        <div class="af-guide-box">
                            <span class="af-guide-ico"><i class="bi bi-shield-check"></i></span>
                            <h4>Rekomendasi &amp; Risiko</h4>
                            <p>Lihat langkah pencegahan waste (usaha, bahan, atau menu) serta peringkat risiko bahan baku &amp; varian.</p>
                        </div>
                    </div>
                    <div class="af-guide-tip">
                        <i class="bi bi-lightbulb-fill"></i>
                        <span><strong>Tips:</strong> Setiap tab memiliki ruang chat Dimsy sendiri—tab <strong>Bahan Terbuang</strong> &amp; <strong>Produk Terbuang</strong> terbuka setelah kamu hitung kerugian, sedangkan <strong>Rekomendasi &amp; Risiko</strong> langsung siap ditanya.</span>
                    </div>
                </div>

                <!-- Sub-tab 2: Contoh Cepat -->
                <div class="af-guide-pane" id="gp-af-contoh" hidden>
                    <div class="af-ex-list">
                        <div class="af-example-card">
                            <div>
                                <h4>Hitung kerugian 500 gram Daging Paha Giling</h4>
                                <div class="af-ex-path">Bahan Terbuang &rarr; Daging Paha Giling &rarr; 500 gram</div>
                            </div>
                            <button type="button" class="af-try-btn" onclick="cobaContohFoodWaste('bahan_500g')">Coba &rarr;</button>
                        </div>

                        <div class="af-example-card">
                            <div>
                                <h4>Cek kerugian 5 paket Dimsum Mentai Original</h4>
                                <div class="af-ex-path">Produk Terbuang &rarr; Mentai Original (4 pcs) &rarr; 5 paket</div>
                            </div>
                            <button type="button" class="af-try-btn" onclick="cobaContohFoodWaste('produk_5pkt')">Coba &rarr;</button>
                        </div>

                        <div class="af-example-card">
                            <div>
                                <h4>Lihat peringkat risiko food waste per varian menu</h4>
                                <div class="af-ex-path">Rekomendasi &amp; Risiko &rarr; Risiko Varian Menu</div>
                            </div>
                            <button type="button" class="af-try-btn" onclick="cobaContohFoodWaste('risiko_produk')">Coba &rarr;</button>
                        </div>
                    </div>

                    <div class="af-prompt-sec">
                        <div class="af-prompt-lbl">Contoh tanya di Chat Agent Food Waste (klik untuk salin):</div>
                        <div class="af-prompt-chips">
                            <button type="button" class="af-prompt-chip" onclick="salinPromptFoodWaste(this, 'Jika 500 gram daging ayam terbuang, berapa estimasi kerugiannya?')">
                                <i class="bi bi-clipboard"></i><span>Bahan: Rugi 500 g daging ayam</span>
                            </button>
                            <button type="button" class="af-prompt-chip" onclick="salinPromptFoodWaste(this, 'Jika 5 paket Dimsum Mentai Original isi 4 pcs terbuang, berapa kerugian HPP-nya?')">
                                <i class="bi bi-clipboard"></i><span>Produk: Rugi 5 paket Mentai Original</span>
                            </button>
                            <button type="button" class="af-prompt-chip" onclick="salinPromptFoodWaste(this, 'Bagaimana strategi utama mengurangi risiko food waste di Dapoyumya?')">
                                <i class="bi bi-clipboard"></i><span>Rekomendasi: Strategi tekan food waste</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Sub-tab 3: Aturan -->
                <div class="af-guide-pane" id="gp-af-aturan" hidden>
                    <div class="af-rule-list">
                        <div class="af-rule-row">
                            <span class="af-badge af-ok">Kecil / Rendah</span>
                            <span>Kerugian atau skor risiko ringan; cukup pantau berkala</span>
                        </div>
                        <div class="af-rule-row">
                            <span class="af-badge af-warn">Sedang</span>
                            <span>Dampak cukup terasa ke HPP; perketat takaran &amp; penyimpanan</span>
                        </div>
                        <div class="af-rule-row">
                            <span class="af-badge af-bad">Besar / Tinggi</span>
                            <span>Kerugian signifikan atau bahan sensitif biaya; prioritas pencegahan</span>
                        </div>
                    </div>

                    <div class="af-formula-grid">
                        <div class="af-formula-box">
                            <strong>Skor Fuzzy Sugeno (0–100)</strong>
                            Menilai tingkat kerugian terhadap median HPP paket serta bobot risiko bahan &amp; menu.
                        </div>
                        <div class="af-formula-box">
                            <strong>HPP vs Nilai Jual Hilang</strong>
                            Kerugian produksi dihitung dari HPP aktual; nilai jual hilang menunjukkan potensi omzet terlewat.
                        </div>
                    </div>
                </div>

            </div>

            <div class="af-modal-foot">
                <span>Acuan harga bahan &amp; HPP aktual Dapoyumya</span>
                <a href="javascript:void(0)" onclick="fokusKeChatFoodWaste()">Tanya di Chat Agent Food Waste &rarr;</a>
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
    $("#afGuideModal").hidden = false;
    document.body.style.overflow = "hidden";
}

function tutupModalPanduanAgent() {
    $("#afGuideModal").hidden = true;
    document.body.style.overflow = "";
}

function fokusKeChatFoodWaste() {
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
    document.querySelectorAll(".af-modal-tab").forEach((b) => {
        b.setAttribute("aria-selected", String(b.dataset.gtab === tab));
    });
    document.querySelectorAll(".af-guide-pane").forEach((p) => {
        p.hidden = p.id !== "gp-af-" + tab;
    });
}

function cobaContohFoodWaste(skenario) {
    tutupModalPanduanAgent();

    if (skenario === "bahan_500g") {
        bahanBag = [];
        renderBagBahan();
        const target = bahanList.find((b) => b.nama_bahan.toLowerCase().includes("daging paha giling")) || bahanList[0];
        if (target) $("#afBahanSelect").value = target.id_bahan;
        onGantiBahan(true);
        if ([...$("#afBahanUnit").options].some((o) => o.value === "gram")) {
            $("#afBahanUnit").value = "gram";
            $("#afBahanQty").value = 500;
            renderQuickBahan();
        }
        goTab("bahan");
        jalankanCekBahan(true);
        return;
    }

    if (skenario === "produk_5pkt") {
        const target = produkList.find((p) => p.nama_produk.toLowerCase().includes("mentai original") && p.isi === 4) || produkList[0];
        if (target) {
            $("#afProdMenu").value = prodGroupKey(target);
            buildProdVarian(target.id_produk);
        }
        prodUnit = "paket";
        document.querySelectorAll("#afProdUnitSeg .af-chip").forEach((x) => {
            x.setAttribute("aria-pressed", String(x.dataset.u === "paket"));
        });
        renderQuickProd();
        $("#afProdQty").value = 5;
        goTab("produk");
        jalankanCekProduk(true);
        return;
    }

    if (skenario === "risiko_produk") {
        riskView = "produk";
        document.querySelectorAll("#afRiskTabChips .af-chip").forEach((x) => {
            x.setAttribute("aria-pressed", String(x.dataset.r === "produk"));
        });
        $("#afRiskSearch").value = "";
        goTab("rekomendasi");
    }
}

function salinPromptFoodWaste(btn, teks) {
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
    if (e.key === "Escape" && !$("#afGuideModal").hidden) tutupModalPanduanAgent();
});

let bahanList = [];
let produkList = [];
let summaryData = null;
let prodGroups = new Map();

let bahanBag = [];
let prodUnit = "paket";
let recMode = "umum";
let riskView = "bahan";
let bahanTimer = null;
let prodTimer = null;

function sevBadgeClass(lbl) {
    if (lbl === "Kecil" || lbl === "Rendah") return "af-ok";
    if (lbl === "Sedang") return "af-warn";
    return "af-bad";
}
function sevBarClass(lbl) {
    if (lbl === "Kecil" || lbl === "Rendah") return "is-ok";
    if (lbl === "Sedang") return "is-warn";
    return "";
}

/* ---------- Navigasi 3 Tab ---------- */
function goTab(name) {
    document.querySelectorAll(".af-screen").forEach((s) => (s.hidden = s.id !== "s-" + name));
    document.querySelectorAll("#afTabs button").forEach((b) => {
        if (b.dataset.go !== name) b.removeAttribute("aria-current");
        else b.setAttribute("aria-current", "page");
    });
    DimsyAgentChat.switchMode(name);
    if (name === "rekomendasi") renderRiskTable();
    window.scrollTo({ top: 0, behavior: "smooth" });
}
$("#afTabs").onclick = (e) => {
    const b = e.target.closest("[data-go]");
    if (b) goTab(b.dataset.go);
};

/* ---------- Header Ringkasan & Catatan Dimsy ---------- */
function renderHeaderMeta() {
    if (!summaryData) return;
    $("#afSummaryPill").innerHTML = `
        <span><strong>${summaryData.total_bahan}</strong> bahan</span>
        <span class="af-sum-sep"></span>
        <span><strong>${summaryData.total_produk}</strong> menu</span>
        <span class="af-sum-sep"></span>
        <span>Risiko tinggi: <strong style="color:#c81e1e;">${summaryData.bahan_risiko_tinggi} bahan</strong></span>
    `;
    $("#afDimsyNote").innerHTML =
        `Bahan paling sensitif: <strong>${esc(summaryData.top_bahan)}</strong> (${nf1.format(summaryData.top_bahan_share)}% biaya bahan) ` +
        `&bull; Menu berisiko tertinggi: <strong>${esc(summaryData.top_produk)}</strong> (${fmtRp(summaryData.top_produk_hpp)}/paket)`;
}

/* ---------- TAB 1: INGREDIENT WASTE CHECK ---------- */
function buildBahanForm() {
    $("#afBahanSelect").innerHTML = bahanList.map((b) =>
        `<option value="${esc(b.id_bahan)}">${esc(b.nama_bahan)} (${fmtRp(b.harga_display)}/${esc(b.satuan_display)})</option>`
    ).join("");

    const def = bahanList.find((b) => b.nama_bahan.toLowerCase().includes("daging paha giling")) || bahanList[0];
    if (def) $("#afBahanSelect").value = def.id_bahan;
    onGantiBahan(true);
}

function getSelectedBahan() {
    const id = $("#afBahanSelect").value;
    return bahanList.find((b) => b.id_bahan === id) || null;
}

function onGantiBahan(isInit = false) {
    const b = getSelectedBahan();
    if (!b) return;
    $("#afBahanUnit").innerHTML = (b.satuan_opsi || [b.unit_pakai])
        .map((u) => `<option value="${esc(u)}">${esc(u)}</option>`).join("");
    $("#afBahanInfo").textContent = `Harga acuan: ${fmtRp(b.harga_display)}/${b.satuan_display} • Risiko food waste: ${b.risk_label} (${Math.round(b.risk_score)}/100)`;

    const u = $("#afBahanUnit").value;
    if (!isInit) {
        $("#afBahanQty").value = u === "gram" || u === "ml" ? 500 : (u === "kg" || u === "liter" ? 1 : 5);
    } else {
        $("#afBahanQty").value = u === "gram" ? 500 : 1;
    }
    renderQuickBahan();
    if (!isInit) {
        jalankanCekBahan(true);
    }
}

function onGantiSatuanBahan() {
    const u = $("#afBahanUnit").value;
    $("#afBahanQty").value = (u === "gram" || u === "ml") ? 500 : (u === "kg" || u === "liter" ? 0.5 : 5);
    renderQuickBahan();
    jalankanCekBahan(true);
}

function renderQuickBahan() {
    const u = $("#afBahanUnit").value;
    const vals = (u === "gram" || u === "ml") ? [100, 250, 500, 1000]
        : (u === "kg" || u === "liter") ? [0.25, 0.5, 1, 2]
        : [1, 5, 10, 20];
    $("#afQuickBahan").innerHTML = vals
        .map((v) => `<button type="button" class="af-chip" onclick="setQtyBahan(${v})">${v} ${esc(u)}</button>`)
        .join("");
}

function ubahQtyBahan(delta) {
    const u = $("#afBahanUnit").value;
    const step = (u === "gram" || u === "ml") ? 50 : ((u === "kg" || u === "liter") ? 0.25 : 1);
    const el = $("#afBahanQty");
    const next = Math.max(step, (parseFloat(el.value) || step) + delta * step);
    el.value = Number(next.toFixed(2));
    jadwalkanCekBahan();
}

function setQtyBahan(v) {
    $("#afBahanQty").value = v;
    jalankanCekBahan(true);
}

function jadwalkanCekBahan() {
    clearTimeout(bahanTimer);
    bahanTimer = setTimeout(() => jalankanCekBahan(true), 200);
}

function tambahKeDaftarBahan() {
    const b = getSelectedBahan();
    const qty = parseFloat($("#afBahanQty").value);
    const unit = $("#afBahanUnit").value;
    if (!b || !(qty > 0)) return;
    bahanBag.push({ id_bahan: b.id_bahan, nama: b.nama_bahan, jumlah: qty, satuan: unit });
    renderBagBahan();
    jalankanCekBahan(true);
}

function hapusItemBag(idx) {
    bahanBag.splice(idx, 1);
    renderBagBahan();
    jalankanCekBahan(true);
}

function kosongkanDaftarBahan() {
    bahanBag = [];
    renderBagBahan();
    jalankanCekBahan(false);
}

function renderBagBahan() {
    const wrap = $("#afBagWrap");
    if (!bahanBag.length) {
        wrap.hidden = true;
        return;
    }
    wrap.hidden = false;
    $("#afBagCount").textContent = bahanBag.length;
    $("#afBagList").innerHTML = bahanBag.map((it, idx) => `
        <div class="af-bag-item">
            <span><strong>${esc(it.nama)}</strong> &bull; ${it.jumlah} ${esc(it.satuan)}</span>
            <button type="button" class="af-bag-del" onclick="hapusItemBag(${idx})" title="Hapus"><i class="bi bi-x"></i></button>
        </div>
    `).join("");
}

async function jalankanCekBahan(unlockChat = false) {
    const b = getSelectedBahan();
    const qty = parseFloat($("#afBahanQty").value);
    const unit = $("#afBahanUnit").value;

    const itemsToCheck = bahanBag.length
        ? bahanBag.map((x) => ({ id_bahan: x.id_bahan, jumlah: x.jumlah, satuan: x.satuan }))
        : (b && qty > 0 ? [{ id_bahan: b.id_bahan, jumlah: qty, satuan: unit }] : []);

    if (!itemsToCheck.length) return;
    $("#afBahanResult").innerHTML = `<div class="af-card" style="margin-bottom:0;">${dimsyLoading("Menghitung estimasi kerugian bahan baku…")}</div>`;

    try {
        const res = await fetch("/api/foodwaste/check-bahan", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ items: itemsToCheck })
        });
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Gagal menghitung kerugian bahan.");

        const d = json.data;
        const sv = d.severity || {};
        const badgeCls = sevBadgeClass(sv.label);
        const barCls = sevBarClass(sv.label);
        const firstItem = d.rincian && d.rincian[0];

        if (unlockChat) {
            const rincianSingkat = (d.rincian || [])
                .map((r) => `${r.nama_bahan} ${nf0.format(r.qty_pakai)} ${r.unit_pakai} = ${fmtRp(r.kerugian)}`)
                .join(" + ");
            DimsyAgentChat.unlock(
                `Total kerugian ${fmtRp(d.total_kerugian)} (${rincianSingkat}), tingkat ${sv.label} (skor ${Math.round(sv.skor || 0)}/100).`,
                "bahan"
            );
        }

        const rowsHtml = (d.rincian || []).map((r) => `
            <tr>
                <td>
                    <strong>${esc(r.nama_bahan)}</strong>
                    <div style="font-size:0.73rem; color:#78716c;">Harga acuan ${fmtRp(r.harga_referensi)}/${esc(r.satuan_referensi)}</div>
                </td>
                <td>${nf0.format(r.qty_pakai)} ${esc(r.unit_pakai)}</td>
                <td><span class="af-badge ${sevBadgeClass(r.severity.label)}">${esc(r.severity.label)} (${Math.round(r.severity.skor)})</span></td>
                <td style="text-align:right;"><strong>${fmtRp(r.kerugian)}</strong></td>
            </tr>
        `).join("");

        const notesHtml = (d.catatan || []).map((c) => `
            <div class="af-note-line"><i class="bi bi-info-circle-fill"></i><span>${esc(c)}</span></div>
        `).join("");

        $("#afBahanResult").innerHTML = `
            <div class="af-hero-card">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:8px;">
                    <span class="af-badge ${badgeCls}">Tingkat Kerugian: ${esc(sv.label)} (Skor ${Math.round(sv.skor || 0)}/100)</span>
                    <span class="af-algo-pill">${d.jumlah_item} item bahan</span>
                </div>

                <div class="af-loss-grid">
                    <div>
                        <div style="font-size:0.76rem; font-weight:600; color:#c2410c;">Estimasi Total Kerugian Bahan Baku</div>
                        <div class="af-loss-big">${fmtRp(d.total_kerugian)}</div>
                        <div style="font-size:0.79rem; color:#57534e;">
                            ${d.jumlah_item === 1 && firstItem
                                ? `${nf0.format(firstItem.qty_pakai)} ${esc(firstItem.unit_pakai)} ${esc(firstItem.nama_bahan)} (${fmtRp(firstItem.harga_referensi)}/${esc(firstItem.satuan_referensi)})`
                                : `Gabungan dari ${d.jumlah_item} bahan baku terbuang`}
                        </div>
                    </div>

                    <div class="af-stat-grid">
                        <div class="af-stat-box">
                            <small>Skor Fuzzy Sugeno</small>
                            <strong>${Math.round(sv.skor || 0)} / 100</strong>
                            <div class="af-bar ${barCls}"><i style="width:${Math.min(100, Math.round(sv.skor || 0))}%"></i></div>
                        </div>
                        <div class="af-stat-box">
                            <small>Setara HPP Paket</small>
                            <strong>${nf1.format(sv.rasio_hpp || 0)}x median</strong>
                            <div style="font-size:0.69rem; color:#8c8279; margin-top:2px;">Median ${fmtRp(d.median_hpp_acuan)}</div>
                        </div>
                    </div>
                </div>
                ${notesHtml}
            </div>

            <div class="af-card" style="margin-bottom:0;">
                <div class="af-bar-row" style="margin-bottom:8px;">
                    <h3 class="af-card-title" style="margin:0;">Rincian perhitungan kerugian bahan</h3>
                    ${firstItem ? `<button type="button" class="af-action-link" onclick="bukaRekomendasiFokus('bahan', '${esc(firstItem.id_bahan)}')">Lihat rekomendasi bahan ini</button>` : ""}
                </div>
                <div style="overflow-x:auto;">
                    <table class="af-tbl">
                        <thead><tr><th>Bahan Baku</th><th>Terbuang</th><th>Level Fuzzy</th><th style="text-align:right;">Kerugian</th></tr></thead>
                        <tbody>${rowsHtml}</tbody>
                    </table>
                </div>
            </div>
        `;
    } catch (err) {
        $("#afBahanResult").innerHTML = `<div class="af-card" style="color:#b91c1c; font-size:0.84rem; margin-bottom:0;">${esc(err.message)}</div>`;
    }
}

/* ---------- TAB 2: PRODUCT WASTE CHECK ---------- */
const prodGroupKey = (p) => p.kategori + "|" + p.nama_produk;

function buildProdukForm() {
    prodGroups = new Map();
    produkList.forEach((p) => {
        const k = prodGroupKey(p);
        if (!prodGroups.has(k)) prodGroups.set(k, { key: k, kategori: p.kategori, nama: p.nama_produk, variants: [] });
        prodGroups.get(k).variants.push(p);
    });
    prodGroups.forEach((g) => g.variants.sort((a, b) => a.isi - b.isi));

    const byKat = {};
    prodGroups.forEach((g) => (byKat[g.kategori] = byKat[g.kategori] || []).push(g));

    $("#afProdMenu").innerHTML = Object.entries(byKat).map(([kat, list]) =>
        `<optgroup label="${esc(kat)}">` +
        list.map((g) => `<option value="${esc(g.key)}">${esc(g.nama)}</option>`).join("") +
        `</optgroup>`
    ).join("");

    const def = produkList.find((p) => p.nama_produk.toLowerCase().includes("mentai original") && p.isi === 4) || produkList[0];
    if (def) {
        $("#afProdMenu").value = prodGroupKey(def);
        buildProdVarian(def.id_produk);
    }
    renderQuickProd();
}

function buildProdVarian(selId) {
    const g = prodGroups.get($("#afProdMenu").value);
    if (!g) return;
    $("#afProdVarian").innerHTML = g.variants.map((v) => {
        const pk = v.paket && v.paket !== "-" ? ` (Paket ${esc(v.paket)})` : "";
        return `<option value="${esc(v.id_produk)}">isi ${v.isi} pcs${pk} — HPP ${fmtRp(v.total_hpp)}</option>`;
    }).join("");
    if (selId && g.variants.some((v) => v.id_produk === selId)) {
        $("#afProdVarian").value = selId;
    }
    updateProdInfo();
}

function updateProdInfo() {
    const p = produkList.find((x) => x.id_produk === $("#afProdVarian").value);
    if (!p) return;
    $("#afProdInfo").textContent = `HPP aktual: ${fmtRp(p.total_hpp)}/paket (${fmtRp(p.hpp_per_pcs)}/pcs) • Risiko menu: ${p.risk_label} (${Math.round(p.risk_score)}/100)`;
}

function onGantiProdMenu() {
    buildProdVarian();
    jalankanCekProduk(true);
}
function onGantiProdVarian() {
    updateProdInfo();
    jalankanCekProduk(true);
}

$("#afProdUnitSeg").onclick = (e) => {
    const b = e.target.closest("[data-u]");
    if (!b || b.dataset.u === prodUnit) return;
    prodUnit = b.dataset.u;
    document.querySelectorAll("#afProdUnitSeg .af-chip").forEach((x) => x.setAttribute("aria-pressed", String(x === b)));
    $("#afProdQty").value = prodUnit === "paket" ? 5 : 10;
    renderQuickProd();
    jalankanCekProduk(true);
};

function renderQuickProd() {
    const vals = prodUnit === "paket" ? [1, 2, 5, 10, 15] : [2, 4, 8, 12, 20];
    $("#afQuickProd").innerHTML = vals
        .map((v) => `<button type="button" class="af-chip" onclick="setQtyProd(${v})">${v} ${prodUnit}</button>`)
        .join("");
}

function ubahQtyProd(delta) {
    const el = $("#afProdQty");
    el.value = Math.min(500, Math.max(1, (parseInt(el.value, 10) || 1) + delta));
    jadwalkanCekProduk();
}
function setQtyProd(v) {
    $("#afProdQty").value = v;
    jalankanCekProduk(true);
}
function jadwalkanCekProduk() {
    clearTimeout(prodTimer);
    prodTimer = setTimeout(() => jalankanCekProduk(true), 200);
}

async function jalankanCekProduk(unlockChat = false) {
    const pid = $("#afProdVarian").value;
    const qty = parseFloat($("#afProdQty").value);
    if (!pid || !(qty > 0)) return;
    $("#afProdResult").innerHTML = `<div class="af-card" style="margin-bottom:0;">${dimsyLoading("Menghitung estimasi kerugian produk…")}</div>`;

    try {
        const res = await fetch("/api/foodwaste/check-produk", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ id_produk: pid, jumlah: qty, satuan: prodUnit })
        });
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Gagal menghitung kerugian produk.");

        const d = json.data;
        const sv = d.severity || {};
        const badgeCls = sevBadgeClass(sv.label);
        const barCls = sevBarClass(sv.label);
        const pkTxt = d.paket && d.paket !== "-" ? ` Paket ${d.paket}` : "";

        if (unlockChat) {
            DimsyAgentChat.unlock(
                `Kerugian ${d.jumlah} ${d.satuan} ${d.nama_produk}${pkTxt} isi ${d.isi} pcs: HPP terbuang ${fmtRp(d.total_kerugian)}, nilai jual hilang ${fmtRp(d.nilai_jual_hilang)}, tingkat ${sv.label}.`,
                "produk"
            );
        }

        const kompHtml = (d.komponen_hpp || []).map((k) => `
            <div class="af-row">
                <span>${esc(k.nama)}</span>
                <strong>${fmtRp(k.nilai)}</strong>
            </div>
        `).join("");

        $("#afProdResult").innerHTML = `
            <div class="af-hero-card">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:8px;">
                    <span class="af-badge ${badgeCls}">Tingkat Kerugian: ${esc(sv.label)} (Skor ${Math.round(sv.skor || 0)}/100)</span>
                    <span class="af-algo-pill">${esc(d.kategori)} &bull; isi ${d.isi} pcs</span>
                </div>

                <div class="af-loss-grid">
                    <div>
                        <div style="font-size:0.76rem; font-weight:600; color:#c2410c;">Estimasi Biaya Produksi Terbuang (HPP)</div>
                        <div class="af-loss-big">${fmtRp(d.total_kerugian)}</div>
                        <div style="font-size:0.79rem; color:#57534e;">
                            <strong>${d.jumlah} ${esc(d.satuan)}</strong> ${esc(d.nama_produk)}${esc(pkTxt)} isi ${d.isi} pcs (${fmtRp(d.hpp_satuan_dipakai)}/${esc(d.satuan)})
                        </div>
                    </div>

                    <div class="af-stat-grid">
                        <div class="af-stat-box">
                            <small>Skor Fuzzy Sugeno</small>
                            <strong>${Math.round(sv.skor || 0)} / 100</strong>
                            <div class="af-bar ${barCls}"><i style="width:${Math.min(100, Math.round(sv.skor || 0))}%"></i></div>
                        </div>
                        <div class="af-stat-box">
                            <small>Nilai Jual Ikut Hilang</small>
                            <strong style="color:#c81e1e;">${fmtRp(d.nilai_jual_hilang)}</strong>
                            <div style="font-size:0.69rem; color:#8c8279; margin-top:2px;">Total ${nf0.format(d.total_pcs)} pcs</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="af-card" style="margin-bottom:0;">
                <div class="af-bar-row" style="margin-bottom:6px;">
                    <h3 class="af-card-title" style="margin:0;">Rincian komponen HPP yang terbuang</h3>
                    <button type="button" class="af-action-link" onclick="bukaRekomendasiFokus('produk', '${esc(d.nama_produk)}')">Lihat rekomendasi menu ini</button>
                </div>
                ${kompHtml}
                <div class="af-row" style="border-top:1px solid #fed7aa; margin-top:4px; font-weight:700; color:#c81e1e;">
                    <span>Total Estimasi Kerugian HPP</span>
                    <span>${fmtRp(d.total_kerugian)}</span>
                </div>
            </div>
        `;
    } catch (err) {
        $("#afProdResult").innerHTML = `<div class="af-card" style="color:#b91c1c; font-size:0.84rem; margin-bottom:0;">${esc(err.message)}</div>`;
    }
}

/* ---------- TAB 3: REKOMENDASI & PERINGKAT RISIKO ---------- */
$("#afRecModeChips").onclick = (e) => {
    const b = e.target.closest("[data-m]");
    if (!b) return;
    recMode = b.dataset.m;
    document.querySelectorAll("#afRecModeChips .af-chip").forEach((x) => x.setAttribute("aria-pressed", String(x === b)));
    buildRecFocusDropdown();
    muatRekomendasi();
};

function buildRecFocusDropdown(presetVal = "") {
    const sel = $("#afRecFocusSelect");
    if (recMode === "umum") {
        sel.hidden = true;
        return;
    }
    sel.hidden = false;
    if (recMode === "bahan") {
        sel.innerHTML = bahanList.map((b) => `<option value="${esc(b.id_bahan)}">${esc(b.nama_bahan)}</option>`).join("");
    } else {
        const unikNama = [...new Set(produkList.map((p) => p.nama_produk))].sort();
        sel.innerHTML = unikNama.map((n) => `<option value="${esc(n)}">${esc(n)}</option>`).join("");
    }
    if (presetVal) sel.value = presetVal;
}

async function muatRekomendasi() {
    const params = new URLSearchParams({ focus_type: recMode });
    if (recMode !== "umum") params.set("focus_value", $("#afRecFocusSelect").value || "");
    $("#afRecList").innerHTML = dimsyLoading("Menyusun rekomendasi pengendalian food waste…");

    try {
        const res = await fetch("/api/foodwaste/recommend?" + params.toString());
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Gagal memuat rekomendasi.");

        $("#afRecTitle").textContent = `Rekomendasi pengurangan food waste — ${json.focus_label}`;
        renderRecItems(json.items || []);
        DimsyAgentChat.unlock(
            `Rekomendasi pengurangan food waste (${json.focus_label}), bahan sensitif teratas: ${summaryData ? summaryData.top_bahan : "-"}, menu berisiko tertinggi: ${summaryData ? summaryData.top_produk : "-"}.`,
            "rekomendasi"
        );
    } catch (err) {
        $("#afRecList").innerHTML = `<div class="af-empty" style="color:#b91c1c;">${esc(err.message)}</div>`;
    }
}

function renderRecItems(items) {
    $("#afRecList").innerHTML = items.map((it, i) => `
        <div class="af-rec-item">
            <span class="af-rec-num">${i + 1}</span>
            <div>
                <div class="af-rec-title">${esc(it.judul)}</div>
                <p class="af-rec-desc">${esc(it.isi)}</p>
            </div>
        </div>
    `).join("");
}

function bukaRekomendasiFokus(type, val) {
    recMode = type;
    document.querySelectorAll("#afRecModeChips .af-chip").forEach((x) => x.setAttribute("aria-pressed", String(x.dataset.m === type)));
    buildRecFocusDropdown(val);
    muatRekomendasi();
    goTab("rekomendasi");
}

$("#afRiskTabChips").onclick = (e) => {
    const b = e.target.closest("[data-r]");
    if (!b) return;
    riskView = b.dataset.r;
    document.querySelectorAll("#afRiskTabChips .af-chip").forEach((x) => x.setAttribute("aria-pressed", String(x === b)));
    renderRiskTable();
};

function simulasiDariRisiko(type, id) {
    if (type === "bahan") {
        kosongkanDaftarBahan();
        $("#afBahanSelect").value = id;
        onGantiBahan(false);
        goTab("bahan");
    } else {
        const p = produkList.find((x) => x.id_produk === id);
        if (p) {
            $("#afProdMenu").value = prodGroupKey(p);
            buildProdVarian(p.id_produk);
        }
        goTab("produk");
        jalankanCekProduk(true);
    }
}

function renderRiskTable() {
    const q = ($("#afRiskSearch").value || "").trim().toLowerCase();

    if (riskView === "bahan") {
        $("#afRiskHead").innerHTML = `<tr><th>Bahan Baku</th><th>Porsi Biaya</th><th>Dipakai di</th><th>Skor Risiko Fuzzy</th><th style="text-align:right;">Aksi</th></tr>`;
        const list = q ? bahanList.filter((b) => b.nama_bahan.toLowerCase().includes(q)) : bahanList;
        $("#afRiskBody").innerHTML = list.map((b) => `
            <tr>
                <td>
                    <strong>${esc(b.nama_bahan)}</strong>
                    <div style="font-size:0.73rem; color:#78716c;">${fmtRp(b.harga_display)}/${esc(b.satuan_display)}</div>
                </td>
                <td><strong>${nf1.format(b.share_pct)}%</strong></td>
                <td>${b.n_prod} menu</td>
                <td style="width:180px;">
                    <span class="af-badge ${sevBadgeClass(b.risk_label)}">${esc(b.risk_label)} &bull; ${Math.round(b.risk_score)}/100</span>
                    <div class="af-bar ${sevBarClass(b.risk_label)}"><i style="width:${Math.round(b.risk_score)}%"></i></div>
                </td>
                <td style="text-align:right;">
                    <button type="button" class="af-action-link" onclick="simulasiDariRisiko('bahan', '${esc(b.id_bahan)}')">Cek Rugi</button>
                </td>
            </tr>
        `).join("") || `<tr><td colspan="5" class="af-empty">Tidak ada bahan baku yang cocok.</td></tr>`;
    } else {
        $("#afRiskHead").innerHTML = `<tr><th>Varian Menu</th><th>HPP / Paket</th><th>Terjual (2 Bln)</th><th>Skor Risiko Fuzzy</th><th style="text-align:right;">Aksi</th></tr>`;
        const list = q ? produkList.filter((p) => p.nama_produk.toLowerCase().includes(q) || p.kategori.toLowerCase().includes(q)) : produkList;
        $("#afRiskBody").innerHTML = list.map((p) => `
            <tr>
                <td>
                    <strong>${esc(p.nama_produk)}</strong>
                    <div style="font-size:0.73rem; color:#78716c;">isi ${p.isi} pcs${p.paket && p.paket !== "-" ? " • Paket " + esc(p.paket) : ""} &bull; ${esc(p.kategori)}</div>
                </td>
                <td><strong>${fmtRp(p.total_hpp)}</strong></td>
                <td>${nf0.format(p.terjual_total)} paket</td>
                <td style="width:180px;">
                    <span class="af-badge ${sevBadgeClass(p.risk_label)}">${esc(p.risk_label)} &bull; ${Math.round(p.risk_score)}/100</span>
                    <div class="af-bar ${sevBarClass(p.risk_label)}"><i style="width:${Math.round(p.risk_score)}%"></i></div>
                </td>
                <td style="text-align:right;">
                    <button type="button" class="af-action-link" onclick="simulasiDariRisiko('produk', '${esc(p.id_produk)}')">Cek Rugi</button>
                </td>
            </tr>
        `).join("") || `<tr><td colspan="5" class="af-empty">Tidak ada menu yang cocok.</td></tr>`;
    }
}

/* ---------- Inisialisasi 3 Ruang Chat Terpisah Per Fungsi Tab ---------- */
DimsyAgentChat.initModes({
    agentKey: "foodwaste",
    defaultMode: "bahan",
    modes: {
        bahan: {
            featureKey: "bahan",
            agentName: "Bahan Terbuang",
            subtitle: "Khusus hitung kerugian bahan baku terbuang & multi-bahan",
            lockMessage: "Pilih bahan baku dan atur jumlah terbuang di kiri lalu klik <strong>Hitung Kerugian Bahan</strong> dulu ya untuk membuka chat <strong>Bahan Terbuang</strong>.",
            placeholder: "Tanyakan kerugian bahan baku terbuang…",
            welcomeMessage: "Halo Owner! Dimsy sudah hitung estimasi kerugian bahan baku di sebelah kiri. Mau cek kerugian bahan lain atau cara menekan pemborosannya?",
            prompts: [
                "Jika 500 gram daging ayam terbuang, berapa estimasi kerugiannya?",
                "Kenapa bahan yang sedang aku hitung ini masuk tingkat kerugian tersebut?",
                "Bagaimana cara menekan pemborosan untuk bahan yang sedang aku cek ini?"
            ]
        },
        produk: {
            featureKey: "produk",
            agentName: "Produk Terbuang",
            subtitle: "Khusus kerugian HPP produk jadi, komponen biaya & nilai jual hilang",
            lockMessage: "Pilih menu dan jumlah terbuang di kiri lalu klik <strong>Hitung Kerugian Produk</strong> dulu ya untuk membuka chat <strong>Produk Terbuang</strong>.",
            placeholder: "Tanyakan kerugian HPP produk jadi…",
            welcomeMessage: "Halo Owner! Dimsy sudah hitung kerugian HPP dan potensi nilai jual hilang di sebelah kiri. Mau cek komponen biaya atau menu lainnya?",
            prompts: [
                "Jika 5 paket Dimsum Mentai Original isi 4 pcs terbuang, berapa kerugian HPP-nya?",
                "Dari hasil perhitungan ini, komponen HPP mana yang paling besar terbuang?",
                "Menu apa saja yang kerugian HPP per paketnya paling besar jika terbuang?"
            ]
        },
        rekomendasi: {
            featureKey: "rekomendasi",
            agentName: "Rekomendasi & Risiko",
            subtitle: "Khusus strategi tekan food waste, FEFO & peringkat risiko bahan/menu",
            lockMessage: "Memuat rekomendasi & peringkat risiko food waste…",
            placeholder: "Tanyakan strategi tekan food waste atau risiko tertinggi…",
            welcomeMessage: "Halo Owner! Dimsy sudah baca rekomendasi dan peringkat risiko food waste di sebelah kiri. Mau bahas bahan paling sensitif atau cara tekan sisa produksi?",
            prompts: [
                "Bagaimana strategi utama mengurangi risiko food waste di Dapoyumya?",
                "Bahan baku apa saja yang paling berisiko menimbulkan kerugian food waste?",
                "Varian menu apa saja yang paling berisiko tinggi jika tidak terjual?"
            ]
        }
    }
});

/* ---------- Inisialisasi Data ---------- */
(async () => {
    try {
        const res = await fetch("/api/foodwaste/overview");
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Gagal memuat Agent Food Waste.");

        summaryData = json.summary || null;
        bahanList = json.bahan || [];
        produkList = json.produk || [];

        renderHeaderMeta();
        buildBahanForm();
        buildProdukForm();
        renderRecItems(json.rekomendasi_umum || []);

        if (summaryData) {
            DimsyAgentChat.unlock(
                `Rekomendasi pengurangan food waste (Seluruh Usaha Dapoyumya), bahan paling sensitif: ${summaryData.top_bahan} (${nf1.format(summaryData.top_bahan_share)}% biaya bahan), menu berisiko tertinggi: ${summaryData.top_produk}.`,
                "rekomendasi"
            );
        }
    } catch (err) {
        $("#afDimsyNote").innerHTML = `<span style="color:#b91c1c;">${esc(err.message)}</span>`;
        $("#afSummaryPill").innerHTML = `<span style="color:#b91c1c;">Server AI offline</span>`;
        $("#afBahanResult").innerHTML = `<div class="af-card af-empty" style="color:#b91c1c; margin-bottom:0;">${esc(err.message)}</div>`;
        $("#afProdResult").innerHTML = `<div class="af-card af-empty" style="color:#b91c1c; margin-bottom:0;">${esc(err.message)}</div>`;
    }
})();
</script>
<?= $this->endSection() ?>