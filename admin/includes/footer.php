            </main>
            <footer class="admin-footer"><span>© <?php echo date('Y'); ?> SMK PGRI 2 Ponorogo</span><span>Sistem Administrasi PPDB</span></footer>
        </div>
    </div>
    <?php if (!empty($includeChartJs)): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <?php endif; ?>
    <script src="<?php echo e(adminBaseUrl('assets/js/admin.js?v=20261205-3')); ?>"></script>
</body>
</html>
