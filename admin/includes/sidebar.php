<div class="admin-sidebar-backdrop" id="sidebarBackdrop"></div>
<aside class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-brand">
        <a class="admin-brand" href="<?php echo e(adminBaseUrl('dashboard.php')); ?>">
            <span class="admin-brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
            <span><strong>SMK PGRI 2</strong><small>ADMIN PPDB</small></span>
        </a>
        <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Tutup navigasi"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="sidebar-school-label">WORKSPACE</div>
    <nav class="admin-nav" aria-label="Navigasi administrator">
        <a href="<?php echo e(adminBaseUrl('dashboard.php')); ?>" class="<?php echo $activePage === 'dashboard' ? 'active' : ''; ?>"><i class="bi bi-grid-1x2"></i><span>Dashboard</span></a>
        <a href="<?php echo e(adminBaseUrl('pendaftar/index.php')); ?>" class="<?php echo $activePage === 'pendaftar' ? 'active' : ''; ?>"><i class="bi bi-people"></i><span>Data Pendaftar</span></a>
        <a href="<?php echo e(adminBaseUrl('verifikasi.php')); ?>" class="<?php echo $activePage === 'verifikasi' ? 'active' : ''; ?>"><i class="bi bi-clipboard2-check"></i><span>Verifikasi</span></a>
        <a href="<?php echo e(adminBaseUrl('diterima.php')); ?>" class="<?php echo $activePage === 'diterima' ? 'active' : ''; ?>"><i class="bi bi-patch-check"></i><span>Data Diterima</span></a>
        <a href="<?php echo e(adminBaseUrl('ditolak.php')); ?>" class="<?php echo $activePage === 'ditolak' ? 'active' : ''; ?>"><i class="bi bi-x-circle"></i><span>Data Ditolak</span></a>
        <a href="<?php echo e(adminBaseUrl('laporan.php')); ?>" class="<?php echo $activePage === 'laporan' ? 'active' : ''; ?>"><i class="bi bi-file-earmark-bar-graph"></i><span>Laporan</span></a>
        <a href="<?php echo e(adminBaseUrl('aktivitas.php')); ?>" class="<?php echo $activePage === 'aktivitas' ? 'active' : ''; ?>"><i class="bi bi-clock-history"></i><span>Riwayat Aktivitas</span></a>
        <?php if ($adminUser['role'] === 'superadmin'): ?>
            <div class="sidebar-divider"></div>
            <div class="sidebar-school-label">ADMINISTRASI</div>
            <a href="<?php echo e(adminBaseUrl('manajemen/index.php')); ?>" class="<?php echo $activePage === 'manajemen' ? 'active' : ''; ?>"><i class="bi bi-person-gear"></i><span>Manajemen Admin</span></a>
        <?php endif; ?>
        <a href="<?php echo e(adminBaseUrl('pengaturan-akun.php')); ?>" class="<?php echo $activePage === 'akun' ? 'active' : ''; ?>"><i class="bi bi-sliders"></i><span>Pengaturan Akun</span></a>
    </nav>
    <div class="sidebar-bottom">
        <div class="sidebar-help"><span class="help-icon"><i class="bi bi-life-preserver"></i></span><span><strong>Butuh bantuan?</strong><small>Hubungi superadmin sekolah.</small></span></div>
        <form action="<?php echo e(adminBaseUrl('logout.php')); ?>" method="post">
            <?php echo csrfField(); ?>
            <button type="submit" class="sidebar-logout"><i class="bi bi-box-arrow-left"></i><span>Keluar dari akun</span></button>
        </form>
        <div class="sidebar-version">PPDB ADMIN <span>·</span> v1.0</div>
    </div>
</aside>
