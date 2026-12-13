
<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';

// Fetch marketplace categories
$categoryQuery = $pdo->query(
    "SELECT * FROM categories ORDER BY category_name ASC LIMIT 8"
);

$categories = $categoryQuery->fetchAll();

// Fetch latest active marketplace listings
$listingQuery = $pdo->query(
    "SELECT 
        listings.*,
        categories.category_name
     FROM listings
     INNER JOIN categories
        ON listings.category_id = categories.category_id
     WHERE listings.status = 'active'
     ORDER BY listings.created_at DESC
     LIMIT 8"
);

$listings = $listingQuery->fetchAll();

// Safely display database content
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="MtaaMarket connects you with local shops, products and trusted services around your neighbourhood.">

    <title>MtaaMarket | Your Neighbourhood, One Marketplace</title>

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

            <a href="marketplace.php">Marketplace</a>

            <a href="index.php#categories">Categories</a>

            <a href="index.php#how-it-works">How It Works</a>

            <a href="contact.php">Contact</a>

        </nav>

        <div class="nav-actions">

            <?php if (isLoggedIn()): ?>

                <span>
                    Welcome, <?= escape($_SESSION['full_name']) ?>
                </span>

                <form action="logout.php" method="POST">
                    <input type="hidden"
                           name="csrf_token"
                           value="<?= escape(csrfToken()) ?>">

                    <button type="submit" class="btn">
                        Logout
                    </button>
                </form>

            <?php else: ?>

                <a href="login.php" class="login-link">
                    Login
                </a>

                <a href="register.php" class="btn btn-gold">
                    Join MtaaMarket
                </a>

            <?php endif; ?>

        </div>

    </div>

</header>


<!-- HERO SECTION -->

<section class="hero">

    <div class="container hero-content">

        <div class="hero-text">

            <span class="eyebrow">
                YOUR COMMUNITY. YOUR MARKETPLACE.
            </span>

            <h1>
                Discover More.<br>
                Shop <span>Local.</span><br>
                Grow Together.
            </h1>

            <p>
                Find amazing products, discover trusted local businesses
                and connect with service providers right in your neighbourhood.
            </p>

            <form action="marketplace.php" method="GET" class="hero-search">

                <input
                    type="search"
                    name="search"
                    placeholder="What are you looking for?"
                    aria-label="Search marketplace"
                >

                <button type="submit" class="btn btn-gold">
                    Search
                </button>

            </form>

            <div class="hero-trust">

                <span>✓ Local businesses</span>

                <span>✓ Trusted services</span>

                <span>✓ Community deals</span>

            </div>

        </div>

        <div class="hero-visual">

            <div class="hero-card hero-card-main">

                <div class="hero-card-icon">🛍️</div>

                <span>DISCOVER LOCAL</span>

                <h3>Your next favourite shop is closer than you think.</h3>

            </div>

            <div class="floating-card floating-card-top">
                <span>📍</span>
                <div>
                    <strong>Right Around You</strong>
                    <small>Explore your neighbourhood</small>
                </div>
            </div>

            <div class="floating-card floating-card-bottom">
                <span>✨</span>
                <div>
                    <strong>Support Local</strong>
                    <small>Help your community grow</small>
                </div>
            </div>

        </div>

    </div>

</section>


<!-- TRUST STRIP -->

<section class="trust-strip">

    <div class="container trust-items">

        <div>
            <strong>LOCAL</strong>
            <span>Discover nearby businesses</span>
        </div>

        <div>
            <strong>CONVENIENT</strong>
            <span>Find what you need easily</span>
        </div>

        <div>
            <strong>CONNECTED</strong>
            <span>Connect with local sellers</span>
        </div>

    </div>

</section>


<!-- CATEGORIES -->

