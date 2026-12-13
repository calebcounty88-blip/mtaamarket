
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

// Redirect logged-in users according to their roles
if (isLoggedIn()) {
    $role = $_SESSION['role'] ?? '';

    if ($role === 'admin') {
        header('Location: admin/dashboard.php');
    } elseif ($role === 'seller') {
        header('Location: seller/dashboard.php');
    } else {
        header('Location: dashboard.php');
    }

    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken()) {
        $error = 'Invalid form submission. Refresh and try again.';
    } else {

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid email address.';

        } elseif ($password === '') {
            $error = 'Enter your password.';

        } else {

            $stmt = $pdo->prepare(
                "SELECT user_id, full_name, email, password, role
                 FROM users
                 WHERE email = ?
                 LIMIT 1"
            );

            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {

                session_regenerate_id(true);

                $_SESSION['login_time'] = time();
                $_SESSION['last_activity'] = time();
                $_SESSION['user_id'] = (int) $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                unset($_SESSION['csrf_token']);

                if ($user['role'] === 'admin') {
                    header('Location: admin/dashboard.php');

                } elseif ($user['role'] === 'seller') {
                    header('Location: seller/dashboard.php');

                } else {
                    header('Location: dashboard.php');
                }

                exit;

            } else {
                $error = 'Incorrect email or password.';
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
    <title>Login | MtaaMarket</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<section class="auth-page">
    <div class="auth-container">

        <a href="index.php" class="auth-logo">
            <strong>Mtaa<span>Market</span></strong>
        </a>

        <div class="auth-card">

            <h1>Welcome Back</h1>

            <p class="auth-subtitle">
                Login to your MtaaMarket account.
            </p>

            <?php if ($error !== ''): ?>
                <div class="auth-error">
                    <?= escape($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php">

                <input type="hidden" name="csrf_token"
                       value="<?= escape(csrfToken()) ?>">

                <div class="form-group">
                    <label>Email Address</label>
                    <input
                        type="email"
                        name="email"
                        value="<?= escape($email) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input
                        type="password"
                        name="password"
                        required
                    >
                </div>

                <button type="submit" class="btn auth-submit">
                    Login
                </button>

            </form>

            <p class="auth-switch">
                Don't have an account?
                <a href="register.php">Create Account</a>
            </p>

            <a href="index.php" class="back-home">
                Back to Homepage
            </a>

        </div>
    </div>
</section>

</body>
</html>
