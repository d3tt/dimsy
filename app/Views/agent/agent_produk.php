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

    .ap-wrap {
        width: 100%;
        max-width: 1240px;
        margin: 0 auto;
        padding: 4px 0 42px 0;
    }

    /* Header Halaman */
    .ap-top-header { margin-bottom: 16px; }
    .ap-back-pill {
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
    .ap-back-pill:hover { color: var(--dy-red); border-color: #fdba74; background: #fff7ed; }

    .ap-title-line { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .ap-page-title {
        font-size: 1.78rem;
        font-weight: 700;
        color: var(--dy-ink);
        letter-spacing: -0.02em;
        margin: 0;
        line-height: 1.2;
    }
    .ap-page-title span {
        background: var(--dy-grad-brand);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .ap-algo-pill {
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
    .ap-guide-trigger {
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
    .ap-guide-trigger:hover {
        background: #0f9d76;
        border-color: #0f9d76;
        color: #ffffff;
        transform: translateY(-1px);
    }

    /* 1 Baris Catatan Dimsy Tanpa Kotak */
    .ap-dimsy-line {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 6px;
        font-size: 0.83rem;
        color: #57534e;
        line-height: 1.45;
    }
    .ap-dimsy-line img {
        width: 22px;
        height: 22px;
        object-fit: contain;
        flex-shrink: 0;
        transform-origin: center bottom;
    }
    .ap-dimsy-line:hover img {
        animation: dyTuing 0.85s cubic-bezier(0.28, 0.84, 0.42, 1) infinite;
    }
    .ap-dimsy-line strong { color: var(--dy-ink); font-weight: 600; }

    /* Baris Navigasi Tab (Kiri) + Kapsul Ringkasan (Kanan) */
    .ap-nav-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 18px;
        flex-wrap: wrap;
    }
    .ap-tabs {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        padding: 4px;
        border-radius: 50px;
        flex-wrap: wrap;
    }
    .ap-tab-btn {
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
    .ap-tab-btn:hover { color: var(--dy-red); background: #fff7ed; }
    .ap-tab-btn[aria-current="page"] {
        background: var(--dy-grad-brand);
        color: #ffffff;
        font-weight: 600;
        box-shadow: 0 5px 14px rgba(200, 30, 30, 0.2);
    }

    /* Kapsul Ringkasan Minimalis */
    .ap-summary-pill {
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
    .ap-summary-pill strong { color: var(--dy-ink); font-weight: 600; }
    .ap-sum-sep { width: 1px; height: 13px; background: #e8ddd0; display: inline-block; }

    /* Workspace 2 Kolom: Konten Agent (Kiri) + Kolom Chat Sticky (Kanan) */
    .ap-workspace {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 390px;
        gap: 20px;
        align-items: start;
    }
    .ap-main-col { min-width: 0; }
    .ap-chat-col {
        position: sticky;
        top: 84px;
        min-width: 0;
    }
    .ap-chat-col #dyAgentChatBox { margin-top: 0; }

    .ap-screen[hidden] { display: none !important; }

    /* Kartu Dasar Minimalis */
    .ap-card {
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 20px;
        padding: 18px 20px;
        margin-bottom: 14px;
    }

    /* Baris Filter & Pencarian */
    .ap-sec-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin: 0 0 14px 0;
        flex-wrap: wrap;
    }
    .ap-filter-tools { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

    .ap-search-box {
        position: relative;
        display: flex;
        align-items: center;
        width: 225px;
    }
    .ap-search-box.is-full { width: 100%; margin-bottom: 10px; }
    .ap-search-ico {
        position: absolute;
        left: 13px;
        color: var(--dy-orange);
        font-size: 0.85rem;
        pointer-events: none;
        display: flex;
        align-items: center;
    }
    .ap-search-input {
        width: 100%;
        font-size: 0.8rem;
        padding: 8px 30px 8px 36px;
        border: 1px solid var(--dy-border);
        border-radius: 50px;
        background: #ffffff;
        color: var(--dy-ink);
        outline: none;
        transition: border-color 0.16s ease;
    }
    .ap-search-input:focus { border-color: var(--dy-orange); }
    .ap-search-clear {
        position: absolute;
        right: 7px;
        border: none;
        background: #fff7ed;
        color: var(--dy-orange);
        width: 22px;
        height: 22px;
        border-radius: 50%;
        display: none;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .ap-search-clear.is-visible { display: flex; }
    .ap-search-clear:hover { background: #fee2e2; color: var(--dy-red); }

    .ap-price-select {
        font-size: 0.79rem;
        padding: 8px 14px;
        border: 1px solid var(--dy-border);
        border-radius: 50px;
        background: #ffffff;
        color: #292524;
        outline: none;
        cursor: pointer;
    }
    .ap-price-select:focus { border-color: var(--dy-orange); }

    /* Filter Chips */
    .ap-chips { display: flex; gap: 6px; flex-wrap: wrap; }
    .ap-chip {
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
    .ap-chip:hover { border-color: #fdba74; background: #fffaf5; color: var(--dy-orange); }
    .ap-chip[aria-pressed="true"] {
        background: var(--dy-grad-brand);
        border-color: transparent;
        color: #ffffff;
        font-weight: 600;
    }

    /* Grid 2 Kolom Card Katalog (Proporsional di Samping Panel Chat) */
    .ap-menu-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 13px; }
    .ap-menu-card {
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
    .ap-menu-card:hover {
        transform: translateY(-2px);
        border-color: #fb923c;
        box-shadow: 0 10px 22px rgba(200, 30, 30, 0.08);
    }
    .ap-menu-name { font-size: 0.9rem; font-weight: 600; color: var(--dy-ink); line-height: 1.3; }
    .ap-menu-sub { font-size: 0.74rem; color: var(--dy-muted); }
    .ap-menu-big { font-size: 1.36rem; font-weight: 700; color: var(--dy-ink); line-height: 1.15; margin: 4px 0 3px 0; }
    .ap-menu-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-top: 6px;
        padding-top: 8px;
        border-top: 1px solid var(--dy-line);
        font-size: 0.74rem;
        color: #57534e;
    }

    /* Badge Status */
    .ap-badge {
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
    .ap-ok { background: #ecfdf5; color: #047857; }
    .ap-warn { background: #fff7ed; color: #c2410c; }
    .ap-bad { background: #fef2f2; color: #b91c1c; }
    .ap-info { background: #f5f5f4; color: #57534e; }

    /* Layout Tab Diagnosis & Simulasi (Ringkas di Kolom Utama) */
    .ap-two-col { display: grid; grid-template-columns: 270px minmax(0, 1fr); gap: 14px; align-items: start; }
    .ap-sim-stack { display: flex; flex-direction: column; gap: 14px; }

    /* Daftar Pilih Produk */
    .ap-diag-list {
        display: flex;
        flex-direction: column;
        gap: 6px;
        max-height: 520px;
        overflow-y: auto;
        padding-right: 4px;
    }
    .ap-diag-list::-webkit-scrollbar { width: 5px; }
    .ap-diag-list::-webkit-scrollbar-thumb { background: #eadbc9; border-radius: 10px; }

    .ap-diag-item {
        width: 100%;
        text-align: left;
        background: #fffdfb;
        border: 1px solid var(--dy-border);
        border-radius: 13px;
        padding: 9px 11px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        transition: all 0.15s ease;
    }
    .ap-diag-item:hover { border-color: #fdba74; background: #fff8f0; }
    .ap-diag-item.is-selected { background: #fff5ee; border-color: var(--dy-orange); }
    .ap-diag-item-name { font-size: 0.79rem; font-weight: 600; color: var(--dy-ink); line-height: 1.3; }
    .ap-diag-item-sub { font-size: 0.7rem; color: var(--dy-muted); margin-top: 2px; }
    .ap-diag-item-right { text-align: right; flex-shrink: 0; }
    .ap-diag-item-qty { font-size: 0.75rem; font-weight: 600; color: var(--dy-ink); white-space: nowrap; }
    .ap-diag-item-gm { font-family: 'JetBrains Mono', monospace; font-size: 0.69rem; font-weight: 600; }

    /* Kartu Hero Bersih */
    .ap-hero-card {
        position: relative;
        overflow: hidden;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 20px;
        padding: 18px 20px 16px 20px;
        margin-bottom: 14px;
    }
    .ap-hero-card::before {
        content: "";
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3.5px;
        background: var(--dy-grad-brand);
    }
    .ap-hero-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 10px;
    }
    .ap-hero-badges { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .ap-hero-title { font-size: 1.2rem; font-weight: 700; color: var(--dy-ink); margin: 0 0 12px 0; line-height: 1.25; }

    .ap-insight-box {
        display: flex;
        align-items: flex-start;
        gap: 11px;
        background: #fcfaf8;
        border: 1px solid var(--dy-line);
        border-radius: 14px;
        padding: 11px 13px;
        margin-bottom: 13px;
    }
    .ap-insight-ico {
        width: 30px;
        height: 30px;
        border-radius: 10px;
        background: #fff3eb;
        color: var(--dy-orange);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
        flex-shrink: 0;
        margin-top: 1px;
    }
    .ap-insight-box.is-bad .ap-insight-ico { background: #fef2f2; color: var(--dy-red); }
    .ap-insight-box.is-ok .ap-insight-ico { background: #ecfdf5; color: #047857; }
    .ap-insight-lbl {
        font-size: 0.7rem;
        font-weight: 700;
        color: #57534e;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-bottom: 3px;
    }
    .ap-insight-text { font-size: 0.8rem; color: var(--dy-ink); line-height: 1.5; margin: 0; }

    .ap-hero-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        padding-top: 11px;
        border-top: 1px solid var(--dy-line);
    }
    .ap-hero-meta { font-size: 0.77rem; color: #57534e; display: flex; align-items: center; gap: 7px; flex-wrap: wrap; }
    .ap-hero-meta strong { color: var(--dy-ink); }

    .ap-btn-grad {
        border: none;
        border-radius: 50px;
        padding: 8px 15px;
        background: var(--dy-grad-brand);
        color: #ffffff;
        font-size: 0.77rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        white-space: nowrap;
        transition: opacity 0.16s ease;
    }
    .ap-btn-grad:hover { opacity: 0.92; }

    /* Strip Metrik 2x2 agar lega di samping panel chat */
    .ap-metric-strip {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 18px;
        padding: 14px 16px;
        margin-bottom: 14px;
    }
    .ap-metric-cell { padding: 4px 6px; }
    .ap-metric-lbl { font-size: 0.71rem; color: var(--dy-muted); margin-bottom: 3px; }
    .ap-metric-val { font-size: 1.05rem; font-weight: 700; color: var(--dy-ink); line-height: 1.2; }
    .ap-metric-sub { font-size: 0.69rem; color: #8c8279; margin-top: 2px; }

    /* Hero Rekomendasi Harga (Tab Simulasi) */
    .ap-sim-hero-grid { display: grid; grid-template-columns: 1.15fr 1fr; gap: 14px; align-items: center; }
    .ap-sim-price-big {
        font-size: 1.88rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        line-height: 1.1;
        background: var(--dy-grad-brand);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin: 4px 0 8px 0;
    }
    .ap-sim-pcs-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 0.74rem;
        font-weight: 600;
        color: #9a3412;
        background: #ffedd5;
        padding: 4px 12px;
        border-radius: 50px;
    }
    .ap-sim-stats { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; }
    .ap-sim-stat-box { background: #fcfaf8; border: 1px solid var(--dy-line); border-radius: 14px; padding: 11px 12px; }
    .ap-sim-stat-lbl { font-size: 0.69rem; color: var(--dy-muted); margin-bottom: 3px; }
    .ap-sim-stat-val { font-size: 0.94rem; font-weight: 700; color: var(--dy-ink); }
    .ap-sim-stat-sub { font-size: 0.68rem; color: #8c8279; margin-top: 2px; }

    /* Baris & Tren */
    .ap-card-title { font-size: 0.93rem; font-weight: 600; color: var(--dy-ink); margin: 0 0 10px 0; }
    .ap-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 8px 0; border-bottom: 1px solid var(--dy-line); }
    .ap-row:last-child { border-bottom: none; padding-bottom: 2px; }
    .ap-row-name { font-size: 0.81rem; font-weight: 600; color: var(--dy-ink); display: block; }
    .ap-row-right { text-align: right; flex: none; font-size: 0.8rem; color: var(--dy-ink); }

    .ap-bar { height: 8px; border-radius: 50px; background: #f8f1e8; margin-top: 5px; overflow: hidden; }
    .ap-bar i { display: block; height: 100%; border-radius: 50px; background: var(--dy-grad-brand); }
    .ap-bar.is-amber i { background: linear-gradient(90deg, #f59e0b 0%, #fbbf24 100%); }

    /* Form Simulasi */
    .ap-sim-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-top: 12px; }
    .ap-label { display: block; font-size: 0.76rem; font-weight: 600; color: #57534e; margin: 12px 0 6px 0; }
    .ap-label:first-child { margin-top: 0; }
    .ap-select, .ap-num-input {
        width: 100%;
        font-size: 0.84rem;
        padding: 9px 12px;
        border: 1px solid var(--dy-border);
        border-radius: 12px;
        background: #fdfbf8;
        color: var(--dy-ink);
        outline: none;
    }
    .ap-select:focus, .ap-num-input:focus { border-color: var(--dy-orange); background: #ffffff; }

    .ap-stepper { display: flex; gap: 8px; align-items: stretch; }
    .ap-stepper .ap-num-input { text-align: center; font-size: 1.15rem; font-weight: 700; padding: 7px 10px; }
    .ap-step-btn {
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
    .ap-step-btn:hover { border-color: var(--dy-orange); background: #fff7ed; color: var(--dy-red); }
    .ap-sim-conv { font-size: 0.74rem; color: var(--dy-muted); margin: 6px 0 0 0; line-height: 1.45; }

    /* 3 Kartu Ringkasan Harga Simulasi */
    .ap-tier-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 14px; }
    .ap-tier-card { background: #ffffff; border: 1px solid var(--dy-border); border-radius: 16px; padding: 12px 14px; }
    .ap-tier-card.is-main { border-color: #fb923c; }
    .ap-tier-card.is-main .ap-tier-lbl,
    .ap-tier-card.is-main .ap-tier-price { color: var(--dy-red); }
    .ap-tier-lbl { font-size: 0.7rem; font-weight: 600; color: var(--dy-muted); margin-bottom: 4px; }
    .ap-tier-price { font-size: 1.08rem; font-weight: 700; color: var(--dy-ink); }
    .ap-tier-meta { font-size: 0.7rem; color: #57534e; margin-top: 3px; }

    /* Catatan Ringkas */
    .ap-note {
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
    .ap-note-dot { width: 8px; height: 8px; border-radius: 50%; margin-top: 6px; flex-shrink: 0; background: var(--dy-orange); }
    .ap-note.KRITIS .ap-note-dot { background: var(--dy-red); }
    .ap-note.INFO .ap-note-dot { background: #16a34a; }

    .ap-details { border-bottom: 1px solid var(--dy-line); padding: 5px 0; }
    .ap-details:last-child { border-bottom: none; padding-bottom: 0; }
    .ap-details summary {
        cursor: pointer;
        font-size: 0.84rem;
        font-weight: 600;
        color: var(--dy-ink);
        padding: 5px 0;
        list-style-position: outside;
        margin-left: 16px;
    }
    .ap-details summary:hover { color: var(--dy-red); }

    .ap-mini-tbl { width: 100%; border-collapse: collapse; font-size: 0.78rem; }
    .ap-mini-tbl th { text-align: left; font-size: 0.7rem; font-weight: 600; color: #8c8279; padding: 8px; border-bottom: 1px solid var(--dy-border); }
    .ap-mini-tbl td { padding: 8px; border-bottom: 1px solid var(--dy-line); color: #292524; }
    .ap-mini-tbl tbody tr:last-child td { border-bottom: none; }
    .ap-mini-tbl tr.is-sim td { background: #fff7ed; font-weight: 700; color: var(--dy-red); }

    .ap-empty { text-align: center; color: var(--dy-muted); padding: 28px 16px; font-size: 0.83rem; }

    /* Modal Panduan Minimalis */
    .ap-modal-backdrop {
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
    .ap-modal-backdrop[hidden] { display: none !important; }
    .ap-modal {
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
    .ap-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 22px 12px;
    }
    .ap-modal-title { font-size: 1.04rem; font-weight: 700; color: var(--dy-ink); margin: 0 0 2px; }
    .ap-modal-sub { font-size: 0.76rem; color: var(--dy-muted); margin: 0; }
    .ap-modal-close {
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
    .ap-modal-close:hover { background: #fff7ed; color: var(--dy-red); border-color: #fdba74; }

    .ap-modal-tabs {
        display: inline-flex;
        gap: 4px;
        margin: 0 22px 4px;
        padding: 3px;
        background: #faf6f1;
        border: 1px solid var(--dy-line);
        border-radius: 50px;
        width: fit-content;
    }
    .ap-modal-tab {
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
    .ap-modal-tab:hover { color: var(--dy-orange); }
    .ap-modal-tab[aria-selected="true"] {
        background: var(--dy-grad-brand);
        color: #ffffff;
        box-shadow: 0 3px 10px rgba(200, 30, 30, 0.16);
    }

    .ap-modal-body {
        padding: 14px 22px 18px;
        overflow-y: auto;
        flex: 1;
    }
    .ap-guide-pane[hidden] { display: none !important; }

    .ap-guide-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
    .ap-guide-box {
        background: #fcfaf8;
        border: 1px solid var(--dy-line);
        border-radius: 15px;
        padding: 14px;
    }
    .ap-guide-ico {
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
    .ap-guide-box h4 { font-size: 0.83rem; font-weight: 700; color: var(--dy-ink); margin: 0 0 4px; }
    .ap-guide-box p { font-size: 0.74rem; color: #57534e; line-height: 1.48; margin: 0; }

    .ap-guide-tip {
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

    .ap-ex-list { display: grid; gap: 8px; }
    .ap-example-card {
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
    .ap-example-card:hover { border-color: #fed7aa; }
    .ap-example-card h4 { font-size: 0.81rem; font-weight: 600; color: var(--dy-ink); margin: 0 0 2px; }
    .ap-ex-path { font-size: 0.72rem; color: var(--dy-muted); }
    .ap-try-btn {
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
    .ap-try-btn:hover { background: var(--dy-grad-brand); border-color: transparent; color: #ffffff; }

    .ap-prompt-sec {
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid var(--dy-line);
    }
    .ap-prompt-lbl {
        font-size: 0.73rem;
        font-weight: 600;
        color: var(--dy-muted);
        margin-bottom: 8px;
    }
    .ap-prompt-chips { display: flex; flex-wrap: wrap; gap: 7px; }
    .ap-prompt-chip {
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
    .ap-prompt-chip i { color: #ea580c; font-size: 0.72rem; }
    .ap-prompt-chip:hover { border-color: #fdba74; background: #fff7ed; color: #c2410c; }
    .ap-prompt-chip.is-copied { border-color: #86dfc1; background: #e6f7f1; color: #047857; }
    .ap-prompt-chip.is-copied i { color: #047857; }

    .ap-rule-list { display: grid; gap: 6px; margin-bottom: 12px; }
    .ap-rule-row {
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
    .ap-formula-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; }
    .ap-formula-box {
        background: #fffaf5;
        border: 1px solid #f5e2cf;
        border-radius: 12px;
        padding: 10px 12px;
        font-size: 0.73rem;
        color: #57534e;
        line-height: 1.45;
    }
    .ap-formula-box strong { display: block; color: var(--dy-ink); font-size: 0.75rem; margin-bottom: 2px; }

    .ap-modal-foot {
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
    .ap-modal-foot a { color: #c2410c; font-weight: 600; text-decoration: none; }
    .ap-modal-foot a:hover { text-decoration: underline; }

    @media (max-width: 1080px) {
        .ap-workspace { grid-template-columns: 1fr; }
        .ap-chat-col { position: static; }
    }
    @media (max-width: 991.98px) {
        .ap-two-col, .ap-sim-hero-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 680px) {
        .ap-guide-grid, .ap-formula-grid, .ap-sim-form-grid { grid-template-columns: 1fr; }
        .ap-example-card, .ap-rule-row { flex-direction: column; align-items: flex-start; }
    }
    @media (max-width: 640px) {
        .ap-menu-grid, .ap-tier-grid, .ap-sim-stats, .ap-metric-strip { grid-template-columns: 1fr; }
        .ap-search-box { width: 100%; }
    }
</style>

<div class="ap-wrap">

    <!-- Header Halaman -->
    <div class="ap-top-header">
        <a href="/chat" class="ap-back-pill">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke beranda</span>
        </a>
        <div class="ap-title-line">
            <h1 class="ap-page-title">Agent <span>Product</span></h1>
            <span class="ap-algo-pill">DFS + Expert System</span>
            <button type="button" class="ap-guide-trigger" onclick="bukaModalPanduanAgent()">
                <i class="bi bi-book"></i>
                <span>Panduan &amp; Contoh</span>
            </button>
        </div>
        <div class="ap-dimsy-line">
            <img src="/img/dimsy_mascot.png" alt="Dimsy">
            <span id="apDimsyNote">Memeriksa performa katalog menu…</span>
        </div>
    </div>

    <!-- Baris Tab Navigasi (Kiri) + Kapsul Ringkasan (Kanan) -->
    <div class="ap-nav-bar">
        <nav class="ap-tabs" id="apTabs" aria-label="Menu Agent Product">
            <button type="button" class="ap-tab-btn" data-go="katalog" aria-current="page">
                <i class="bi bi-grid"></i>
                <span>Katalog Menu</span>
            </button>
            <button type="button" class="ap-tab-btn" data-go="diagnosis">
                <i class="bi bi-activity"></i>
                <span>Diagnosis Performa</span>
            </button>
            <button type="button" class="ap-tab-btn" data-go="simulasi">
                <i class="bi bi-calculator"></i>
                <span>Simulasi Harga</span>
            </button>
        </nav>

        <div id="apSummaryStrip" class="ap-summary-pill">
            Memuat ringkasan…
        </div>
    </div>

    <!-- WORKSPACE 2 KOLOM: KONTEN AGENT (KIRI) + KOLOM CHAT DIMSY PER TAB (KANAN) -->
    <div class="ap-workspace">
        <div class="ap-main-col">

            <!-- TAB 1: KATALOG MENU -->
            <section class="ap-screen" id="s-katalog">
                <div class="ap-sec-bar">
                    <div class="ap-chips" id="apSeriesChips"></div>
                    <div class="ap-filter-tools">
                        <div class="ap-search-box">
                            <i class="bi bi-search ap-search-ico"></i>
                            <input type="text" id="apCatalogSearch" class="ap-search-input"
                                   placeholder="Cari menu atau kode PROD..." oninput="onFilterKatalogDFS()">
                            <button type="button" id="apCatalogClear" class="ap-search-clear" onclick="bersihkanCariKatalog()" title="Hapus pencarian">
                                <i class="bi bi-x"></i>
                            </button>
                        </div>
                        <select id="apMaxPrice" class="ap-price-select" onchange="onFilterKatalogDFS()">
                            <option value="">Semua harga</option>
                            <option value="25000">Maks Rp 25.000</option>
                            <option value="35000">Maks Rp 35.000</option>
                            <option value="50000">Maks Rp 50.000</option>
                            <option value="80000">Maks Rp 80.000</option>
                        </select>
                    </div>
                </div>

                <div class="ap-menu-grid" id="apCatalogGrid"></div>
            </section>

            <!-- TAB 2: DIAGNOSIS PERFORMA -->
            <section class="ap-screen" id="s-diagnosis" hidden>
                <div class="ap-two-col">
                    <div class="ap-card" style="padding:15px;">
                        <h2 class="ap-card-title" style="margin-bottom:10px;">Daftar menu</h2>

                        <div class="ap-search-box is-full">
                            <i class="bi bi-search ap-search-ico"></i>
                            <input type="text" id="apDiagSearch" class="ap-search-input"
                                   placeholder="Cari nama menu..." oninput="onCariDiag()">
                            <button type="button" id="apDiagClear" class="ap-search-clear" onclick="bersihkanCariDiag()" title="Hapus pencarian">
                                <i class="bi bi-x"></i>
                            </button>
                        </div>

                        <div class="ap-chips" id="apStatusChips" style="margin-bottom:10px;"></div>

                        <select id="apSortDiag" class="ap-select" style="margin-bottom:12px;" onchange="renderDiagList()">
                            <option value="terlaris">Urut: Penjualan Tertinggi</option>
                            <option value="omzet">Urut: Total Omzet Tertinggi</option>
                            <option value="margin_asc">Urut: Gross Margin Terendah</option>
                            <option value="margin_desc">Urut: Gross Margin Tertinggi</option>
                            <option value="terendah">Urut: Penjualan Terendah</option>
                        </select>

                        <div class="ap-diag-list" id="apDiagList"></div>
                    </div>

                    <div id="apDiagDetail">
                        <div class="ap-card ap-empty">Pilih salah satu menu di kiri untuk melihat diagnosis dan membuka chat Diagnosis Performa.</div>
                    </div>
                </div>
            </section>

            <!-- TAB 3: SIMULASI HARGA VARIAN BARU -->
            <section class="ap-screen" id="s-simulasi" hidden>
                <div class="ap-sim-stack">
                    <div class="ap-card" style="margin-bottom:0;">
                        <h2 class="ap-card-title" style="margin-bottom:10px;">Simulasi harga varian baru</h2>

                        <label class="ap-label" for="apSimMenu">Menu acuan</label>
                        <select id="apSimMenu" class="ap-select" onchange="onGantiSimMenu()"></select>
                        <p class="ap-sim-conv" id="apSimEksistingInfo"></p>

                        <div class="ap-sim-form-grid">
                            <div>
                                <label class="ap-label" for="apSimIsi" style="margin-top:0;">Isi per paket baru (pcs)</label>
                                <div class="ap-stepper">
                                    <button type="button" class="ap-step-btn" onclick="ubahIsiSim(-1)">&minus;</button>
                                    <input id="apSimIsi" class="ap-num-input" type="number" min="1" max="100" value="8" oninput="jadwalkanSimulasi()">
                                    <button type="button" class="ap-step-btn" onclick="ubahIsiSim(1)">+</button>
                                </div>
                                <div class="ap-chips" id="apQuickIsi" style="margin-top:8px;"></div>
                            </div>

                            <div>
                                <label class="ap-label" for="apSimMargin" style="margin-top:0;">Target margin kotor minimal (%)</label>
                                <div class="ap-stepper">
                                    <button type="button" class="ap-step-btn" onclick="ubahMarginSim(-1)">&minus;</button>
                                    <input id="apSimMargin" class="ap-num-input" type="number" min="15" max="80" step="1" value="50" oninput="jadwalkanSimulasi()">
                                    <button type="button" class="ap-step-btn" onclick="ubahMarginSim(1)">+</button>
                                </div>
                                <div class="ap-chips" id="apQuickMargin" style="margin-top:8px;"></div>
                            </div>
                        </div>

                        <button type="button" class="ap-btn-grad" style="width:100%; margin-top:14px; padding:10px 18px;" onclick="jalankanSimulasi(true)">
                            <i class="bi bi-calculator"></i>
                            <span>Hitung Simulasi Harga</span>
                        </button>
                    </div>

                    <div id="apSimResult">
                        <div class="ap-card ap-empty" style="margin-bottom:0;">Atur menu, isi baru, dan target margin di atas lalu klik <strong>Hitung Simulasi Harga</strong> untuk melihat estimasi dan membuka chat Simulasi Harga.</div>
                    </div>
                </div>
            </section>

        </div>

        <!-- KOLOM KANAN: CHAT DIMSY TERPISAH PER FUNGSI TAB -->
        <aside class="ap-chat-col">
            <?= $this->include('layout/agent_chat_box') ?>
        </aside>
    </div>

    <!-- MODAL PANDUAN MINIMALIS: AGENT PRODUCT -->
    <div id="apGuideModal" class="ap-modal-backdrop" hidden onclick="if(event.target===this) tutupModalPanduanAgent()">
        <div class="ap-modal" role="dialog" aria-modal="true" aria-labelledby="apGuideTitle">
            <div class="ap-modal-head">
                <div>
                    <h2 id="apGuideTitle" class="ap-modal-title">Panduan Agent Product</h2>
                    <p class="ap-modal-sub">Ringkasan fitur, contoh cepat, dan aturan hitung margin.</p>
                </div>
                <button type="button" class="ap-modal-close" onclick="tutupModalPanduanAgent()" aria-label="Tutup panduan">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="ap-modal-tabs" role="tablist">
                <button type="button" class="ap-modal-tab" data-gtab="cara" aria-selected="true" onclick="pilihTabPanduan('cara')">Fitur</button>
                <button type="button" class="ap-modal-tab" data-gtab="contoh" aria-selected="false" onclick="pilihTabPanduan('contoh')">Contoh Cepat</button>
                <button type="button" class="ap-modal-tab" data-gtab="aturan" aria-selected="false" onclick="pilihTabPanduan('aturan')">Aturan</button>
            </div>

            <div class="ap-modal-body">

                <!-- Sub-tab 1: Fitur -->
                <div class="ap-guide-pane" id="gp-cara">
                    <div class="ap-guide-grid">
                        <div class="ap-guide-box">
                            <span class="ap-guide-ico"><i class="bi bi-grid"></i></span>
                            <h4>Katalog Menu</h4>
                            <p>Saring 36 varian lewat seri, pencarian nama, atau batas harga. Klik kartu untuk buka diagnosis.</p>
                        </div>
                        <div class="ap-guide-box">
                            <span class="ap-guide-ico"><i class="bi bi-activity"></i></span>
                            <h4>Diagnosis Performa</h4>
                            <p>Cek kelas performa, tren Agustus–September, dan rincian biaya HPP per paket.</p>
                        </div>
                        <div class="ap-guide-box">
                            <span class="ap-guide-ico"><i class="bi bi-calculator"></i></span>
                            <h4>Simulasi Harga</h4>
                            <p>Uji ukuran isi baru (pcs) &amp; target margin untuk dapat rekomendasi harga jual.</p>
                        </div>
                    </div>
                    <div class="ap-guide-tip">
                        <i class="bi bi-lightbulb-fill"></i>
                        <span><strong>Tips:</strong> Setiap tab memiliki ruang chat Dimsy terpisah—chat di <strong>Diagnosis Performa</strong> khusus membahas performa &amp; margin, sedangkan chat di <strong>Simulasi Harga</strong> khusus membahas simulasi harga ukuran baru.</span>
                    </div>
                </div>

                <!-- Sub-tab 2: Contoh Cepat -->
                <div class="ap-guide-pane" id="gp-contoh" hidden>
                    <div class="ap-ex-list">
                        <div class="ap-example-card">
                            <div>
                                <h4>Cek menu laris bermargin &lt;50%</h4>
                                <div class="ap-ex-path">Diagnosis Performa &rarr; Filter Laris &lt;50% &rarr; Rincian HPP</div>
                            </div>
                            <button type="button" class="ap-try-btn" onclick="cobaContohProduk('laris_tipis')">Coba &rarr;</button>
                        </div>

                        <div class="ap-example-card">
                            <div>
                                <h4>Simulasi Mentai Cheese isi 10 pcs</h4>
                                <div class="ap-ex-path">Simulasi Harga &rarr; Isi 10 pcs &rarr; Target Margin 50%</div>
                            </div>
                            <button type="button" class="ap-try-btn" onclick="cobaContohProduk('simulasi_10')">Coba &rarr;</button>
                        </div>

                        <div class="ap-example-card">
                            <div>
                                <h4>Cari Premium Series maks Rp 35.000</h4>
                                <div class="ap-ex-path">Katalog Menu &rarr; Premium Series &rarr; Maks Rp 35.000</div>
                            </div>
                            <button type="button" class="ap-try-btn" onclick="cobaContohProduk('katalog_35k')">Coba &rarr;</button>
                        </div>
                    </div>

                    <div class="ap-prompt-sec">
                        <div class="ap-prompt-lbl">Contoh tanya di Chat Agent Product (klik untuk salin):</div>
                        <div class="ap-prompt-chips">
                            <button type="button" class="ap-prompt-chip" onclick="salinPromptProduk(this, 'Lihat daftar menu di kategori Premium Series beserta harganya')">
                                <i class="bi bi-clipboard"></i><span>Katalog: Daftar menu Premium Series</span>
                            </button>
                            <button type="button" class="ap-prompt-chip" onclick="salinPromptProduk(this, 'Kenapa performa menu yang aku pilih ini masuk status tersebut?')">
                                <i class="bi bi-clipboard"></i><span>Diagnosis: Kenapa performa menu ini segitu?</span>
                            </button>
                            <button type="button" class="ap-prompt-chip" onclick="salinPromptProduk(this, 'Kalau ukuran isinya dinaikkan ke 10 pcs, berapa perkiraan harga dan labanya?')">
                                <i class="bi bi-clipboard"></i><span>Simulasi: Perkiraan harga &amp; laba isi 10 pcs</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Sub-tab 3: Aturan -->
                <div class="ap-guide-pane" id="gp-aturan" hidden>
                    <div class="ap-rule-list">
                        <div class="ap-rule-row">
                            <span class="ap-badge ap-ok">Menu Unggulan</span>
                            <span>Terjual &ge; 50 paket &amp; Margin &ge; 50%</span>
                        </div>
                        <div class="ap-rule-row">
                            <span class="ap-badge ap-warn">Laris tapi Margin Tipis</span>
                            <span>Terjual &ge; 50 paket &amp; Margin &lt; 50%</span>
                        </div>
                        <div class="ap-rule-row">
                            <span class="ap-badge ap-ok">Menu Potensial</span>
                            <span>Terjual &lt; 20 paket &amp; Margin &ge; 50%</span>
                        </div>
                        <div class="ap-rule-row">
                            <span class="ap-badge ap-info">Menu Stabil</span>
                            <span>Terjual 20–49 paket</span>
                        </div>
                        <div class="ap-rule-row">
                            <span class="ap-badge ap-bad">Perlu Evaluasi</span>
                            <span>Terjual &lt; 20 paket &amp; Margin &lt; 50%</span>
                        </div>
                    </div>

                    <div class="ap-formula-grid">
                        <div class="ap-formula-box">
                            <strong>Tangga Harga Varian Baru</strong>
                            Isi lebih besar: efisiensi -3%/pcs.<br>Isi lebih kecil: penyesuaian +4%/pcs.
                        </div>
                        <div class="ap-formula-box">
                            <strong>Margin Kotor</strong>
                            (Harga Jual &minus; HPP) &divide; Harga Jual, sebelum biaya tetap (sewa, listrik, gaji).
                        </div>
                    </div>
                </div>

            </div>

            <div class="ap-modal-foot">
                <span>Data periode Agustus–September 2026</span>
                <a href="javascript:void(0)" onclick="fokusKeChatProduk()">Tanya di Chat Agent Product &rarr;</a>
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
const fmtPct = (x) => nf1.format(Number(x || 0)) + "%";
const esc = (s) => String(s ?? "").replace(/[&<>"]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));

function bukaModalDataSistem() { window.location.href = "/data-sistem"; }

function bukaModalPanduanAgent(tab = "cara") {
    pilihTabPanduan(tab);
    $("#apGuideModal").hidden = false;
    document.body.style.overflow = "hidden";
}

function tutupModalPanduanAgent() {
    $("#apGuideModal").hidden = true;
    document.body.style.overflow = "";
}

function fokusKeChatProduk() {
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
    document.querySelectorAll(".ap-modal-tab").forEach((b) => {
        b.setAttribute("aria-selected", String(b.dataset.gtab === tab));
    });
    document.querySelectorAll(".ap-guide-pane").forEach((p) => {
        p.hidden = p.id !== "gp-" + tab;
    });
}

function cobaContohProduk(skenario) {
    tutupModalPanduanAgent();

    if (skenario === "laris_tipis") {
        selectedKelas = "Laris tapi Margin Tipis";
        $("#apDiagSearch").value = "";
        $("#apDiagClear").classList.remove("is-visible");
        $("#apSortDiag").value = "terlaris";
        goTab("diagnosis");
        const firstLaris = masterItems.find((x) => x.kelas === "Laris tapi Margin Tipis");
        if (firstLaris) pilihDiagProduk(firstLaris.product_id);
        return;
    }

    if (skenario === "simulasi_10") {
        const target = masterItems.find((m) =>
            m.name.toLowerCase().includes("mentai cheese") && m.series === "Premium Series"
        ) || masterItems[0];
        if (target) $("#apSimMenu").value = simGroupKey(target);
        $("#apSimIsi").value = 10;
        $("#apSimMargin").value = 50;
        goTab("simulasi");
        jalankanSimulasi(true);
        return;
    }

    if (skenario === "katalog_35k") {
        selectedSeries = "Premium Series";
        $("#apCatalogSearch").value = "";
        $("#apCatalogClear").classList.remove("is-visible");
        $("#apMaxPrice").value = "35000";
        goTab("katalog");
        renderSeriesChips();
        muatKatalogDFS(true);
    }
}

function salinPromptProduk(btn, teks) {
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
    if (e.key === "Escape" && !$("#apGuideModal").hidden) tutupModalPanduanAgent();
});

let masterItems = [];
let catalogItems = [];
let summaryData = null;
let selectedSeries = "";
let selectedKelas = "";
let selectedProductId = "";
let simGroups = new Map();
let dfsTimer = null;
let simTimer = null;

const TONE_BADGE = { ok: "ap-ok", warn: "ap-warn", bad: "ap-bad", info: "ap-info" };
const TAB_TO_CHAT_MODE = { katalog: "catalog", diagnosis: "diagnosis", simulasi: "simulate" };

/* ---------- Inisialisasi 3 Ruang Chat Terpisah Per Fungsi Tab ---------- */
DimsyAgentChat.initModes({
    agentKey: "product",
    defaultMode: "catalog",
    modes: {
        catalog: {
            featureKey: "catalog",
            agentName: "Katalog Menu",
            subtitle: "Khusus pencarian varian, seri, isi pcs & harga katalog",
            lockMessage: "Saring seri, cari nama menu, atau pilih batas harga di sebelah kiri dulu ya untuk membuka chat <strong>Katalog Menu</strong>.",
            placeholder: "Tanyakan daftar menu atau harga katalog…",
            welcomeMessage: "Halo Owner! Dimsy sudah baca filter Katalog Menu yang kamu pilih. Ada varian atau kategori harga yang ingin dicek?",
            prompts: [
                "Lihat daftar menu di kategori Premium Series beserta harganya",
                "Menu apa saja yang harganya di bawah Rp25.000?",
                "Menu mentai apa saja yang tersedia beserta pilihan isinya?"
            ]
        },
        diagnosis: {
            featureKey: "diagnosis",
            agentName: "Diagnosis Performa",
            subtitle: "Khusus tingkat performa (diminati, normal, kurang diminati) & alasannya",
            lockMessage: "Pilih salah satu menu di daftar kiri dulu ya untuk membuka chat khusus <strong>Diagnosis Performa</strong>.",
            placeholder: "Tanyakan kenapa performa menu ini tinggi, sedang, atau rendah…",
            welcomeMessage: "Halo Owner! Dimsy sudah baca data Diagnosis Performa menu yang kamu pilih. Mau bahas kenapa performanya masuk kategori ini?",
            prompts: [
                "Kenapa performa menu yang aku pilih ini masuk status tersebut?",
                "Menu apa saja yang performanya tinggi dan paling diminati saat ini?",
                "Menu mana saja yang performanya masih rendah dan kurang diminati?"
            ]
        },
        simulate: {
            featureKey: "simulate",
            agentName: "Simulasi Harga",
            subtitle: "Khusus estimasi harga jual ukuran baru, HPP & target margin",
            lockMessage: "Atur form simulasi di kiri lalu klik <strong>Hitung Simulasi Harga</strong> dulu ya untuk membuka chat khusus <strong>Simulasi Harga</strong>.",
            placeholder: "Tanyakan hasil simulasi harga ukuran baru…",
            welcomeMessage: "Halo Owner! Dimsy sudah terima hasil Simulasi Harga varian baru di sebelah kiri. Mau uji skenario harga atau target margin lain?",
            prompts: [
                "Apakah rekomendasi harga jual dari simulasi ini sudah ideal untuk pelanggan?",
                "Kalau ukuran isinya dinaikkan ke 10 pcs, berapa perkiraan harga dan labanya?",
                "Apakah margin hasil simulasi ini masih aman kalau dikasih potongan harga 10%?"
            ]
        }
    }
});

/* ---------- Navigasi Tab ---------- */
function goTab(tabName) {
    document.querySelectorAll(".ap-screen").forEach((s) => (s.hidden = s.id !== "s-" + tabName));
    document.querySelectorAll("#apTabs button").forEach((b) => {
        if (b.dataset.go !== tabName) b.removeAttribute("aria-current");
        else b.setAttribute("aria-current", "page");
    });

    if (TAB_TO_CHAT_MODE[tabName]) {
        DimsyAgentChat.switchMode(TAB_TO_CHAT_MODE[tabName]);
    }

    if (tabName === "diagnosis") {
        renderStatusChips();
        renderDiagList();
        renderDiagDetail(false);
    }
    if (tabName === "simulasi") {
        updateSimEksistingInfo();
    }
    window.scrollTo({ top: 0, behavior: "smooth" });
}
$("#apTabs").onclick = (e) => {
    const b = e.target.closest("[data-go]");
    if (b) goTab(b.dataset.go);
};

/* ---------- Kapsul Ringkasan & 1 Baris Catatan Dimsy ---------- */
function renderSummaryPill() {
    if (!summaryData) return;
    $("#apSummaryStrip").innerHTML = `
        <span><strong>${summaryData.total_menu}</strong> menu</span>
        <span class="ap-sum-sep"></span>
        <span><strong>${nf0.format(summaryData.total_terjual)}</strong> paket</span>
        <span class="ap-sum-sep"></span>
        <span><strong>${fmtRp(summaryData.total_omzet)}</strong></span>
        <span class="ap-sum-sep"></span>
        <span>Margin <strong style="color:#c81e1e;">${fmtPct(summaryData.avg_margin)}</strong></span>
    `;

    const rk = summaryData.ringkasan_kelas || {};
    const top = summaryData.top_product;
    $("#apDimsyNote").innerHTML =
        `<strong>${rk["Menu Unggulan"] || 0} unggulan</strong>, ` +
        `<strong>${rk["Laris tapi Margin Tipis"] || 0} laris &lt;50%</strong>, ` +
        `<strong>${rk["Perlu Evaluasi"] || 0} perlu evaluasi</strong>` +
        (top ? ` &bull; Terlaris: <strong>${esc(top.name)}</strong> (${nf0.format(top.total_terjual)} paket)` : "");
}

/* ---------- TAB 1: KATALOG MENU ---------- */
function renderSeriesChips() {
    const seriesList = [...new Set(masterItems.map((x) => x.series))];
    $("#apSeriesChips").innerHTML = ["", ...seriesList].map((s) => {
        const count = s ? masterItems.filter((x) => x.series === s).length : masterItems.length;
        return `<button type="button" class="ap-chip" data-ser="${esc(s)}" aria-pressed="${s === selectedSeries}">${s ? esc(s) : "Semua"} (${count})</button>`;
    }).join("");
}

$("#apSeriesChips").onclick = (e) => {
    const c = e.target.closest("[data-ser]");
    if (c) {
        selectedSeries = c.dataset.ser;
        renderSeriesChips();
        muatKatalogDFS(true);
    }
};

function onFilterKatalogDFS() {
    const val = $("#apCatalogSearch").value;
    $("#apCatalogClear").classList.toggle("is-visible", val.trim().length > 0);
    clearTimeout(dfsTimer);
    dfsTimer = setTimeout(() => muatKatalogDFS(true), 180);
}

function bersihkanCariKatalog() {
    $("#apCatalogSearch").value = "";
    $("#apCatalogClear").classList.remove("is-visible");
    muatKatalogDFS(true);
    $("#apCatalogSearch").focus();
}

async function muatKatalogDFS(unlockChat = false) {
    const params = new URLSearchParams();
    if (selectedSeries) params.set("kategori", selectedSeries);
    const q = ($("#apCatalogSearch").value || "").trim();
    if (q) params.set("q", q);
    const maxH = $("#apMaxPrice").value;
    if (maxH) params.set("max_harga", maxH);

    $("#apCatalogGrid").innerHTML = `<div class="ap-card" style="grid-column:1/-1;">${dimsyLoading("Menelusuri katalog menu…")}</div>`;

    try {
        const url = "/api/produk/catalog" + (params.toString() ? "?" + params.toString() : "");
        const res = await fetch(url);
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Gagal memuat katalog.");

        let list = json.items || [];
        if (maxH) {
            const limitNum = parseInt(maxH, 10);
            if (limitNum > 0) list = list.filter((m) => Number(m.harga_produk) <= limitNum);
        }
        catalogItems = list;
        renderKatalog();

        if (unlockChat) {
            const ketSeri = selectedSeries || "Semua kategori";
            const ketCari = q ? `, kata kunci "${q}"` : "";
            const ketHrg = maxH ? `, maks ${fmtRp(maxH)}` : "";
            DimsyAgentChat.unlock(
                `Filter Katalog: ${ketSeri}${ketCari}${ketHrg} — ditemukan ${list.length} varian menu.`,
                "catalog"
            );
        }
    } catch (err) {
        $("#apCatalogGrid").innerHTML = `<div class="ap-card ap-empty" style="grid-column:1/-1; color:#b91c1c;">${esc(err.message)}</div>`;
    }
}

function renderKatalog() {
    if (!catalogItems.length) {
        $("#apCatalogGrid").innerHTML = `<div class="ap-card ap-empty" style="grid-column:1/-1;">Tidak ada menu yang cocok dengan filter pencarian / batas harga.</div>`;
        return;
    }

    $("#apCatalogGrid").innerHTML = catalogItems.map((m) => {
        const badgeCls = TONE_BADGE[m.status_tone] || "ap-info";
        const pkTxt = m.package && m.package !== "-" ? ` • Paket ${esc(m.package)}` : "";
        return `
            <button type="button" class="ap-menu-card" onclick="bukaDiagnosisMenu('${esc(m.product_id)}')">
                <span class="ap-menu-name">${esc(m.name)}</span>
                <span class="ap-menu-sub">isi ${m.yield_pcs} pcs${pkTxt} &bull; ${esc(m.series)}</span>
                <div class="ap-menu-big">${fmtRp(m.harga_produk)}</div>
                <span class="ap-badge ${badgeCls}">${esc(m.kelas || m.status_label)}</span>
                <div class="ap-menu-foot">
                    <span>Terjual <strong>${nf0.format(m.total_terjual)} paket</strong></span>
                    <span style="font-weight:600; color:${m.gross_margin < 50 ? "#c2410c" : "#047857"};">Margin ${fmtPct(m.gross_margin)}</span>
                </div>
            </button>
        `;
    }).join("");
}

function bukaDiagnosisMenu(pid) {
    selectedProductId = pid;
    selectedKelas = "";
    $("#apDiagSearch").value = "";
    $("#apDiagClear").classList.remove("is-visible");
    goTab("diagnosis");
    renderDiagDetail(true);
}

/* ---------- TAB 2: DIAGNOSIS PERFORMA ---------- */
const KELAS_FILTERS = [
    { key: "", label: "Semua" },
    { key: "Menu Unggulan", label: "Unggulan" },
    { key: "Laris tapi Margin Tipis", label: "Laris <50%" },
    { key: "Menu Potensial", label: "Potensial" },
    { key: "Menu Stabil", label: "Stabil" },
    { key: "Perlu Evaluasi", label: "Evaluasi" },
    { key: "__nol__", label: "0 Paket" },
];

function renderStatusChips() {
    $("#apStatusChips").innerHTML = KELAS_FILTERS.map((f) => {
        const cnt = f.key === ""
            ? masterItems.length
            : (f.key === "__nol__"
                ? masterItems.filter((x) => Number(x.total_terjual) === 0).length
                : masterItems.filter((x) => x.kelas === f.key).length);
        return `<button type="button" class="ap-chip" style="padding:4px 9px; font-size:0.7rem;" data-st="${esc(f.key)}" aria-pressed="${selectedKelas === f.key}">${f.label} (${cnt})</button>`;
    }).join("");
}

$("#apStatusChips").onclick = (e) => {
    const c = e.target.closest("[data-st]");
    if (c) {
        selectedKelas = c.dataset.st;
        renderStatusChips();
        renderDiagList();
    }
};

function onCariDiag() {
    const val = $("#apDiagSearch").value;
    $("#apDiagClear").classList.toggle("is-visible", val.trim().length > 0);
    renderDiagList();
}
function bersihkanCariDiag() {
    $("#apDiagSearch").value = "";
    onCariDiag();
    $("#apDiagSearch").focus();
}

function renderDiagList() {
    const sortBy = $("#apSortDiag").value;
    const q = ($("#apDiagSearch").value || "").trim().toLowerCase();

    let list = [...masterItems];
    if (selectedKelas === "__nol__") list = list.filter((x) => Number(x.total_terjual) === 0);
    else if (selectedKelas) list = list.filter((x) => x.kelas === selectedKelas);

    if (q) {
        list = list.filter((x) =>
            x.name.toLowerCase().includes(q) ||
            x.product_id.toLowerCase().includes(q) ||
            x.series.toLowerCase().includes(q)
        );
    }

    if (sortBy === "terlaris") list.sort((a, b) => b.total_terjual - a.total_terjual);
    else if (sortBy === "omzet") list.sort((a, b) => b.total_omzet - a.total_omzet);
    else if (sortBy === "margin_asc") list.sort((a, b) => a.gross_margin - b.gross_margin);
    else if (sortBy === "margin_desc") list.sort((a, b) => b.gross_margin - a.gross_margin);
    else if (sortBy === "terendah") list.sort((a, b) => a.total_terjual - b.total_terjual);

    if (!list.length) {
        $("#apDiagList").innerHTML = `<div class="ap-empty">Tidak ada menu yang cocok.</div>`;
        return;
    }
    if (!list.some((x) => x.product_id === selectedProductId)) {
        selectedProductId = list[0].product_id;
        renderDiagDetail(false);
    }

    $("#apDiagList").innerHTML = list.map((m) => `
        <button type="button" class="ap-diag-item ${m.product_id === selectedProductId ? "is-selected" : ""}"
                onclick="pilihDiagProduk('${esc(m.product_id)}')">
            <div style="min-width:0;">
                <div class="ap-diag-item-name">${esc(m.name)}</div>
                <div class="ap-diag-item-sub">isi ${m.yield_pcs} pcs &bull; ${esc(m.series)}</div>
            </div>
            <div class="ap-diag-item-right">
                <div class="ap-diag-item-qty">${nf0.format(m.total_terjual)} pkt</div>
                <div class="ap-diag-item-gm" style="color:${m.gross_margin < 50 ? "#c2410c" : "#047857"};">${fmtPct(m.gross_margin)}</div>
            </div>
        </button>
    `).join("");
}

function pilihDiagProduk(pid) {
    selectedProductId = pid;
    renderDiagList();
    renderDiagDetail(true);
}

function renderNotesHtml(list) {
    return (list || []).map((f) => `
        <div class="ap-note ${esc(f.severity)}">
            <span class="ap-note-dot"></span>
            <div>${f.title ? `<strong>${esc(f.title)}:</strong> ` : ""}${esc(f.message)}</div>
        </div>
    `).join("");
}

function renderDiagDetail(unlockChat = false) {
    const m = masterItems.find((x) => x.product_id === selectedProductId);
    if (!m) {
        $("#apDiagDetail").innerHTML = `<div class="ap-card ap-empty">Pilih menu untuk melihat diagnosis.</div>`;
        return;
    }

    if (unlockChat) {
        DimsyAgentChat.unlock(
            `Menu ${m.nama_lengkap || m.name} (${m.series}), isi ${m.yield_pcs} pcs, harga ${fmtRp(m.harga_produk)}, HPP ${fmtRp(m.total_hpp)}, laba ${fmtRp(m.laba_kotor)}/paket, margin ${fmtPct(m.gross_margin)}, terjual ${m.total_terjual} paket (Agustus ${m.terjual_agt}, September ${m.terjual_sep}), status ${m.kelas}.`,
            "diagnosis"
        );
    }

    const badgeCls = TONE_BADGE[m.status_tone] || "ap-info";
    const boxTone = m.status_tone === "bad" ? "is-bad" : (m.status_tone === "ok" ? "is-ok" : "");
    const icoName = m.status_tone === "bad" ? "bi-exclamation-circle-fill" : (m.status_tone === "ok" ? "bi-check-circle-fill" : "bi-lightbulb-fill");
    const maxBulan = Math.max(1, m.terjual_agt, m.terjual_sep);
    const pctAgt = Math.round((m.terjual_agt / maxBulan) * 100);
    const pctSep = Math.round((m.terjual_sep / maxBulan) * 100);
    const ringkasanPakar = m.rekomendasi || m.verdict_desc || "Pantau performa penjualan dan margin secara berkala.";

    const hppRows = [
        { nama: "Adonan", val: m.biaya_adonan },
        { nama: "Kulit", val: m.biaya_kulit },
        { nama: "Saus & Topping", val: m.biaya_saus },
        { nama: "Kemasan Pelengkap", val: m.biaya_kemasan },
        { nama: "Overhead Tambahan (5%)", val: m.biaya_5pct },
    ];

    $("#apDiagDetail").innerHTML = `
        <div class="ap-hero-card">
            <div class="ap-hero-top">
                <div class="ap-hero-badges">
                    <span class="ap-badge ${badgeCls}">${esc(m.kelas || m.status_label)}</span>
                    <span class="ap-algo-pill">Peringkat #${m.peringkat || "-"} &bull; ${esc(m.product_id)}</span>
                </div>
                <span class="ap-menu-sub">${esc(m.series)}</span>
            </div>

            <h2 class="ap-hero-title">${esc(m.name)}</h2>

            <div class="ap-insight-box ${boxTone}">
                <div class="ap-insight-ico"><i class="bi ${icoName}"></i></div>
                <div>
                    <div class="ap-insight-lbl">Diagnosis &amp; Rekomendasi Pakar</div>
                    <p class="ap-insight-text">${esc(ringkasanPakar)}</p>
                </div>
            </div>

            <div class="ap-hero-foot">
                <div class="ap-hero-meta">
                    <span>Isi <strong>${m.yield_pcs} pcs</strong>${m.package && m.package !== "-" ? " (Paket " + esc(m.package) + ")" : ""}</span>
                    <span>&bull;</span>
                    <span>Harga <strong>${fmtRp(m.harga_produk)}</strong> (${fmtRp(m.harga_per_pcs)}/pcs)</span>
                </div>
                <button type="button" class="ap-btn-grad" onclick="simulasikanDariMenu('${esc(m.product_id)}')">
                    <i class="bi bi-calculator"></i><span>Simulasikan Varian Baru</span>
                </button>
            </div>
        </div>

        <div class="ap-metric-strip">
            <div class="ap-metric-cell">
                <div class="ap-metric-lbl">Total Omzet</div>
                <div class="ap-metric-val">${fmtRp(m.total_omzet)}</div>
                <div class="ap-metric-sub">Agustus–September 2026</div>
            </div>
            <div class="ap-metric-cell">
                <div class="ap-metric-lbl">Total Terjual</div>
                <div class="ap-metric-val">${nf0.format(m.total_terjual)} paket</div>
                <div class="ap-metric-sub">${nf0.format(m.total_terjual * m.yield_pcs)} pcs</div>
            </div>
            <div class="ap-metric-cell">
                <div class="ap-metric-lbl">Laba / Paket</div>
                <div class="ap-metric-val">${fmtRp(m.laba_kotor)}</div>
                <div class="ap-metric-sub">HPP ${fmtRp(m.total_hpp)}</div>
            </div>
            <div class="ap-metric-cell">
                <div class="ap-metric-lbl">Margin Kotor</div>
                <div class="ap-metric-val" style="color:${m.gross_margin < 50 ? "#c2410c" : "#047857"};">${fmtPct(m.gross_margin)}</div>
                <div class="ap-metric-sub">Target sehat &ge; 50%</div>
            </div>
        </div>

        <div class="ap-card">
            <h3 class="ap-card-title">Tren penjualan bulanan</h3>
            <div class="ap-row">
                <div style="flex:1;">
                    <span class="ap-row-name">Agustus 2026</span>
                    <div class="ap-bar"><i style="width:${pctAgt}%"></i></div>
                </div>
                <div class="ap-row-right"><strong>${nf0.format(m.terjual_agt)} paket</strong></div>
            </div>
            <div class="ap-row">
                <div style="flex:1;">
                    <span class="ap-row-name">September 2026</span>
                    <div class="ap-bar is-amber"><i style="width:${pctSep}%"></i></div>
                </div>
                <div class="ap-row-right"><strong>${nf0.format(m.terjual_sep)} paket</strong></div>
            </div>
        </div>

        <div class="ap-card" style="margin-bottom:0;">
            <details class="ap-details" open>
                <summary>Catatan asisten (${(m.findings || []).length})</summary>
                <div style="margin-top:6px;">${renderNotesHtml(m.findings)}</div>
            </details>
            <details class="ap-details">
                <summary>Rincian HPP aktual (${fmtRp(m.total_hpp)} / paket)</summary>
                <div style="margin-top:6px;">
                    ${hppRows.map((r) => `
                        <div class="ap-row">
                            <span class="ap-row-name">${esc(r.nama)}</span>
                            <span class="ap-row-right"><strong>${fmtRp(r.val)}</strong></span>
                        </div>
                    `).join("")}
                    <div class="ap-row" style="border-top:1px solid #fed7aa; margin-top:4px;">
                        <span class="ap-row-name">Total HPP Aktual (${fmtRp(m.hpp_per_pcs)}/pcs)</span>
                        <span class="ap-row-right"><strong style="color:#c81e1e;">${fmtRp(m.total_hpp)}</strong></span>
                    </div>
                </div>
            </details>
        </div>
    `;
}

/* ---------- TAB 3: SIMULASI HARGA VARIAN BARU ---------- */
const simGroupKey = (p) => p.series + "|" + p.name;

function getSelectedSimGroup() {
    return simGroups.get($("#apSimMenu").value) || null;
}

function updateSimEksistingInfo() {
    const g = getSelectedSimGroup();
    if (!g) {
        $("#apSimEksistingInfo").textContent = "";
        return;
    }
    const daftar = g.variants
        .map((v) => `${v.yield_pcs} pcs (${fmtRp(v.harga_produk)})`)
        .join(", ");
    $("#apSimEksistingInfo").textContent = `Varian eksisting: ${daftar}`;
}

function buildSimDropdown() {
    simGroups = new Map();
    masterItems.forEach((p) => {
        const k = simGroupKey(p);
        if (!simGroups.has(k)) {
            simGroups.set(k, { key: k, series: p.series, name: p.name, variants: [] });
        }
        simGroups.get(k).variants.push(p);
    });
    simGroups.forEach((g) => g.variants.sort((a, b) => a.yield_pcs - b.yield_pcs));

    const bySeries = {};
    simGroups.forEach((g) => (bySeries[g.series] = bySeries[g.series] || []).push(g));

    $("#apSimMenu").innerHTML = Object.entries(bySeries).map(([ser, list]) =>
        `<optgroup label="${esc(ser)}">` +
        list.map((g) => `<option value="${esc(g.key)}">${esc(g.name)}</option>`).join("") +
        `</optgroup>`
    ).join("");

    const def = masterItems.find((m) => m.name.toLowerCase().includes("mentai cheese") && m.series === "Premium Series") || masterItems[0];
    if (def) $("#apSimMenu").value = simGroupKey(def);

    $("#apQuickIsi").innerHTML = [4, 6, 8, 10, 12, 16, 20]
        .map((v) => `<button type="button" class="ap-chip" style="padding:4px 10px; font-size:0.72rem;" onclick="setIsiSim(${v})">${v} pcs</button>`)
        .join("");

    $("#apQuickMargin").innerHTML = [45, 50, 55, 60]
        .map((v) => `<button type="button" class="ap-chip" style="padding:4px 10px; font-size:0.72rem;" onclick="setMarginSim(${v})">${v}%</button>`)
        .join("");

    updateSimEksistingInfo();
}

function onGantiSimMenu() {
    updateSimEksistingInfo();
    jalankanSimulasi(true);
}

function simulasikanDariMenu(pid) {
    const m = masterItems.find((x) => x.product_id === pid);
    if (m) {
        $("#apSimMenu").value = simGroupKey(m);
        $("#apSimIsi").value = m.yield_pcs === 8 ? 10 : 8;
        updateSimEksistingInfo();
    }
    goTab("simulasi");
    jalankanSimulasi(true);
}

function ubahIsiSim(delta) {
    const el = $("#apSimIsi");
    el.value = Math.min(100, Math.max(1, (parseInt(el.value, 10) || 4) + delta));
    jadwalkanSimulasi();
}
function setIsiSim(val) {
    $("#apSimIsi").value = val;
    jalankanSimulasi(true);
}
function ubahMarginSim(delta) {
    const el = $("#apSimMargin");
    el.value = Math.min(80, Math.max(15, (parseFloat(el.value) || 50) + delta));
    jadwalkanSimulasi();
}
function setMarginSim(val) {
    $("#apSimMargin").value = val;
    jalankanSimulasi(true);
}
function jadwalkanSimulasi() {
    clearTimeout(simTimer);
    simTimer = setTimeout(() => jalankanSimulasi(true), 220);
}

async function jalankanSimulasi(unlockChat = true) {
    const g = getSelectedSimGroup();
    const refId = g && g.variants[0] ? g.variants[0].product_id : "";
    const newIsi = parseInt($("#apSimIsi").value, 10);
    const targetMargin = parseFloat($("#apSimMargin").value);
    if (!refId || !(newIsi > 0) || !(targetMargin > 0)) return;

    $("#apSimResult").innerHTML = `<div class="ap-card" style="margin-bottom:0;">${dimsyLoading("Menghitung simulasi harga varian baru…")}</div>`;

    try {
        const res = await fetch("/api/produk/simulate", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ reference_id: refId, new_isi: newIsi, target_margin: targetMargin })
        });
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Simulasi gagal.");

        const d = json.data || {};
        const namaProduk   = d.nama_produk || (d.reference && d.reference.name) || "-";
        const kategori     = d.kategori || (d.reference && d.reference.series) || "-";
        const isiBaru      = d.isi_baru || d.new_isi || newIsi;
        const sumberRef    = d.sumber_referensi || (d.reference && d.reference.sumber_referensi) || "-";
        const hargaRekom   = d.harga_rekomendasi ?? (d.recommendation && d.recommendation.harga_jual) ?? 0;
        const hargaPcs     = d.harga_per_pcs ?? (d.recommendation && d.recommendation.harga_per_pcs) ?? 0;
        const hppPaket     = d.estimasi_hpp_paket ?? (d.hpp_breakdown && d.hpp_breakdown.total_hpp) ?? 0;
        const hppPcs       = d.estimasi_hpp_per_pcs ?? (d.hpp_breakdown && d.hpp_breakdown.hpp_per_pcs) ?? 0;
        const labaPaket    = d.estimasi_laba_kotor_paket ?? (d.recommendation && d.recommendation.laba_kotor) ?? (hargaRekom - hppPaket);
        const labaPcs      = d.estimasi_laba_kotor_per_pcs ?? (d.recommendation && d.recommendation.laba_per_pcs) ?? Math.round(labaPaket / Math.max(1, isiBaru));
        const marginPct    = d.estimasi_margin_pct ?? (d.recommendation && d.recommendation.actual_margin) ?? 0;
        const hargaKatalog = d.harga_konsisten_katalog ?? (d.hpp_breakdown && d.hpp_breakdown.harga_konsisten) ?? hargaRekom;
        const hargaMin     = d.harga_min_margin ?? (d.hpp_breakdown && d.hpp_breakdown.harga_min_margin) ?? hargaRekom;
        const targetPct    = d.target_margin_pct ?? targetMargin;

        if (unlockChat) {
            DimsyAgentChat.unlock(
                `Simulasi ${namaProduk} (${kategori}) isi ${isiBaru} pcs, target margin ${fmtPct(targetPct)}, rekomendasi harga ${fmtRp(hargaRekom)} (${fmtRp(hargaPcs)}/pcs), HPP ${fmtRp(hppPaket)}, laba kotor ${fmtRp(labaPaket)}/paket, margin ${fmtPct(marginPct)}.`,
                "simulate"
            );
        }

        const compareHtml = [
            ...(d.existing_variants || []).map((v) => `
                <tr>
                    <td>${v.yield_pcs} pcs ${v.package && v.package !== "-" ? "(Paket " + esc(v.package) + ")" : ""}</td>
                    <td>${fmtRp(v.total_hpp)}</td>
                    <td>${fmtRp(v.harga_produk)}</td>
                    <td>${fmtRp(v.harga_per_pcs)}</td>
                    <td>${fmtPct(v.gross_margin)}</td>
                </tr>
            `),
            `<tr class="is-sim">
                <td>${isiBaru} pcs (Simulasi)</td>
                <td>${fmtRp(hppPaket)}</td>
                <td>${fmtRp(hargaRekom)}</td>
                <td>${fmtRp(hargaPcs)}</td>
                <td>${fmtPct(marginPct)}</td>
            </tr>`
        ].join("");

        $("#apSimResult").innerHTML = `
            <div class="ap-hero-card">
                <div class="ap-hero-top">
                    <div class="ap-hero-badges">
                        <span class="ap-badge ${marginPct >= 50 ? "ap-ok" : "ap-warn"}">Proyeksi Margin ${fmtPct(marginPct)}</span>
                        <span class="ap-algo-pill">${esc(kategori)} &bull; isi ${isiBaru} pcs</span>
                    </div>
                </div>

                <div class="ap-sim-hero-grid">
                    <div>
                        <div class="ap-menu-sub" style="font-weight:600; color:#c2410c;">Rekomendasi Harga Jual &bull; ${esc(namaProduk)}</div>
                        <div class="ap-sim-price-big">${fmtRp(hargaRekom)}</div>
                        <span class="ap-sim-pcs-pill">
                            <i class="bi bi-tag-fill"></i>
                            <span>${fmtRp(hargaPcs)} / pcs</span>
                        </span>
                    </div>

                    <div class="ap-sim-stats">
                        <div class="ap-sim-stat-box">
                            <div class="ap-sim-stat-lbl">Estimasi HPP</div>
                            <div class="ap-sim-stat-val">${fmtRp(hppPaket)}</div>
                            <div class="ap-sim-stat-sub">${fmtRp(hppPcs)} / pcs</div>
                        </div>
                        <div class="ap-sim-stat-box">
                            <div class="ap-sim-stat-lbl">Laba Kotor / Paket</div>
                            <div class="ap-sim-stat-val" style="color:#c81e1e;">${fmtRp(labaPaket)}</div>
                            <div class="ap-sim-stat-sub">${fmtRp(labaPcs)} / pcs</div>
                        </div>
                    </div>
                </div>

                <div class="ap-hero-foot" style="margin-top:14px;">
                    <div class="ap-hero-meta">
                        <i class="bi bi-info-circle" style="color:#ea580c;"></i>
                        <span>Acuan: <strong>${esc(sumberRef)}</strong></span>
                    </div>
                </div>
            </div>

            <div class="ap-tier-grid">
                <div class="ap-tier-card">
                    <div class="ap-tier-lbl">Tangga Harga Katalog</div>
                    <div class="ap-tier-price">${fmtRp(hargaKatalog)}</div>
                    <div class="ap-tier-meta">Efisiensi / penyesuaian isi</div>
                </div>
                <div class="ap-tier-card">
                    <div class="ap-tier-lbl">Batas Minimal Margin (${fmtPct(targetPct)})</div>
                    <div class="ap-tier-price">${fmtRp(hargaMin)}</div>
                    <div class="ap-tier-meta">HPP &divide; (1 &minus; target)</div>
                </div>
                <div class="ap-tier-card is-main">
                    <div class="ap-tier-lbl">Harga Rekomendasi Final</div>
                    <div class="ap-tier-price">${fmtRp(hargaRekom)}</div>
                    <div class="ap-tier-meta">Laba ${fmtRp(labaPcs)}/pcs &bull; ${fmtPct(marginPct)}</div>
                </div>
            </div>

            <div class="ap-card">
                <h3 class="ap-card-title">Banding dengan varian eksisting</h3>
                <div style="overflow-x:auto;">
                    <table class="ap-mini-tbl">
                        <thead>
                            <tr>
                                <th>Ukuran</th>
                                <th>HPP</th>
                                <th>Harga Jual</th>
                                <th>Harga/pcs</th>
                                <th>Margin</th>
                            </tr>
                        </thead>
                        <tbody>${compareHtml}</tbody>
                    </table>
                </div>
            </div>

            <div class="ap-card" style="margin-bottom:0;">
                <details class="ap-details" open>
                    <summary>Catatan asisten (${(d.notes || []).length})</summary>
                    <div style="margin-top:6px;">${renderNotesHtml(d.notes)}</div>
                </details>
            </div>
        `;
    } catch (err) {
        $("#apSimResult").innerHTML = `<div class="ap-card" style="margin-bottom:0; color:#b91c1c; font-size:0.84rem;">${esc(err.message)}</div>`;
    }
}

/* ---------- Inisialisasi ---------- */
(async () => {
    $("#apCatalogGrid").innerHTML = `<div class="ap-card" style="grid-column:1/-1;">${dimsyLoading("Memuat katalog produk…")}</div>`;
    try {
        const res = await fetch("/api/produk/catalog");
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Gagal memuat data produk.");

        masterItems = json.items || [];
        catalogItems = [...masterItems];
        summaryData = json.summary || null;
        if (masterItems.length > 0) selectedProductId = masterItems[0].product_id;

        renderSummaryPill();
        renderSeriesChips();
        renderKatalog();
        buildSimDropdown();
        DimsyAgentChat.unlock(
            `Menampilkan seluruh ${masterItems.length} varian menu katalog Dapoyumya.`,
            "catalog"
        );
    } catch (err) {
        $("#apSummaryStrip").innerHTML = `<span style="color:#b91c1c;">Gagal memuat (${esc(err.message)})</span>`;
        $("#apCatalogGrid").innerHTML = `<div class="ap-card ap-empty" style="grid-column:1/-1; color:#b91c1c;">${esc(err.message)}</div>`;
    }
})();
</script>
<?= $this->endSection() ?>