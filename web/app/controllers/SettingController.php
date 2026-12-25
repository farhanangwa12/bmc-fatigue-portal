<?php
class SettingController {
    private $settingModel;
    private $masterDataModel;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['user_id'])) {
            header("Location: index.php?url=auth/login");
            exit;
        }
        $this->settingModel    = new Setting();
        $this->masterDataModel = new MasterData();
    }

    public function index() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
            header("Location: index.php?url=dashboard/index");
            exit;
        }
        $settings = $this->settingModel->get();
        $cur_tab  = $_GET['tab'] ?? 'app';

        $message = $_SESSION['setting_success'] ?? '';
        $error   = $_SESSION['setting_error']   ?? '';
        unset($_SESSION['setting_success'], $_SESSION['setting_error']);

        require_once __DIR__ . '/../views/setting/index.php';
    }

    public function masterData() {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
            header("Location: index.php?url=dashboard/index");
            exit;
        }
        
        $cur_tab = $_GET['tab'] ?? 'perusahaan';
        if (!in_array($cur_tab, ['perusahaan', 'departemen', 'sub_departemen', 'jabatan', 'device_fatigue'])) {
            $cur_tab = 'perusahaan';
        }
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';

        $companies          = $this->masterDataModel->getCompanies($cur_tab === 'perusahaan' ? $search : '');
        $departments        = $this->masterDataModel->getDepartments($cur_tab === 'departemen' ? $search : '');
        $sub_departments    = $this->masterDataModel->getSubDepartments($cur_tab === 'sub_departemen' ? $search : '');
        $active_departments = $this->masterDataModel->getDepartments('', true);
        $positions          = $this->masterDataModel->getPositions($cur_tab === 'jabatan' ? $search : '');
        $fatigue_devices    = $this->masterDataModel->getFatigueDevices($cur_tab === 'device_fatigue' ? $search : '');

        $message = $_SESSION['setting_success'] ?? '';
        $error   = $_SESSION['setting_error']   ?? '';
        unset($_SESSION['setting_success'], $_SESSION['setting_error']);

        require_once __DIR__ . '/../views/setting/master_data.php';
    }

    public function save() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?url=setting/index");
            exit;
        }

        $form_type = $_POST['form_type'] ?? 'app';

        // Form pengaturan aplikasi
        if ($form_type === 'app') {
            if ($_SESSION['role'] !== 'super_admin') {
                $_SESSION['setting_error'] = 'Hanya Super Admin yang dapat mengubah Pengaturan Aplikasi.';
                header("Location: index.php?url=setting/index&tab=app");
                exit;
            }

            $app_name_short     = trim($_POST['app_name_short']     ?? '');
            $app_name_long      = trim($_POST['app_name_long']      ?? '');
            $company_name_short = trim($_POST['company_name_short'] ?? '');
            $company_name_long  = trim($_POST['company_name_long']  ?? '');

            if (empty($app_name_short) || empty($app_name_long) || empty($company_name_short) || empty($company_name_long)) {
                $_SESSION['setting_error'] = 'Semua field Nama (Singkat & Panjang) wajib diisi.';
                header("Location: index.php?url=setting/index&tab=app");
                exit;
            }

            // Handle logo upload
            $logo_path = null;
            $current_settings = $this->settingModel->get();

            if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $allowed_types = ['image/png', 'image/jpeg', 'image/jpg', 'image/svg+xml', 'image/webp'];
                $max_size = 2 * 1024 * 1024;

                if (!in_array($_FILES['logo']['type'], $allowed_types)) {
                    $_SESSION['setting_error'] = 'Format logo tidak didukung. Gunakan PNG, JPG, SVG, atau WebP.';
                    header("Location: index.php?url=setting/index&tab=app");
                    exit;
                }
                if ($_FILES['logo']['size'] > $max_size) {
                    $_SESSION['setting_error'] = 'Ukuran logo maksimal 2MB.';
                    header("Location: index.php?url=setting/index&tab=app");
                    exit;
                }

                $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['png', 'jpeg', 'jpg', 'svg', 'webp'];
                if (!in_array($ext, $allowed_extensions)) {
                    $_SESSION['setting_error'] = 'Ekstensi file logo tidak diizinkan. Gunakan PNG, JPG, SVG, atau WebP.';
                    header("Location: index.php?url=setting/index&tab=app");
                    exit;
                }

                $filename = 'company_logo_' . uniqid() . '.' . $ext;
                $upload_dir  = __DIR__ . '/../uploads/';
                $upload_path = $upload_dir . $filename;

                if (!is_dir($upload_dir)) { mkdir($upload_dir, 0755, true); }

                if (move_uploaded_file($_FILES['logo']['tmp_name'], $upload_path)) {
                    if (!empty($current_settings['logo_path'])) {
                        $old = __DIR__ . '/../' . $current_settings['logo_path'];
                        if (file_exists($old)) unlink($old);
                    }
                    $logo_path = 'uploads/' . $filename;
                } else {
                    $_SESSION['setting_error'] = 'Gagal mengupload logo. Silakan coba lagi.';
                    header("Location: index.php?url=setting/index&tab=app");
                    exit;
                }
            }

            // Handle logo removal
            if (isset($_POST['remove_logo']) && $_POST['remove_logo'] === '1') {
                if (!empty($current_settings['logo_path'])) {
                    $old = __DIR__ . '/../' . $current_settings['logo_path'];
                    if (file_exists($old)) unlink($old);
                }
                $logo_path = '';
            }

            if ($this->settingModel->update($app_name_short, $app_name_long, $company_name_short, $company_name_long, $logo_path)) {
                Setting::load();
                $_SESSION['setting_success'] = 'Pengaturan aplikasi berhasil disimpan.';
            } else {
                $_SESSION['setting_error'] = 'Gagal menyimpan pengaturan aplikasi.';
            }

            header("Location: index.php?url=setting/index&tab=app");
            exit;
        }

        // Form pengaturan penyimpanan
        if ($form_type === 'storage') {
            if ($_SESSION['role'] !== 'super_admin') {
                $_SESSION['setting_error'] = 'Hanya Super Admin yang dapat mengubah Pengaturan Penyimpanan.';
                header("Location: index.php?url=setting/index&tab=storage");
                exit;
            }

            $valid_providers  = ['local', 'onedrive_biz', 'sharepoint', 'onedrive_personal', 'google_drive'];
            $storage_provider = trim($_POST['storage_provider'] ?? 'local');
            if (!in_array($storage_provider, $valid_providers)) $storage_provider = 'local';

            $storage_config_arr = [];
            if ($storage_provider === 'onedrive_biz' || $storage_provider === 'onedrive_personal') {
                $storage_config_arr['client_id']     = trim($_POST['od_client_id']     ?? '');
                $storage_config_arr['client_secret'] = trim($_POST['od_client_secret'] ?? '');
                $storage_config_arr['tenant_id']     = trim($_POST['od_tenant_id']     ?? '');
                $storage_config_arr['folder_path']   = trim($_POST['od_folder_path']   ?? '');
            } elseif ($storage_provider === 'sharepoint') {
                $storage_config_arr['site_url']      = trim($_POST['sp_site_url']      ?? '');
                $storage_config_arr['client_id']     = trim($_POST['sp_client_id']     ?? '');
                $storage_config_arr['client_secret'] = trim($_POST['sp_client_secret'] ?? '');
                $storage_config_arr['tenant_id']     = trim($_POST['sp_tenant_id']     ?? '');
                $storage_config_arr['library']       = trim($_POST['sp_library']        ?? '');
            } elseif ($storage_provider === 'google_drive') {
                $storage_config_arr['service_account_json'] = trim($_POST['gd_service_json'] ?? '');
                $storage_config_arr['folder_id']            = trim($_POST['gd_folder_id']    ?? '');
            }
            $storage_config_json = json_encode($storage_config_arr);

            $current = $this->settingModel->get();
            if ($this->settingModel->update(
                $current['app_name_short'],
                $current['app_name_long'],
                $current['company_name_short'],
                $current['company_name_long'],
                null,
                $storage_provider,
                $storage_config_json
            )) {
                Setting::load();
                
                if ($storage_provider === 'sharepoint') {
                    require_once __DIR__ . '/../services/StorageService.php';
                    $storageService = new StorageService();
                    $initResult = $storageService->createSharePointInitFolder();
                    if ($initResult['success']) {
                        $libName = htmlspecialchars($initResult['drive_name'] ?? ($storage_config_arr['library'] ?? 'Portal OHS'));
                        $_SESSION['setting_success'] = 'Konfigurasi SharePoint berhasil disimpan & TERHUBUNG! Folder "' . $libName . '" berhasil dibuat pada Document Library "' . $libName . '".';
                    } else {
                        $_SESSION['setting_error'] = 'Konfigurasi tersimpan, TETAPI TES KONEKSI SHAREPOINT GAGAL: ' . htmlspecialchars($initResult['error']);
                    }
                } else {
                    $_SESSION['setting_success'] = 'Konfigurasi penyimpanan berhasil disimpan.';
                }
            } else {
                $_SESSION['setting_error'] = 'Gagal menyimpan konfigurasi penyimpanan.';
            }

            header("Location: index.php?url=setting/index&tab=storage");
            exit;
        } elseif ($form_type === 'smtp') {
            if ($_SESSION['role'] !== 'super_admin') {
                $_SESSION['setting_error'] = 'Hanya Super Admin yang dapat mengubah Pengaturan Email SMTP.';
                header("Location: index.php?url=setting/index&tab=email");
                exit;
            }

            $current = $this->settingModel->get();
            $existingSmtp = !empty($current['smtp_config']) ? (json_decode($current['smtp_config'], true) ?: []) : [];

            $passwordInput = (string)($_POST['smtp_password'] ?? '');
            $finalPassword = ($passwordInput !== '') ? $passwordInput : ($existingSmtp['password'] ?? '');

            $validProviders = ['microsoft365', 'outlook', 'google', 'yahoo', 'custom'];
            $smtpProvider = in_array($_POST['smtp_provider'] ?? 'custom', $validProviders, true) ? $_POST['smtp_provider'] : 'custom';

            $smtpConfig = [
                'enabled'    => isset($_POST['smtp_enabled']) ? 1 : 0,
                'provider'   => $smtpProvider,
                'host'       => trim($_POST['smtp_host'] ?? ''),
                'port'       => max(1, (int)($_POST['smtp_port'] ?? 587)),
                'encryption' => in_array($_POST['smtp_encryption'] ?? 'tls', ['tls', 'ssl', 'none'], true) ? $_POST['smtp_encryption'] : 'tls',
                'username'   => trim($_POST['smtp_username'] ?? ''),
                'password'   => $finalPassword,
                'from_email' => trim($_POST['smtp_from_email'] ?? ''),
                'from_name'  => trim($_POST['smtp_from_name'] ?? 'OHS Portal'),
                'cc_ohs'     => trim($_POST['smtp_cc_ohs'] ?? ''),
            ];

            if ($this->settingModel->updateSmtp(json_encode($smtpConfig))) {
                Setting::load();
                $_SESSION['setting_success'] = 'Pengaturan Email SMTP berhasil disimpan.';
            } else {
                $_SESSION['setting_error'] = 'Gagal menyimpan pengaturan Email SMTP.';
            }

            header("Location: index.php?url=setting/index&tab=email");
            exit;
        }

        header("Location: index.php?url=setting/index");
        exit;
    }

    public function testStorageConnection() {
        header('Content-Type: application/json');

        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
            echo json_encode(['success' => false, 'error' => 'Akses ditolak. Hanya Super Admin yang dapat menguji koneksi penyimpanan.']);
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => 'Metode request tidak valid.']);
            exit;
        }

        $valid_providers  = ['local', 'onedrive_biz', 'sharepoint', 'onedrive_personal', 'google_drive'];
        $storage_provider = trim($_POST['storage_provider'] ?? 'local');
        if (!in_array($storage_provider, $valid_providers)) {
            $storage_provider = 'local';
        }

        $storage_config_arr = [];
        if ($storage_provider === 'onedrive_biz' || $storage_provider === 'onedrive_personal') {
            $storage_config_arr['client_id']     = trim($_POST['od_client_id']     ?? '');
            $storage_config_arr['client_secret'] = trim($_POST['od_client_secret'] ?? '');
            $storage_config_arr['tenant_id']     = trim($_POST['od_tenant_id']     ?? '');
            $storage_config_arr['folder_path']   = trim($_POST['od_folder_path']   ?? '');
        } elseif ($storage_provider === 'sharepoint') {
            $storage_config_arr['site_url']      = trim($_POST['sp_site_url']      ?? '');
            $storage_config_arr['client_id']     = trim($_POST['sp_client_id']     ?? '');
            $storage_config_arr['client_secret'] = trim($_POST['sp_client_secret'] ?? '');
            $storage_config_arr['tenant_id']     = trim($_POST['sp_tenant_id']     ?? '');
            $storage_config_arr['library']       = trim($_POST['sp_library']        ?? '');
        } elseif ($storage_provider === 'google_drive') {
            $storage_config_arr['service_account_json'] = trim($_POST['gd_service_json'] ?? '');
            $storage_config_arr['folder_id']            = trim($_POST['gd_folder_id']    ?? '');
        }

        require_once __DIR__ . '/../services/StorageService.php';
        $storageService = new StorageService();
        $result = $storageService->testConnectionWithConfig($storage_provider, $storage_config_arr);

        echo json_encode($result);
        exit;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // MASTER DATA HANDLERS
    // ─────────────────────────────────────────────────────────────────────────
    public function syncFromMembers() {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
            header("Location: index.php?url=dashboard/index");
            exit;
        }

        if ($this->masterDataModel->seedFromMembers()) {
            $_SESSION['setting_success'] = 'Data Perusahaan, Departemen, dan Jabatan berhasil disinkronisasi dari data Member.';
        } else {
            $_SESSION['setting_error'] = 'Gagal melakukan sinkronisasi data master dari Member.';
        }
        $tab = $_GET['tab'] ?? 'perusahaan';
        header("Location: index.php?url=setting/masterData&tab=" . urlencode($tab));
        exit;
    }

    public function createCompany() {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
            header("Location: index.php?url=dashboard/index");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nama = trim($_POST['nama_perusahaan'] ?? '');
            $kode = trim($_POST['kode'] ?? '');

            if (empty($nama)) {
                $_SESSION['setting_error'] = 'Nama Perusahaan wajib diisi.';
            } else {
                if ($this->masterDataModel->createCompany($nama, $kode)) {
                    $_SESSION['setting_success'] = 'Perusahaan baru berhasil ditambahkan.';
                } else {
                    $_SESSION['setting_error'] = 'Gagal menambahkan Perusahaan baru.';
                }
            }
        }
        header("Location: index.php?url=setting/masterData&tab=perusahaan");
        exit;
    }

    public function editCompany($id = null) {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
            header("Location: index.php?url=dashboard/index");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
            $nama   = trim($_POST['nama_perusahaan'] ?? '');
            $kode   = trim($_POST['kode'] ?? '');
            $status = trim($_POST['status'] ?? 'aktif');

            if (empty($nama)) {
                $_SESSION['setting_error'] = 'Nama Perusahaan wajib diisi.';
            } else {
                if ($this->masterDataModel->updateCompany($id, $nama, $kode, $status)) {
                    $_SESSION['setting_success'] = 'Data Perusahaan berhasil diperbarui.';
                } else {
                    $_SESSION['setting_error'] = 'Gagal memperbarui data Perusahaan.';
                }
            }
        }
        header("Location: index.php?url=setting/masterData&tab=perusahaan");
        exit;
    }

    public function toggleCompany($id = null) {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?url=dashboard/index");
            exit;
        }

        if ($id && $this->masterDataModel->toggleCompanyStatus($id)) {
            $_SESSION['setting_success'] = 'Status Perusahaan berhasil diubah.';
        } else {
            $_SESSION['setting_error'] = 'Gagal mengubah status Perusahaan.';
        }
        header("Location: index.php?url=setting/masterData&tab=perusahaan");
        exit;
    }

    public function deleteCompany($id = null) {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?url=dashboard/index");
            exit;
        }

        if ($id && $this->masterDataModel->deleteCompany($id)) {
            $_SESSION['setting_success'] = 'Perusahaan berhasil dihapus.';
        } else {
            $_SESSION['setting_error'] = 'Gagal menghapus Perusahaan.';
        }
        header("Location: index.php?url=setting/masterData&tab=perusahaan");
        exit;
    }

    public function createDepartment() {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
            header("Location: index.php?url=dashboard/index");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nama     = trim($_POST['nama_departemen'] ?? '');
            $kode     = trim($_POST['kode'] ?? '');
            $emailPic = trim($_POST['email_pic'] ?? '');

            if (empty($nama)) {
                $_SESSION['setting_error'] = 'Nama Departemen wajib diisi.';
            } else {
                if ($this->masterDataModel->createDepartment($nama, $kode, $emailPic)) {
                    $_SESSION['setting_success'] = 'Departemen baru berhasil ditambahkan.';
                } else {
                    $_SESSION['setting_error'] = 'Gagal menambahkan Departemen baru.';
                }
            }
        }
        header("Location: index.php?url=setting/masterData&tab=departemen");
        exit;
    }

    public function editDepartment($id = null) {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
            header("Location: index.php?url=dashboard/index");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
            $nama     = trim($_POST['nama_departemen'] ?? '');
            $kode     = trim($_POST['kode'] ?? '');
            $emailPic = trim($_POST['email_pic'] ?? '');
            $status   = trim($_POST['status'] ?? 'aktif');

            if (empty($nama)) {
                $_SESSION['setting_error'] = 'Nama Departemen wajib diisi.';
            } else {
                if ($this->masterDataModel->updateDepartment($id, $nama, $kode, $status, $emailPic)) {
                    $_SESSION['setting_success'] = 'Data Departemen berhasil diperbarui.';
                } else {
                    $_SESSION['setting_error'] = 'Gagal memperbarui data Departemen.';
                }
            }
        }
        header("Location: index.php?url=setting/masterData&tab=departemen");
        exit;
    }

    public function toggleDepartment($id = null) {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?url=dashboard/index");
            exit;
        }

        if ($id && $this->masterDataModel->toggleDepartmentStatus($id)) {
            $_SESSION['setting_success'] = 'Status Departemen berhasil diubah.';
        } else {
            $_SESSION['setting_error'] = 'Gagal mengubah status Departemen.';
        }
        header("Location: index.php?url=setting/masterData&tab=departemen");
        exit;
    }

    public function deleteDepartment($id = null) {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?url=dashboard/index");
            exit;
        }

        if ($id && $this->masterDataModel->deleteDepartment($id)) {
            $_SESSION['setting_success'] = 'Departemen berhasil dihapus.';
        } else {
            $_SESSION['setting_error'] = 'Gagal menghapus Departemen.';
        }
        header("Location: index.php?url=setting/masterData&tab=departemen");
        exit;
    }

    public function createSubDepartment() {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
            header("Location: index.php?url=dashboard/index");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nama   = trim($_POST['nama_sub_departemen'] ?? '');
            $deptId = intval($_POST['department_id'] ?? 0);
            $kode   = trim($_POST['kode'] ?? '');

            if (empty($nama)) {
                $_SESSION['setting_error'] = 'Nama Sub Departemen wajib diisi.';
            } else {
                if ($this->masterDataModel->createSubDepartment($nama, $deptId, $kode)) {
                    $_SESSION['setting_success'] = 'Sub Departemen baru berhasil ditambahkan.';
                } else {
                    $_SESSION['setting_error'] = 'Gagal menambahkan Sub Departemen baru.';
                }
            }
        }
        header("Location: index.php?url=setting/masterData&tab=sub_departemen");
        exit;
    }

    public function editSubDepartment($id = null) {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
            header("Location: index.php?url=dashboard/index");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
            $nama   = trim($_POST['nama_sub_departemen'] ?? '');
            $deptId = intval($_POST['department_id'] ?? 0);
            $kode   = trim($_POST['kode'] ?? '');
            $status = trim($_POST['status'] ?? 'aktif');

            if (empty($nama)) {
                $_SESSION['setting_error'] = 'Nama Sub Departemen wajib diisi.';
            } else {
                if ($this->masterDataModel->updateSubDepartment($id, $nama, $deptId, $kode, $status)) {
                    $_SESSION['setting_success'] = 'Data Sub Departemen berhasil diperbarui.';
                } else {
                    $_SESSION['setting_error'] = 'Gagal memperbarui data Sub Departemen.';
                }
            }
        }
        header("Location: index.php?url=setting/masterData&tab=sub_departemen");
        exit;
    }

    public function toggleSubDepartment($id = null) {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?url=dashboard/index");
            exit;
        }

        if ($id && $this->masterDataModel->toggleSubDepartmentStatus($id)) {
            $_SESSION['setting_success'] = 'Status Sub Departemen berhasil diubah.';
        } else {
            $_SESSION['setting_error'] = 'Gagal mengubah status Sub Departemen.';
        }
        header("Location: index.php?url=setting/masterData&tab=sub_departemen");
        exit;
    }

    public function deleteSubDepartment($id = null) {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?url=dashboard/index");
            exit;
        }

        if ($id && $this->masterDataModel->deleteSubDepartment($id)) {
            $_SESSION['setting_success'] = 'Sub Departemen berhasil dihapus.';
        } else {
            $_SESSION['setting_error'] = 'Gagal menghapus Sub Departemen.';
        }
        header("Location: index.php?url=setting/masterData&tab=sub_departemen");
        exit;
    }

    public function createPosition() {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
            header("Location: index.php?url=dashboard/index");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nama = trim($_POST['nama_jabatan'] ?? '');
            $kode = trim($_POST['kode'] ?? '');

            if (empty($nama)) {
                $_SESSION['setting_error'] = 'Nama Jabatan wajib diisi.';
            } else {
                if ($this->masterDataModel->createPosition($nama, $kode)) {
                    $_SESSION['setting_success'] = 'Jabatan baru berhasil ditambahkan.';
                } else {
                    $_SESSION['setting_error'] = 'Gagal menambahkan Jabatan baru.';
                }
            }
        }
        header("Location: index.php?url=setting/masterData&tab=jabatan");
        exit;
    }

    public function editPosition($id = null) {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
            header("Location: index.php?url=dashboard/index");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
            $nama   = trim($_POST['nama_jabatan'] ?? '');
            $kode   = trim($_POST['kode'] ?? '');
            $status = trim($_POST['status'] ?? 'aktif');

            if (empty($nama)) {
                $_SESSION['setting_error'] = 'Nama Jabatan wajib diisi.';
            } else {
                if ($this->masterDataModel->updatePosition($id, $nama, $kode, $status)) {
                    $_SESSION['setting_success'] = 'Data Jabatan berhasil diperbarui.';
                } else {
                    $_SESSION['setting_error'] = 'Gagal memperbarui data Jabatan.';
                }
            }
        }
        header("Location: index.php?url=setting/masterData&tab=jabatan");
        exit;
    }

    public function togglePosition($id = null) {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?url=dashboard/index");
            exit;
        }

        if ($id && $this->masterDataModel->togglePositionStatus($id)) {
            $_SESSION['setting_success'] = 'Status Jabatan berhasil diubah.';
        } else {
            $_SESSION['setting_error'] = 'Gagal mengubah status Jabatan.';
        }
        header("Location: index.php?url=setting/masterData&tab=jabatan");
        exit;
    }

    public function deletePosition($id = null) {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?url=dashboard/index");
            exit;
        }

        if ($id && $this->masterDataModel->deletePosition($id)) {
            $_SESSION['setting_success'] = 'Jabatan berhasil dihapus.';
        } else {
            $_SESSION['setting_error'] = 'Gagal menghapus Jabatan.';
        }
        header("Location: index.php?url=setting/masterData&tab=jabatan");
        exit;
    }

    public function toggleFatigueDevice($id = null) {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
            header("Location: index.php?url=dashboard/index");
            exit;
        }
        if ($id && $this->masterDataModel->toggleFatigueDeviceStatus($id)) {
            $_SESSION['setting_success'] = 'Status akses perangkat berhasil diperbarui.';
        } else {
            $_SESSION['setting_error'] = 'Gagal mengubah status perangkat.';
        }
        header("Location: index.php?url=setting/masterData&tab=device_fatigue");
        exit;
    }

    public function toggleLockFatigueDevice($id = null) {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
            header("Location: index.php?url=dashboard/index");
            exit;
        }
        if ($id && $this->masterDataModel->toggleFatigueDeviceLock($id)) {
            $_SESSION['setting_success'] = 'Status kunci NIK perangkat berhasil diperbarui.';
        } else {
            $_SESSION['setting_error'] = 'Gagal mengubah status kunci perangkat.';
        }
        header("Location: index.php?url=setting/masterData&tab=device_fatigue");
        exit;
    }

    public function deleteFatigueDevice($id = null) {
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
            header("Location: index.php?url=dashboard/index");
            exit;
        }
        if ($id && $this->masterDataModel->deleteFatigueDevice($id)) {
            $_SESSION['setting_success'] = 'Perangkat berhasil dihapus dari daftar.';
        } else {
            $_SESSION['setting_error'] = 'Gagal menghapus perangkat.';
        }
        header("Location: index.php?url=setting/masterData&tab=device_fatigue");
        exit;
    }

    // Import / export storage config

    public function exportStorageConfig() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
            header("Location: index.php?url=dashboard/index");
            exit;
        }

        Setting::load();
        
        $mode               = isset($_GET['mode']) ? trim($_GET['mode']) : 'template';
        $requested_provider = isset($_GET['provider']) ? trim($_GET['provider']) : null;
        $current_provider   = $_SESSION['app_settings']['storage_provider'] ?? 'local';

        $configRaw = $_SESSION['app_settings']['storage_config'] ?? [];
        $cfg       = is_string($configRaw) ? json_decode($configRaw, true) : (array)$configRaw;
        
        $activeLibrary    = !empty($cfg['library']) ? $cfg['library'] : 'Portal OHS';
        $activeFolderPath = !empty($cfg['folder_path']) ? $cfg['folder_path'] : 'Portal OHS';

        if ($mode === 'backup') {
            $provider      = $current_provider;
            $site_url      = $cfg['site_url'] ?? '';
            $client_id     = $cfg['client_id'] ?? '';
            $client_secret = $cfg['client_secret'] ?? '';
            $tenant_id     = $cfg['tenant_id'] ?? '';
            $library       = $activeLibrary;
            $folder_path   = $activeFolderPath;
            $folder_id     = $cfg['folder_id'] ?? '';
            $json          = $cfg['service_account_json'] ?? '';
        } else {
            $provider      = $requested_provider ?: $current_provider;
            // Mode Template: menggunakan teks contoh/placeholder (XXX) untuk kredensial,
            // namun nama dokumen library / folder disesuaikan dengan isi form/pengaturan (misal: Portal OHS)
            $site_url      = 'https://tenant.sharepoint.com/sites/site_name';
            $client_id     = 'XXX-XXX-XXX-XXX';
            $client_secret = 'XXX';
            $tenant_id     = 'XXX-XXX-XXX-XXX';
            $library       = $activeLibrary;
            $folder_path   = $activeFolderPath;
            $folder_id     = 'XXX';
            $json          = '{"type": "service_account", ...}';
        }

        $valid_providers = ['local', 'onedrive_biz', 'onedrive_personal', 'sharepoint', 'google_drive'];
        if (!in_array($provider, $valid_providers)) {
            $provider = 'local';
        }

        $titlePrefix = ($mode === 'backup') ? "BACKUP KONFIGURASI AKTIF PENYIMPANAN" : "TEMPLAT KONFIGURASI PENYIMPANAN";

        $fileContent = "====================================================================\n";
        $fileContent .= $titlePrefix . ": " . strtoupper($provider) . "\n";
        $fileContent .= "====================================================================\n";
        $fileContent .= "# Panduan Pengisian:\n";
        $fileContent .= "# 1. Isi / ubah nilai di sebelah kanan tanda sama dengan (=).\n";
        $fileContent .= "# 2. Jangan mengubah Nama Kunci di sebelah kiri tanda (=).\n";
        $fileContent .= "# 3. Simpan file ini dalam format .txt lalu upload ke menu Import.\n";
        $fileContent .= "====================================================================\n\n";

        $fileContent .= "PENYIMPANAN_UTAMA = " . $provider . "\n\n";

        $prefixFilename = ($mode === 'backup') ? "backup_konfigurasi_" : "template_konfigurasi_";

        if ($provider === 'sharepoint') {
            $fileContent .= "# ------------------------------------------------------------------\n";
            $fileContent .= "# KONFIGURASI MICROSOFT SHAREPOINT\n";
            $fileContent .= "# ------------------------------------------------------------------\n";
            $fileContent .= "SHAREPOINT_SITE_URL = " . $site_url . "\n";
            $fileContent .= "SHAREPOINT_CLIENT_ID = " . $client_id . "\n";
            $fileContent .= "SHAREPOINT_CLIENT_SECRET = " . $client_secret . "\n";
            $fileContent .= "SHAREPOINT_TENANT_ID = " . $tenant_id . "\n";
            $fileContent .= "SHAREPOINT_DOCUMENT_LIBRARY = " . $library . "\n";
            $filename = $prefixFilename . "sharepoint.txt";

        } elseif ($provider === 'onedrive_biz' || $provider === 'onedrive_personal') {
            $fileContent .= "# ------------------------------------------------------------------\n";
            $fileContent .= "# KONFIGURASI MICROSOFT ONEDRIVE\n";
            $fileContent .= "# ------------------------------------------------------------------\n";
            $fileContent .= "ONEDRIVE_CLIENT_ID = " . $client_id . "\n";
            $fileContent .= "ONEDRIVE_CLIENT_SECRET = " . $client_secret . "\n";
            $fileContent .= "ONEDRIVE_TENANT_ID = " . $tenant_id . "\n";
            $fileContent .= "ONEDRIVE_FOLDER_PATH = " . $folder_path . "\n";
            $filename = $prefixFilename . "onedrive.txt";

        } elseif ($provider === 'google_drive') {
            $fileContent .= "# ------------------------------------------------------------------\n";
            $fileContent .= "# KONFIGURASI GOOGLE DRIVE\n";
            $fileContent .= "# ------------------------------------------------------------------\n";
            $fileContent .= "GOOGLE_DRIVE_FOLDER_ID = " . $folder_id . "\n";
            $fileContent .= "GOOGLE_DRIVE_SERVICE_ACCOUNT_JSON = " . $json . "\n";
            $filename = $prefixFilename . "google_drive.txt";

        } else { // local
            $fileContent .= "# ------------------------------------------------------------------\n";
            $fileContent .= "# KONFIGURASI PENYIMPANAN LOKAL (SERVER)\n";
            $fileContent .= "# Berkas diunggah secara lokal ke folder server (uploads/)\n";
            $fileContent .= "# ------------------------------------------------------------------\n";
            $filename = $prefixFilename . "local.txt";
        }

        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $fileContent;
        exit;
    }

    public function importStorageConfig() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
            header("Location: index.php?url=dashboard/index");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['import_file']) && $_FILES['import_file']['error'] === UPLOAD_ERR_OK) {
            $content = file_get_contents($_FILES['import_file']['tmp_name']);
            
            // 1. Coba parse sebagai JSON (Backwards compatibility)
            $jsonParsed = json_decode($content, true);
            if ($jsonParsed && isset($jsonParsed['storage_provider']) && isset($jsonParsed['storage_config'])) {
                $this->settingModel->updateStorage($jsonParsed['storage_provider'], json_encode($jsonParsed['storage_config']));
                Setting::load();
                $_SESSION['setting_success'] = 'Konfigurasi penyimpanan (Format JSON) berhasil diimpor.';
                header("Location: index.php?url=setting/index&tab=storage");
                exit;
            }

            // 2. Parse sebagai format Key = Value (.txt ramah pengguna)
            $lines = explode("\n", $content);
            $kvMap = [];
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || $line[0] === ';') {
                    continue;
                }
                if (strpos($line, '=') !== false) {
                    list($key, $val) = explode('=', $line, 2);
                    $key = strtoupper(trim($key));
                    $val = trim($val, " \t\n\r\0\x0B\"'");
                    $kvMap[$key] = $val;
                }
            }

            $provider = strtolower($kvMap['PENYIMPANAN_UTAMA'] ?? $kvMap['STORAGE_PROVIDER'] ?? 'local');
            $valid_providers = ['local', 'onedrive_biz', 'sharepoint', 'onedrive_personal', 'google_drive'];
            if (!in_array($provider, $valid_providers)) {
                $provider = 'local';
            }

            $storage_config_arr = [];
            if ($provider === 'sharepoint') {
                $storage_config_arr['site_url']      = $kvMap['SHAREPOINT_SITE_URL'] ?? $kvMap['SITE_URL'] ?? '';
                $storage_config_arr['client_id']     = $kvMap['SHAREPOINT_CLIENT_ID'] ?? $kvMap['CLIENT_ID'] ?? '';
                $storage_config_arr['client_secret'] = $kvMap['SHAREPOINT_CLIENT_SECRET'] ?? $kvMap['CLIENT_SECRET'] ?? '';
                $storage_config_arr['tenant_id']     = $kvMap['SHAREPOINT_TENANT_ID'] ?? $kvMap['TENANT_ID'] ?? '';
                $storage_config_arr['library']       = $kvMap['SHAREPOINT_DOCUMENT_LIBRARY'] ?? $kvMap['LIBRARY'] ?? 'Portal OHS';
            } elseif ($provider === 'onedrive_biz' || $provider === 'onedrive_personal') {
                $storage_config_arr['client_id']     = $kvMap['ONEDRIVE_CLIENT_ID'] ?? $kvMap['CLIENT_ID'] ?? '';
                $storage_config_arr['client_secret'] = $kvMap['ONEDRIVE_CLIENT_SECRET'] ?? $kvMap['CLIENT_SECRET'] ?? '';
                $storage_config_arr['tenant_id']     = $kvMap['ONEDRIVE_TENANT_ID'] ?? $kvMap['TENANT_ID'] ?? '';
                $storage_config_arr['folder_path']   = $kvMap['ONEDRIVE_FOLDER_PATH'] ?? $kvMap['FOLDER_PATH'] ?? '';
            } elseif ($provider === 'google_drive') {
                $storage_config_arr['service_account_json'] = $kvMap['GOOGLE_DRIVE_SERVICE_ACCOUNT_JSON'] ?? $kvMap['SERVICE_ACCOUNT_JSON'] ?? '';
                $storage_config_arr['folder_id']            = $kvMap['GOOGLE_DRIVE_FOLDER_ID'] ?? $kvMap['FOLDER_ID'] ?? '';
            }

            if (!empty($kvMap)) {
                $this->settingModel->updateStorage($provider, json_encode($storage_config_arr));
                Setting::load();
                $_SESSION['setting_success'] = 'Konfigurasi penyimpanan berhasil diimpor.';
            } else {
                $_SESSION['setting_error'] = 'Format file import tidak valid. Pastikan menggunakan file .txt template yang benar.';
            }
        } else {
            $_SESSION['setting_error'] = 'Gagal membaca file upload.';
        }
        
        header("Location: index.php?url=setting/index&tab=storage");
        exit;
    }

    public function testSmtpConnection() {
        header('Content-Type: application/json');

        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
            echo json_encode(['success' => false, 'error' => 'Akses ditolak. Hanya Super Admin yang dapat menguji koneksi SMTP.']);
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => 'Metode request tidak valid.']);
            exit;
        }

        $testTo = trim($_POST['test_email'] ?? '');
        if (!filter_var($testTo, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'error' => 'Masukkan alamat email tujuan uji coba yang valid.']);
            exit;
        }

        $current = $this->settingModel->get();
        $existingSmtp = !empty($current['smtp_config']) ? (json_decode($current['smtp_config'], true) ?: []) : [];
        $passwordInput = (string)($_POST['smtp_password'] ?? '');

        $overrideConfig = [
            'enabled'    => 1,
            'host'       => trim($_POST['smtp_host'] ?? ''),
            'port'       => max(1, (int)($_POST['smtp_port'] ?? 587)),
            'encryption' => in_array($_POST['smtp_encryption'] ?? 'tls', ['tls', 'ssl', 'none'], true) ? $_POST['smtp_encryption'] : 'tls',
            'username'   => trim($_POST['smtp_username'] ?? ''),
            'password'   => ($passwordInput !== '') ? $passwordInput : ($existingSmtp['password'] ?? ''),
            'from_email' => trim($_POST['smtp_from_email'] ?? ''),
            'from_name'  => trim($_POST['smtp_from_name'] ?? 'OHS Portal'),
        ];

        require_once __DIR__ . '/../services/MailService.php';
        $mailService = new MailService($overrideConfig);
        $subject = '[OHS Portal] Uji Coba Koneksi Email SMTP';
        $html = '<div style="font-family: Arial, sans-serif; padding: 20px; border: 1px solid #e2e8f0; border-radius: 10px; max-width: 520px;">'
              . '<h3 style="color: #1e3a8a; margin-top: 0;">Uji Coba Email SMTP Berhasil</h3>'
              . '<p style="color: #334155; font-size: 14px;">Email ini dikirim otomatis dari menu <strong>Pengaturan Sistem &rarr; Pengaturan Email (SMTP)</strong> OHS Portal untuk memverifikasi koneksi server email.</p>'
              . '<p style="color: #64748b; font-size: 12px; margin-bottom: 0;">Waktu Pengiriman: ' . date('d M Y H:i:s') . '</p>'
              . '</div>';

        $res = $mailService->send([$testTo], $subject, $html);
        echo json_encode($res);
        exit;
    }
}
