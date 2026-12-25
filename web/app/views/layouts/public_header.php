<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($_SESSION['app_settings']['app_name_short'] ?? 'OHS Portal'); ?> - <?= htmlspecialchars($_SESSION['app_settings']['company_name_short'] ?? 'BMC'); ?></title>
    <!-- Favicon Dynamic dari Pengaturan Sistem -->
    <?php if (!empty($_SESSION['app_settings']['logo_path'])): ?>
        <link rel="icon" href="<?= htmlspecialchars($_SESSION['app_settings']['logo_path']); ?>" type="image/x-icon">
        <link rel="shortcut icon" href="<?= htmlspecialchars($_SESSION['app_settings']['logo_path']); ?>" type="image/x-icon">
    <?php endif; ?>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Style -->
    <link rel="stylesheet" href="views/layouts/style.css?v=<?= filemtime(__DIR__ . '/style.css'); ?>">
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
    <?php if (defined('ENABLE_TURNSTILE') && ENABLE_TURNSTILE): ?>
    <!-- Cloudflare Turnstile -->
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <?php endif; ?>
    <style>
        /* Public layout: no sidebar, full-width top bar */
        .public-app {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .public-topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 32px;
            background: var(--sidebar-bg);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .public-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .public-brand i {
            font-size: 24px;
            color: var(--primary);
        }

        .public-brand-info {
            display: flex;
            flex-direction: column;
            line-height: 1.25;
        }

        .public-brand-company {
            font-size: 11px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.7);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .public-brand-text {
            font-weight: 800;
            font-size: 16px;
            letter-spacing: 0.5px;
            color: #ffffff;
        }

        .public-nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .public-back-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 16px;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #e2e8f0;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.25s ease;
        }

        .public-back-btn:hover {
            background: rgba(255,255,255,0.15);
            border-color: rgba(255,255,255,0.3);
            color: #ffffff;
        }

        .public-login-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 18px;
            background: linear-gradient(135deg, #1e3a8a, #2563eb);
            color: #ffffff;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.25s ease;
            box-shadow: 0 3px 12px rgba(37, 99, 235, 0.35);
        }

        .public-login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 18px rgba(37, 99, 235, 0.5);
            color: #ffffff;
        }

        /* Main content wrapper */
        .public-content {
            flex: 1;
            padding: 36px 32px;
            max-width: 1100px;
            width: 100%;
            margin: 0 auto;
        }

        @media (max-width: 768px) {
            .public-topbar {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
                padding: 12px 16px;
            }
            .public-nav-actions {
                flex-wrap: wrap;
                gap: 6px;
                width: 100%;
            }
            .public-back-btn,
            .public-login-btn {
                flex: 1 1 auto;
                justify-content: center;
                padding: 7px 10px;
                font-size: 12px;
                white-space: nowrap;
            }
            .public-content { padding: 24px 16px; }
        }
    </style>
</head>
<body>
<div class="public-app">
    <header class="public-topbar">
        <a href="index.php?url=home/index" class="public-brand">
            <?php if (!empty($_SESSION['app_settings']['logo_path'])): ?>
                <img src="<?= htmlspecialchars($_SESSION['app_settings']['logo_path']); ?>" alt="Logo <?= htmlspecialchars($_SESSION['app_settings']['company_name_short'] ?? 'BMC'); ?>" style="max-height: 36px; width: auto;">
            <?php else: ?>
                <i class="fa-solid fa-shield-halved"></i>
            <?php endif; ?>
            <div class="public-brand-info">
                <span class="public-brand-company"><?= htmlspecialchars($_SESSION['app_settings']['company_name_long'] ?? 'BMC Project'); ?></span>
                <span class="public-brand-text"><?= htmlspecialchars($_SESSION['app_settings']['app_name_short'] ?? 'BMC PORTAL'); ?></span>
            </div>
        </a>
        <div class="public-nav-actions">
            <a href="index.php?url=customform/publicList" class="public-back-btn">
                <i class="fa-brands fa-wpforms me-1"></i> Form Digital K3
            </a>
            <a href="index.php?url=exambank/publicList" class="public-back-btn">
                <i class="fa-solid fa-graduation-cap me-1"></i> Ujian K3
            </a>
            <a href="index.php?url=home/documents" class="public-back-btn">
                <i class="fa-solid fa-folder-open me-1"></i> Dokumen K3
            </a>
            <a href="index.php?url=home/index" class="public-back-btn">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali
            </a>
            <a href="index.php?url=auth/login" class="public-login-btn">
                <i class="fa-solid fa-right-to-bracket me-1"></i> Login
            </a>
        </div>
    </header>
    <main class="public-content">
