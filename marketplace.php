
<?php

require_once __DIR__ . '/config/database.php';

// Escape output safely
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Get search input
$search = trim($_GET['search'] ?? '');

// Get selected category
$categoryId = filter_var(
    $_GET['category'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$categoryId || $categoryId < 1) {
    $categoryId = null;
}

// Fetch categories
$categoryQuery = $pdo->query(
    "SELECT * FROM categories ORDER BY category_name ASC"
);

$categories = $categoryQuery->fetchAll();

// Build marketplace query
$sql = "
    SELECT
        listings.*,
        categories.category_name
    FROM listings
    INNER JOIN categories
        ON listings.category_id = categories.category_id
    WHERE listings.status = 'active'
";

$params = [];

// Search by title, description or location
if ($search !== '') {

    $sql .= "
        AND (
            listings.title LIKE :search1
            OR listings.description LIKE :search2
            OR listings.location LIKE :search3
        )
    ";

    $searchTerm = '%' . $search . '%';

    $params['search1'] = $searchTerm;
    $params['search2'] = $searchTerm;
    $params['search3'] = $searchTerm;

}

// Filter by category
if ($categoryId !== null) {

    $sql .= " AND listings.category_id = :category_id";

    $params['category_id'] = $categoryId;

}

$sql .= " ORDER BY listings.created_at DESC";

$listingQuery = $pdo->prepare($sql);
$listingQuery->execute($params);

$listings = $listingQuery->fetchAll();

$totalListings = count($listings);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Marketplace | MtaaMarket</title>

    <meta name="description"
          content="Explore local products and services on MtaaMarket.">

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body>

<!-- NAVIGATION -->

<header class="site-header">

    <div class="container navbar">

        <a href="index.php" class="logo">
            MTAA<span>MARKET</span>
            <small>YOUR NEIGHBOURHOOD MARKETPLACE</small>
        </a>

        <button class="menu-toggle"
                id="menuToggle"
                aria-label="Toggle navigation">
            ☰
        </button>

        <nav class="nav-links" id="navLinks">

            <a href="index.php">Home</a>

            <a href="marketplace.php" class="active">Marketplace</a>

            <a href="index.php#categories">Categories</a>

            <a href="index.php#how-it-works">How It Works</a>

            <a href="contact.php">Contact</a>

        </nav>

        <div class="nav-actions">

            <a href="login.php" class="login-link">Login</a>

            <a href="register.php" class="btn btn-gold">
                Join MtaaMarket
            </a>

        </div>

    </div>

</header>


<!-- MARKETPLACE HERO -->

<section class="marketplace-hero">

    <div class="container">

        <span class="eyebrow">DISCOVER YOUR LOCAL MARKET</span>

        <h1>Explore the <span>Marketplace.</span></h1>

        <p>
            Find products, discover businesses and connect
            with service providers around your community.
        </p>

        <form method="GET" action="marketplace.php"
              class="marketplace-search">

            <input
                type="search"
                name="search"
                value="<?= e($search) ?>"
                placeholder="Search products, services or locations..."
                aria-label="Search marketplace"
            >

            <?php if ($categoryId !== null): ?>
                <input type="hidden"
                       name="category"
                       value="<?= e($categoryId) ?>">
            <?php endif; ?>

            <button type="submit" class="btn btn-gold">
                Search
            </button>

        </form>

    </div>

</section>


<!-- MARKETPLACE CONTENT -->

<section class="section marketplace-section">

    <div class="container">

        <div class="section-heading">

            <div>

                <span class="eyebrow">FIND WHAT YOU NEED</span>

                <h2>Local <span>Discoveries</span></h2>

                <p>
                    <?= $totalListings ?> listing(s) found.
                </p>

            </div>

        </div>


        <!-- CATEGORY FILTER -->

        <div class="marketplace-categories">

            <a
                href="marketplace.php"
                class="filter-chip <?= $categoryId === null ? 'selected' : '' ?>"
            >
                All Categories
            </a>

            <?php foreach ($categories as $category): ?>

                <a
                    href="marketplace.php?category=<?= e($category['category_id']) ?>"
                    class="filter-chip <?= $categoryId == $category['category_id'] ? 'selected' : '' ?>"
                >
                    <?= e($category['category_name']) ?>
                </a>

            <?php endforeach; ?>

        </div>


        <!-- LISTINGS -->

        <div class="listing-grid">

            <?php if ($totalListings > 0): ?>

                
<?php foreach ($listings as $listing): ?>

    <article class="listing-card">

        <div class="listing-image">

            <?php if (!empty($listing['image'])): ?>

                <img
                    src="<?= e($listing['image']) ?>"
                    alt="<?= e($listing['title']) ?>"
                >

            <?php else: ?>

                <div class="image-placeholder">
                    ✦
                </div>

            <?php endif; ?>

            <span class="listing-tag">
                <?= e($listing['category_name']) ?>
            </span>

        </div>

        <div class="listing-details">

            <h3><?= e($listing['title']) ?></h3>

            <p class="listing-location">
                📍 <?= e($listing['location'] ?: 'Location not specified') ?>
            </p>

            <div class="listing-description">
                <?= e($listing['description'] ?: 'Contact the seller for more information.') ?>
            </div>

            <div class="listing-bottom">

                <strong>
                    KSh <?= number_format((float) $listing['price'], 2) ?>
                </strong>

                <a
                    href="view_listing.php?id=<?= (int) $listing['listing_id'] ?>"
                    class="view-link"
                >
                    View Details →
                </a>

            </div>

        </div>

    </article>

<?php endforeach; ?>

<?php else: ?>

    <div class="empty-state">

        <h3>No listings found</h3>

        <p>
            Try another search or select a different category.
        </p>

        <br>

        <a href="marketplace.php" class="btn btn-gold">
            View All Listings
        </a>

    </div>

<?php endif; ?>

</div>

</div>

</section>


<!-- FOOTER -->

<footer class="site-footer">

    <div class="container footer-bottom">

        <p>
            &copy; <?= date('Y') ?> MtaaMarket. All rights reserved.
        </p>

        <span>MADE FOR LOCAL COMMUNITIES.</span>

    </div>

</footer>

<script src="assets/js/script.js"></script>

</body>

</html>
