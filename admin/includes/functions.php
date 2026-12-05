<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/csrf.php';

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function adminBaseUrl($path = '') {
    $scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $adminMarker = strpos($scriptPath, '/admin/');
    $base = $adminMarker === false ? '/admin' : rtrim(substr($scriptPath, 0, $adminMarker + 7), '/');
    return $base . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

function redirectAdmin($path) {
    header('Location: ' . adminBaseUrl($path));
    exit;
}

function setAdminFlash($type, $message) {
    $_SESSION['admin_flash'] = ['type' => $type, 'message' => $message];
}

function getAdminFlash() {
    $flash = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    return $flash;
}

function bindStatementParams($stmt, $types, $params) {
    if ($types === '') {
        return true;
    }

    $values = array_merge([$types], array_values($params));
    $references = [];
    foreach ($values as $key => &$value) {
        $references[$key] = &$value;
    }

    return call_user_func_array([$stmt, 'bind_param'], $references);
}

function logAdminActivity($db, $adminId, $activity, $description) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $ipHash = $ip !== '' ? hash('sha256', $ip . '|ppdb-admin') : null;
    $stmt = $db->prepare('INSERT INTO admin_activity_logs (admin_id, activity, description, ip_hash) VALUES (?, ?, ?, ?)');
    if (!$stmt) {
        error_log('Unable to prepare administrator activity log: ' . $db->error);
        return false;
    }

    $stmt->bind_param('isss', $adminId, $activity, $description, $ipHash);
    $success = $stmt->execute();
    if (!$success) {
        error_log('Unable to write administrator activity log: ' . $stmt->error);
    }
    $stmt->close();
    return $success;
}

function pendaftaranStatusOptions() {
    return ['Menunggu Verifikasi', 'Sedang Diverifikasi', 'Diterima', 'Ditolak'];
}

function statusBadgeClass($status) {
    switch ($status) {
        case 'Menunggu Verifikasi':
            return 'status-waiting';
        case 'Sedang Diverifikasi':
            return 'status-review';
        case 'Diterima':
            return 'status-accepted';
        case 'Ditolak':
            return 'status-rejected';
        default:
            return 'status-unknown';
    }
}

function adminStatusLabel($status) {
    return in_array($status, pendaftaranStatusOptions(), true) ? $status : 'Status tidak dikenal';
}

function validateDateValue($value) {
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return false;
    }

    [$year, $month, $day] = array_map('intval', explode('-', $value));
    return checkdate($month, $day, $year);
}

function csvSafeCell($value) {
    $value = (string) $value;
    if (preg_match('/^[\s]*[=+\-@]/u', $value)) {
        return "'" . $value;
    }
    return $value;
}
