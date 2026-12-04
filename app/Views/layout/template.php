<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dapoyumya | Dimsy AI</title>

    <!-- Ikon Tab Browser Menggunakan Maskot Dimsy -->
    <link rel="icon" type="image/png" href="/img/dimsy_mascot.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
            background: #ffffff;
            color: #1e293b;
            overflow-x: hidden;
        }

        .saas-window {
            display: flex;
            width: 100%;
            min-height: 100vh;
            background: #ffffff;
        }

        .saas-sidebar {
            width: 250px;
            background: #f8fafc;
            border-right: 1px solid #f1f5f9;
            padding: 18px 12px;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            transition: width 0.28s cubic-bezier(0.4, 0, 0.2, 1);
            overflow-x: hidden;
            white-space: nowrap;
        }

        body.sidebar-collapsed .saas-sidebar {
            width: 68px;
        }

        body.sidebar-collapsed .hide-on-collapse {
            opacity: 0;
            width: 0;
            display: none !important;
        }

        .saas-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
            background:
                radial-gradient(circle at 50% 46%,
                    rgba(255, 204, 51, 0.20) 0%,
                    rgba(246, 115, 28, 0.10) 26%,
                    rgba(185, 28, 28, 0.03) 48%,
                    #ffffff 70%);
        }

        .saas-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 12px 32px 28px 32px;
        }

        @media (max-width: 767.98px) {
            .saas-sidebar {
                position: fixed;
                top: 0;
                left: 0;
                height: 100vh;
                z-index: 1050;
            }
            body.sidebar-collapsed .saas-sidebar {
                transform: translateX(-100%);
            }
        }
    </style>
</head>
<body>

    <div class="saas-window">
        <?= $this->include('layout/sidebar') ?>

        <div class="saas-main">
            <?= $this->include('layout/header') ?>

            <div class="saas-content">
                <?= $this->renderSection('content') ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            document.body.classList.toggle('sidebar-collapsed');
        }
    </script>
    <?= $this->renderSection('page_scripts') ?>
</body>
</html>