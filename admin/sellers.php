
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
        u.user_id,
        u.full_name,
        u.email,
        u.phone,
        u.created_at,
        COUNT(l.listing_id) AS total_listings,
        SUM(CASE WHEN l.status = 'active' THEN 1 ELSE 0 END) AS active_listings
    FROM users u
    LEFT JOIN listings l ON u.user_id = l.user_id
    WHERE u.role = 'seller'
";

$params = [];

if ($search !== '') {
    $sql .= " AND (
        u.full_name LIKE ?
        OR u.email LIKE ?
        OR u.phone LIKE ?
    )";

    $term = "%$search%";
    $params = [$term, $term, $term];
}

$sql .= "
    GROUP BY
        u.user_id,
        u.full_name,
        u.email,
        u.phone,
        u.created_at
    ORDER BY u.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sellers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalSellers = (int) $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role = 'seller'"
)->fetchColumn();

$totalSellerListings = (int) $pdo->query(
    "SELECT COUNT(*) FROM listings l
     INNER JOIN users u ON l.user_id = u.user_id
     WHERE u.role = 'seller'"
)->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Sellers | MtaaMarket</title>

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
            max-width: 1200px;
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
            min-width: 750px;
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

        .count {
            background: #fff5d6;
            color: #806000;
            padding: 6px 10px;
            border-radius: 20px;
            font-weight: bold;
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
    </nav>
</header>

<main class="container">

    <div class="heading">
        <h1>Seller Management</h1>
        <p>View registered sellers and monitor their marketplace listings.</p>
    </div>

    <section class="stats">
        <div class="stat-card">
            <p>Total Registered Sellers</p>
            <h2><?= $totalSellers ?></h2>
        </div>

        <div class="stat-card">
            <p>Total Seller Listings</p>
            <h2><?= $totalSellerListings ?></h2>
        </div>
    </section>

    <form method="GET" class="search-form">
        <input
            type="text"
            name="search"
            placeholder="Search seller name, email or phone"
            value="<?= escape($search) ?>"
        >

        <button type="submit">Search</button>

        <a href="sellers.php" class="reset">Reset</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Seller ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Total Listings</th>
                    <th>Active Listings</th>
                    <th>Registered</th>
                </tr>
            </thead>

            <tbody>

            <?php if (empty($sellers)): ?>

                <tr>
                    <td colspan="7" class="empty">
                        No sellers found.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($sellers as $seller): ?>

                    <tr>
                        <td><?= (int) $seller['user_id'] ?></td>

                        <td>
                            <strong><?= escape($seller['full_name']) ?></strong>
                        </td>

                        <td><?= escape($seller['email']) ?></td>

                        <td><?= escape($seller['phone'] ?? 'Not provided') ?></td>

                        <td>
                            <span class="count">
                                <?= (int) $seller['total_listings'] ?>
                            </span>
                        </td>

                        <td><?= (int) $seller['active_listings'] ?></td>

                        <td>
                            <?= escape($seller['created_at'] ?? '') ?>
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