<section class="section categories-section" id="categories">

    <div class="container">

        <div class="section-heading">

            <div>
                <span class="eyebrow">EXPLORE THE MARKETPLACE</span>
                <h2>Explore <span>Categories</span></h2>
                <p>Find products and services that meet your everyday needs.</p>
            </div>

            <a href="marketplace.php" class="text-link">
                View Marketplace →
            </a>

        </div>

        <div class="category-grid">

            <?php if (count($categories) > 0): ?>

                <?php foreach ($categories as $category): ?>

                    <a
                        href="marketplace.php?category=<?= e($category['category_id']) ?>"
                        class="category-card"
                    >

                        <div class="category-icon">✦</div>

                        <h3><?= e($category['category_name']) ?></h3>

                        <span>Explore category →</span>

                    </a>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty-state">
                    <h3>Categories coming soon</h3>
                    <p>Our marketplace categories will appear here.</p>
                </div>

            <?php endif; ?>

        </div>

    </div>

</section>


<!-- LATEST LISTINGS -->

<section class="section listings-section">

    <div class="container">

        <div class="section-heading">

            <div>
                <span class="eyebrow">WHAT'S HAPPENING AROUND YOU</span>
                <h2>Latest <span>Discoveries</span></h2>
                <p>Explore the latest products and services listed by local sellers.</p>
            </div>

            <a href="marketplace.php" class="text-link">
                Explore All →
            </a>

        </div>

        <div class="listing-grid">

            <?php if (count($listings) > 0): ?>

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
                                    <span>✦</span>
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

                            <div class="listing-bottom">

                                <strong>
                                    KSh <?= number_format((float) $listing['price'], 2) ?>
                                </strong>

                                <a
    href="view_listing.php?id=<?= (int) $listing['listing_id'] ?>"
    class="view-link"
>
    View →
</a>
                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty-state">
                    <h3>Be among the first to discover MtaaMarket</h3>
                    <p>New products and services will appear here as sellers join.</p>
                </div>

            <?php endif; ?>

        </div>

    </div>

</section>


<!-- HOW IT WORKS -->

<section class="section how-section" id="how-it-works">

    <div class="container">

        <div class="section-heading centered">

            <span class="eyebrow">SIMPLE. LOCAL. CONVENIENT.</span>

            <h2>How <span>MtaaMarket</span> Works</h2>

            <p>Three simple steps to connect with your local marketplace.</p>

        </div>

        <div class="steps-grid">

            <div class="step-card">

                <span class="step-number">01</span>

                <div class="step-icon">🔎</div>

                <h3>Discover</h3>

                <p>Search for products, shops and services in your community.</p>

            </div>

            <div class="step-card">

                <span class="step-number">02</span>

                <div class="step-icon">🤝</div>

                <h3>Connect</h3>

                <p>Contact local sellers and service providers directly.</p>

            </div>

            <div class="step-card">

                <span class="step-number">03</span>

                <div class="step-icon">🌟</div>

                <h3>Grow Together</h3>

                <p>Support local businesses and help your community thrive.</p>

            </div>

        </div>

    </div>

</section>


<!-- SELLER CALL TO ACTION -->

<section class="seller-cta">

    <div class="container seller-cta-content">

        <div>

            <span class="eyebrow">ARE YOU A BUSINESS OWNER?</span>

            <h2>Bring Your Business<br>Closer to Customers.</h2>

            <p>
                Showcase your products and services.
                Reach more people and grow your local business.
            </p>

        </div>

        <a href="register.php" class="btn btn-gold btn-large">
            Start Selling Today →
        </a>

    </div>

</section>


<!-- FOOTER -->

<footer class="site-footer">

    <div class="container footer-grid">

        <div class="footer-brand">

            <a href="index.php" class="logo">
                MTAA<span>MARKET</span>
                <small>YOUR NEIGHBOURHOOD MARKETPLACE</small>
            </a>

            <p>
                Connecting communities, empowering local businesses
                and making neighbourhood shopping easier.
            </p>

        </div>

        <div>

            <h3>Explore</h3>

            <a href="marketplace.php">Marketplace</a>
            <a href="#categories">Categories</a>
            <a href="#how-it-works">How It Works</a>

        </div>

        <div>

            <h3>Account</h3>

            <a href="login.php">Login</a>
            <a href="register.php">Create Account</a>

        </div>

        <div>

            <h3>Support</h3>

            <a href="about.php">About Us</a>
            <a href="contact.php">Contact Us</a>

        </div>

    </div>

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
