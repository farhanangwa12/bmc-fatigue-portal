<?php
class AuthController {
    private User $userModel;

    public function __construct() {
        $this->userModel = new User();
    }

    public function login() {
        if (isset($_SESSION['user_id'])) {
            header("Location: index.php?url=sleeptime/index");
            exit;
        }
        $error = $_SESSION['login_error'] ?? '';
        unset($_SESSION['login_error']);
        require_once __DIR__ . '/../views/auth/login.php';
    }

    public function loginProcess() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // SECURITY: Verify CSRF token
            if (!verify_csrf()) {
                $_SESSION['login_error'] = 'Sesi keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.';
                header("Location: index.php?url=auth/login");
                exit;
            }

            // Verify Cloudflare Turnstile CAPTCHA
            $turnstileToken = trim($_POST['cf-turnstile-response'] ?? '');
            if (!verifyTurnstile($turnstileToken)) {
                $_SESSION['login_error'] = 'Verifikasi CAPTCHA gagal. Silakan coba lagi.';
                header("Location: index.php?url=auth/login");
                exit;
            }

            $nik = trim($_POST['nik'] ?? '');
            // SECURITY: Jangan trim password — spasi bisa menjadi bagian dari password yang sah
            $password = $_POST['password'] ?? '';

            if (empty($nik) || empty($password)) {
                $_SESSION['login_error'] = 'NIK dan Password wajib diisi.';
                header("Location: index.php?url=auth/login");
                exit;
            }

            $user = $this->userModel->login($nik, $password);
            if ($user) {
                // SECURITY: Regenerasi Session ID untuk mencegah Session Fixation
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['nik'] = $user['nik'];

                header("Location: index.php?url=sleeptime/index");
                exit;
            } else {
                $_SESSION['login_error'] = 'NIK atau Password salah.';
                header("Location: index.php?url=auth/login");
                exit;
            }
        } else {
            header("Location: index.php?url=auth/login");
            exit;
        }
    }

    public function logout() {
        // SECURITY: Hapus seluruh data session
        $_SESSION = [];

        // SECURITY: Hapus session cookie secara eksplisit
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        session_destroy();
        header("Location: index.php?url=auth/login");
        exit;
    }
}
