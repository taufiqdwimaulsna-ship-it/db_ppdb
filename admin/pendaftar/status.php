<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
$adminUser = requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirectAdmin('pendaftar/index.php');
verifyCsrfToken();
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$status = trim((string) ($_POST['status'] ?? ''));
$note = trim((string) ($_POST['catatan'] ?? ''));
if (!$id || $id < 1 || !in_array($status, pendaftaranStatusOptions(), true) || strlen($note) > 5000) {
    setAdminFlash('error', 'Data perubahan status tidak valid.');
    redirectAdmin('pendaftar/index.php');
}

if (!$conn->begin_transaction()) {
    error_log('Unable to start applicant status transaction: ' . $conn->error);
    http_response_code(500);
    exit('Perubahan status gagal diproses.');
}
$currentStmt = $conn->prepare('SELECT status FROM pendaftaran WHERE id = ? FOR UPDATE');
if (!$currentStmt) {
    $conn->rollback();
    error_log('Unable to prepare applicant status update: ' . $conn->error);
    http_response_code(500);
    exit('Perubahan status gagal diproses.');
}
$currentStmt->bind_param('i', $id);
if (!$currentStmt->execute()) {
    $currentStmt->close();
    $conn->rollback();
    http_response_code(500);
    exit('Perubahan status gagal diproses.');
}
$current = $currentStmt->get_result()->fetch_assoc();
$currentStmt->close();
if (!$current) {
    $conn->rollback();
    setAdminFlash('error', 'Data pendaftar tidak ditemukan.');
    redirectAdmin('pendaftar/index.php');
}

$update = $conn->prepare('UPDATE pendaftaran SET status = ?, catatan_verifikasi = ? WHERE id = ?');
$history = $conn->prepare('INSERT INTO pendaftaran_status_history (pendaftaran_id, admin_id, status, catatan) VALUES (?, ?, ?, ?)');
if (!$update || !$history) {
    $conn->rollback();
    error_log('Unable to prepare PPDB status/history update: ' . $conn->error);
    http_response_code(500);
    exit('Perubahan status gagal diproses.');
}
$adminId = (int) $adminUser['id'];
$update->bind_param('ssi', $status, $note, $id);
$ok = $update->execute();
if ($ok && $current['status'] !== $status) {
    $history->bind_param('iiss', $id, $adminId, $status, $note);
    $ok = $history->execute();
}
$update->close();
$history->close();
if (!$ok) {
    $conn->rollback();
    error_log('Unable to save PPDB status/history: ' . $conn->error);
    http_response_code(500);
    exit('Perubahan status gagal disimpan.');
}
if (!$conn->commit()) {
    error_log('Unable to commit applicant status transaction: ' . $conn->error);
    $conn->rollback();
    http_response_code(500);
    exit('Perubahan status gagal disimpan.');
}
logAdminActivity($conn, $adminId, 'applicant_status', 'Status pendaftar #' . $id . ' diubah menjadi ' . $status . '.');
setAdminFlash('success', 'Status pendaftaran berhasil diperbarui.');
redirectAdmin('pendaftar/detail.php?id=' . $id);
