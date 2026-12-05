<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Tidak ditemukan.');
}

require_once __DIR__ . '/../config/koneksi.php';

$lockResult = $conn->query("SELECT GET_LOCK('db_ppdb_first_superadmin', 10) AS lock_acquired");
$lockRow = $lockResult ? $lockResult->fetch_assoc() : null;
if (!$lockRow || (int) $lockRow['lock_acquired'] !== 1) {
    fwrite(STDERR, "Tidak dapat mengunci proses setup. Coba kembali.\n");
    exit(1);
}

$result = $conn->query("SELECT COUNT(*) AS total FROM admin WHERE role = 'superadmin'");
if (!$result) {
    fwrite(STDERR, "Tabel admin belum siap. Jalankan database/admin_migration.sql terlebih dahulu.\n");
    $conn->query("SELECT RELEASE_LOCK('db_ppdb_first_superadmin')");
    exit(1);
}

if ((int) $result->fetch_assoc()['total'] > 0) {
    fwrite(STDERR, "Superadmin sudah tersedia; setup pertama tidak dapat dijalankan ulang.\n");
    $conn->query("SELECT RELEASE_LOCK('db_ppdb_first_superadmin')");
    exit(1);
}

fwrite(STDOUT, "Nama lengkap superadmin: ");
$namaLengkap = trim((string) fgets(STDIN));
fwrite(STDOUT, "Username (3-50 karakter: huruf, angka, titik, garis bawah, atau strip): ");
$username = trim((string) fgets(STDIN));

if ($namaLengkap === '' || strlen($namaLengkap) > 100 ||
    !preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
    fwrite(STDERR, "Nama atau username tidak valid.\n");
    $conn->query("SELECT RELEASE_LOCK('db_ppdb_first_superadmin')");
    exit(1);
}

$password = bin2hex(random_bytes(24));
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO admin (nama_lengkap, username, password_hash, role, status) VALUES (?, ?, ?, 'superadmin', 'aktif')");
if (!$stmt) {
    fwrite(STDERR, "Gagal menyiapkan pembuatan akun. Periksa error log PHP.\n");
    error_log('Unable to prepare first superadmin creation: ' . $conn->error);
    $conn->query("SELECT RELEASE_LOCK('db_ppdb_first_superadmin')");
    exit(1);
}

$stmt->bind_param('sss', $namaLengkap, $username, $passwordHash);
if (!$stmt->execute()) {
    fwrite(STDERR, "Akun tidak berhasil dibuat. Pastikan username belum dipakai.\n");
    error_log('Unable to create first superadmin: ' . $stmt->error);
    $stmt->close();
    $conn->query("SELECT RELEASE_LOCK('db_ppdb_first_superadmin')");
    exit(1);
}

$stmt->close();
$conn->query("SELECT RELEASE_LOCK('db_ppdb_first_superadmin')");
fwrite(STDOUT, "\nAkun superadmin berhasil dibuat.\nUsername: " . $username . "\nPassword awal (ditampilkan satu kali): " . $password . "\nSegera login dan ganti password melalui Pengaturan Akun.\n");
