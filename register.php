
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$errors = [];
$fullName = '';
$email = '';
$phone = '';
$role = 'customer';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        http_response_code(403);
        exit('Invalid submission. Please refresh and try again.');
    }

    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'customer';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($fullName === '' || strlen($fullName) > 150) {
        $errors[] = 'Enter a valid full name.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = 'Enter a valid email address.';
    }

    if (strlen($phone) > 30) {
        $errors[] = 'Phone number is too long.';
    }

    if (!in_array($role, ['customer', 'seller'], true)) {
        $errors[] = 'Select a valid account type.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must contain at least 8 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        try {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                "INSERT INTO users (full_name, email, password, phone, role)
                 VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $fullName,
                $email,
                $hashedPassword,
                $phone,
                $role
            ]);

           header('Location: login.php?registered=1');
exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'This email address is already registered.';
            } else {
                error_log($e->getMessage());
                $errors[] = 'Registration failed. Please try again.';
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
    <title>Create Account | MtaaMarket</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<section class="auth-page">
    <div class="auth-container">

        <a href="index.php" class="auth-logo">
            <strong>Mtaa<span>Market</span></strong>
        </a>

        <div class="auth-card">
            <h1>Create your account</h1>
            <p class="auth-subtitle">
                Join your neighbourhood marketplace.
            </p>

            <?php if (!empty($errors)): ?>
                <div class="auth-error">
                    <?php foreach ($errors as $error): ?>
                        <p><?= escape($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php">

                <input type="hidden" name="csrf_token"
                       value="<?= escape(csrfToken()) ?>">

                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name"
                           value="<?= escape($fullName) ?>" required>
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email"
                           value="<?= escape($email) ?>" required>
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone"
                           value="<?= escape($phone) ?>">
                </div>

                <div class="form-group">
                    <label>Account Type</label>
                    <select name="role" required>
                        <option value="customer"
                            <?= $role === 'customer' ? 'selected' : '' ?>>
                            Customer
                        </option>
                        <option value="seller"
                            <?= $role === 'seller' ? 'selected' : '' ?>>
                            Seller
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password"
                           minlength="8" required>
                </div>

                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password"
                           minlength="8" required>
                </div>

                <button type="submit" class="btn auth-submit">
                    Create Account
                </button>

            </form>

            <p class="auth-switch">
                Already registered?
                <a href="login.php">Login here</a>
            </p>

            <a href="index.php" class="back-home">Back to Homepage</a>
        </div>
    </div>
</section>

</body>
</html>
