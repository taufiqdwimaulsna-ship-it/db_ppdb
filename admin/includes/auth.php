<?php
require_once __DIR__ . '/functions.php';

function clearAdminSession() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}

function requireAdmin($allowedRoles = []) {
    global $conn;

    if (empty($_SESSION['admin_id']) || empty($_SESSION['admin_last_activity'])) {
        redirectAdmin('login.php');
    }

    $timeoutSeconds = 1800;
    if (time() - (int) $_SESSION['admin_last_activity'] > $timeoutSeconds) {
        clearAdminSession();
        header('Location: ' . adminBaseUrl('login.php?expired=1'));
        exit;
    }

    $stmt = $conn->prepare('SELECT id, nama_lengkap, username, role, status FROM admin WHERE id = ? LIMIT 1');
    if (!$stmt) {
        error_log('Unable to prepare administrator session check: ' . $conn->error);
        http_response_code(500);
        exit('Sesi administrator tidak dapat diverifikasi. Silakan coba kembali.');
    }
    $adminId = (int) $_SESSION['admin_id'];
    $stmt->bind_param('i', $adminId);
    if (!$stmt->execute()) {
        error_log('Unable to check administrator session: ' . $stmt->error);
        $stmt->close();
        http_response_code(500);
        exit('Sesi administrator tidak dapat diverifikasi. Silakan coba kembali.');
    }
    $admin = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$admin || $admin['status'] !== 'aktif') {
        clearAdminSession();
        header('Location: ' . adminBaseUrl('login.php?disabled=1'));
        exit;
    }

    if ($allowedRoles && !in_array($admin['role'], $allowedRoles, true)) {
        http_response_code(403);
        exit('Anda tidak memiliki izin untuk mengakses halaman ini.');
    }

    $_SESSION['admin_last_activity'] = time();
    $GLOBALS['adminUser'] = $admin;
    return $admin;
}

function endAdminSession($db) {
    $adminId = isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null;
    if ($adminId) {
        logAdminActivity($db, $adminId, 'logout', 'Administrator keluar dari sistem.');
    }
    clearAdminSession();
}
