<style>
    .dn-sidebar-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 4px 6px 18px 6px;
        margin-bottom: 8px;
    }
    .dn-brand {
        display: flex;
        align-items: center;
        gap: 10px;
        text-decoration: none;
        overflow: hidden;
    }
    .dn-brand-logo {
        width: 34px;
        height: 34px;
        object-fit: contain;
        flex-shrink: 0;
    }
    .dn-brand-text {
        font-weight: 700;
        font-size: 1rem;
        color: #740000;
        line-height: 1.1;
    }
    .dn-brand-sub {
        font-size: 0.68rem;
        color: #ea580c;
        font-weight: 500;
    }
    .dn-toggle-btn {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        border: none;
        background: transparent;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        transition: all 0.2s;
    }
    .dn-toggle-btn:hover {
        background: #e2e8f0;
        color: #1e293b;
    }

    body.sidebar-collapsed .dn-sidebar-top {
        justify-content: center;
        padding-left: 0;
        padding-right: 0;
    }

    /* Tombol Chat Baru */
    .dn-newchat-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 9px 14px;
        margin-bottom: 16px;
        border-radius: 50px;
        background: #ffffff;
        border: 1px solid #fed7aa;
        color: #c2410c;
        font-size: 0.84rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        box-shadow: 0 4px 12px rgba(246, 115, 28, 0.08);
    }
    .dn-newchat-item:hover {
        background: #fff7ed;
        border-color: #f6731c;
    }
    body.sidebar-collapsed .dn-newchat-item {
        justify-content: center;
        padding: 9px 0;
    }

    /* Label Riwayat Chat */
    .dn-history-label {
        font-size: 0.72rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #94a3b8;
        padding: 0 10px;
        margin-bottom: 8px;
    }

    /* Daftar Riwayat Chat */
    .dn-history-list {
        list-style: none;
        padding: 0;
        margin: 0;
        flex: 1;
        overflow-y: auto;
        overflow-x: hidden;
    }
    .dn-history-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 8px 10px;
        margin-bottom: 4px;
        border-radius: 10px;
        color: #475569;
        font-size: 0.8rem;
        cursor: pointer;
        min-width: 0;
        transition: all 0.15s ease;
    }
    .dn-history-item:hover {
        background: #fff7ed;
        color: #c2410c;
    }
    .dn-history-item.active {
        background: #ffedd5;
        color: #9a3412;
        font-weight: 600;
    }
    .dn-history-title {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        flex: 1;
        min-width: 0;
    }
    .dn-history-item.is-pinned {
        border-left: 3px solid #f6731c;
        background: #fffaf5;
    }
    .dn-history-item.is-pinned.active {
        background: #ffedd5;
    }
    .dn-history-actions {
        display: flex;
        align-items: center;
        gap: 2px;
        flex-shrink: 0;
        opacity: 0;
        transition: opacity 0.15s;
    }
    .dn-history-item:hover .dn-history-actions,
    .dn-history-item.is-pinned .dn-history-actions {
        opacity: 1;
    }
    .dn-history-btn {
        border: none;
        background: transparent;
        color: #94a3b8;
        font-size: 0.74rem;
        padding: 2px 4px;
        border-radius: 4px;
        cursor: pointer;
        transition: color 0.15s, background 0.15s;
    }
    .dn-history-btn:hover {
        background: #ffffff;
        color: #ea580c;
    }
    .dn-history-btn.btn-pin.pinned {
        color: #ea580c;
    }
    .dn-history-btn.btn-del:hover {
        color: #ef4444;
    }
    .dn-rename-input {
        width: 100%;
        font-size: 0.79rem;
        padding: 2px 6px;
        border: 1px solid #f6731c;
        border-radius: 6px;
        outline: none;
        background: #ffffff;
        color: #1e293b;
    }

    /* Bagian Bawah Sidebar */
    .dn-sidebar-bottom {
        margin-top: auto;
        padding-top: 12px;
        border-top: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .dn-bottom-link {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 9px 12px;
        border-radius: 10px;
        color: #475569;
        text-decoration: none;
        font-size: 0.82rem;
        font-weight: 500;
        transition: all 0.2s;
    }
    .dn-bottom-link:hover {
        background: #fff7ed;
        color: #c2410c;
    }
    body.sidebar-collapsed .dn-bottom-link {
        justify-content: center;
        padding: 9px 0;
    }
</style>

<aside class="saas-sidebar">
    <!-- Baris Atas: Logo Dapoyumya + Tombol Buka/Tutup Sidebar -->
    <div class="dn-sidebar-top">
        <a href="/" class="dn-brand hide-on-collapse">
            <img src="/img/logo_dapoyumya.png" alt="Logo Dapoyumya" class="dn-brand-logo">
            <div>
                <div class="dn-brand-text">Dapoyumya</div>
                <div class="dn-brand-sub">Dimsy AI</div>
            </div>
        </a>

        <button type="button" class="dn-toggle-btn" onclick="toggleSidebar()" title="Buka / Tutup Sidebar">
            <i class="bi bi-layout-sidebar"></i>
        </button>
    </div>

    <!-- Pintasan Chat Baru -->
    <div class="dn-newchat-item" onclick="if(typeof resetChat === 'function') resetChat();" title="Mulai Chat Baru">
        <i class="bi bi-plus-circle-fill text-danger"></i>
        <span class="hide-on-collapse">Chat Baru</span>
    </div>

    <!-- Bagian Riwayat Chat -->
    <div class="dn-history-label hide-on-collapse">Riwayat Chat</div>
    <ul id="chatHistoryList" class="dn-history-list hide-on-collapse">
        <!-- Diisi otomatis dari JavaScript localStorage -->
    </ul>

    <!-- Bagian Bawah Sidebar -->
    <div class="dn-sidebar-bottom">
        <a href="/" class="dn-bottom-link" title="Kembali ke Beranda">
            <i class="bi bi-house-door"></i>
            <span class="hide-on-collapse">Beranda Utama</span>
        </a>
    </div>
</aside>