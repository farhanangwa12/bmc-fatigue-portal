<?php
// Template Konfigurasi Cloudflare Turnstile - Salin menjadi turnstile.php dan isi key Anda
define('ENABLE_TURNSTILE', false);
define('TURNSTILE_SITE_KEY', 'YOUR_TURNSTILE_SITE_KEY');
define('TURNSTILE_SECRET_KEY', 'YOUR_TURNSTILE_SECRET_KEY');

function verifyTurnstile(string $token, string $remoteip = ''): bool {
    if (!ENABLE_TURNSTILE) {
        return true;
    }

    if (empty($token)) {
        return false;
    }

    $postData = http_build_query([
        'secret'   => TURNSTILE_SECRET_KEY,
        'response' => $token,
        'remoteip' => $remoteip ?: ($_SERVER['REMOTE_ADDR'] ?? ''),
    ]);

    $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $postData,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
    ]);

    $result = curl_exec($ch);
    curl_close($ch);

    if (!$result) {
        return false;
    }

    $json = json_decode($result, true);
    return isset($json['success']) && $json['success'] === true;
}
