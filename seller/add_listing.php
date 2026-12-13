
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

if ($_SESSION['role'] !== 'seller') {
    header('Location: ../dashboard.php');
    exit;
}

$errors = [];
$title = '';
$description = '';
$price = '';
$location = '';
$categoryId = '';

$categoryStmt = $pdo->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_name ASC"
);

$categories = $categoryStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken()) {
        http_response_code(403);
        exit('Invalid form submission. Please refresh and try again.');
    }

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $categoryId = $_POST['category_id'] ?? '';

    if ($title === '' || strlen($title) > 200) {
        $errors[] = 'Enter a valid listing title.';
    }

    if ($description === '') {
        $errors[] = 'Enter a description.';
    }

    if (!is_numeric($price) || (float)$price < 0) {
        $errors[] = 'Enter a valid price.';
    }

    if ($location === '' || strlen($location) > 150) {
        $errors[] = 'Enter a valid location.';
    }

    if (!ctype_digit((string)$categoryId)) {
        $errors[] = 'Select a valid category.';
    } else {
        $checkCategory = $pdo->prepare(
            "SELECT category_id FROM categories WHERE category_id = ?"
        );
        $checkCategory->execute([(int)$categoryId]);

        if (!$checkCategory->fetch()) {
            $errors[] = 'The selected category does not exist.';
        }
    }

    $imagePath = null;

    if (
        isset($_FILES['image']) &&
        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Image upload failed. Please try again.';
        } else {
            $maxSize = 5 * 1024 * 1024;

            if ($_FILES['image']['size'] > $maxSize) {
                $errors[] = 'Image must not exceed 5MB.';
            }

            $imageInfo = false;

            if (
                is_uploaded_file($_FILES['image']['tmp_name']) &&
                $_FILES['image']['size'] <= $maxSize
            ){
                $imageInfo = getimagesize($_FILES['image']['tmp_name']);
            }

            if ($imageInfo === false) {
                $errors[] = 'Please upload a valid image.';

            } elseif (

                $imageInfo[0] > 6000 ||
                $imageInfo[1] > 6000
            ) {

                $errors[] = 'Image dimensions must not exceed 6000 * 6000 pixels.';
                
            } else {
                $mime = $imageInfo['mime'];

                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($allowedTypes[$mime])) {
                    $errors[] = 'Only JPG, PNG and WEBP images are allowed.';
                } else {
                    $extension = $allowedTypes[$mime];

                    $uploadDirectory = __DIR__ . '/../assets/images/listings/';

                    if (!is_dir($uploadDirectory)) {
                        $errors[] = 'The listing images folder is missing.';
                    } else {
                        $fileName = bin2hex(random_bytes(16)) . '.' . $extension;

                        $destination = $uploadDirectory . $fileName;

                        $imagePath = 'assets/images/listings/' . $fileName;

                        $temporaryImage = $_FILES['image']['tmp_name'];
                    }
                }
            }
        }
    }

    if (empty($errors)) {

        if (isset($temporaryImage) && !move_uploaded_file($temporaryImage, $destination)) {
            $errors[] = 'Could not save the uploaded image.';
        } else {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO listings
                    (user_id, category_id, title, description, price, location, image, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'active')"
                );

                $stmt->execute([
                    $_SESSION['user_id'],
                    (int)$categoryId,
                    $title,
                    $description,
                    (float)$price,
                    $location,
                    $imagePath
                ]);

                header('Location: dashboard.php?listing_added=1');
                exit;

            } catch (PDOException $e) {
                if (!empty($imagePath) && isset($destination) && file_exists($destination)) {
                    unlink($destination);
                }

                error_log($e->getMessage());
                $errors[] = 'Could not save your listing. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Listing | MtaaMarket</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<section class="auth-page">

    <div class="auth-container">

        <div class="auth-card">

            <h1>Add Product or Service</h1>

            <p class="auth-subtitle">
                Publish something in your neighbourhood marketplace.
            </p>

            <?php if (!empty($errors)): ?>
                <div class="auth-error">
                    <?php foreach ($errors as $error): ?>
                        <p><?= escape($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <input type="hidden" name="csrf_token"
                       value="<?= escape(csrfToken()) ?>">

                <div class="form-group">
                    <label>Listing Title</label>
                    <input type="text" name="title"
                           value="<?= escape($title) ?>" required>
                </div>

                <div class="form-group">
                    <label>Category</label>

                    <select name="category_id" required>
                        <option value="">Select Category</option>

                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= (int)$category['category_id'] ?>"
                                <?= (string)$categoryId === (string)$category['category_id'] ? 'selected' : '' ?>
                            >
                                <?= escape($category['category_name']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="5"
                              required><?= escape($description) ?></textarea>
                </div>

                <div class="form-group">
                    <label>Price (KSh)</label>
                    <input type="number" name="price"
                           min="0" step="0.01"
                           value="<?= escape($price) ?>" required>
                </div>

                <div class="form-group">
                    <label>Location</label>
                    <input type="text" name="location"
                           value="<?= escape($location) ?>"
                           placeholder="e.g. Kitale" required>
                </div>

                <div class="form-group">
                    <label>Product or Service Image</label>
                    <input type="file" name="image"
                           accept=".jpg,.jpeg,.png,.webp">
                    <small>JPG, PNG or WEBP. Maximum size: 5MB.</small>
                </div>

                <button type="submit" class="btn auth-submit">
                    Publish Listing
                </button>

            </form>

            <p class="auth-switch">
                <a href="dashboard.php">Back to Seller Dashboard</a>
            </p>

        </div>

    </div>

</section>

</body>
</html>
