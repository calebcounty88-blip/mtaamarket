
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

// Only administrators can verify businesses
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

// Verify CSRF token
if (!verifyCsrfToken()) {
    exit('Invalid security token. Please go back and try again.');
}

// Validate business ID
$businessId = filter_input(
    INPUT_POST,
    'profile_id',
    FILTER_VALIDATE_INT
);

// Validate requested status
$status = $_POST['verification_status'] ?? '';

$allowedStatuses = ['pending', 'verified', 'rejected'];

if (!$businessId || !in_array($status, $allowedStatuses, true)) {
    exit('Invalid business information.');
}

// Update business verification status
$stmt = $pdo->prepare("
    UPDATE business_profiles
    SET verification_status = ?
    WHERE profile_id = ?
");

$stmt->execute([$status, $businessId]);

// Return to businesses page
header('Location: businesses.php?updated=1');
exit;
