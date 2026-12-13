
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../dashboard.php');
    exit;
}

$adminId = (int) ($_SESSION['user_id'] ?? 0);

if ($adminId < 1) {
    exit('Admin session is invalid. Please log in again.');
}

// Validate inquiry ID
$inquiryId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$inquiryId || $inquiryId < 1) {
    exit('Invalid inquiry ID.');
}

$message = '';
$messageType = 'success';

// Handle reply submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken()) {
        http_response_code(403);
        exit('Invalid request. Please refresh and try again.');
    }

    $replyMessage = trim($_POST['reply_message'] ?? '');

    if ($replyMessage === '') {

        $message = 'Please enter a reply.';
        $messageType = 'error';

    } elseif (mb_strlen($replyMessage) > 10000) {

        $message = 'Your reply is too long. Maximum 10,000 characters.';
        $messageType = 'error';

    } else {

        // Confirm inquiry still exists
        $check = $pdo->prepare("
            SELECT inquiry_id
            FROM inquiries
            WHERE inquiry_id = ?
            LIMIT 1
        ");

        $check->execute([$inquiryId]);

        if (!$check->fetchColumn()) {

            http_response_code(404);
            exit('Inquiry not found.');

        }

        // Save admin reply
        $stmt = $pdo->prepare("
            INSERT INTO inquiry_replies
                (inquiry_id, admin_id, reply_message)
            VALUES
                (?, ?, ?)
        ");

        $stmt->execute([
            $inquiryId,
            $adminId,
            $replyMessage
        ]);

        $_SESSION['inquiry_message'] = 'Your reply was sent successfully.';
        $_SESSION['inquiry_message_type'] = 'success';

        header('Location: inquiry_details.php?id=' . $inquiryId);
        exit;
    }
}

// Retrieve flash messages
if (isset($_SESSION['inquiry_message'])) {

    $message = $_SESSION['inquiry_message'];

    $messageType = $_SESSION['inquiry_message_type'] ?? 'success';

    unset(
        $_SESSION['inquiry_message'],
        $_SESSION['inquiry_message_type']
    );
}

// Fetch inquiry and listing details
$stmt = $pdo->prepare("
    SELECT
        i.inquiry_id,
        i.listing_id,
        i.customer_name,
        i.customer_email,
        i.message,
        i.status,
        i.created_at,
        l.title AS listing_title
    FROM inquiries i
    LEFT JOIN listings l
        ON i.listing_id = l.listing_id
    WHERE i.inquiry_id = ?
    LIMIT 1
");

$stmt->execute([$inquiryId]);

$inquiry = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$inquiry) {
    http_response_code(404);
    exit('Inquiry not found.');
}

// Mark inquiry as read when admin opens it
if ($inquiry['status'] === 'Unread') {

    $update = $pdo->prepare("
        UPDATE inquiries
        SET status = 'Read'
        WHERE inquiry_id = ?
    ");

    $update->execute([$inquiryId]);

    $inquiry['status'] = 'Read';
}

// Fetch previous replies
$replyStmt = $pdo->prepare("
    SELECT
        r.reply_id,
        r.reply_message,
        r.created_at,
        u.full_name AS admin_name
    FROM inquiry_replies r
    LEFT JOIN users u
        ON r.admin_id = u.user_id
    WHERE r.inquiry_id = ?
    ORDER BY r.created_at ASC, r.reply_id ASC
");

$replyStmt->execute([$inquiryId]);

$replies = $replyStmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Inquiry Details | MtaaMarket</title>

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
        }

        header h2 {
            color: #d4af37;
        }

        .container {
            width: 92%;
            max-width: 850px;
            margin: 35px auto;
        }

        .heading {
            margin-bottom: 25px;
        }

        .heading p {
            color: #777;
            margin-top: 8px;
        }

        .details-card,
        .replies-card,
        .reply-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px #0000000d;
            margin-bottom: 22px;
        }

        .detail {
            margin-bottom: 22px;
        }

        .detail label {
            display: block;
            color: #777;
            font-size: 13px;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .detail p {
            font-size: 15px;
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        .status {
            display: inline-block;
            padding: 7px 13px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .read {
            background: #e4f5e8;
            color: #24743a;
        }

        .unread {
            background: #fff0d9;
            color: #9a5a00;
        }

        .message {
            background: #f8f8f8;
            padding: 18px;
            border-radius: 7px;
            white-space: pre-wrap;
        }

        .section-title {
            margin-bottom: 22px;
            font-size: 21px;
        }

        .reply-item {
            background: #f8f8f8;
            border-left: 4px solid #d4af37;
            padding: 18px;
            margin-bottom: 15px;
            border-radius: 6px;
        }

        .reply-item strong {
            display: block;
            margin-bottom: 8px;
            color: #9a751b;
        }

        .reply-item p {
            line-height: 1.7;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .reply-date {
            color: #888;
            font-size: 12px;
            margin-top: 12px;
        }

        .empty-replies {
            color: #777;
            background: #f8f8f8;
            padding: 18px;
            border-radius: 6px;
        }

        textarea {
            width: 100%;
            min-height: 150px;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 7px;
            font-family: Arial, sans-serif;
            font-size: 14px;
            resize: vertical;
            outline: none;
        }

        textarea:focus {
            border-color: #d4af37;
        }

        .send-btn {
            margin-top: 15px;
            padding: 13px 23px;
            background: #d4af37;
            color: #111;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
        }

        .send-btn:hover {
            background: #bd9827;
        }

        .notice {
            padding: 14px;
            border-radius: 6px;
            margin-bottom: 20px;
            background: #e8f5e9;
            color: #256029;
        }

        .notice.error {
            background: #ffebee;
            color: #b71c1c;
        }

        .back-btn {
            display: inline-block;
            margin-top: 10px;
            padding: 12px 20px;
            background: #111;
            color: #d4af37;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
        }

        @media(max-width: 600px) {

            .details-card,
            .replies-card,
            .reply-card {
                padding: 20px;
            }

        }

    </style>

</head>

<body>

<header>
    <h2>MtaaMarket Admin</h2>
</header>

<main class="container">

    <section class="heading">

        <h1>Inquiry Details</h1>

        <p>View customer messages and respond to inquiries.</p>

    </section>

    <?php if ($message !== ''): ?>

        <div class="notice <?= $messageType === 'error' ? 'error' : '' ?>">
            <?= escape($message) ?>
        </div>

    <?php endif; ?>

    <!-- Customer inquiry -->

    <section class="details-card">

        <h2 class="section-title">Customer Inquiry</h2>

        <div class="detail">
            <label>Inquiry ID</label>
            <p>#<?= (int) $inquiry['inquiry_id'] ?></p>
        </div>

        <div class="detail">
            <label>Customer Name</label>
            <p><?= escape($inquiry['customer_name']) ?></p>
        </div>

        <div class="detail">
            <label>Customer Email</label>
            <p><?= escape($inquiry['customer_email']) ?></p>
        </div>

        <div class="detail">
            <label>Listing / Product</label>
            <p>
                <?= escape(
                    $inquiry['listing_title'] ?? 'Listing unavailable'
                ) ?>
            </p>
        </div>

        <div class="detail">
            <label>Listing ID</label>
            <p><?= (int) $inquiry['listing_id'] ?></p>
        </div>

        <div class="detail">
            <label>Customer Message</label>
            <p class="message"><?= escape($inquiry['message']) ?></p>
        </div>

        <div class="detail">
            <label>Inquiry Status</label>

            <span class="status <?= strtolower($inquiry['status']) === 'read' ? 'read' : 'unread' ?>">
                <?= escape($inquiry['status']) ?>
            </span>
        </div>

        <div class="detail">
            <label>Date Submitted</label>
            <p><?= escape($inquiry['created_at']) ?></p>
        </div>

    </section>

    <!-- Previous replies -->

    <section class="replies-card">

        <h2 class="section-title">
            Admin Replies (<?= count($replies) ?>)
        </h2>

        <?php if (empty($replies)): ?>

            <p class="empty-replies">
                No replies have been sent to this inquiry yet.
            </p>

        <?php else: ?>

            <?php foreach ($replies as $reply): ?>

                <div class="reply-item">

                    <strong>
                        <?= escape($reply['admin_name'] ?? 'Admin') ?>
                    </strong>

                    <p><?= escape($reply['reply_message']) ?></p>

                    <div class="reply-date">
                        <?= escape($reply['created_at'] ?? '') ?>
                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

    <!-- Send reply -->

    <section class="reply-card">

        <h2 class="section-title">Send a Reply</h2>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escape(csrfToken()) ?>"
            >

            <label for="reply_message">
                Your response to the customer
            </label>

            <br><br>

            <textarea
                name="reply_message"
                id="reply_message"
                maxlength="10000"
                placeholder="Write your response to the customer here..."
                required
            ></textarea>

            <button type="submit" class="send-btn">
                Send Reply
            </button>

        </form>

    </section>

    <a href="inquiries.php" class="back-btn">
        Back to Inquiries
    </a>

</main>

</body>
</html>
