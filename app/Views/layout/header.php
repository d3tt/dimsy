<style>
    .dn-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 32px;
        background: transparent;
    }
    .dn-top-title {
        font-size: 0.9rem;
        font-weight: 600;
        color: #475569;
    }
    .dn-top-right {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .dn-btn-nav {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 50px;
        font-size: 0.78rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s;
    }
    .dn-btn-guide {
        background: rgba(255, 255, 255, 0.92);
        border: 1px solid #fed7aa;
        color: #9a3412;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(246, 115, 28, 0.08);
    }
    .dn-btn-guide:hover,
    .dn-btn-guide.is-active {
        background: #ffedd5;
        border-color: #f6731c;
        color: #7c2d12;
    }
    .dn-btn-home {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        color: #475569;
    }
    .dn-btn-home:hover {
        border-color: #cbd5e1;
        color: #1e293b;
        background: #f8fafc;
    }
    .dn-btn-dash {
        background: #fff7ed;
        border: 1px solid #fed7aa;
        color: #c2410c;
    }
    .dn-btn-dash:hover {
        background: #ffedd5;
        color: #9a3412;
    }

    /* Tombol Profil Owner */
    .dn-profile-btn {
        display: flex;
        align-items: center;
        gap: 9px;
        background: #ffffff;
        border: 1px solid #fed7aa;
        padding: 4px 6px 4px 12px;
        border-radius: 50px;
        cursor: pointer;
        transition: all 0.2s;
    }
    .dn-profile-btn:hover {
        background: #fff7ed;
        box-shadow: 0 4px 12px rgba(246, 115, 28, 0.12);
    }
    .dn-user-name {
        font-size: 0.8rem;
        font-weight: 600;
        color: #1e293b;
    }

    /* Kartu Pop-up Profil Owner */
    .dn-profile-menu {
        width: 260px;
        border-radius: 18px;
        border: 1px solid #fed7aa;
        box-shadow: 0 14px 35px rgba(15, 23, 42, 0.10);
        padding: 16px;
        margin-top: 8px !important;
    }
</style>

<header class="dn-topbar">
    <div class="dn-top-title">Dimsy AI • Dapoyumya</div>

    <div class="dn-top-right">
        <!-- Tombol Panduan Tanya 7 Agent (Sebelah Beranda) -->
        <button type="button" id="btnExpoPrompts" class="dn-btn-nav dn-btn-guide"
                onmouseenter="if(typeof bukaPanelExpo==='function') bukaPanelExpo()"
                onmouseleave="if(typeof jadwalkanTutupPanelExpo==='function') jadwalkanTutupPanelExpo()"
                onclick="event.stopPropagation(); if(typeof togglePanelExpo==='function') togglePanelExpo();">
            <i class="bi bi-grid-1x2-fill text-warning"></i> Panduan Tanya
        </button>

        <!-- Tombol Balik ke Home -->
        <a href="/" class="dn-btn-nav dn-btn-home" title="Kembali ke Halaman Utama">
            <i class="bi bi-house-door"></i> Beranda
        </a>

        <!-- Pintasan ke Dashboard -->
        <a href="/dashboard-view" class="dn-btn-nav dn-btn-dash" title="Buka Grafik Dashboard">
            <i class="bi bi-bar-chart-fill"></i> Lihat Dashboard
        </a>

        <!-- Dropdown Profil Owner -->
        <div class="dropdown">
            <button class="dn-profile-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="dn-user-name d-none d-sm-inline">Owner</span>
                <img src="/img/dimsy_mascot.png"
                     class="rounded-circle" style="width: 30px; height: 30px; object-fit: contain; background: #fff7ed; padding: 2px;" alt="Owner">
            </button>

            <div class="dropdown-menu dropdown-menu-end dn-profile-menu">
                <div class="d-flex align-items: center gap-3 pb-3 mb-2 border-bottom">
                    <img src="/img/dimsy_mascot.png" style="width: 44px; height: 44px; object-fit: contain; background: #fff7ed; border-radius: 12px; padding: 4px;" alt="Owner">
                    <div>
                        <div class="fw-bold text-dark" style="font-size: 0.88rem;">Selvia Noveliani</div>
                        <span class="badge rounded-pill" style="background: #fee2e2; color: #b91c1c; font-size: 0.68rem;">Owner Dapoyumya</span>
                    </div>
                </div>

                <div class="small text-muted mb-3" style="font-size: 0.76rem; line-height: 1.5;">
                    <div><i class="bi bi-shop text-warning me-2"></i><strong>Cabang:</strong> Stand SP & Batu Aji</div>
                    <div><i class="bi bi-shield-check text-success me-2"></i><strong>Akses:</strong> Penuh (Internal Owner)</div>
                </div>

                <a href="/" class="btn btn-sm w-100 rounded-pill fw-semibold" style="background: #fff5f5; color: #b91c1c; border: 1px solid #fecaca; font-size: 0.78rem;">
                    <i class="bi bi-box-arrow-left me-1"></i> Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
</header>