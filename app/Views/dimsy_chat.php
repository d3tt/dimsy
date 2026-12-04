<?= $this->extend('layout/template') ?>

<?= $this->section('content') ?>

<style>
    html, body {
        height: 100vh !important;
        max-height: 100vh !important;
        overflow: hidden !important;
    }
    .saas-window, .saas-main {
        height: 100vh !important;
        max-height: 100vh !important;
        overflow: hidden !important;
    }
    .saas-content {
        flex: 1 !important;
        min-height: 0 !important;
        overflow: hidden !important;
        display: flex !important;
        flex-direction: column !important;
        padding: 4px 32px 14px 32px !important;
    }

    .dn-chat-wrapper {
        flex: 1;
        min-height: 0;
        height: 100%;
        display: flex;
        flex-direction: column;
        max-width: 780px;
        width: 100%;
        margin: 0 auto;
        overflow: hidden;
        position: relative;
    }

    .dn-chat-wrapper.is-welcome {
        justify-content: center;
        padding-bottom: 24px;
    }

    .dn-welcome-hero {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        margin-bottom: 20px;
        flex-shrink: 0;
    }
    .dn-chat-wrapper.is-chatting .dn-welcome-hero,
    .dn-chat-wrapper.is-chatting .dn-compact-row {
        display: none !important;
    }

    .dn-mascot {
        width: 104px;
        height: auto;
        margin-bottom: 10px;
        filter: drop-shadow(0 8px 16px rgba(246, 115, 28, 0.22));
        animation: floatMascot 3s ease-in-out infinite;
    }
    @keyframes floatMascot {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-6px); }
    }

    .dn-title {
        font-size: 1.5rem;
        font-weight: 600;
        color: #1e293b;
    }
    .dn-highlight {
        background: linear-gradient(90deg, #b91c1c 0%, #f6731c 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        font-weight: 700;
    }

    /* Area Percakapan Chat */
    .dn-chat-stream {
        display: none;
        flex: 1;
        min-height: 0;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 16px 12px 24px 12px;
        flex-direction: column;
        gap: 20px;
    }
    .dn-chat-wrapper.is-chatting .dn-chat-stream {
        display: flex;
    }

    .dn-chat-stream::-webkit-scrollbar {
        width: 6px;
    }
    .dn-chat-stream::-webkit-scrollbar-track {
        background: transparent;
    }
    .dn-chat-stream::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 10px;
    }

    @keyframes bubbleFadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* Bubble Chat User (Kanan) */
    .msg-user-row {
        display: flex;
        justify-content: flex-end;
        width: 100%;
        flex-shrink: 0;
        animation: bubbleFadeIn 0.22s ease-out forwards;
    }
    .msg-user-bubble {
        background: #ffedd5;
        border: 1px solid #fed7aa;
        color: #1e293b;
        padding: 12px 20px;
        border-radius: 22px 22px 4px 22px;
        max-width: 72%;
        font-size: 0.91rem;
        line-height: 1.58;
        box-shadow: 0 4px 14px rgba(246, 115, 28, 0.07);
        white-space: pre-line;
    }

    /* Baris Pesan AI + Bubble Pilihan Lanjutan */
    .msg-ai-group {
        display: flex;
        flex-direction: column;
        gap: 10px;
        width: 100%;
        flex-shrink: 0;
        animation: bubbleFadeIn 0.25s ease-out forwards;
    }
    .msg-ai-row {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        width: 100%;
    }
    .msg-ai-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #ffffff;
        border: 1px solid #fed7aa;
        padding: 4px;
        object-fit: contain;
        flex-shrink: 0;
        box-shadow: 0 4px 10px rgba(246, 115, 28, 0.10);
    }

    @keyframes mascotJump {
        0%, 100% { transform: translateY(0) scale(1); }
        40% { transform: translateY(-10px) scale(1.06); }
        60% { transform: translateY(-5px) scale(1.03); }
    }
    .msg-ai-avatar.is-jumping {
        animation: mascotJump 0.65s ease-in-out infinite;
        border-color: #f6731c;
        background: #fff7ed;
    }

    .msg-ai-bubble {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        color: #1e293b;
        padding: 14px 20px;
        border-radius: 4px 22px 22px 22px;
        max-width: 82%;
        font-size: 0.91rem;
        line-height: 1.68;
        box-shadow: 0 6px 20px rgba(15, 23, 42, 0.05);
        white-space: pre-line;
    }

    /* Footer Label Agent di Dalam Bubble Chat (Abu-abu Muda) */
    .msg-ai-agent-footer {
        white-space: normal;
        margin-top: 12px;
        padding-top: 7px;
        border-top: 1px solid #f1f5f9;
        font-size: 0.74rem;
        font-weight: 500;
        color: #94a3b8;
        display: flex;
        align-items: center;
        gap: 5px;
        letter-spacing: 0.01em;
    }

    /* Tabel Rapi di Dalam Bubble AI + Toolbar Layar Penuh */
    .dn-table-box {
        white-space: normal;
        width: 100%;
        margin: 10px 0;
        border: 1px solid #fed7aa;
        border-radius: 14px;
        background: #fffaf5;
        overflow: hidden;
    }
    .dn-table-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 6px 12px;
        background: #fff7ed;
        border-bottom: 1px solid #fed7aa;
    }
    .dn-table-hint {
        font-size: 0.72rem;
        color: #9a3412;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        opacity: 0.85;
    }
    .dn-table-fs-btn {
        border: 1px solid #fed7aa;
        background: #ffffff;
        color: #9a3412;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 50px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        cursor: pointer;
        transition: all 0.18s ease;
    }
    .dn-table-fs-btn:hover {
        background: #ffedd5;
        border-color: #f6731c;
        color: #7c2d12;
    }
    .dn-table-wrap {
        white-space: normal;
        width: 100%;
        overflow-x: auto;
        margin: 0;
        background: transparent;
    }
    .dn-table-wrap::-webkit-scrollbar {
        height: 6px;
    }
    .dn-table-wrap::-webkit-scrollbar-thumb {
        background: #fdba74;
        border-radius: 10px;
    }
    .msg-ai-bubble table,
    .dn-table-modal-body table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.83rem;
        line-height: 1.48;
    }
    .msg-ai-bubble th,
    .dn-table-modal-body th {
        background: #ffedd5;
        color: #9a3412;
        font-weight: 600;
        text-align: left;
        padding: 9px 12px;
        border-bottom: 1px solid #fed7aa;
        white-space: nowrap;
    }
    .msg-ai-bubble td,
    .dn-table-modal-body td {
        padding: 8px 12px;
        border-bottom: 1px solid #f1f5f9;
        color: #1e293b;
        vertical-align: top;
    }
    .msg-ai-bubble tbody tr:last-child td,
    .dn-table-modal-body tbody tr:last-child td {
        border-bottom: none;
    }
    .msg-ai-bubble tbody tr:hover,
    .dn-table-modal-body tbody tr:hover {
        background: #fff7ed;
    }

    /* Modal Full Screen Tabel */
    .dn-table-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 10500;
        background: rgba(15, 23, 42, 0.45);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 24px;
    }
    .dn-table-modal-backdrop.is-open {
        display: flex;
    }
    .dn-table-modal-card {
        width: min(1240px, 96vw);
        max-height: 88vh;
        background: #ffffff;
        border: 1px solid #fed7aa;
        border-radius: 22px;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        animation: modalPopIn 0.18s ease-out forwards;
    }
    .dn-table-modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 20px;
        background: #fffaf5;
        border-bottom: 1px solid #fed7aa;
    }
    .dn-table-modal-title {
        font-size: 0.94rem;
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .dn-table-modal-close {
        border: 1px solid #fed7aa;
        background: #ffffff;
        color: #9a3412;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 6px 14px;
        border-radius: 50px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.18s ease;
    }
    .dn-table-modal-close:hover {
        background: #fee2e2;
        border-color: #fecaca;
        color: #b91c1c;
    }
    .dn-table-modal-body {
        padding: 16px 20px 20px 20px;
        overflow: auto;
        flex: 1;
    }
    .dn-table-modal-body table {
        font-size: 0.88rem;
        border: 1px solid #fed7aa;
        border-radius: 12px;
        overflow: hidden;
    }
    .dn-table-modal-body th,
    .dn-table-modal-body td {
        padding: 11px 14px;
    }

    /* Bubble Pilihan Lanjutan */
    .followup-container {
        padding-left: 50px;
        display: flex;
        flex-direction: column;
        gap: 7px;
        max-width: 84%;
        animation: bubbleFadeIn 0.3s ease-out forwards;
    }
    .followup-label {
        font-size: 0.76rem;
        font-weight: 600;
        color: #9a3412;
        margin-bottom: 1px;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    .followup-bubbles-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .followup-bubble-btn {
        background: #ffffff;
        border: 1px solid #fed7aa;
        color: #c2410c;
        padding: 8px 15px;
        border-radius: 18px 18px 18px 4px;
        font-size: 0.81rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.18s ease;
        box-shadow: 0 3px 10px rgba(246, 115, 28, 0.06);
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-align: left;
    }
    .followup-bubble-btn:hover {
        background: #fff7ed;
        border-color: #f6731c;
        color: #9a3412;
        transform: translateY(-2px);
        box-shadow: 0 6px 14px rgba(246, 115, 28, 0.14);
    }

    /* =====================================================================
       PANEL PANDUAN TANYA 7 AGENT (STYLE IDENTIK DENGAN KARTU 7 AGENT DI HOME)
       ===================================================================== */
    .dn-expo-popover {
        position: fixed;
        top: 60px;
        right: 32px;
        width: min(1040px, calc(100vw - 48px));
        max-height: calc(100vh - 84px);
        overflow-y: auto;
        background: linear-gradient(145deg,
            rgba(255, 253, 245, 0.93) 0%,
            rgba(255, 248, 240, 0.93) 55%,
            rgba(255, 245, 245, 0.93) 100%);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(254, 215, 170, 0.75);
        border-radius: 26px;
        padding: 20px 24px 22px 24px;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.12), 0 6px 24px rgba(185, 28, 28, 0.06);
        z-index: 9600;
        display: none;
        flex-direction: column;
        gap: 16px;
        animation: expoPanelIn 0.18s ease-out forwards;
    }
    .dn-expo-popover.is-open {
        display: flex;
    }
    @keyframes expoPanelIn {
        from { opacity: 0; transform: translateY(-8px) scale(0.985); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .dn-expo-popover::-webkit-scrollbar {
        width: 5px;
    }
    .dn-expo-popover::-webkit-scrollbar-thumb {
        background: rgba(185, 28, 28, 0.22);
        border-radius: 10px;
    }

    .dn-expo-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-bottom: 10px;
        border-bottom: 1px solid rgba(226, 232, 240, 0.7);
    }
    .dn-expo-header-title {
        font-size: 0.96rem;
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .dn-expo-header-sub {
        font-size: 0.75rem;
        color: #64748b;
        margin-top: 2px;
    }
    .dn-expo-close {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        border: 1px solid rgba(226, 232, 240, 0.9);
        background: rgba(255, 255, 255, 0.75);
        color: #475569;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        transition: all 0.18s ease;
    }
    .dn-expo-close:hover {
        background: #fee2e2;
        border-color: #fecaca;
        color: #b91c1c;
    }

    /* 3 Tips Singkat Cara Pakai (Frosted Bersih) */
    .dn-expo-tips-strip {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        background: rgba(255, 255, 255, 0.62);
        border: 1px solid rgba(255, 255, 255, 0.92);
        border-radius: 16px;
        padding: 11px 16px;
        font-size: 0.74rem;
        color: #475569;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.03);
    }
    .dn-expo-tip-item {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        line-height: 1.42;
    }
    .dn-expo-tip-num {
        background: #740000;
        color: #ffffff;
        font-weight: 700;
        font-size: 0.68rem;
        width: 19px;
        height: 19px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-top: 1px;
    }

    /* Kelompok 1 & Kelompok 2 */
    .dn-expo-group {
        display: flex;
        flex-direction: column;
        gap: 11px;
    }
    .dn-expo-group-label {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #1e293b;
    }
    .dn-group-dot-ops {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: linear-gradient(135deg, #b91c1c, #f6731c);
    }
    .dn-group-dot-biz {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: linear-gradient(135deg, #eab308, #18181b);
    }

    .dn-expo-grid-4 {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 13px;
    }
    .dn-expo-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 13px;
    }

    /* Kartu Agent Bening Persis Seperti di Home (Tanpa Garis Warna di Atas) */
    .dn-agent-note-card {
        background: rgba(255, 255, 255, 0.62);
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
        border: 1px solid rgba(255, 255, 255, 0.92);
        border-radius: 20px;
        padding: 16px 16px 14px 16px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
        gap: 8px;
        transition:
            transform 0.28s cubic-bezier(0.22, 1, 0.36, 1),
            background-color 0.28s ease,
            border-color 0.28s ease,
            box-shadow 0.28s cubic-bezier(0.22, 1, 0.36, 1);
        will-change: transform, box-shadow;
    }
    .dn-agent-note-card:hover {
        background: rgba(255, 255, 255, 0.96);
        border-color: #fecaca;
        transform: translateY(-4px);
        box-shadow: 0 16px 34px rgba(185, 28, 28, 0.09);
    }
    .dn-agent-note-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }
    .dn-agent-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 11px;
        border-radius: 50px;
        font-size: 0.71rem;
        font-weight: 700;
        width: fit-content;
    }
    .dn-agent-title {
        font-size: 0.85rem;
        font-weight: 700;
        color: #1e293b;
        line-height: 1.3;
        margin-top: 2px;
    }
    .dn-agent-q-list {
        display: flex;
        flex-direction: column;
        gap: 4px;
        margin-top: 2px;
    }
    /* Tombol Pertanyaan Ringan Seperti List di Home (Muncul Highlight Saat Hover) */
    .dn-agent-q-btn {
        width: 100%;
        text-align: left;
        background: transparent;
        border: 1px solid transparent;
        border-radius: 10px;
        padding: 5px 8px;
        margin-left: -8px;
        width: calc(100% + 16px);
        font-size: 0.75rem;
        line-height: 1.4;
        color: #475569;
        cursor: pointer;
        transition:
            background-color 0.2s ease,
            color 0.2s ease,
            transform 0.22s cubic-bezier(0.22, 1, 0.36, 1);
        display: flex;
        align-items: flex-start;
        gap: 7px;
    }
    .dn-agent-q-btn i {
        margin-top: 2px;
        font-size: 0.72rem;
        flex-shrink: 0;
    }
    .dn-agent-q-btn:hover {
        transform: translateX(3px);
    }

    /* Warna Pill & Ikon Persis Seperti Kartu 7 Agent di Home */
    .theme-merah .dn-agent-pill { background: #fee2e2; color: #b91c1c; }
    .theme-merah .dn-agent-q-btn i { color: #dc2626; }
    .theme-merah .dn-agent-q-btn:hover { background: #fff5f5; color: #991b1b; }

    .theme-oren .dn-agent-pill { background: #ffedd5; color: #c2410c; }
    .theme-oren .dn-agent-q-btn i { color: #f59e0b; }
    .theme-oren .dn-agent-q-btn:hover { background: #fff7ed; color: #9a3412; }

    .theme-kuning .dn-agent-pill { background: #fef9c3; color: #854d0e; }
    .theme-kuning .dn-agent-q-btn i { color: #eab308; }
    .theme-kuning .dn-agent-q-btn:hover { background: #fefce8; color: #713f12; }

    .theme-hitam .dn-agent-pill { background: #f1f5f9; color: #18181b; }
    .theme-hitam .dn-agent-q-btn i { color: #18181b; }
    .theme-hitam .dn-agent-q-btn:hover { background: #f1f5f9; color: #09090b; }

    /* Animasi Titik Sedang Berpikir */
    .thinking-box {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #c2410c;
        font-weight: 500;
        font-size: 0.88rem;
    }
    .thinking-dots {
        display: inline-flex;
        gap: 4px;
        align-items: center;
    }
    .thinking-dots span {
        width: 6px;
        height: 6px;
        background: #f6731c;
        border-radius: 50%;
        display: inline-block;
        animation: dotPulse 1.2s infinite ease-in-out;
    }
    .thinking-dots span:nth-child(2) { animation-delay: 0.2s; }
    .thinking-dots span:nth-child(3) { animation-delay: 0.4s; }

    @keyframes dotPulse {
        0%, 80%, 100% { transform: scale(0.6); opacity: 0.4; }
        40% { transform: scale(1.2); opacity: 1; }
    }

    /* Bar Input Terkunci di Bawah */
    .dn-input-dock {
        width: 100%;
        flex-shrink: 0;
        padding-top: 8px;
        padding-bottom: 4px;
        background: transparent;
    }

    .gemini-input-bar {
        position: relative;
        width: 100%;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 32px;
        padding: 10px 14px 10px 22px;
        box-shadow: 0 8px 28px rgba(15, 23, 42, 0.06);
        display: flex;
        flex-direction: column;
        transition: all 0.2s ease;
    }
    .gemini-input-bar.is-multiline {
        border-radius: 22px;
        padding: 12px 14px 12px 22px;
    }
    .gemini-input-bar.is-expanded {
        border-radius: 24px;
        padding: 16px 16px 14px 22px;
    }
    .gemini-input-bar:focus-within {
        border-color: #fdba74;
        box-shadow: 0 10px 32px rgba(246, 115, 28, 0.12);
    }

    .dn-input-top-bar {
        display: none;
        justify-content: flex-end;
        width: 100%;
        margin-bottom: 4px;
    }
    .gemini-input-bar.is-multiline .dn-input-top-bar,
    .gemini-input-bar.is-expanded .dn-input-top-bar {
        display: flex;
    }

    .dn-expand-btn {
        border: none;
        background: transparent;
        color: #64748b;
        width: 28px;
        height: 28px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 0.85rem;
    }
    .dn-expand-btn:hover {
        background: #f1f5f9;
        color: #ea580c;
    }

    .dn-input-main-row {
        display: flex;
        align-items: center;
        gap: 10px;
        width: 100%;
    }
    .gemini-input-bar.is-multiline .dn-input-main-row,
    .gemini-input-bar.is-expanded .dn-input-main-row {
        align-items: flex-end;
    }

    .gemini-input-bar textarea {
        flex: 1;
        border: none;
        outline: none;
        background: transparent;
        font-size: 0.92rem;
        color: #1e293b;
        resize: none;
        overflow-y: hidden;
        line-height: 1.5;
        max-height: 120px;
        padding: 2px 6px 2px 0;
        margin: 0;
    }
    .gemini-input-bar.is-expanded textarea {
        height: 220px !important;
        max-height: 220px;
        overflow-y: auto !important;
    }
    .gemini-input-bar textarea::placeholder {
        color: #94a3b8;
    }

    .dn-clear-btn {
        border: none;
        background: transparent;
        color: #94a3b8;
        font-size: 1.05rem;
        padding: 4px;
        display: none;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .dn-clear-btn:hover {
        color: #ef4444;
    }

    /* Tombol Kirim & Mode Loading / Stop */
    .dn-send-btn {
        position: relative;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        border: none;
        background: linear-gradient(135deg, #b91c1c 0%, #f6731c 65%, #fbbf24 100%);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .dn-send-btn:hover {
        transform: scale(1.05);
    }
    .dn-send-btn.is-loading {
        background: #fff5f5;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }
    .dn-send-btn.is-loading::after {
        content: "";
        position: absolute;
        inset: -3px;
        border-radius: 50%;
        border: 2px solid transparent;
        border-top-color: #f6731c;
        border-right-color: #b91c1c;
        animation: spinRing 0.85s linear infinite;
    }
    @keyframes spinRing {
        to { transform: rotate(360deg); }
    }

    /* 3 Kotak Fitur Utama di Layar Awal */
    .dn-compact-row {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        width: 100%;
        margin-top: 14px;
    }
    .dn-compact-card {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 11px 14px;
        border-radius: 14px;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .dn-compact-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.06);
    }

    .card-theme-red { background: #fff5f5; border: 1px solid #fecaca; }
    .card-theme-red .dn-compact-icon { background: #fee2e2; color: #b91c1c; }

    .card-theme-orange { background: #fff7ed; border: 1px solid #fed7aa; }
    .card-theme-orange .dn-compact-icon { background: #ffedd5; color: #ea580c; }

    .card-theme-yellow { background: #fefce8; border: 1px solid #fef08a; }
    .card-theme-yellow .dn-compact-icon { background: #fef9c3; color: #ca8a04; }

    .dn-compact-icon {
        width: 32px;
        height: 32px;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        flex-shrink: 0;
    }
    .dn-compact-title {
        font-size: 0.78rem;
        font-weight: 600;
        color: #1e293b;
        line-height: 1.25;
    }
    .dn-compact-sub {
        font-size: 0.7rem;
        color: #64748b;
        margin-top: 2px;
        line-height: 1.2;
    }

    /* =====================================================================
       SIDEBAR RIWAYAT CHAT
       ===================================================================== */
    .dn-history-item {
        padding: 7px 6px 7px 12px !important;
        border-radius: 50px !important;
        gap: 6px !important;
        position: relative;
    }
    .dn-history-item:hover,
    .dn-history-item.menu-open {
        background: #fff7ed !important;
        color: #9a3412 !important;
    }
    .dn-history-item.active {
        background: #ffedd5 !important;
        color: #9a3412 !important;
        font-weight: 600;
    }

    .dn-history-right {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        flex-shrink: 0;
        position: relative;
    }

    .dn-pin-badge {
        color: #ea580c;
        font-size: 0.82rem;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: opacity 0.12s ease;
    }

    .dn-more-btn {
        position: absolute;
        inset: 0;
        width: 26px;
        height: 26px;
        border-radius: 50%;
        border: none;
        background: transparent;
        color: #64748b;
        font-size: 0.88rem;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        opacity: 0;
        pointer-events: none;
        transition: all 0.15s ease;
    }
    .dn-history-item:hover .dn-more-btn,
    .dn-history-item.menu-open .dn-more-btn {
        opacity: 1;
        pointer-events: auto;
    }
    .dn-history-item:hover .dn-pin-badge,
    .dn-history-item.menu-open .dn-pin-badge {
        opacity: 0;
    }
    .dn-more-btn:hover,
    .dn-history-item.menu-open .dn-more-btn {
        background: #fed7aa;
        color: #9a3412;
    }

    /* Menu Melayang (Floating Context Menu) */
    .dn-context-menu {
        position: fixed;
        z-index: 9999;
        width: 178px;
        background: #ffffff;
        border: 1px solid #fed7aa;
        border-radius: 18px;
        padding: 6px;
        box-shadow: 0 14px 36px rgba(15, 23, 42, 0.14), 0 4px 12px rgba(246, 115, 28, 0.08);
        display: none;
        flex-direction: column;
        gap: 2px;
        animation: menuPopIn 0.14s ease-out forwards;
    }
    .dn-context-menu.is-open {
        display: flex;
    }
    @keyframes menuPopIn {
        from { opacity: 0; transform: scale(0.95) translateY(-4px); }
        to { opacity: 1; transform: scale(1) translateY(0); }
    }
    .dn-context-item {
        width: 100%;
        border: none;
        background: transparent;
        color: #1e293b;
        font-size: 0.82rem;
        font-weight: 500;
        padding: 9px 12px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        gap: 10px;
        cursor: pointer;
        text-align: left;
        transition: background 0.15s ease, color 0.15s ease;
    }
    .dn-context-item i {
        font-size: 0.92rem;
        color: #64748b;
        width: 16px;
        text-align: center;
    }
    .dn-context-item:hover {
        background: #fff7ed;
        color: #c2410c;
    }
    .dn-context-item:hover i {
        color: #ea580c;
    }
    .dn-context-item.is-danger:hover {
        background: #fff5f5;
        color: #b91c1c;
    }
    .dn-context-item.is-danger:hover i {
        color: #dc2626;
    }

    /* Modal Ubah Nama Chat */
    .dn-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 10000;
        background: rgba(15, 23, 42, 0.36);
        backdrop-filter: blur(3px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }
    .dn-modal-backdrop.is-open {
        display: flex;
    }
    .dn-modal-card {
        width: 100%;
        max-width: 460px;
        background: #ffffff;
        border: 1px solid #fed7aa;
        border-radius: 24px;
        padding: 24px 26px 20px 26px;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.18);
        animation: modalPopIn 0.18s ease-out forwards;
    }
    @keyframes modalPopIn {
        from { opacity: 0; transform: scale(0.95) translateY(8px); }
        to { opacity: 1; transform: scale(1) translateY(0); }
    }
    .dn-modal-title {
        font-size: 1.08rem;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 18px;
    }
    .dn-modal-input {
        width: 100%;
        border: 1.5px solid #cbd5e1;
        border-radius: 50px;
        padding: 11px 18px;
        font-size: 0.9rem;
        color: #1e293b;
        outline: none;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .dn-modal-input:focus {
        border-color: #f6731c;
        box-shadow: 0 0 0 3px rgba(246, 115, 28, 0.14);
    }
    .dn-modal-counter {
        text-align: right;
        font-size: 0.75rem;
        color: #64748b;
        margin-top: 6px;
        margin-right: 6px;
    }
    .dn-modal-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 10px;
        margin-top: 18px;
    }
    .dn-modal-btn-cancel {
        border: none;
        background: transparent;
        color: #475569;
        font-size: 0.85rem;
        font-weight: 600;
        padding: 9px 18px;
        border-radius: 50px;
        cursor: pointer;
        transition: background 0.15s, color 0.15s;
    }
    .dn-modal-btn-cancel:hover {
        background: #f1f5f9;
        color: #1e293b;
    }
    .dn-modal-btn-save {
        border: none;
        background: linear-gradient(135deg, #b91c1c 0%, #f6731c 65%, #fbbf24 100%);
        color: #ffffff;
        font-size: 0.85rem;
        font-weight: 600;
        padding: 9px 22px;
        border-radius: 50px;
        cursor: pointer;
        box-shadow: 0 6px 16px rgba(246, 115, 28, 0.28);
        transition: all 0.15s ease;
    }
    .dn-modal-btn-save:hover:not(:disabled) {
        transform: translateY(-1px);
        box-shadow: 0 8px 20px rgba(246, 115, 28, 0.36);
    }
    .dn-modal-btn-save:disabled {
        background: #e2e8f0;
        color: #94a3b8;
        box-shadow: none;
        cursor: not-allowed;
    }

    @media (max-width: 991.98px) {
        .dn-expo-grid-4, .dn-expo-grid-3 { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 767.98px) {
        .dn-compact-row { grid-template-columns: 1fr; }
        .msg-user-bubble, .msg-ai-bubble { max-width: 88%; }
        .followup-container { padding-left: 0; max-width: 100%; }
        .dn-expo-popover { right: 12px; width: calc(100vw - 24px); }
        .dn-expo-grid-4, .dn-expo-grid-3, .dn-expo-tips-strip { grid-template-columns: 1fr; }
    }
</style>

<div id="chatWrapper" class="dn-chat-wrapper is-welcome">

    <!-- Sapaan Awal -->
    <div id="welcomeHero" class="dn-welcome-hero">
        <img id="mascotImg" src="/img/dimsy_mascot.png" alt="Dimsy Mascot" class="dn-mascot">
        <div class="dn-title">
            Halo! Aku <span class="dn-highlight">Dimsy</span>, gimana <span class="dn-highlight">Dapoyumya</span> hari ini?
        </div>
    </div>

    <!-- Ruang Aliran Chat -->
    <div id="chatStream" class="dn-chat-stream"></div>

    <!-- Bar Input Chat -->
    <div class="dn-input-dock">
        <div id="inputBarContainer" class="gemini-input-bar">
            <div class="dn-input-top-bar">
                <button type="button" class="dn-expand-btn" onclick="toggleInputFull()" title="Perbesar / Perkecil">
                    <i id="iconExpandInput" class="bi bi-arrows-angle-expand"></i>
                </button>
            </div>

            <div class="dn-input-main-row">
                <textarea id="chatInput" rows="1" placeholder="Tanya Dimsy seputar menu terlaris, simulasi harga, atau ide bundling & promo..." oninput="autoResizeInput()" onkeydown="handleKeyDown(event)"></textarea>
                <button type="button" id="btnClear" onclick="bersihkanInputTeks()" class="dn-clear-btn" title="Bersihkan teks">
                    <i class="bi bi-x-circle-fill"></i>
                </button>
                <button type="button" id="btnSend" onclick="aksiTombolUtama()" class="dn-send-btn" title="Kirim">
                    <i id="iconBtnSend" class="bi bi-send-fill small"></i>
                </button>
            </div>
        </div>

        <!-- 3 Kartu Prompt Cepat -->
        <div id="promptCardsRow" class="dn-compact-row">
            <div class="dn-compact-card card-theme-red" onclick="isiPromptKeInput('Menu apa saja yang paling diminati dan menu mana saja yang perlu dievaluasi saat ini?')">
                <div class="dn-compact-icon"><i class="bi bi-graph-up-arrow"></i></div>
                <div>
                    <div class="dn-compact-title">Performa & Evaluasi Menu</div>
                    <div class="dn-compact-sub">Cek menu terlaris & perlu evaluasi</div>
                </div>
            </div>

            <div class="dn-compact-card card-theme-orange" onclick="isiPromptKeInput('Bagaimana perkiraan kebutuhan penjualan minggu depan dan rekomendasi paket bundling terbaik untuk Dapoyumya?')">
                <div class="dn-compact-icon"><i class="bi bi-box-seam"></i></div>
                <div>
                    <div class="dn-compact-title">Bundling & Target Mingguan</div>
                    <div class="dn-compact-sub">Paket hemat & jadwal promo</div>
                </div>
            </div>

            <div class="dn-compact-card card-theme-yellow" onclick="isiPromptKeInput('Bahan baku apa saja yang stoknya menipis dan bagaimana pembagian produksi 461 pcs ke Stand SP dan Batu Aji?')">
                <div class="dn-compact-icon"><i class="bi bi-shop"></i></div>
                <div>
                    <div class="dn-compact-title">Stok Bahan & Alokasi Cabang</div>
                    <div class="dn-compact-sub">Cek bahan menipis & pembagian SP / Batu Aji</div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Panel Panduan Contoh Pertanyaan 7 Agent (Style Identik Kartu Home) -->
<div id="dnExpoPopover" class="dn-expo-popover"
     onmouseenter="batalkanTutupPanelExpo()"
     onmouseleave="jadwalkanTutupPanelExpo()"
     onclick="event.stopPropagation()">
    <div class="dn-expo-header">
        <div>
            <div class="dn-expo-header-title">
                <span>Panduan Tanya • 7 Agent Dimsy AI</span>
            </div>
            <div class="dn-expo-header-sub">Dikelompokkan berdasarkan alur operasional produksi hingga penjualan &amp; ulasan pelanggan</div>
        </div>
        <button type="button" class="dn-expo-close" onclick="tutupPanelExpo()" title="Tutup">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <!-- 3 Tips Singkat Cara Pakai -->
    <div class="dn-expo-tips-strip">
        <div class="dn-expo-tip-item">
            <span class="dn-expo-tip-num">1</span>
            <span><strong>Tanya bebas:</strong> Gunakan bahasa sehari-hari, agent spesialis terpilih otomatis.</span>
        </div>
        <div class="dn-expo-tip-item">
            <span class="dn-expo-tip-num">2</span>
            <span><strong>Konteks nyambung:</strong> Bisa lanjut tanya singkat seperti <em>"Kalau isi 10 pcs?"</em>.</span>
        </div>
        <div class="dn-expo-tip-item">
            <span class="dn-expo-tip-num">3</span>
            <span><strong>Klik langsung:</strong> Pilih contoh pertanyaan di bawah atau gelembung saran di chat.</span>
        </div>
    </div>

    <!-- BAGIAN 1: OPERASIONAL DAPUR, PRODUK & STOK -->
    <div class="dn-expo-group">
        <div class="dn-expo-group-label">
            <span class="dn-group-dot-ops"></span>
            <span>Bagian 1 • Operasional Dapur, Produk &amp; Stok</span>
        </div>

        <div class="dn-expo-grid-4">
            <!-- 01. Agent Produk -->
            <div class="dn-agent-note-card theme-merah">
                <span class="dn-agent-pill">01 • Agent Produk</span>
                <div class="dn-agent-title">Katalog, Margin &amp; Harga</div>
                <div class="dn-agent-q-list">
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Lihat daftar menu kategori Favorit Goreng')">
                        <i class="bi bi-arrow-return-right"></i><span>Lihat daftar menu kategori Favorit Goreng</span>
                    </button>
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Menu mana yang laris tapi margin-nya masih di bawah 50%?')">
                        <i class="bi bi-arrow-return-right"></i><span>Menu laris tapi margin di bawah 50%</span>
                    </button>
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Kalau tambah Dimsum Mentai Cheese Premium isi 8 pcs, harga jualnya berapa?')">
                        <i class="bi bi-arrow-return-right"></i><span>Simulasi harga Mentai Cheese isi 8 pcs</span>
                    </button>
                </div>
            </div>

            <!-- 02. Agent Resep -->
            <div class="dn-agent-note-card theme-oren">
                <span class="dn-agent-pill">02 • Agent Resep</span>
                <div class="dn-agent-title">Takaran &amp; Kelayakan Produksi</div>
                <div class="dn-agent-q-list">
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Apa saja bahan dan takaran untuk Dimsum Original Premium isi 6 pcs?')">
                        <i class="bi bi-arrow-return-right"></i><span>Bahan &amp; takaran Original Premium isi 6</span>
                    </button>
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Berapa kebutuhan bahan baku untuk membuat 100 pcs Dimsum Mentai Original?')">
                        <i class="bi bi-arrow-return-right"></i><span>Kebutuhan bahan untuk 100 pcs Mentai</span>
                    </button>
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Stok saya daging ayam 2 kg dan kulit dimsum 150 pcs, bisa buat dimsum berapa?')">
                        <i class="bi bi-arrow-return-right"></i><span>Stok ayam 2 kg &amp; kulit 150 pcs, bisa buat?</span>
                    </button>
                </div>
            </div>

            <!-- 03. Agent Inventori -->
            <div class="dn-agent-note-card theme-merah">
                <span class="dn-agent-pill">03 • Agent Inventori</span>
                <div class="dn-agent-title">Stok Gudang &amp; Alokasi Stand</div>
                <div class="dn-agent-q-list">
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Bahan baku apa saja yang stoknya sedang menipis saat ini?')">
                        <i class="bi bi-arrow-return-right"></i><span>Bahan baku yang stoknya sedang menipis</span>
                    </button>
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Kalau Box Packaging Size M habis, menu apa saja yang terdampak?')">
                        <i class="bi bi-arrow-return-right"></i><span>Dampak jika Box Packaging Size M habis</span>
                    </button>
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Produksi hari ini 461 pcs, bagaimana pembagian ideal ke Stand SP dan Batu Aji?')">
                        <i class="bi bi-arrow-return-right"></i><span>Pembagian 461 pcs ke Stand SP &amp; Batu Aji</span>
                    </button>
                </div>
            </div>

            <!-- 04. Agent Food Waste -->
            <div class="dn-agent-note-card theme-oren">
                <span class="dn-agent-pill">04 • Agent Food Waste</span>
                <div class="dn-agent-title">Kerugian &amp; Pencegahan Waste</div>
                <div class="dn-agent-q-list">
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Jika 500 gram daging ayam terbuang, berapa estimasi kerugiannya?')">
                        <i class="bi bi-arrow-return-right"></i><span>Jika 500 gr daging ayam terbuang, rugi?</span>
                    </button>
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Jika 5 paket Dimsum Mentai Original isi 4 pcs terbuang, berapa kerugiannya?')">
                        <i class="bi bi-arrow-return-right"></i><span>Kerugian 5 paket Mentai Original terbuang</span>
                    </button>
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Bagaimana strategi mengurangi risiko food waste di Dapoyumya?')">
                        <i class="bi bi-arrow-return-right"></i><span>Strategi mengurangi risiko food waste</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- BAGIAN 2: PENJUALAN, PEMASARAN & PELANGGAN -->
    <div class="dn-expo-group">
        <div class="dn-expo-group-label">
            <span class="dn-group-dot-biz"></span>
            <span>Bagian 2 • Penjualan, Pemasaran &amp; Pelanggan</span>
        </div>

        <div class="dn-expo-grid-3">
            <!-- 05. Agent Penjualan -->
            <div class="dn-agent-note-card theme-kuning">
                <span class="dn-agent-pill">05 • Agent Penjualan</span>
                <div class="dn-agent-title">Riwayat Omzet &amp; Prediksi Cabang</div>
                <div class="dn-agent-q-list">
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Bagaimana perbandingan omzet Agustus dan September 2026?')">
                        <i class="bi bi-arrow-return-right"></i><span>Perbandingan omzet Agustus &amp; September 2026</span>
                    </button>
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Bandingkan penjualan Stand Batu Aji dan Stand SP')">
                        <i class="bi bi-arrow-return-right"></i><span>Bandingkan penjualan Stand Batu Aji vs Stand SP</span>
                    </button>
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Prediksi penjualan Stand SP tanggal 3 Oktober 2026')">
                        <i class="bi bi-arrow-return-right"></i><span>Prediksi penjualan Stand SP tanggal 3 Oktober 2026</span>
                    </button>
                </div>
            </div>

            <!-- 06. Agent Marketing -->
            <div class="dn-agent-note-card theme-hitam">
                <span class="dn-agent-pill">06 • Agent Marketing</span>
                <div class="dn-agent-title">Bundling, Diskon &amp; Kampanye Promo</div>
                <div class="dn-agent-q-list">
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Rekomendasi paket bundling terbaik untuk menaikkan penjualan apa ya?')">
                        <i class="bi bi-arrow-return-right"></i><span>Rekomendasi paket bundling terbaik saat ini</span>
                    </button>
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Kalau Paket Bundling 1 dikasih diskon 10%, berapa harga promo dan margin-nya?')">
                        <i class="bi bi-arrow-return-right"></i><span>Simulasi diskon 10% untuk Paket Bundling 1</span>
                    </button>
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Ide kampanye promo untuk momen akhir pekan apa ya?')">
                        <i class="bi bi-arrow-return-right"></i><span>Ide kampanye promo untuk momen akhir pekan</span>
                    </button>
                </div>
            </div>

            <!-- 07. Agent Sentimen -->
            <div class="dn-agent-note-card theme-kuning">
                <span class="dn-agent-pill">07 • Agent Sentimen</span>
                <div class="dn-agent-title">Ulasan &amp; Kepuasan Pelanggan</div>
                <div class="dn-agent-q-list">
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Bagaimana ringkasan sentimen ulasan pelanggan Dapoyumya saat ini?')">
                        <i class="bi bi-arrow-return-right"></i><span>Ringkasan sentimen ulasan pelanggan Dapoyumya</span>
                    </button>
                    <button type="button" class="dn-agent-q-btn" onclick="pilihPromptDariExpo('Apa saja keluhan pelanggan yang paling sering muncul dari ulasan?')">
                        <i class="bi bi-arrow-return-right"></i><span>Identifikasi keluhan pelanggan dari ulasan</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Menu Melayang Titik Tiga (Pin, Ubah Nama, Hapus) -->
<div id="dnHistoryContextMenu" class="dn-context-menu" onclick="event.stopPropagation()">
    <button type="button" id="ctxBtnPin" class="dn-context-item" onclick="aksiMenuPin()">
        <i id="ctxPinIcon" class="bi bi-pin"></i>
        <span id="ctxPinLabel">Pin</span>
    </button>
    <button type="button" class="dn-context-item" onclick="aksiMenuRename()">
        <i class="bi bi-pencil"></i>
        <span>Ubah Nama</span>
    </button>
    <button type="button" class="dn-context-item is-danger" onclick="aksiMenuHapus()">
        <i class="bi bi-trash3"></i>
        <span>Hapus</span>
    </button>
</div>

<!-- Modal Pop-up Ubah Nama Chat -->
<div id="dnRenameModal" class="dn-modal-backdrop" onclick="tutupModalRename()">
    <div class="dn-modal-card" onclick="event.stopPropagation()">
        <div class="dn-modal-title">Ubah nama chat ini</div>
        <input type="text" id="dnRenameInput" class="dn-modal-input" maxlength="128"
               placeholder="Masukkan nama chat..."
               oninput="perbaruiCounterRename()"
               onkeydown="handleKeyModalRename(event)" />
        <div id="dnRenameCounter" class="dn-modal-counter">0/128</div>
        <div class="dn-modal-actions">
            <button type="button" class="dn-modal-btn-cancel" onclick="tutupModalRename()">Batal</button>
            <button type="button" id="dnRenameSaveBtn" class="dn-modal-btn-save" onclick="simpanRenameModal()" disabled>Simpan</button>
        </div>
    </div>
</div>

<!-- Modal Layar Penuh Tabel -->
<div id="dnTableModal" class="dn-table-modal-backdrop" onclick="tutupModalTabelFullscreen()">
    <div class="dn-table-modal-card" onclick="event.stopPropagation()">
        <div class="dn-table-modal-header">
            <div class="dn-table-modal-title">
                <i class="bi bi-table text-danger"></i>
                <span>Tampilan Penuh Tabel</span>
            </div>
            <button type="button" class="dn-table-modal-close" onclick="tutupModalTabelFullscreen()" title="Kembali ke tampilan normal">
                <i class="bi bi-fullscreen-exit"></i>
                <span>Tutup Layar Penuh</span>
            </button>
        </div>
        <div id="dnTableModalBody" class="dn-table-modal-body"></div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
const API_BASE = "http://localhost:8000";

let semuaSesiChat = JSON.parse(localStorage.getItem("dimsy_chat_sessions") || "[]");
let idSesiAktif = null;
let idSesiMenuTerbuka = null;
let idSesiModalRename = null;
let judulAsliModalRename = "";

let sedangMemproses = false;
let abortControllerAktif = null;
let timerKetikAktif = null;
let idLoadingAktif = null;
let timerTutupExpo = null;

function togglePanelExpo() {
    const panel = document.getElementById("dnExpoPopover");
    if (panel && panel.classList.contains("is-open")) {
        tutupPanelExpo();
    } else {
        bukaPanelExpo();
    }
}

function bukaPanelExpo() {
    batalkanTutupPanelExpo();
    const panel = document.getElementById("dnExpoPopover");
    const btn = document.getElementById("btnExpoPrompts");
    if (panel) panel.classList.add("is-open");
    if (btn) btn.classList.add("is-active");
}

function jadwalkanTutupPanelExpo() {
    batalkanTutupPanelExpo();
    timerTutupExpo = setTimeout(() => {
        tutupPanelExpo();
    }, 220);
}

function batalkanTutupPanelExpo() {
    if (timerTutupExpo) {
        clearTimeout(timerTutupExpo);
        timerTutupExpo = null;
    }
}

function tutupPanelExpo() {
    batalkanTutupPanelExpo();
    const panel = document.getElementById("dnExpoPopover");
    const btn = document.getElementById("btnExpoPrompts");
    if (panel) panel.classList.remove("is-open");
    if (btn) btn.classList.remove("is-active");
}

function pilihPromptDariExpo(teks) {
    tutupPanelExpo();
    if (sedangMemproses) return;
    const input = document.getElementById("chatInput");
    input.value = teks;
    kirimPesanAI();
}

function setModeLoadingTombol(aktif) {
    sedangMemproses = aktif;
    const btn = document.getElementById("btnSend");
    const icon = document.getElementById("iconBtnSend");

    if (aktif) {
        btn.classList.add("is-loading");
        btn.title = "Hentikan proses berpikir";
        icon.className = "bi bi-stop-fill";
    } else {
        btn.classList.remove("is-loading");
        btn.title = "Kirim";
        icon.className = "bi bi-send-fill small";
    }
}

function aksiTombolUtama() {
    if (sedangMemproses) {
        batalkanProsesBerpikir();
    } else {
        kirimPesanAI();
    }
}

function batalkanProsesBerpikir() {
    if (abortControllerAktif) {
        abortControllerAktif.abort();
        abortControllerAktif = null;
    }
    if (timerKetikAktif) {
        clearInterval(timerKetikAktif);
        timerKetikAktif = null;
    }
    if (idLoadingAktif) {
        const loadingEl = document.getElementById(idLoadingAktif);
        if (loadingEl) {
            loadingEl.innerHTML = `
                <img src="/img/dimsy_mascot.png" alt="Dimsy" class="msg-ai-avatar">
                <div class="msg-ai-bubble text-muted fst-italic">Proses berpikir dihentikan oleh pengguna.</div>
            `;
        }
        idLoadingAktif = null;
    }
    setModeLoadingTombol(false);
}

function scrollOtomatisKeBawah() {
    const stream = document.getElementById("chatStream");
    if (!stream) return;
    stream.scrollTop = stream.scrollHeight;
    requestAnimationFrame(() => {
        stream.scrollTop = stream.scrollHeight;
    });
}

function renderRiwayatSidebar() {
    const listEl = document.getElementById("chatHistoryList");
    if (!listEl) return;

    if (semuaSesiChat.length === 0) {
        listEl.innerHTML = `<li class="text-muted px-2 py-1" style="font-size: 0.75rem;">Belum ada percakapan</li>`;
        return;
    }

    const daftarUrut = [...semuaSesiChat].sort((a, b) => (b.pinned ? 1 : 0) - (a.pinned ? 1 : 0));

    listEl.innerHTML = daftarUrut.map((sesi) => {
        const isAktif = sesi.id === idSesiAktif;
        const isMenuOpen = sesi.id === idSesiMenuTerbuka;
        return `
        <li class="dn-history-item ${isAktif ? 'active' : ''} ${isMenuOpen ? 'menu-open' : ''}"
            onclick="bukaSesiRiwayat('${sesi.id}')">
            <span class="dn-history-title" title="${escapeHtml(sesi.judul)}">${escapeHtml(sesi.judul)}</span>
            <div class="dn-history-right">
                ${sesi.pinned ? `<span class="dn-pin-badge" title="Disematkan"><i class="bi bi-pin"></i></span>` : ``}
                <button type="button" class="dn-more-btn"
                        onclick="bukaMenuRiwayat(event, '${sesi.id}')"
                        title="Opsi lainnya">
                    <i class="bi bi-three-dots-vertical"></i>
                </button>
            </div>
        </li>`;
    }).join("");
}

function bukaMenuRiwayat(event, idSesi) {
    event.stopPropagation();
    const menu = document.getElementById("dnHistoryContextMenu");

    if (idSesiMenuTerbuka === idSesi && menu.classList.contains("is-open")) {
        tutupMenuRiwayat();
        return;
    }

    const sesi = semuaSesiChat.find(s => s.id === idSesi);
    if (!sesi) return;

    idSesiMenuTerbuka = idSesi;
    document.getElementById("ctxPinLabel").textContent = sesi.pinned ? "Lepas Pin" : "Pin";
    document.getElementById("ctxPinIcon").className = sesi.pinned ? "bi bi-pin-fill" : "bi bi-pin";

    const rect = event.currentTarget.getBoundingClientRect();
    const menuWidth = 178;
    const menuHeight = 132;

    let leftPos = rect.right - 16;
    if (leftPos + menuWidth > window.innerWidth - 12) {
        leftPos = window.innerWidth - menuWidth - 12;
    }
    let topPos = rect.bottom + 6;
    if (topPos + menuHeight > window.innerHeight - 12) {
        topPos = rect.top - menuHeight - 6;
    }

    menu.style.left = leftPos + "px";
    menu.style.top = topPos + "px";
    menu.classList.add("is-open");
    renderRiwayatSidebar();
}

function tutupMenuRiwayat() {
    const menu = document.getElementById("dnHistoryContextMenu");
    if (menu) menu.classList.remove("is-open");
    if (idSesiMenuTerbuka !== null) {
        idSesiMenuTerbuka = null;
        renderRiwayatSidebar();
    }
}

function aksiMenuPin() {
    if (!idSesiMenuTerbuka) return;
    const sesi = semuaSesiChat.find(s => s.id === idSesiMenuTerbuka);
    if (sesi) {
        sesi.pinned = !sesi.pinned;
        localStorage.setItem("dimsy_chat_sessions", JSON.stringify(semuaSesiChat));
    }
    tutupMenuRiwayat();
    renderRiwayatSidebar();
}

function aksiMenuRename() {
    if (!idSesiMenuTerbuka) return;
    const sesi = semuaSesiChat.find(s => s.id === idSesiMenuTerbuka);
    tutupMenuRiwayat();
    if (!sesi) return;

    idSesiModalRename = sesi.id;
    judulAsliModalRename = sesi.judul || "";

    const modal = document.getElementById("dnRenameModal");
    const input = document.getElementById("dnRenameInput");
    input.value = judulAsliModalRename;
    perbaruiCounterRename();

    modal.classList.add("is-open");
    setTimeout(() => {
        input.focus();
        input.setSelectionRange(input.value.length, input.value.length);
    }, 30);
}

function perbaruiCounterRename() {
    const input = document.getElementById("dnRenameInput");
    const counter = document.getElementById("dnRenameCounter");
    const saveBtn = document.getElementById("dnRenameSaveBtn");

    const val = input.value;
    counter.textContent = `${val.length}/128`;
    const trimmed = val.trim();
    saveBtn.disabled = !trimmed || trimmed === judulAsliModalRename.trim();
}

function handleKeyModalRename(event) {
    if (event.key === "Enter") {
        event.preventDefault();
        const saveBtn = document.getElementById("dnRenameSaveBtn");
        if (!saveBtn.disabled) simpanRenameModal();
    } else if (event.key === "Escape") {
        event.preventDefault();
        tutupModalRename();
    }
}

function simpanRenameModal() {
    if (!idSesiModalRename) return;
    const input = document.getElementById("dnRenameInput");
    const namaBaru = input.value.trim();
    if (!namaBaru) return;

    const sesi = semuaSesiChat.find(s => s.id === idSesiModalRename);
    if (sesi) {
        sesi.judul = namaBaru.substring(0, 128);
        localStorage.setItem("dimsy_chat_sessions", JSON.stringify(semuaSesiChat));
    }
    tutupModalRename();
    renderRiwayatSidebar();
}

function tutupModalRename() {
    const modal = document.getElementById("dnRenameModal");
    if (modal) modal.classList.remove("is-open");
    idSesiModalRename = null;
}

function aksiMenuHapus() {
    if (!idSesiMenuTerbuka) return;
    const targetId = idSesiMenuTerbuka;
    tutupMenuRiwayat();
    hapusSesiRiwayat(null, targetId);
}

function escapeHtml(str) {
    return String(str).replace(/[&<>"']/g, function(m) {
        return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[m];
    });
}

function renderKontenBubbleAI(teks, agentLabel = "") {
    const lines = String(teks || "").split("\n");
    const output = [];
    let tableHeaders = [];
    let tableRows = [];

    const flushTable = () => {
        if (tableHeaders.length === 0) return;
        let html = `<div class="dn-table-box">`;
        html += `<div class="dn-table-toolbar">`;
        html += `<span class="dn-table-hint"><i class="bi bi-table"></i> Geser ke samping atau perbesar</span>`;
        html += `<button type="button" class="dn-table-fs-btn" onclick="bukaModalTabelFullscreen(this)" title="Lihat tabel layar penuh"><i class="bi bi-arrows-fullscreen"></i><span>Layar Penuh</span></button>`;
        html += `</div>`;
        html += `<div class="dn-table-wrap"><table><thead><tr>`;
        tableHeaders.forEach(h => {
            html += `<th>${escapeHtml(h)}</th>`;
        });
        html += `</tr></thead>`;
        if (tableRows.length > 0) {
            html += `<tbody>`;
            tableRows.forEach(row => {
                html += `<tr>`;
                for (let i = 0; i < tableHeaders.length; i++) {
                    html += `<td>${escapeHtml(row[i] || "-")}</td>`;
                }
                html += `</tr>`;
            });
            html += `</tbody>`;
        }
        html += `</table></div></div>`;
        output.push(html);
        tableHeaders = [];
        tableRows = [];
    };

    lines.forEach(line => {
        const s = line.trim();
        if (s.startsWith("|") && s.endsWith("|") && (s.match(/\|/g) || []).length >= 2) {
            if (/^\|[\s:\-|]+\|$/.test(s)) {
                return;
            }
            const cells = s.slice(1, -1).split("|").map(c => c.trim());
            if (tableHeaders.length === 0) {
                tableHeaders = cells;
            } else {
                tableRows.push(cells);
            }
        } else {
            flushTable();
            output.push(escapeHtml(line));
        }
    });
    flushTable();

    let htmlUtama = output
        .join("\n")
        .replace(/\n+<div class="dn-table-box">/g, '\n<div class="dn-table-box">')
        .replace(/<\/div>\n+/g, '</div>\n');

    if (agentLabel) {
        htmlUtama += `<div class="msg-ai-agent-footer"><i class="bi bi-cpu"></i><span>${escapeHtml(agentLabel)}</span></div>`;
    }
    return htmlUtama;
}

function bukaModalTabelFullscreen(btnEl) {
    const box = btnEl.closest(".dn-table-box");
    const tableEl = box ? box.querySelector("table") : null;
    const modal = document.getElementById("dnTableModal");
    const body = document.getElementById("dnTableModalBody");
    if (!tableEl || !modal || !body) return;

    body.innerHTML = "";
    body.appendChild(tableEl.cloneNode(true));
    modal.classList.add("is-open");
}

function tutupModalTabelFullscreen() {
    const modal = document.getElementById("dnTableModal");
    if (modal) modal.classList.remove("is-open");
}

document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
        tutupModalTabelFullscreen();
    }
});

function tampilkanLoadingDimsy(idElemen) {
    const stream = document.getElementById("chatStream");
    const wrapper = document.getElementById("chatWrapper");

    wrapper.classList.remove("is-welcome");
    wrapper.classList.add("is-chatting");

    const row = document.createElement("div");
    row.id = idElemen;
    row.className = "msg-ai-row";
    row.innerHTML = `
        <img src="/img/dimsy_mascot.png" alt="Dimsy" class="msg-ai-avatar is-jumping">
        <div class="msg-ai-bubble">
            <div class="thinking-box">
                <span>Dimsy sedang berpikir</span>
                <div class="thinking-dots">
                    <span></span><span></span><span></span>
                </div>
            </div>
        </div>
    `;
    stream.appendChild(row);
    scrollOtomatisKeBawah();
}

function renderBubblePilihanLanjutan(grupContainer, saranList) {
    if (!saranList || saranList.length === 0) return;

    const followDiv = document.createElement("div");
    followDiv.className = "followup-container";

    const label = document.createElement("div");
    label.className = "followup-label";
    label.innerHTML = `<i class="bi bi-stars text-warning"></i> Kira-kira mau cek apa lagi?`;
    followDiv.appendChild(label);

    const wrap = document.createElement("div");
    wrap.className = "followup-bubbles-wrap";

    saranList.forEach(teksSaran => {
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = "followup-bubble-btn";
        btn.innerHTML = `<i class="bi bi-chat-dots text-danger"></i> <span>${escapeHtml(teksSaran)}</span>`;
        btn.onclick = () => {
            if (!sedangMemproses) pilihPrompt(teksSaran);
        };
        wrap.appendChild(btn);
    });

    followDiv.appendChild(wrap);
    grupContainer.appendChild(followDiv);
    scrollOtomatisKeBawah();
}

function tambahBubbleKeLayar(pengirim, teks, efekKetikSmooth = false, saranLanjutan = [], agentLabel = "") {
    const stream = document.getElementById("chatStream");
    const wrapper = document.getElementById("chatWrapper");

    wrapper.classList.remove("is-welcome");
    wrapper.classList.add("is-chatting");

    if (pengirim === "user") {
        // Hapus rekomendasi pertanyaan dari jawaban sebelumnya agar hanya muncul di paling bawah
        stream.querySelectorAll(".followup-container").forEach(el => el.remove());

        const row = document.createElement("div");
        row.className = "msg-user-row";
        row.innerHTML = `<div class="msg-user-bubble">${escapeHtml(teks)}</div>`;
        stream.appendChild(row);
        scrollOtomatisKeBawah();
    } else {
        const group = document.createElement("div");
        group.className = "msg-ai-group";

        const row = document.createElement("div");
        row.className = "msg-ai-row";

        const bubble = document.createElement("div");
        bubble.className = "msg-ai-bubble";

        row.innerHTML = `<img src="/img/dimsy_mascot.png" alt="Dimsy" class="msg-ai-avatar">`;
        row.appendChild(bubble);
        group.appendChild(row);
        stream.appendChild(group);

        if (!efekKetikSmooth) {
            bubble.innerHTML = renderKontenBubbleAI(teks, agentLabel);
            renderBubblePilihanLanjutan(group, saranLanjutan);
            scrollOtomatisKeBawah();
        } else {
            let idx = 0;
            const totalPanjang = teks.length;
            const langkah = Math.max(8, Math.ceil(totalPanjang / 22));
            timerKetikAktif = setInterval(() => {
                idx += langkah;
                if (idx >= totalPanjang) {
                    bubble.innerHTML = renderKontenBubbleAI(teks, agentLabel);
                    clearInterval(timerKetikAktif);
                    timerKetikAktif = null;
                    setModeLoadingTombol(false);
                    renderBubblePilihanLanjutan(group, saranLanjutan);
                } else {
                    bubble.textContent = teks.substring(0, idx);
                }
                scrollOtomatisKeBawah();
            }, 16);
        }
    }
}

function ambilRiwayatSesiAktif() {
    const sesi = semuaSesiChat.find(s => s.id === idSesiAktif);
    return sesi ? sesi.pesan_list : [];
}

function simpanPesanKeSesi(pertanyaan, jawaban, saranLanjutan = [], agentLabel = "") {
    let sesi = semuaSesiChat.find(s => s.id === idSesiAktif);
    if (!sesi) {
        idSesiAktif = "sesi_" + Date.now();
        sesi = {
            id: idSesiAktif,
            judul: pertanyaan.substring(0, 50),
            pinned: false,
            pesan_list: []
        };
        semuaSesiChat.unshift(sesi);
    }

    sesi.pesan_list.push({
        pertanyaan: pertanyaan,
        jawaban: jawaban,
        agent_label: agentLabel,
        saran_lanjutan: saranLanjutan
    });

    if (semuaSesiChat.length > 20) semuaSesiChat.pop();
    localStorage.setItem("dimsy_chat_sessions", JSON.stringify(semuaSesiChat));
    renderRiwayatSidebar();
}

function bukaSesiRiwayat(idSesi) {
    tutupMenuRiwayat();
    if (sedangMemproses) batalkanProsesBerpikir();
    const sesi = semuaSesiChat.find(s => s.id === idSesi);
    if (!sesi) return;

    idSesiAktif = sesi.id;
    const stream = document.getElementById("chatStream");
    stream.innerHTML = "";

    sesi.pesan_list.forEach((item, index) => {
        tambahBubbleKeLayar("user", item.pertanyaan, false);
        const saran = (index === sesi.pesan_list.length - 1) ? (item.saran_lanjutan || []) : [];
        tambahBubbleKeLayar("ai", item.jawaban, false, saran, item.agent_label || "");
    });

    bersihkanInputTeks();
    renderRiwayatSidebar();
    scrollOtomatisKeBawah();
}

function hapusSesiRiwayat(event, idSesi) {
    if (event) event.stopPropagation();
    if (idSesiAktif === idSesi && sedangMemproses) batalkanProsesBerpikir();

    semuaSesiChat = semuaSesiChat.filter(s => s.id !== idSesi);
    localStorage.setItem("dimsy_chat_sessions", JSON.stringify(semuaSesiChat));

    if (idSesiAktif === idSesi) {
        resetChat();
    } else {
        renderRiwayatSidebar();
    }
}

function autoResizeInput() {
    const input = document.getElementById("chatInput");
    const bar = document.getElementById("inputBarContainer");
    const clearBtn = document.getElementById("btnClear");

    if (input.value.trim() === "") {
        bar.classList.remove("is-multiline", "is-expanded");
        document.getElementById("iconExpandInput").className = "bi bi-arrows-angle-expand";
        clearBtn.style.display = "none";
        input.style.height = "auto";
        input.style.overflowY = "hidden";
        return;
    }

    clearBtn.style.display = "flex";
    if (bar.classList.contains("is-expanded")) return;

    input.style.height = "auto";
    const maxNormalHeight = 120;

    if (input.scrollHeight > maxNormalHeight) {
        input.style.height = maxNormalHeight + "px";
        input.style.overflowY = "auto";
    } else {
        input.style.height = input.scrollHeight + "px";
        input.style.overflowY = "hidden";
    }

    if (input.scrollHeight > 34) {
        bar.classList.add("is-multiline");
    } else {
        bar.classList.remove("is-multiline");
    }
}

function toggleInputFull() {
    const bar = document.getElementById("inputBarContainer");
    const icon = document.getElementById("iconExpandInput");
    const input = document.getElementById("chatInput");

    bar.classList.toggle("is-expanded");
    if (bar.classList.contains("is-expanded")) {
        icon.className = "bi bi-arrows-angle-contract";
    } else {
        icon.className = "bi bi-arrows-angle-expand";
        autoResizeInput();
    }
    input.focus();
}

function bersihkanInputTeks() {
    const input = document.getElementById("chatInput");
    const bar = document.getElementById("inputBarContainer");
    const clearBtn = document.getElementById("btnClear");

    input.value = "";
    input.style.height = "auto";
    input.style.overflowY = "hidden";
    bar.classList.remove("is-multiline", "is-expanded");
    document.getElementById("iconExpandInput").className = "bi bi-arrows-angle-expand";
    clearBtn.style.display = "none";
}

function resetChat() {
    tutupMenuRiwayat();
    if (sedangMemproses) batalkanProsesBerpikir();
    idSesiAktif = null;
    bersihkanInputTeks();
    document.getElementById("chatStream").innerHTML = "";
    const wrapper = document.getElementById("chatWrapper");
    wrapper.classList.remove("is-chatting");
    wrapper.classList.add("is-welcome");
    renderRiwayatSidebar();
}

function handleKeyDown(event) {
    if (event.key === "Enter" && !event.shiftKey) {
        event.preventDefault();
        if (!sedangMemproses) {
            kirimPesanAI();
        }
    }
}

function isiPromptKeInput(teks) {
    if (sedangMemproses) return;
    const input = document.getElementById("chatInput");
    input.value = teks;
    autoResizeInput();
    input.focus();
    input.setSelectionRange(input.value.length, input.value.length);
}

function ubahSaranKePesanUser(teks) {
    let s = String(teks || "").trim();
    if (!s) return s;

    if (/^mau\s+(?:saya|aku|dimsy)\s+/i.test(s)) {
        s = s.replace(/^mau\s+(?:saya|aku|dimsy)\s+/i, "Tolong ").replace(/\?+$/, "");
        return s.charAt(0).toUpperCase() + s.slice(1);
    }
    if (/^(?:apakah\s+)?(?:kamu|anda|owner)\s+(?:mau|ingin)\s+/i.test(s)) {
        s = s.replace(/^(?:apakah\s+)?(?:kamu|anda|owner)\s+(?:mau|ingin)\s+/i, "Aku mau ").replace(/\?+$/, "");
        return s;
    }
    if (/^(?:mau|ingin|perlu)\s+/i.test(s)) {
        s = s.replace(/^(?:mau|ingin|perlu)\s+/i, "Aku mau ").replace(/\?+$/, "");
        return s;
    }

    const adaKataTanya = /\b(?:apa|apakah|siapa|kapan|mana|dimana|di mana|berapa|bagaimana|gimana|kenapa|mengapa|kalau|jika|bisakah)\b/i.test(s);
    if (s.endsWith("?") && !adaKataTanya) {
        s = s.replace(/\?+$/, "");
    }
    return s;
}

function pilihPrompt(teks) {
    if (sedangMemproses) return;
    const input = document.getElementById("chatInput");
    input.value = ubahSaranKePesanUser(teks);
    kirimPesanAI();
}

const jedaWaktu = (ms) => new Promise(resolve => setTimeout(resolve, ms));

async function kirimPesanAI() {
    if (sedangMemproses) return;

    const input = document.getElementById("chatInput");
    const pesanUser = input.value.trim();
    if (!pesanUser) return;

    const riwayatSebelumnya = ambilRiwayatSesiAktif();

    tambahBubbleKeLayar("user", pesanUser, false);
    bersihkanInputTeks();

    setModeLoadingTombol(true);
    idLoadingAktif = "loading_" + Date.now();
    tampilkanLoadingDimsy(idLoadingAktif);

    abortControllerAktif = new AbortController();

    try {
        const [res] = await Promise.all([
            fetch(`${API_BASE}/api/chat`, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    pesan: pesanUser,
                    riwayat: riwayatSebelumnya
                }),
                signal: abortControllerAktif.signal
            }),
            jedaWaktu(250)
        ]);
        const data = await res.json();

        const loadingEl = document.getElementById(idLoadingAktif);
        if (loadingEl) loadingEl.remove();
        idLoadingAktif = null;
        abortControllerAktif = null;

        const saranList = data.saran_lanjutan || [];
        const agentLabel = data.agent_label || "";
        simpanPesanKeSesi(pesanUser, data.jawaban, saranList, agentLabel);
        tambahBubbleKeLayar("ai", data.jawaban, true, saranList, agentLabel);
    } catch (err) {
        if (err.name === "AbortError") {
            return;
        }
        const loadingEl = document.getElementById(idLoadingAktif);
        if (loadingEl) loadingEl.remove();
        idLoadingAktif = null;
        abortControllerAktif = null;
        setModeLoadingTombol(false);

        const pesanError = "Server AI belum merespons. Pastikan terminal uvicorn menyala di port 8000 (tekan Enter di terminal jika ter-pause).";
        tambahBubbleKeLayar("ai", pesanError, false, [], "");
        simpanPesanKeSesi(pesanUser, pesanError, [], "");
    }
}

document.addEventListener("click", () => {
    tutupMenuRiwayat();
    tutupPanelExpo();
});

document.addEventListener("DOMContentLoaded", () => {
    renderRiwayatSidebar();
    const listEl = document.getElementById("chatHistoryList");
    if (listEl) {
        listEl.addEventListener("scroll", tutupMenuRiwayat);
    }
});
</script>
<?= $this->endSection() ?>