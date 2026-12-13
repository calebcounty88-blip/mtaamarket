
<?php

require_once __DIR__ . '/../config/auth.php';

requireLogin();

if ($_SESSION['role'] !== 'customer') {
    header('Location: ../dashboard.php');
    exit;
}

$customerName = $_SESSION['full_name'];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Dashboard | MtaaMarket</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<section class="auth-page">

    <div class="auth-container">

        <div class="auth-card">

            <h1>Customer Dashboard</h1>

            <p class="auth-subtitle">
                Welcome, <?= escape($customerName) ?>!
            </p>

            <h3>Welcome to MtaaMarket</h3>

            <p>
                Discover products and services available
                in your neighbourhood.
            </p>

            <br>

            <a href="../marketplace.php" class="btn">
                Explore Marketplace
            </a>

            <br><br>

            <a href="inquiries.php" class="btn">
                My Inquiries
            </a>

            <br><br>

            <a href="../index.php">
                Back to Homepage
            </a>

            <br><br>

            <form action="../logout.php" method="POST">

                <input type="hidden" name="csrf_token"
                       value="<?= escape(csrfToken()) ?>">

                <button type="submit" class="btn">
                    Logout
                </button>

            </form>

        </div>

    </div>

</section>

</body>
</html>
