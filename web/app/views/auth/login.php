<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - <?= htmlspecialchars($_SESSION['app_settings']['app_name_short'] ?? 'BMC Portal'); ?> <?= htmlspecialchars($_SESSION['app_settings']['company_name_short'] ?? 'BMC'); ?></title>
    <!-- Favicon Dynamic dari Pengaturan Sistem -->
    <?php if (!empty($_SESSION['app_settings']['logo_path'])): ?>
        <link rel="icon" href="<?= htmlspecialchars($_SESSION['app_settings']['logo_path']); ?>" type="image/x-icon">
        <link rel="shortcut icon" href="<?= htmlspecialchars($_SESSION['app_settings']['logo_path']); ?>" type="image/x-icon">
    <?php endif; ?>

    <!-- Google Fonts Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <?php if (defined('ENABLE_TURNSTILE') && ENABLE_TURNSTILE): ?>
    <!-- Cloudflare Turnstile -->
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <?php endif; ?>

    <style>
        :root {
            --font-family: 'Inter', system-ui, -apple-system, sans-serif;
            --accent-primary: #2563eb;
            --accent-primary-hover: #1d4ed8;
            --accent-navy: #1e3a8a;
        }

        body {
            font-family: var(--font-family);
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            color: #ffffff;
            background-color: #0b1120;
            background-image:
                linear-gradient(105deg, rgba(11, 17, 32, 0.84) 0%, rgba(15, 23, 42, 0.68) 52%, rgba(11, 17, 32, 0.90) 100%),
                radial-gradient(circle at 14% 72%, rgba(37, 99, 235, 0.34) 0%, rgba(30, 58, 138, 0.22) 32%, transparent 58%),
                linear-gradient(160deg, #1e293b 0%, #1e3a8a 45%, #0f172a 100%);
            background-size: cover;
            background-position: center;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 20px;
            overflow-x: hidden;
        }

        .landscape-silhouette {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            opacity: 0.42;
            z-index: 0;
        }

        .login-stage {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 1040px;
        }

        .brand-lockup {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }

        .brand-logo-img {
            height: 44px;
            width: auto;
        }

        .brand-company {
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            color: #e2e8f0;
            line-height: 1.25;
        }

        .brand-app {
            font-size: 15px;
            font-weight: 800;
            letter-spacing: 0.5px;
            color: #ffffff;
            line-height: 1.25;
        }

        .welcome-title {
            font-size: clamp(32px, 4vw, 48px);
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: -0.02em;
            color: #ffffff;
            margin-bottom: 14px;
            white-space: nowrap;
        }

        .welcome-desc {
            font-size: 14px;
            line-height: 1.65;
            color: #e2e8f0;
            max-width: 440px;
            margin-bottom: 0;
        }

        .login-panel {
            max-width: 400px;
            margin-left: auto;
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 20px 40px rgba(2, 6, 23, 0.35);
        }

        .login-panel-title {
            font-size: 24px;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 20px;
        }

        .login-label {
            font-size: 13px;
            font-weight: 600;
            color: #e2e8f0;
            margin-bottom: 6px;
        }

        .login-input {
            background-color: #ffffff;
            color: #0f172a;
            border: 0;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 14px;
        }

        .login-input::placeholder {
            color: #94a3b8;
        }

        .login-input:focus {
            background-color: #ffffff;
            color: #0f172a;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.38);
        }

        .pw-wrapper {
            position: relative;
        }

        .pw-wrapper .login-input {
            padding-right: 44px;
        }

        .pw-toggle-btn {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: 0;
            color: #64748b;
            padding: 6px 10px;
            cursor: pointer;
            line-height: 1;
        }

        .pw-toggle-btn:hover {
            color: #0f172a;
        }

        .btn-signin {
            background: linear-gradient(135deg, var(--accent-primary) 0%, var(--accent-navy) 100%);
            border-color: var(--accent-primary);
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            padding: 10px 24px;
            height: 44px;
            border-radius: 8px;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35);
            position: relative;
            overflow: hidden;
            transition: width 0.35s cubic-bezier(0.4, 0, 0.2, 1),
                        padding 0.35s cubic-bezier(0.4, 0, 0.2, 1),
                        border-radius 0.35s cubic-bezier(0.4, 0, 0.2, 1),
                        background-color 0.2s ease,
                        transform 0.2s ease;
        }
        .btn-signin.is-morph-loading {
            width: 44px !important;
            padding: 0 !important;
            border-radius: 50% !important;
            color: transparent !important;
            pointer-events: none;
        }
        .btn-signin.is-morph-loading * {
            opacity: 0 !important;
        }
        .btn-signin.is-morph-loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin-top: -10px;
            margin-left: -10px;
            border: 2.5px solid rgba(255, 255, 255, 0.35);
            border-top-color: #ffffff;
            border-radius: 50%;
            animation: loginMorphSpin 0.75s linear infinite;
        }
        @keyframes loginMorphSpin {
            to { transform: rotate(360deg); }
        }

        .btn-signin:hover,
        .btn-signin:focus {
            background: linear-gradient(135deg, var(--accent-primary-hover) 0%, #172554 100%);
            border-color: var(--accent-primary-hover);
            color: #ffffff;
        }

        .home-back-link {
            color: #e2e8f0;
            font-size: 13px;
            font-weight: 500;
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        .home-back-link:hover {
            color: #ffffff;
        }

        .login-footer-copy {
            font-size: 12px;
            color: #cbd5e1;
            border-top: 1px solid rgba(255, 255, 255, 0.12);
            padding-top: 12px;
            margin-top: 16px;
            margin-bottom: 0;
        }

        :focus-visible {
            outline: 2px solid #fdba74;
            outline-offset: 2px;
        }

        @media (max-width: 991.98px) {
            body {
                padding: 20px 16px;
                align-items: center;
            }

            .brand-lockup {
                margin-bottom: 12px;
            }

            .welcome-title {
                font-size: 26px;
                margin-bottom: 8px;
            }

            .welcome-desc {
                font-size: 13px;
                line-height: 1.5;
                max-width: 100%;
            }

            .login-panel {
                max-width: 100%;
                margin-left: 0;
                padding: 22px 20px;
            }

            .login-panel-title {
                font-size: 20px;
                margin-bottom: 16px;
            }

            .btn-signin {
                width: 100%;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>

<body>
    <!-- Siluet lanskap senja -->
    <svg class="landscape-silhouette" viewBox="0 0 1200 600" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0,470 L180,350 L360,420 L580,290 L820,410 L1020,250 L1200,340 L1200,600 L0,600 Z" fill="#0f172a"/>
        <path d="M0,520 L240,410 L460,480 L740,360 L980,450 L1200,380 L1200,600 L0,600 Z" fill="#020617"/>
    </svg>

    <main class="login-stage">
        <div class="row align-items-center g-4 g-lg-5">
            <!-- Kolom Kiri: Logo, Nama Perusahaan, & Sambutan -->
            <div class="col-lg-6">
                <div class="brand-lockup">
                    <?php if (!empty($_SESSION['app_settings']['logo_path'])): ?>
                        <img src="<?= htmlspecialchars($_SESSION['app_settings']['logo_path']); ?>"
                             alt="Logo <?= htmlspecialchars($_SESSION['app_settings']['company_name_short'] ?? 'BMC'); ?>"
                             class="brand-logo-img">
                    <?php else: ?>
                        <div class="d-inline-flex align-items-center justify-content-center rounded bg-white text-primary" style="width: 44px; height: 44px;">
                            <i class="fa-solid fa-shield-halved fs-4"></i>
                        </div>
                    <?php endif; ?>
                    <div>
                        <div class="brand-company"><?= htmlspecialchars($_SESSION['app_settings']['company_name_long'] ?? 'BMC Project'); ?></div>
                        <div class="brand-app"><?= htmlspecialchars($_SESSION['app_settings']['app_name_short'] ?? 'BMC PORTAL'); ?></div>
                    </div>
                </div>

                <h1 class="welcome-title">Selamat Datang</h1>
                <p class="welcome-desc">
                    Sistem Informasi Manajemen K3 terpadu untuk memantau, melaporkan, dan mengelola operasional keselamatan kerja di lingkungan <?= htmlspecialchars($_SESSION['app_settings']['company_name_long'] ?? 'BMC Project'); ?>.
                </p>
            </div>

            <!-- Kolom Kanan: Formulir Masuk -->
            <div class="col-lg-6">
                <div class="login-panel">
                    <h2 class="login-panel-title">Masuk Akun</h2>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show rounded-3 small mb-3" role="alert">
                            <i class="fa-solid fa-circle-exclamation me-2"></i><?= htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['success_message'])): ?>
                        <div class="alert alert-success alert-dismissible fade show rounded-3 small mb-3" role="alert">
                            <i class="fa-solid fa-check-circle me-2"></i><?= htmlspecialchars($_SESSION['success_message']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                        </div>
                        <?php unset($_SESSION['success_message']); ?>
                    <?php endif; ?>

                    <form action="index.php?url=auth/loginProcess" method="POST" id="loginForm">
                        <?= csrf_field(); ?>

                        <div class="mb-3">
                            <label for="nik" class="form-label login-label">Username / NIK</label>
                            <input type="text" class="form-control login-input" id="nik" name="nik" placeholder="Masukkan NIK atau Username" required autocomplete="username">
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label login-label">Kata Sandi</label>
                            <div class="pw-wrapper">
                                <input type="password" class="form-control login-input" id="password" name="password" placeholder="Masukkan Kata Sandi" required autocomplete="current-password">
                                <button type="button" class="pw-toggle-btn" id="togglePassword" aria-label="Tampilkan atau sembunyikan kata sandi">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <?php if (defined('ENABLE_TURNSTILE') && ENABLE_TURNSTILE): ?>
                            <div class="mb-3 d-flex justify-content-center">
                                <div class="cf-turnstile" data-sitekey="<?= TURNSTILE_SITE_KEY; ?>"></div>
                            </div>
                        <?php endif; ?>

                        <div class="pt-1 mb-3">
                            <button type="submit" class="btn btn-signin d-inline-flex justify-content-center align-items-center gap-2" id="loginBtn">
                                <span>Masuk Sekarang</span>
                                <i class="fa-solid fa-arrow-right-to-bracket"></i>
                            </button>
                        </div>

                        <div>
                            <a href="index.php?url=home/index" class="home-back-link d-inline-flex align-items-center gap-2">
                                <i class="fa-solid fa-house"></i>
                                <span>Kembali ke Halaman Utama</span>
                            </a>
                        </div>

                        <p class="login-footer-copy">
                            &copy; <?= date('Y'); ?> <?= htmlspecialchars($_SESSION['app_settings']['company_name_long'] ?? 'BMC Project'); ?> &mdash; <?= htmlspecialchars($_SESSION['app_settings']['app_name_short'] ?? 'BMC Portal'); ?>
                            <br><span style="opacity: 0.8; font-size: 11.5px;">Base project by <strong>Team IT KBU</strong></span>
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <!-- Bootstrap 5 JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const togglePassword = document.querySelector('#togglePassword');
            const password = document.querySelector('#password');

            if (togglePassword && password) {
                togglePassword.addEventListener('click', function() {
                    const isPassword = password.getAttribute('type') === 'password';
                    password.setAttribute('type', isPassword ? 'text' : 'password');
                    this.innerHTML = isPassword ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
                });
            }

            const loginForm = document.getElementById('loginForm');
            if (loginForm) {
                loginForm.addEventListener('submit', function(e) {
                    const btn = document.getElementById('loginBtn');
                    if (btn) {
                        if (btn.classList.contains('is-morph-loading')) {
                            e.preventDefault();
                            return;
                        }
                        btn.style.width = btn.getBoundingClientRect().width + 'px';
                        requestAnimationFrame(() => {
                            btn.classList.add('is-morph-loading');
                        });
                        setTimeout(() => {
                            btn.disabled = true;
                        }, 0);
                    }
                });
            }
        });
    </script>
</body>

</html>
