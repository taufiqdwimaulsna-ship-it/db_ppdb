<?php
session_start();

if (!isset($_SESSION['pendaftaran_id'])) {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/config/koneksi.php';

$pendaftaranId = (int) $_SESSION['pendaftaran_id'];
$stmt = $conn->prepare('SELECT id, nama_lengkap, nisn, jurusan, tanggal_daftar FROM pendaftaran WHERE id = ? LIMIT 1');
if (!$stmt) {
    error_log('PPDB result query preparation failed: ' . $conn->error);
    http_response_code(500);
    exit('Data pendaftaran gagal dimuat. Silakan coba kembali nanti.');
}
$stmt->bind_param('i', $pendaftaranId);
if (!$stmt->execute()) {
    error_log('PPDB result query failed: ' . $stmt->error);
    $stmt->close();
    $conn->close();
    http_response_code(500);
    exit('Data pendaftaran gagal dimuat. Silakan coba kembali nanti.');
}
$result = $stmt->get_result();
$pendaftaran = $result->fetch_assoc();
$stmt->close();
$conn->close();

if (!$pendaftaran) {
    unset($_SESSION['pendaftaran_id']);
    header('Location: index.php');
    exit;
}

$namaLengkap = htmlspecialchars($pendaftaran['nama_lengkap'], ENT_QUOTES, 'UTF-8');
$nisn = htmlspecialchars($pendaftaran['nisn'], ENT_QUOTES, 'UTF-8');
$jurusan = htmlspecialchars($pendaftaran['jurusan'], ENT_QUOTES, 'UTF-8');
$tanggalDaftar = date('d M Y, H:i', strtotime($pendaftaran['tanggal_daftar']));
$nomorPendaftaran = 'PPDB-' . str_pad((string) $pendaftaran['id'], 6, '0', STR_PAD_LEFT);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#071a33">
    <title>Pendaftaran Berhasil | SMK PGRI 2 Ponorogo</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css?v=20261205" rel="stylesheet">
</head>
<body class="result-page">
    <nav class="navbar site-navbar result-navbar">
        <div class="container">
            <a class="navbar-brand school-brand" href="index.php">
                <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
                <span class="brand-copy"><strong>SMK PGRI 2</strong><small>PONOROGO</small></span>
            </a>
            <a href="logout.php" class="form-back-link"><i class="bi bi-house"></i><span>Kembali ke beranda</span></a>
        </div>
    </nav>
    <main class="result-main section-space">
        <div class="container">
            <div class="result-layout">
                <section class="result-card reveal">
                    <div class="success-icon"><i class="bi bi-check2"></i></div>
                    <span class="result-label">PENDAFTARAN TELAH DITERIMA</span>
                    <h1>Pendaftaran<br><em>Berhasil!</em></h1>
                    <p class="result-message">Terima kasih, <?php echo $namaLengkap; ?>. Data pendaftaranmu telah tersimpan. Simpan bukti ini sebagai referensi.</p>
                    <div class="registration-number"><span>NOMOR PENDAFTARAN</span><strong><?php echo htmlspecialchars($nomorPendaftaran, ENT_QUOTES, 'UTF-8'); ?></strong><i class="bi bi-patch-check-fill"></i></div>
                    <div class="result-details">
                        <div><span>Nama lengkap</span><strong><?php echo $namaLengkap; ?></strong></div>
                        <div><span>NISN</span><strong><?php echo $nisn; ?></strong></div>
                        <div><span>Program keahlian</span><strong><?php echo $jurusan; ?></strong></div>
                        <div><span>Tanggal pendaftaran</span><strong><?php echo htmlspecialchars($tanggalDaftar, ENT_QUOTES, 'UTF-8'); ?></strong></div>
                    </div>
                    <div class="result-actions">
                        <a href="logout.php" class="btn btn-brand btn-lg"><i class="bi bi-house"></i> Kembali ke Beranda</a>
                        <button type="button" class="btn btn-print btn-lg" id="printRegistration"><i class="bi bi-printer"></i> Cetak Bukti</button>
                    </div>
                </section>
                <aside class="result-aside reveal reveal-delay">
                    <span class="aside-note-icon"><i class="bi bi-info-lg"></i></span>
                    <span class="section-kicker">LANGKAH BERIKUTNYA</span>
                    <h2>Simpan bukti pendaftaranmu.</h2>
                    <p>Gunakan nomor pendaftaran di atas sebagai referensi saat menghubungi pihak sekolah terkait PPDB.</p>
                    <div class="result-school-mark"><i class="bi bi-mortarboard-fill"></i><span>SMK PGRI 2<br>PONOROGO</span></div>
                    <span class="result-aside-foot">Terima kasih telah memilih perjalanan belajar bersama kami.</span>
                </aside>
            </div>
        </div>
    </main>
    <footer class="result-footer"><div class="container"><span>&copy; <?php echo date('Y'); ?> SMK PGRI 2 Ponorogo</span><span>Dokumen bukti pendaftaran siswa baru</span></div></footer>
    <script src="assets/js/script.js?v=20261205"></script>
</body>
</html>
