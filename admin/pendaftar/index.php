<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$adminUser = requireAdmin();
$pageTitle = 'Data Pendaftar';
$activePage = 'pendaftar';
$fixedStatus = null;
require __DIR__ . '/list.php';
