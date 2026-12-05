<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$adminUser = requireAdmin();
$pageTitle = 'Dashboard';
$activePage = 'dashboard';
$includeChartJs = true;

$statsResult = $conn->query(
    "SELECT COUNT(*) AS total,
        SUM(DATE(tanggal_daftar) = CURDATE()) AS today,
        SUM(jurusan = 'RPL') AS rpl,
        SUM(jurusan = 'TKJ') AS tkj,
        SUM(status = 'Menunggu Verifikasi') AS waiting,
        SUM(status = 'Diterima') AS accepted,
        SUM(status = 'Ditolak') AS rejected
     FROM pendaftaran"
);
if (!$statsResult) {
    error_log('Unable to load PPDB dashboard statistics: ' . $conn->error);
    http_response_code(500);
    exit('Ringkasan pendaftaran gagal dimuat. Periksa migrasi database dan error log.');
}
$stats = $statsResult->fetch_assoc();

$dailyResult = $conn->query(
    'SELECT DATE(tanggal_daftar) AS registration_day, COUNT(*) AS total
     FROM pendaftaran
     WHERE tanggal_daftar >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(tanggal_daftar)
     ORDER BY registration_day'
);
if (!$dailyResult) {
    error_log('Unable to load PPDB registration chart: ' . $conn->error);
    http_response_code(500);
    exit('Grafik pendaftaran gagal dimuat.');
}
$dailyCounts = [];
while ($row = $dailyResult->fetch_assoc()) {
    $dailyCounts[$row['registration_day']] = (int) $row['total'];
}
$chartLabels = [];
$chartValues = [];
for ($offset = 6; $offset >= 0; $offset--) {
    $day = date('Y-m-d', strtotime('-' . $offset . ' days'));
    $chartLabels[] = date('d M', strtotime($day));
    $chartValues[] = $dailyCounts[$day] ?? 0;
}

$majorResult = $conn->query('SELECT jurusan, COUNT(*) AS total FROM pendaftaran GROUP BY jurusan ORDER BY total DESC');
if (!$majorResult) {
    error_log('Unable to load PPDB dashboard major totals: ' . $conn->error);
    http_response_code(500);
    exit('Ringkasan jurusan gagal dimuat.');
}
$majorTotals = ['RPL' => 0, 'TKJ' => 0];
while ($row = $majorResult->fetch_assoc()) {
    if (isset($majorTotals[$row['jurusan']])) {
        $majorTotals[$row['jurusan']] = (int) $row['total'];
    }
}

$recentResult = $conn->query(
    'SELECT id, nama_lengkap, nisn, jurusan, status, tanggal_daftar
     FROM pendaftaran ORDER BY tanggal_daftar DESC, id DESC LIMIT 7'
);
if (!$recentResult) {
    error_log('Unable to load recent PPDB applicants: ' . $conn->error);
    http_response_code(500);
    exit('Data pendaftar terbaru gagal dimuat.');
}
$recentApplicants = [];
while ($row = $recentResult->fetch_assoc()) {
    $recentApplicants[] = $row;
}

$activityResult = $conn->query(
    'SELECT l.activity, l.description, l.created_at, a.nama_lengkap
     FROM admin_activity_logs l
     LEFT JOIN admin a ON a.id = l.admin_id
     ORDER BY l.created_at DESC, l.id DESC
     LIMIT 5'
);
if (!$activityResult) {
    error_log('Unable to load recent administrator activity: ' . $conn->error);
    http_response_code(500);
    exit('Aktivitas admin gagal dimuat.');
}
$recentActivity = [];
while ($row = $activityResult->fetch_assoc()) {
    $recentActivity[] = $row;
}
$majorLabels = ['RPL', 'TKJ'];
$majorValues = [$majorTotals['RPL'], $majorTotals['TKJ']];
?>
<?php require __DIR__ . '/includes/header.php'; ?>
<section class="page-heading">
    <div>
        <span class="heading-eyebrow">RINGKASAN PENERIMAAN</span>
        <h1>Selamat datang, <?php echo e($adminUser['nama_lengkap']); ?></h1>
        <p>Berikut gambaran terkini proses penerimaan peserta didik baru.</p>
    </div>
    <a class="admin-btn admin-btn-primary" href="pendaftar/index.php"><i class="bi bi-people"></i> Kelola Pendaftar</a>
</section>

