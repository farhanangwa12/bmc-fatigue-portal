<?php
$current_url = isset($_GET['url']) ? rtrim($_GET['url'], '/') : 'dashboard/index';
?>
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
    <!-- FontAwesome for Premium Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js for High-end Reports Visualizations -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Style -->
    <link rel="stylesheet" href="views/layouts/style.css?v=<?= filemtime(__DIR__ . '/style.css'); ?>">
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
</head>
<body>
    <div class="app-container">
        <!-- Mobile Topbar (< 992px) -->
        <div class="mobile-topbar">
            <button type="button" class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="appSidebar">
                <i class="fa-solid fa-bars"></i>
            </button>
            <div class="mobile-topbar-brand">
                <?php if (!empty($_SESSION['app_settings']['logo_path'])): ?>
                    <img src="<?= htmlspecialchars($_SESSION['app_settings']['logo_path']); ?>" alt="Logo <?= htmlspecialchars($_SESSION['app_settings']['company_name_short'] ?? 'BMC'); ?>" style="max-height: 26px; width: auto;">
                <?php else: ?>
                    <i class="fa-solid fa-shield-halved"></i>
                <?php endif; ?>
                <span><?= htmlspecialchars($_SESSION['app_settings']['app_name_short'] ?? 'BMC PORTAL'); ?></span>
            </div>
        </div>
        <div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>

        <!-- Sidebar Navigation -->
        <aside class="app-sidebar" id="appSidebar">
            <div class="sidebar-brand">
                <?php if (!empty($_SESSION['app_settings']['logo_path'])): ?>
                    <img src="<?= htmlspecialchars($_SESSION['app_settings']['logo_path']); ?>" alt="Logo <?= htmlspecialchars($_SESSION['app_settings']['company_name_short'] ?? 'BMC'); ?>" style="max-height: 28px; width: auto;">
                <?php else: ?>
                    <i class="fa-solid fa-shield-halved"></i>
                <?php endif; ?>
                <span><?= htmlspecialchars($_SESSION['app_settings']['app_name_short'] ?? 'BMC PORTAL'); ?></span>
                <button type="button" class="mobile-sidebar-close" id="mobileSidebarClose" aria-label="Tutup menu navigasi">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <?php if (isset($_SESSION['user_id'])): ?>
            <a href="index.php?url=profile/index" class="sidebar-user text-decoration-none d-block" title="Buka Profil &amp; Ubah Password">
                <span class="sidebar-user-name"><?= htmlspecialchars($_SESSION['nama_lengkap']); ?></span>
                <span class="sidebar-user-role"><?= htmlspecialchars(str_replace('_', ' ', $_SESSION['role'])); ?></span>
                <span class="sidebar-user-nik">NIK: <?= htmlspecialchars($_SESSION['nik']); ?></span>
            </a>
            <?php endif; ?>

            <?php
            $userPerms = [];
            if (isset($_SESSION['role'])) {
                if ($_SESSION['role'] === 'super_admin') {
                    $userPerms = ['dashboard', 'hazard', 'near_miss', 'incident', 'documents', 'customform', 'exambank', 'member', 'user', 'master_data', 'setting', 'workhours', 'sleeptime'];
                } else {
                    require_once __DIR__ . '/../../models/Role.php';
                    $roleModelObj = new Role();
                    $rData = $roleModelObj->getRoleByKey($_SESSION['role']);
                    if ($rData && !empty($rData['permissions'])) {
                        $userPerms = json_decode($rData['permissions'], true) ?? [];
                    } else {
                        if ($_SESSION['role'] === 'admin') {
                            $userPerms = ['dashboard', 'hazard', 'near_miss', 'incident', 'documents', 'customform', 'exambank', 'member', 'mine_permit', 'user', 'master_data', 'setting', 'workhours', 'sleeptime'];
                        } elseif ($_SESSION['role'] === 'safety_officer') {
                            $userPerms = ['dashboard', 'hazard', 'near_miss', 'incident', 'documents', 'customform', 'exambank', 'mine_permit', 'workhours', 'sleeptime'];
                        } else {
                            $userPerms = ['dashboard', 'hazard', 'near_miss', 'incident', 'documents'];
                        }
                    }
                }
            }
            $canAccess = function($permKey) use ($userPerms) {
                if (isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin') return true;
                if (in_array('all', $userPerms)) return true;
                if (in_array($permKey, $userPerms)) return true;
                if (in_array($permKey . '_view', $userPerms)) return true;
                return false;
            };
            $canEdit = function($permKey) use ($userPerms) {
                if (isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin') return true;
                if (in_array('all', $userPerms)) return true;
                if (in_array($permKey . '_edit', $userPerms)) return true;
                return false;
            };
            $canDelete = function($permKey) use ($userPerms) {
                if (isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin') return true;
                if (in_array('all', $userPerms)) return true;
                if (in_array($permKey . '_delete', $userPerms)) return true;
                return false;
            };
            ?>

            <nav class="sidebar-nav">
                <div class="sidebar-section-label">Operasional K3</div>
                

                <?php if ($canAccess('workhours')): 
                    require_once __DIR__ . '/../../models/MasterData.php';
                    $masterDataObj = new MasterData();
                    $sidebarCompanies = $masterDataObj->getCompanies('', true);
                    $isWorkhoursActive = (strpos($current_url, 'workhours') === 0);
                    $selectedCompanyId = isset($_GET['company_id']) ? intval($_GET['company_id']) : 0;
                ?>
                <div class="sidebar-dropdown-group">
                    <a href="index.php?url=workhours/index" class="nav-item <?= $isWorkhoursActive ? 'active' : ''; ?> d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fa-solid fa-business-time"></i>
                            <span>Jam Kerja (Man-Hours)</span>
                        </div>
                        <i class="fa-solid fa-chevron-down fs-8 opacity-75 ms-auto" style="font-size: 10px !important;"></i>
                    </a>
                    <div class="sidebar-submenu <?= $isWorkhoursActive ? 'show' : ''; ?>">
                        <a href="index.php?url=workhours/index" class="submenu-item <?= ($isWorkhoursActive && $selectedCompanyId === 0) ? 'active' : ''; ?>">
                            <i class="fa-solid fa-chart-pie"></i>
                            <span>Semua Perusahaan</span>
                        </a>
                        <?php foreach ($sidebarCompanies as $sc): ?>
                            <a href="index.php?url=workhours/index&company_id=<?= $sc['id']; ?>" class="submenu-item <?= ($isWorkhoursActive && $selectedCompanyId === (int)$sc['id']) ? 'active' : ''; ?>">
                                <i class="fa-solid fa-building me-1"></i>
                                <span><?= htmlspecialchars($sc['nama_perusahaan']); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($canAccess('sleeptime')): ?>
                <a href="index.php?url=sleeptime/index" class="nav-item <?= (strpos($current_url, 'sleeptime') === 0) ? 'active' : ''; ?>">
                    <i class="fa-solid fa-bed"></i>
                    <span>Jam Tidur Driver</span>
                </a>
                <?php endif; ?>

                

                

                

                <?php if ($canAccess('documents') || $canAccess('customform') || $canAccess('exambank')): ?>
                <div class="sidebar-section-label">Dokumen &amp; Formulir</div>
                <?php endif; ?>

                <?php if ($canAccess('documents')): ?>
                <a href="index.php?url=document/index" class="nav-item <?= (strpos($current_url, 'document') === 0) ? 'active' : ''; ?>">
                    <i class="fa-solid fa-file-shield"></i>
                    <span>Safety Documents</span>
                </a>
                <?php endif; ?>

                

                

                <?php if ($canAccess('member') || $canAccess('mine_permit') || $canAccess('user') || $canAccess('master_data') || (isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin')): ?>
                <div class="sidebar-section-label">Administrasi</div>
                <?php endif; ?>

                <?php if ($canAccess('member')): ?>
                <a href="index.php?url=member/index" class="nav-item <?= (strpos($current_url, 'member') === 0) ? 'active' : ''; ?>">
                    <i class="fa-solid fa-id-card-clip"></i>
                    <span>Member Management</span>
                </a>
                <?php endif; ?>

                <?php if ($canAccess('mine_permit')): ?>
                <a href="index.php?url=minepermit/index" class="nav-item <?= (strpos($current_url, 'minepermit') === 0) ? 'active' : ''; ?>">
                    <i class="fa-solid fa-id-card"></i>
                    <span>Mine Permit</span>
                </a>
                <?php endif; ?>

                <?php if ($canAccess('user')): ?>
                <a href="index.php?url=user/index" class="nav-item <?= (strpos($current_url, 'user') === 0) ? 'active' : ''; ?>">
                    <i class="fa-solid fa-users-gear"></i>
                    <span>User Management</span>
                </a>
                <?php endif; ?>

                <?php if ($canAccess('master_data')): ?>
                <a href="index.php?url=setting/masterData" class="nav-item <?= (strpos($current_url, 'setting/masterData') === 0) ? 'active' : ''; ?>">
                    <i class="fa-solid fa-database"></i>
                    <span>Master Data</span>
                </a>
                <?php endif; ?>

                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin'): ?>
                <a href="index.php?url=setting/index" class="nav-item <?= (strpos($current_url, 'setting') === 0 && strpos($current_url, 'setting/masterData') === false) ? 'active' : ''; ?>">
                    <i class="fa-solid fa-gear"></i>
                    <span>Settings</span>
                </a>
                <?php endif; ?>

                <div class="sidebar-section-label">Akun Saya</div>
                <a href="index.php?url=profile/index" class="nav-item <?= (strpos($current_url, 'profile') === 0) ? 'active' : ''; ?>">
                    <i class="fa-solid fa-user-circle"></i>
                    <span>Profil Saya</span>
                </a>
            </nav>

            <div class="sidebar-logout">
                <a href="index.php?url=auth/logout" class="logout-btn">
                    <i class="fa-solid fa-power-off"></i>
                    <span>Keluar</span>
                </a>
            </div>
        </aside>

        <!-- Sidebar Scroll & Mobile Drawer Handler -->
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const sidebar = document.getElementById('appSidebar') || document.querySelector('.app-sidebar');
                if (sidebar) {
                    const scrollPos = sessionStorage.getItem('sidebarScroll');
                    if (scrollPos !== null) {
                        sidebar.scrollTop = parseInt(scrollPos, 10);
                    }
                    sidebar.addEventListener('scroll', () => {
                        sessionStorage.setItem('sidebarScroll', sidebar.scrollTop);
                    });
                }

                const toggleBtn = document.getElementById('mobileMenuToggle');
                const closeBtn = document.getElementById('mobileSidebarClose');
                const backdrop = document.getElementById('sidebarBackdrop');

                function openSidebar() {
                    if (!sidebar) return;
                    sidebar.classList.add('sidebar-open');
                    if (backdrop) backdrop.classList.add('active');
                    if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
                    document.body.style.overflow = 'hidden';
                }

                function closeSidebar(restoreFocus = false) {
                    if (!sidebar) return;
                    sidebar.classList.remove('sidebar-open');
                    if (backdrop) backdrop.classList.remove('active');
                    if (toggleBtn) {
                        toggleBtn.setAttribute('aria-expanded', 'false');
                        if (restoreFocus) toggleBtn.focus();
                    }
                    document.body.style.overflow = '';
                }

                if (toggleBtn) {
                    toggleBtn.addEventListener('click', () => {
                        if (sidebar && sidebar.classList.contains('sidebar-open')) {
                            closeSidebar(true);
                        } else {
                            openSidebar();
                        }
                    });
                }
                if (closeBtn) {
                    closeBtn.addEventListener('click', () => closeSidebar(true));
                }
                if (backdrop) {
                    backdrop.addEventListener('click', () => closeSidebar(true));
                }
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape' && sidebar && sidebar.classList.contains('sidebar-open')) {
                        closeSidebar(true);
                    }
                });
            });
        </script>

        <!-- Main Content Wrapper -->
        <main class="app-content">
