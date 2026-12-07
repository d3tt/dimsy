<style>
    .dn-topbar {
        position: sticky;
        top: 0;
        z-index: 900;
        width: 100%;
        background: rgba(255, 255, 255, 0.88);
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
        border-bottom: 1px solid #f1ece6;
        padding: 11px 32px;
    }
    .dn-topbar-inner {
        max-width: 1240px;
        margin: 0 auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }
    .dn-brand-link {
        display: flex;
        align-items: center;
        gap: 11px;
        text-decoration: none;
    }
    .dn-brand-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #fff7ed;
        border: 1px solid #fed7aa;
        padding: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .dn-brand-icon img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }
    .dn-brand-name {
        font-size: 0.96rem;
        font-weight: 700;
        color: #1e293b;
        line-height: 1.15;
    }
    .dn-brand-sub {
        font-size: 0.72rem;
        color: #78716c;
        font-weight: 500;
    }

    .dn-topbar-nav {
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
    }
    .dn-nav-link {
        font-size: 0.82rem;
        font-weight: 500;
        color: #57534e;
        text-decoration: none;
        background: transparent;
        border: none;
        padding: 6px 10px;
        border-radius: 8px;
        cursor: pointer;
        transition: color 0.18s ease, background 0.18s ease;
    }
    .dn-nav-link:hover {
        color: #c2410c;
        background: #fff7ed;
    }

    .dn-data-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 14px;
        border-radius: 10px;
        border: 1px solid #e7e2dc;
        background: #ffffff;
        color: #44403c;
        font-size: 0.8rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.18s ease;
    }
    .dn-data-btn:hover {
        border-color: #fdba74;
        background: #fff7ed;
        color: #9a3412;
    }
    .dn-data-count {
        background: #ffedd5;
        color: #c2410c;
        font-size: 0.7rem;
        font-weight: 700;
        padding: 1px 7px;
        border-radius: 50px;
    }

    .dn-owner-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 4px 6px 4px 13px;
        border-radius: 50px;
        border: 1px solid #e7e2dc;
        background: #ffffff;
        font-size: 0.8rem;
        font-weight: 600;
        color: #292524;
        cursor: pointer;
        transition: all 0.18s ease;
    }
    .dn-owner-pill:hover {
        border-color: #fdba74;
        background: #fff7ed;
        color: #9a3412;
    }
    .dn-owner-avatar {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        background: #ffedd5;
        color: #c2410c;
        font-size: 0.68rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    @media (max-width: 767.98px) {
        .dn-topbar { padding: 10px 16px; }
        .dn-topbar-nav { gap: 8px; }
    }
</style>

<header class="dn-topbar">
    <div class="dn-topbar-inner">
        <a href="/" class="dn-brand-link">
            <div class="dn-brand-icon">
                <img src="/img/logo_dapoyumya.png" onerror="this.src='/img/dimsy_mascot.png'" alt="Logo Dapoyumya">
            </div>
            <div>
                <div class="dn-brand-name">Dapoyumya</div>
                <div class="dn-brand-sub">Dimsy AI</div>
            </div>
        </a>

        <div class="dn-topbar-nav">
            <button type="button" class="dn-nav-link" onclick="bukaModalPanduanAgent()">
                Panduan agent
            </button>
            <button type="button" class="dn-data-btn" onclick="bukaModalDataSistem()">
                <i class="bi bi-database"></i>
                <span>Data sistem</span>
                <span id="badgeJumlahData" class="dn-data-count"><?= (int) ($totalTabelDb ?? 0) ?></span>
            </button>
            <button type="button" class="dn-owner-pill" onclick="bukaModalProfilOwner()" title="Lihat Profil Owner">
                <span>Owner</span>
                <span class="dn-owner-avatar">OW</span>
            </button>
        </div>
    </div>
</header>