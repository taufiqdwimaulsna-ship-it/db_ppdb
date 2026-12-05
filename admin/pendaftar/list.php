<?php
$allowedStatuses = pendaftaranStatusOptions();
$fixedStatuses = isset($fixedStatuses) && is_array($fixedStatuses) ? $fixedStatuses : null;
$search = trim((string) ($_GET['q'] ?? ''));
$statusFilter = isset($fixedStatus) && $fixedStatus !== null
    ? $fixedStatus
    : trim((string) ($_GET['status'] ?? ''));
$majorFilter = trim((string) ($_GET['jurusan'] ?? ''));
$dateFrom = trim((string) ($_GET['dari'] ?? ''));
$dateTo = trim((string) ($_GET['sampai'] ?? ''));
$sort = (string) ($_GET['urut'] ?? 'newest');
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = $page && $page > 0 ? $page : 1;
$perPage = 15;
$errors = [];

if ($search !== '' && strlen($search) > 100) {
    $errors[] = 'Kata pencarian maksimal 100 karakter.';
    $search = substr($search, 0, 100);
}
if ($statusFilter !== '' && !in_array($statusFilter, $fixedStatuses ?? $allowedStatuses, true)) {
    $errors[] = 'Filter status tidak valid.';
    $statusFilter = '';
}
if ($majorFilter !== '' && !in_array($majorFilter, ['RPL', 'TKJ'], true)) {
    $errors[] = 'Filter jurusan tidak valid.';
    $majorFilter = '';
}
if ($dateFrom !== '' && !validateDateValue($dateFrom)) {
    $errors[] = 'Tanggal awal tidak valid.';
    $dateFrom = '';
}
if ($dateTo !== '' && !validateDateValue($dateTo)) {
    $errors[] = 'Tanggal akhir tidak valid.';
    $dateTo = '';
}
if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
    $errors[] = 'Tanggal awal tidak boleh melewati tanggal akhir.';
    $dateFrom = '';
    $dateTo = '';
}
if (!in_array($sort, ['newest', 'oldest', 'name'], true)) {
    $sort = 'newest';
}

