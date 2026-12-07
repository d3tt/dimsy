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

    .ar-wrap {
        width: 100%;
        max-width: 1240px;
        margin: 0 auto;
        padding: 4px 0 42px 0;
    }

    /* Header Halaman */
    .ar-top-header { margin-bottom: 16px; }
    .ar-back-pill {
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
    .ar-back-pill:hover { color: var(--dy-red); border-color: #fdba74; background: #fff7ed; }

    .ar-title-line { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .ar-page-title {
        font-size: 1.78rem;
        font-weight: 700;
        color: var(--dy-ink);
        letter-spacing: -0.02em;
        margin: 0;
        line-height: 1.2;
    }
    .ar-page-title span {
        background: var(--dy-grad-brand);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .ar-algo-pill {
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
    .ar-guide-trigger {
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
    .ar-guide-trigger:hover {
        background: #0f9d76;
        border-color: #0f9d76;
        color: #ffffff;
        transform: translateY(-1px);
    }

    /* 1 Baris Catatan Dimsy Tanpa Kotak */
    .ar-dimsy-line {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 6px;
        font-size: 0.83rem;
        color: #57534e;
        line-height: 1.45;
    }
    .ar-dimsy-line img {
        width: 22px;
        height: 22px;
        object-fit: contain;
        flex-shrink: 0;
        transform-origin: center bottom;
    }
    .ar-dimsy-line:hover img {
        animation: dyTuing 0.85s cubic-bezier(0.28, 0.84, 0.42, 1) infinite;
    }
    .ar-dimsy-line strong { color: var(--dy-ink); font-weight: 600; }

    /* Baris Tab Navigasi (Kiri) + Kapsul Ringkasan (Kanan) */
    .ar-nav-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 18px;
        flex-wrap: wrap;
    }
    .ar-tabs {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        padding: 4px;
        border-radius: 50px;
        flex-wrap: wrap;
    }
    .ar-tab-btn {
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
    .ar-tab-btn:hover { color: var(--dy-red); background: #fff7ed; }
    .ar-tab-btn[aria-current="page"] {
        background: var(--dy-grad-brand);
        color: #ffffff;
        font-weight: 600;
        box-shadow: 0 5px 14px rgba(200, 30, 30, 0.2);
    }

    /* Kapsul Ringkasan */
    .ar-summary-pill {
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
    .ar-summary-pill strong { color: var(--dy-ink); font-weight: 600; }
    .ar-sum-sep { width: 1px; height: 13px; background: #e8ddd0; display: inline-block; }

    /* Workspace 2 Kolom: Konten Agent (Kiri) + Kolom Chat Sticky (Kanan) */
    .ar-workspace {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 390px;
        gap: 20px;
        align-items: start;
    }
    .ar-main-col { min-width: 0; }
    .ar-chat-col {
        position: sticky;
        top: 84px;
        min-width: 0;
    }
    .ar-chat-col #dyAgentChatBox { margin-top: 0; }

    .ar-screen[hidden] { display: none !important; }

    /* Kartu Dasar & Hero */
    .ar-card {
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 20px;
        padding: 18px 20px;
        margin-bottom: 14px;
    }
    .ar-hero-card {
        position: relative;
        overflow: hidden;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 20px;
        padding: 18px 20px 16px 20px;
        margin-bottom: 14px;
    }
    .ar-hero-card::before {
        content: "";
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3.5px;
        background: var(--dy-grad-brand);
    }

    /* Filter Chips & Pencarian */
    .ar-bar-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin: 0 0 14px 0;
        flex-wrap: wrap;
    }
    .ar-chips { display: flex; gap: 6px; flex-wrap: wrap; }
    .ar-chip {
        font-size: 0.76rem;
        font-weight: 500;
        padding: 6px 12px;
        border-radius: 50px;
        border: 1px solid var(--dy-border);
        background: #ffffff;
        color: #44403c;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .ar-chip:hover { border-color: #fdba74; background: #fffaf5; color: var(--dy-orange); }
    .ar-chip[aria-pressed="true"] {
        background: var(--dy-grad-brand);
        border-color: transparent;
        color: #ffffff;
        font-weight: 600;
    }

    .ar-search-box { position: relative; display: flex; align-items: center; width: 225px; }
    .ar-search-ico { position: absolute; left: 13px; color: var(--dy-orange); font-size: 0.85rem; pointer-events: none; }
    .ar-search-input {
        width: 100%;
        font-size: 0.8rem;
        padding: 8px 14px 8px 36px;
        border: 1px solid var(--dy-border);
        border-radius: 50px;
        background: #ffffff;
        color: var(--dy-ink);
        outline: none;
    }
    .ar-search-input:focus { border-color: var(--dy-orange); }

    /* Grid 2 Kolom Card Menu Hari Ini (Proporsional di Samping Panel Chat) */
    .ar-menu-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 13px; }
    .ar-menu-card {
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
    .ar-menu-card:hover {
        transform: translateY(-2px);
        border-color: #fb923c;
        box-shadow: 0 10px 22px rgba(200, 30, 30, 0.08);
    }
    .ar-menu-name { font-size: 0.9rem; font-weight: 600; color: var(--dy-ink); line-height: 1.3; }
    .ar-menu-sub { font-size: 0.74rem; color: var(--dy-muted); }
    .ar-menu-big { font-size: 1.44rem; font-weight: 700; color: var(--dy-ink); line-height: 1.15; margin: 4px 0 3px 0; }
    .ar-menu-big span { font-size: 0.78rem; font-weight: 500; color: var(--dy-muted); }
    .ar-menu-foot {
        margin-top: 6px;
        padding-top: 8px;
        border-top: 1px solid var(--dy-line);
        font-size: 0.73rem;
        color: #57534e;
        line-height: 1.45;
    }
    .ar-menu-low { font-size: 0.71rem; color: #c2410c; margin-top: 2px; }

    /* Badge & Pill Status */
    .ar-badge, .ar-pill {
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
    .ar-ok { background: #ecfdf5; color: #047857; }
    .ar-warn { background: #fff7ed; color: #c2410c; }
    .ar-bad { background: #fef2f2; color: #b91c1c; }

    /* Layout Stack Lega di Kolom Kiri */
    .ar-prod-grid, .ar-sim-grid { display: flex; flex-direction: column; gap: 14px; }
    .ar-form-2col { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }

    /* Form Controls */
    .ar-card-title { font-size: 0.93rem; font-weight: 600; color: var(--dy-ink); margin: 0 0 10px 0; }
    .ar-label { display: block; font-size: 0.75rem; font-weight: 600; color: #57534e; margin: 12px 0 6px 0; }
    .ar-label:first-child { margin-top: 0; }
    .ar-select, .ar-num-input {
        width: 100%;
        font-size: 0.84rem;
        padding: 9px 12px;
        border: 1px solid var(--dy-border);
        border-radius: 12px;
        background: #fdfbf8;
        color: var(--dy-ink);
        outline: none;
    }
    .ar-select:focus, .ar-num-input:focus { border-color: var(--dy-orange); background: #ffffff; }

    .ar-seg { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .ar-seg .ar-chip { text-align: center; border-radius: 12px; padding: 8px 10px; font-size: 0.8rem; }

    .ar-stepper { display: flex; gap: 8px; align-items: stretch; margin-top: 10px; }
    .ar-stepper .ar-num-input { text-align: center; font-size: 1.15rem; font-weight: 700; padding: 7px 10px; }
    .ar-step-btn {
        width: 42px;
        flex: none;
        border: 1px solid var(--dy-border);
        border-radius: 12px;
        background: #ffffff;
        color: var(--dy-ink);
        font-size: 1.25rem;
        font-weight: 600;
        cursor: pointer;
    }
    .ar-step-btn:hover { border-color: var(--dy-orange); background: #fff7ed; color: var(--dy-red); }
    .ar-conv { font-size: 0.74rem; color: var(--dy-muted); margin: 7px 0 0 0; }

    /* Tombol Aksi */
    .ar-btn {
        width: 100%;
        border: none;
        border-radius: 50px;
        padding: 10px 18px;
        background: var(--dy-grad-brand);
        color: #ffffff;
        font-size: 0.81rem;
        font-weight: 600;
        cursor: pointer;
        margin-top: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        transition: opacity 0.16s ease;
    }
    .ar-btn:hover { opacity: 0.93; }
    .ar-btn-outline {
        width: 100%;
        border: 1px dashed #fdba74;
        border-radius: 12px;
        padding: 9px 14px;
        background: #fffaf5;
        color: #c2410c;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        margin-top: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }
    .ar-btn-outline:hover { background: #fff1e6; border-color: var(--dy-orange); }

    /* Hero Verdict & Angka Besar */
    .ar-verdict-title { font-size: 1.18rem; font-weight: 700; margin: 8px 0 4px 0; color: var(--dy-ink); }
    .ar-verdict-desc { font-size: 0.81rem; color: #57534e; margin: 0; line-height: 1.5; }
    .ar-big-grad {
        font-size: 1.85rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        line-height: 1.12;
        background: var(--dy-grad-brand);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin: 6px 0 6px 0;
    }

    /* Baris & Progress Bar */
    .ar-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 9px 0;
        border-bottom: 1px solid var(--dy-line);
    }
    .ar-row:last-child { border-bottom: none; padding-bottom: 2px; }
    .ar-row-name { font-size: 0.82rem; font-weight: 600; color: var(--dy-ink); display: block; }
    .ar-row-sub { font-size: 0.74rem; color: var(--dy-muted); display: block; margin-top: 2px; }
    .ar-row-right { text-align: right; flex: none; font-size: 0.8rem; color: var(--dy-ink); }

    .ar-bar { height: 7px; border-radius: 50px; background: #f8f1e8; margin-top: 6px; overflow: hidden; }
    .ar-bar i { display: block; height: 100%; border-radius: 50px; background: #10b981; }
    .ar-bar.is-low i { background: var(--dy-grad-brand); }

    /* Accordion & Catatan Asisten */
    .ar-details { border-bottom: 1px solid var(--dy-line); padding: 5px 0; }
    .ar-details:last-child { border-bottom: none; padding-bottom: 0; }
    .ar-details summary {
        cursor: pointer;
        font-size: 0.84rem;
        font-weight: 600;
        color: var(--dy-ink);
        padding: 5px 0;
        list-style-position: outside;
        margin-left: 16px;
    }
    .ar-details summary:hover { color: var(--dy-red); }

    .ar-note {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        font-size: 0.79rem;
        line-height: 1.5;
        padding: 9px 12px;
        border: 1px solid var(--dy-line);
        background: #fcfaf8;
        border-radius: 12px;
        margin: 6px 0;
        color: #292524;
    }
    .ar-note-dot { width: 8px; height: 8px; border-radius: 50%; margin-top: 6px; flex-shrink: 0; background: var(--dy-orange); }
    .ar-note.KRITIS .ar-note-dot { background: var(--dy-red); }
    .ar-note.INFO .ar-note-dot { background: #16a34a; }

    .ar-rec-group { font-size: 0.76rem; font-weight: 700; color: #c2410c; margin: 11px 0 4px 0; text-transform: uppercase; letter-spacing: 0.03em; }

    /* Simulasi Stok Manual */
    .ar-sim-rows { display: flex; flex-direction: column; gap: 9px; margin-top: 10px; }
    .ar-sim-row {
        display: flex;
        flex-direction: column;
        gap: 7px;
        padding: 10px;
        border: 1px solid var(--dy-border);
        border-radius: 13px;
        background: #fcfaf8;
    }
    .ar-sim-subrow { display: grid; grid-template-columns: 1fr 104px 36px; gap: 7px; align-items: center; }
    .ar-sim-row .ar-select, .ar-sim-row .ar-num-input { padding: 8px 10px; font-size: 0.82rem; border-radius: 10px; background: #ffffff; }
    .ar-sim-del {
        width: 34px;
        height: 36px;
        border: 1px solid var(--dy-border);
        border-radius: 10px;
        background: #ffffff;
        color: #78716c;
        font-size: 1rem;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .ar-sim-del:hover { border-color: #fca5a5; background: #fef2f2; color: var(--dy-red); }

    .ar-textarea {
        width: 100%;
        min-height: 90px;
        font-size: 0.83rem;
        padding: 10px 12px;
        border: 1px solid var(--dy-border);
        border-radius: 12px;
        background: #fdfbf8;
        color: var(--dy-ink);
        outline: none;
        resize: vertical;
        line-height: 1.5;
        margin-top: 10px;
    }
    .ar-textarea:focus { border-color: var(--dy-orange); background: #ffffff; }

    .ar-empty { text-align: center; color: var(--dy-muted); padding: 28px 16px; font-size: 0.82rem; line-height: 1.6; }
    .ar-err { color: #b91c1c; font-size: 0.82rem; }

    /* Modal Panduan Minimalis */
    .ar-modal-backdrop {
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
    .ar-modal-backdrop[hidden] { display: none !important; }
    .ar-modal {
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
    .ar-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 22px 12px;
    }
    .ar-modal-title { font-size: 1.04rem; font-weight: 700; color: var(--dy-ink); margin: 0 0 2px; }
    .ar-modal-sub { font-size: 0.76rem; color: var(--dy-muted); margin: 0; }
    .ar-modal-close {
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
    .ar-modal-close:hover { background: #fff7ed; color: var(--dy-red); border-color: #fdba74; }

    .ar-modal-tabs {
        display: inline-flex;
        gap: 4px;
        margin: 0 22px 4px;
        padding: 3px;
        background: #faf6f1;
        border: 1px solid var(--dy-line);
        border-radius: 50px;
        width: fit-content;
    }
    .ar-modal-tab {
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
    .ar-modal-tab:hover { color: var(--dy-orange); }
    .ar-modal-tab[aria-selected="true"] {
        background: var(--dy-grad-brand);
        color: #ffffff;
        box-shadow: 0 3px 10px rgba(200, 30, 30, 0.16);
    }

    .ar-modal-body {
        padding: 14px 22px 18px;
        overflow-y: auto;
        flex: 1;
    }
    .ar-guide-pane[hidden] { display: none !important; }

    .ar-guide-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .ar-guide-box {
        background: #fcfaf8;
        border: 1px solid var(--dy-line);
        border-radius: 15px;
        padding: 13px 14px;
    }
    .ar-guide-ico {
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
    .ar-guide-box h4 { font-size: 0.82rem; font-weight: 700; color: var(--dy-ink); margin: 0 0 3px; }
    .ar-guide-box p { font-size: 0.73rem; color: #57534e; line-height: 1.46; margin: 0; }

    .ar-guide-tip {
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

    .ar-ex-list { display: grid; gap: 8px; }
    .ar-example-card {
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
    .ar-example-card:hover { border-color: #fed7aa; }
    .ar-example-card h4 { font-size: 0.81rem; font-weight: 600; color: var(--dy-ink); margin: 0 0 2px; }
    .ar-ex-path { font-size: 0.72rem; color: var(--dy-muted); }
    .ar-try-btn {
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
    .ar-try-btn:hover { background: var(--dy-grad-brand); border-color: transparent; color: #ffffff; }

    .ar-prompt-sec {
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid var(--dy-line);
    }
    .ar-prompt-lbl {
        font-size: 0.73rem;
        font-weight: 600;
        color: var(--dy-muted);
        margin-bottom: 8px;
    }
    .ar-prompt-chips { display: flex; flex-wrap: wrap; gap: 7px; }
    .ar-prompt-chip {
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
    .ar-prompt-chip i { color: #ea580c; font-size: 0.72rem; }
    .ar-prompt-chip:hover { border-color: #fdba74; background: #fff7ed; color: #c2410c; }
    .ar-prompt-chip.is-copied { border-color: #86dfc1; background: #e6f7f1; color: #047857; }
    .ar-prompt-chip.is-copied i { color: #047857; }

    .ar-rule-list { display: grid; gap: 6px; margin-bottom: 12px; }
    .ar-rule-row {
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
    .ar-formula-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; }
    .ar-formula-box {
        background: #fffaf5;
        border: 1px solid #f5e2cf;
        border-radius: 12px;
        padding: 10px 12px;
        font-size: 0.73rem;
        color: #57534e;
        line-height: 1.45;
    }
    .ar-formula-box strong { display: block; color: var(--dy-ink); font-size: 0.75rem; margin-bottom: 2px; }

    .ar-modal-foot {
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
    .ar-modal-foot a { color: #c2410c; font-weight: 600; text-decoration: none; }
    .ar-modal-foot a:hover { text-decoration: underline; }

    @media (max-width: 1080px) {
        .ar-workspace { grid-template-columns: 1fr; }
        .ar-chat-col { position: static; }
    }
    @media (max-width: 680px) {
        .ar-guide-grid, .ar-formula-grid, .ar-form-2col { grid-template-columns: 1fr; }
        .ar-example-card, .ar-rule-row { flex-direction: column; align-items: flex-start; }
    }
    @media (max-width: 640px) {
        .ar-menu-grid { grid-template-columns: 1fr; }
        .ar-search-box { width: 100%; }
    }
</style>

<div class="ar-wrap">

    <!-- Header Halaman -->
    <div class="ar-top-header">
        <a href="/chat" class="ar-back-pill">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke beranda</span>
        </a>
        <div class="ar-title-line">
            <h1 class="ar-page-title">Agent <span>Recipe</span></h1>
            <span class="ar-algo-pill">Expert System</span>
            <button type="button" class="ar-guide-trigger" onclick="bukaModalPanduanAgent()">
                <i class="bi bi-book"></i>
                <span>Panduan &amp; Contoh</span>
            </button>
        </div>
        <div class="ar-dimsy-line">
            <img src="/img/dimsy_mascot.png" alt="Dimsy">
            <span id="arDimsyNote">Memeriksa kapasitas resep dan stok gudang saat ini…</span>
        </div>
    </div>

    <!-- Baris Tab Navigasi (Kiri) + Kapsul Ringkasan (Kanan) -->
    <div class="ar-nav-bar">
        <nav class="ar-tabs" id="arTabs" aria-label="Menu Agent Recipe">
            <button type="button" class="ar-tab-btn" data-go="beranda" aria-current="page">
                <i class="bi bi-grid"></i>
                <span>Menu Hari Ini</span>
            </button>
            <button type="button" class="ar-tab-btn" data-go="produksi">
                <i class="bi bi-calculator"></i>
                <span>Produksi</span>
            </button>
            <button type="button" class="ar-tab-btn" data-go="simulasi">
                <i class="bi bi-sliders"></i>
                <span>Simulasi Stok</span>
            </button>
            <button type="button" class="ar-tab-btn" data-go="stok">
                <i class="bi bi-box-seam"></i>
                <span>Stok Bahan</span>
            </button>
        </nav>

        <div id="arSummaryPill" class="ar-summary-pill">
            Memuat ringkasan…
        </div>
    </div>

    <!-- WORKSPACE 2 KOLOM: KONTEN AGENT (KIRI) + KOLOM CHAT DIMSY PER TAB (KANAN) -->
    <div class="ar-workspace">
        <div class="ar-main-col">

            <!-- TAB 1: MENU HARI INI -->
            <section class="ar-screen" id="s-beranda">
                <div class="ar-bar-row">
                    <div class="ar-chips" id="arSeriesChips"></div>
                    <div class="ar-search-box">
                        <i class="bi bi-search ar-search-ico"></i>
                        <input type="text" id="arMenuSearch" class="ar-search-input"
                               placeholder="Cari nama menu..." oninput="renderMenus()">
                    </div>
                </div>
                <div class="ar-menu-grid" id="arMenus"></div>
            </section>

            <!-- TAB 2: RENCANA PRODUKSI -->
            <section class="ar-screen" id="s-produksi" hidden>
                <div class="ar-prod-grid">
                    <div class="ar-card" style="margin-bottom:0;">
                        <h2 class="ar-card-title" style="margin-bottom:12px;">Rencana produksi</h2>

                        <div class="ar-form-2col">
                            <div>
                                <label class="ar-label" for="arProd" style="margin-top:0;">Menu</label>
                                <select id="arProd" class="ar-select"></select>
                            </div>
                            <div>
                                <label class="ar-label" for="arIsi" style="margin-top:0;">Isi per paket</label>
                                <select id="arIsi" class="ar-select"></select>
                            </div>
                        </div>

                        <label class="ar-label" for="arQty">Berapa yang mau dibuat?</label>
                        <div class="ar-seg" id="arUnitSeg">
                            <button type="button" class="ar-chip" data-u="paket" aria-pressed="true">Jumlah paket</button>
                            <button type="button" class="ar-chip" data-u="pcs" aria-pressed="false">Total pcs</button>
                        </div>

                        <div class="ar-stepper">
                            <button type="button" class="ar-step-btn" id="arMinus" aria-label="Kurangi">&minus;</button>
                            <input id="arQty" class="ar-num-input" type="number" inputmode="decimal" min="1" step="any" value="10">
                            <button type="button" class="ar-step-btn" id="arPlus" aria-label="Tambah">+</button>
                        </div>

                        <p class="ar-conv" id="arConv"></p>
                        <div class="ar-chips" id="arQuick" style="margin-top:10px;"></div>

                        <button type="button" class="ar-btn" onclick="refresh(true)">
                            <i class="bi bi-calculator"></i><span>Hitung Kebutuhan &amp; Kelayakan</span>
                        </button>
                    </div>

                    <div id="arResult">
                        <div class="ar-card ar-empty" style="margin-bottom:0;">Pilih menu dan tentukan jumlah produksi di atas, lalu klik <strong>Hitung Kebutuhan &amp; Kelayakan</strong> untuk melihat kebutuhan bahan dan membuka chat Produksi.</div>
                    </div>
                </div>
            </section>

            <!-- TAB 3: SIMULASI STOK MANUAL -->
            <section class="ar-screen" id="s-simulasi" hidden>
                <div class="ar-sim-grid">
                    <div class="ar-card" style="margin-bottom:0;">
                        <h2 class="ar-card-title" style="margin-bottom:12px;">Simulasi stok manual</h2>

                        <div class="ar-form-2col">
                            <div>
                                <label class="ar-label" for="arSimProd" style="margin-top:0;">Menu</label>
                                <select id="arSimProd" class="ar-select"></select>
                            </div>
                            <div>
                                <label class="ar-label" for="arSimIsi" style="margin-top:0;">Isi per paket</label>
                                <select id="arSimIsi" class="ar-select"></select>
                            </div>
                        </div>

                        <label class="ar-label">Cara input stok</label>
                        <div class="ar-seg" id="arSimModeSeg">
                            <button type="button" class="ar-chip" data-mode="form" aria-pressed="true">Input bahan</button>
                            <button type="button" class="ar-chip" data-mode="text" aria-pressed="false">Teks bebas</button>
                        </div>

                        <div id="arSimFormBox">
                            <div class="ar-sim-rows" id="arSimRows"></div>
                            <button type="button" class="ar-btn-outline" id="arSimAddRow">
                                <i class="bi bi-plus-circle"></i><span>Tambah bahan</span>
                            </button>
                        </div>

                        <div id="arSimTextBox" hidden>
                            <textarea id="arSimText" class="ar-textarea" placeholder="Contoh: Stok saya daging ayam 2 kg, kulit dimsum 150 pcs"></textarea>
                            <div class="ar-chips" id="arSimExamples" style="margin-top:8px;">
                                <button type="button" class="ar-chip" data-ex="Stok saya daging ayam 2 kg, kulit dimsum 150 pcs">Ayam 2 kg + Kulit 150 pcs</button>
                                <button type="button" class="ar-chip" data-ex="Stok saya daging ayam 500 gram, kulit dimsum 80 pcs">Ayam 500 g + Kulit 80 pcs</button>
                            </div>
                        </div>

                        <button type="button" class="ar-btn" id="arSimRun">
                            <i class="bi bi-play-fill"></i><span>Hitung Simulasi Produksi</span>
                        </button>
                    </div>

                    <div id="arSimResult">
                        <div class="ar-card ar-empty" style="margin-bottom:0;">
                            Pilih menu dan masukkan jumlah stok bahan secara manual, lalu klik <strong>Hitung Simulasi Produksi</strong> untuk melihat kapasitas maksimal paket &amp; pcs serta membuka chat Simulasi Stok.
                        </div>
                    </div>
                </div>
            </section>

            <!-- TAB 4: STOK BAHAN -->
            <section class="ar-screen" id="s-stok" hidden>
                <div class="ar-bar-row">
                    <div class="ar-chips" id="arStokFilterChips">
                        <button type="button" class="ar-chip" data-sf="" aria-pressed="true">Semua Bahan</button>
                        <button type="button" class="ar-chip" data-sf="low" aria-pressed="false">Menipis</button>
                        <button type="button" class="ar-chip" data-sf="ok" aria-pressed="false">Aman</button>
                    </div>
                    <div class="ar-search-box">
                        <i class="bi bi-search ar-search-ico"></i>
                        <input type="text" id="arStokSearch" class="ar-search-input"
                               placeholder="Cari bahan baku..." oninput="renderStok()">
                    </div>
                </div>
                <div id="arStok"></div>
            </section>

        </div>

        <!-- KOLOM KANAN: CHAT DIMSY TERPISAH PER FUNGSI TAB -->
        <aside class="ar-chat-col">
            <?= $this->include('layout/agent_chat_box') ?>
        </aside>
    </div>

    <!-- MODAL PANDUAN MINIMALIS: AGENT RECIPE -->
    <div id="arGuideModal" class="ar-modal-backdrop" hidden onclick="if(event.target===this) tutupModalPanduanAgent()">
        <div class="ar-modal" role="dialog" aria-modal="true" aria-labelledby="arGuideTitle">
            <div class="ar-modal-head">
                <div>
                    <h2 id="arGuideTitle" class="ar-modal-title">Panduan Agent Recipe</h2>
                    <p class="ar-modal-sub">Ringkasan kapasitas produksi, takaran resep, dan simulasi stok manual.</p>
                </div>
                <button type="button" class="ar-modal-close" onclick="tutupModalPanduanAgent()" aria-label="Tutup panduan">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="ar-modal-tabs" role="tablist">
                <button type="button" class="ar-modal-tab" data-gtab="cara" aria-selected="true" onclick="pilihTabPanduan('cara')">Fitur</button>
                <button type="button" class="ar-modal-tab" data-gtab="contoh" aria-selected="false" onclick="pilihTabPanduan('contoh')">Contoh Cepat</button>
                <button type="button" class="ar-modal-tab" data-gtab="aturan" aria-selected="false" onclick="pilihTabPanduan('aturan')">Aturan</button>
            </div>

            <div class="ar-modal-body">

                <!-- Sub-tab 1: Fitur -->
                <div class="ar-guide-pane" id="gp-ar-cara">
                    <div class="ar-guide-grid">
                        <div class="ar-guide-box">
                            <span class="ar-guide-ico"><i class="bi bi-grid"></i></span>
                            <h4>Menu Hari Ini</h4>
                            <p>Lihat kapasitas maksimal paket tiap menu dari stok gudang saat ini. Klik kartu untuk langsung atur produksi.</p>
                        </div>
                        <div class="ar-guide-box">
                            <span class="ar-guide-ico"><i class="bi bi-calculator"></i></span>
                            <h4>Produksi</h4>
                            <p>Masukkan target paket atau pcs untuk hitung takaran bahan, cek kelayakan stok, dan buka resep standar.</p>
                        </div>
                        <div class="ar-guide-box">
                            <span class="ar-guide-ico"><i class="bi bi-sliders"></i></span>
                            <h4>Simulasi Stok</h4>
                            <p>Uji kapasitas produksi dari stok manual (via form atau teks bebas) tanpa mengubah stok gudang asli.</p>
                        </div>
                        <div class="ar-guide-box">
                            <span class="ar-guide-ico"><i class="bi bi-box-seam"></i></span>
                            <h4>Stok Bahan</h4>
                            <p>Pantau seluruh bahan baku dan saring cepat mana yang sudah turun di bawah batas minimum.</p>
                        </div>
                    </div>
                    <div class="ar-guide-tip">
                        <i class="bi bi-lightbulb-fill"></i>
                        <span><strong>Tips:</strong> Setiap tab memiliki ruang chat Dimsy sendiri—tab <strong>Menu Hari Ini</strong> &amp; <strong>Stok Bahan</strong> langsung siap ditanya, sedangkan <strong>Produksi</strong> &amp; <strong>Simulasi Stok</strong> terbuka setelah form dijalankan.</span>
                    </div>
                </div>

                <!-- Sub-tab 2: Contoh Cepat -->
                <div class="ar-guide-pane" id="gp-ar-contoh" hidden>
                    <div class="ar-ex-list">
                        <div class="ar-example-card">
                            <div>
                                <h4>Hitung kebutuhan bahan untuk 20 paket</h4>
                                <div class="ar-ex-path">Produksi &rarr; Jumlah paket &rarr; 20 paket &rarr; Cek Kelayakan</div>
                            </div>
                            <button type="button" class="ar-try-btn" onclick="cobaContohResep('produksi_20')">Coba &rarr;</button>
                        </div>

                        <div class="ar-example-card">
                            <div>
                                <h4>Simulasi dari stok Ayam 2 kg &amp; Kulit 150 pcs</h4>
                                <div class="ar-ex-path">Simulasi Stok &rarr; Teks bebas &rarr; Hitung Kapasitas</div>
                            </div>
                            <button type="button" class="ar-try-btn" onclick="cobaContohResep('simulasi_manual')">Coba &rarr;</button>
                        </div>

                        <div class="ar-example-card">
                            <div>
                                <h4>Pantau daftar bahan baku yang menipis</h4>
                                <div class="ar-ex-path">Stok Bahan &rarr; Filter Menipis</div>
                            </div>
                            <button type="button" class="ar-try-btn" onclick="cobaContohResep('stok_menipis')">Coba &rarr;</button>
                        </div>
                    </div>

                    <div class="ar-prompt-sec">
                        <div class="ar-prompt-lbl">Contoh tanya di Chat Agent Recipe (klik untuk salin):</div>
                        <div class="ar-prompt-chips">
                            <button type="button" class="ar-prompt-chip" onclick="salinPromptResep(this, 'Menu apa saja yang kapasitas produksinya paling banyak hari ini?')">
                                <i class="bi bi-clipboard"></i><span>Menu Hari Ini: Kapasitas terbanyak</span>
                            </button>
                            <button type="button" class="ar-prompt-chip" onclick="salinPromptResep(this, 'Apa saja bahan dan takaran standar untuk menu yang sedang aku pilih ini?')">
                                <i class="bi bi-clipboard"></i><span>Produksi: Takaran resep menu ini</span>
                            </button>
                            <button type="button" class="ar-prompt-chip" onclick="salinPromptResep(this, 'Stok saya daging ayam 2 kg dan kulit dimsum 150 pcs, bisa buat dimsum berapa?')">
                                <i class="bi bi-clipboard"></i><span>Simulasi: Ayam 2 kg + Kulit 150 pcs</span>
                            </button>
                            <button type="button" class="ar-prompt-chip" onclick="salinPromptResep(this, 'Bahan baku apa saja yang stoknya sedang menipis di bawah batas minimum?')">
                                <i class="bi bi-clipboard"></i><span>Stok Bahan: Daftar bahan menipis</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Sub-tab 3: Aturan -->
                <div class="ar-guide-pane" id="gp-ar-aturan" hidden>
                    <div class="ar-rule-list">
                        <div class="ar-rule-row">
                            <span class="ar-badge ar-ok">Layak &amp; Aman</span>
                            <span>Stok mencukupi &amp; seluruh bahan tetap di atas batas minimum</span>
                        </div>
                        <div class="ar-rule-row">
                            <span class="ar-badge ar-warn">Layak (Perlu Restok)</span>
                            <span>Bisa dibuat, tapi sebagian bahan akan turun di bawah minimum</span>
                        </div>
                        <div class="ar-rule-row">
                            <span class="ar-badge ar-bad">Stok Belum Cukup</span>
                            <span>Ada bahan kurang; sistem tampilkan batas maksimal &amp; pembatasnya</span>
                        </div>
                    </div>

                    <div class="ar-formula-grid">
                        <div class="ar-formula-box">
                            <strong>Bahan Pembatas (Limiting)</strong>
                            Bahan dengan kapasitas paket paling sedikit menentukan batas maksimal produksi menu.
                        </div>
                        <div class="ar-formula-box">
                            <strong>Konversi Pcs &amp; Kemasan</strong>
                            Input total pcs otomatis dikonversi ke paket; kebutuhan kemasan dibulatkan ke atas.
                        </div>
                    </div>
                </div>

            </div>

            <div class="ar-modal-foot">
                <span>Mengacu pada resep standar &amp; stok gudang aktif</span>
                <a href="javascript:void(0)" onclick="fokusKeChatResep()">Tanya di Chat Agent Recipe &rarr;</a>
            </div>
        </div>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
const $ = (s) => document.querySelector(s);
const nf = new Intl.NumberFormat("id-ID", { maximumFractionDigits: 2 });
const fmtN = (x) => (x === null || x === undefined) ? "-" : nf.format(x);
const esc = (s) => String(s ?? "").replace(/[&<>"]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));

function bukaModalDataSistem() { window.location.href = "/data-sistem"; }

function bukaModalPanduanAgent(tab = "cara") {
    pilihTabPanduan(tab);
    $("#arGuideModal").hidden = false;
    document.body.style.overflow = "hidden";
}

function tutupModalPanduanAgent() {
    $("#arGuideModal").hidden = true;
    document.body.style.overflow = "";
}

function fokusKeChatResep() {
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
    document.querySelectorAll(".ar-modal-tab").forEach((b) => {
        b.setAttribute("aria-selected", String(b.dataset.gtab === tab));
    });
    document.querySelectorAll(".ar-guide-pane").forEach((p) => {
        p.hidden = p.id !== "gp-ar-" + tab;
    });
}

function cobaContohResep(skenario) {
    tutupModalPanduanAgent();

    if (skenario === "produksi_20") {
        unit = "paket";
        document.querySelectorAll("#arUnitSeg .ar-chip").forEach((x) => {
            x.setAttribute("aria-pressed", String(x.dataset.u === "paket"));
        });
        renderQuick();
        $("#arQty").value = 20;
        go("produksi");
        if (products.length) refresh(true);
        return;
    }

    if (skenario === "simulasi_manual") {
        simMode = "text";
        document.querySelectorAll("#arSimModeSeg .ar-chip").forEach((x) => {
            x.setAttribute("aria-pressed", String(x.dataset.mode === "text"));
        });
        $("#arSimFormBox").hidden = true;
        $("#arSimTextBox").hidden = false;
        $("#arSimText").value = "Stok saya daging ayam 2 kg, kulit dimsum 150 pcs";
        go("simulasi");
        runSimulasi();
        return;
    }

    if (skenario === "stok_menipis") {
        stokFilter = "low";
        document.querySelectorAll("#arStokFilterChips .ar-chip").forEach((x) => {
            x.setAttribute("aria-pressed", String(x.dataset.sf === "low"));
        });
        $("#arStokSearch").value = "";
        go("stok");
    }
}

function salinPromptResep(btn, teks) {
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
    if (e.key === "Escape" && !$("#arGuideModal").hidden) tutupModalPanduanAgent();
});

let products = [];
let overview = [];
let stock = [];
let unit = "paket";
let timer = null;
let F = null;
let REC = null;
let serie = "";
let stokFilter = "";
let groups = new Map();

/* ---------- Inisialisasi 4 Ruang Chat Terpisah Per Fungsi Tab ---------- */
DimsyAgentChat.initModes({
    agentKey: "recipe",
    defaultMode: "beranda",
    modes: {
        beranda: {
            featureKey: "beranda",
            agentName: "Menu Hari Ini",
            subtitle: "Khusus kapasitas produksi menu hari ini & bahan pembatasnya",
            lockMessage: "Memuat kapasitas produksi Menu Hari Ini…",
            placeholder: "Tanyakan kapasitas produksi menu hari ini…",
            welcomeMessage: "Halo Owner! Dimsy sudah cek kapasitas produksi seluruh menu hari ini dari stok gudang. Mau cek menu mana yang paling siap dibuat?",
            prompts: [
                "Menu apa saja yang kapasitas produksinya paling banyak hari ini?",
                "Bahan baku apa yang paling sering jadi pembatas produksi hari ini?",
                "Berapa paket maksimal Dimsum Original Premium isi 6 pcs yang bisa dibuat hari ini?"
            ]
        },
        produksi: {
            featureKey: "produksi",
            agentName: "Produksi",
            subtitle: "Khusus takaran resep standar, kebutuhan bahan & kelayakan target",
            lockMessage: "Atur menu dan target jumlah di kiri lalu klik <strong>Hitung Kebutuhan &amp; Kelayakan</strong> dulu ya untuk membuka chat <strong>Produksi</strong>.",
            placeholder: "Tanyakan takaran resep atau kebutuhan bahan…",
            welcomeMessage: "Halo Owner! Dimsy sudah baca rencana produksi dan kebutuhan bahan di sebelah kiri. Mau cek takaran atau uji target jumlah lain?",
            prompts: [
                "Apa saja bahan dan takaran standar untuk menu yang sedang aku pilih ini?",
                "Kalau target produksinya dinaikkan jadi 50 paket, apakah stok gudang masih cukup?",
                "Bahan apa yang paling dulu habis kalau aku produksi menu ini dalam jumlah banyak?"
            ]
        },
        simulasi: {
            featureKey: "simulasi",
            agentName: "Simulasi Stok",
            subtitle: "Khusus simulasi kapasitas produksi dari stok bahan manual",
            lockMessage: "Masukkan stok bahan manual di kiri lalu klik <strong>Hitung Simulasi Produksi</strong> dulu ya untuk membuka chat <strong>Simulasi Stok</strong>.",
            placeholder: "Tanyakan hasil simulasi stok manual ini…",
            welcomeMessage: "Halo Owner! Dimsy sudah terima hasil simulasi stok manual di sebelah kiri. Mau uji tambahan bahan atau menu lainnya?",
            prompts: [
                "Dari hasil simulasi stok manual ini, bahan mana yang paling membatasi produksi?",
                "Kalau stok daging ayamnya ditambah 1 kg lagi, bisa nambah jadi berapa paket?",
                "Bahan pelengkap apa saja yang tetap harus disiapkan selain bahan yang aku masukkan tadi?"
            ]
        },
        stok: {
            featureKey: "stok",
            agentName: "Stok Bahan",
            subtitle: "Khusus daftar stok bahan baku, bahan menipis & prioritas belanja",
            lockMessage: "Memuat daftar Stok Bahan baku…",
            placeholder: "Tanyakan status stok bahan baku…",
            welcomeMessage: "Halo Owner! Dimsy sudah baca daftar stok bahan baku di sebelah kiri. Mau cek bahan mana yang menipis atau perlu dibelanjakan duluan?",
            prompts: [
                "Bahan baku apa saja yang stoknya sedang menipis di bawah batas minimum?",
                "Bahan apa yang paling mendesak untuk segera dibelanjakan sebelum produksi?",
                "Berapa stok daging ayam dan kulit dimsum yang tersedia saat ini?"
            ]
        }
    }
});

async function api(url, body) {
    try {
        const res = await fetch(url, body ? {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(body)
        } : undefined);
        if (!res.ok) throw new Error("server menjawab " + res.status);
        return await res.json();
    } catch (e) {
        return {
            status: "error",
            error: { message: "Tidak bisa menghubungi server (" + e.message + "). Pastikan server CodeIgniter & MySQL XAMPP aktif." }
        };
    }
}

/* ---------- Navigasi 4 Tab ---------- */
function go(t) {
    document.querySelectorAll(".ar-screen").forEach((s) => (s.hidden = s.id !== "s-" + t));
    document.querySelectorAll("#arTabs button").forEach((b) => {
        if (b.dataset.go !== t) b.removeAttribute("aria-current");
        else b.setAttribute("aria-current", "page");
    });
    DimsyAgentChat.switchMode(t);
    if (t === "simulasi" && !simInitDone && products.length) initSimulasiTab();
    if (t === "stok") renderStok();
    window.scrollTo({ top: 0, behavior: "smooth" });
}
$("#arTabs").onclick = (e) => {
    const b = e.target.closest("[data-go]");
    if (b) go(b.dataset.go);
};

/* ---------- Header Ringkasan & Catatan Dimsy ---------- */
const statusOf = (m) => (m.max_paket === 0 ? ["ar-bad", "Belum bisa"] : ["ar-ok", "Bisa dibuat"]);

function renderHello() {
    const c = { "ar-ok": 0, "ar-bad": 0 };
    const lim = {};
    overview.forEach((m) => {
        c[statusOf(m)[0]]++;
        if (m.max_paket > 0) {
            m.limiting.forEach((l) => (lim[l] = (lim[l] || 0) + 1));
        }
    });
    const top = Object.entries(lim).sort((a, b) => b[1] - a[1])[0];
    const low = stock.filter((s) => s.stock !== null && s.stock < s.minimum).length;

    $("#arSummaryPill").innerHTML = `
        <span><strong>${overview.length}</strong> menu</span>
        <span class="ar-sum-sep"></span>
        <span><strong style="color:#047857;">${c["ar-ok"]}</strong> bisa dibuat</span>
        <span class="ar-sum-sep"></span>
        <span><strong style="color:${low ? "#c81e1e" : "#047857"};">${low}</strong> bahan menipis</span>
    `;

    $("#arDimsyNote").innerHTML =
        `<strong>${c["ar-ok"]} dari ${overview.length} menu</strong> bisa diproduksi` +
        (low ? `, <strong>${low} bahan</strong> di bawah minimum` : ", semua stok aman") +
        (top ? ` &bull; Pembatas utama: <strong>${esc(top[0])}</strong> (${top[1]} menu)` : "");
}

/* ---------- TAB 1: MENU HARI INI ---------- */
function renderMenus() {
    const ser = [...new Set(overview.map((m) => m.series))];
    $("#arSeriesChips").innerHTML = ["", ...ser].map((s) => {
        const cnt = s ? overview.filter((m) => m.series === s).length : overview.length;
        return `<button type="button" class="ar-chip" data-ser="${esc(s)}" aria-pressed="${s === serie}">${s ? esc(s) : "Semua"} (${cnt})</button>`;
    }).join("");

    const q = ($("#arMenuSearch").value || "").trim().toLowerCase();
    const list = overview.filter((m) => {
        if (serie && m.series !== serie) return false;
        if (q && !(m.name.toLowerCase().includes(q) || m.series.toLowerCase().includes(q))) return false;
        return true;
    });

    if (!list.length) {
        $("#arMenus").innerHTML = `<div class="ar-card ar-empty" style="grid-column:1/-1;">Menu tidak ditemukan.</div>`;
        return;
    }

    $("#arMenus").innerHTML = list.map((m) => {
        const [cls, txt] = statusOf(m);
        return `
            <button type="button" class="ar-menu-card" data-pid="${esc(m.product_id)}">
                <span class="ar-menu-name">${esc(m.name)}</span>
                <span class="ar-menu-sub">isi ${m.yield_pcs} pcs &bull; ${esc(m.series)}</span>
                <div class="ar-menu-big">${fmtN(m.max_paket)} <span>paket</span></div>
                <span class="ar-badge ${cls}">${txt}</span>
                <div class="ar-menu-foot">
                    <div>${m.max_paket ? "Dibatasi" : "Habis"}: <strong>${esc(m.limiting.join(", "))}</strong></div>
                    ${m.low.length ? `<div class="ar-menu-low">Menipis: ${esc(m.low.join(", "))}</div>` : ""}
                </div>
            </button>
        `;
    }).join("");
}

$("#arSeriesChips").onclick = (e) => {
    const c = e.target.closest("[data-ser]");
    if (c) { serie = c.dataset.ser; renderMenus(); }
};
$("#arMenus").onclick = (e) => {
    const c = e.target.closest("[data-pid]");
    if (c) { selectProduct(c.dataset.pid); go("produksi"); refresh(true); }
};

/* ---------- Dropdown Menu & Isi ---------- */
const gkey = (p) => p.series + "|" + p.name;

function buildGroups() {
    groups = new Map();
    products.forEach((p) => {
        const k = gkey(p);
        if (!groups.has(k)) groups.set(k, { key: k, series: p.series, name: p.name, variants: [] });
        groups.get(k).variants.push(p);
    });
    groups.forEach((g) => g.variants.sort((a, b) => a.yield_pcs - b.yield_pcs));
    const bySer = {};
    groups.forEach((g) => (bySer[g.series] = bySer[g.series] || []).push(g));
    $("#arProd").innerHTML = Object.entries(bySer)
        .map(([s, list]) => `<optgroup label="${esc(s)}">${list.map((g) => `<option value="${esc(g.key)}">${esc(g.name)}</option>`).join("")}</optgroup>`)
        .join("");
}

const grp = () => groups.get($("#arProd").value);

function buildIsi(sel) {
    const g = grp();
    if (!g) return;
    $("#arIsi").innerHTML = g.variants
        .map((v) => `<option value="${esc(v.product_id)}">isi ${v.yield_pcs} pcs${v.package && v.package !== "-" ? " (Paket " + esc(v.package) + ")" : ""}</option>`)
        .join("");
    if (sel) $("#arIsi").value = sel;
}

function effIsi() {
    const g = grp();
    if (!g) return 0;
    const v = g.variants.find((x) => x.product_id === $("#arIsi").value);
    return v ? v.yield_pcs : 0;
}

function selectProduct(pid) {
    const p = products.find((x) => x.product_id === pid);
    if (p) { $("#arProd").value = gkey(p); buildIsi(pid); }
}

const baseParam = () => ({ product_id: $("#arIsi").value });

function renderQuick() {
    const vals = unit === "paket" ? [10, 20, 50, 100] : [50, 100, 200, 500];
    $("#arQuick").innerHTML =
        vals.map((x) => `<button type="button" class="ar-chip" data-v="${x}">${x}</button>`).join("") +
        `<button type="button" class="ar-chip" data-max="1">Maksimal</button>`;
}

function updateConv() {
    const q = parseFloat($("#arQty").value);
    const i = effIsi();
    let t = "";
    if (q > 0 && i > 0) {
        if (unit === "paket") {
            t = `= ${fmtN(q * i)} pcs (${fmtN(q)} paket × isi ${i})`;
        } else {
            const k = q / i;
            t = Number.isInteger(k)
                ? `= ${fmtN(k)} paket isi ${i}`
                : `≈ ${fmtN(Math.round(k * 100) / 100)} paket isi ${i}; kemasan dibulatkan ke atas`;
        }
    }
    $("#arConv").textContent = t;
}

/* ---------- TAB 2: RENCANA PRODUKSI ---------- */
async function refresh(unlockChat = true) {
    updateConv();
    const q = parseFloat($("#arQty").value);
    const b = baseParam();
    if (!(q > 0)) {
        $("#arResult").innerHTML = `<div class="ar-card ar-empty" style="margin-bottom:0;">Isi jumlah yang mau dibuat terlebih dahulu.</div>`;
        return;
    }
    $("#arResult").innerHTML = `<div class="ar-card" style="margin-bottom:0;">${dimsyLoading("Menghitung kebutuhan bahan & kelayakan stok…")}</div>`;
    const [rec, feas] = await Promise.all([
        api("/api/resep/structured", { intent: "recipe", ...b }),
        api("/api/resep/structured", { intent: "feasibility", ...b, target_qty: q, target_unit: unit })
    ]);
    REC = rec;
    F = feas;
    renderResult(unlockChat);
}

function renderResult(unlockChat = false) {
    if (!F || F.status !== "ok") {
        $("#arResult").innerHTML = `<div class="ar-card ar-err" style="margin-bottom:0;">${esc((F && F.error && F.error.message) || "Gagal memuat hasil.")}</div>`;
        return;
    }

    const d = F.data;
    const T = d.table;
    const tp = d.target_unit === "pcs" ? d.target_qty / d.yield_pcs : d.target_qty;
    const limN = d.limiting.map((l) => l.ingredient).join(", ");
    const badgeCls = d.target_feasible ? (d.max_paket_keep_minimum >= tp ? "ar-ok" : "ar-warn") : "ar-bad";
    const badgeTxt = d.target_feasible ? (d.max_paket_keep_minimum >= tp ? "Layak & Aman" : "Layak (Perlu Restok)") : "Stok Belum Cukup";

    if (unlockChat) {
        DimsyAgentChat.unlock(
            `Rencana produksi ${d.label}, target ${fmtN(d.target_qty)} ${d.target_unit}, status ${badgeTxt}, maks ${fmtN(d.max_paket)} paket (${fmtN(d.max_pcs)} pcs), pembatas utama: ${limN}.`,
            "produksi"
        );
    }

    const title = d.target_feasible
        ? `Bahan cukup untuk ${fmtN(d.target_qty)} ${esc(d.target_unit)}`
        : `Bahan belum cukup untuk ${fmtN(d.target_qty)} ${esc(d.target_unit)}`;

    const sub = d.target_feasible
        ? (badgeCls === "ar-warn"
            ? "Bisa diproduksi, namun beberapa bahan akan turun di bawah stok minimum. Cek catatan asisten di bawah."
            : "Seluruh bahan tersedia dan stok minimum gudang tetap terjaga.")
        : `Kapasitas maksimal saat ini ${fmtN(d.max_paket)} paket (${fmtN(d.max_pcs)} pcs). Bahan pembatas utama: ${esc(limN)}.`;

    const sorted = [...T].sort((a, b) =>
        ((b.stock === null || b.stock < b.target_need) - (a.stock === null || a.stock < a.target_need)) ||
        ((a.max_paket_from_this ?? 0) - (b.max_paket_from_this ?? 0))
    );

    const rowsHtml = sorted.map((t) => {
        const kurang = t.stock === null || t.stock < t.target_need;
        return `
            <div class="ar-row">
                <div>
                    <span class="ar-row-name">${esc(t.ingredient)}</span>
                    <span class="ar-row-sub">Butuh ${fmtN(t.target_need)} ${esc(t.unit)} &bull; stok ${fmtN(t.stock)} ${esc(t.unit)}</span>
                </div>
                <div class="ar-row-right">
                    <span class="ar-pill ${kurang ? "ar-bad" : "ar-ok"}">${kurang ? "Kurang " + fmtN(t.target_need - (t.stock || 0)) : "Cukup"}</span>
                </div>
            </div>
        `;
    }).join("");

    const orderSev = { KRITIS: 0, PERINGATAN: 1, INFO: 2 };
    const notesHtml = [...d.findings]
        .sort((a, b) => (orderSev[a.severity] ?? 3) - (orderSev[b.severity] ?? 3))
        .map((f) => `<div class="ar-note ${esc(f.severity)}"><span class="ar-note-dot"></span><div>${esc(f.message)}</div></div>`)
        .join("");

    let lastGroup = "";
    const recHtml = (REC && REC.status === "ok")
        ? REC.data.lines.map((l) => {
            const hdr = l.group !== lastGroup ? `<div class="ar-rec-group">${esc(l.group)}</div>` : "";
            lastGroup = l.group;
            return hdr + `<div class="ar-row"><span style="font-size:0.82rem;">${esc(l.ingredient)}</span><span class="ar-row-right"><strong>${fmtN(l.qty)} ${esc(l.unit)}</strong></span></div>`;
        }).join("")
        : "";

    $("#arResult").innerHTML = `
        <div class="ar-hero-card">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                <span class="ar-badge ${badgeCls}">${badgeTxt}</span>
                <span class="ar-algo-pill">Maks ${fmtN(d.max_paket)} paket (${fmtN(d.max_pcs)} pcs)</span>
            </div>
            <h2 class="ar-verdict-title">${title}</h2>
            <p class="ar-verdict-desc">${sub}</p>
        </div>

        <div class="ar-card">
            <details class="ar-details" open>
                <summary>Catatan asisten (${d.findings.length})</summary>
                <div style="margin-top:6px;">${notesHtml || '<div class="ar-row-sub">Tidak ada peringatan khusus.</div>'}</div>
            </details>
        </div>

        <div class="ar-card">
            <h3 class="ar-card-title">Bahan yang dibutuhkan</h3>
            ${rowsHtml}
        </div>

        <div class="ar-card" style="margin-bottom:0;">
            <details class="ar-details">
                <summary>Resep standar (1 paket = ${d.yield_pcs} pcs)</summary>
                <p class="ar-row-sub" style="margin:6px 0 4px 0;">${esc(d.label)}</p>
                ${recHtml}
            </details>
        </div>
    `;
}

const later = () => { clearTimeout(timer); timer = setTimeout(() => refresh(true), 300); };
$("#arProd").addEventListener("change", () => { buildIsi(); later(); });
$("#arIsi").addEventListener("change", later);
$("#arQty").addEventListener("input", later);

const stepSize = () => (unit === "pcs" ? Math.max(1, effIsi()) : 1);
$("#arMinus").onclick = () => {
    const s = stepSize();
    $("#arQty").value = Math.max(s, (parseFloat($("#arQty").value) || s) - s);
    later();
};
$("#arPlus").onclick = () => {
    const s = stepSize();
    $("#arQty").value = (parseFloat($("#arQty").value) || 0) + s;
    later();
};
$("#arUnitSeg").onclick = (e) => {
    const c = e.target.closest("[data-u]");
    if (!c) return;
    unit = c.dataset.u;
    document.querySelectorAll("#arUnitSeg .ar-chip").forEach((x) => x.setAttribute("aria-pressed", String(x === c)));
    renderQuick();
    later();
};
$("#arQuick").onclick = async (e) => {
    const c = e.target.closest(".ar-chip");
    if (!c) return;
    if (c.dataset.v) { $("#arQty").value = c.dataset.v; later(); return; }
    const r = await api("/api/resep/structured", { intent: "feasibility", ...baseParam() });
    if (r.status === "ok") {
        unit = "paket";
        document.querySelectorAll("#arUnitSeg .ar-chip").forEach((x) => x.setAttribute("aria-pressed", String(x.dataset.u === "paket")));
        renderQuick();
        $("#arQty").value = Math.max(1, r.data.max_paket);
        refresh(true);
    }
};

/* ---------- TAB 3: SIMULASI STOK MANUAL ---------- */
let simMode = "form";
let simInitDone = false;
let simRecipeLines = [];

function simUnitOptions(baseUnit) {
    const u = String(baseUnit || "").toLowerCase().trim();
    if (["gram", "gr", "g", "kg", "kilogram"].includes(u)) return ["gram", "kg"];
    if (["ml", "liter", "l"].includes(u)) return ["ml", "liter"];
    return [baseUnit || "pcs"];
}

function buildSimGroups() {
    const bySer = {};
    groups.forEach((g) => (bySer[g.series] = bySer[g.series] || []).push(g));
    $("#arSimProd").innerHTML = Object.entries(bySer)
        .map(([s, list]) => `<optgroup label="${esc(s)}">${list.map((g) => `<option value="${esc(g.key)}">${esc(g.name)}</option>`).join("")}</optgroup>`)
        .join("");
}

function buildSimIsi(sel) {
    const g = groups.get($("#arSimProd").value);
    if (!g) return;
    $("#arSimIsi").innerHTML = g.variants
        .map((v) => `<option value="${esc(v.product_id)}">isi ${v.yield_pcs} pcs${v.package && v.package !== "-" ? " (Paket " + esc(v.package) + ")" : ""}</option>`)
        .join("");
    if (sel) $("#arSimIsi").value = sel;
}

function simIngSelectHtml(selectedId) {
    const recIds = new Set(simRecipeLines.map((l) => l.ingredient_id));
    const recOpts = simRecipeLines.map((l) =>
        `<option value="${esc(l.ingredient_id)}" ${l.ingredient_id === selectedId ? "selected" : ""}>${esc(l.ingredient)} (${esc(l.unit)})</option>`
    ).join("");
    const otherOpts = stock
        .filter((s) => !recIds.has(s.ingredient_id))
        .sort((a, b) => a.name.localeCompare(b.name))
        .map((s) => `<option value="${esc(s.ingredient_id)}" ${s.ingredient_id === selectedId ? "selected" : ""}>${esc(s.name)} (${esc(s.unit)})</option>`)
        .join("");
    return `${recOpts ? `<optgroup label="Bahan pada resep ini">${recOpts}</optgroup>` : ""}${otherOpts ? `<optgroup label="Bahan lainnya">${otherOpts}</optgroup>` : ""}`;
}

function addSimRow(ingredientId = "", qty = "", unitVal = "") {
    const st = stock.find((s) => s.ingredient_id === ingredientId) || simRecipeLines[0] || stock[0];
    const chosenId = ingredientId || (st ? st.ingredient_id : "");
    const baseUnit = st ? st.unit : "gram";
    const units = simUnitOptions(baseUnit);
    const chosenUnit = unitVal && units.includes(unitVal) ? unitVal : units[0];

    const row = document.createElement("div");
    row.className = "ar-sim-row";
    row.innerHTML = `
        <select class="ar-select ar-sim-ing">${simIngSelectHtml(chosenId)}</select>
        <div class="ar-sim-subrow">
            <input type="number" class="ar-num-input ar-sim-qty" min="0" step="any" placeholder="Jumlah" value="${esc(qty)}">
            <select class="ar-select ar-sim-unit">${units.map((u) => `<option value="${esc(u)}" ${u === chosenUnit ? "selected" : ""}>${esc(u)}</option>`).join("")}</select>
            <button type="button" class="ar-sim-del" aria-label="Hapus baris">&times;</button>
        </div>
    `;

    const ingSel = row.querySelector(".ar-sim-ing");
    const unitSel = row.querySelector(".ar-sim-unit");
    ingSel.addEventListener("change", () => {
        const s = stock.find((x) => x.ingredient_id === ingSel.value);
        const uOpts = simUnitOptions(s ? s.unit : "pcs");
        unitSel.innerHTML = uOpts.map((u) => `<option value="${esc(u)}">${esc(u)}</option>`).join("");
    });
    row.querySelector(".ar-sim-del").addEventListener("click", () => {
        if ($("#arSimRows").children.length > 1) row.remove();
        else row.querySelector(".ar-sim-qty").value = "";
    });

    $("#arSimRows").appendChild(row);
}

async function loadSimRecipeLines(resetRows = false) {
    const pid = $("#arSimIsi").value;
    if (!pid) return;
    const res = await api("/api/resep/structured", { intent: "recipe", product_id: pid });
    simRecipeLines = (res && res.status === "ok" && res.data && Array.isArray(res.data.lines)) ? res.data.lines : [];

    if (resetRows || $("#arSimRows").children.length === 0) {
        $("#arSimRows").innerHTML = "";
        if (simRecipeLines.length >= 2) {
            addSimRow(simRecipeLines[0].ingredient_id, "", simUnitOptions(simRecipeLines[0].unit)[0]);
            addSimRow(simRecipeLines[1].ingredient_id, "", simUnitOptions(simRecipeLines[1].unit)[0]);
        } else if (simRecipeLines.length === 1) {
            addSimRow(simRecipeLines[0].ingredient_id, "", simUnitOptions(simRecipeLines[0].unit)[0]);
        } else {
            addSimRow();
        }
    } else {
        document.querySelectorAll("#arSimRows .ar-sim-ing").forEach((sel) => {
            const prev = sel.value;
            sel.innerHTML = simIngSelectHtml(prev);
        });
    }
}

async function initSimulasiTab() {
    simInitDone = true;
    await loadSimRecipeLines(true);
}

async function runSimulasi() {
    const pid = $("#arSimIsi").value;
    const payload = { product_id: pid };

    if (simMode === "form") {
        const items = [];
        document.querySelectorAll("#arSimRows .ar-sim-row").forEach((row) => {
            const bid = row.querySelector(".ar-sim-ing").value;
            const qty = parseFloat(row.querySelector(".ar-sim-qty").value);
            const u = row.querySelector(".ar-sim-unit").value;
            if (bid && qty > 0) items.push({ ingredient_id: bid, qty, unit: u });
        });
        if (!items.length) {
            $("#arSimResult").innerHTML = `<div class="ar-card ar-err" style="margin-bottom:0;">Masukkan minimal satu bahan dengan jumlah lebih dari 0.</div>`;
            return;
        }
        payload.manual_items = items;
    } else {
        const txt = ($("#arSimText").value || "").trim();
        if (!txt) {
            $("#arSimResult").innerHTML = `<div class="ar-card ar-err" style="margin-bottom:0;">Tuliskan daftar stok bahan Anda terlebih dahulu.</div>`;
            return;
        }
        payload.daftar_stok_teks = txt;
    }

    $("#arSimResult").innerHTML = `<div class="ar-card" style="margin-bottom:0;">${dimsyLoading("Menghitung kapasitas produksi dari stok manual…")}</div>`;
    const res = await api("/api/resep/simulate-manual", payload);
    renderSimResult(res);
}

function renderSimResult(res) {
    if (!res || res.status !== "ok") {
        $("#arSimResult").innerHTML = `<div class="ar-card ar-err" style="margin-bottom:0;">${esc((res && res.error && res.error.message) || "Gagal menghitung simulasi.")}</div>`;
        return;
    }
    const d = res.data;
    const limText = d.limiting.map((l) => `${l.ingredient} (${fmtN(l.available)} ${l.unit})`).join(", ");

    DimsyAgentChat.unlock(
        `Simulasi stok manual ${d.label}: maks ${fmtN(d.max_paket)} paket (${fmtN(d.max_pcs)} pcs), bahan pembatas utama: ${limText}.`,
        "simulasi"
    );

    const matchedHtml = d.matched.map((m) => `
        <div class="ar-row">
            <div>
                <span class="ar-row-name">${esc(m.ingredient)}</span>
                <span class="ar-row-sub">Tersedia ${fmtN(m.available)} ${esc(m.unit)} &bull; butuh ${fmtN(m.per_paket)} ${esc(m.unit)}/paket</span>
            </div>
            <div class="ar-row-right">
                <span class="ar-pill ${m.is_limiting ? (m.max_paket === 0 ? "ar-bad" : "ar-warn") : "ar-ok"}">
                    ${fmtN(m.max_paket)} pkt (${fmtN(m.max_pcs)} pcs)${m.is_limiting ? " &bull; Pembatas" : ""}
                </span>
            </div>
        </div>
    `).join("");

    const unmentionedHtml = d.unmentioned.map((u) => `
        <div class="ar-row">
            <span style="font-size:0.82rem;">${esc(u.ingredient)}</span>
            <span class="ar-row-right"><strong>${fmtN(u.per_paket)} ${esc(u.unit)}</strong> / paket</span>
        </div>
    `).join("");

    $("#arSimResult").innerHTML = `
        <div class="ar-hero-card">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                <span class="ar-badge ${d.max_paket > 0 ? "ar-ok" : "ar-bad"}">${d.max_paket > 0 ? "Bisa Diproduksi" : "Stok Tidak Cukup"}</span>
                <span class="ar-algo-pill">isi ${d.yield_pcs} pcs / paket</span>
            </div>
            <div class="ar-big-grad">${fmtN(d.max_paket)} paket (${fmtN(d.max_pcs)} pcs)</div>
            <p class="ar-verdict-desc">Bahan pembatas utama: <strong>${esc(limText)}</strong>.</p>
            <p class="ar-conv" style="margin-top:6px;">${esc(d.label)} &bull; Berasumsi bahan pelengkap dan kemasan lainnya mencukupi.</p>
        </div>

        <div class="ar-card" ${d.unmentioned.length ? "" : 'style="margin-bottom:0;"'}>
            <h3 class="ar-card-title">Perbandingan kecukupan bahan yang dimasukkan</h3>
            ${matchedHtml}
        </div>

        ${d.unmentioned.length ? `
            <div class="ar-card" style="margin-bottom:0;">
                <details class="ar-details">
                    <summary>Bahan lain pada resep (diasumsikan cukup, ${d.unmentioned.length})</summary>
                    <div style="margin-top:6px;">${unmentionedHtml}</div>
                </details>
            </div>
        ` : ""}
    `;
}

$("#arSimProd").addEventListener("change", () => { buildSimIsi(); loadSimRecipeLines(true); });
$("#arSimIsi").addEventListener("change", () => loadSimRecipeLines(false));
$("#arSimModeSeg").onclick = (e) => {
    const c = e.target.closest("[data-mode]");
    if (!c) return;
    simMode = c.dataset.mode;
    document.querySelectorAll("#arSimModeSeg .ar-chip").forEach((x) => x.setAttribute("aria-pressed", String(x === c)));
    $("#arSimFormBox").hidden = simMode !== "form";
    $("#arSimTextBox").hidden = simMode !== "text";
};
$("#arSimAddRow").onclick = () => addSimRow();
$("#arSimExamples").onclick = (e) => {
    const c = e.target.closest("[data-ex]");
    if (c) $("#arSimText").value = c.dataset.ex;
};
$("#arSimRun").onclick = runSimulasi;

/* ---------- TAB 4: STOK BAHAN ---------- */
$("#arStokFilterChips").onclick = (e) => {
    const c = e.target.closest("[data-sf]");
    if (!c) return;
    stokFilter = c.dataset.sf;
    document.querySelectorAll("#arStokFilterChips .ar-chip").forEach((x) => x.setAttribute("aria-pressed", String(x === c)));
    renderStok();
};

function renderStok() {
    const q = ($("#arStokSearch").value || "").trim().toLowerCase();
    const list = [...stock]
        .filter((s) => {
            const isLow = s.stock !== null && s.stock < s.minimum;
            if (stokFilter === "low" && !isLow) return false;
            if (stokFilter === "ok" && isLow) return false;
            if (q && !s.name.toLowerCase().includes(q)) return false;
            return true;
        })
        .sort((a, b) => ((b.stock < b.minimum) - (a.stock < a.minimum)) || a.name.localeCompare(b.name));

    if (!list.length) {
        $("#arStok").innerHTML = `<div class="ar-card ar-empty" style="margin-bottom:0;">Tidak ada bahan baku yang cocok.</div>`;
        return;
    }

    $("#arStok").innerHTML = `
        <div class="ar-card" style="margin-bottom:0;">
            ${list.map((s) => {
                const isLow = s.stock !== null && s.stock < s.minimum;
                const pct = s.minimum > 0 ? Math.min(100, (s.stock / (s.minimum * 2)) * 100) : 100;
                return `
                    <div class="ar-row">
                        <div style="flex:1; min-width:0;">
                            <span class="ar-row-name">${esc(s.name)}</span>
                            <span class="ar-row-sub">Stok ${fmtN(s.stock)} ${esc(s.unit)} &bull; minimum ${fmtN(s.minimum)} ${esc(s.unit)}</span>
                            <div class="ar-bar ${isLow ? "is-low" : ""}"><i style="width:${pct}%"></i></div>
                        </div>
                        <div class="ar-row-right">
                            <span class="ar-pill ${isLow ? "ar-warn" : "ar-ok"}">${isLow ? "Menipis" : "Aman"}</span>
                        </div>
                    </div>
                `;
            }).join("")}
        </div>
    `;
}

/* ---------- Inisialisasi ---------- */
(async () => {
    $("#arMenus").innerHTML = `<div class="ar-card" style="grid-column:1/-1;">${dimsyLoading("Memeriksa kapasitas menu hari ini…")}</div>`;
    const [ps, ov, st] = await Promise.all([
        api("/api/resep/products"),
        api("/api/resep/overview"),
        api("/api/resep/stock")
    ]);
    if (!Array.isArray(ps)) {
        $("#arDimsyNote").innerHTML = `<span class="ar-err">Data gagal dimuat. Pastikan MySQL XAMPP &amp; server aktif.</span>`;
        $("#arSummaryPill").innerHTML = `<span class="ar-err">Offline</span>`;
        $("#arMenus").innerHTML = `<div class="ar-card ar-empty ar-err" style="grid-column:1/-1;">Gagal memuat daftar menu.</div>`;
        return;
    }
    products = ps;
    overview = ov;
    stock = st;
    buildGroups();
    buildIsi();
    buildSimGroups();
    buildSimIsi();
    renderQuick();
    renderHello();
    renderMenus();

    const bisaBuat = overview.filter((m) => m.max_paket > 0).length;
    const lowCount = stock.filter((s) => s.stock !== null && s.stock < s.minimum).length;

    // Buka otomatis chat untuk tab Menu Hari Ini & Stok Bahan karena datanya sudah langsung tampil
    DimsyAgentChat.unlock(
        `Menampilkan kapasitas produksi ${overview.length} menu hari ini (${bisaBuat} bisa dibuat, ${lowCount} bahan baku menipis).`,
        "beranda"
    );
    DimsyAgentChat.unlock(
        `Menampilkan ${stock.length} bahan baku produksi (${lowCount} bahan di bawah batas minimum).`,
        "stok"
    );
})();
</script>
<?= $this->endSection() ?>