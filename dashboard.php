
<?php

require_once __DIR__ . '/config/auth.php';

requireLogin();

$role = $_SESSION['role'] ?? '';

if ($role === 'customer') {
    header('Location: customer/dashboard.php');
    exit;
}

if ($role === 'seller') {
    header('Location: seller/dashboard.php');
    exit;
}

if ($role === 'admin') {
    header('Location: admin/dashboard.php');
    exit;
}

http_response_code(403);
exit('Your account does not have a valid role.');
