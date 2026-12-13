
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../dashboard.php');
    exit;
}

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        bp.profile_id,
        bp.user_id,
        bp.business_name,
        bp.description,
        bp.location,
        bp.business_phone,
        bp.business_email,
        bp.verification_status,
        bp.created_at,
        u.full_name,
        u.email AS owner_email
    FROM business_profiles bp
    INNER JOIN users u ON bp.user_id = u.user_id
    WHERE u.role = 'seller'
";

$params = [];

if ($search !== '') {
    $sql .= "
        AND (
            bp.business_name LIKE ?
            OR bp.location LIKE ?
            OR bp.business_phone LIKE ?
            OR u.full_name LIKE ?
            OR bp.business_email LIKE ?
        )
    ";

    $term = "%$search%";
    $params = [$term, $term, $term, $term, $term];
}

$sql .= " ORDER BY bp.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$businesses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$csrf = csrfToken();

$totalBusinesses = (int) $pdo->query(
    "SELECT COUNT(*)
     FROM business_profiles bp
     INNER JOIN users u ON bp.user_id = u.user_id
     WHERE u.role = 'seller'"
)->fetchColumn();

$totalOwners = (int) $pdo->query(
    "SELECT COUNT(DISTINCT bp.user_id)
     FROM business_profiles bp
     INNER JOIN users u ON bp.user_id = u.user_id
     WHERE u.role = 'seller'"
)->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Businesses | MtaaMarket</title>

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
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

header h2 {
    color: #d4af37;
}

header a {
    color: white;
    text-decoration: none;
    margin-left: 15px;
}

.container {
    width: 94%;
    max-width: 1300px;
    margin: 30px auto;
}

.heading {
    margin-bottom: 25px;
}

.heading p {
    color: #777;
    margin-top: 8px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 8px #0000000d;
}

.stat-card p {
    color: #777;
    margin-bottom: 12px;
}

.stat-card h2 {
    font-size: 28px;
}

.search-form {
    background: white;
    padding: 18px;
    border-radius: 10px;
    margin-bottom: 20px;
    display: flex;
    gap: 10px;
}

input {
    flex: 1;
    min-width: 0;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
}

button, .reset {
    padding: 12px 18px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
    font-size: 14px;
}

button {
    background: #d4af37;
    color: #111;
    font-weight: bold;
}

.reset {
    background: #eee;
    color: #222;
}

.table-wrap {
    background: white;
    border-radius: 10px;
    overflow-x: auto;
    box-shadow: 0 2px 8px #0000000d;
}

table {
    width: 100%;
    min-width: 1000px;
    border-collapse: collapse;
}

th, td {
    padding: 16px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

th {
    background: #171717;
    color: #d4af37;
    font-size: 13px;
}

td {
    font-size: 14px;
}

.empty {
    text-align: center;
    padding: 30px;
    color: #777;
}

@media(max-width: 600px) {
    .stats {
        grid-template-columns: 1fr;
    }

    .search-form {
        flex-direction: column;
    }

    .search-form input,
    .search-form button,
    .search-form .reset {
        width: 100%;
    }

    header nav {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }

    header a {
        margin-left: 0;
    }
}
</style>
</head>

<body>

<header>
    <h2>MtaaMarket Admin</h2>

    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="categories.php">Categories</a>
        <a href="listings.php">Listings</a>
        <a href="sellers.php">Sellers</a>
        <a href="businesses.php">Businesses</a>
    </nav>
</header>

<main class="container">

    <div class="heading">
        <h1>Business Management</h1>
        <p>View registered business profiles and their owners.</p>
    </div>

    <section class="stats">

        <div class="stat-card">
            <p>Total Registered Businesses</p>
            <h2><?= $totalBusinesses ?></h2>
        </div>

        <div class="stat-card">
            <p>Business Owners</p>
            <h2><?= $totalOwners ?></h2>
        </div>

    </section>

    <form method="GET" class="search-form">

        <input
            type="text"
            name="search"
            placeholder="Search business, owner, location or phone"
            value="<?= escape($search) ?>"
        >

        <button type="submit">Search</button>

        <a href="businesses.php" class="reset">Reset</a>

    </form>

    <div class="table-wrap">

        <table>

            <thead>
                <tr>
                    <th>Business ID</th>
                    <th>Business Name</th>
                    <th>Owner</th>
                    <th>Owner Email</th>
                    <th>Business Email</th>
                    <th>Phone</th>
                    <th>Location</th>
                    <th>Registered</th>
                    <th>Verification Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php if (empty($businesses)): ?>

                <tr>
                    <td colspan="10" class="empty">
                        No business profiles found.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($businesses as $business): ?>

                    <tr>
                        <td>
                            <?= (int) $business['profile_id'] ?>
                        </td>

                        <td>
                            <strong>
                                <?= escape($business['business_name']) ?>
                            </strong>
                        </td>

                        <td>
                            <?= escape($business['full_name']) ?>
                        </td>

                        <td>
                            <?= escape($business['owner_email']) ?>
                        </td>

                        <td>
                            <?= escape($business['business_email'] ?? 'Not provided') ?>
                        </td>

                        <td>
                            <?= escape($business['business_phone'] ?? 'Not provided') ?>
                        </td>

                        <td>
                            <?= escape($business['location'] ?? 'Not provided') ?>
                        </td>

                        <td>
                            <?= escape($business['created_at'] ?? '') ?>
                        </td>
                        <td>
    <strong>
        <?= escape(ucfirst($business['verification_status'])) ?>
    </strong>

    <form method="POST" action="verify_business.php"
          style="margin-top:10px;">

        <input type="hidden" name="csrf_token"
               value="<?= escape($csrf) ?>">

        <input type="hidden" name="profile_id"
               value="<?= (int) $business['profile_id'] ?>">

        <select name="verification_status" required>
            <option value="pending">Pending</option>
            <option value="verified">Verified</option>
            <option value="rejected">Rejected</option>
        </select>

        <button type="submit">Update Status</button>
    </form>
</td>
                            <a href="business_details.php?id=<?= (int) $business['profile_id'] ?>"
                            style="background:#d4af37;color:#111;padding:8px 12px;
                            border-radius:5px;text-decoration:none;font-weight:bold;">
                            View Details
                             </a>
                         </td>
                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</main>

</body>
</html>
