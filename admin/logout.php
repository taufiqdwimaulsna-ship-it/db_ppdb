<?php
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectAdmin('login.php');
}

verifyCsrfToken();
endAdminSession($conn);
header('Location: ' . adminBaseUrl('login.php'));
exit;
