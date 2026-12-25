<?php
// ═══════════════════════════════════════════════════════════════════════════════
// SECURITY: Session Cookie Hardening
// ═══════════════════════════════════════════════════════════════════════════════
$isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'domain'   => '',
    'secure'   => $isSecure,
    'httponly'  => true,
    'samesite'  => 'Lax',
]);
session_start();

// ═══════════════════════════════════════════════════════════════════════════════
// SECURITY: HTTP Security Headers
// ═══════════════════════════════════════════════════════════════════════════════
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-XSS-Protection: 1; mode=block');

// ═══════════════════════════════════════════════════════════════════════════════
// SECURITY: CSRF Protection Helpers
// ═══════════════════════════════════════════════════════════════════════════════
/**
 * Menghasilkan atau mengambil CSRF token dari session.
 */
function csrf_token(): string {
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    $_SESSION['csrf_token'] = $_SESSION['_csrf_token'];
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string {
    $token = htmlspecialchars(csrf_token());
    return '<input type="hidden" name="_csrf_token" value="' . $token . '"><input type="hidden" name="csrf_token" value="' . $token . '">';
}

function verify_csrf(): bool {
    $token = $_POST['_csrf_token'] ?? $_POST['csrf_token'] ?? '';
    if (empty($token)) {
        return false;
    }
    $sessionToken = $_SESSION['_csrf_token'] ?? $_SESSION['csrf_token'] ?? '';
    if (empty($sessionToken)) {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

// Autoload Controllers and Models
spl_autoload_register(function ($class_name) {
    $paths = [
        __DIR__ . '/controllers/',
        __DIR__ . '/models/'
    ];
    foreach ($paths as $path) {
        $file = $path . $class_name . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Load DB connection
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/turnstile.php';

// Load app settings to session
Setting::load();

// Determine if user is logged in
$is_logged_in = isset($_SESSION['user_id']);

// Parse URL parameter
$default_url = $is_logged_in ? 'sleeptime/index' : 'auth/login';
$url = isset($_GET['url']) ? rtrim($_GET['url'], '/') : $default_url;
$url = filter_var($url, FILTER_SANITIZE_URL);
$url_parts = explode('/', $url);

$default_controller = $is_logged_in ? 'DashboardController' : 'HomeController';
$controller_name = (isset($url_parts[0]) && $url_parts[0] !== '') ? ucfirst($url_parts[0]) . 'Controller' : $default_controller;
$action_name = (isset($url_parts[1]) && $url_parts[1] !== '') ? $url_parts[1] : 'index';
$params = array_slice($url_parts, 2);

// ═══════════════════════════════════════════════════════════════════════════════
// SECURITY: Blacklist metode privat/internal agar tidak bisa diakses via URL
// ═══════════════════════════════════════════════════════════════════════════════
$blocked_actions = [
    'isAjax', 'checkAdminAuth', 'extractJsonFromUpload',
    'getRoleWeight', '__construct', '__destruct',
];
if (in_array($action_name, $blocked_actions) || str_starts_with($action_name, '_')) {
    http_response_code(403);
    echo "<div class='container mt-5 text-center'><h1 class='text-danger'>403</h1><h3>Akses Ditolak</h3><p>Anda tidak memiliki akses ke halaman ini.</p><a href='index.php' class='btn btn-primary'>Kembali</a></div>";
    exit;
}

// Public routes accessible without login
$public_routes = [
    'AuthController'     => null,
    'HomeController'     => null,
    'ReportController'   => ['hazard', 'nearMiss', 'incident', 'verifyMember'],
    'CustomformController' => ['fill', 'submit', 'publicList', 'verifyMember'],
    'ExambankController'   => ['take', 'submit', 'result', 'exportPdf', 'exportAttemptExcel', 'publicList', 'verifyMember'],
    'SleeptimeController'  => ['apiSync', 'apiVerifyDriver', 'apiAppVersion'],
];

// Route authentication access
$is_public = false;
if (array_key_exists($controller_name, $public_routes)) {
    $allowed_actions = $public_routes[$controller_name];
    if ($allowed_actions === null || in_array($action_name, $allowed_actions)) {
        $is_public = true;
    }
}

if (!$is_public && !$is_logged_in) {
    header("Location: index.php?url=auth/login");
    exit;
}

// Router dispatch
if (class_exists($controller_name)) {
    $controller = new $controller_name();
    if (method_exists($controller, $action_name)) {
        call_user_func_array([$controller, $action_name], $params);
    } else {
        http_response_code(404);
        include_once __DIR__ . '/views/layouts/header.php';
        echo "<div class='container mt-5 text-center'><h1 class='text-danger'>404</h1><h3>Action Not Found</h3><p>Action <code>" . htmlspecialchars($action_name) . "</code> in <code>" . htmlspecialchars($controller_name) . "</code> does not exist.</p><a href='index.php' class='btn btn-primary'>Back to Home</a></div>";
        include_once __DIR__ . '/views/layouts/footer.php';
    }
} else {
    http_response_code(404);
    include_once __DIR__ . '/views/layouts/header.php';
    echo "<div class='container mt-5 text-center'><h1 class='text-danger'>404</h1><h3>Page Not Found</h3><p>The page or controller <code>" . htmlspecialchars($controller_name) . "</code> does not exist.</p><a href='index.php' class='btn btn-primary'>Back to Home</a></div>";
    include_once __DIR__ . '/views/layouts/footer.php';
}
