<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: formulir.php');
    exit;
}

require_once __DIR__ . '/config/koneksi.php';

function tampilkanKesalahanDatabase($data) {
    error_log('PPDB database operation failed.');
    $_SESSION['form_errors'] = ['Pendaftaran gagal diproses karena kendala database. Silakan coba kembali.'];
    $_SESSION['old_input'] = $data;
    header('Location: formulir.php');
    exit;
}

$fields = [
    'nama_lengkap',
    'nisn',
    'tempat_lahir',
    'tanggal_lahir',
    'jenis_kelamin',
    'alamat',
    'asal_sekolah',
    'no_hp',
    'jurusan',
];

$data = [];
foreach ($fields as $field) {
    $data[$field] = trim((string) ($_POST[$field] ?? ''));
}

$errors = [];

foreach ($fields as $field) {
    if ($data[$field] === '') {
        $errors[] = 'Semua sembilan data wajib diisi.';
        break;
    }
}

if (strlen($data['nama_lengkap']) > 100) {
    $errors[] = 'Nama lengkap maksimal 100 karakter.';
}
if (!preg_match('/^\d{10}$/', $data['nisn'])) {
    $errors[] = 'NISN harus tepat 10 digit angka.';
}
if (strlen($data['tempat_lahir']) > 50) {
    $errors[] = 'Tempat lahir maksimal 50 karakter.';
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['tanggal_lahir'])) {
    $errors[] = 'Tanggal lahir tidak valid.';
} else {
    [$tahun, $bulan, $hari] = array_map('intval', explode('-', $data['tanggal_lahir']));
    if (!checkdate($bulan, $hari, $tahun)) {
        $errors[] = 'Tanggal lahir tidak valid.';
    }
}
if (!in_array($data['jenis_kelamin'], ['Laki-laki', 'Perempuan'], true)) {
    $errors[] = 'Jenis kelamin hanya boleh Laki-laki atau Perempuan.';
}
if (strlen($data['asal_sekolah']) > 100) {
    $errors[] = 'Asal sekolah maksimal 100 karakter.';
}
if (!preg_match('/^\d{10,15}$/', $data['no_hp'])) {
    $errors[] = 'Nomor HP harus 10 sampai 15 digit angka.';
}
if (!in_array($data['jurusan'], ['RPL', 'TKJ'], true)) {
    $errors[] = 'Jurusan hanya boleh RPL atau TKJ.';
}

if ($errors) {
    $_SESSION['form_errors'] = array_values(array_unique($errors));
    $_SESSION['old_input'] = $data;
    header('Location: formulir.php');
    exit;
}

$stmt = $conn->prepare('SELECT id FROM pendaftaran WHERE nisn = ? LIMIT 1');
if (!$stmt) {
    tampilkanKesalahanDatabase($data);
}
$stmt->bind_param('s', $data['nisn']);
if (!$stmt->execute()) {
    $stmt->close();
    tampilkanKesalahanDatabase($data);
}
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->close();
    $_SESSION['form_errors'] = ['NISN sudah terdaftar. Gunakan NISN yang berbeda.'];
    $_SESSION['old_input'] = $data;
    header('Location: formulir.php');
    exit;
}
$stmt->close();

$sql = 'INSERT INTO pendaftaran
        (nama_lengkap, nisn, tempat_lahir, tanggal_lahir, jenis_kelamin, alamat, asal_sekolah, no_hp, jurusan)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)';
$stmt = $conn->prepare($sql);
if (!$stmt) {
    tampilkanKesalahanDatabase($data);
}
$stmt->bind_param(
    'sssssssss',
    $data['nama_lengkap'],
    $data['nisn'],
    $data['tempat_lahir'],
    $data['tanggal_lahir'],
    $data['jenis_kelamin'],
    $data['alamat'],
    $data['asal_sekolah'],
    $data['no_hp'],
    $data['jurusan']
);

if (!$stmt->execute()) {
    $errorNumber = $stmt->errno;
    error_log('PPDB INSERT failed with MySQL error ' . $errorNumber . ': ' . $stmt->error);
    if ($errorNumber === 1062) {
        $_SESSION['form_errors'] = ['NISN sudah terdaftar. Gunakan NISN yang berbeda.'];
    } else {
        $_SESSION['form_errors'] = ['Pendaftaran gagal disimpan karena kendala database. Silakan coba kembali.'];
    }
    $_SESSION['old_input'] = $data;
    $stmt->close();
    $conn->close();
    header('Location: formulir.php');
    exit;
}

$pendaftaranId = $stmt->insert_id;
$stmt->close();
$conn->close();

$_SESSION['pendaftaran_id'] = (int) $pendaftaranId;
header('Location: hasil.php');
exit;
