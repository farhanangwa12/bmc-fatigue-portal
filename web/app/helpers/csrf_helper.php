<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('generate_csrf_token')) {
    function generate_csrf_token(): string {
        if (function_exists('csrf_token')) {
            return csrf_token();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token(?string $token): bool {
        if (function_exists('verify_csrf') && isset($_POST['_csrf_token'])) {
            if (verify_csrf()) {
                return true;
            }
        }
        $submittedToken = $token ?? $_POST['csrf_token'] ?? $_POST['_csrf_token'] ?? '';
        if (empty($submittedToken)) {
            return false;
        }
        $sessionToken = $_SESSION['csrf_token'] ?? $_SESSION['_csrf_token'] ?? '';
        if (empty($sessionToken)) {
            return false;
        }
        return hash_equals($sessionToken, $submittedToken);
    }
}
