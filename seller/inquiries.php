
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

if ($_SESSION['role'] !== 'seller') {
    header('Location: ../dashboard.php');
    exit;
}

$sellerId = $_SESSION['user_id'];

$errors = [];

// Handle inquiry status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken()) {
        http_response_code(403);
        exit('Invalid request. Please refresh the page.');
    }

    $inquiryId = filter_input(
        INPUT_POST,
        'inquiry_id',
        FILTER_VALIDATE_INT
    );

    $newStatus = $_POST['status'] ?? '';

    $allowedStatuses = ['Read', 'Replied'];

    if (!$inquiryId || !in_array($newStatus, $allowedStatuses, true)) {
        http_response_code(400);
        exit('Invalid inquiry update.');
    }

    // Ensure inquiry belongs to this seller
    $stmt = $pdo->prepare("
        UPDATE inquiries i

        INNER JOIN listings l
            ON i.listing_id = l.listing_id

        SET i.status = ?

        WHERE i.inquiry_id = ?
          AND l.user_id = ?
    ");

    $stmt->execute([
        $newStatus,
        $inquiryId,
        $sellerId
    ]);

    header('Location: inquiries.php?updated=1');
    exit;
}

// Fetch seller inquiries
$stmt = $pdo->prepare("
    SELECT
        i.inquiry_id,
        i.customer_name,
        i.customer_email,
        i.message,
        i.status,
        i.created_at,
        l.listing_id,
        l.title AS listing_title

    FROM inquiries i

    INNER JOIN listings l
        ON i.listing_id = l.listing_id

    WHERE l.user_id = ?

    ORDER BY i.created_at DESC
");

$stmt->execute([$sellerId]);

$inquiries = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Received Inquiries | MtaaMarket</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        .inquiries-container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 20px;
        }

        .inquiry-card {
            background: #fff;
            padding: 22px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.07);
            color: #222;
        }

        .inquiry-card h3 {
            margin-top: 0;
            color: #c49a35;
        }

        .inquiry-message {
            background: #f7f7f7;
            padding: 15px;
            border-radius: 7px;
            margin-top: 12px;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .inquiry-date {
            color: #777;
            font-size: 13px;
        }

        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
        }

        .status-unread {
            background: #fff0d5;
            color: #946200;
        }

        .status-read {
            background: #e4efff;
            color: #2055a0;
        }

        .status-replied {
            background: #e1f5e7;
            color: #176b32;
        }

        .inquiry-actions {
            margin-top: 18px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .action-button {
            padding: 10px 16px;
            border: none;
            border-radius: 6px;
            background: #c49a35;
            color: #111;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
        }

        .empty-inquiries {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            color: #666;
        }

        .success-message {
            background: #e5f7e9;
            color: #176b32;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 25px;
        }

    </style>

</head>

<body>

<div class="inquiries-container">

    <a href="dashboard.php" class="back-link">
        ← Back to Seller Dashboard
    </a>

    <h1>Received Inquiries</h1>

    <p>
        Manage messages from customers interested in your listings.
    </p>

    <?php if (isset($_GET['updated'])): ?>

        <div class="success-message">
            Inquiry status updated successfully!
        </div>

    <?php endif; ?>

    <h3>Total Inquiries: <?= count($inquiries) ?></h3>

    <?php if (empty($inquiries)): ?>

        <div class="empty-inquiries">

            <h3>No Inquiries Yet</h3>

            <p>
                Customer inquiries will appear here.
            </p>

        </div>

    <?php else: ?>

        <?php foreach ($inquiries as $inquiry): ?>

            <div class="inquiry-card">

                <h3>
                    <?= escape($inquiry['listing_title']) ?>
                </h3>

                <p>
                    <strong>Customer:</strong>
                    <?= escape($inquiry['customer_name']) ?>
                </p>

                <p>
                    <strong>Email:</strong>

                    <?= escape($inquiry['customer_email']) ?>
                </p>

                <p>
                    <strong>Status:</strong>

                    <span class="status status-<?= strtolower(escape($inquiry['status'])) ?>">
                        <?= escape($inquiry['status']) ?>
                    </span>

                </p>

                <p><strong>Customer Message:</strong></p>

                <div class="inquiry-message">
                    <?= escape($inquiry['message']) ?>
                </div>

                <p class="inquiry-date">
                    Received: <?= escape($inquiry['created_at']) ?>
                </p>

                <div class="inquiry-actions">

                    <a
                        href="mailto:<?= escape($inquiry['customer_email']) ?>?subject=Re:%20<?= rawurlencode($inquiry['listing_title']) ?>"
                        class="action-button"
                    >
                        Reply to Customer
                    </a>

                    <?php if ($inquiry['status'] !== 'Read'): ?>

                        <form method="POST">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= escape(csrfToken()) ?>"
                            >

                            <input
                                type="hidden"
                                name="inquiry_id"
                                value="<?= (int)$inquiry['inquiry_id'] ?>"
                            >

                            <input
                                type="hidden"
                                name="status"
                                value="Read"
                            >

                            <button type="submit" class="action-button">
                                Mark as Read
                            </button>

                        </form>

                    <?php endif; ?>

                    <?php if ($inquiry['status'] !== 'Replied'): ?>

                        <form method="POST">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= escape(csrfToken()) ?>"
                            >

                            <input
                                type="hidden"
                                name="inquiry_id"
                                value="<?= (int)$inquiry['inquiry_id'] ?>"
                            >

                            <input
                                type="hidden"
                                name="status"
                                value="Replied"
                            >

                            <button type="submit" class="action-button">
                                Mark as Replied
                            </button>

                        </form>

                    <?php endif; ?>

                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

</body>
</html>
