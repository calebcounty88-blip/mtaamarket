
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

// Admin-only access
if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../dashboard.php');
    exit;
}

// Total users
$stmt = $pdo->query("SELECT COUNT(*) FROM users");
$totalUsers = (int) $stmt->fetchColumn();

// Total customers
$stmt = $pdo->query("
    SELECT COUNT(*) FROM users WHERE role = 'customer'
");
$totalCustomers = (int) $stmt->fetchColumn();

// Total sellers
$stmt = $pdo->query("
    SELECT COUNT(*) FROM users WHERE role = 'seller'
");
$totalSellers = (int) $stmt->fetchColumn();

// Total listings
$stmt = $pdo->query("SELECT COUNT(*) FROM listings");
$totalListings = (int) $stmt->fetchColumn();

// Active listings
$stmt = $pdo->query("
    SELECT COUNT(*) FROM listings WHERE status = 'active'
");
$activeListings = (int) $stmt->fetchColumn();

// Total inquiries
$stmt = $pdo->query("SELECT COUNT(*) FROM inquiries");
$totalInquiries = (int) $stmt->fetchColumn();

// Read inquiries
$stmt = $pdo->query("
    SELECT COUNT(*) FROM inquiries
    WHERE status = 'Read'
");
$readInquiries = (int) $stmt->fetchColumn();


// Unread inquiries
$stmt = $pdo->query("
    SELECT COUNT(*) FROM inquiries
    WHERE status = 'Unread'
");
$unreadInquiries = (int) $stmt->fetchColumn();


// Replied inquiries
$stmt = $pdo->query("
    SELECT COUNT(DISTINCT inquiry_id)
    FROM inquiry_replies
");
$repliedInquiries = (int) $stmt->fetchColumn();

// Inactive listings
$stmt = $pdo->query("
 SELECT COUNT(*) FROM listings WHERE status = 'inactive'
 ");
 $inactivelistings = (int) $stmt->fetchcolumn();

 // Total business profiles
 $stmt = $pdo->query("
   SELECT COUNT(*) FROM business_profiles
   ");
$totalBusinesses = (int) $stmt->fetchcolumn();

//Verified businesses
$stmt = $pdo->query("
  SELECT COUNT(*) FROM business_profiles
  WHERE verification_status = 'verified'
   ");
   $verifiedBusinesses = (int) $stmt->fetchColumn();

   // Pending businesses
   $stmt = $pdo->query("
     SELECT COUNT(*) FROM business_profiles
    WHERE verification_status = 'pending'
    ");
    $pendingBusinesses = (int) $stmt->fetchColumn();

    // Rejected businesses
    $stmt = $pdo->query("
     SELECT COUNT(*) FROM business_profiles
      WHERE verification_status = 'rejected'
      ");
      $rejectedBusinesses = (int) $stmt->fetchColumn();

      // Total Categories
      $stmt = $pdo->query("
       SELECT COUNT(*) FROM categories
       ");
       $totalCategories = (int) $stmt->fetchColumn();

       // Listings grouped by category
$categoryStmt = $pdo->query("
    SELECT
        categories.category_name,
        COUNT(listings.listing_id) AS listing_count
    FROM categories
    LEFT JOIN listings
        ON categories.category_id = listings.category_id
    GROUP BY categories.category_id, categories.category_name
    ORDER BY listing_count DESC
");

$categoryStats = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

// Monthly user registrations
$userGrowthStmt = $pdo->query("
    SELECT
        DATE_FORMAT(created_at, '%Y-%m') AS month,
        COUNT(*) AS total
    FROM users
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month ASC
");

$userGrowth = $userGrowthStmt->fetchAll(PDO::FETCH_ASSOC);


// Monthly listings
$listingGrowthStmt = $pdo->query("
    SELECT
        DATE_FORMAT(created_at, '%Y-%m') AS month,
        COUNT(*) AS total
    FROM listings
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month ASC
");

$listingGrowth = $listingGrowthStmt->fetchAll(PDO::FETCH_ASSOC);
// Recent customer inquiries
$recentInquiriesStmt = $pdo->query("
    SELECT
        inquiry_id,
        customer_name,
        customer_email,
        status,
        created_at
    FROM inquiries
    ORDER BY created_at DESC
    LIMIT 5
");

$recentInquiries = $recentInquiriesStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Mtaa Market</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f5f7;
            color: #222;
        }

        .header {
            background: #111;
            color: white;
            padding: 22px 6%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .header h1 {
            margin: 0;
            color: #d4af37;
        }

        .header p {
            margin: 6px 0 0;
            color: #ccc;
        }

        .container {
            width: 90%;
            max-width: 1150px;
            margin: 35px auto;
        }

        .welcome {
            margin-bottom: 25px;
        }

        .stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 35px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 9px rgba(0,0,0,0.06);
    border-bottom: 3px solid #d4af37;
}

.stat-card h2 {
    font-size: 32px;
    margin: 0;
    color: #b58b22;
}

.stat-card p {
    color: #666;
    margin-bottom: 0;
}

@media (max-width: 900px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 480px) {
    .stats {
        grid-template-columns: 1fr;
    }
}

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 9px rgba(0,0,0,0.06);
        }

        .stat-card h2 {
            font-size: 32px;
            margin: 0;
            color: #b58b22;
        }

        .stat-card p {
            color: #666;
            margin-bottom: 0;
        }

        .management {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 9px rgba(0,0,0,0.06);
        }

        .management-links {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 20px;
        }

        .management-links a {
            display: inline-block;
            padding: 13px 20px;
            background: #111;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }

        .management-links a:hover {
            background: #b58b22;
            color: #111;
        }

        .logout-button {
            padding: 11px 18px;
            background: #b91c1c;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        @media (max-width: 750px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .stats {
                grid-template-columns: 1fr;
            }

            .container {
                width: 92%;
            }

            .management-links {
                flex-direction: column;
            }

            .management-links a {
                text-align: center;
            }
        }
     .analytics-section {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 30px;
    box-shadow: 0 2px 9px rgba(0,0,0,0.06);
}

.category-row {
    margin-bottom: 20px;
}

.category-info {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 8px;
    font-size: 14px;
}

.progress-track {
    width: 100%;
    height: 12px;
    background: #eee;
    border-radius: 10px;
    overflow: hidden;
}

.progress-bar {
    height: 100%;
    background: #d4af37;
    border-radius: 10px;
}
.growth-section {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 25px;
    margin-bottom: 30px;
}

.growth-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 9px rgba(0,0,0,0.06);
}

.growth-row {
    margin-bottom: 18px;
}

.growth-info {
    display: flex;
    justify-content: space-between;
    margin-bottom: 7px;
    font-size: 14px;
}

.growth-track {
    height: 12px;
    background: #eee;
    border-radius: 10px;
    overflow: hidden;
}

.growth-bar {
    height: 100%;
    background: #d4af37;
    border-radius: 10px;
}

@media (max-width: 768px) {
    .growth-section {
        grid-template-columns: 1fr;
    }
}
    </style>

</head>

<body>

<header class="header">

    <div>
        <h1>Mtaa Market</h1>
        <p>Administrator Control Panel</p>
    </div>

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

</header>

<main class="container">

    <section class="welcome">

        <h2>Welcome, <?= escape($_SESSION['full_name']) ?>!</h2>

        <p>
            Monitor and manage the Mtaa Market platform.
        </p>

    </section>

    <section class="stats">

        <div class="stat-card">
            <h2><?= $totalUsers ?></h2>
            <p>Total Registered Users</p>
        </div>

        <div class="stat-card">
            <h2><?= $totalCustomers ?></h2>
            <p>Total Customers</p>
        </div>

        <div class="stat-card">
            <h2><?= $totalSellers ?></h2>
            <p>Total Sellers</p>
        </div>

        <div class="stat-card">
            <h2><?= $totalListings ?></h2>
            <p>Total Listings</p>
        </div>

        <div class="stat-card">
            <h2><?= $activeListings ?></h2>
            <p>Active Listings</p>
        </div>

        <div class="stat-card">
            <h2><?= $totalInquiries ?></h2>
            <p>Total Customer Inquiries</p>
        </div>
        <div class="stat-card">
     <h2><?= $inactivelistings ?></h2>
     <p>Inactive Listings</p>
</div>

<div class="stat-card">
    <h2><?= $totalBusinesses ?></h2>
    <p>Registered Businesses</p>
</div>

<div class="stat-card">
    <h2><?= $verifiedBusinesses ?></h2>
    <p>Verified Businesses</p>
</div>

<div class="stat-card">
    <h2><?= $pendingBusinesses ?></h2>
    <p>Pending Verification</p>
</div>

<div class="stat-card">
    <h2><?= $rejectedBusinesses ?></h2>
    <p>Rejected Businesses</p>
</div>

<div class="stat-card">
    <h2><?= $totalCategories ?></h2>
    <p>Total Categories</p>
</div>

<div class="stat-card">
    <h2><?= $totalInquiries ?></h2>
    <p>Total Inquiries</p>
</div>

<div class="stat-card">
    <h2><?= $readInquiries ?></h2>
    <p>Read Inquiries</p>
</div>

<div class="stat-card">
    <h2><?= $unreadInquiries ?></h2>
    <p>Unread Inquiries</p>
</div>

<div class="stat-card">
    <h2><?= $repliedInquiries ?></h2>
    <p>Replied Inquiries</p>
</div>
    </section>

    <section class="analytics-section">

    <h2>Listings by Category</h2>

    <p>Distribution of products and services across marketplace categories.</p>

    <?php if (empty($categoryStats)): ?>

        <p>No categories available.</p>

    <?php else: ?>

        <?php foreach ($categoryStats as $category): ?>

            <?php
                $percentage = $totalListings > 0
                    ? ($category['listing_count'] / $totalListings) * 100
                    : 0;
            ?>

            <div class="category-row">

                <div class="category-info">

                    <strong>
                        <?= escape($category['category_name']) ?>
                    </strong>

                    <span>
                        <?= (int)$category['listing_count'] ?> listings
                    </span>

                </div>

                <div class="progress-track">

                    <div
                        class="progress-bar"
                        style="width: <?= $percentage ?>%;"
                    ></div>

                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</section>

<section class="growth-section">

    <div class="growth-card">
        <h2>Monthly User Registrations</h2>

        <?php if (empty($userGrowth)): ?>
            <p>No registration data available.</p>
        <?php else: ?>

            <?php
            $maxUsers = max(array_column($userGrowth, 'total'));
            ?>

            <?php foreach ($userGrowth as $growth): ?>

                <?php
                $percentage = $maxUsers > 0
                    ? ($growth['total'] / $maxUsers) * 100
                    : 0;
                ?>

                <div class="growth-row">
                    <div class="growth-info">
                        <strong><?= escape($growth['month']) ?></strong>
                        <span><?= (int)$growth['total'] ?> users</span>
                    </div>

                    <div class="growth-track">
                        <div class="growth-bar"
                             style="width: <?= $percentage ?>%;">
                        </div>
                    </div>
                </div>

            <?php endforeach; ?>

        <?php endif; ?>
    </div>


    <div class="growth-card">
        <h2>Monthly Listings</h2>

        <?php if (empty($listingGrowth)): ?>
            <p>No listing data available.</p>
        <?php else: ?>

            <?php
            $maxListings = max(array_column($listingGrowth, 'total'));
            ?>

            <?php foreach ($listingGrowth as $growth): ?>

                <?php
                $percentage = $maxListings > 0
                    ? ($growth['total'] / $maxListings) * 100
                    : 0;
                ?>

                <div class="growth-row">
                    <div class="growth-info">
                        <strong><?= escape($growth['month']) ?></strong>
                        <span><?= (int)$growth['total'] ?> listings</span>
                    </div>

                    <div class="growth-track">
                        <div class="growth-bar"
                             style="width: <?= $percentage ?>%;">
                        </div>
                    </div>
                </div>

            <?php endforeach; ?>

        <?php endif; ?>
    </div>

</section>
<section class="analytics-section">

    <h2>Recent Customer Inquiries</h2>

    <p>Latest five inquiries received from marketplace customers.</p>

    <?php if (empty($recentInquiries)): ?>

        <p>No customer inquiries have been received yet.</p>

    <?php else: ?>

        <div style="overflow-x: auto;">

            <table style="width: 100%; border-collapse: collapse;">

                <thead>
                    <tr style="background: #f4f5f7; text-align: left;">
                        <th style="padding: 12px;">Customer</th>
                        <th style="padding: 12px;">Email</th>
                        <th style="padding: 12px;">Status</th>
                        <th style="padding: 12px;">Date</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($recentInquiries as $inquiry): ?>

                        <tr style="border-bottom: 1px solid #eee;">

                            <td style="padding: 12px;">
                                <?= escape($inquiry['customer_name']) ?>
                            </td>

                            <td style="padding: 12px;">
                                <?= escape($inquiry['customer_email']) ?>
                            </td>

                            <td style="padding: 12px;">
                                <?= escape($inquiry['status']) ?>
                            </td>

                            <td style="padding: 12px;">
                                <?= date('d M Y', strtotime($inquiry['created_at'])) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</section>

    <section class="management">

        <h2>Platform Management</h2>

        <p>Select an area to manage.</p>

        <div class="management-links">

            <a href="categories.php">
                Manage Categories
            </a>

            <a href="listings.php">
                Manage Listings
            </a>
            
            <a href="sellers.php">
                Manage Sellers
            </a>

            <a href="customers.php">
                Manage Customers
            </a>

            <a href="../marketplace.php">
                View Marketplace
            </a>

            <a href="../index.php">
                Visit Homepage
            </a>
            <a href="inquiries.php">
                Manage Inquiries
            </a>

            <a href="businesses.php">
                Manage Businesses
            </a>
            <a href="export_reports.php">
                Download Marketplace Reports
            </a>
        </div>

    </section>

</main>

</body>
</html>
