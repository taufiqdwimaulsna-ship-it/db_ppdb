<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
$adminUser = requireAdmin(['superadmin']);
$pageTitle = 'Manajemen Admin';
$activePage = 'manajemen';
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'create') {
        $name = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $role = (string) ($_POST['role'] ?? 'admin');
        if ($name === '' || strlen($name) > 100) $errors[] = 'Nama wajib diisi dan maksimal 100 karakter.';
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) $errors[] = 'Username tidak valid.';
        if (strlen($password) < 12 || strlen($password) > 72) $errors[] = 'Password harus terdiri dari 12–72 karakter.';
        if (!in_array($role, ['admin', 'superadmin'], true)) $errors[] = 'Role akun tidak valid.';
        if (!$errors) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO admin (nama_lengkap, username, password_hash, role, status) VALUES (?, ?, ?, ?, 'aktif')");
            if (!$stmt) {
                error_log('Unable to prepare admin creation: ' . $conn->error);
                http_response_code(500);
                exit('Akun administrator gagal dibuat.');
            }
            $stmt->bind_param('ssss', $name, $username, $hash, $role);
            if (!$stmt->execute()) {
                if ($stmt->errno === 1062) $errors[] = 'Username sudah digunakan.';
                else {
                    error_log('Unable to create administrator: ' . $stmt->error);
                    http_response_code(500);
                    exit('Akun administrator gagal dibuat.');
                }
            } else {
                $newId = $stmt->insert_id;
                logAdminActivity($conn, (int) $adminUser['id'], 'admin_create', 'Akun ' . $role . ' baru dibuat (ID #' . $newId . ').');
                $success = true;
            }
            $stmt->close();
        }
    } elseif ($action === 'toggle') {
        $targetId = filter_var($_POST['admin_id'] ?? null, FILTER_VALIDATE_INT);
        $newStatus = (string) ($_POST['status'] ?? '');
        if (!$targetId || $targetId < 1 || !in_array($newStatus, ['aktif', 'nonaktif'], true)) $errors[] = 'Perubahan status akun tidak valid.';
        elseif ($targetId === (int) $adminUser['id']) $errors[] = 'Akun yang sedang digunakan tidak dapat dinonaktifkan.';
        else {
            $targetStmt = $conn->prepare('SELECT role, status FROM admin WHERE id = ? LIMIT 1');
            if (!$targetStmt) {
                error_log('Unable to prepare admin status check: ' . $conn->error);
                http_response_code(500);
                exit('Status akun gagal diperbarui.');
            }
            $targetStmt->bind_param('i', $targetId);
            if (!$targetStmt->execute()) {
                error_log('Unable to query administrator status: ' . $targetStmt->error);
                $targetStmt->close();
                http_response_code(500);
                exit('Status akun gagal diperbarui.');
            }
            $target = $targetStmt->get_result()->fetch_assoc();
            $targetStmt->close();
            if (!$target) $errors[] = 'Akun admin tidak ditemukan.';
            elseif ($target['role'] === 'superadmin' && $newStatus === 'nonaktif') {
                $activeSuperadmins = $conn->query("SELECT COUNT(*) AS total FROM admin WHERE role = 'superadmin' AND status = 'aktif'");
                if (!$activeSuperadmins) {
                    error_log('Unable to count active superadmins: ' . $conn->error);
                    http_response_code(500);
                    exit('Status akun gagal diperbarui.');
                }
                if ((int) $activeSuperadmins->fetch_assoc()['total'] <= 1) $errors[] = 'Superadmin aktif terakhir tidak dapat dinonaktifkan.';
            }
            if (!$errors) {
                $update = $conn->prepare('UPDATE admin SET status = ? WHERE id = ?');
                if (!$update) {
                    error_log('Unable to prepare admin status update: ' . $conn->error);
                    http_response_code(500);
                    exit('Status akun gagal diperbarui.');
                }
                $update->bind_param('si', $newStatus, $targetId);
                if (!$update->execute()) {
                    error_log('Unable to update admin status: ' . $update->error);
                    http_response_code(500);
                    exit('Status akun gagal diperbarui.');
                }
                $update->close();
                logAdminActivity($conn, (int) $adminUser['id'], 'admin_status', 'Status akun admin #' . $targetId . ' diubah menjadi ' . $newStatus . '.');
                $success = true;
            }
        }
    } else {
        $errors[] = 'Tindakan tidak dikenal.';
    }
}

