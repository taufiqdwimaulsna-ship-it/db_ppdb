<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
$adminUser = requireAdmin();
$pageTitle = 'Riwayat Aktivitas';
$activePage = 'aktivitas';
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = $page && $page > 0 ? $page : 1;
$perPage = 30;
$countResult = $conn->query('SELECT COUNT(*) AS total FROM admin_activity_logs');
if (!$countResult) { error_log('Unable to count admin activity logs: ' . $conn->error); http_response_code(500); exit('Riwayat aktivitas gagal dimuat.'); }
$total = (int) $countResult->fetch_assoc()['total'];
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;
$stmt = $conn->prepare('SELECT l.id, l.activity, l.description, l.created_at, a.nama_lengkap, a.username FROM admin_activity_logs l LEFT JOIN admin a ON a.id = l.admin_id ORDER BY l.created_at DESC, l.id DESC LIMIT ? OFFSET ?');
if (!$stmt) { error_log('Unable to prepare admin activity log query: ' . $conn->error); http_response_code(500); exit('Riwayat aktivitas gagal dimuat.'); }
$stmt->bind_param('ii', $perPage, $offset);
if (!$stmt->execute()) { error_log('Unable to query admin activity logs: ' . $stmt->error); http_response_code(500); exit('Riwayat aktivitas gagal dimuat.'); }
$result = $stmt->get_result();
$activities = [];
while ($row = $result->fetch_assoc()) $activities[] = $row;
$stmt->close();
?>
<?php require __DIR__ . '/includes/header.php'; ?>
<section class="page-heading"><div><span class="heading-eyebrow">AUDIT SISTEM</span><h1>Riwayat Aktivitas</h1><p>Catatan tindakan administrator pada sistem PPDB.</p></div></section>
<section class="admin-panel">
    <div class="panel-heading"><div><h2>Aktivitas terbaru</h2><p><?php echo number_format($total); ?> catatan tersimpan</p></div></div>
    <?php if (!$activities): ?><div class="empty-state"><i class="bi bi-clock-history"></i>Belum ada aktivitas tercatat.</div><?php else: ?>
    <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Administrator</th><th>Aktivitas</th><th>Rincian</th><th>Waktu</th></tr></thead><tbody>
        <?php foreach ($activities as $activity): ?><tr><td><span class="table-primary-text"><?php echo e($activity['nama_lengkap'] ?: 'Akun dihapus'); ?></span><span class="table-secondary-text"><?php echo e($activity['username'] ?: ''); ?></span></td><td><span class="subtle-code"><?php echo e($activity['activity']); ?></span></td><td><?php echo e($activity['description']); ?></td><td><?php echo e(date('d M Y, H:i:s', strtotime($activity['created_at']))); ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <div class="admin-pagination"><span>Halaman <?php echo $page; ?> dari <?php echo $pages; ?></span><div class="pagination-links"><?php if ($page > 1): ?><a href="?page=<?php echo $page - 1; ?>"><i class="bi bi-chevron-left"></i></a><?php else: ?><span class="disabled"><i class="bi bi-chevron-left"></i></span><?php endif; ?><?php if ($page < $pages): ?><a href="?page=<?php echo $page + 1; ?>"><i class="bi bi-chevron-right"></i></a><?php else: ?><span class="disabled"><i class="bi bi-chevron-right"></i></span><?php endif; ?></div></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
