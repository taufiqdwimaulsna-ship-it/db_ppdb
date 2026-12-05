<?php
require_once __DIR__ . '/auth.php';
if (!isset($adminUser)) {
    $adminUser = requireAdmin();
}
$pageTitle = $pageTitle ?? 'Dashboard';
$activePage = $activePage ?? '';
$flashMessage = getAdminFlash();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f172a">
    <title><?php echo e($pageTitle); ?> | Admin PPDB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?php echo e(adminBaseUrl('assets/css/admin.css?v=20261205-3')); ?>" rel="stylesheet">
</head>
<body class="admin-page">
    <div class="admin-shell">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <div class="admin-main">
            <header class="admin-topbar">
                <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Buka navigasi"><i class="bi bi-list"></i></button>
                <div class="topbar-page"><span class="topbar-kicker">SMK PGRI 2 PONOROGO</span><strong><?php echo e($pageTitle); ?></strong></div>
                <div class="topbar-right">
                    <span class="topbar-date"><i class="bi bi-calendar3"></i> <span id="adminDate"><?php echo date('d M Y'); ?></span></span>
                    <span class="topbar-divider"></span>
                    <div class="topbar-user"><span class="topbar-avatar"><?php echo e(strtoupper(substr($adminUser['nama_lengkap'], 0, 1))); ?></span><span><strong><?php echo e($adminUser['nama_lengkap']); ?></strong><small><?php echo e(ucfirst($adminUser['role'])); ?></small></span></div>
                </div>
            </header>
            <main class="admin-content">
                <?php if ($flashMessage): ?>
                    <div class="admin-alert <?php echo $flashMessage['type'] === 'success' ? 'alert-success' : 'alert-danger'; ?>" role="alert">
                        <i class="bi <?php echo $flashMessage['type'] === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle'; ?>"></i><span><?php echo e($flashMessage['message']); ?></span>
                        <button type="button" class="alert-dismiss" aria-label="Tutup" data-dismiss-alert><i class="bi bi-x-lg"></i></button>
                    </div>
                <?php endif; ?>
