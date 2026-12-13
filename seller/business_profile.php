<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

if (($_SESSION['role'] ?? '') !== 'seller') {
    header('Location: ../dashboard.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];

$errors = [];
$success = '';

$businessName = '';
$description = '';
$location = '';
$businessPhone = $_SESSION['phone'] ?? '';
$businessEmail = $_SESSION['email'] ?? '';
$verificationStatus = 'pending';

// Load existing business profile
$stmt = $pdo->prepare("
    SELECT *
    FROM business_profiles
    WHERE user_id = ?
    LIMIT 1
");

$stmt->execute([$userId]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

if ($profile) {
    $businessName = $profile['business_name'];
    $description = $profile['description'] ?? '';
    $location = $profile['location'] ?? '';
    $businessPhone = $profile['business_phone'] ?? '';
    $businessEmail = $profile['business_email'] ?? ($_SESSION['email'] ?? '');
    $verificationStatus = $profile['verification_status'] ?? 'pending';
}

// Save business profile
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken()) {

        $errors[] = 'Invalid form submission. Refresh and try again.';

    } else {

        $businessName = trim($_POST['business_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $businessPhone = trim($_POST['business_phone'] ?? '');
        $businessEmail = trim($_POST['business_email'] ?? '');

        // Validate business name
        if ($businessName === '') {
            $errors[] = 'Business name is required.';
        }

        // Validate business email
        if (
            $businessEmail !== '' &&
            !filter_var($businessEmail, FILTER_VALIDATE_EMAIL)
        ) {
            $errors[] = 'Enter a valid business email.';
        }

        // Save only when validation passes
        if (empty($errors)) {

            try {

                if ($profile) {

                    // Update existing business profile
                    $saveStmt = $pdo->prepare("
                        UPDATE business_profiles
                        SET
                            business_name = ?,
                            description = ?,
                            location = ?,
                            business_phone = ?,
                            business_email = ?
                        WHERE profile_id = ?
                          AND user_id = ?
                    ");

                    $saveStmt->execute([
                        $businessName,
                        $description,
                        $location,
                        $businessPhone,
                        $businessEmail,
                        $profile['profile_id'],
                        $userId
                    ]);

                } else {

                    // Create new business profile
                    $saveStmt = $pdo->prepare("
                        INSERT INTO business_profiles (
                            user_id,
                            business_name,
                            description,
                            location,
                            business_phone,
                            business_email
                        )
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");

                    $saveStmt->execute([
                        $userId,
                        $businessName,
                        $description,
                        $location,
                        $businessPhone,
                        $businessEmail
                    ]);

                }

                // Reload saved profile
                $stmt = $pdo->prepare("
                    SELECT *
                    FROM business_profiles
                    WHERE user_id = ?
                    LIMIT 1
                ");

                $stmt->execute([$userId]);
                $profile = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($profile) {
                    $verificationStatus = $profile['verification_status'] ?? 'pending';
                }

                $success = 'Business profile saved successfully.';

            } catch (PDOException $e) {

                error_log($e->getMessage());

                $errors[] = 'Unable to save your business profile. Please try again.';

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

    <title>Business Profile | MtaaMarket</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .profile-form {
            display: grid;
            gap: 15px;
            text-align: left;
        }

        .profile-form input,
        .profile-form textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            box-sizing: border-box;
        }

        .profile-form label {
            font-weight: bold;
        }

        .profile-form textarea {
            min-height: 120px;
            resize: vertical;
        }

        .success-message {
            background: #e6f7e9;
            color: #176b2c;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 12px;
        }

        .error-message {
            background: #ffe9e9;
            color: #a00000;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 12px;
        }

        .verification-status {
            padding: 12px;
            background: #f5f5f5;
            border-radius: 6px;
            margin-bottom: 15px;
        }
    </style>
</head>

<body>

<section class="auth-page">

    <div class="auth-container">

        <div class="auth-card">

            <h1>My Business Profile</h1>

            <p class="auth-subtitle">
                Introduce your business to MtaaMarket customers.
            </p>

            <div class="verification-status">
                Verification Status:
                <strong>
                    <?= escape(ucfirst($verificationStatus)) ?>
                </strong>
            </div>

            <?php if ($success !== ''): ?>
                <div class="success-message">
                    <?= escape($success) ?>
                </div>
            <?php endif; ?>

            <?php foreach ($errors as $error): ?>
                <div class="error-message">
                    <?= escape($error) ?>
                </div>
            <?php endforeach; ?>

            <form method="POST" class="profile-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= escape(csrfToken()) ?>"
                >

                <label>Business Name *</label>

                <input
                    type="text"
                    name="business_name"
                    value="<?= escape($businessName) ?>"
                    maxlength="150"
                    required
                >

                <label>Business Description</label>

                <textarea
                    name="description"
                    placeholder="Describe your business and services..."
                ><?= escape($description) ?></textarea>

                <label>Business Location</label>

                <input
                    type="text"
                    name="location"
                    value="<?= escape($location) ?>"
                    placeholder="e.g. Kitale, Kenya"
                >

                <label>Business Phone</label>

                <input
                    type="text"
                    name="business_phone"
                    value="<?= escape($businessPhone) ?>"
                >

                <label>Business Email</label>

                <input
                    type="email"
                    name="business_email"
                    value="<?= escape($businessEmail) ?>"
                >

                <button type="submit" class="btn">
                    Save Business Profile
                </button>

            </form>

            <br>

            <a href="dashboard.php">
                Back to Seller Dashboard
            </a>

        </div>

    </div>

</section>

</body>
</html>