$result = $conn->query('SELECT id, nama_lengkap, username, role, status, created_at, last_login_at FROM admin ORDER BY role = "superadmin" DESC, nama_lengkap ASC');
if (!$result) {
    error_log('Unable to load administrator accounts: ' . $conn->error);
    http_response_code(500);
    exit('Daftar administrator gagal dimuat.');
}
$admins = [];
while ($row = $result->fetch_assoc()) $admins[] = $row;
?>
<?php require __DIR__ . '/../includes/header.php'; ?>
<section class="page-heading"><div><span class="heading-eyebrow">AKSES SISTEM · SUPERADMIN</span><h1>Manajemen Admin</h1><p>Buat akun administrator dan atur status aksesnya.</p></div></section>
<?php if ($success): ?><div class="admin-alert alert-success"><i class="bi bi-check-circle"></i><span>Perubahan akun administrator berhasil disimpan.</span></div><?php endif; ?>
<?php foreach ($errors as $error): ?><div class="admin-alert alert-danger"><i class="bi bi-exclamation-circle"></i><span><?php echo e($error); ?></span></div><?php endforeach; ?>
<div class="dashboard-bottom-grid">
    <section class="admin-panel">
        <div class="panel-heading"><div><h2>Akun Administrator</h2><p><?php echo count($admins); ?> akun terdaftar</p></div></div>
        <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Nama</th><th>Username</th><th>Role</th><th>Status</th><th>Login Terakhir</th><th>Aksi</th></tr></thead><tbody>
        <?php foreach ($admins as $admin): ?><tr>
            <td><span class="table-primary-text"><?php echo e($admin['nama_lengkap']); ?></span><span class="table-secondary-text">Dibuat <?php echo e(date('d M Y', strtotime($admin['created_at']))); ?></span></td>
            <td><?php echo e($admin['username']); ?></td><td><?php echo e(ucfirst($admin['role'])); ?></td>
            <td><span class="status-badge <?php echo $admin['status'] === 'aktif' ? 'status-accepted' : 'status-rejected'; ?>"><?php echo e(ucfirst($admin['status'])); ?></span></td>
            <td><?php echo $admin['last_login_at'] ? e(date('d M Y, H:i', strtotime($admin['last_login_at']))) : 'Belum pernah'; ?></td>
            <td><div class="admin-account-actions"><a class="admin-btn admin-btn-light admin-btn-sm" href="edit.php?id=<?php echo (int) $admin['id']; ?>"><i class="bi bi-pencil-square"></i> Edit</a><?php if ((int) $admin['id'] !== (int) $adminUser['id']): ?><form method="post" action="index.php" data-confirm="Ubah status akun <?php echo e($admin['username']); ?> menjadi <?php echo $admin['status'] === 'aktif' ? 'nonaktif' : 'aktif'; ?>?"><?php echo csrfField(); ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="admin_id" value="<?php echo (int) $admin['id']; ?>"><input type="hidden" name="status" value="<?php echo $admin['status'] === 'aktif' ? 'nonaktif' : 'aktif'; ?>"><button class="admin-btn admin-btn-light admin-btn-sm" type="submit"><?php echo $admin['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan'; ?></button></form><?php endif; ?></div></td>
        </tr><?php endforeach; ?>
        </tbody></table></div>
    </section>
    <section class="admin-panel">
        <div class="panel-heading"><div><h2>Tambah Admin</h2><p>Buat akun dengan peran administrator.</p></div></div>
        <div class="panel-body"><form method="post" action="index.php">
            <?php echo csrfField(); ?><input type="hidden" name="action" value="create">
            <div class="admin-field" style="margin-bottom:13px"><label class="admin-label" for="nama_lengkap">Nama Lengkap</label><input class="admin-input" id="nama_lengkap" name="nama_lengkap" maxlength="100" required></div>
            <div class="admin-field" style="margin-bottom:13px"><label class="admin-label" for="username">Username</label><input class="admin-input" id="username" name="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}" required></div>
            <div class="admin-field" style="margin-bottom:13px"><label class="admin-label" for="role">Role</label><select class="admin-select" id="role" name="role" required><option value="admin">Admin</option><option value="superadmin">Superadmin</option></select><small class="form-help">Superadmin memiliki akses penuh ke akun administrator.</small></div>
            <div class="admin-field"><label class="admin-label" for="password">Password Awal</label><input class="admin-input" id="password" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required><small class="form-help">12–72 karakter. Sampaikan melalui saluran aman dan minta admin menggantinya saat mulai mengakses.</small></div>
            <div class="admin-form-actions"><button class="admin-btn admin-btn-primary" type="submit"><i class="bi bi-person-plus"></i> Buat Akun Admin</button></div>
        </form></div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
