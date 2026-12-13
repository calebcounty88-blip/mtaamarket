
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

// Admin-only access
if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../dashboard.php');
    exit;
}

$message = '';
$messageType = 'success';

// Retrieve flash message
if (isset($_SESSION['category_message'])) {
    $message = $_SESSION['category_message'];
    $messageType = $_SESSION['category_message_type'] ?? 'success';

    unset($_SESSION['category_message']);
    unset($_SESSION['category_message_type']);
}

// Handle category actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken()) {
        http_response_code(403);
        exit('Invalid security token. Please refresh the page.');
    }

    $action = $_POST['action'] ?? '';

    // ADD CATEGORY
    if ($action === 'add') {

        $name = trim($_POST['category_name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($name === '') {
            $message = 'Category name is required.';
            $messageType = 'error';

        } elseif (mb_strlen($name) > 100) {
            $message = 'Category name cannot exceed 100 characters.';
            $messageType = 'error';

        } else {

            // Prevent duplicate categories
            $check = $pdo->prepare("
                SELECT COUNT(*)
                FROM categories
                WHERE category_name = ?
            ");
            $check->execute([$name]);

            if ($check->fetchColumn() > 0) {

                $message = 'This category already exists.';
                $messageType = 'error';

            } else {

                $stmt = $pdo->prepare("
                    INSERT INTO categories
                    (category_name, description)
                    VALUES (?, ?)
                ");

                $stmt->execute([
                    $name,
                    $description !== '' ? $description : null
                ]);

                $message = 'Category added successfully.';
            }
        }
    }

    // UPDATE CATEGORY
    elseif ($action === 'update') {

        $id = filter_var(
            $_POST['category_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $name = trim($_POST['category_name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (!$id || $name === '') {

            $message = 'Please provide a valid category name.';
            $messageType = 'error';

        } elseif (mb_strlen($name) > 100) {

            $message = 'Category name cannot exceed 100 characters.';
            $messageType = 'error';

        } else {

            $check = $pdo->prepare("
                SELECT COUNT(*)
                FROM categories
                WHERE category_name = ?
                AND category_id != ?
            ");

            $check->execute([$name, $id]);

            if ($check->fetchColumn() > 0) {

                $message = 'Another category already has this name.';
                $messageType = 'error';

            } else {

                $stmt = $pdo->prepare("
                    UPDATE categories
                    SET category_name = ?,
                        description = ?
                    WHERE category_id = ?
                ");

                $stmt->execute([
                    $name,
                    $description !== '' ? $description : null,
                    $id
                ]);

                $message = 'Category updated successfully.';
            }
        }
    }

    // DELETE CATEGORY SAFELY
    elseif ($action === 'delete') {

        $id = filter_var(
            $_POST['category_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$id) {

            $message = 'Invalid category selected.';
            $messageType = 'error';

        } else {

            // Check whether listings use this category
            $check = $pdo->prepare("
                SELECT COUNT(*)
                FROM listings
                WHERE category_id = ?
            ");

            $check->execute([$id]);

            $listingCount = (int) $check->fetchColumn();

            if ($listingCount > 0) {

                $message = "Cannot delete this category. It is being used by {$listingCount} listing(s).";
                $messageType = 'error';

            } else {

                try {

                    $stmt = $pdo->prepare("
                        DELETE FROM categories
                        WHERE category_id = ?
                    ");

                    $stmt->execute([$id]);

                    $message = $stmt->rowCount() > 0
                        ? 'Category deleted successfully.'
                        : 'Category not found.';

                    if ($stmt->rowCount() === 0) {
                        $messageType = 'error';
                    }

                } catch (PDOException $e) {

                    $message = 'This category cannot be deleted because it is referenced elsewhere.';
                    $messageType = 'error';
                }
            }
        }
    }

    // Redirect to prevent form resubmission
    $_SESSION['category_message'] = $message;
    $_SESSION['category_message_type'] = $messageType;

    header('Location: categories.php');
    exit;
}

// GET CATEGORY FOR EDITING
$editCategory = null;

if (isset($_GET['edit'])) {

    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($editId) {

        $stmt = $pdo->prepare("
            SELECT *
            FROM categories
            WHERE category_id = ?
        ");

        $stmt->execute([$editId]);

        $editCategory = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// FETCH ALL CATEGORIES
$stmt = $pdo->query("
    SELECT
        c.category_id,
        c.category_name,
        c.description,
        c.created_at,
        COUNT(l.listing_id) AS total_listings
    FROM categories c
    LEFT JOIN listings l
        ON c.category_id = l.category_id
    GROUP BY
        c.category_id,
        c.category_name,
        c.description,
        c.created_at
    ORDER BY c.category_id ASC
");

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalCategories = count($categories);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Category Management | Mtaa Market</title>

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

.back-link {
    color: #d4af37;
    text-decoration: none;
}

.container {
    width: 90%;
    max-width: 1150px;
    margin: 35px auto;
}

.page-heading {
    margin-bottom: 25px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 9px rgba(0,0,0,0.06);
}

.stat {
    border-left: 5px solid #b58b22;
}

.stat h2 {
    color: #b58b22;
    font-size: 32px;
    margin: 0;
}

.stat p {
    color: #666;
    margin-bottom: 0;
}

input, textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #ddd;
    border-radius: 6px;
    margin: 8px 0 18px;
    font-family: inherit;
    font-size: 15px;
}

textarea {
    resize: vertical;
    min-height: 90px;
}

label {
    font-weight: bold;
}

button {
    border: none;
    cursor: pointer;
    padding: 11px 18px;
    border-radius: 5px;
    font-weight: bold;
}

.submit-btn {
    background: #111;
    color: #d4af37;
}

.submit-btn:hover {
    background: #d4af37;
    color: #111;
}

.cancel-btn {
    background: #ddd;
    color: #222;
    text-decoration: none;
    padding: 11px 18px;
    border-radius: 5px;
    display: inline-block;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

th {
    background: #111;
    color: #d4af37;
}

tr:hover {
    background: #fafafa;
}

.actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.edit-btn {
    background: #d4af37;
    color: #111;
    text-decoration: none;
    padding: 8px 12px;
    border-radius: 5px;
}

.delete-btn {
    background: #b91c1c;
    color: white;
    padding: 8px 12px;
}

.message {
    padding: 14px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.success {
    background: #dcfce7;
    color: #166534;
}

.error {
    background: #fee2e2;
    color: #991b1b;
}

.badge {
    background: #eee;
    padding: 5px 9px;
    border-radius: 15px;
    font-size: 12px;
}

@media(max-width:600px) {

    .container {
        width: 94%;
    }

    .card {
        padding: 17px;
    }

    .header {
        padding: 20px 4%;
    }

}

</style>

</head>

<body>

<header class="header">

    <div>
        <h1>Mtaa Market</h1>
        <p>Administrator Category Management</p>
    </div>

    <a href="dashboard.php" class="back-link">
        ← Admin Dashboard
    </a>

</header>

<main class="container">

    <section class="page-heading">
        <h2>Manage Categories</h2>
        <p>Add, edit, view and safely delete marketplace categories.</p>
    </section>

    <?php if ($message): ?>

        <div class="message <?= escape($messageType) ?>">
            <?= escape($message) ?>
        </div>

    <?php endif; ?>

    <section class="card stat">

        <h2><?= $totalCategories ?></h2>
        <p>Total Marketplace Categories</p>

    </section>

    <section class="card">

        <h2>
            <?= $editCategory ? 'Edit Category' : 'Add New Category' ?>
        </h2>

        <form method="POST" action="categories.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escape(csrfToken()) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="<?= $editCategory ? 'update' : 'add' ?>"
            >

            <?php if ($editCategory): ?>

                <input
                    type="hidden"
                    name="category_id"
                    value="<?= (int) $editCategory['category_id'] ?>"
                >

            <?php endif; ?>

            <label>Category Name</label>

            <input
                type="text"
                name="category_name"
                maxlength="100"
                placeholder="Enter category name"
                value="<?= escape($editCategory['category_name'] ?? '') ?>"
                required
            >

            <label>Description</label>

            <textarea
                name="description"
                placeholder="Enter category description"
            ><?= escape($editCategory['description'] ?? '') ?></textarea>

            <button type="submit" class="submit-btn">
                <?= $editCategory ? 'Update Category' : 'Add Category' ?>
            </button>

            <?php if ($editCategory): ?>

                <a href="categories.php" class="cancel-btn">
                    Cancel
                </a>

            <?php endif; ?>

        </form>

    </section>

    <section class="card">

        <h2>Existing Categories</h2>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Category Name</th>
                        <th>Description</th>
                        <th>Listings</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (empty($categories)): ?>

                    <tr>
                        <td colspan="5">No categories found.</td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($categories as $category): ?>

                        <tr>

                            <td>
                                <?= (int) $category['category_id'] ?>
                            </td>

                            <td>
                                <strong>
                                    <?= escape($category['category_name']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= escape($category['description'] ?? '') ?>
                            </td>

                            <td>
                                <span class="badge">
                                    <?= (int) $category['total_listings'] ?>
                                </span>
                            </td>

                            <td>

                                <div class="actions">

                                    <a
                                        class="edit-btn"
                                        href="categories.php?edit=<?= (int) $category['category_id'] ?>"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        action="categories.php"
                                        onsubmit="return confirm('Are you sure you want to delete this category?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= escape(csrfToken()) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete"
                                        >

                                        <input
                                            type="hidden"
                                            name="category_id"
                                            value="<?= (int) $category['category_id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="delete-btn"
                                            <?= (int) $category['total_listings'] > 0 ? 'disabled title="Category is in use"' : '' ?>
                                        >
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>
</html>
