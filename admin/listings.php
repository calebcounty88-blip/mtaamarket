
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../dashboard.php');
    exit;
}

$message = '';
$messageType = 'success';

// Handle admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        http_response_code(403);
        exit('Invalid request. Please refresh and try again.');
    }

    $listingId = filter_input(INPUT_POST, 'listing_id', FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? '';

    if (!$listingId) {
        $message = 'Invalid listing selected.';
        $messageType = 'error';
    } elseif ($action === 'activate' || $action === 'deactivate') {
        $newStatus = $action === 'activate' ? 'active' : 'inactive';

        $stmt = $pdo->prepare(
            "UPDATE listings SET status = ? WHERE listing_id = ?"
        );
        $stmt->execute([$newStatus, $listingId]);

        $message = 'Listing status updated successfully.';
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare(
            "SELECT image FROM listings WHERE listing_id = ?"
        );
        $stmt->execute([$listingId]);
        $listing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($listing) {
            $delete = $pdo->prepare(
                "DELETE FROM listings WHERE listing_id = ?"
            );
            $delete->execute([$listingId]);

            // Delete only images created using the listing upload filename format.
            $imageName = basename($listing['image'] ?? '');

            if (preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $imageName)) {
                $imagePath = __DIR__ . '/../assets/images/listings/' . $imageName;

                if (is_file($imagePath)) {
                    unlink($imagePath);
                }
            }

            $message = 'Listing deleted successfully.';
        } else {
            $message = 'Listing not found.';
            $messageType = 'error';
        }
    }

    $_SESSION['listing_message'] = $message;
    $_SESSION['listing_message_type'] = $messageType;

    header('Location: listings.php');
    exit;
}

// Display one-time message
if (isset($_SESSION['listing_message'])) {
    $message = $_SESSION['listing_message'];
    $messageType = $_SESSION['listing_message_type'] ?? 'success';

    unset($_SESSION['listing_message'], $_SESSION['listing_message_type']);
}

// Search and filters
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$categoryFilter = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);

$sql = "
    SELECT
        l.listing_id,
        l.title,
        l.description,
        l.price,
        l.location,
        l.image,
        l.status,
        l.created_at,
        u.full_name,
        u.email,
        c.category_name
    FROM listings l
    LEFT JOIN users u ON l.user_id = u.user_id
    LEFT JOIN categories c ON l.category_id = c.category_id
    WHERE 1 = 1
";

$params = [];

if ($search !== '') {
    $sql .= " AND (
        l.title LIKE ?
        OR l.location LIKE ?
        OR u.full_name LIKE ?
        OR u.email LIKE ?
    )";

    $term = "%$search%";
    array_push($params, $term, $term, $term, $term);
}

if (in_array($statusFilter, ['active', 'inactive'], true)) {
    $sql .= " AND l.status = ?";
    $params[] = $statusFilter;
}

if ($categoryFilter) {
    $sql .= " AND l.category_id = ?";
    $params[] = $categoryFilter;
}

$sql .= " ORDER BY l.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$listings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistics
$totalListings = (int) $pdo->query(
    "SELECT COUNT(*) FROM listings"
)->fetchColumn();

$activeListings = (int) $pdo->query(
    "SELECT COUNT(*) FROM listings WHERE status = 'active'"
)->fetchColumn();

$inactiveListings = (int) $pdo->query(
    "SELECT COUNT(*) FROM listings WHERE status = 'inactive'"
)->fetchColumn();

// Categories for filter
$categories = $pdo->query(
    "SELECT category_id, category_name FROM categories ORDER BY category_name"
)->fetchAll(PDO::FETCH_ASSOC);

