<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    $scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $adminMarker = strpos($scriptPath, '/admin/');
    $cookiePath = $adminMarker === false ? '/admin/' : substr($scriptPath, 0, $adminMarker + 7);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('PPDBADMINSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $cookiePath,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../../config/koneksi.php';
