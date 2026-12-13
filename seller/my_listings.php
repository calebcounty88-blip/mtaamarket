
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

if (($_SESSION['role'] ?? '') !== 'seller') {
    header('Location: ../dashboard.php');
    exit;
}

$sellerId = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT
        listings.*,
        categories.category_name
    FROM listings
    INNER JOIN categories
        ON listings.category_id = categories.category_id
    WHERE listings.user_id = ?
    ORDER BY listings.created_at DESC
");

$stmt->execute([$sellerId]);
$listings = $stmt->fetchAll();

$csrf = csrfToken();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Listings | MtaaMarket</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .listing-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
            font-size: 13px;
        }

        .listing-table th,
        .listing-table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        .listing-table th {
            background: #f5f1e8;
        }

        .listing-image {
            width: 65px;
            height: 55px;
            object-fit: cover;
            border-radius: 6px;
        }

        .listing-status {
            font-weight: bold;
            text-transform: capitalize;
        }

        .listing-table-wrap {
            overflow-x: auto;
        }

        .action-links {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }

        .edit-link {
            color: #987323;
            font-weight: bold;
            text-decoration: none;
        }

        .delete-button {
            background: #a83232;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
        }

        .delete-button:hover {
            background: #812424;
        }

        .add-listing {
            display: inline-block;
            margin-top: 10px;
        }
    </style>
</head>

<body>

<section class="auth-page">

    <div class="auth-container" style="max-width: 1000px;">

        <div class="auth-card">

            <h1>My Listings</h1>
            
            <?php if(isset($_GET['updated'])): ?>
                <p style="color: green; font-weight: bold;">
                    Listing updated successfully.
            </p>
            <?php endif; ?>

            <?php if(isset($_GET['deleted'])): ?>
                <p style="color: green; font-weight: bold;">
                    Listing deleted successfully.
                </p>
                <?php endif; ?>

                <?php if(isset($_GET['deactivated'])): ?>
                <p style="color: #b8860b; font-weight: bold;">
                    This listing had customer inquiries and has been deactivated 
                    successfully.
                </p>
                <?php endif; ?>

                <?php if(isset($_GET['reactivated'])): ?>
                    <p style="color: green; font-weight: bold;">
                        Listing reactivated successfully and is now visible to customers.
                    </p>
                    <?php endif; ?>


            <p class="auth-subtitle">
                View and manage your published products and services.
            </p>

            <a href="add_listing.php" class="btn add-listing">
                + Add New Listing
            </a>

            <?php if (empty($listings)): ?>

                <p style="margin-top: 25px;">
                    You have not published any listings yet.
                </p>

            <?php else: ?>

                <div class="listing-table-wrap">

                    <table class="listing-table">

                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($listings as $listing): ?>

                            <tr>

                                <td>
                                    <?php if (!empty($listing['image'])): ?>

                                        <img
                                            src="../<?= escape($listing['image']) ?>"
                                            class="listing-image"
                                            alt="<?= escape($listing['title']) ?>"
                                        >

                                    <?php else: ?>

                                        No image

                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= escape($listing['title']) ?>
                                </td>

                                <td>
                                    <?= escape($listing['category_name']) ?>
                                </td>

                                <td>
                                    KSh <?= number_format((float)$listing['price'], 2) ?>
                                </td>

                                <td>
                                    <?= escape($listing['location']) ?>
                                </td>

                                <td class="listing-status">
                                    <?= escape($listing['status']) ?>
                                </td>

                                <td>

                                    <div class="action-links">

    <a
        href="edit_listing.php?id=<?= (int)$listing['listing_id'] ?>"
        class="edit-link"
    >
        Edit
    </a>

    <?php if ($listing['status'] === 'inactive'): ?>

        <form action="update_listing_status.php" method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= escape($csrf) ?>">

            <input type="hidden" name="listing_id"
                   value="<?= (int)$listing['listing_id'] ?>">

            <input type="hidden" name="status" value="active">

            <button type="submit" class="edit-link">
                Reactivate
            </button>

        </form>

    <?php else: ?>

        <form
            action="delete_listing.php"
            method="POST"
            onsubmit="return confirm('This listing will be deleted if it has no inquiries, or deactivated if customer inquiries exist. Continue?');"
        >

            <input type="hidden" name="csrf_token"
                   value="<?= escape($csrf) ?>">

            <input type="hidden" name="listing_id"
                   value="<?= (int)$listing['listing_id'] ?>">

            <button type="submit" class="delete-button">
                Delete / Deactivate
            </button>

        </form>

    <?php endif; ?>

</div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

            <br>

            <a href="dashboard.php">
                Back to Seller Dashboard
            </a>

        </div>

    </div>

</section>

</body>
</html>