$where = [];
$params = [];
$types = '';
if ($search !== '') {
    $where[] = '(nama_lengkap LIKE ? OR nisn LIKE ? OR asal_sekolah LIKE ?)';
    $term = '%' . $search . '%';
    array_push($params, $term, $term, $term);
    $types .= 'sss';
}
if ($statusFilter !== '') {
    $where[] = 'status = ?';
    $params[] = $statusFilter;
    $types .= 's';
} elseif ($fixedStatuses !== null) {
    $where[] = 'status IN (' . implode(', ', array_fill(0, count($fixedStatuses), '?')) . ')';
    foreach ($fixedStatuses as $fixedStatusOption) {
        $params[] = $fixedStatusOption;
        $types .= 's';
    }
}
if ($majorFilter !== '') {
    $where[] = 'jurusan = ?';
    $params[] = $majorFilter;
    $types .= 's';
}
if ($dateFrom !== '') {
    $where[] = 'DATE(tanggal_daftar) >= ?';
    $params[] = $dateFrom;
    $types .= 's';
}
if ($dateTo !== '') {
    $where[] = 'DATE(tanggal_daftar) <= ?';
    $params[] = $dateTo;
    $types .= 's';
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$countStmt = $conn->prepare('SELECT COUNT(*) AS total FROM pendaftaran' . $whereSql);
if (!$countStmt || !bindStatementParams($countStmt, $types, $params) || !$countStmt->execute()) {
    error_log('Unable to count PPDB applicants: ' . $conn->error);
    http_response_code(500);
    exit('Data pendaftar gagal dimuat.');
}
$totalRows = (int) $countStmt->get_result()->fetch_assoc()['total'];
$countStmt->close();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$orderBy = $sort === 'oldest' ? 'tanggal_daftar ASC, id ASC' : ($sort === 'name' ? 'nama_lengkap ASC, id DESC' : 'tanggal_daftar DESC, id DESC');
$query = 'SELECT id, nama_lengkap, nisn, asal_sekolah, jenis_kelamin, jurusan, status, tanggal_daftar
          FROM pendaftaran' . $whereSql . ' ORDER BY ' . $orderBy . ' LIMIT ? OFFSET ?';
$stmt = $conn->prepare($query);
$queryParams = $params;
$queryParams[] = $perPage;
$queryParams[] = $offset;
$queryTypes = $types . 'ii';
if (!$stmt || !bindStatementParams($stmt, $queryTypes, $queryParams) || !$stmt->execute()) {
    error_log('Unable to load PPDB applicant page: ' . $conn->error);
    http_response_code(500);
    exit('Data pendaftar gagal dimuat.');
}
$result = $stmt->get_result();
$applicants = [];
while ($row = $result->fetch_assoc()) {
    $applicants[] = $row;
}
$stmt->close();

$queryString = $_GET;
unset($queryString['page']);
$pageUrl = static function ($targetPage) use ($queryString) {
    $queryString['page'] = $targetPage;
    return '?' . http_build_query($queryString);
};
?>
<?php require __DIR__ . '/../includes/header.php'; ?>
<section class="page-heading">
    <div><span class="heading-eyebrow">MANAJEMEN PENDAFTARAN</span><h1><?php echo e($pageTitle); ?></h1><p>Tinjau, cari, dan kelola data calon siswa yang telah mendaftar.</p></div>
    <a class="admin-btn admin-btn-light" href="<?php echo e(adminBaseUrl('laporan.php')); ?>"><i class="bi bi-download"></i> Unduh Laporan</a>
</section>
<?php foreach ($errors as $error): ?><div class="admin-alert alert-danger"><i class="bi bi-exclamation-circle"></i><span><?php echo e($error); ?></span></div><?php endforeach; ?>
<section class="admin-panel">
    <form class="filter-bar" method="get" action="">
        <div class="filter-field" style="min-width:210px;flex-grow:1"><label for="q">Cari pendaftar</label><input class="admin-input" id="q" name="q" type="search" value="<?php echo e($search); ?>" placeholder="Nama, NISN, atau asal sekolah"></div>
        <?php if ($fixedStatus === null): ?>
            <div class="filter-field"><label for="status">Status</label><select class="admin-select" id="status" name="status"><option value=""><?php echo $fixedStatuses !== null ? 'Semua status verifikasi' : 'Semua status'; ?></option><?php foreach ($fixedStatuses ?? $allowedStatuses as $status): ?><option value="<?php echo e($status); ?>" <?php echo $statusFilter === $status ? 'selected' : ''; ?>><?php echo e($status); ?></option><?php endforeach; ?></select></div>
        <?php else: ?><input type="hidden" name="status" value="<?php echo e($fixedStatus); ?>"><?php endif; ?>
        <div class="filter-field"><label for="jurusan">Jurusan</label><select class="admin-select" id="jurusan" name="jurusan"><option value="">Semua jurusan</option><option value="RPL" <?php echo $majorFilter === 'RPL' ? 'selected' : ''; ?>>RPL</option><option value="TKJ" <?php echo $majorFilter === 'TKJ' ? 'selected' : ''; ?>>TKJ</option></select></div>
        <div class="filter-field"><label for="dari">Dari tanggal</label><input class="admin-input" id="dari" name="dari" type="date" value="<?php echo e($dateFrom); ?>"></div>
        <div class="filter-field"><label for="sampai">Sampai tanggal</label><input class="admin-input" id="sampai" name="sampai" type="date" value="<?php echo e($dateTo); ?>"></div>
        <button class="admin-btn admin-btn-primary" type="submit"><i class="bi bi-search"></i> Terapkan</button>
    </form>
    <?php if (!$applicants): ?>
        <div class="empty-state"><i class="bi bi-search"></i>Tidak ada pendaftar yang cocok dengan filter.</div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>No.</th><th>Nama Lengkap</th><th>NISN</th><th>Asal Sekolah</th><th>Jenis Kelamin</th><th>Jurusan</th><th>Tanggal Daftar</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($applicants as $index => $applicant): ?>
                        <tr>
                            <td><?php echo $offset + $index + 1; ?></td>
                            <td><span class="table-primary-text"><?php echo e($applicant['nama_lengkap']); ?></span><span class="table-secondary-text">ID #<?php echo (int) $applicant['id']; ?></span></td>
                            <td><?php echo e($applicant['nisn']); ?></td><td><?php echo e($applicant['asal_sekolah']); ?></td><td><?php echo e($applicant['jenis_kelamin']); ?></td><td><?php echo e($applicant['jurusan']); ?></td>
                            <td><?php echo e(date('d M Y', strtotime($applicant['tanggal_daftar']))); ?></td>
                            <td><span class="status-badge <?php echo e(statusBadgeClass($applicant['status'])); ?>"><?php echo e(adminStatusLabel($applicant['status'])); ?></span></td>
                            <td><div class="action-links"><a href="<?php echo e(adminBaseUrl('pendaftar/detail.php?id=' . (int) $applicant['id'])); ?>" title="Lihat detail"><i class="bi bi-eye"></i></a><a href="<?php echo e(adminBaseUrl('pendaftar/edit.php?id=' . (int) $applicant['id'])); ?>" title="Edit"><i class="bi bi-pencil-square"></i></a><form class="inline-form" action="<?php echo e(adminBaseUrl('pendaftar/delete.php')); ?>" method="post" data-confirm="Hapus data pendaftar ini? Tindakan ini tidak dapat dibatalkan."><?php echo csrfField(); ?><input type="hidden" name="id" value="<?php echo (int) $applicant['id']; ?>"><button type="submit" title="Hapus"><i class="bi bi-trash3"></i></button></form></div></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="admin-pagination"><span>Menampilkan <?php echo number_format($offset + 1); ?>–<?php echo number_format($offset + count($applicants)); ?> dari <?php echo number_format($totalRows); ?> pendaftar</span><div class="pagination-links">
            <?php if ($page > 1): ?><a href="<?php echo e($pageUrl($page - 1)); ?>" aria-label="Halaman sebelumnya"><i class="bi bi-chevron-left"></i></a><?php else: ?><span class="disabled"><i class="bi bi-chevron-left"></i></span><?php endif; ?>
            <?php for ($number = max(1, $page - 2); $number <= min($totalPages, $page + 2); $number++): ?><a class="<?php echo $number === $page ? 'current' : ''; ?>" href="<?php echo e($pageUrl($number)); ?>"><?php echo $number; ?></a><?php endfor; ?>
            <?php if ($page < $totalPages): ?><a href="<?php echo e($pageUrl($page + 1)); ?>" aria-label="Halaman berikutnya"><i class="bi bi-chevron-right"></i></a><?php else: ?><span class="disabled"><i class="bi bi-chevron-right"></i></span><?php endif; ?>
        </div></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
