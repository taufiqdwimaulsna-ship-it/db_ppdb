<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
$adminUser = requireAdmin();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('ID pendaftar tidak valid.');
}
$stmt = $conn->prepare('SELECT id, nama_lengkap, nisn, tempat_lahir, tanggal_lahir, jenis_kelamin, alamat, asal_sekolah, no_hp, jurusan FROM pendaftaran WHERE id = ? LIMIT 1');
if (!$stmt) {
    error_log('Unable to prepare applicant edit form: ' . $conn->error);
    http_response_code(500);
    exit('Data pendaftar gagal dimuat.');
}
$stmt->bind_param('i', $id);
if (!$stmt->execute()) {
    error_log('Unable to query applicant edit form: ' . $stmt->error);
    http_response_code(500);
    exit('Data pendaftar gagal dimuat.');
}
$applicant = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$applicant) {
    http_response_code(404);
    exit('Data pendaftar tidak ditemukan.');
}
$errors = [];
$fields = ['nama_lengkap', 'nisn', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'alamat', 'asal_sekolah', 'no_hp', 'jurusan'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    foreach ($fields as $field) $applicant[$field] = trim((string) ($_POST[$field] ?? ''));
    if ($applicant['nama_lengkap'] === '' || strlen($applicant['nama_lengkap']) > 100) $errors[] = 'Nama wajib diisi dan maksimal 100 karakter.';
    if (!preg_match('/^\d{10}$/', $applicant['nisn'])) $errors[] = 'NISN harus tepat 10 digit angka.';
    if ($applicant['tempat_lahir'] === '' || strlen($applicant['tempat_lahir']) > 50) $errors[] = 'Tempat lahir wajib diisi dan maksimal 50 karakter.';
    if (!validateDateValue($applicant['tanggal_lahir'])) $errors[] = 'Tanggal lahir tidak valid.';
    if (!in_array($applicant['jenis_kelamin'], ['Laki-laki', 'Perempuan'], true)) $errors[] = 'Jenis kelamin tidak valid.';
    if ($applicant['alamat'] === '') $errors[] = 'Alamat wajib diisi.';
    if ($applicant['asal_sekolah'] === '' || strlen($applicant['asal_sekolah']) > 100) $errors[] = 'Asal sekolah wajib diisi dan maksimal 100 karakter.';
    if (!preg_match('/^\d{10,15}$/', $applicant['no_hp'])) $errors[] = 'Nomor HP harus terdiri dari 10 sampai 15 digit.';
    if (!in_array($applicant['jurusan'], ['RPL', 'TKJ'], true)) $errors[] = 'Jurusan tidak valid.';

    if (!$errors) {
        $check = $conn->prepare('SELECT id FROM pendaftaran WHERE nisn = ? AND id <> ? LIMIT 1');
        if (!$check) {
            error_log('Unable to prepare NISN uniqueness check: ' . $conn->error);
            http_response_code(500);
            exit('Perubahan data gagal diproses.');
        }
        $check->bind_param('si', $applicant['nisn'], $id);
        if (!$check->execute()) {
            error_log('Unable to check applicant NISN uniqueness: ' . $check->error);
            $check->close();
            http_response_code(500);
            exit('Perubahan data gagal diproses.');
        }
        $duplicate = $check->get_result()->fetch_assoc();
        $check->close();
        if ($duplicate) $errors[] = 'NISN tersebut sudah digunakan pendaftar lain.';
    }

    if (!$errors) {
        $update = $conn->prepare('UPDATE pendaftaran SET nama_lengkap = ?, nisn = ?, tempat_lahir = ?, tanggal_lahir = ?, jenis_kelamin = ?, alamat = ?, asal_sekolah = ?, no_hp = ?, jurusan = ? WHERE id = ?');
        if (!$update) {
            error_log('Unable to prepare applicant edit: ' . $conn->error);
            http_response_code(500);
            exit('Perubahan data gagal diproses.');
        }
        $update->bind_param('sssssssssi', $applicant['nama_lengkap'], $applicant['nisn'], $applicant['tempat_lahir'], $applicant['tanggal_lahir'], $applicant['jenis_kelamin'], $applicant['alamat'], $applicant['asal_sekolah'], $applicant['no_hp'], $applicant['jurusan'], $id);
        if (!$update->execute()) {
            if ($update->errno === 1062) $errors[] = 'NISN tersebut sudah digunakan pendaftar lain.';
            else {
                error_log('Unable to update applicant: ' . $update->error);
                http_response_code(500);
                exit('Perubahan data gagal disimpan.');
            }
        } else {
            $update->close();
            logAdminActivity($conn, (int) $adminUser['id'], 'applicant_update', 'Data pendaftar #' . $id . ' diperbarui.');
            setAdminFlash('success', 'Data pendaftar berhasil diperbarui.');
            redirectAdmin('pendaftar/detail.php?id=' . $id);
        }
        $update->close();
    }
}
$pageTitle = 'Edit Data Pendaftar';
$activePage = 'pendaftar';
?>
<?php require __DIR__ . '/../includes/header.php'; ?>
<section class="page-heading"><div><span class="heading-eyebrow">DATA PENDAFTAR · ID #<?php echo (int) $id; ?></span><h1>Edit Data Pendaftar</h1><p>Periksa kembali perubahan sebelum menyimpan data calon siswa.</p></div><a class="admin-btn admin-btn-light" href="detail.php?id=<?php echo (int) $id; ?>"><i class="bi bi-arrow-left"></i> Kembali ke detail</a></section>
<?php foreach ($errors as $error): ?><div class="admin-alert alert-danger"><i class="bi bi-exclamation-circle"></i><span><?php echo e($error); ?></span></div><?php endforeach; ?>
<section class="admin-panel"><div class="panel-heading"><div><h2>Data Siswa</h2><p>Semua kolom formulir wajib diisi.</p></div></div><div class="panel-body">
    <form method="post" action="edit.php?id=<?php echo (int) $id; ?>">
        <?php echo csrfField(); ?>
        <div class="admin-form-grid">
            <div class="admin-field"><label class="admin-label" for="nama_lengkap">Nama Lengkap</label><input class="admin-input" id="nama_lengkap" name="nama_lengkap" maxlength="100" required value="<?php echo e($applicant['nama_lengkap']); ?>"></div>
            <div class="admin-field"><label class="admin-label" for="nisn">NISN</label><input class="admin-input" id="nisn" name="nisn" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" required value="<?php echo e($applicant['nisn']); ?>"></div>
            <div class="admin-field"><label class="admin-label" for="tempat_lahir">Tempat Lahir</label><input class="admin-input" id="tempat_lahir" name="tempat_lahir" maxlength="50" required value="<?php echo e($applicant['tempat_lahir']); ?>"></div>
            <div class="admin-field"><label class="admin-label" for="tanggal_lahir">Tanggal Lahir</label><input class="admin-input" id="tanggal_lahir" name="tanggal_lahir" type="date" required value="<?php echo e($applicant['tanggal_lahir']); ?>"></div>
            <div class="admin-field"><label class="admin-label" for="jenis_kelamin">Jenis Kelamin</label><select class="admin-select" id="jenis_kelamin" name="jenis_kelamin" required><option value="Laki-laki" <?php echo $applicant['jenis_kelamin'] === 'Laki-laki' ? 'selected' : ''; ?>>Laki-laki</option><option value="Perempuan" <?php echo $applicant['jenis_kelamin'] === 'Perempuan' ? 'selected' : ''; ?>>Perempuan</option></select></div>
            <div class="admin-field"><label class="admin-label" for="no_hp">Nomor HP</label><input class="admin-input" id="no_hp" name="no_hp" inputmode="numeric" pattern="[0-9]{10,15}" maxlength="15" required value="<?php echo e($applicant['no_hp']); ?>"></div>
            <div class="admin-field"><label class="admin-label" for="asal_sekolah">Asal Sekolah</label><input class="admin-input" id="asal_sekolah" name="asal_sekolah" maxlength="100" required value="<?php echo e($applicant['asal_sekolah']); ?>"></div>
            <div class="admin-field"><label class="admin-label" for="jurusan">Jurusan</label><select class="admin-select" id="jurusan" name="jurusan" required><option value="RPL" <?php echo $applicant['jurusan'] === 'RPL' ? 'selected' : ''; ?>>Rekayasa Perangkat Lunak (RPL)</option><option value="TKJ" <?php echo $applicant['jurusan'] === 'TKJ' ? 'selected' : ''; ?>>Teknik Komputer dan Jaringan (TKJ)</option></select></div>
            <div class="admin-field admin-field-full"><label class="admin-label" for="alamat">Alamat</label><textarea class="admin-textarea" id="alamat" name="alamat" required><?php echo e($applicant['alamat']); ?></textarea></div>
        </div>
        <div class="admin-form-actions"><a class="admin-btn admin-btn-light" href="detail.php?id=<?php echo (int) $id; ?>">Batal</a><button type="submit" class="admin-btn admin-btn-primary"><i class="bi bi-check2"></i> Simpan Perubahan</button></div>
    </form>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