<section class="stats-grid" aria-label="Ringkasan data pendaftaran">
    <article class="stat-card" style="--stat-color:#327bd4;--stat-soft:#edf5ff">
        <div><span class="stat-label">Total Pendaftar</span><strong class="stat-value"><?php echo number_format((int) $stats['total']); ?></strong><span class="stat-caption">Seluruh pendaftaran tercatat</span></div><span class="stat-icon"><i class="bi bi-people"></i></span>
    </article>
    <article class="stat-card" style="--stat-color:#208b9f;--stat-soft:#e7f8fb">
        <div><span class="stat-label">Pendaftar Hari Ini</span><strong class="stat-value"><?php echo number_format((int) $stats['today']); ?></strong><span class="stat-caption">Pendaftaran pada hari ini</span></div><span class="stat-icon"><i class="bi bi-calendar-check"></i></span>
    </article>
    <article class="stat-card" style="--stat-color:#6859ca;--stat-soft:#f0edff">
        <div><span class="stat-label">Jurusan RPL</span><strong class="stat-value"><?php echo number_format((int) $stats['rpl']); ?></strong><span class="stat-caption">Rekayasa Perangkat Lunak</span></div><span class="stat-icon"><i class="bi bi-code-slash"></i></span>
    </article>
    <article class="stat-card" style="--stat-color:#287c9d;--stat-soft:#e9f6fc">
        <div><span class="stat-label">Jurusan TKJ</span><strong class="stat-value"><?php echo number_format((int) $stats['tkj']); ?></strong><span class="stat-caption">Teknik Komputer dan Jaringan</span></div><span class="stat-icon"><i class="bi bi-router"></i></span>
    </article>
    <article class="stat-card" style="--stat-color:#b77a16;--stat-soft:#fff6e2">
        <div><span class="stat-label">Menunggu Verifikasi</span><strong class="stat-value"><?php echo number_format((int) $stats['waiting']); ?></strong><span class="stat-caption">Perlu ditinjau oleh admin</span></div><span class="stat-icon"><i class="bi bi-hourglass-split"></i></span>
    </article>
    <article class="stat-card" style="--stat-color:#27885f;--stat-soft:#eaf8f1">
        <div><span class="stat-label">Diterima</span><strong class="stat-value"><?php echo number_format((int) $stats['accepted']); ?></strong><span class="stat-caption">Calon siswa dinyatakan diterima</span></div><span class="stat-icon"><i class="bi bi-patch-check"></i></span>
    </article>
    <article class="stat-card" style="--stat-color:#c04c59;--stat-soft:#fff0f1">
        <div><span class="stat-label">Ditolak</span><strong class="stat-value"><?php echo number_format((int) $stats['rejected']); ?></strong><span class="stat-caption">Pendaftaran tidak diterima</span></div><span class="stat-icon"><i class="bi bi-x-circle"></i></span>
    </article>
</section>

<section class="dashboard-grid">
    <article class="admin-panel">
        <div class="panel-heading"><div><h2>Aktivitas Pendaftaran</h2><p>Jumlah pendaftar dalam tujuh hari terakhir</p></div><span class="status-badge status-review"><i class="bi bi-activity"></i> 7 hari</span></div>
        <div class="chart-wrap"><canvas data-chart="line" data-dataset-label="Pendaftar" data-labels="<?php echo e(json_encode($chartLabels)); ?>" data-values="<?php echo e(json_encode($chartValues)); ?>" aria-label="Grafik pendaftaran tujuh hari terakhir"></canvas></div>
    </article>
    <article class="admin-panel">
        <div class="panel-heading"><div><h2>Perbandingan Jurusan</h2><p>Jumlah pilihan RPL dan TKJ</p></div><i class="bi bi-mortarboard" style="color:#4386d7"></i></div>
        <div class="chart-wrap chart-wrap-compact"><canvas data-chart="bar" data-dataset-label="Pendaftar" data-labels="<?php echo e(json_encode($majorLabels)); ?>" data-values="<?php echo e(json_encode($majorValues)); ?>" data-colors="#2563eb,#06b6d4" aria-label="Grafik perbandingan pendaftar RPL dan TKJ"></canvas></div>
    </article>
</section>

<section class="dashboard-bottom-grid">
    <article class="admin-panel">
        <div class="panel-heading"><div><h2>Pendaftar Terbaru</h2><p>Pendaftaran yang paling baru diterima sistem</p></div><a class="dashboard-link" href="pendaftar/index.php">Lihat semua <i class="bi bi-arrow-right"></i></a></div>
        <?php if (!$recentApplicants): ?>
            <div class="empty-state"><i class="bi bi-inbox"></i>Belum ada pendaftar untuk ditampilkan.</div>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Calon Siswa</th><th>NISN</th><th>Jurusan</th><th>Status</th><th>Tanggal Daftar</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($recentApplicants as $applicant): ?>
                            <tr>
                                <td><span class="table-primary-text"><?php echo e($applicant['nama_lengkap']); ?></span><span class="table-secondary-text">ID #<?php echo (int) $applicant['id']; ?></span></td>
                                <td><?php echo e($applicant['nisn']); ?></td>
                                <td><?php echo e($applicant['jurusan']); ?></td>
                                <td><span class="status-badge <?php echo e(statusBadgeClass($applicant['status'])); ?>"><?php echo e(adminStatusLabel($applicant['status'])); ?></span></td>
                                <td><?php echo e(date('d M Y', strtotime($applicant['tanggal_daftar']))); ?></td>
                                <td><a class="dashboard-link" href="pendaftar/detail.php?id=<?php echo (int) $applicant['id']; ?>" aria-label="Lihat pendaftar"><i class="bi bi-arrow-up-right"></i></a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>
    <article class="admin-panel">
        <div class="panel-heading"><div><h2>Aktivitas Admin</h2><p>Riwayat tindakan terbaru</p></div><a class="dashboard-link" href="aktivitas.php">Semua aktivitas <i class="bi bi-arrow-right"></i></a></div>
        <?php if (!$recentActivity): ?>
            <div class="empty-state"><i class="bi bi-clock-history"></i>Belum ada aktivitas admin.</div>
        <?php else: ?>
            <div class="activity-list">
                <?php foreach ($recentActivity as $activity): ?>
                    <div class="activity-item">
                        <span class="activity-icon"><i class="bi bi-lightning-charge"></i></span>
                        <div class="activity-copy"><strong><?php echo e($activity['nama_lengkap'] ?: 'Administrator'); ?></strong><span><?php echo e($activity['description']); ?></span><small><?php echo e(date('d M Y, H:i', strtotime($activity['created_at']))); ?></small></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
