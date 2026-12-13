
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

if (($_SESSION['role'] ?? '') !== 'customer') {
    header('Location: ../dashboard.php');
    exit;
}

$customerEmail = $_SESSION['email'];

$sql = "
    SELECT
        i.inquiry_id,
        i.listing_id,
        i.customer_name,
        i.message,
        i.status,
        i.created_at,
        l.title AS listing_title
    FROM inquiries i
    LEFT JOIN listings l
        ON i.listing_id = l.listing_id
    WHERE i.customer_email = :email
    ORDER BY i.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute(['email' => $customerEmail]);
$inquiries = $stmt->fetchAll(PDO::FETCH_ASSOC);

$replyStmt = $pdo->prepare("
    SELECT
        r.reply_message,
        r.created_at,
        u.full_name AS admin_name
    FROM inquiry_replies r
    INNER JOIN users u
        ON r.admin_id = u.user_id
    WHERE r.inquiry_id = :inquiry_id
    ORDER BY r.created_at ASC
");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Inquiries | MtaaMarket</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<section class="auth-page">
    <div class="auth-container">

        <div class="auth-card">

            <h1>My Inquiries</h1>

            <p class="auth-subtitle">
                View your messages and responses from MtaaMarket.
            </p>

            <a href="dashboard.php">Back to Dashboard</a>

            <hr>

            <?php if (empty($inquiries)): ?>

                <p>You have not sent any inquiries yet.</p>

                <a href="../marketplace.php" class="btn">
                    Explore Marketplace
                </a>

            <?php else: ?>

                <?php foreach ($inquiries as $inquiry): ?>

                    <div class="inquiry-card">

                        <h3>
                            <?= escape($inquiry['listing_title'] ?? 'Listing #' . $inquiry['listing_id']) ?>
                        </h3>

                        <p>
                            <strong>Your message:</strong><br>
                            <?= nl2br(escape($inquiry['message'])) ?>
                        </p>

                        <p>
                            <strong>Status:</strong>
                            <?= escape($inquiry['status']) ?>
                        </p>

                        <p>
                            <strong>Sent:</strong>
                            <?= escape($inquiry['created_at']) ?>
                        </p>

                        <h4>Admin Replies</h4>

                        <?php
                        $replyStmt->execute([
                            'inquiry_id' => $inquiry['inquiry_id']
                        ]);

                        $replies = $replyStmt->fetchAll(PDO::FETCH_ASSOC);
                        ?>

                        <?php if (empty($replies)): ?>

                            <p>No response yet. Please check again later.</p>

                        <?php else: ?>

                            <?php foreach ($replies as $reply): ?>

                                <div class="reply-card">

                                    <p>
                                        <strong>
                                            <?= escape($reply['admin_name']) ?>
                                        </strong>
                                    </p>

                                    <p>
                                        <?= nl2br(escape($reply['reply_message'])) ?>
                                    </p>

                                    <small>
                                        <?= escape($reply['created_at']) ?>
                                    </small>

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>

                    <hr>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </div>
</section>

</body>
</html>
