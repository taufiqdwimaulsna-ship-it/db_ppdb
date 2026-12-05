<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
$adminUser = requireAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirectAdmin('pendaftar/index.php');
verifyCsrfToken();
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    setAdminFlash('error', 'ID pendaftar tidak valid.');
    redirectAdmin('pendaftar/index.php');
}
$stmt = $conn->prepare('DELETE FROM pendaftaran WHERE id = ?');
if (!$stmt) {
    error_log('Unable to prepare applicant deletion: ' . $conn->error);
    http_response_code(500);
    exit('Data pendaftar gagal dihapus.');
}
$stmt->bind_param('i', $id);
if (!$stmt->execute()) {
    error_log('Unable to delete applicant: ' . $stmt->error);
    $stmt->close();
    http_response_code(500);
    exit('Data pendaftar gagal dihapus.');
}
$deleted = $stmt->affected_rows > 0;
$stmt->close();
if (!$deleted) {
    setAdminFlash('error', 'Data pendaftar tidak ditemukan atau sudah dihapus.');
    redirectAdmin('pendaftar/index.php');
}
logAdminActivity($conn, (int) $adminUser['id'], 'applicant_delete', 'Data pendaftar #' . $id . ' dihapus.');
setAdminFlash('success', 'Data pendaftar berhasil dihapus.');
redirectAdmin('pendaftar/index.php');
