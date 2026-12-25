<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Role.php';

class UserController {
    private $userModel;
    private $roleModel;

    public function __construct() {
        // Enforce admin-only access
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'super_admin'])) {
            header("Location: index.php?url=dashboard/index");
            exit;
        }
        $this->userModel = new User();
        $this->roleModel = new Role();
    }

    private function getRoleWeight($roleKey) {
        $r = $this->roleModel->getRoleByKey($roleKey);
        if ($r) {
            return (int)$r['hierarchy_level'];
        }
        $weights = [
            'super_admin' => 40,
            'admin' => 30,
            'safety_officer' => 20,
            'karyawan' => 10,
            'employee' => 10
        ];
        return $weights[$roleKey] ?? 0;
    }

    public function index() {
        $tab = isset($_GET['tab']) && in_array($_GET['tab'], ['users', 'roles']) ? $_GET['tab'] : 'users';
        $users = $this->userModel->getAll();
        $roles = $this->roleModel->getAllRoles();
        $my_weight = $this->getRoleWeight($_SESSION['role'] ?? '');

        $message = $_SESSION['user_success'] ?? '';
        $error = $_SESSION['user_error'] ?? '';
        unset($_SESSION['user_success'], $_SESSION['user_error']);

        require_once __DIR__ . '/../views/user/index.php';
    }

    public function createRole() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $role_key = trim($_POST['role_key'] ?? '');
            $role_name = trim($_POST['role_name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $hierarchy_level = isset($_POST['hierarchy_level']) ? (int)$_POST['hierarchy_level'] : 10;
            $permissions = isset($_POST['permissions']) && is_array($_POST['permissions']) ? $_POST['permissions'] : [];

            // Proteksi Khusus: Pengaturan Sistem (setting) hanya boleh dikelola oleh super_admin
            if (($_SESSION['role'] ?? '') !== 'super_admin') {
                $permissions = array_values(array_filter($permissions, function($p) {
                    return strpos($p, 'setting_') !== 0;
                }));
            }

            $my_weight = $this->getRoleWeight($_SESSION['role']);
            if ($hierarchy_level > $my_weight) {
                $_SESSION['user_error'] = 'Anda tidak dapat membuat role dengan tingkatan lebih tinggi dari role Anda sendiri.';
                header("Location: index.php?url=user/index&tab=roles");
                exit;
            }

            if (empty($role_key) || empty($role_name)) {
                $_SESSION['user_error'] = 'Kode Role dan Nama Role wajib diisi.';
                header("Location: index.php?url=user/index&tab=roles");
                exit;
            }

            if (in_array(strtolower($role_key), ['super_admin', 'superadmin', 'super_administrator'])) {
                $_SESSION['user_error'] = 'Role "super_admin" adalah wewenang tertinggi sistem utama yang dikunci dan tidak dapat dibuat ulang. Role tertinggi yang dapat dibuat adalah setingkat Admin Portal.';
                header("Location: index.php?url=user/index&tab=roles");
                exit;
            }

            if ($this->roleModel->roleKeyExists($role_key)) {
                $_SESSION['user_error'] = 'Kode Role "' . htmlspecialchars($role_key) . '" sudah ada.';
                header("Location: index.php?url=user/index&tab=roles");
                exit;
            }

            $createdBy = $_SESSION['user_id'] ?? null;
            if ($this->roleModel->createRole($role_key, $role_name, $description, $permissions, $hierarchy_level, $createdBy)) {
                $_SESSION['user_success'] = 'Role baru "' . htmlspecialchars($role_name) . '" berhasil ditambahkan.';
            } else {
                $_SESSION['user_error'] = 'Gagal menyimpan role baru.';
            }
        }
        header("Location: index.php?url=user/index&tab=roles");
        exit;
    }

    public function editRole() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['id'] ?? 0);
            $role_name = trim($_POST['role_name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $permissions = isset($_POST['permissions']) && is_array($_POST['permissions']) ? $_POST['permissions'] : [];

            // Proteksi Khusus: Pengaturan Sistem (setting) hanya boleh dikelola oleh super_admin
            if (($_SESSION['role'] ?? '') !== 'super_admin') {
                $permissions = array_values(array_filter($permissions, function($p) {
                    return strpos($p, 'setting_') !== 0;
                }));
            }

            $role = $this->roleModel->getRoleById($id);
            if (!$role) {
                $_SESSION['user_error'] = 'Role tidak ditemukan.';
                header("Location: index.php?url=user/index&tab=roles");
                exit;
            }

            $hierarchy_level = isset($_POST['hierarchy_level']) ? (int)$_POST['hierarchy_level'] : (int)($role['hierarchy_level'] ?? 10);

            $my_weight = $this->getRoleWeight($_SESSION['role']);
            if ($hierarchy_level > $my_weight) {
                $_SESSION['user_error'] = 'Anda tidak dapat mengubah tingkatan role menjadi lebih tinggi dari role Anda sendiri.';
                header("Location: index.php?url=user/index&tab=roles");
                exit;
            }

            if ($role['role_key'] === 'super_admin') {
                $_SESSION['user_error'] = 'Role Super Admin tidak dapat diubah atau di-utak-atik.';
                header("Location: index.php?url=user/index&tab=roles");
                exit;
            }

            if ($this->roleModel->updateRole($id, $role_name, $description, $permissions, $hierarchy_level)) {
                $_SESSION['user_success'] = 'Role "' . htmlspecialchars($role_name) . '" berhasil diperbarui.';
            } else {
                $_SESSION['user_error'] = 'Gagal memperbarui role.';
            }
        }
        header("Location: index.php?url=user/index&tab=roles");
        exit;
    }

    public function deleteRole($id = null) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?url=user/index&tab=roles");
            exit;
        }

        if (!$id) {
            header("Location: index.php?url=user/index&tab=roles");
            exit;
        }

        $role = $this->roleModel->getRoleById((int)$id);
        if (!$role) {
            $_SESSION['user_error'] = 'Role tidak ditemukan.';
            header("Location: index.php?url=user/index&tab=roles");
            exit;
        }

        if ($role['role_key'] === 'super_admin') {
            $_SESSION['user_error'] = 'Role Super Admin tidak dapat dihapus.';
            header("Location: index.php?url=user/index&tab=roles");
            exit;
        }

        $result = $this->roleModel->deleteRole((int)$id);
        if ($result === 'in_use') {
            $_SESSION['user_error'] = 'Role "' . htmlspecialchars($role['role_name']) . '" tidak dapat dihapus karena masih digunakan oleh user terdaftar.';
        } elseif ($result) {
            $_SESSION['user_success'] = 'Role "' . htmlspecialchars($role['role_name']) . '" berhasil dihapus.';
        } else {
            $_SESSION['user_error'] = 'Gagal menghapus role.';
        }

        header("Location: index.php?url=user/index&tab=roles");
        exit;
    }

    public function create() {
        require_once __DIR__ . '/../models/MasterData.php';
        $masterDataModel = new MasterData();
        $companies = $masterDataModel->getCompanies('', true);
        $departments = $masterDataModel->getDepartments('', true);
        $positions = $masterDataModel->getPositions('', true);

        $roles = $this->roleModel->getAllRoles();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $password = $_POST['password'] ?? '';
            $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
            $nik = trim($_POST['nik'] ?? '');
            $role = trim($_POST['role'] ?? '');
            $jabatan = trim($_POST['jabatan'] ?? '');
            $departemen = trim($_POST['departemen'] ?? '');
            $perusahaan = trim($_POST['perusahaan'] ?? '');

            if (empty($password) || empty($nama_lengkap) || empty($nik) || empty($role)) {
                $_SESSION['user_error'] = 'Semua field wajib diisi.';
                require_once __DIR__ . '/../views/user/create.php';
                return;
            }

            $myRoleWeight = $this->getRoleWeight($_SESSION['role']);
            $newRoleWeight = $this->getRoleWeight($role);

            if ($newRoleWeight > $myRoleWeight) {
                $_SESSION['user_error'] = 'Anda tidak dapat membuat pengguna dengan role yang lebih tinggi dari role Anda.';
                require_once __DIR__ . '/../views/user/create.php';
                return;
            }

            // Check duplicate NIK
            if ($this->userModel->nikExists($nik)) {
                $_SESSION['user_error'] = 'NIK sudah terdaftar.';
                require_once __DIR__ . '/../views/user/create.php';
                return;
            }

            try {
                if ($this->userModel->create($password, $nama_lengkap, $nik, $role, $jabatan, $departemen, $perusahaan)) {
                    $_SESSION['user_success'] = 'User baru berhasil ditambahkan.';
                    header("Location: index.php?url=user/index");
                    exit;
                } else {
                    $_SESSION['user_error'] = 'Gagal menyimpan user baru.';
                    require_once __DIR__ . '/../views/user/create.php';
                    return;
                }
            } catch (Exception $e) {
                $_SESSION['user_error'] = 'Gagal menyimpan user baru: ' . $e->getMessage();
                require_once __DIR__ . '/../views/user/create.php';
                return;
            }
        }

        require_once __DIR__ . '/../views/user/create.php';
    }

    public function view($id = null) {
        if (!$id) {
            header("Location: index.php?url=user/index");
            exit;
        }

        $user = $this->userModel->getById($id);
        if (!$user) {
            $_SESSION['user_error'] = 'User tidak ditemukan.';
            header("Location: index.php?url=user/index");
            exit;
        }

        require_once __DIR__ . '/../views/user/view.php';
    }

    public function edit($id = null) {
        if (!$id) {
            header("Location: index.php?url=user/index");
            exit;
        }

        $user = $this->userModel->getById($id);
        if (!$user) {
            $_SESSION['user_error'] = 'User tidak ditemukan.';
            header("Location: index.php?url=user/index");
            exit;
        }

        require_once __DIR__ . '/../models/MasterData.php';
        $masterDataModel = new MasterData();
        $companies = $masterDataModel->getCompanies('', true);
        $departments = $masterDataModel->getDepartments('', true);
        $positions = $masterDataModel->getPositions('', true);

        $roles = $this->roleModel->getAllRoles();
        $myRoleWeight = $this->getRoleWeight($_SESSION['role']);
        $targetRoleWeight = $this->getRoleWeight($user['role']);

        if ($myRoleWeight < $targetRoleWeight) {
            $_SESSION['user_error'] = 'Akses ditolak: Anda tidak dapat mengedit pengguna dengan role yang lebih tinggi.';
            header("Location: index.php?url=user/index");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $password = $_POST['password'] ?? '';
            $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
            $nik = trim($_POST['nik'] ?? '');
            $role = trim($_POST['role'] ?? '');
            $jabatan = trim($_POST['jabatan'] ?? '');
            $departemen = trim($_POST['departemen'] ?? '');
            $perusahaan = trim($_POST['perusahaan'] ?? '');

            if (empty($nama_lengkap) || empty($nik) || empty($role)) {
                $_SESSION['user_error'] = 'Semua field (kecuali password) wajib diisi.';
                require_once __DIR__ . '/../views/user/edit.php';
                return;
            }

            $newRoleWeight = $this->getRoleWeight($role);
            if ($newRoleWeight > $myRoleWeight) {
                $_SESSION['user_error'] = 'Anda tidak dapat memberikan role yang lebih tinggi dari role Anda sendiri.';
                require_once __DIR__ . '/../views/user/edit.php';
                return;
            }

            // Check duplicate NIK (exclude current user)
            if ($this->userModel->nikExists($nik, $id)) {
                $_SESSION['user_error'] = 'NIK sudah terdaftar untuk user lain.';
                $user = $this->userModel->getById($id);
                require_once __DIR__ . '/../views/user/edit.php';
                return;
            }

            if ($this->userModel->update($id, $nama_lengkap, $nik, $role, $password, $jabatan, $departemen, $perusahaan)) {
                $_SESSION['user_success'] = 'Data user berhasil diperbarui.';
                header("Location: index.php?url=user/index");
                exit;
            } else {
                $_SESSION['user_error'] = 'Gagal menyimpan perubahan data user.';
                $user = $this->userModel->getById($id);
                require_once __DIR__ . '/../views/user/edit.php';
                return;
            }
        }

        require_once __DIR__ . '/../views/user/edit.php';
    }

    public function delete($id = null) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?url=user/index");
            exit;
        }

        if (!$id) {
            header("Location: index.php?url=user/index");
            exit;
        }

        // Prevent self-deletion
        if (intval($id) === intval($_SESSION['user_id'])) {
            $_SESSION['user_error'] = 'Anda tidak dapat menghapus akun Anda sendiri.';
            header("Location: index.php?url=user/index");
            exit;
        }

        $user = $this->userModel->getById($id);
        if ($user) {
            $myRoleWeight = $this->getRoleWeight($_SESSION['role']);
            $targetRoleWeight = $this->getRoleWeight($user['role']);
            
            if ($myRoleWeight < $targetRoleWeight) {
                $_SESSION['user_error'] = 'Akses ditolak: Anda tidak dapat menghapus pengguna dengan role yang lebih tinggi.';
                header("Location: index.php?url=user/index");
                exit;
            }
        }

        if ($this->userModel->delete($id)) {
            $_SESSION['user_success'] = 'User berhasil dihapus.';
        } else {
            $_SESSION['user_error'] = 'Gagal menghapus user.';
        }
        header("Location: index.php?url=user/index");
        exit;
    }
}
