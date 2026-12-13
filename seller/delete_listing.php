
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

if (!$listingId || $listingId <= 0) {
    exit('Invalid listing ID.');
}

try {

    // Confirm listing belongs to this seller
    $stmt = $pdo->prepare(
        "SELECT image FROM listings
         WHERE listing_id = ? AND user_id = ?"
    );

    $stmt->execute([$listingId, $sellerId]);

    $listing = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$listing) {
        http_response_code(404);
        exit('Listing not found.');
    }

    // Check for existing customer inquiries
    $check = $pdo->prepare(
        "SELECT COUNT(*)
         FROM inquiries
         WHERE listing_id = ?"
    );

    $check->execute([$listingId]);

    $inquiryCount = (int) $check->fetchColumn();

    // Protect existing customer inquiry records
    if ($inquiryCount > 0) {
        // Preserve inquiries and deactivate the listings
        $deactivate = $pdo->prepare(
            "UPDATE listings
            SET status ='inactive'
            WHERE listing_id = ? AND user_id = ?"
        );

        $deactivate->execute([$listingId,  $sellerId]);

        header('location: my_listings.php?deactivated=1');
        exit;

        
    }

    // Delete listing only if no inquiries exist
    $delete = $pdo->prepare(
        "DELETE FROM listings
         WHERE listing_id = ? AND user_id = ?"
    );

    $delete->execute([$listingId, $sellerId]);

    // Remove associated image safely
    if (!empty($listing['image'])) {

        $imagePath = realpath(
            __DIR__ . '/../' . $listing['image']
        );

        $imageFolder = realpath(
            __DIR__ . '/../assets/images/listings'
        );

        if (
            $imagePath &&
            $imageFolder &&
            strpos(
                $imagePath,
                $imageFolder . DIRECTORY_SEPARATOR
            ) === 0 &&
            is_file($imagePath)
        ) {
            unlink($imagePath);
        }
    }

    header('Location: my_listings.php?deleted=1');
    exit;

} catch (PDOException $e) {

    // Handle database relationship restrictions
    if ($e->getCode() === '23000') {
        exit(
            'This listing cannot be deleted because related records exist. 
            <a href="my_listings.php">Return to My Listings</a>'
        );
    }

    error_log($e->getMessage());

    exit('Something went wrong. Please try again.');

}
