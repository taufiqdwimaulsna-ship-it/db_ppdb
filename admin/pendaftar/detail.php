<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
$adminUser = requireAdmin();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('ID pendaftar tidak valid.');
}

$stmt = $conn->prepare('SELECT * FROM pendaftaran WHERE id = ? LIMIT 1');
if (!$stmt) {
    error_log('Unable to prepare applicant detail: ' . $conn->error);
    http_response_code(500);
    exit('Detail pendaftar gagal dimuat.');
}
$stmt->bind_param('i', $id);
if (!$stmt->execute()) {
    error_log('Unable to query applicant detail: ' . $stmt->error);
    http_response_code(500);
    exit('Detail pendaftar gagal dimuat.');
}
$applicant = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$applicant) {
    http_response_code(404);
    exit('Data pendaftar tidak ditemukan.');
}

$historyStmt = $conn->prepare(
    'SELECT h.status, h.catatan, h.created_at, a.nama_lengkap
     FROM pendaftaran_status_history h LEFT JOIN admin a ON a.id = h.admin_id
     WHERE h.pendaftaran_id = ? ORDER BY h.created_at DESC, h.id DESC LIMIT 20'
);
if (!$historyStmt) {
    error_log('Unable to prepare applicant status history: ' . $conn->error);
    http_response_code(500);
    exit('Riwayat status gagal dimuat.');
}
$historyStmt->bind_param('i', $id);
if (!$historyStmt->execute()) {
    error_log('Unable to query applicant status history: ' . $historyStmt->error);
    $historyStmt->close();
    http_response_code(500);
    exit('Riwayat status gagal dimuat.');
}
$historyResult = $historyStmt->get_result();
$history = [];
while ($entry = $historyResult->fetch_assoc()) $history[] = $entry;
$historyStmt->close();

$pageTitle = 'Detail Pendaftar';
$activePage = 'pendaftar';
?>
<?php require __DIR__ . '/../includes/header.php'; ?>
<section class="page-heading">
    <div><span class="heading-eyebrow">DATA PENDAFTAR · ID #<?php echo (int) $applicant['id']; ?></span><h1><?php echo e($applicant['nama_lengkap']); ?></h1><p>Terdaftar pada <?php echo e(date('d M Y, H:i', strtotime($applicant['tanggal_daftar']))); ?></p></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap"><a class="admin-btn admin-btn-light" href="index.php"><i class="bi bi-arrow-left"></i> Kembali</a><a class="admin-btn admin-btn-primary" href="edit.php?id=<?php echo (int) $id; ?>"><i class="bi bi-pencil-square"></i> Edit Data</a></div>
</section>
<div class="dashboard-bottom-grid">
    <section class="admin-panel">
        <div class="panel-heading"><div><h2>Informasi Calon Siswa</h2><p>Data formulir pendaftaran</p></div><span class="status-badge <?php echo e(statusBadgeClass($applicant['status'])); ?>"><?php echo e(adminStatusLabel($applicant['status'])); ?></span></div>
        <div class="panel-body"><div class="detail-grid">
            <?php
            $details = [
                'NISN' => $applicant['nisn'],
                'Tempat, tanggal lahir' => $applicant['tempat_lahir'] . ', ' . date('d M Y', strtotime($applicant['tanggal_lahir'])),
                'Jenis kelamin' => $applicant['jenis_kelamin'],
                'Nomor HP' => $applicant['no_hp'],
                'Asal sekolah' => $applicant['asal_sekolah'],
                'Jurusan pilihan' => $applicant['jurusan'],
                'Alamat' => $applicant['alamat'],
                'Tanggal pendaftaran' => date('d M Y, H:i', strtotime($applicant['tanggal_daftar'])),
            ];
            foreach ($details as $label => $value):
            ?>
                <div class="detail-item"><span><?php echo e($label); ?></span><strong><?php echo nl2br(e($value)); ?></strong></div>
            <?php endforeach; ?>
        </div></div>
    </section>
    <div style="display:flex;flex-direction:column;gap:18px">
        <section class="admin-panel">
            <div class="panel-heading"><div><h2>Perbarui Status</h2><p>Perubahan status disimpan pada riwayat.</p></div></div>
            <div class="panel-body">
                <form method="post" action="<?php echo e(adminBaseUrl('pendaftar/status.php')); ?>">
                    <?php echo csrfField(); ?><input type="hidden" name="id" value="<?php echo (int) $id; ?>">
                    <div class="admin-field"><label class="admin-label" for="status">Status pendaftaran</label><select class="admin-select" name="status" id="status" required><?php foreach (pendaftaranStatusOptions() as $status): ?><option value="<?php echo e($status); ?>" <?php echo $applicant['status'] === $status ? 'selected' : ''; ?>><?php echo e($status); ?></option><?php endforeach; ?></select></div>
                    <div class="admin-field" style="margin-top:13px"><label class="admin-label" for="catatan">Catatan verifikasi</label><textarea class="admin-textarea" id="catatan" name="catatan" maxlength="5000" placeholder="Catatan untuk riwayat internal (opsional)"><?php echo e($applicant['catatan_verifikasi'] ?? ''); ?></textarea></div>
                    <div class="admin-form-actions"><button class="admin-btn admin-btn-primary" type="submit"><i class="bi bi-check2"></i> Simpan Status</button></div>
                </form>
            </div>
        </section>
        <section class="admin-panel">
            <div class="panel-heading"><div><h2>Riwayat Status</h2><p>Perubahan terbaru pendaftaran ini</p></div></div>
            <?php if (!$history): ?><div class="empty-state">Belum ada riwayat perubahan status.</div><?php else: ?><div class="major-list">
                <?php foreach ($history as $entry): ?><div class="major-row"><span class="major-icon"><i class="bi bi-arrow-repeat"></i></span><span class="major-info"><strong><?php echo e(adminStatusLabel($entry['status'])); ?></strong><small><?php echo e($entry['nama_lengkap'] ?: 'Administrator'); ?> · <?php echo e(date('d M Y, H:i', strtotime($entry['created_at']))); ?><?php if ($entry['catatan']): ?><br><?php echo e($entry['catatan']); ?><?php endif; ?></small></span></div><?php endforeach; ?>
            </div><?php endif; ?>
        </section>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
