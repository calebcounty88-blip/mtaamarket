
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

// Ensure the user is logged in
requireLogin();

// Only sellers can access this page
if ($_SESSION['role'] !== 'seller') {
    header('Location: ../dashboard.php');
    exit;
}

$sellerName = $_SESSION['full_name'];
$sellerId = $_SESSION['user_id'];

// 1. Count all listings belonging to this seller
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM listings
    WHERE user_id = ?
");

$stmt->execute([$sellerId]);
$totalListings = (int) $stmt->fetchColumn();


// 2. Count active listings
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM listings
    WHERE user_id = ?
      AND status = 'active'
");

$stmt->execute([$sellerId]);
$activeListings = (int) $stmt->fetchColumn();

//3.Count inactive listings
$stmt = $pdo->prepare("
SELECT COUNT(*)
FROM listings
WHERE user_id = ?
AND status = 'inactive'
");

$stmt->execute([$sellerId]);
$inactiveListings = (int) $stmt->fetchColumn();


// 4. Count all inquiries received by this seller
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM inquiries AS i
    INNER JOIN listings AS listings
        ON i.listing_id = listings.listing_id
    WHERE listings.user_id = ?
");

$stmt->execute([$sellerId]);
$totalInquiries = (int) $stmt->fetchColumn();


// 5. Count unread inquiries
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM inquiries AS i
    INNER JOIN listings AS listings
        ON i.listing_id = listings.listing_id
    WHERE listings.user_id = ?
      AND i.status = 'Unread'
");

$stmt->execute([$sellerId]);
$unreadInquiries = (int) $stmt->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Seller Dashboard | Mtaa Market</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #222;
        }

        .header {
            background: #172554;
            color: white;
            padding: 22px 6%;
        }

        .header h1 {
            margin: 0;
            font-size: 25px;
        }

        .header p {
            margin: 8px 0 0;
            color: #dbeafe;
        }

        .container {
            width: 90%;
            max-width: 1100px;
            margin: 35px auto;
        }

        .welcome {
            margin-bottom: 25px;
        }

        .welcome h2 {
            margin-bottom: 8px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 35px;
        }

        .seller-stat {
            background: white;
            padding: 25px 15px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
        }

        .seller-stat h2 {
            margin: 0;
            font-size: 32px;
            color: #172554;
        }

        .seller-stat p {
            margin: 10px 0 0;
            color: #666;
        }

        .actions {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
        }

        .actions h3 {
            margin-top: 0;
        }

        .action-links {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 20px;
        }

        .action-button {
            display: inline-block;
            padding: 12px 18px;
            background: #172554;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 14px;
        }

        .action-button:hover {
            background: #263d80;
        }

        .logout-button {
            padding: 12px 18px;
            background: #dc2626;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
        }

        .logout-button:hover {
            background: #b91c1c;
        }

        @media (max-width: 800px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .stats {
                grid-template-columns: 1fr;
            }

            .action-links {
                flex-direction: column;
            }

            .action-button,
            .logout-button {
                text-align: center;
                width: 100%;
            }
        }
        .notification-badge {
    display: inline-block;
    background: #dc2626;
    color: white;
    padding: 3px 7px;
    border-radius: 50%;
    font-size: 12px;
    font-weight: bold;
    margin-left: 5px;
}
    </style>

</head>

<body>

    <header class="header">
        <h1>Mtaa Market</h1>
        <p>Seller Dashboard</p>
        <?php if (isset($_GET['listing_added'])): ?>
            <p style="color: green; font-weight: bold;">
                Your listing was published successfully!
            </p>
            <?php endif; ?>

    </header>

    <main class="container">

        <section class="welcome">
            <h2>Welcome, <?= escape($sellerName) ?>!</h2>
            <p>Manage your listings and customer inquiries from here.</p>
        </section>

        <section class="stats">

            <div class="seller-stat">
                <h2><?= $totalListings ?></h2>
                <p>Total Listings</p>
            </div>

            <div class="seller-stat">
                <h2><?= $activeListings ?></h2>
                <p>Active Listings</p>
            </div>

            <div class="seller-stat">
                <h2><?= $inactiveListings ?></h2>
                <p>Inactive Listings</p>
            </div>

            <div class="seller-stat">
                <h2><?= $totalInquiries ?></h2>
                <p>Total Inquiries</p>
            </div>

            <div class="seller-stat">
                <h2><?= $unreadInquiries ?></h2>
                <p>Unread Inquiries</p>
            </div>

        </section>

        <section class="actions">

            <h3>Seller Actions</h3>

            <p>Choose what you would like to do.</p>

            <div class="action-links">

                <a href="add_listing.php" class="action-button">
                    Add New Listing
                </a>
                
                <a href="my_listings.php" class="action-button">
                    My Business Listings
                </a>

                <a href="inquiries.php" class="action-button">
                    View Inquiries

                    <?php if($unreadInquiries > 0): ?>
                        <span class="notification-badge">
                            <? (int)$unreadInquiries ?>
                        </span>
                        <?php endif; ?>
                </a>

                <a href="../marketplace.php" class="action-button">
                    View Marketplace
                </a>

                <a href="../index.php" class="action-button">
                    Back to Homepage
                </a>

                <form action="../logout.php" method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= escape(csrfToken()) ?>"
                    >

                    <button type="submit" class="logout-button">
                        Logout
                    </button>

                </form>

            </div>

        </section>

    </main>

</body>
</html>
