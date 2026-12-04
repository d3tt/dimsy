<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dapoyumya | Portal Owner & Dimsy AI</title>

    <link rel="icon" type="image/png" href="/img/dimsy_mascot.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        * {
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        html {
            scroll-behavior: smooth;
        }
        section {
            scroll-margin-top: 36px;
        }
        body {
            margin: 0;
            padding-left: 88px;
            background-color: #ffffff;
            color: #1e293b;
            overflow-x: hidden;
            background-image:
                radial-gradient(circle at 18% 14%, rgba(254, 240, 138, 0.36) 0%, transparent 42%),
                radial-gradient(circle at 76% 32%, rgba(254, 215, 170, 0.38) 0%, rgba(185, 28, 28, 0.05) 36%, transparent 62%),
                radial-gradient(circle at 30% 58%, rgba(185, 28, 28, 0.055) 0%, transparent 48%),
                linear-gradient(to bottom,
                    transparent 0%,
                    transparent 54%,
                    rgba(255, 255, 255, 0.85) 62%,
                    #ffffff 68%,
                    rgba(185, 28, 28, 0.035) 86%,
                    rgba(185, 28, 28, 0.015) 95%,
                    transparent 100%
                ),
                linear-gradient(to right, rgba(226, 232, 240, 0.32) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(226, 232, 240, 0.32) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 100% 100%, 100% 100%, 48px 48px, 48px 48px;
        }

        /* =================================================================
           FLOATING VERTICAL PILL NAVBAR (KIRI)
           ================================================================= */
        .side-dock-wrapper {
            position: fixed;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            z-index: 200;
        }
        .side-dock {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid #fed7aa;
            border-radius: 32px;
            padding: 12px 9px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
            width: 56px;
            overflow: hidden;
            box-shadow: 0 16px 40px rgba(185, 28, 28, 0.10);
            transition: width 0.28s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.28s ease;
        }
        .side-dock:hover {
            width: 216px;
            box-shadow: 0 22px 48px rgba(185, 28, 28, 0.16);
        }

        .dock-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            padding: 3px 3px 9px 3px;
            margin-bottom: 2px;
            border-bottom: 1px solid #ffedd5;
            width: 100%;
            white-space: nowrap;
        }
        .dock-brand img {
            width: 32px;
            height: 32px;
            object-fit: contain;
            flex-shrink: 0;
        }
        .dock-brand-text {
            font-weight: 700;
            font-size: 0.96rem;
            color: #740000;
            opacity: 0;
            transition: opacity 0.2s ease;
        }
        .side-dock:hover .dock-brand-text {
            opacity: 1;
        }

        .dock-item {
            display: flex;
            align-items: center;
            gap: 13px;
            width: 100%;
            padding: 9px 10px;
            border-radius: 50px;
            text-decoration: none;
            color: #475569;
            font-size: 0.83rem;
            font-weight: 500;
            white-space: nowrap;
            transition: background 0.18s ease, color 0.18s ease, transform 0.18s ease;
        }
        .dock-item i {
            font-size: 1.05rem;
            width: 18px;
            text-align: center;
            flex-shrink: 0;
        }
        .dock-item span {
            opacity: 0;
            transition: opacity 0.2s ease;
        }
        .side-dock:hover .dock-item span {
            opacity: 1;
        }
        .dock-item:not(.dock-item-ai):hover,
        .dock-item:not(.dock-item-ai).is-active {
            background: #fff7ed;
            color: #c2410c;
            font-weight: 600;
        }

        .dock-divider {
            width: 100%;
            height: 1px;
            background: #ffedd5;
            margin: 2px 0;
        }

        .dock-item-ai {
            background: linear-gradient(135deg, #b91c1c 0%, #f6731c 65%, #fbbf24 100%) !important;
            color: #ffffff !important;
            font-weight: 600;
            box-shadow: 0 6px 16px rgba(246, 115, 28, 0.28);
        }
        .dock-item-ai i,
        .dock-item-ai span {
            color: #ffffff !important;
        }
        .dock-item-ai:hover {
            background: linear-gradient(135deg, #991b1b 0%, #ea580c 65%, #d97706 100%) !important;
            color: #ffffff !important;
            transform: scale(1.02);
            box-shadow: 0 8px 22px rgba(185, 28, 28, 0.36);
        }

        /* =================================================================
           ANIMASI HALUS HALAMAN HOME & PIRING DIMSUM BERPUTAR
           ================================================================= */
        @keyframes fadeSlideUp {
            from { opacity: 0; transform: translateY(18px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes floatSlow {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-7px); }
        }
        @keyframes floatSlowAlt {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(6px); }
        }
        @keyframes mascotWiggle {
            0%, 100% { transform: rotate(0deg) translateY(0px); }
            20% { transform: rotate(-6deg) translateY(-4px); }
            40% { transform: rotate(5deg) translateY(-6px); }
            60% { transform: rotate(-4deg) translateY(-3px); }
            80% { transform: rotate(4deg) translateY(-2px); }
        }
        @keyframes pulseGlow {
            0%, 100% { box-shadow: 0 12px 28px rgba(246, 115, 28, 0.30); }
            50% { box-shadow: 0 16px 36px rgba(185, 28, 28, 0.42); }
        }
        @keyframes spinPlate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .anim-hero-left {
            animation: fadeSlideUp 0.65s ease-out both;
        }
        .anim-hero-right {
            animation: fadeSlideUp 0.75s ease-out 0.12s both;
        }
        .mascot-wiggle {
            width: 135px;
            height: auto;
            filter: drop-shadow(0 8px 18px rgba(246, 115, 28, 0.25));
            transform-origin: bottom center;
            animation: mascotWiggle 3.2s ease-in-out infinite;
            cursor: pointer;
        }
        .mascot-wiggle:hover {
            animation-duration: 1.1s;
        }

        /* Animasi Muncul Berulang Saat Scroll Ke Atas Maupun Ke Bawah */
        .reveal-on-scroll {
            opacity: 0;
            transform: translateY(26px);
            transition: opacity 0.6s cubic-bezier(0.22, 1, 0.36, 1), transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: opacity, transform;
        }
        .reveal-on-scroll.is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        .agent-stagger {
            opacity: 0;
            transform: translateY(24px);
            transition: opacity 0.55s cubic-bezier(0.22, 1, 0.36, 1), transform 0.55s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .reveal-on-scroll.is-visible .agent-stagger {
            opacity: 1;
            transform: translateY(0);
        }
        .reveal-on-scroll.is-visible .agent-stagger:nth-child(1) { transition-delay: 0.04s; }
        .reveal-on-scroll.is-visible .agent-stagger:nth-child(2) { transition-delay: 0.10s; }
        .reveal-on-scroll.is-visible .agent-stagger:nth-child(3) { transition-delay: 0.16s; }
        .reveal-on-scroll.is-visible .agent-stagger:nth-child(4) { transition-delay: 0.22s; }

        /* =================================================================
           HERO SECTION
           ================================================================= */
        .polar-hero {
            max-width: 1160px;
            margin: 0 auto;
            padding: 64px 28px 68px 28px;
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            gap: 48px;
            align-items: center;
        }
        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #ffffff;
            border: 1px solid #fed7aa;
            padding: 6px 16px;
            border-radius: 50px;
            font-size: 0.78rem;
            font-weight: 600;
            color: #c2410c;
            box-shadow: 0 4px 14px rgba(246, 115, 28, 0.08);
            margin-bottom: 22px;
        }
        .hero-title {
            font-size: 3.05rem;
            font-weight: 800;
            line-height: 1.15;
            color: #1e293b;
            margin-bottom: 18px;
            letter-spacing: -0.02em;
        }
        .hero-title .text-grad {
            background: linear-gradient(90deg, #b91c1c 0%, #f6731c 65%, #eab308 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .hero-desc {
            font-size: 1rem;
            color: #64748b;
            line-height: 1.65;
            margin-bottom: 32px;
            max-width: 520px;
        }

        .hero-cta-group {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }
        .btn-hero-ai {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, #b91c1c 0%, #f6731c 65%, #fbbf24 100%);
            color: #ffffff;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            padding: 13px 28px;
            border-radius: 50px;
            animation: pulseGlow 3s ease-in-out infinite;
            transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .btn-hero-ai:hover {
            transform: translateY(-2px);
            color: #ffffff;
        }
        .btn-hero-dash {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: #ffffff;
            color: #1e293b;
            border: 1px solid #cbd5e1;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            padding: 13px 26px;
            border-radius: 50px;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.05);
            transition: all 0.25s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .btn-hero-dash:hover {
            border-color: #f6731c;
            color: #c2410c;
            transform: translateY(-2px);
        }

        .hero-visual {
            position: relative;
        }
        .floating-top-pill {
            position: absolute;
            top: -22px;
            right: 20px;
            background: #ffffff;
            border: 1px solid #fef08a;
            border-radius: 50px;
            padding: 8px 18px;
            font-size: 0.78rem;
            font-weight: 600;
            color: #854d0e;
            box-shadow: 0 10px 25px rgba(202, 138, 4, 0.12);
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 3;
            animation: floatSlow 3.6s ease-in-out infinite;
        }
        .mockup-window {
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid #fed7aa;
            border-radius: 24px;
            padding: 22px;
            box-shadow: 0 24px 60px rgba(185, 28, 28, 0.10);
            position: relative;
            z-index: 2;
        }
        .floating-mini-card {
            position: absolute;
            bottom: -24px;
            left: -28px;
            background: #ffffff;
            border: 1px solid #fed7aa;
            border-radius: 20px;
            padding: 16px 20px;
            width: 235px;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.08);
            z-index: 4;
            animation: floatSlowAlt 4s ease-in-out infinite;
        }

        /* =================================================================
           SOROTAN MENU FAVORIT (3 PIRING DIMSUM BERPUTAR)
           ================================================================= */
        .info-section {
            max-width: 1120px;
            margin: 0 auto 72px auto;
            padding: 16px 28px;
        }
        .plate-showcase-card {
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(254, 215, 170, 0.85);
            border-radius: 24px;
            padding: 28px 22px 24px 22px;
            text-align: center;
            height: 100%;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.04);
            transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.3s ease, border-color 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .plate-showcase-card:hover {
            transform: translateY(-6px);
            border-color: #f6731c;
            box-shadow: 0 18px 38px rgba(246, 115, 28, 0.10);
        }

        .plate-turntable {
            position: relative;
            width: 186px;
            height: 186px;
            border-radius: 50%;
            padding: 6px;
            background: radial-gradient(circle at 30% 30%, #ffffff, #fff7ed);
            border: 2px solid #fed7aa;
            box-shadow: 0 14px 30px rgba(15, 23, 42, 0.08), inset 0 0 12px rgba(246, 115, 28, 0.10);
            margin-bottom: 18px;
        }
        .plate-crop-circle {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            overflow: hidden;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .plate-spin-img {
            width: 124%;
            height: 124%;
            object-fit: cover;
            border-radius: 50%;
            animation: spinPlate 28s linear infinite;
            will-change: transform;
        }
        .plate-spin-img.is-reverse {
            animation-direction: reverse;
            animation-duration: 32s;
        }
        .plate-showcase-card:hover .plate-spin-img {
            animation-play-state: paused;
        }

        .plate-tag {
            font-size: 0.70rem;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 50px;
            margin-bottom: 9px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        /* =================================================================
           TENTANG DIMSY & 7 AGENT BENING (SMOOTH HOVER TANPA DELAY)
           ================================================================= */
        .about-box {
            background: linear-gradient(135deg, #fff5f5 0%, #fff7ed 55%, #fefce8 100%);
            border: 1px solid #fed7aa;
            border-radius: 24px;
            padding: 36px 40px;
            box-shadow: 0 12px 35px rgba(246, 115, 28, 0.06);
        }
        .pillar-header {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #1e293b;
            margin-bottom: 14px;
        }
        .pillar-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: linear-gradient(135deg, #b91c1c, #f6731c);
        }
        .pillar-dot-biz {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: linear-gradient(135deg, #eab308, #18181b);
        }

        /* Kartu Agent Bening dengan Hover Halus & Instan */
        .agent-cap-card {
            background: rgba(255, 255, 255, 0.56);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.90);
            border-radius: 20px;
            padding: 22px;
            height: 100%;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
            display: flex;
            flex-direction: column;
            transition:
                transform 0.28s cubic-bezier(0.22, 1, 0.36, 1),
                background-color 0.28s ease,
                border-color 0.28s ease,
                box-shadow 0.28s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: transform, box-shadow;
        }
        .agent-cap-card:hover {
            background: rgba(255, 255, 255, 0.94);
            border-color: #fecaca;
            transform: translateY(-5px);
            box-shadow: 0 18px 38px rgba(185, 28, 28, 0.09);
        }
        .agent-cap-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 11px;
            border-radius: 50px;
            font-size: 0.71rem;
            font-weight: 700;
            width: fit-content;
            margin-bottom: 12px;
        }
        .agent-cap-list {
            list-style: none;
            padding: 0;
            margin: 8px 0 0 0;
            font-size: 0.78rem;
            color: #475569;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .agent-cap-list li {
            display: flex;
            align-items: flex-start;
            gap: 6px;
        }

        @media (max-width: 991.98px) {
            body { padding-left: 0; padding-bottom: 0; }
            .side-dock-wrapper {
                left: 50%;
                top: auto;
                bottom: 14px;
                transform: translateX(-50%);
            }
            .side-dock, .side-dock:hover {
                flex-direction: row;
                width: auto;
                padding: 8px 12px;
                border-radius: 50px;
            }
            .dock-brand {
                border-bottom: none;
                border-right: 1px solid #ffedd5;
                padding: 0 10px 0 4px;
                margin-bottom: 0;
                width: auto;
            }
            .dock-brand-text, .dock-divider { display: none; }
            .dock-item { width: auto; padding: 8px 12px; }
            .dock-item span { display: none; }
            .polar-hero { grid-template-columns: 1fr; text-align: center; padding-top: 38px; }
            .hero-desc { margin-left: auto; margin-right: auto; }
            .hero-cta-group { justify-content: center; }
            .floating-mini-card { position: static; width: 100%; margin-top: 16px; animation: none; }
        }
    </style>
</head>
<body>

    <!-- FLOATING VERTICAL PILL NAVBAR (SEBELAH KIRI) -->
    <div class="side-dock-wrapper">
        <nav class="side-dock" aria-label="Navigasi Utama">
            <a href="/" class="dock-brand">
                <img src="/img/logo_dapoyumya.png" alt="Logo Dapoyumya">
                <span class="dock-brand-text">Dapoyumya</span>
            </a>

            <a href="#beranda" class="dock-item is-active" data-section="beranda">
                <i class="bi bi-house-door-fill"></i>
                <span>Beranda</span>
            </a>

            <a href="#menu-sorotan" class="dock-item" data-section="menu-sorotan">
                <i class="bi bi-disc-fill"></i>
                <span>Menu Favorit</span>
            </a>

            <a href="#tentang" class="dock-item" data-section="tentang">
                <i class="bi bi-info-circle-fill"></i>
                <span>Tentang Dimsy</span>
            </a>

            <a href="#fitur" class="dock-item" data-section="fitur">
                <i class="bi bi-grid-1x2-fill"></i>
                <span>7 Agent AI</span>
            </a>

            <a href="#cara-pakai" class="dock-item" data-section="cara-pakai">
                <i class="bi bi-lightbulb-fill"></i>
                <span>Cara Pakai</span>
            </a>

            <div class="dock-divider"></div>

            <a href="/dashboard-view" class="dock-item">
                <i class="bi bi-bar-chart-fill text-warning"></i>
                <span>KPI Dashboard</span>
            </a>

            <a href="/chat" class="dock-item dock-item-ai">
                <i class="bi bi-stars"></i>
                <span>Tanya Dimsy AI</span>
            </a>
        </nav>
    </div>

    <!-- SECTION 1: BERANDA -->
    <section id="beranda" class="polar-hero">
        <div class="anim-hero-left">
            <div class="hero-badge">
                <i class="bi bi-shield-check text-danger"></i>
                Asisten Cerdas Khusus Owner UMKM Dimsum Dapoyumya
            </div>
            <h1 class="hero-title">
                Kelola Penjualan & Stok Dimsum <span class="text-grad">Lebih Cerdas</span>
            </h1>
            <p class="hero-desc">
                Pantau performa penjualan harian, rancang paket promo bundling, dan atur pembagian stok cabang Stand SP & Batu Aji bersama <strong>Dimsy AI</strong>.
            </p>

            <div class="hero-cta-group">
                <a href="/chat" class="btn-hero-ai">
                    <i class="bi bi-chat-dots-fill"></i> Mulai Chat Dimsy AI
                </a>
                <a href="/dashboard-view" class="btn-hero-dash">
                    <i class="bi bi-bar-chart-line-fill text-warning"></i> Buka KPI Dashboard
                </a>
            </div>
        </div>

        <div class="hero-visual anim-hero-right">
            <div class="floating-top-pill">
                <span>✨ Analisis Otomatis: Stand SP & Batu Aji</span>
                <span class="badge rounded-pill bg-warning text-dark">Aktif</span>
            </div>

            <div class="mockup-window">
                <div class="d-flex align-items-center gap-3 mb-3 pb-2 border-bottom">
                    <img src="/img/dimsy_mascot.png" alt="Dimsy" style="width: 46px; height: auto;">
                    <div>
                        <div class="fw-bold text-dark" style="font-size: 0.92rem;">Dimsy AI Assistant</div>
                        <div class="text-muted" style="font-size: 0.75rem;">Ringkasan Eksekutif • Owner Dapoyumya</div>
                    </div>
                </div>

                <div class="p-3 rounded-4 mb-3" style="background: #fff7ed; border-left: 4px solid #ea580c; font-size: 0.82rem; color: #334155;">
                    <div class="fw-bold mb-1" style="color: #c2410c;"><i class="bi bi-stars"></i> Rekomendasi Hari Ini</div>
                    Penjualan <strong>Dimsum Ayam & Mentai</strong> meningkat minggu ini. Disarankan menambah alokasi stok 15% untuk cabang <strong>Stand SP</strong> pada akhir pekan.
                </div>

                <div class="row g-2 text-center">
                    <div class="col-6">
                        <div class="p-2 rounded-3" style="background: #fff5f5; border: 1px solid #fecaca;">
                            <div class="text-muted" style="font-size: 0.7rem;">Cabang Teraktif</div>
                            <div class="fw-bold text-danger" style="font-size: 0.88rem;">Stand SP & Batu Aji</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 rounded-3" style="background: #fefce8; border: 1px solid #fef08a;">
                            <div class="text-muted" style="font-size: 0.7rem;">Arsitektur AI</div>
                            <div class="fw-bold" style="font-size: 0.88rem; color: #ca8a04;">7 Agent Terpadu</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="floating-mini-card">
                <div class="text-muted" style="font-size: 0.72rem;">Akses Cepat Owner</div>
                <div class="fw-bold text-dark my-1" style="font-size: 1.05rem;">2 Mode Kerja</div>
                <div class="d-flex flex-column gap-1 mt-2" style="font-size: 0.75rem;">
                    <span class="text-success"><i class="bi bi-check-circle-fill me-1"></i> Konsultasi Interaktif AI</span>
                    <span style="color: #ea580c;"><i class="bi bi-check-circle-fill me-1"></i> KPI Dashboard UMKM</span>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 2: SOROTAN MENU FAVORIT (3 PIRING BERPUTAR) -->
    <section id="menu-sorotan" class="info-section reveal-on-scroll">
        <div class="text-center mb-4">
            <span class="badge rounded-pill px-3 py-2 mb-2" style="background: #dcfce7; color: #15803d;">SOROTAN MENU FAVORIT</span>
            <h3 class="fw-bold">Sajian Andalan Dapoyumya</h3>
            <p class="text-muted small mx-auto mb-0" style="max-width: 600px;">
                Perwakilan varian kukus dan mentai andalan yang tersedia dalam pilihan paket Reguler, Premium, hingga Family Series.
            </p>
        </div>

        <div class="row g-4 mt-1">
            <!-- Piring 1 -->
            <div class="col-md-4">
                <div class="plate-showcase-card">
                    <div class="plate-turntable">
                        <div class="plate-crop-circle">
                            <img src="/img/dimsum_1.png" alt="Dimsum Mentai Original" class="plate-spin-img">
                        </div>
                    </div>
                    <span class="plate-tag" style="background: #dcfce7; color: #15803d;">
                        <i class="bi bi-award-fill"></i> Best Seller • Favorit Pelanggan
                    </span>
                    <h5 class="fw-bold mb-1" style="font-size: 1rem;">Dimsum Mentai Original</h5>
                    <p class="text-muted small mb-0">
                        Varian terlaris Dapoyumya dengan saus mentai bakar gurih, taburan nori, dan chili oil khas.
                    </p>
                </div>
            </div>

            <!-- Piring 2 -->
            <div class="col-md-4">
                <div class="plate-showcase-card">
                    <div class="plate-turntable">
                        <div class="plate-crop-circle">
                            <img src="/img/dimsum_2.png" alt="Dimsum Mix All" class="plate-spin-img is-reverse">
                        </div>
                    </div>
                    <span class="plate-tag" style="background: #ffedd5; color: #c2410c;">
                        Mix All • Aneka Varian
                    </span>
                    <h5 class="fw-bold mb-1" style="font-size: 1rem;">Dimsum Mix All Varian</h5>
                    <p class="text-muted small mb-0">
                        Perpaduan lengkap Original, Mentai, Keju Lumer, dan Spicy dalam satu piring untuk dinikmati bersama.
                    </p>
                </div>
            </div>

            <!-- Piring 3 -->
            <div class="col-md-4">
                <div class="plate-showcase-card">
                    <div class="plate-turntable">
                        <div class="plate-crop-circle">
                            <img src="/img/dimsum_3.png" alt="Dimsum Mentai Cheese & Spicy" class="plate-spin-img">
                        </div>
                    </div>
                    <span class="plate-tag" style="background: #fef9c3; color: #854d0e;">
                        Spesial • Cheese &amp; Spicy
                    </span>
                    <h5 class="fw-bold mb-1" style="font-size: 1rem;">Dimsum Mentai Cheese &amp; Spicy</h5>
                    <p class="text-muted small mb-0">
                        Kombinasi saus mentai creamy dengan keju lumer dan taburan pedas gurih yang menggugah selera.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 3: TENTANG DIMSY -->
    <section id="tentang" class="info-section reveal-on-scroll">
        <div class="about-box">
            <div class="row align-items-center g-4">
                <div class="col-md-3 text-center">
                    <img src="/img/dimsy_mascot.png" alt="Dimsy Mascot" class="mascot-wiggle">
                </div>
                <div class="col-md-9">
                    <span class="badge rounded-pill px-3 py-2 mb-2" style="background: #fee2e2; color: #b91c1c;">TENTANG DIMSY AI</span>
                    <h3 class="fw-bold mb-2">Asisten Analitik Pribadi untuk Owner Dapoyumya</h3>
                    <p class="text-secondary mb-3" style="font-size: 0.94rem; line-height: 1.7;">
                        <strong>Dimsy AI</strong> adalah sistem multi-agent internal yang dirancang khusus untuk membantu <strong>Owner UMKM Dimsum Dapoyumya</strong> membaca data laporan penjualan, memetakan tren menu, menghitung takaran resep, mengendalikan stok & food waste, serta memberikan rekomendasi keputusan di cabang <strong>Stand SP</strong> dan <strong>Batu Aji</strong> lewat percakapan bahasa sehari-hari.
                    </p>
                    <div class="d-flex flex-wrap gap-3 small fw-semibold text-dark">
                        <span><i class="bi bi-check2-circle text-danger me-1"></i> Berbasis Data Laporan Usaha</span>
                        <span><i class="bi bi-check2-circle text-warning me-1"></i> Rekomendasi Cepat & Praktis</span>
                        <span><i class="bi bi-check2-circle text-success me-1"></i> Khusus Internal Owner</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 4: KEMAMPUAN 7 AGENT TERINTEGRASI (KARTU BENING + SMOOTH HOVER) -->
    <section id="fitur" class="info-section reveal-on-scroll">
        <div class="text-center mb-4">
            <span class="badge rounded-pill px-3 py-2 mb-2" style="background: #ffedd5; color: #c2410c;">7 AGENT SPESIALIS TERINTEGRASI</span>
            <h3 class="fw-bold">Apa Saja yang Bisa Dianalisis oleh Dimsy?</h3>
            <p class="text-muted small mx-auto" style="max-width: 640px;">
                Setiap pertanyaan Owner otomatis diarahkan ke agent spesialis yang sesuai dengan alur operasional dapur hingga strategi penjualan dan pelanggan.
            </p>
        </div>

        <!-- BAGIAN 1: OPERASIONAL DAPUR, PRODUK & STOK (4 AGENT) -->
        <div class="mt-3 mb-4">
            <div class="pillar-header">
                <span class="pillar-dot"></span>
                <span>Bagian 1 • Operasional Dapur, Produk &amp; Stok</span>
            </div>

            <div class="row g-3">
                <div class="col-md-6 col-lg-3 agent-stagger">
                    <div class="agent-cap-card">
                        <span class="agent-cap-badge" style="background: #fee2e2; color: #b91c1c;">01 • Agent Produk</span>
                        <h6 class="fw-bold mb-1">Katalog, Margin &amp; Harga</h6>
                        <ul class="agent-cap-list">
                            <li><i class="bi bi-check2 text-danger"></i><span>Penelusuran 36 varian katalog menu</span></li>
                            <li><i class="bi bi-check2 text-danger"></i><span>Diagnosa performa &amp; margin kotor</span></li>
                            <li><i class="bi bi-check2 text-danger"></i><span>Simulasi harga ukuran isi baru</span></li>
                        </ul>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3 agent-stagger">
                    <div class="agent-cap-card">
                        <span class="agent-cap-badge" style="background: #ffedd5; color: #c2410c;">02 • Agent Resep</span>
                        <h6 class="fw-bold mb-1">Takaran &amp; Kelayakan Produksi</h6>
                        <ul class="agent-cap-list">
                            <li><i class="bi bi-check2 text-warning"></i><span>Informasi bahan &amp; takaran resep</span></li>
                            <li><i class="bi bi-check2 text-warning"></i><span>Kalkulasi kebutuhan bahan per target</span></li>
                            <li><i class="bi bi-check2 text-warning"></i><span>Cek kapasitas maksimal &amp; bahan pembatas</span></li>
                        </ul>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3 agent-stagger">
                    <div class="agent-cap-card">
                        <span class="agent-cap-badge" style="background: #fee2e2; color: #b91c1c;">03 • Agent Inventori</span>
                        <h6 class="fw-bold mb-1">Stok Gudang &amp; Alokasi Stand</h6>
                        <ul class="agent-cap-list">
                            <li><i class="bi bi-check2 text-danger"></i><span>Pantau bahan baku kritis &amp; waspada</span></li>
                            <li><i class="bi bi-check2 text-danger"></i><span>Telusuri menu terdampak bahan habis</span></li>
                            <li><i class="bi bi-check2 text-danger"></i><span>Pembagian produksi ke SP &amp; Batu Aji</span></li>
                        </ul>
                    </div>
                </div>

                <div class="col-md-6 col-lg-3 agent-stagger">
                    <div class="agent-cap-card">
                        <span class="agent-cap-badge" style="background: #ffedd5; color: #c2410c;">04 • Agent Food Waste</span>
                        <h6 class="fw-bold mb-1">Kerugian &amp; Pencegahan Waste</h6>
                        <ul class="agent-cap-list">
                            <li><i class="bi bi-check2 text-warning"></i><span>Hitung kerugian bahan baku terbuang</span></li>
                            <li><i class="bi bi-check2 text-warning"></i><span>Hitung kerugian produk jadi (HPP)</span></li>
                            <li><i class="bi bi-check2 text-warning"></i><span>Rekomendasi pengendalian pemborosan</span></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- BAGIAN 2: PENJUALAN, PEMASARAN & PELANGGAN (3 AGENT) -->
        <div>
            <div class="pillar-header">
                <span class="pillar-dot-biz"></span>
                <span>Bagian 2 • Penjualan, Pemasaran &amp; Pelanggan</span>
            </div>

            <div class="row g-3">
                <div class="col-md-4 agent-stagger">
                    <div class="agent-cap-card">
                        <span class="agent-cap-badge" style="background: #fef9c3; color: #854d0e;">05 • Agent Penjualan</span>
                        <h6 class="fw-bold mb-1">Riwayat Omzet &amp; Prediksi Cabang</h6>
                        <ul class="agent-cap-list">
                            <li><i class="bi bi-check2 text-warning"></i><span>Telusuri riwayat transaksi per tanggal</span></li>
                            <li><i class="bi bi-check2 text-warning"></i><span>Perbandingan omzet Agustus vs September &amp; per cabang</span></li>
                            <li><i class="bi bi-check2 text-warning"></i><span>Prediksi permintaan Stand SP &amp; Batu Aji</span></li>
                        </ul>
                    </div>
                </div>

                <div class="col-md-4 agent-stagger">
                    <div class="agent-cap-card">
                        <span class="agent-cap-badge" style="background: #f1f5f9; color: #18181b;">06 • Agent Marketing</span>
                        <h6 class="fw-bold mb-1">Bundling, Diskon &amp; Kampanye Promo</h6>
                        <ul class="agent-cap-list">
                            <li><i class="bi bi-check2 text-dark"></i><span>Rekomendasi paket bundling paling menguntungkan</span></li>
                            <li><i class="bi bi-check2 text-dark"></i><span>Simulasi batas diskon aman &amp; analisis AOV</span></li>
                            <li><i class="bi bi-check2 text-dark"></i><span>Ide kampanye promo akhir pekan, gajian &amp; event</span></li>
                        </ul>
                    </div>
                </div>

                <div class="col-md-4 agent-stagger">
                    <div class="agent-cap-card">
                        <span class="agent-cap-badge" style="background: #fef9c3; color: #854d0e;">07 • Agent Sentimen</span>
                        <h6 class="fw-bold mb-1">Ulasan &amp; Kepuasan Pelanggan</h6>
                        <ul class="agent-cap-list">
                            <li><i class="bi bi-check2 text-warning"></i><span>Klasifikasi sentimen positif, netral &amp; negatif</span></li>
                            <li><i class="bi bi-check2 text-warning"></i><span>Ringkasan umpan balik kepuasan pelanggan</span></li>
                            <li><i class="bi bi-check2 text-warning"></i><span>Identifikasi keluhan utama dari ulasan</span></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 5: PANDUAN SINGKAT CARA MENGGUNAKAN DIMSY AI -->
    <section id="cara-pakai" class="info-section reveal-on-scroll">
        <div class="text-center mb-4">
            <span class="badge rounded-pill px-3 py-2 mb-2" style="background: #fef9c3; color: #854d0e;">PANDUAN SINGKAT</span>
            <h3 class="fw-bold">Cara Menggunakan Dimsy AI</h3>
            <p class="text-muted small mx-auto mb-0" style="max-width: 580px;">
                Cukup tiga langkah sederhana untuk berkonsultasi dan mendapatkan analisis bisnis Dapoyumya.
            </p>
        </div>

        <div class="row g-3 mt-1">
            <!-- Langkah 1 -->
            <div class="col-md-4 agent-stagger">
                <div class="agent-cap-card">
                    <span class="agent-cap-badge" style="background: #fee2e2; color: #b91c1c;">Langkah 01</span>
                    <h6 class="fw-bold mb-2">Tanya dengan Bahasa Sehari-hari</h6>
                    <p class="text-muted small mb-0" style="line-height: 1.6;">
                        Ketik pertanyaan secara alami seputar menu, takaran resep, stok gudang, omzet cabang, promo, hingga ulasan—Dimsy otomatis memilihkan agent yang tepat.
                    </p>
                </div>
            </div>

            <!-- Langkah 2 -->
            <div class="col-md-4 agent-stagger">
                <div class="agent-cap-card">
                    <span class="agent-cap-badge" style="background: #ffedd5; color: #c2410c;">Langkah 02</span>
                    <h6 class="fw-bold mb-2">Sambung Obrolan Tanpa Mengulang</h6>
                    <p class="text-muted small mb-0" style="line-height: 1.6;">
                        Dimsy mengingat konteks percakapan sebelumnya. Kamu bisa langsung mengetik pertanyaan lanjutan seperti <em>"Kalau yang isi 10 pcs berapa?"</em> atau <em>"Mau"</em>.
                    </p>
                </div>
            </div>

            <!-- Langkah 3 -->
            <div class="col-md-4 agent-stagger">
                <div class="agent-cap-card">
                    <span class="agent-cap-badge" style="background: #fef9c3; color: #854d0e;">Langkah 03</span>
                    <h6 class="fw-bold mb-2">Gunakan Panduan Tanya &amp; Saran</h6>
                    <p class="text-muted small mb-0" style="line-height: 1.6;">
                        Bingung mulai dari mana? Klik tombol <strong>Panduan Tanya</strong> di pojok kanan atas ruang chat atau pilih gelembung saran pertanyaan di bawah setiap jawaban Dimsy.
                    </p>
                </div>
            </div>
        </div>

        <div class="text-center mt-4">
            <a href="/chat" class="btn-hero-ai">
                <i class="bi bi-stars"></i> Coba Tanya Dimsy Sekarang
            </a>
        </div>
    </section>

    <!-- FOOTER FULL-WIDTH DARI app/Views/layout/footer.php -->
    <?= $this->include('layout/footer') ?>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            // Animasi berulang setiap kali masuk/keluar layar saat scroll ke bawah maupun ke atas
            const reveals = document.querySelectorAll(".reveal-on-scroll");
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add("is-visible");
                    } else {
                        entry.target.classList.remove("is-visible");
                    }
                });
            }, { threshold: 0.12 });
            reveals.forEach(el => observer.observe(el));

            // Tandai menu dock kiri yang sedang aktif saat scroll
            const sections = document.querySelectorAll("section[id]");
            const dockLinks = document.querySelectorAll(".dock-item[data-section]");
            window.addEventListener("scroll", () => {
                let current = "beranda";
                sections.forEach(sec => {
                    if (window.scrollY >= sec.offsetTop - 180) {
                        current = sec.getAttribute("id");
                    }
                });
                dockLinks.forEach(link => {
                    link.classList.toggle("is-active", link.dataset.section === current);
                });
            });
        });
    </script>

</body>
</html>