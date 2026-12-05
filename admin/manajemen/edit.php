<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
$adminUser = requireAdmin(['superadmin']);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('ID administrator tidak valid.');
}

$stmt = $conn->prepare('SELECT id, nama_lengkap, username, role, status FROM admin WHERE id = ? LIMIT 1');
if (!$stmt) {
    error_log('Unable to prepare administrator edit form: ' . $conn->error);
    http_response_code(500);
    exit('Data administrator gagal dimuat.');
}
$stmt->bind_param('i', $id);
if (!$stmt->execute()) {
    error_log('Unable to load administrator edit form: ' . $stmt->error);
    $stmt->close();
    http_response_code(500);
    exit('Data administrator gagal dimuat.');
}
$account = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$account) {
    http_response_code(404);
    exit('Akun administrator tidak ditemukan.');
}

$errors = [];
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    $name = trim((string) ($_POST['nama_lengkap'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $role = (string) ($_POST['role'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    if ($name === '' || strlen($name) > 100) $errors[] = 'Nama wajib diisi dan maksimal 100 karakter.';
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) $errors[] = 'Username harus 3–50 karakter dan hanya berisi huruf, angka, titik, garis bawah, atau strip.';
    if (!in_array($role, ['admin', 'superadmin'], true)) $errors[] = 'Role administrator tidak valid.';
    if ($newPassword !== '' && (strlen($newPassword) < 12 || strlen($newPassword) > 72)) $errors[] = 'Password baru harus terdiri dari 12–72 karakter.';
    if ((int) $account['id'] === (int) $adminUser['id'] && $role !== 'superadmin') {
        $errors[] = 'Anda tidak dapat menurunkan role akun yang sedang digunakan.';
    }

    if (!$errors) {
        $check = $conn->prepare('SELECT id FROM admin WHERE username = ? AND id <> ? LIMIT 1');
        if (!$check) {
            error_log('Unable to prepare administrator username check: ' . $conn->error);
            http_response_code(500);
            exit('Perubahan akun gagal diproses.');
        }
        $check->bind_param('si', $username, $id);
        if (!$check->execute()) {
            error_log('Unable to check administrator username: ' . $check->error);
            $check->close();
            http_response_code(500);
            exit('Perubahan akun gagal diproses.');
        }
        $duplicate = $check->get_result()->fetch_assoc();
        $check->close();
        if ($duplicate) $errors[] = 'Username sudah digunakan oleh akun lain.';
    }

    if (!$errors && !$conn->begin_transaction()) {
        error_log('Unable to start administrator role update transaction: ' . $conn->error);
        http_response_code(500);
        exit('Perubahan akun gagal diproses.');
    }

    if (!$errors) {
        $activeSuperadmins = $conn->query("SELECT id FROM admin WHERE role = 'superadmin' AND status = 'aktif' FOR UPDATE");
        if (!$activeSuperadmins) {
            $conn->rollback();
            error_log('Unable to lock active superadmin accounts: ' . $conn->error);
            http_response_code(500);
            exit('Perubahan akun gagal diproses.');
        }
        $activeSuperadminIds = [];
        while ($activeRow = $activeSuperadmins->fetch_assoc()) $activeSuperadminIds[] = (int) $activeRow['id'];
        if ($account['role'] === 'superadmin' && $account['status'] === 'aktif' && $role !== 'superadmin' && count($activeSuperadminIds) <= 1) {
            $conn->rollback();
            $errors[] = 'Superadmin aktif terakhir tidak dapat diturunkan rolenya.';
        }
    }

    if (!$errors) {
        if ($newPassword !== '') {
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $update = $conn->prepare('UPDATE admin SET nama_lengkap = ?, username = ?, role = ?, password_hash = ? WHERE id = ?');
        } else {
            $update = $conn->prepare('UPDATE admin SET nama_lengkap = ?, username = ?, role = ? WHERE id = ?');
        }
        if (!$update) {
            $conn->rollback();
            error_log('Unable to prepare administrator update: ' . $conn->error);
            http_response_code(500);
            exit('Perubahan akun gagal diproses.');
        }
        if ($newPassword !== '') {
            $update->bind_param('ssssi', $name, $username, $role, $passwordHash, $id);
        } else {
            $update->bind_param('sssi', $name, $username, $role, $id);
        }
        if (!$update->execute()) {
            $duplicateUsername = $update->errno === 1062;
            $update->close();
            $conn->rollback();
            if ($duplicateUsername) {
                $errors[] = 'Username sudah digunakan oleh akun lain.';
            } else {
                error_log('Unable to update administrator: ' . $conn->error);
                http_response_code(500);
                exit('Perubahan akun gagal disimpan.');
            }
        } else {
            $update->close();
            if (!$conn->commit()) {
                $conn->rollback();
                error_log('Unable to commit administrator update: ' . $conn->error);
                http_response_code(500);
                exit('Perubahan akun gagal disimpan.');
            }
            logAdminActivity($conn, (int) $adminUser['id'], 'admin_update', 'Akun administrator #' . $id . ' diperbarui.');
            setAdminFlash('success', 'Akun administrator berhasil diperbarui.');
            redirectAdmin('manajemen/index.php');
        }
    }
    $account['nama_lengkap'] = $name;
    $account['username'] = $username;
    $account['role'] = $role;
}

$pageTitle = 'Edit Administrator';
$activePage = 'manajemen';
?>
<?php require __DIR__ . '/../includes/header.php'; ?>
<section class="page-heading">
    <div><span class="heading-eyebrow">MANAJEMEN AKUN</span><h1>Edit Administrator</h1><p>Ubah identitas, role, dan password akun admin.</p></div>
    <a class="admin-btn admin-btn-light" href="index.php"><i class="bi bi-arrow-left"></i> Kembali</a>
</section>
<?php foreach ($errors as $error): ?><div class="admin-alert alert-danger"><i class="bi bi-exclamation-circle"></i><span><?php echo e($error); ?></span></div><?php endforeach; ?>
<section class="admin-panel" style="max-width:760px">
    <div class="panel-heading"><div><h2><?php echo e($account['nama_lengkap']); ?></h2><p>Status akun: <?php echo e(ucfirst($account['status'])); ?></p></div></div>
    <div class="panel-body">
        <form method="post" action="edit.php?id=<?php echo (int) $id; ?>">
            <?php echo csrfField(); ?>
            <div class="admin-form-grid">
                <div class="admin-field"><label class="admin-label" for="nama_lengkap">Nama Lengkap</label><input class="admin-input" id="nama_lengkap" name="nama_lengkap" maxlength="100" required value="<?php echo e($account['nama_lengkap']); ?>"></div>
                <div class="admin-field"><label class="admin-label" for="username">Username</label><input class="admin-input" id="username" name="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}" required value="<?php echo e($account['username']); ?>"></div>
                <div class="admin-field"><label class="admin-label" for="role">Role</label><select class="admin-select" id="role" name="role" required <?php echo (int) $account['id'] === (int) $adminUser['id'] ? 'disabled' : ''; ?>><option value="admin" <?php echo $account['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option><option value="superadmin" <?php echo $account['role'] === 'superadmin' ? 'selected' : ''; ?>>Superadmin</option></select><?php if ((int) $account['id'] === (int) $adminUser['id']): ?><input type="hidden" name="role" value="superadmin"><small class="form-help">Role akun yang sedang digunakan tidak dapat diturunkan.</small><?php endif; ?></div>
                <div class="admin-field"><label class="admin-label" for="new_password">Password Baru (opsional)</label><input class="admin-input" id="new_password" name="new_password" type="password" minlength="12" maxlength="72" autocomplete="new-password"><small class="form-help">Kosongkan jika tidak ingin mereset password. Minimal 12 karakter.</small></div>
            </div>
            <div class="admin-form-actions"><a class="admin-btn admin-btn-light" href="index.php">Batal</a><button type="submit" class="admin-btn admin-btn-primary"><i class="bi bi-check2"></i> Simpan Perubahan</button></div>
        </form>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
