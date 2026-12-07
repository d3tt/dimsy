<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dapoyumya | Dimsy AI</title>

    <link rel="icon" type="image/png" href="/img/dimsy_mascot.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        * {
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background: #fffdfa;
            color: #1e293b;
            overflow-x: hidden;
        }

        .saas-window {
            display: flex;
            flex-direction: column;
            width: 100%;
            min-height: 100vh;
            background-color: #fffdfa;
            background-image:
                radial-gradient(circle at 12% 10%, rgba(220, 38, 38, 0.08) 0%, rgba(220, 38, 38, 0) 38%),
                radial-gradient(circle at 86% 14%, rgba(249, 115, 22, 0.11) 0%, rgba(249, 115, 22, 0) 42%),
                radial-gradient(circle at 50% 82%, rgba(250, 204, 21, 0.16) 0%, rgba(250, 204, 21, 0) 52%),
                linear-gradient(to right, rgba(234, 88, 12, 0.038) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(234, 88, 12, 0.038) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 100% 100%, 28px 28px, 28px 28px;
        }

        .saas-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
            width: 100%;
        }

        .saas-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 20px 32px 36px 32px;
        }

        @media (max-width: 767.98px) {
            .saas-content {
                padding: 16px 16px 28px 16px;
            }
        }

        /* Global Loader Maskot Dimsy Tuing-Tuing */
        .dy-loader {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 32px 16px;
            text-align: center;
        }
        .dy-loader-stage {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            height: 70px;
        }
        .dy-loader-img {
            width: 54px;
            height: 54px;
            object-fit: contain;
            transform-origin: center bottom;
            animation: dyTuing 0.85s cubic-bezier(0.28, 0.84, 0.42, 1) infinite;
            will-change: transform;
        }
        .dy-loader-shadow {
            width: 34px;
            height: 7px;
            margin-top: 3px;
            border-radius: 50%;
            background: rgba(200, 30, 30, 0.18);
            animation: dyTuingShadow 0.85s cubic-bezier(0.28, 0.84, 0.42, 1) infinite;
        }
        .dy-loader-text {
            font-size: 0.83rem;
            font-weight: 500;
            color: #78716c;
            line-height: 1.45;
        }
        @keyframes dyTuing {
            0%, 100% { transform: translateY(0) scale(1.08, 0.92); }
            18%      { transform: translateY(-3px) scale(0.95, 1.06); }
            48%      { transform: translateY(-17px) scale(0.98, 1.03); }
            82%      { transform: translateY(0) scale(1.09, 0.91); }
        }
        @keyframes dyTuingShadow {
            0%, 100% { transform: scaleX(1.1); opacity: 0.30; }
            48%      { transform: scaleX(0.58); opacity: 0.12; }
        }

        /* Maskot kecil di bawah judul ikut tuing-tuing saat di-hover */
        .ap-dimsy-line img,
        .as-dimsy-line img,
        .af-dimsy-line img,
        .ar-dimsy-line img {
            transform-origin: center bottom;
            transition: transform 0.2s ease;
        }
        .ap-dimsy-line:hover img,
        .as-dimsy-line:hover img,
        .af-dimsy-line:hover img,
        .ar-dimsy-line:hover img {
            animation: dyTuing 0.85s cubic-bezier(0.28, 0.84, 0.42, 1) infinite;
        }

        /* Modal Profil Owner */
        .ow-backdrop {
            position: fixed;
            inset: 0;
            z-index: 1055;
            background: rgba(28, 25, 23, 0.36);
            backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 18px;
        }
        .ow-backdrop[hidden] { display: none !important; }
        .ow-modal {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border: 1px solid #efe5d8;
            border-radius: 22px;
            box-shadow: 0 22px 50px rgba(28, 25, 23, 0.14);
            overflow: hidden;
            position: relative;
        }
        .ow-modal::before {
            content: "";
            display: block;
            height: 4px;
            background: linear-gradient(135deg, #c81e1e 0%, #ea580c 55%, #f59e0b 100%);
        }
        .ow-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 20px 14px;
            border-bottom: 1px solid #f5eee6;
        }
        .ow-user {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .ow-avatar {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            background: linear-gradient(135deg, #c81e1e 0%, #ea580c 55%, #f59e0b 100%);
            color: #ffffff;
            font-size: 0.95rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .ow-name {
            font-size: 1rem;
            font-weight: 700;
            color: #1c1917;
            margin: 0 0 2px;
        }
        .ow-role {
            font-size: 0.75rem;
            color: #78716c;
            margin: 0;
        }
        .ow-close {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 1px solid #efe5d8;
            background: #ffffff;
            color: #78716c;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .ow-close:hover { background: #fff7ed; color: #c81e1e; border-color: #fdba74; }

        .ow-body { padding: 16px 20px 18px; }
        .ow-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-bottom: 14px;
        }
        .ow-stat {
            background: #fcfaf8;
            border: 1px solid #f5eee6;
            border-radius: 14px;
            padding: 10px;
            text-align: center;
        }
        .ow-stat strong {
            display: block;
            font-size: 1.05rem;
            font-weight: 700;
            color: #1c1917;
        }
        .ow-stat span {
            font-size: 0.69rem;
            color: #78716c;
        }

        .ow-info-list {
            display: grid;
            gap: 8px;
        }
        .ow-info-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 9px 12px;
            background: #fcfaf8;
            border: 1px solid #f5eee6;
            border-radius: 12px;
            font-size: 0.78rem;
        }
        .ow-info-row span { color: #78716c; }
        .ow-info-row strong { color: #1c1917; font-weight: 600; text-align: right; }

        .ow-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 20px;
            background: #fcfaf8;
            border-top: 1px solid #f5eee6;
            font-size: 0.74rem;
        }
        .ow-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #047857;
            font-weight: 600;
        }
        .ow-status-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10b981;
        }
        .ow-btn-link {
            color: #c2410c;
            font-weight: 600;
            text-decoration: none;
        }
        .ow-btn-link:hover { text-decoration: underline; }
    </style>
</head>
<body>

    <div class="saas-window">
        <?= $this->include('layout/header') ?>

        <div class="saas-main">
            <div class="saas-content">
                <?= $this->renderSection('content') ?>
            </div>
        </div>
    </div>

    <!-- Modal Profil Owner -->
    <div id="owProfileModal" class="ow-backdrop" hidden onclick="if(event.target===this) tutupModalProfilOwner()">
        <div class="ow-modal" role="dialog" aria-modal="true" aria-labelledby="owProfileTitle">
            <div class="ow-head">
                <div class="ow-user">
                    <div class="ow-avatar">SN</div>
                    <div>
                        <h2 id="owProfileTitle" class="ow-name">Selvia Noveliani</h2>
                        <p class="ow-role">Owner &bull; UMKM Dimsum Dapoyumya</p>
                    </div>
                </div>
                <button type="button" class="ow-close" onclick="tutupModalProfilOwner()" aria-label="Tutup profil">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="ow-body">
                <div class="ow-stats">
                    <div class="ow-stat">
                        <strong>2</strong>
                        <span>Cabang Aktif</span>
                    </div>
                    <div class="ow-stat">
                        <strong>7</strong>
                        <span>Agent AI</span>
                    </div>
                    <div class="ow-stat">
                        <strong><?= esc($totalTabelDb ?? 15) ?></strong>
                        <span>Tabel Data</span>
                    </div>
                </div>

                <div class="ow-info-list">
                    <div class="ow-info-row">
                        <span>Nama Usaha</span>
                        <strong>Dimsum Dapoyumya</strong>
                    </div>
                    <div class="ow-info-row">
                        <span>Cabang Resmi</span>
                        <strong>Stand SP &amp; Stand Batu Aji</strong>
                    </div>
                    <div class="ow-info-row">
                        <span>Periode Data</span>
                        <strong>Agustus – September 2026</strong>
                    </div>
                    <div class="ow-info-row">
                        <span>Hak Akses</span>
                        <strong>Pemilik (Full Access)</strong>
                    </div>
                </div>
            </div>

            <div class="ow-foot">
                <span class="ow-status">
                    <span class="ow-status-dot"></span>
                    Dimsy AI Aktif
                </span>
                <a href="/data-sistem" class="ow-btn-link">Kelola Data Sistem &rarr;</a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        window.dimsyLoading = function (teks = "Dimsy sedang menghitung…") {
            const safe = String(teks).replace(/[&<>"]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));
            return `
                <div class="dy-loader" role="status" aria-live="polite">
                    <div class="dy-loader-stage">
                        <img src="/img/dimsy_mascot.png" alt="Dimsy" class="dy-loader-img">
                        <span class="dy-loader-shadow"></span>
                    </div>
                    <div class="dy-loader-text">${safe}</div>
                </div>
            `;
        };

        window.bukaModalProfilOwner = function () {
            const m = document.getElementById("owProfileModal");
            if (m) {
                m.hidden = false;
                document.body.style.overflow = "hidden";
            }
        };

        window.tutupModalProfilOwner = function () {
            const m = document.getElementById("owProfileModal");
            if (m) {
                m.hidden = true;
                document.body.style.overflow = "";
            }
        };

        document.addEventListener("keydown", (e) => {
            const m = document.getElementById("owProfileModal");
            if (e.key === "Escape" && m && !m.hidden) tutupModalProfilOwner();
        });
    </script>
    <?= $this->renderSection('page_scripts') ?>
</body>
</html>