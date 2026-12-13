
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../dashboard.php');
    exit;
}

$businessId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$businessId) {
    exit('Invalid business ID.');
}

$sql = "
    SELECT
        bp.*,
        u.full_name,
        u.email AS owner_email,
        u.phone AS owner_phone
    FROM business_profiles bp
    INNER JOIN users u ON bp.user_id = u.user_id
    WHERE bp.profile_id = ?
      AND u.role = 'seller'
    LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$businessId]);
$business = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$business) {
    exit('Business profile not found.');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Business Details | MtaaMarket</title>

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #f5f5f5;
    color: #222;
}

header {
    background: #111;
    color: white;
    padding: 20px 5%;
}

header h2 {
    color: #d4af37;
}

.container {
    width: 92%;
    max-width: 850px;
    margin: 35px auto;
}

.card {
    background: white;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 2px 10px #00000012;
}

h1 {
    margin-bottom: 10px;
}

.subtitle {
    color: #777;
    margin-bottom: 25px;
}

.detail {
    padding: 16px 0;
    border-bottom: 1px solid #eee;
}

.detail strong {
    display: block;
    color: #777;
    font-size: 13px;
    margin-bottom: 7px;
}

.detail span {
    font-size: 16px;
    overflow-wrap: anywhere;
}

.description {
    line-height: 1.7;
    white-space: pre-wrap;
}

.back {
    display: inline-block;
    margin-top: 25px;
    background: #d4af37;
    color: #111;
    padding: 12px 18px;
    text-decoration: none;
    border-radius: 6px;
    font-weight: bold;
}

@media(max-width: 600px) {
    .card {
        padding: 20px;
    }
}
</style>
</head>

<body>

<header>
    <h2>MtaaMarket Admin</h2>
</header>

<main class="container">
    <section class="card">

        <h1><?= escape($business['business_name']) ?></h1>
        <p class="subtitle">Complete Business Profile</p>

        <div class="detail">
            <strong>Business ID</strong>
            <span><?= (int) $business['profile_id'] ?></span>
        </div>

        <div class="detail">
            <strong>Business Name</strong>
            <span><?= escape($business['business_name']) ?></span>
        </div>

        <div class="detail">
            <strong>Business Description</strong>
            <span class="description"><?= escape($business['description'] ?? 'Not provided') ?></span>
        </div>

        <div class="detail">
            <strong>Business Location</strong>
            <span><?= escape($business['location'] ?? 'Not provided') ?></span>
        </div>

        <div class="detail">
            <strong>Business Phone</strong>
            <span><?= escape($business['business_phone'] ?? 'Not provided') ?></span>
        </div>

        <div class="detail">
            <strong>Business Email</strong>
            <span><?= escape($business['business_email'] ?? 'Not provided') ?></span>
        </div>

        <div class="detail">
            <strong>Business Owner</strong>
            <span><?= escape($business['full_name']) ?></span>
        </div>

        <div class="detail">
            <strong>Owner Email</strong>
            <span><?= escape($business['owner_email']) ?></span>
        </div>

        <div class="detail">
            <strong>Owner Phone</strong>
            <span><?= escape($business['owner_phone'] ?? 'Not provided') ?></span>
        </div>

        <div class="detail">
            <strong>Date Registered</strong>
            <span><?= escape($business['created_at'] ?? 'Not available') ?></span>
        </div>

        <a href="businesses.php" class="back">Back to Businesses</a>

    </section>
</main>

</body>
</html>
