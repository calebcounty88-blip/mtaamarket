
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

if ($_SESSION['role'] !== 'seller') {
    header('Location: ../dashboard.php');
    exit;
}

$sellerId = (int) $_SESSION['user_id'];
$listingId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$listingId) {
    exit('Invalid listing ID.');
}

// Fetch only a listing belonging to this seller
$stmt = $pdo->prepare(
    "SELECT * FROM listings
     WHERE listing_id = ? AND user_id = ?"
);
$stmt->execute([$listingId, $sellerId]);
$listing = $stmt->fetch();

if (!$listing) {
    http_response_code(404);
    exit('Listing not found.');
}

$categories = $pdo->query(
    "SELECT category_id, category_name
     FROM categories ORDER BY category_name"
)->fetchAll();

$errors = [];

$title = $listing['title'];
$description = $listing['description'];
$price = $listing['price'];
$location = $listing['location'];
$categoryId = $listing['category_id'];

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
        $errors[] = 'Enter a valid title.';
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
        $check = $pdo->prepare(
            "SELECT category_id FROM categories WHERE category_id = ?"
        );
        $check->execute([(int)$categoryId]);

        if (!$check->fetch()) {
            $errors[] = 'Selected category does not exist.';
        }
    }

    $newImagePath = $listing['image'];
    $newImageDestination = null;

    if (
        isset($_FILES['image']) &&
        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Image upload failed.';
        } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
            $errors[] = 'Image must not exceed 5MB.';
        } else {
            $imageInfo = getimagesize($_FILES['image']['tmp_name']);

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (
                $imageInfo === false ||
                !isset($allowedTypes[$imageInfo['mime']])
            ) {
                $errors[] = 'Only JPG, PNG and WEBP images are allowed.';
            } else {
                $extension = $allowedTypes[$imageInfo['mime']];
                $uploadDirectory = __DIR__ . '/../assets/images/listings/';

                if (!is_dir($uploadDirectory)) {
                    $errors[] = 'Listing images folder is missing.';
                } else {
                    $fileName = bin2hex(random_bytes(16)) . '.' . $extension;

                    $newImageDestination = $uploadDirectory . $fileName;
                    $newImagePath = 'assets/images/listings/' . $fileName;
                }
            }
        }
    }

    if (empty($errors)) {

        if (
            $newImageDestination !== null &&
            !move_uploaded_file(
                $_FILES['image']['tmp_name'],
                $newImageDestination
            )
        ) {
            $errors[] = 'Could not save the uploaded image.';
        } else {
            try {
                $update = $pdo->prepare(
                    "UPDATE listings
                     SET category_id = ?,
                         title = ?,
                         description = ?,
                         price = ?,
                         location = ?,
                         image = ?
                     WHERE listing_id = ? AND user_id = ?"
                );

                $update->execute([
                    (int)$categoryId,
                    $title,
                    $description,
                    (float)$price,
                    $location,
                    $newImagePath,
                    $listingId,
                    $sellerId
                ]);

                // Delete the previous image after a successful update
                if (
                    $newImageDestination !== null &&
                    !empty($listing['image'])
                ) {
                    $oldImage = realpath(
                        __DIR__ . '/../' . $listing['image']
                    );

                    $imageFolder = realpath(
                        __DIR__ . '/../assets/images/listings'
                    );

                    if (
                        $oldImage &&
                        $imageFolder &&
                        strpos($oldImage, $imageFolder . DIRECTORY_SEPARATOR) === 0 &&
                        is_file($oldImage)
                    ) {
                        unlink($oldImage);
                    }
                }

                header('Location: my_listings.php?updated=1');
                exit;

            } catch (PDOException $e) {

                if (
                    $newImageDestination !== null &&
                    file_exists($newImageDestination)
                ) {
                    unlink($newImageDestination);
                }

                error_log($e->getMessage());
                $errors[] = 'Could not update listing. Please try again.';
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
    <title>Edit Listing | MtaaMarket</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<section class="auth-page">
    <div class="auth-container">

        <div class="auth-card">

            <h1>Edit Listing</h1>

            <p class="auth-subtitle">
                Update your product or service information.
            </p>

            <?php if (!empty($errors)): ?>
                <div class="auth-error">
                    <?php foreach ($errors as $error): ?>
                        <p><?= escape($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($listing['image'])): ?>
                <p>Current Image:</p>
                <img
                    src="../<?= escape($listing['image']) ?>"
                    alt="Current listing image"
                    style="width:130px;height:100px;object-fit:cover;margin:10px 0;"
                >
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
                    <textarea name="description" rows="5" required><?= escape($description) ?></textarea>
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
                           value="<?= escape($location) ?>" required>
                </div>

                <div class="form-group">
                    <label>Replace Image (Optional)</label>
                    <input type="file" name="image"
                           accept=".jpg,.jpeg,.png,.webp">
                </div>

                <button type="submit" class="btn auth-submit">
                    Save Changes
                </button>

            </form>

            <p class="auth-switch">
                <a href="my_listings.php">Back to My Listings</a>
            </p>

        </div>
    </div>
</section>

</body>
</html>
