<style>
    .dn-full-footer {
        width: calc(100% + 88px);
        margin-left: -88px;
        margin-top: 32px;
        background: linear-gradient(135deg, #5c0000 0%, #740000 55%, #9a240c 100%);
        border-top: 3px solid #f6731c;
        padding: 26px 48px 26px 116px;
        color: #fff7ed;
        box-shadow: 0 -10px 30px rgba(116, 0, 0, 0.14);
    }
    .dn-footer-inner {
        width: 100%;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
    }
    .dn-footer-brand {
        display: flex;
        align-items: center;
        gap: 13px;
    }
    .dn-footer-logo-box {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background: #ffffff;
        padding: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.18);
    }
    .dn-footer-logo-box img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }
    .dn-footer-title {
        font-weight: 700;
        font-size: 0.94rem;
        color: #ffffff;
    }
    .dn-footer-sub {
        font-size: 0.75rem;
        color: rgba(255, 237, 213, 0.80);
    }
    .dn-footer-links {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 22px;
        font-size: 0.82rem;
        font-weight: 500;
    }
    .dn-footer-links a {
        color: rgba(255, 247, 237, 0.86);
        text-decoration: none;
        transition: color 0.2s ease, transform 0.2s ease;
    }
    .dn-footer-links a:hover {
        color: #fde047;
    }
    .dn-footer-cta {
        color: #fde047 !important;
        font-weight: 600;
    }
    .dn-footer-cta:hover {
        color: #ffffff !important;
    }
    .dn-footer-copy {
        font-size: 0.75rem;
        color: rgba(255, 237, 213, 0.78);
    }
    .dn-footer-copy strong {
        color: #ffffff;
    }

    @media (max-width: 991.98px) {
        .dn-full-footer {
            width: 100%;
            margin-left: 0;
            padding: 26px 20px 98px 20px;
        }
        .dn-footer-inner {
            flex-direction: column;
            text-align: center;
        }
        .dn-footer-brand {
            flex-direction: column;
        }
    }
</style>

<footer class="dn-full-footer">
    <div class="dn-footer-inner">
        <div class="dn-footer-brand">
            <div class="dn-footer-logo-box">
                <img src="/img/logo_dapoyumya.png" alt="Logo Dapoyumya">
            </div>
            <div>
                <div class="dn-footer-title">Dapoyumya • Dimsy AI</div>
                <div class="dn-footer-sub">Asisten Cerdas &amp; Analitik Bisnis UMKM Dimsum Dapoyumya</div>
            </div>
        </div>

        <div class="dn-footer-links">
            <a href="#beranda">Beranda</a>
            <a href="#menu-sorotan">Menu Favorit</a>
            <a href="#tentang">Tentang Dimsy</a>
            <a href="#fitur">7 Agent AI</a>
            <a href="/dashboard-view">KPI Dashboard</a>
            <a href="/chat" class="dn-footer-cta">Tanya Dimsy AI</a>
        </div>

        <div class="dn-footer-copy">
            &copy; <?= date('Y') ?> <strong>Dapoyumya</strong>. All rights reserved.
        </div>
    </div>
</footer>