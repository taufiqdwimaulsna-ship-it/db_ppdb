<?php
require_once __DIR__ . '/includes/functions.php';

if (!empty($_SESSION['admin_id'])) {
    redirectAdmin('dashboard.php');
}

$errorMessage = '';
$noticeMessage = '';
if (isset($_GET['expired'])) {
    $noticeMessage = 'Sesi berakhir karena tidak ada aktivitas. Silakan login kembali.';
} elseif (isset($_GET['disabled'])) {
    $noticeMessage = 'Akun ini tidak aktif. Hubungi superadmin untuk bantuan.';
}

$rememberedUsername = isset($_COOKIE['ppdb_admin_username']) && is_string($_COOKIE['ppdb_admin_username'])
    ? htmlspecialchars($_COOKIE['ppdb_admin_username'], ENT_QUOTES, 'UTF-8')
    : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $rememberUsername = isset($_POST['remember_username']);
    $usernameNorm = strtolower($username);
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $ipHash = hash('sha256', $ip . '|ppdb-admin');

    if ($username === '' || strlen($username) > 50 || $password === '' || strlen($password) > 72) {
        $errorMessage = 'Masukkan username dan password yang valid.';
    } else {
        $attemptStmt = $conn->prepare('SELECT attempts, window_started_at, locked_until FROM admin_login_attempts WHERE username_norm = ? AND ip_hash = ? LIMIT 1');
        if (!$attemptStmt) {
            error_log('Unable to prepare administrator login limit check: ' . $conn->error);
            http_response_code(500);
            exit('Login tidak dapat diproses saat ini.');
        }
        $attemptStmt->bind_param('ss', $usernameNorm, $ipHash);
        if (!$attemptStmt->execute()) {
            error_log('Unable to check administrator login limits: ' . $attemptStmt->error);
            $attemptStmt->close();
            http_response_code(500);
            exit('Login tidak dapat diproses saat ini.');
        }
        $attempt = $attemptStmt->get_result()->fetch_assoc();
        $attemptStmt->close();

        if ($attempt && !empty($attempt['locked_until']) && strtotime($attempt['locked_until']) > time()) {
            $waitMinutes = max(1, (int) ceil((strtotime($attempt['locked_until']) - time()) / 60));
            $errorMessage = 'Terlalu banyak percobaan login. Coba kembali dalam sekitar ' . $waitMinutes . ' menit.';
        } else {
            $lookup = $conn->prepare('SELECT id, nama_lengkap, username, password_hash, role, status FROM admin WHERE username = ? LIMIT 1');
            if (!$lookup) {
                error_log('Unable to prepare administrator login lookup: ' . $conn->error);
                http_response_code(500);
                exit('Login tidak dapat diproses saat ini.');
            }
            $lookup->bind_param('s', $username);
            if (!$lookup->execute()) {
                error_log('Unable to query administrator login: ' . $lookup->error);
                $lookup->close();
                http_response_code(500);
                exit('Login tidak dapat diproses saat ini.');
            }
            $admin = $lookup->get_result()->fetch_assoc();
            $lookup->close();

            $validPassword = $admin
                ? password_verify($password, $admin['password_hash'])
                : password_verify($password, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');

            if (!$admin || !$validPassword) {
                $withinWindow = $attempt && strtotime($attempt['window_started_at']) > time() - 900;
                $attemptCount = $withinWindow ? (int) $attempt['attempts'] + 1 : 1;
                $windowStarted = $withinWindow ? $attempt['window_started_at'] : date('Y-m-d H:i:s');
                $lockedUntil = $attemptCount >= 5 ? date('Y-m-d H:i:s', time() + 900) : null;

                $recordAttempt = $conn->prepare(
                    'INSERT INTO admin_login_attempts (username_norm, ip_hash, attempts, window_started_at, locked_until)
                     VALUES (?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE attempts = VALUES(attempts), window_started_at = VALUES(window_started_at), locked_until = VALUES(locked_until)'
                );
                if (!$recordAttempt) {
                    error_log('Unable to prepare administrator login attempt update: ' . $conn->error);
                    http_response_code(500);
                    exit('Login tidak dapat diproses saat ini.');
                }
                $recordAttempt->bind_param('ssiss', $usernameNorm, $ipHash, $attemptCount, $windowStarted, $lockedUntil);
                if (!$recordAttempt->execute()) {
                    error_log('Unable to record administrator login attempt: ' . $recordAttempt->error);
                    $recordAttempt->close();
                    http_response_code(500);
                    exit('Login tidak dapat diproses saat ini.');
                }
                $recordAttempt->close();

                $errorMessage = $attemptCount >= 5
                    ? 'Terlalu banyak percobaan login. Akun sementara ditahan selama 15 menit.'
                    : 'Username atau password tidak sesuai.';
            } elseif ($admin['status'] !== 'aktif') {
                logAdminActivity($conn, (int) $admin['id'], 'login_denied', 'Login ditolak karena akun berstatus nonaktif.');
                $errorMessage = 'Akun admin ini tidak aktif. Hubungi superadmin untuk bantuan.';
            } else {
                $deleteAttempts = $conn->prepare('DELETE FROM admin_login_attempts WHERE username_norm = ? AND ip_hash = ?');
                if ($deleteAttempts) {
                    $deleteAttempts->bind_param('ss', $usernameNorm, $ipHash);
                    if (!$deleteAttempts->execute()) {
                        error_log('Unable to clear administrator login attempts: ' . $deleteAttempts->error);
                    }
                    $deleteAttempts->close();
                } else {
                    error_log('Unable to prepare administrator login attempt cleanup: ' . $conn->error);
                }

                if (!session_regenerate_id(true)) {
                    error_log('Unable to regenerate administrator session identifier after login.');
                    http_response_code(500);
                    exit('Login tidak dapat diproses saat ini.');
                }
                $_SESSION['admin_id'] = (int) $admin['id'];
                $_SESSION['admin_last_activity'] = time();
                $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));

                $updateLogin = $conn->prepare('UPDATE admin SET last_login_at = NOW() WHERE id = ?');
                if ($updateLogin) {
                    $adminId = (int) $admin['id'];
                    $updateLogin->bind_param('i', $adminId);
                    if (!$updateLogin->execute()) {
                        error_log('Unable to update administrator last login: ' . $updateLogin->error);
                    }
                    $updateLogin->close();
                } else {
                    error_log('Unable to prepare administrator last login update: ' . $conn->error);
                }
                logAdminActivity($conn, (int) $admin['id'], 'login', 'Administrator berhasil login.');

                $cookiePath = adminBaseUrl() . '/';
                if ($rememberUsername) {
                    setcookie('ppdb_admin_username', $username, [
                        'expires' => time() + (30 * 24 * 60 * 60),
                        'path' => $cookiePath,
                        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);
                } elseif (isset($_COOKIE['ppdb_admin_username'])) {
                    setcookie('ppdb_admin_username', '', [
                        'expires' => time() - 3600,
                        'path' => $cookiePath,
                        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);
                }

                redirectAdmin('dashboard.php');
            }
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f172a">
    <title>Login Admin | PPDB SMK PGRI 2 Ponorogo</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?php echo e(adminBaseUrl('assets/css/admin.css?v=20261205-3')); ?>" rel="stylesheet">
</head>
<body class="admin-login-page">
    <main class="login-layout">
        <section class="login-aside">
            <a class="admin-brand" href="../index.php">
                <span class="admin-brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
                <span><strong>SMK PGRI 2</strong><small>PONOROGO · PPDB</small></span>
            </a>
            <div class="login-aside-content">
                <span class="admin-eyebrow"><i class="bi bi-shield-lock"></i> ADMINISTRATION PORTAL</span>
                <h1>Setiap langkah pendidikan, <em>terkelola dengan baik.</em></h1>
                <p>Ruang kerja administrator PPDB SMK PGRI 2 Ponorogo untuk mengelola pendaftaran dengan aman dan terarah.</p>
            </div>
            <div class="login-aside-bottom"><span>PPDB · PONOROGO</span><span>© <?php echo date('Y'); ?> SMK PGRI 2</span></div>
            <div class="login-orbit login-orbit-one"></div><div class="login-orbit login-orbit-two"></div>
        </section>
        <section class="login-main">
            <div class="login-card">
                <div class="login-card-icon"><i class="bi bi-person-lock"></i></div>
                <span class="admin-eyebrow">PANEL ADMINISTRASI</span>
                <h2>Admin PPDB</h2>
                <p class="login-description">Masuk ke Panel Administrasi PPDB</p>

                <?php if ($noticeMessage !== ''): ?>
                    <div class="admin-alert alert-info"><i class="bi bi-info-circle"></i><span><?php echo e($noticeMessage); ?></span></div>
                <?php endif; ?>
                <?php if ($errorMessage !== ''): ?>
                    <div class="admin-alert alert-danger"><i class="bi bi-exclamation-circle"></i><span><?php echo e($errorMessage); ?></span></div>
                <?php endif; ?>

                <form method="post" action="login.php" class="admin-form login-form" novalidate>
                    <?php echo csrfField(); ?>
                    <label class="admin-label" for="username">Username</label>
                    <div class="admin-input-wrap"><i class="bi bi-person"></i><input id="username" name="username" type="text" maxlength="50" autocomplete="username" required value="<?php echo $rememberedUsername; ?>" placeholder="Masukkan username"></div>
                    <label class="admin-label" for="password">Password</label>
                    <div class="admin-input-wrap"><i class="bi bi-lock"></i><input id="password" name="password" type="password" maxlength="72" autocomplete="current-password" required placeholder="Masukkan password"><button class="password-toggle" type="button" aria-label="Tampilkan password" data-password-toggle><i class="bi bi-eye"></i></button></div>
                    <label class="admin-check"><input type="checkbox" name="remember_username" <?php echo $rememberedUsername !== '' ? 'checked' : ''; ?>><span>Ingat username di perangkat ini</span></label>
                    <button class="admin-btn admin-btn-primary login-submit" type="submit">Login <i class="bi bi-arrow-right"></i></button>
                </form>
                <a class="login-back-link" href="../index.php"><i class="bi bi-arrow-left"></i> Kembali ke website PPDB</a>
            </div>
            <p class="login-footnote"><i class="bi bi-shield-check"></i> Akses khusus administrator · Aktivitas tercatat</p>
        </section>
    </main>
    <script src="<?php echo e(adminBaseUrl('assets/js/admin.js?v=20261205-3')); ?>"></script>
</body>
</html>
