<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
$adminUser = requireAdmin();
$pageTitle = 'Pengaturan Akun';
$activePage = 'akun';
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    $name = trim((string) ($_POST['nama_lengkap'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($name === '' || strlen($name) > 100) $errors[] = 'Nama wajib diisi dan maksimal 100 karakter.';
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) $errors[] = 'Username harus 3–50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau strip.';
    if ($currentPassword === '') $errors[] = 'Masukkan password saat ini untuk mengonfirmasi perubahan.';
    if ($newPassword !== '' && (strlen($newPassword) < 12 || strlen($newPassword) > 72)) $errors[] = 'Password baru harus terdiri dari 12–72 karakter.';
    if ($newPassword !== $confirmPassword) $errors[] = 'Konfirmasi password baru tidak cocok.';

    $passwordStmt = $conn->prepare('SELECT password_hash FROM admin WHERE id = ? LIMIT 1');
    if (!$passwordStmt) {
        error_log('Unable to prepare administrator account check: ' . $conn->error);
        http_response_code(500);
        exit('Pengaturan akun gagal diproses.');
    }
    $adminId = (int) $adminUser['id'];
    $passwordStmt->bind_param('i', $adminId);
    $passwordStmt->execute();
    $passwordRow = $passwordStmt->get_result()->fetch_assoc();
    $passwordStmt->close();
    if (!$passwordRow || !password_verify($currentPassword, $passwordRow['password_hash'])) $errors[] = 'Password saat ini tidak sesuai.';

    if (!$errors) {
        $check = $conn->prepare('SELECT id FROM admin WHERE username = ? AND id <> ? LIMIT 1');
        if (!$check) {
            error_log('Unable to prepare administrator username check: ' . $conn->error);
            http_response_code(500);
            exit('Pengaturan akun gagal diproses.');
        }
        $check->bind_param('si', $username, $adminId);
        $check->execute();
        $duplicate = $check->get_result()->fetch_assoc();
        $check->close();
        if ($duplicate) $errors[] = 'Username sudah digunakan oleh akun lain.';
    }

    if (!$errors) {
        if ($newPassword !== '') {
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $update = $conn->prepare('UPDATE admin SET nama_lengkap = ?, username = ?, password_hash = ? WHERE id = ?');
            if ($update) $update->bind_param('sssi', $name, $username, $passwordHash, $adminId);
        } else {
            $update = $conn->prepare('UPDATE admin SET nama_lengkap = ?, username = ? WHERE id = ?');
            if ($update) $update->bind_param('ssi', $name, $username, $adminId);
        }
        if (!$update) {
            error_log('Unable to prepare administrator account update: ' . $conn->error);
            http_response_code(500);
            exit('Pengaturan akun gagal disimpan.');
        }
        if (!$update->execute()) {
            if ($update->errno === 1062) $errors[] = 'Username sudah digunakan oleh akun lain.';
            else {
                error_log('Unable to update administrator account: ' . $update->error);
                http_response_code(500);
                exit('Pengaturan akun gagal disimpan.');
            }
        } else {
            $success = true;
            $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
            logAdminActivity($conn, $adminId, 'account_update', 'Pengaturan akun administrator diperbarui.');
            $adminUser['nama_lengkap'] = $name;
            $adminUser['username'] = $username;
        }
        $update->close();
    }
} else {
    $name = $adminUser['nama_lengkap'];
    $username = $adminUser['username'];
}
?>
<?php require __DIR__ . '/includes/header.php'; ?>
<section class="page-heading"><div><span class="heading-eyebrow">KEAMANAN DAN IDENTITAS</span><h1>Pengaturan Akun</h1><p>Perbarui nama, username, dan password login administrator.</p></div></section>
<?php if ($success): ?><div class="admin-alert alert-success"><i class="bi bi-check-circle"></i><span>Pengaturan akun berhasil diperbarui.</span></div><?php endif; ?>
<?php foreach ($errors as $error): ?><div class="admin-alert alert-danger"><i class="bi bi-exclamation-circle"></i><span><?php echo e($error); ?></span></div><?php endforeach; ?>
<section class="admin-panel" style="max-width:760px">
    <div class="panel-heading"><div><h2>Informasi Login</h2><p>Masukkan password saat ini untuk menyimpan perubahan.</p></div></div>
    <div class="panel-body"><form method="post" action="pengaturan-akun.php">
        <?php echo csrfField(); ?>
        <div class="admin-form-grid">
            <div class="admin-field"><label class="admin-label" for="nama_lengkap">Nama Lengkap</label><input class="admin-input" id="nama_lengkap" name="nama_lengkap" maxlength="100" required value="<?php echo e($name); ?>"></div>
            <div class="admin-field"><label class="admin-label" for="username">Username</label><input class="admin-input" id="username" name="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}" required value="<?php echo e($username); ?>"><small class="form-help">3–50 karakter: huruf, angka, titik, garis bawah, atau strip.</small></div>
            <div class="admin-field admin-field-full"><label class="admin-label" for="current_password">Password Saat Ini</label><input class="admin-input" id="current_password" name="current_password" type="password" autocomplete="current-password" required></div>
            <div class="admin-field"><label class="admin-label" for="new_password">Password Baru (opsional)</label><input class="admin-input" id="new_password" name="new_password" type="password" minlength="12" maxlength="72" autocomplete="new-password"><small class="form-help">Gunakan 12–72 karakter. Kosongkan jika tidak ingin mengganti.</small></div>
            <div class="admin-field"><label class="admin-label" for="confirm_password">Konfirmasi Password Baru</label><input class="admin-input" id="confirm_password" name="confirm_password" type="password" autocomplete="new-password"></div>
        </div>
        <div class="admin-form-actions"><button class="admin-btn admin-btn-primary" type="submit"><i class="bi bi-shield-check"></i> Simpan Pengaturan</button></div>
    </form></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
