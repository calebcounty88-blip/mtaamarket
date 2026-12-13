
<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

// Get listing ID from URL
$listingId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$listingId) {
    exit('Invalid listing ID.');
}

// Fetch listing and seller details

$stmt = $pdo->prepare("
    SELECT
        listings.*,
        categories.category_name,
        users.full_name AS seller_name,
        users.phone AS seller_phone,
        business_profiles.business_name,
        business_profiles.location AS business_location,
        business_profiles.business_phone,
        business_profiles.business_email,
        business_profiles.verification_status
    FROM listings
    INNER JOIN categories
        ON listings.category_id = categories.category_id
    INNER JOIN users
        ON listings.user_id = users.user_id
    LEFT JOIN business_profiles
        ON users.user_id = business_profiles.user_id
    WHERE listings.listing_id = ?
      AND listings.status = 'active'
    LIMIT 1
");

$stmt->execute([$listingId]);
$listing = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$listing) {
    http_response_code(404);
    exit('This listing is unavailable or has been removed.');
}

$pageTitle = $listing['title'];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= escape($pageTitle) ?> | MtaaMarket</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .listing-details {
            max-width: 1000px;
            margin: 50px auto;
            padding: 20px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 35px;
        }

        .listing-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 12px;
            background: #eee;
        }

        .listing-info {
            padding: 15px;
        }

        .listing-price {
            color: #c49a35;
            font-size: 28px;
            font-weight: bold;
            margin: 20px 0;
        }

        .seller-box {
            background: #f5f5f5;
            padding: 20px;
            border-radius: 10px;
            margin-top: 25px;
            color: #222;
        }

        .inquiry-button {
            display: inline-block;
            background: #c49a35;
            color: #111;
            padding: 12px 22px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            margin-top: 20px;
        }

        @media(max-width: 700px) {
            .listing-details {
                grid-template-columns: 1fr;
                margin: 20px auto;
            }

            .listing-image {
                height: 280px;
            }
        }
        .verified-badge {
    display: inline-block;
    background: #e6f7ec;
    color: #187a3b;
    padding: 8px 14px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: bold;
    margin: 12px 0;
}
    </style>
</head>

<body>

<div class="listing-details">

    <div>
        <?php if (!empty($listing['image'])): ?>
            <img
                src="<?= escape($listing['image']) ?>"
                alt="<?= escape($listing['title']) ?>"
                class="listing-image"
            >
        <?php else: ?>
            <div class="listing-image"></div>
        <?php endif; ?>
    </div>

    <div class="listing-info">

        <p><?= escape($listing['category_name']) ?></p>

        <h1><?= escape($listing['title']) ?></h1>

        <div class="listing-price">
            KSh <?= number_format((float)$listing['price'], 2) ?>
        </div>

        <h3>Description</h3>

        <p>
            <?= nl2br(escape($listing['description'] ?? 'No description provided.')) ?>
        </p>

        <p>
            <strong>Location:</strong>
            <?= escape($listing['location'] ?? 'Not specified') ?>
        </p>

        <div class="seller-box">

            <h3>Seller Information</h3>
            <?php if (($listing['verification_status'] ?? '') === 'verified'): ?>

    <div class="verified-badge">
        ✓ Verified Business
    </div>

<?php endif; ?>
            <p>
                <strong>Name:</strong>
                <?= escape($listing['seller_name']) ?>
            </p>

            <?php if (!empty($listing['business_name'])): ?>
    <p>
        <strong>Business Name:</strong>
        <?= escape($listing['business_name']) ?>
    </p>
<?php endif; ?>

<?php if (!empty($listing['business_location'])): ?>
    <p>
        <strong>Business Location:</strong>
        <?= escape($listing['business_location']) ?>
    </p>
<?php endif; ?>

<p>
    <strong>Phone:</strong>
    <?= escape(
        $listing['business_phone']
        ?: ($listing['seller_phone'] ?? 'Not provided')
    ) ?>
</p>

<?php if (!empty($listing['business_email'])): ?>
    <p>
        <strong>Email:</strong>
        <?= escape($listing['business_email']) ?>
    </p>
<?php endif; ?>
        </div>

        <a href="contact_seller.php?id=<?= (int)$listing['listing_id'] ?>"
          Class="inquiry-button"

          >
              Contact Seller
        </a>
        <br><br>

        <a href="marketplace.php">
            Back to Marketplace
        </a>

    </div>

</div>

</body>
</html>