
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

if ($_SESSION['role'] !== 'seller') {
    header('Location: ../dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

if (!verifyCsrfToken()) {
    http_response_code(403);
    exit('Invalid request. Please try again.');
}

$sellerId = (int) $_SESSION['user_id'];

$listingId = filter_input(
    INPUT_POST,
    'listing_id',
    FILTER_VALIDATE_INT
);

$status = $_POST['status'] ?? '';

if (!$listingId || $listingId <= 0 || $status !== 'active') {
    exit('Invalid listing request.');
}

try {

    // Reactivate only this seller's inactive listing
    $stmt = $pdo->prepare(
        "UPDATE listings
         SET status = 'active'
         WHERE listing_id = ?
         AND user_id = ?
         AND status = 'inactive'"
    );

    $stmt->execute([$listingId, $sellerId]);

    if ($stmt->rowCount() === 0) {
        header('Location: my_listings.php');
        exit;
    }

    header('Location: my_listings.php?reactivated=1');
    exit;

} catch (PDOException $e) {

    error_log($e->getMessage());

    exit('Unable to reactivate listing. Please try again.');

}