function listingImageUrl($image)
{
    $image = trim((string) $image);

    if ($image === '') {
        return '';
    }

    // Accept only the expected listing image path.
    if (!preg_match(
        '#^assets/images/listings/[a-f0-9]{32}\.(jpg|png|webp)$#',
        $image
    )) {
        return '';
    }

    return '../' . $image;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Listings | MtaaMarket Admin</title>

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
            padding: 18px 5%;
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
            max-width: 1250px;
            margin: 30px auto;
        }

        .page-heading {
            margin-bottom: 22px;
        }

        .page-heading p {
            color: #666;
            margin-top: 7px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 2px 8px #0000000d;
        }

        .stat-card h3 {
            font-size: 14px;
            color: #777;
            margin-bottom: 10px;
        }

        .stat-card strong {
            font-size: 27px;
        }

        .filters {
            background: white;
            padding: 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        input, select {
            padding: 11px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            min-width: 150px;
        }

        input {
            flex: 1;
        }

        button, .button {
            border: none;
            padding: 10px 13px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            text-decoration: none;
            display: inline-block;
        }

        .search-btn {
            background: #d4af37;
            color: #111;
            font-weight: bold;
        }

        .reset-btn {
            background: #eee;
            color: #222;
        }

        .message {
            padding: 13px;
            margin-bottom: 18px;
            border-radius: 6px;
            background: #e8f5e9;
            color: #256029;
        }

        .message.error {
            background: #ffebee;
            color: #b71c1c;
        }

        .table-wrap {
            background: white;
            border-radius: 10px;
            overflow-x: auto;
            box-shadow: 0 2px 8px #0000000d;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }

        th {
            background: #171717;
            color: #d4af37;
            font-size: 13px;
        }

        td {
            font-size: 13px;
        }

        .listing-image {
            width: 65px;
            height: 55px;
            object-fit: cover;
            border-radius: 6px;
            background: #eee;
        }

        .no-image {
            width: 65px;
            height: 55px;
            background: #eee;
            border-radius: 6px;
            display: grid;
            place-items: center;
            color: #777;
            font-size: 11px;
        }

        .status {
            padding: 6px 9px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            text-transform: capitalize;
        }

        .status.active {
            background: #e4f5e8;
            color: #24743a;
        }

        .status.inactive {
            background: #fff0d9;
            color: #9a5a00;
        }

        .actions {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .activate {
            background: #e4f5e8;
            color: #24743a;
        }

        .deactivate {
            background: #fff0d9;
            color: #9a5a00;
        }

        .delete {
            background: #ffe5e5;
            color: #b42318;
        }

        .empty {
            padding: 30px;
            text-align: center;
            color: #777;
        }

        @media (max-width: 650px) {
            .stats {
                grid-template-columns: 1fr;
            }

            header {
                align-items: flex-start;
            }

            header nav {
                display: flex;
                flex-wrap: wrap;
                gap: 12px;
            }

            header a {
                margin-left: 0;
            }

            .container {
                width: 96%;
                margin: 20px auto;
            }

            .filters input,
            .filters select,
            .filters button,
            .filters .button {
                width: 100%;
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
        <a href="../index.php">Visit Website</a>
    </nav>
</header>

<main class="container">

    <div class="page-heading">
        <h1>Manage Listings</h1>
        <p>View, search, activate, deactivate and manage marketplace listings.</p>
    </div>

    <?php if ($message !== ''): ?>
        <div class="message <?= $messageType === 'error' ? 'error' : '' ?>">
            <?= escape($message) ?>
        </div>
    <?php endif; ?>

    <section class="stats">
        <div class="stat-card">
            <h3>Total Listings</h3>
            <strong><?= $totalListings ?></strong>
        </div>

        <div class="stat-card">
            <h3>Active Listings</h3>
            <strong><?= $activeListings ?></strong>
        </div>

        <div class="stat-card">
            <h3>Inactive Listings</h3>
            <strong><?= $inactiveListings ?></strong>
        </div>
    </section>

    <form method="GET" class="filters">
        <input
            type="text"
            name="search"
            placeholder="Search title, seller, email or location"
            value="<?= escape($search) ?>"
        >

        <select name="category">
            <option value="">All Categories</option>

            <?php foreach ($categories as $category): ?>
                <option
                    value="<?= (int) $category['category_id'] ?>"
                    <?= $categoryFilter == $category['category_id'] ? 'selected' : '' ?>
                >
                    <?= escape($category['category_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="status">
            <option value="">All Statuses</option>
            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>
                Active
            </option>
            <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>
                Inactive
            </option>
        </select>

        <button type="submit" class="search-btn">Search</button>
        <a href="listings.php" class="button reset-btn">Reset</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Listing</th>
                    <th>Seller</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Location</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
            <?php if (empty($listings)): ?>
                <tr>
                    <td colspan="8" class="empty">No listings found.</td>
                </tr>
            <?php else: ?>

                <?php foreach ($listings as $listing): ?>
                    <?php $imageUrl = listingImageUrl($listing['image']); ?>

                    <tr>
                        <td>
                            <?php if ($imageUrl !== ''): ?>
                                <img
                                    src="<?= escape($imageUrl) ?>"
                                    class="listing-image"
                                    alt="Listing image"
                                >
                            <?php else: ?>
                                <div class="no-image">No image</div>
                            <?php endif; ?>
                        </td>

                        <td>
                            <strong><?= escape($listing['title']) ?></strong>
                            <br>
                            <small>
                                <?= escape(substr($listing['description'] ?? '', 0, 65)) ?>
                            </small>
                        </td>

                        <td>
                            <?= escape($listing['full_name'] ?? 'Unknown') ?>
                            <br>
                            <small><?= escape($listing['email'] ?? '') ?></small>
                        </td>

                        <td><?= escape($listing['category_name'] ?? 'Uncategorized') ?></td>

                        <td>KSh <?= number_format((float) $listing['price'], 2) ?></td>

                        <td><?= escape($listing['location']) ?></td>

                        <td>
                            <span class="status <?= escape($listing['status']) ?>">
                                <?= escape($listing['status']) ?>
                            </span>
                        </td>

                        <td>
                            <div class="actions">

                                <?php if ($listing['status'] === 'active'): ?>
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= escape(csrfToken()) ?>">
                                        <input type="hidden" name="listing_id" value="<?= (int) $listing['listing_id'] ?>">
                                        <input type="hidden" name="action" value="deactivate">
                                        <button class="deactivate" type="submit">Deactivate</button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= escape(csrfToken()) ?>">
                                        <input type="hidden" name="listing_id" value="<?= (int) $listing['listing_id'] ?>">
                                        <input type="hidden" name="action" value="activate">
                                        <button class="activate" type="submit">Activate</button>
                                    </form>
                                <?php endif; ?>

                                <form method="POST" onsubmit="return confirm('Are you sure you want to permanently delete this listing?');">
                                    <input type="hidden" name="csrf_token" value="<?= escape(csrfToken()) ?>">
                                    <input type="hidden" name="listing_id" value="<?= (int) $listing['listing_id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="delete" type="submit">Delete</button>
                                </form>

                            </div>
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
