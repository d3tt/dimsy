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
        --dy-amber: #d97706;
        --dy-ink: #1c1917;
        --dy-muted: #78716c;
        --dy-border: #efe5d8;
        --dy-line: #f5eee6;
    }

    .an-wrap {
        width: 100%;
        max-width: 1240px;
        margin: 0 auto;
        padding: 4px 0 42px 0;
    }

    /* Header Halaman */
    .an-top-header { margin-bottom: 16px; }
    .an-back-pill {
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
    .an-back-pill:hover { color: var(--dy-red); border-color: #fdba74; background: #fff7ed; }

    .an-title-line { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .an-page-title {
        font-size: 1.78rem;
        font-weight: 700;
        color: var(--dy-ink);
        letter-spacing: -0.02em;
        margin: 0;
        line-height: 1.2;
    }
    .an-page-title span {
        background: var(--dy-grad-brand);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .an-algo-pill {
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
    .an-guide-trigger {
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
    .an-guide-trigger:hover {
        background: #0f9d76;
        border-color: #0f9d76;
        color: #ffffff;
        transform: translateY(-1px);
    }

    /* 1 Baris Catatan Dimsy Tanpa Kotak */
    .an-dimsy-line {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 6px;
        font-size: 0.83rem;
        color: #57534e;
        line-height: 1.45;
    }
    .an-dimsy-line img {
        width: 22px;
        height: 22px;
        object-fit: contain;
        flex-shrink: 0;
        transform-origin: center bottom;
    }
    .an-dimsy-line:hover img {
        animation: dyTuing 0.85s cubic-bezier(0.28, 0.84, 0.42, 1) infinite;
    }
    .an-dimsy-line strong { color: var(--dy-ink); font-weight: 600; }

    /* Baris Navigasi Tab (Kiri) + Kapsul Ringkasan (Kanan) */
    .an-nav-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 18px;
        flex-wrap: wrap;
    }
    .an-tabs {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        padding: 4px;
        border-radius: 50px;
        flex-wrap: wrap;
    }
    .an-tab-btn {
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
    .an-tab-btn:hover { color: var(--dy-red); background: #fff7ed; }
    .an-tab-btn[aria-current="page"] {
        background: var(--dy-grad-brand);
        color: #ffffff;
        font-weight: 600;
        box-shadow: 0 5px 14px rgba(200, 30, 30, 0.2);
    }

    /* Kapsul Ringkasan */
    .an-summary-pill {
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
    .an-summary-pill strong { color: var(--dy-ink); font-weight: 600; }
    .an-sum-sep { width: 1px; height: 13px; background: #e8ddd0; display: inline-block; }

    /* Layout Utama: Konten Kiri + Kolom Chat Kanan */
    .an-workspace {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 390px;
        gap: 20px;
        align-items: start;
    }
    .an-main-col { min-width: 0; }
    .an-chat-col {
        position: sticky;
        top: 84px;
        min-width: 0;
    }
    .an-chat-col #dyAgentChatBox {
        margin-top: 0;
    }

    .an-screen[hidden] { display: none !important; }

    /* Kartu Dasar & Hero */
    .an-card {
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 20px;
        padding: 18px 20px;
        margin-bottom: 14px;
    }

    /* Kartu Hasil Sentimen Terpusat & Berwarna Sesuai Kelas */
    .an-result-hero {
        position: relative;
        overflow: hidden;
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 20px;
        padding: 24px;
        margin-bottom: 14px;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
    }
    .an-result-hero::before {
        content: "";
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 4px;
    }
    .an-result-hero.is-pos {
        background: linear-gradient(180deg, #ecfdf5 0%, #ffffff 70%);
        border-color: #a7f3d0;
    }
    .an-result-hero.is-pos::before { background: #10b981; }

    .an-result-hero.is-neu {
        background: linear-gradient(180deg, #fef3c7 0%, #ffffff 70%);
        border-color: #fde68a;
    }
    .an-result-hero.is-neu::before { background: #f59e0b; }

    .an-result-hero.is-neg {
        background: linear-gradient(180deg, #fef2f2 0%, #ffffff 70%);
        border-color: #fecaca;
    }
    .an-result-hero.is-neg::before { background: #ef4444; }

    .an-res-big {
        font-size: 2.05rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        line-height: 1.15;
        margin: 2px 0;
        text-align: center;
    }
    .an-res-big.is-pos { color: #059669; }
    .an-res-big.is-neu { color: #d97706; }
    .an-res-big.is-neg { color: #dc2626; }

    .an-res-sub {
        font-size: 0.81rem;
        color: #57534e;
        text-align: center;
        line-height: 1.5;
    }

    /* 3 Kartu Proporsi Sentimen */
    .an-kpi-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 14px; }
    .an-kpi-card {
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 18px;
        padding: 15px 16px;
    }
    .an-kpi-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
    .an-kpi-lbl { font-size: 0.78rem; font-weight: 600; color: #57534e; }
    .an-kpi-val { font-size: 1.58rem; font-weight: 700; color: var(--dy-ink); line-height: 1.15; }

    /* Badge */
    .an-badge {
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
    .an-ok { background: #d1fae5; color: #047857; }
    .an-warn { background: #fde68a; color: #b45309; }
    .an-bad { background: #fee2e2; color: #b91c1c; }

    /* Progress Bar & Stacked Bar */
    .an-bar { height: 7px; border-radius: 50px; background: #f8f1e8; overflow: hidden; margin-top: 8px; }
    .an-bar i { display: block; height: 100%; border-radius: 50px; }
    .an-bar.is-pos i { background: #10b981; }
    .an-bar.is-neu i { background: #f59e0b; }
    .an-bar.is-neg i { background: #dc2626; }

    .an-stack {
        display: flex;
        height: 8px;
        border-radius: 50px;
        overflow: hidden;
        background: #f5f0ea;
        min-width: 120px;
    }
    .an-stack .s-pos { background: #10b981; }
    .an-stack .s-neu { background: #f59e0b; }
    .an-stack .s-neg { background: #dc2626; }

    /* Baris Filter & Chips */
    .an-bar-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin: 0 0 12px 0;
        flex-wrap: wrap;
    }
    .an-chips { display: flex; gap: 6px; flex-wrap: wrap; }
    .an-chip {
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
    .an-chip:hover { border-color: #fdba74; background: #fffaf5; color: var(--dy-orange); }
    .an-chip[aria-pressed="true"] {
        background: var(--dy-grad-brand);
        border-color: transparent;
        color: #ffffff;
        font-weight: 600;
    }

    .an-search-box { position: relative; display: flex; align-items: center; width: 220px; }
    .an-search-ico { position: absolute; left: 13px; color: var(--dy-orange); font-size: 0.85rem; pointer-events: none; }
    .an-search-input {
        width: 100%;
        font-size: 0.8rem;
        padding: 8px 14px 8px 36px;
        border: 1px solid var(--dy-border);
        border-radius: 50px;
        background: #ffffff;
        color: var(--dy-ink);
        outline: none;
    }
    .an-search-input:focus { border-color: var(--dy-orange); }

    /* Rekomendasi & Saran AI */
    .an-card-title { font-size: 0.94rem; font-weight: 600; color: var(--dy-ink); margin: 0 0 10px 0; }
    .an-rec-list { display: flex; flex-direction: column; gap: 8px; }
    .an-rec-item {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 10px 13px;
        border-radius: 13px;
        background: #fcfaf8;
        border: 1px solid var(--dy-line);
        font-size: 0.81rem;
        color: #292524;
        line-height: 1.5;
    }
    .an-rec-dot { width: 8px; height: 8px; border-radius: 50%; margin-top: 6px; flex-shrink: 0; background: var(--dy-amber); }
    .an-rec-item.is-alert .an-rec-dot { background: var(--dy-red); }
    .an-rec-item.is-good .an-rec-dot { background: #10b981; }

    /* Tabel */
    .an-tbl { width: 100%; border-collapse: collapse; font-size: 0.79rem; }
    .an-tbl th {
        text-align: left;
        font-size: 0.7rem;
        font-weight: 600;
        color: #8c8279;
        padding: 8px 9px;
        border-bottom: 1px solid var(--dy-border);
        white-space: nowrap;
    }
    .an-tbl td { padding: 9px; border-bottom: 1px solid var(--dy-line); color: #292524; vertical-align: middle; }
    .an-tbl tbody tr:last-child td { border-bottom: none; }
    .an-tbl tbody tr:hover { background: #fffaf5; }

    .an-uji-grid { display: grid; grid-template-columns: 1fr; gap: 14px; }

    .an-label { display: block; font-size: 0.76rem; font-weight: 600; color: #57534e; margin: 13px 0 5px 0; }
    .an-label:first-child { margin-top: 0; }
    .an-select, .an-input, .an-textarea {
        width: 100%;
        font-size: 0.84rem;
        padding: 9px 12px;
        border: 1px solid var(--dy-border);
        border-radius: 12px;
        background: #fdfbf8;
        color: var(--dy-ink);
        outline: none;
    }
    .an-select:focus, .an-input:focus, .an-textarea:focus { border-color: var(--dy-orange); background: #ffffff; }
    .an-textarea { min-height: 92px; resize: vertical; line-height: 1.5; }

    .an-form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-top: 14px;
        align-items: end;
    }
    .an-form-row .an-label {
        margin-top: 0;
        white-space: nowrap;
        font-size: 0.74rem;
    }
    .an-form-row .an-input,
    .an-form-row .an-select {
        height: 42px;
    }

    .an-btn-grad {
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
    .an-btn-grad:hover { opacity: 0.93; }

    .an-proba-row { display: flex; align-items: center; gap: 12px; margin-bottom: 9px; font-size: 0.8rem; }
    .an-proba-row:last-child { margin-bottom: 0; }
    .an-proba-lbl { width: 64px; font-weight: 600; color: var(--dy-ink); flex-shrink: 0; }
    .an-proba-val { width: 52px; text-align: right; font-weight: 700; color: var(--dy-ink); flex-shrink: 0; }

    .an-clean-box {
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.76rem;
        background: #fcfaf8;
        border: 1px solid var(--dy-line);
        border-radius: 12px;
        padding: 10px 12px;
        color: #44403c;
        line-height: 1.5;
    }

    /* Daftar Ulasan Cards */
    .an-rev-list { display: flex; flex-direction: column; gap: 10px; }
    .an-rev-item {
        background: #ffffff;
        border: 1px solid var(--dy-border);
        border-radius: 16px;
        padding: 14px 18px;
    }
    .an-rev-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 6px;
    }
    .an-rev-text { font-size: 0.84rem; color: var(--dy-ink); line-height: 1.55; margin: 0 0 8px 0; }
    .an-rev-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        font-size: 0.74rem;
        color: var(--dy-muted);
        padding-top: 8px;
        border-top: 1px solid var(--dy-line);
    }

    .an-empty { text-align: center; color: var(--dy-muted); padding: 28px 16px; font-size: 0.83rem; }

    /* Modal Panduan Minimalis */
    .an-modal-backdrop {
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
    .an-modal-backdrop[hidden] { display: none !important; }
    .an-modal {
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
    .an-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 22px 12px;
    }
    .an-modal-title { font-size: 1.04rem; font-weight: 700; color: var(--dy-ink); margin: 0 0 2px; }
    .an-modal-sub { font-size: 0.76rem; color: var(--dy-muted); margin: 0; }
    .an-modal-close {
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
    .an-modal-close:hover { background: #fff7ed; color: var(--dy-red); border-color: #fdba74; }

    .an-modal-tabs {
        display: inline-flex;
        gap: 4px;
        margin: 0 22px 4px;
        padding: 3px;
        background: #faf6f1;
        border: 1px solid var(--dy-line);
        border-radius: 50px;
        width: fit-content;
    }
    .an-modal-tab {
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
    .an-modal-tab:hover { color: var(--dy-orange); }
    .an-modal-tab[aria-selected="true"] {
        background: var(--dy-grad-brand);
        color: #ffffff;
        box-shadow: 0 3px 10px rgba(200, 30, 30, 0.16);
    }

    .an-modal-body {
        padding: 14px 22px 18px;
        overflow-y: auto;
        flex: 1;
    }
    .an-guide-pane[hidden] { display: none !important; }

    .an-guide-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
    .an-guide-box {
        background: #fcfaf8;
        border: 1px solid var(--dy-line);
        border-radius: 15px;
        padding: 14px;
    }
    .an-guide-ico {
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
    .an-guide-box h4 { font-size: 0.83rem; font-weight: 700; color: var(--dy-ink); margin: 0 0 4px; }
    .an-guide-box p { font-size: 0.74rem; color: #57534e; line-height: 1.48; margin: 0; }

    .an-guide-tip {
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

    .an-ex-list { display: grid; gap: 8px; }
    .an-example-card {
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
    .an-example-card:hover { border-color: #fed7aa; }
    .an-example-card h4 { font-size: 0.81rem; font-weight: 600; color: var(--dy-ink); margin: 0 0 2px; }
    .an-ex-path { font-size: 0.72rem; color: var(--dy-muted); }
    .an-try-btn {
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
    .an-try-btn:hover { background: var(--dy-grad-brand); border-color: transparent; color: #ffffff; }

    .an-prompt-sec {
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid var(--dy-line);
    }
    .an-prompt-lbl {
        font-size: 0.73rem;
        font-weight: 600;
        color: var(--dy-muted);
        margin-bottom: 8px;
    }
    .an-prompt-chips { display: flex; flex-wrap: wrap; gap: 7px; }
    .an-prompt-chip {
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
    .an-prompt-chip i { color: #ea580c; font-size: 0.72rem; }
    .an-prompt-chip:hover { border-color: #fdba74; background: #fff7ed; color: #c2410c; }
    .an-prompt-chip.is-copied { border-color: #86dfc1; background: #e6f7f1; color: #047857; }
    .an-prompt-chip.is-copied i { color: #047857; }

    .an-rule-list { display: grid; gap: 6px; margin-bottom: 12px; }
    .an-rule-row {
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
    .an-formula-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; }
    .an-formula-box {
        background: #fffaf5;
        border: 1px solid #f5e2cf;
        border-radius: 12px;
        padding: 10px 12px;
        font-size: 0.73rem;
        color: #57534e;
        line-height: 1.45;
    }
    .an-formula-box strong { display: block; color: var(--dy-ink); font-size: 0.75rem; margin-bottom: 2px; }

    .an-modal-foot {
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
    .an-modal-foot a { color: #c2410c; font-weight: 600; text-decoration: none; }
    .an-modal-foot a:hover { text-decoration: underline; }

    @media (max-width: 1024px) {
        .an-workspace { grid-template-columns: 1fr; }
        .an-chat-col { position: static; }
    }
    @media (max-width: 991.98px) {
        .an-kpi-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 680px) {
        .an-guide-grid, .an-formula-grid { grid-template-columns: 1fr; }
        .an-example-card, .an-rule-row { flex-direction: column; align-items: flex-start; }
    }
    @media (max-width: 640px) {
        .an-form-row { grid-template-columns: 1fr; }
        .an-search-box { width: 100%; }
    }
</style>

<div class="an-wrap">

    <!-- Header Halaman -->
    <div class="an-top-header">
        <a href="/chat" class="an-back-pill">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke beranda</span>
        </a>
        <div class="an-title-line">
            <h1 class="an-page-title">Agent <span>Sentiment</span></h1>
            <span class="an-algo-pill">TF-IDF + Naive Bayes</span>
            <button type="button" class="an-guide-trigger" onclick="bukaModalPanduanAgent()">
                <i class="bi bi-book"></i>
                <span>Panduan &amp; Contoh</span>
            </button>
        </div>
        <div class="an-dimsy-line">
            <img src="/img/dimsy_mascot.png" alt="Dimsy">
            <span id="anDimsyNote">Memuat analitik ulasan pelanggan dan model klasifikasi sentimen…</span>
        </div>
    </div>

    <!-- Baris Tab Navigasi (Kiri) + Kapsul Ringkasan (Kanan) -->
    <div class="an-nav-bar">
        <nav class="an-tabs" id="anTabs" aria-label="Menu Agent Sentiment">
            <button type="button" class="an-tab-btn" data-go="uji" aria-current="page">
                <i class="bi bi-chat-square-text"></i>
                <span>Analisis Ulasan Baru</span>
            </button>
            <button type="button" class="an-tab-btn" data-go="ringkasan">
                <i class="bi bi-bar-chart-line"></i>
                <span>Ringkasan &amp; Evaluasi</span>
            </button>
            <button type="button" class="an-tab-btn" data-go="ulasan">
                <i class="bi bi-list-ul"></i>
                <span>Daftar Ulasan</span>
            </button>
        </nav>

        <div id="anSummaryPill" class="an-summary-pill">
            Memuat ringkasan…
        </div>
    </div>

    <!-- WORKSPACE 2 KOLOM: KONTEN AGENT (KIRI) + KOLOM CHAT DIMSY (KANAN) -->
    <div class="an-workspace">
        <div class="an-main-col">

            <!-- TAB 1: ANALISIS ULASAN BARU (DEFAULT AKTIF) -->
            <section class="an-screen" id="s-uji">
                <div class="an-uji-grid">
                    <div class="an-card" style="margin-bottom:0;">
                        <h2 class="an-card-title" style="margin-bottom:12px;">Klasifikasi ulasan pelanggan</h2>

                        <label class="an-label" for="anProduk">Produk yang diulas</label>
                        <select id="anProduk" class="an-select"></select>

                        <div class="an-form-row">
                            <div>
                                <label class="an-label" for="anNama">Nama pelanggan (opsional)</label>
                                <input type="text" id="anNama" class="an-input" placeholder="Mis. Ibu Sari">
                            </div>
                            <div>
                                <label class="an-label" for="anTempat">Tempat pembelian</label>
                                <select id="anTempat" class="an-select">
                                    <option value="SP">Stand SP</option>
                                    <option value="Batu Aji">Stand Batu Aji</option>
                                </select>
                            </div>
                        </div>

                        <label class="an-label" for="anRating">Rating (1–5)</label>
                        <select id="anRating" class="an-select">
                            <option value="5" selected>5 — Sangat Puas</option>
                            <option value="4">4 — Puas</option>
                            <option value="3">3 — Biasa Saja</option>
                            <option value="2">2 — Kurang Puas</option>
                            <option value="1">1 — Sangat Kecewa</option>
                        </select>

                        <label class="an-label" for="anTeks">Teks ulasan (minimal 3 kata)</label>
                        <textarea id="anTeks" class="an-textarea" placeholder="Tulis ulasan pelanggan di sini..."></textarea>

                        <div class="an-chips" style="margin-top:8px;">
                            <button type="button" class="an-chip" style="padding:4px 10px; font-size:0.72rem;" onclick="isiContoh('pos')">Contoh Positif</button>
                            <button type="button" class="an-chip" style="padding:4px 10px; font-size:0.72rem;" onclick="isiContoh('neu')">Contoh Netral</button>
                            <button type="button" class="an-chip" style="padding:4px 10px; font-size:0.72rem;" onclick="isiContoh('neg')">Contoh Negatif</button>
                        </div>

                        <button type="button" class="an-btn-grad" onclick="jalankanAnalisisUlasan()">
                            <i class="bi bi-stars"></i>
                            <span>Analisis Sentimen Ulasan</span>
                        </button>
                    </div>

                    <div id="anAnalyzeResult">
                        <div class="an-card an-empty" style="margin-bottom:0;">
                            Isi form ulasan di atas atau klik salah satu tombol contoh, lalu tekan <strong>Analisis Sentimen Ulasan</strong> untuk melihat hasil klasifikasi dan membuka kolom chat Dimsy di kanan.
                        </div>
                    </div>
                </div>
            </section>

            <!-- TAB 2: RINGKASAN & EVALUASI -->
            <section class="an-screen" id="s-ringkasan" hidden>
                <div class="an-kpi-grid" id="anKpiGrid"></div>

                <div class="an-card">
                    <h3 class="an-card-title">Saran evaluasi dari AI (batas keluhan &ge; 25%, minimal 3 ulasan)</h3>
                    <div class="an-rec-list" id="anRecList"></div>
                </div>

                <div class="an-card">
                    <div class="an-bar-row">
                        <div class="an-chips" id="anGroupChips">
                            <button type="button" class="an-chip" data-g="produk" aria-pressed="true">Per Produk</button>
                            <button type="button" class="an-chip" data-g="kategori" aria-pressed="false">Per Kategori</button>
                            <button type="button" class="an-chip" data-g="kanal" aria-pressed="false">Per Cabang</button>
                            <button type="button" class="an-chip" data-g="aspek" aria-pressed="false">Per Aspek Utama</button>
                        </div>
                        <div class="an-search-box">
                            <i class="bi bi-search an-search-ico"></i>
                            <input type="text" id="anGroupSearch" class="an-search-input"
                                   placeholder="Cari kelompok..." oninput="renderGroupTable()">
                        </div>
                    </div>

                    <div style="overflow-x:auto;">
                        <table class="an-tbl">
                            <thead id="anGroupHead"></thead>
                            <tbody id="anGroupBody"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- TAB 3: DAFTAR ULASAN -->
            <section class="an-screen" id="s-ulasan" hidden>
                <div class="an-bar-row">
                    <div class="an-chips" id="anRevFilterChips"></div>
                    <div class="an-search-box">
                        <i class="bi bi-search an-search-ico"></i>
                        <input type="text" id="anRevSearch" class="an-search-input"
                               placeholder="Cari isi ulasan, produk, nama..." oninput="renderReviewList()">
                    </div>
                </div>
                <div class="an-rev-list" id="anRevList"></div>
            </section>

        </div>

        <!-- KOLOM KANAN: CHAT DIMSY AGENT -->
        <aside class="an-chat-col">
            <?= $this->include('layout/agent_chat_box') ?>
        </aside>
    </div>

    <!-- MODAL PANDUAN MINIMALIS: AGENT SENTIMENT -->
    <div id="anGuideModal" class="an-modal-backdrop" hidden onclick="if(event.target===this) tutupModalPanduanAgent()">
        <div class="an-modal" role="dialog" aria-modal="true" aria-labelledby="anGuideTitle">
            <div class="an-modal-head">
                <div>
                    <h2 id="anGuideTitle" class="an-modal-title">Panduan Agent Sentiment</h2>
                    <p class="an-modal-sub">Ringkasan evaluasi ulasan pelanggan, klasifikasi Naive Bayes, dan filter keluhan.</p>
                </div>
                <button type="button" class="an-modal-close" onclick="tutupModalPanduanAgent()" aria-label="Tutup panduan">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="an-modal-tabs" role="tablist">
                <button type="button" class="an-modal-tab" data-gtab="cara" aria-selected="true" onclick="pilihTabPanduan('cara')">Fitur</button>
                <button type="button" class="an-modal-tab" data-gtab="contoh" aria-selected="false" onclick="pilihTabPanduan('contoh')">Contoh Cepat</button>
                <button type="button" class="an-modal-tab" data-gtab="aturan" aria-selected="false" onclick="pilihTabPanduan('aturan')">Aturan</button>
            </div>

            <div class="an-modal-body">

                <!-- Sub-tab 1: Fitur -->
                <div class="an-guide-pane" id="gp-an-cara">
                    <div class="an-guide-grid">
                        <div class="an-guide-box">
                            <span class="an-guide-ico"><i class="bi bi-chat-square-text"></i></span>
                            <h4>Analisis Ulasan Baru</h4>
                            <p>Uji klasifikasi ulasan baru untuk lihat probabilitas Naive Bayes, hasil preprocessing TF-IDF, dan saran AI.</p>
                        </div>
                        <div class="an-guide-box">
                            <span class="an-guide-ico"><i class="bi bi-bar-chart-line"></i></span>
                            <h4>Ringkasan &amp; Evaluasi</h4>
                            <p>Pantau proporsi Positif, Netral, Negatif beserta tabel evaluasi per produk, kategori, cabang, dan aspek.</p>
                        </div>
                        <div class="an-guide-box">
                            <span class="an-guide-ico"><i class="bi bi-list-ul"></i></span>
                            <h4>Daftar Ulasan</h4>
                            <p>Saring riwayat ulasan berdasarkan sentimen atau cari kata kunci nama pelanggan, menu, dan aspek keluhan.</p>
                        </div>
                    </div>
                    <div class="an-guide-tip">
                        <i class="bi bi-lightbulb-fill"></i>
                        <span><strong>Tips:</strong> Setiap tab punya ruang chat Dimsy sendiri—tab <strong>Analisis Ulasan Baru</strong> terbuka setelah form dijalankan, sedangkan <strong>Ringkasan &amp; Evaluasi</strong> dan <strong>Daftar Ulasan</strong> langsung siap ditanya.</span>
                    </div>
                </div>

                <!-- Sub-tab 2: Contoh Cepat -->
                <div class="an-guide-pane" id="gp-an-contoh" hidden>
                    <div class="an-ex-list">
                        <div class="an-example-card">
                            <div>
                                <h4>Uji klasifikasi ulasan keluhan kemasan negatif</h4>
                                <div class="an-ex-path">Analisis Ulasan Baru &rarr; Contoh Negatif &rarr; Prediksi AI</div>
                            </div>
                            <button type="button" class="an-try-btn" onclick="cobaContohSentimen('uji_negatif')">Coba &rarr;</button>
                        </div>

                        <div class="an-example-card">
                            <div>
                                <h4>Cek aspek keluhan pelanggan paling dominan</h4>
                                <div class="an-ex-path">Ringkasan &amp; Evaluasi &rarr; Per Aspek Utama</div>
                            </div>
                            <button type="button" class="an-try-btn" onclick="cobaContohSentimen('aspek_keluhan')">Coba &rarr;</button>
                        </div>

                        <div class="an-example-card">
                            <div>
                                <h4>Saring semua ulasan bersentimen Negatif</h4>
                                <div class="an-ex-path">Daftar Ulasan &rarr; Filter Negatif</div>
                            </div>
                            <button type="button" class="an-try-btn" onclick="cobaContohSentimen('ulasan_negatif')">Coba &rarr;</button>
                        </div>
                    </div>

                    <div class="an-prompt-sec">
                        <div class="an-prompt-lbl">Contoh tanya di Chat Agent Sentiment (klik untuk salin):</div>
                        <div class="an-prompt-chips">
                            <button type="button" class="an-prompt-chip" onclick="salinPromptSentimen(this, 'Kenapa ulasan yang baru aku uji masuk kategori sentimen tersebut?')">
                                <i class="bi bi-clipboard"></i><span>Uji Ulasan: Kenapa masuk sentimen ini?</span>
                            </button>
                            <button type="button" class="an-prompt-chip" onclick="salinPromptSentimen(this, 'Produk mana saja yang keluhan negatifnya sudah melewati batas 25%?')">
                                <i class="bi bi-clipboard"></i><span>Ringkasan: Produk dengan keluhan &ge;25%</span>
                            </button>
                            <button type="button" class="an-prompt-chip" onclick="salinPromptSentimen(this, 'Menu apa saja yang paling sering mendapat pujian positif dari pelanggan?')">
                                <i class="bi bi-clipboard"></i><span>Daftar Ulasan: Menu paling banyak dipuji</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Sub-tab 3: Aturan -->
                <div class="an-guide-pane" id="gp-an-aturan" hidden>
                    <div class="an-rule-list">
                        <div class="an-rule-row">
                            <span class="an-badge an-ok">Positif</span>
                            <span>Ulasan bernada puas atau pujian terhadap rasa, kemasan, maupun layanan</span>
                        </div>
                        <div class="an-rule-row">
                            <span class="an-badge an-warn">Netral</span>
                            <span>Ulasan informatif atau standar tanpa keluhan berat maupun pujian kuat</span>
                        </div>
                        <div class="an-rule-row">
                            <span class="an-badge an-bad">Negatif</span>
                            <span>Keluhan atau kekecewaan pelanggan; diprioritaskan untuk tindak lanjut</span>
                        </div>
                    </div>

                    <div class="an-formula-grid">
                        <div class="an-formula-box">
                            <strong>Batas Evaluasi AI</strong>
                            Produk, cabang, atau aspek ditandai <strong>Perlu Evaluasi</strong> jika keluhan negatif &ge; 25% dari minimal 3 ulasan.
                        </div>
                        <div class="an-formula-box">
                            <strong>TF-IDF + Naive Bayes</strong>
                            Teks ulasan (min. 3 kata) dibersihkan terlebih dahulu, lalu dihitung probabilitas untuk 3 kelas sentimen.
                        </div>
                    </div>
                </div>

            </div>

            <div class="an-modal-foot">
                <span>Ulasan pelanggan Stand SP &amp; Batu Aji</span>
                <a href="javascript:void(0)" onclick="fokusKeChatSentimen()">Tanya di Chat Agent Sentiment &rarr;</a>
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
const esc = (s) => String(s ?? "").replace(/[&<>"]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));

function bukaModalDataSistem() { window.location.href = "/data-sistem"; }

function bukaModalPanduanAgent(tab = "cara") {
    pilihTabPanduan(tab);
    $("#anGuideModal").hidden = false;
    document.body.style.overflow = "hidden";
}

function tutupModalPanduanAgent() {
    $("#anGuideModal").hidden = true;
    document.body.style.overflow = "";
}

function fokusKeChatSentimen() {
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
    document.querySelectorAll(".an-modal-tab").forEach((b) => {
        b.setAttribute("aria-selected", String(b.dataset.gtab === tab));
    });
    document.querySelectorAll(".an-guide-pane").forEach((p) => {
        p.hidden = p.id !== "gp-an-" + tab;
    });
}

function cobaContohSentimen(skenario) {
    tutupModalPanduanAgent();

    if (skenario === "aspek_keluhan") {
        groupMode = "aspek";
        document.querySelectorAll("#anGroupChips .an-chip").forEach((x) => {
            x.setAttribute("aria-pressed", String(x.dataset.g === "aspek"));
        });
        $("#anGroupSearch").value = "";
        goTab("ringkasan");
        renderGroupTable();
        return;
    }

    if (skenario === "uji_negatif") {
        goTab("uji");
        isiContoh("neg");
        jalankanAnalisisUlasan();
        return;
    }

    if (skenario === "ulasan_negatif") {
        revFilter = "Negatif";
        $("#anRevSearch").value = "";
        renderRevFilterChips();
        goTab("ulasan");
    }
}

function salinPromptSentimen(btn, teks) {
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
    if (e.key === "Escape" && !$("#anGuideModal").hidden) tutupModalPanduanAgent();
});

let cacheData = null;
let groupMode = "produk";
let revFilter = "";

function sentBadgeCls(s) {
    if (s === "Positif") return "an-ok";
    if (s === "Negatif") return "an-bad";
    return "an-warn";
}
function sentColorCls(s) {
    if (s === "Positif") return "is-pos";
    if (s === "Negatif") return "is-neg";
    return "is-neu";
}

/* ---------- Navigasi 3 Tab ---------- */
function goTab(name) {
    document.querySelectorAll(".an-screen").forEach((s) => (s.hidden = s.id !== "s-" + name));
    document.querySelectorAll("#anTabs button").forEach((b) => {
        if (b.dataset.go !== name) b.removeAttribute("aria-current");
        else b.setAttribute("aria-current", "page");
    });
    DimsyAgentChat.switchMode(name);
    if (name === "ringkasan" && cacheData) {
        renderKpiCards();
        renderRekomendasi();
        renderGroupTable();
    }
    if (name === "ulasan") renderReviewList();
    window.scrollTo({ top: 0, behavior: "smooth" });
}
$("#anTabs").onclick = (e) => {
    const b = e.target.closest("[data-go]");
    if (b) goTab(b.dataset.go);
};

/* ---------- Muat Overview ---------- */
async function muatOverview(keepLoading = true) {
    if (keepLoading && !$("#s-ringkasan").hidden) {
        $("#anKpiGrid").innerHTML = `<div class="an-card" style="grid-column:1/-1;">${dimsyLoading("Memuat ringkasan sentimen pelanggan…")}</div>`;
    }
    try {
        const res = await fetch("/api/sentimen/overview");
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Gagal memuat Agent Sentiment.");

        cacheData = json;
        renderHeader();
        renderKpiCards();
        renderRekomendasi();
        renderGroupTable();
        buildProdukDropdown();
        renderRevFilterChips();
        renderReviewList();

        const r = cacheData.ringkasan || { total: 0, persen: {} };
        DimsyAgentChat.unlock(
            `Total ${r.total} ulasan pelanggan: Positif ${r.persen.Positif || 0}%, Netral ${r.persen.Netral || 0}%, Negatif ${r.persen.Negatif || 0}%.`,
            "ringkasan"
        );
        DimsyAgentChat.unlock(
            `Menampilkan daftar ${r.total} ulasan pelanggan dari Stand SP & Stand Batu Aji.`,
            "ulasan"
        );
    } catch (err) {
        $("#anDimsyNote").innerHTML = `<span style="color:#b91c1c;">${esc(err.message)}</span>`;
        $("#anSummaryPill").innerHTML = `<span style="color:#b91c1c;">Server AI offline</span>`;
        if (!$("#s-ringkasan").hidden) {
            $("#anKpiGrid").innerHTML = `<div class="an-card an-empty" style="grid-column:1/-1; color:#b91c1c;">${esc(err.message)}</div>`;
        }
    }
}

function renderHeader() {
    const r = cacheData.ringkasan || { total: 0, jumlah: {}, persen: {} };
    const asp = cacheData.aspek_negatif_teratas;

    $("#anSummaryPill").innerHTML = `
        <span><strong>${nf0.format(r.total)}</strong> ulasan</span>
        <span class="an-sum-sep"></span>
        <span>Positif <strong style="color:#047857;">${nf1.format(r.persen.Positif || 0)}%</strong></span>
        <span class="an-sum-sep"></span>
        <span>Negatif <strong style="color:#b91c1c;">${nf1.format(r.persen.Negatif || 0)}%</strong></span>
    `;

    $("#anDimsyNote").innerHTML =
        `Dari <strong>${nf0.format(r.total)} ulasan</strong>: <strong>${nf1.format(r.persen.Positif || 0)}% positif</strong>, ` +
        `<strong>${nf1.format(r.persen.Netral || 0)}% netral</strong>, <strong>${nf1.format(r.persen.Negatif || 0)}% negatif</strong>` +
        (asp ? ` &bull; Keluhan tertinggi pada aspek <strong>${esc(asp.aspek)}</strong> (${nf1.format(asp.negatif_pct)}%)` : "");
}

function renderKpiCards() {
    if (!cacheData) return;
    const r = cacheData.ringkasan || { total: 0, jumlah: {}, persen: {} };
    const items = [
        { lbl: "Sentimen Positif", key: "Positif", cls: "an-ok", bar: "is-pos" },
        { lbl: "Sentimen Netral",  key: "Netral",  cls: "an-warn", bar: "is-neu" },
        { lbl: "Sentimen Negatif", key: "Negatif", cls: "an-bad", bar: "is-neg" },
    ];
    $("#anKpiGrid").innerHTML = items.map((it) => {
        const jml = r.jumlah[it.key] || 0;
        const pct = r.persen[it.key] || 0;
        return `
            <div class="an-kpi-card">
                <div class="an-kpi-top">
                    <span class="an-kpi-lbl">${it.lbl}</span>
                    <span class="an-badge ${it.cls}">${nf1.format(pct)}%</span>
                </div>
                <div class="an-kpi-val">${nf0.format(jml)} <span style="font-size:0.82rem; font-weight:500; color:#78716c;">ulasan</span></div>
                <div class="an-bar ${it.bar}"><i style="width:${Math.min(100, Math.round(pct))}%"></i></div>
            </div>
        `;
    }).join("");
}

function renderRekomendasi() {
    if (!cacheData) return;
    const list = cacheData.rekomendasi || [];
    $("#anRecList").innerHTML = list.map((txt) => {
        const isAlert = txt.toLowerCase().includes("perlu dievaluasi");
        return `
            <div class="an-rec-item ${isAlert ? "is-alert" : ""}">
                <span class="an-rec-dot"></span>
                <div>${esc(txt)}</div>
            </div>
        `;
    }).join("") || `<div class="an-empty">Belum ada saran evaluasi.</div>`;
}

/* ---------- Tabel Kelompok (Produk / Kategori / Cabang / Aspek) ---------- */
$("#anGroupChips").onclick = (e) => {
    const b = e.target.closest("[data-g]");
    if (!b) return;
    groupMode = b.dataset.g;
    document.querySelectorAll("#anGroupChips .an-chip").forEach((x) => x.setAttribute("aria-pressed", String(x === b)));
    renderGroupTable();
};

function renderGroupTable() {
    if (!cacheData) return;
    const mapCfg = {
        produk:   { arr: cacheData.data_produk || [],   col: "nama_produk",      title: "Produk" },
        kategori: { arr: cacheData.data_kategori || [], col: "kategori_produk",  title: "Kategori Produk" },
        kanal:    { arr: cacheData.data_kanal || [],    col: "tempat_pembelian", title: "Cabang" },
        aspek:    { arr: cacheData.data_aspek || [],    col: "aspek_utama",      title: "Aspek Utama" },
    };
    const cfg = mapCfg[groupMode];
    const q = ($("#anGroupSearch").value || "").trim().toLowerCase();
    const list = q ? cfg.arr.filter((x) => String(x[cfg.col] || "").toLowerCase().includes(q)) : cfg.arr;

    $("#anGroupHead").innerHTML = `
        <tr>
            <th>${cfg.title}</th>
            <th>Total</th>
            <th style="width:150px;">Komposisi</th>
            <th>Positif</th>
            <th>Netral</th>
            <th>Negatif</th>
            <th>Evaluasi</th>
        </tr>
    `;

    $("#anGroupBody").innerHTML = list.map((it) => {
        const pos = it.persen.Positif || 0;
        const neu = it.persen.Netral || 0;
        const neg = it.persen.Negatif || 0;
        const perluEval = it.total >= 3 && neg >= 25;
        const sub = groupMode === "produk" && it.variasi_paket && it.variasi_paket !== "-"
            ? `<div style="font-size:0.72rem; color:#78716c;">Paket: ${esc(it.variasi_paket)}</div>` : "";
        return `
            <tr>
                <td><strong>${esc(it[cfg.col] || "-")}</strong>${sub}</td>
                <td><strong>${nf0.format(it.total)}</strong></td>
                <td>
                    <div class="an-stack" title="Positif ${pos}% • Netral ${neu}% • Negatif ${neg}%">
                        <span class="s-pos" style="width:${pos}%"></span>
                        <span class="s-neu" style="width:${neu}%"></span>
                        <span class="s-neg" style="width:${neg}%"></span>
                    </div>
                </td>
                <td style="color:#047857; font-weight:600;">${nf1.format(pos)}%</td>
                <td style="color:#d97706; font-weight:600;">${nf1.format(neu)}%</td>
                <td style="color:#b91c1c; font-weight:600;">${nf1.format(neg)}%</td>
                <td><span class="an-badge ${perluEval ? "an-bad" : "an-ok"}">${perluEval ? "Perlu Evaluasi" : "Baik"}</span></td>
            </tr>
        `;
    }).join("") || `<tr><td colspan="7" class="an-empty">Tidak ada data yang cocok.</td></tr>`;
}

/* ---------- TAB 1: ANALISIS ULASAN BARU ---------- */
function buildProdukDropdown() {
    const prods = cacheData.produk_list || [];
    const byKat = {};
    prods.forEach((p) => (byKat[p.kategori_produk] = byKat[p.kategori_produk] || []).push(p));
    const prev = $("#anProduk").value;
    $("#anProduk").innerHTML = Object.entries(byKat).map(([kat, list]) =>
        `<optgroup label="${esc(kat)}">` +
        list.map((p) => {
            const pk = p.paket_produk && p.paket_produk !== "-" ? ` Paket ${esc(p.paket_produk)}` : "";
            return `<option value="${esc(p.id_produk)}">${esc(p.nama_produk)}${pk} — isi ${p.isi_produk} pcs (${esc(p.id_produk)})</option>`;
        }).join("") +
        `</optgroup>`
    ).join("");
    if (prev) $("#anProduk").value = prev;
}

function isiContoh(tipe) {
    if (tipe === "pos") {
        $("#anTeks").value = "Dimsumnya enak banget, saus mentainya creamy dan masih hangat pas sampai. Pasti repeat order lagi!";
        $("#anRating").value = "5";
    } else if (tipe === "neu") {
        $("#anTeks").value = "Rasanya biasa aja sih, standar seperti dimsum pada umumnya tapi masih oke buat camilan sore.";
        $("#anRating").value = "3";
    } else {
        $("#anTeks").value = "Kemasan box penyok dan sausnya tumpah ke mana-mana, kecewa banget sama pengemasannya.";
        $("#anRating").value = "1";
    }
}

async function jalankanAnalisisUlasan() {
    const teks = ($("#anTeks").value || "").trim();
    const id_produk = $("#anProduk").value;
    const nama_pelanggan = ($("#anNama").value || "").trim();
    const tempat_pembelian = $("#anTempat").value;
    const rating = parseInt($("#anRating").value, 10);

    $("#anAnalyzeResult").innerHTML = `<div class="an-card" style="margin-bottom:0;">${dimsyLoading("Menjalankan preprocessing & klasifikasi Naive Bayes…")}</div>`;

    try {
        const res = await fetch("/api/sentimen/analyze", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                teks_ulasan: teks,
                id_produk: id_produk,
                nama_pelanggan: nama_pelanggan,
                tempat_pembelian: tempat_pembelian,
                rating: rating,
                simpan_ke_db: false,
            })
        });
        const json = await res.json();
        if (json.status !== "ok") throw new Error(json.message || "Ulasan tidak dapat diproses.");

        const d = json.data;
        const p = d.info_produk || {};

        DimsyAgentChat.unlock(
            `Produk ${p.nama_produk || id_produk} di Stand ${tempat_pembelian}, rating ${rating}/5, hasil sentimen ${d.sentimen_prediksi} (keyakinan ${d.skor_keyakinan}%), ulasan: "${teks}"`,
            "uji"
        );

        const sentKey = d.sentimen_prediksi === "Positif" ? "is-pos" : (d.sentimen_prediksi === "Netral" ? "is-neu" : "is-neg");
        const prob = d.probabilitas || {};
        const saranList = d.saran_tindakan || [];
        const probRows = [
            { k: "Positif", bar: "is-pos" },
            { k: "Netral",  bar: "is-neu" },
            { k: "Negatif", bar: "is-neg" },
        ].map((it) => `
            <div class="an-proba-row">
                <span class="an-proba-lbl">${it.k}</span>
                <div class="an-bar ${it.bar}" style="flex:1; margin-top:0;"><i style="width:${Math.min(100, Math.round(prob[it.k] || 0))}%"></i></div>
                <span class="an-proba-val">${nf1.format(prob[it.k] || 0)}%</span>
            </div>
        `).join("");

        const saranHtml = saranList.map((s) => {
            const cls = d.sentimen_prediksi === "Negatif" ? "is-alert" : (d.sentimen_prediksi === "Positif" ? "is-good" : "");
            return `<div class="an-rec-item ${cls}"><span class="an-rec-dot"></span><div>${esc(s)}</div></div>`;
        }).join("");

        $("#anAnalyzeResult").innerHTML = `
            <div class="an-result-hero ${sentKey}">
                <span class="an-badge ${sentBadgeCls(d.sentimen_prediksi)}">Hasil Prediksi: ${esc(d.sentimen_prediksi)}</span>
                <div class="an-res-big ${sentKey}">${esc(d.sentimen_prediksi)} &bull; ${nf1.format(d.skor_keyakinan)}%</div>
                <div class="an-res-sub">
                    Produk: <strong>${esc(p.nama_produk || id_produk)}</strong> (${p.isi_produk || "-"} pcs) &bull; Stand <strong>${esc(tempat_pembelian)}</strong>
                    ${nama_pelanggan ? `<br>Pelanggan: <strong>${esc(nama_pelanggan)}</strong>` : ""}
                </div>
            </div>

            ${saranHtml ? `
                <div class="an-card">
                    <h3 class="an-card-title">Saran tindakan dari AI</h3>
                    <div class="an-rec-list">${saranHtml}</div>
                </div>
            ` : ""}

            <div class="an-card">
                <h3 class="an-card-title">Distribusi probabilitas Multinomial Naive Bayes</h3>
                ${probRows}
            </div>

            <div class="an-card" style="margin-bottom:0;">
                <h3 class="an-card-title">Hasil text preprocessing (fitur TF-IDF)</h3>
                <div class="an-clean-box">${esc(d.teks_bersih)}</div>
            </div>
        `;
    } catch (err) {
        $("#anAnalyzeResult").innerHTML = `<div class="an-card" style="margin-bottom:0; color:#b91c1c; font-size:0.84rem;">${esc(err.message)}</div>`;
    }
}

/* ---------- TAB 3: DAFTAR ULASAN ---------- */
function renderRevFilterChips() {
    const list = (cacheData && cacheData.ulasan) || [];
    const opts = ["", "Positif", "Netral", "Negatif"];
    $("#anRevFilterChips").innerHTML = opts.map((s) => {
        const cnt = s ? list.filter((u) => u.sentimen === s).length : list.length;
        return `<button type="button" class="an-chip" data-rf="${esc(s)}" aria-pressed="${revFilter === s}">${s || "Semua"} (${cnt})</button>`;
    }).join("");
}

$("#anRevFilterChips").onclick = (e) => {
    const b = e.target.closest("[data-rf]");
    if (b) {
        revFilter = b.dataset.rf;
        renderRevFilterChips();
        renderReviewList();
    }
};

function renderReviewList() {
    const all = (cacheData && cacheData.ulasan) || [];
    const q = ($("#anRevSearch").value || "").trim().toLowerCase();
    const list = all.filter((u) => {
        if (revFilter && u.sentimen !== revFilter) return false;
        if (q && !(
            u.teks_ulasan.toLowerCase().includes(q) ||
            u.nama_produk.toLowerCase().includes(q) ||
            u.nama_pelanggan.toLowerCase().includes(q) ||
            u.aspek_utama.toLowerCase().includes(q)
        )) return false;
        return true;
    });

    if (!list.length) {
        $("#anRevList").innerHTML = `<div class="an-card an-empty">Tidak ada ulasan yang cocok.</div>`;
        return;
    }

    $("#anRevList").innerHTML = list.slice(0, 80).map((u) => {
        const stars = u.rating ? "★".repeat(u.rating) + "☆".repeat(Math.max(0, 5 - u.rating)) : "-";
        const conf = u.skor_keyakinan !== null ? ` (${nf1.format(u.skor_keyakinan)}%)` : "";
        return `
            <div class="an-rev-item">
                <div class="an-rev-head">
                    <div>
                        <strong style="font-size:0.85rem;">${esc(u.nama_pelanggan)}</strong>
                        <span style="font-size:0.75rem; color:#78716c;"> &bull; ${esc(u.nama_produk)} (${u.isi_produk} pcs)</span>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <span style="color:#f59e0b; font-size:0.8rem; letter-spacing:1px;">${stars}</span>
                        <span class="an-badge ${sentBadgeCls(u.sentimen)}">${esc(u.sentimen)}${conf}</span>
                    </div>
                </div>
                <p class="an-rev-text">${esc(u.teks_ulasan)}</p>
                <div class="an-rev-foot">
                    <span>${esc(u.id_ulasan)} &bull; ${esc(u.tanggal_ulasan)} &bull; ${esc(u.tempat_pembelian)}</span>
                    <span>Aspek: <strong>${esc(u.aspek_utama)}</strong> &bull; ${esc(u.sumber_label)}</span>
                </div>
            </div>
        `;
    }).join("");
}

/* ---------- Inisialisasi 3 Ruang Chat Terpisah Per Tab ---------- */
DimsyAgentChat.initModes({
    agentKey: "sentiment",
    defaultMode: "uji",
    modes: {
        uji: {
            featureKey: "uji",
            agentName: "Analisis Ulasan Baru",
            subtitle: "Khusus hasil klasifikasi ulasan baru & cara menindaklanjutinya",
            lockMessage: "Isi form di sebelah kiri lalu klik <strong>Analisis Sentimen Ulasan</strong> dulu ya untuk membuka chat <strong>Analisis Ulasan Baru</strong>.",
            placeholder: "Tanyakan hasil klasifikasi ulasan ini…",
            welcomeMessage: "Halo Owner! Dimsy sudah baca hasil klasifikasi ulasan yang baru kamu uji. Mau bahas alasannya atau cara membalas pelanggannya?",
            prompts: [
                "Kenapa ulasan yang baru aku uji masuk kategori sentimen tersebut?",
                "Bagaimana cara membalas pelanggan yang menulis ulasan ini?",
                "Langkah perbaikan cepat apa yang cocok untuk ulasan yang baru diuji?"
            ]
        },
        ringkasan: {
            featureKey: "ringkasan",
            agentName: "Ringkasan & Evaluasi",
            subtitle: "Khusus proporsi sentimen, perbandingan cabang & evaluasi prioritas",
            lockMessage: "Memuat data Ringkasan & Evaluasi…",
            placeholder: "Tanyakan rekap sentimen atau evaluasi prioritas…",
            welcomeMessage: "Halo Owner! Dimsy sudah baca seluruh rekap sentimen pelanggan Dapoyumya. Mau cek aspek keluhan tertinggi atau perbandingan cabang?",
            prompts: [
                "Aspek apa yang paling banyak mendapat keluhan pelanggan?",
                "Produk mana saja yang keluhan negatifnya sudah melewati batas 25%?",
                "Bagaimana perbandingan sentimen pelanggan Stand SP dan Stand Batu Aji?"
            ]
        },
        ulasan: {
            featureKey: "ulasan",
            agentName: "Daftar Ulasan",
            subtitle: "Khusus isi komentar pelanggan, pujian & keluhan nyata",
            lockMessage: "Memuat Daftar Ulasan…",
            placeholder: "Tanyakan pola komentar, pujian, atau keluhan pelanggan…",
            welcomeMessage: "Halo Owner! Dimsy sudah siap membantu menelusuri pola pujian dan keluhan dari daftar ulasan pelanggan di sebelah kiri.",
            prompts: [
                "Menu apa saja yang paling sering mendapat pujian positif dari pelanggan?",
                "Apa keluhan utama pelanggan terkait kemasan di daftar ulasan?",
                "Bagaimana penilaian pelanggan terhadap rasa dan saus dimsum di ulasan?"
            ]
        }
    }
});

muatOverview(true);
</script>
<?= $this->endSection() ?>