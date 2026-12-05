<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
$adminUser = requireAdmin();
$pageTitle = 'Laporan Pendaftaran';
$activePage = 'laporan';
$dateFrom = trim((string) ($_GET['dari'] ?? ''));
$dateTo = trim((string) ($_GET['sampai'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$majorFilter = trim((string) ($_GET['jurusan'] ?? ''));
$errors = [];
if ($dateFrom !== '' && !validateDateValue($dateFrom)) { $errors[] = 'Tanggal awal tidak valid.'; $dateFrom = ''; }
if ($dateTo !== '' && !validateDateValue($dateTo)) { $errors[] = 'Tanggal akhir tidak valid.'; $dateTo = ''; }
if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) { $errors[] = 'Rentang tanggal tidak valid.'; $dateFrom = ''; $dateTo = ''; }
if ($statusFilter !== '' && !in_array($statusFilter, pendaftaranStatusOptions(), true)) { $errors[] = 'Filter status tidak valid.'; $statusFilter = ''; }
if ($majorFilter !== '' && !in_array($majorFilter, ['RPL', 'TKJ'], true)) { $errors[] = 'Filter jurusan tidak valid.'; $majorFilter = ''; }

$where = [];
$params = [];
$types = '';
if ($dateFrom !== '') { $where[] = 'DATE(tanggal_daftar) >= ?'; $params[] = $dateFrom; $types .= 's'; }
if ($dateTo !== '') { $where[] = 'DATE(tanggal_daftar) <= ?'; $params[] = $dateTo; $types .= 's'; }
if ($statusFilter !== '') { $where[] = 'status = ?'; $params[] = $statusFilter; $types .= 's'; }
if ($majorFilter !== '') { $where[] = 'jurusan = ?'; $params[] = $majorFilter; $types .= 's'; }
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$query = 'SELECT id, nama_lengkap, nisn, tempat_lahir, tanggal_lahir, jenis_kelamin, alamat, asal_sekolah, no_hp, jurusan, status, tanggal_daftar FROM pendaftaran' . $whereSql . ' ORDER BY tanggal_daftar DESC, id DESC';
$stmt = $conn->prepare($query);
if (!$stmt || !bindStatementParams($stmt, $types, $params) || !$stmt->execute()) {
    error_log('Unable to build PPDB report: ' . $conn->error);
    http_response_code(500);
    exit('Laporan gagal dimuat.');
}
$result = $stmt->get_result();
$rows = [];
while ($row = $result->fetch_assoc()) $rows[] = $row;
$stmt->close();
$reportStats = [
    'total' => count($rows),
    'rpl' => 0,
    'tkj' => 0,
    'waiting' => 0,
    'accepted' => 0,
    'rejected' => 0,
];
foreach ($rows as $row) {
    if ($row['jurusan'] === 'RPL') $reportStats['rpl']++;
    if ($row['jurusan'] === 'TKJ') $reportStats['tkj']++;
    if ($row['status'] === 'Menunggu Verifikasi') $reportStats['waiting']++;
    if ($row['status'] === 'Diterima') $reportStats['accepted']++;
    if ($row['status'] === 'Ditolak') $reportStats['rejected']++;
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    logAdminActivity($conn, (int) $adminUser['id'], 'report_export', 'Laporan pendaftaran diekspor ke CSV (' . count($rows) . ' baris).');
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan-ppdb-' . date('Ymd-His') . '.csv"');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    $output = fopen('php://output', 'w');
    if (!$output) {
        http_response_code(500);
        exit('File laporan tidak dapat dibuat.');
    }
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['ID', 'Nama Lengkap', 'NISN', 'Tempat Lahir', 'Tanggal Lahir', 'Jenis Kelamin', 'Alamat', 'Asal Sekolah', 'Nomor HP', 'Jurusan', 'Status', 'Tanggal Daftar']);
    foreach ($rows as $row) {
        fputcsv($output, array_map('csvSafeCell', [
            $row['id'], $row['nama_lengkap'], $row['nisn'], $row['tempat_lahir'],
            $row['tanggal_lahir'], $row['jenis_kelamin'], $row['alamat'],
            $row['asal_sekolah'], $row['no_hp'], $row['jurusan'], $row['status'], $row['tanggal_daftar'],
        ]));
    }
    fclose($output);
    exit;
}
?>
<?php require __DIR__ . '/includes/header.php'; ?>
<section class="page-heading"><div><span class="heading-eyebrow">DATA DAN ANALISIS</span><h1>Laporan Pendaftaran</h1><p>Gunakan filter untuk meninjau pendaftar atau mengunduh laporan CSV.</p></div><div class="heading-actions"><button class="admin-btn admin-btn-light" type="button" data-print><i class="bi bi-printer"></i> Cetak Laporan</button><a class="admin-btn admin-btn-primary" href="?<?php echo e(http_build_query(array_merge($_GET, ['export' => 'csv']))); ?>"><i class="bi bi-file-earmark-arrow-down"></i> Ekspor CSV</a></div></section>
<?php foreach ($errors as $error): ?><div class="admin-alert alert-danger"><i class="bi bi-exclamation-circle"></i><span><?php echo e($error); ?></span></div><?php endforeach; ?>
<section class="stats-grid report-stats-grid" aria-label="Rekap laporan terfilter">
    <article class="stat-card"><div><span class="stat-label">Total Pendaftar</span><strong class="stat-value"><?php echo number_format($reportStats['total']); ?></strong><span class="stat-caption">Sesuai filter aktif</span></div><span class="stat-icon"><i class="bi bi-people"></i></span></article>
    <article class="stat-card"><div><span class="stat-label">Jurusan RPL</span><strong class="stat-value"><?php echo number_format($reportStats['rpl']); ?></strong><span class="stat-caption">Rekayasa Perangkat Lunak</span></div><span class="stat-icon"><i class="bi bi-code-slash"></i></span></article>
    <article class="stat-card"><div><span class="stat-label">Jurusan TKJ</span><strong class="stat-value"><?php echo number_format($reportStats['tkj']); ?></strong><span class="stat-caption">Teknik Komputer dan Jaringan</span></div><span class="stat-icon"><i class="bi bi-router"></i></span></article>
    <article class="stat-card"><div><span class="stat-label">Menunggu Verifikasi</span><strong class="stat-value"><?php echo number_format($reportStats['waiting']); ?></strong><span class="stat-caption">Perlu ditinjau</span></div><span class="stat-icon"><i class="bi bi-hourglass-split"></i></span></article>
    <article class="stat-card"><div><span class="stat-label">Diterima</span><strong class="stat-value"><?php echo number_format($reportStats['accepted']); ?></strong><span class="stat-caption">Lolos seleksi</span></div><span class="stat-icon"><i class="bi bi-patch-check"></i></span></article>
    <article class="stat-card"><div><span class="stat-label">Ditolak</span><strong class="stat-value"><?php echo number_format($reportStats['rejected']); ?></strong><span class="stat-caption">Tidak lolos seleksi</span></div><span class="stat-icon"><i class="bi bi-x-circle"></i></span></article>
</section>
<section class="admin-panel">
    <form class="filter-bar" method="get" action="laporan.php">
        <div class="filter-field"><label for="dari">Dari tanggal</label><input class="admin-input" id="dari" type="date" name="dari" value="<?php echo e($dateFrom); ?>"></div>
        <div class="filter-field"><label for="sampai">Sampai tanggal</label><input class="admin-input" id="sampai" type="date" name="sampai" value="<?php echo e($dateTo); ?>"></div>
        <div class="filter-field"><label for="status">Status</label><select class="admin-select" id="status" name="status"><option value="">Semua status</option><?php foreach (pendaftaranStatusOptions() as $status): ?><option value="<?php echo e($status); ?>" <?php echo $status === $statusFilter ? 'selected' : ''; ?>><?php echo e($status); ?></option><?php endforeach; ?></select></div>
        <div class="filter-field"><label for="jurusan">Jurusan</label><select class="admin-select" id="jurusan" name="jurusan"><option value="">Semua jurusan</option><option value="RPL" <?php echo $majorFilter === 'RPL' ? 'selected' : ''; ?>>RPL</option><option value="TKJ" <?php echo $majorFilter === 'TKJ' ? 'selected' : ''; ?>>TKJ</option></select></div>
        <button class="admin-btn admin-btn-primary" type="submit"><i class="bi bi-funnel"></i> Tampilkan</button>
    </form>
    <div class="panel-heading"><div><h2>Hasil Laporan</h2><p><?php echo number_format(count($rows)); ?> pendaftar ditemukan</p></div></div>
    <?php if (!$rows): ?><div class="empty-state"><i class="bi bi-file-earmark-x"></i>Tidak ada pendaftaran pada filter ini.</div><?php else: ?>
        <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Calon Siswa</th><th>NISN</th><th>Jurusan</th><th>Status</th><th>Tanggal Daftar</th><th>Asal Sekolah</th></tr></thead><tbody>
        <?php foreach ($rows as $row): ?><tr><td><span class="table-primary-text"><?php echo e($row['nama_lengkap']); ?></span><span class="table-secondary-text">ID #<?php echo (int) $row['id']; ?></span></td><td><?php echo e($row['nisn']); ?></td><td><?php echo e($row['jurusan']); ?></td><td><span class="status-badge <?php echo e(statusBadgeClass($row['status'])); ?>"><?php echo e(adminStatusLabel($row['status'])); ?></span></td><td><?php echo e(date('d M Y', strtotime($row['tanggal_daftar']))); ?></td><td><?php echo e($row['asal_sekolah']); ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
