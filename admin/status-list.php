<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
$adminUser = requireAdmin();
$requestedStatuses = is_array($requestedStatus ?? null) ? $requestedStatus : [$requestedStatus ?? null];
if (!$requestedStatuses || count(array_diff($requestedStatuses, pendaftaranStatusOptions())) > 0) {
    http_response_code(400);
    exit('Filter status tidak valid.');
}
$pageTitle = $requestedStatuses[0] === 'Diterima' ? 'Pendaftar Diterima' : ($requestedStatuses[0] === 'Ditolak' ? 'Pendaftar Ditolak' : 'Verifikasi Pendaftar');
$activePage = $requestedStatuses[0] === 'Diterima' ? 'diterima' : ($requestedStatuses[0] === 'Ditolak' ? 'ditolak' : 'verifikasi');
$fixedStatus = count($requestedStatuses) === 1 ? $requestedStatuses[0] : null;
$fixedStatuses = count($requestedStatuses) > 1 ? $requestedStatuses : null;
require __DIR__ . '/pendaftar/list.php';
