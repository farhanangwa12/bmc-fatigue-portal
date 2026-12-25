<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/csrf_helper.php';

class ProfileController {
    private $userModel;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['user_id'])) {
            header("Location: index.php?url=auth/login");
            exit;
        }
        $this->userModel = new User();
    }

    public function index() {
        $userId = (int)$_SESSION['user_id'];
        $user = $this->userModel->getById($userId);
        if (!$user) {
            header("Location: index.php?url=auth/logout");
            exit;
        }

        $message = $_SESSION['profile_success'] ?? '';
        $error   = $_SESSION['profile_error'] ?? '';
        unset($_SESSION['profile_success'], $_SESSION['profile_error']);

        require_once __DIR__ . '/../views/profile/index.php';
    }

    public function updateProfile() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?url=profile/index");
            exit;
        }

        if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
            $_SESSION['profile_error'] = 'Sesi formulir tidak valid. Silakan coba lagi.';
            header("Location: index.php?url=profile/index");
            exit;
        }

        $userId = (int)$_SESSION['user_id'];
        $currentUser = $this->userModel->getById($userId);
        if (!$currentUser) {
            header("Location: index.php?url=auth/logout");
            exit;
        }

        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');

        if ($nama_lengkap === '') {
            $_SESSION['profile_error'] = 'Nama Lengkap wajib diisi.';
            header("Location: index.php?url=profile/index");
            exit;
        }

        try {
            $ok = $this->userModel->update(
                $userId,
                $nama_lengkap,
                $currentUser['nik'],        // NIK/Username bersifat readonly
                $currentUser['role'],       // Role tidak boleh diubah sendiri
                null,
                $currentUser['jabatan'],    // Jabatan bersifat readonly
                $currentUser['departemen'], // Departemen bersifat readonly
                $currentUser['perusahaan']  // Perusahaan bersifat readonly
            );
            if ($ok) {
                $_SESSION['nama_lengkap'] = $nama_lengkap;
                $_SESSION['profile_success'] = 'Data diri profil Anda berhasil diperbarui.';
            } else {
                $_SESSION['profile_error'] = 'Gagal memperbarui data profil.';
            }
        } catch (Exception $e) {
            $_SESSION['profile_error'] = 'Gagal memperbarui data profil: ' . $e->getMessage();
        }

        header("Location: index.php?url=profile/index");
        exit;
    }

    public function updatePassword() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?url=profile/index");
            exit;
        }

        if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
            $_SESSION['profile_error'] = 'Sesi formulir tidak valid. Silakan coba lagi.';
            header("Location: index.php?url=profile/index");
            exit;
        }

        $userId = (int)$_SESSION['user_id'];
        $currentUser = $this->userModel->getById($userId);
        if (!$currentUser) {
            header("Location: index.php?url=auth/logout");
            exit;
        }

        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword     = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $_SESSION['profile_error'] = 'Semua kolom password wajib diisi.';
            header("Location: index.php?url=profile/index");
            exit;
        }

        if (!$this->userModel->verifyPasswordById($userId, $currentPassword)) {
            $_SESSION['profile_error'] = 'Password saat ini tidak sesuai.';
            header("Location: index.php?url=profile/index");
            exit;
        }

        if (strlen($newPassword) < 6) {
            $_SESSION['profile_error'] = 'Password baru minimal harus 6 karakter.';
            header("Location: index.php?url=profile/index");
            exit;
        }

        if ($newPassword !== $confirmPassword) {
            $_SESSION['profile_error'] = 'Konfirmasi password baru tidak cocok.';
            header("Location: index.php?url=profile/index");
            exit;
        }

        try {
            $ok = $this->userModel->update(
                $userId,
                $currentUser['nama_lengkap'],
                $currentUser['nik'],
                $currentUser['role'],
                $newPassword,
                $currentUser['jabatan'],
                $currentUser['departemen'],
                $currentUser['perusahaan']
            );
            if ($ok) {
                $_SESSION['profile_success'] = 'Password akun Anda berhasil diperbarui.';
            } else {
                $_SESSION['profile_error'] = 'Gagal memperbarui password.';
            }
        } catch (Exception $e) {
            $_SESSION['profile_error'] = 'Gagal memperbarui password: ' . $e->getMessage();
        }

        header("Location: index.php?url=profile/index");
        exit;
    }
}
