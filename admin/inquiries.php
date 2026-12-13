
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

// Handle inquiry status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken()) {
        http_response_code(403);
        exit('Invalid request. Please refresh and try again.');
    }

    $inquiryId = filter_input(
        INPUT_POST,
        'inquiry_id',
        FILTER_VALIDATE_INT
    );

    $action = $_POST['action'] ?? '';

    if (!$inquiryId) {
        $message = 'Invalid inquiry selected.';
        $messageType = 'error';

    } elseif ($action === 'read' || $action === 'unread') {

        $newStatus = $action === 'read' ? 'Read' : 'Unread';

        $stmt = $pdo->prepare("
            UPDATE inquiries
            SET status = ?
            WHERE inquiry_id = ?
        ");

        $stmt->execute([$newStatus, $inquiryId]);

        $message = 'Inquiry status updated successfully.';

    } else {
        $message = 'Invalid action.';
        $messageType = 'error';
    }

    $_SESSION['inquiry_message'] = $message;
    $_SESSION['inquiry_message_type'] = $messageType;

    header('Location: inquiries.php');
    exit;
}

// Display messages
if (isset($_SESSION['inquiry_message'])) {

    $message = $_SESSION['inquiry_message'];

    $messageType = $_SESSION['inquiry_message_type'] ?? 'success';

    unset(
        $_SESSION['inquiry_message'],
        $_SESSION['inquiry_message_type']
    );
}

// Search
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$sql = "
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
    WHERE 1 = 1
";

$params = [];

if ($search !== '') {

    $sql .= "
        AND (
            i.customer_name LIKE ?
            OR i.customer_email LIKE ?
            OR i.message LIKE ?
            OR l.title LIKE ?
        )
    ";

    $term = "%$search%";

    $params = [$term, $term, $term, $term];
}

if (in_array($statusFilter, ['Unread', 'Read'], true)) {

    $sql .= " AND i.status = ?";

    $params[] = $statusFilter;
}

$sql .= " ORDER BY i.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$inquiries = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistics
$totalInquiries = (int) $pdo->query("
    SELECT COUNT(*) FROM inquiries
")->fetchColumn();

$unreadInquiries = (int) $pdo->query("
    SELECT COUNT(*)
    FROM inquiries
    WHERE status = 'Unread'
")->fetchColumn();

$readInquiries = (int) $pdo->query("
    SELECT COUNT(*)
    FROM inquiries
    WHERE status = 'Read'
")->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Inquiry Management | MtaaMarket</title>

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

        .heading {
            margin-bottom: 25px;
        }

        .heading p {
            color: #777;
            margin-top: 8px;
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

        .stat-card p {
            color: #777;
            margin-bottom: 10px;
        }

        .stat-card h2 {
            font-size: 28px;
            color: #b58b22;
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
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }

        input {
            flex: 1;
            min-width: 180px;
        }

        button, .reset {
            padding: 11px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            text-decoration: none;
        }

        .search-btn {
            background: #d4af37;
            color: #111;
            font-weight: bold;
        }

        .reset {
            background: #eee;
            color: #222;
        }

        .notice {
            padding: 13px;
            border-radius: 6px;
            margin-bottom: 18px;
            background: #e8f5e9;
            color: #256029;
        }

        .notice.error {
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
            min-width: 1050px;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #eee;
            vertical-align: top;
        }

        th {
            background: #171717;
            color: #d4af37;
            font-size: 13px;
        }

        td {
            font-size: 13px;
        }

        .message-cell {
            min-width: 230px;
            max-width: 350px;
            white-space: normal;
            overflow-wrap: anywhere;
            line-height: 1.5;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .status.unread {
            background: #fff0d9;
            color: #9a5a00;
        }

        .status.read {
            background: #e4f5e8;
            color: #24743a;
        }

        .read-btn {
            background: #e4f5e8;
            color: #24743a;
        }

        .unread-btn {
            background: #fff0d9;
            color: #9a5a00;
        }

        .empty {
            padding: 30px;
            text-align: center;
            color: #777;
        }

        @media(max-width: 650px) {

            .stats {
                grid-template-columns: 1fr;
            }

            .filters {
                flex-direction: column;
            }

            .filters input,
            .filters select,
            .filters button,
            .filters a {
                width: 100%;
            }

            header nav {
                display: flex;
                flex-wrap: wrap;
                gap: 12px;
            }

            header a {
                margin-left: 0;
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
        <a href="sellers.php">Sellers</a>
        <a href="customers.php">Customers</a>
        <a href="inquiries.php">Inquiries</a>
    </nav>

</header>

<main class="container">

    <section class="heading">

        <h1>Customer Inquiries</h1>

        <p>
            View and manage messages sent by marketplace customers.
        </p>

    </section>

    <?php if ($message !== ''): ?>

        <div class="notice <?= $messageType === 'error' ? 'error' : '' ?>">
            <?= escape($message) ?>
        </div>

    <?php endif; ?>

    <section class="stats">

        <div class="stat-card">
            <p>Total Inquiries</p>
            <h2><?= $totalInquiries ?></h2>
        </div>

        <div class="stat-card">
            <p>Unread Inquiries</p>
            <h2><?= $unreadInquiries ?></h2>
        </div>

        <div class="stat-card">
            <p>Read Inquiries</p>
            <h2><?= $readInquiries ?></h2>
        </div>

    </section>

    <form method="GET" class="filters">

        <input
            type="text"
            name="search"
            placeholder="Search customer, email, message or listing"
            value="<?= escape($search) ?>"
        >

        <select name="status">

            <option value="">All Statuses</option>

            <option
                value="Unread"
                <?= $statusFilter === 'Unread' ? 'selected' : '' ?>
            >
                Unread
            </option>

            <option
                value="Read"
                <?= $statusFilter === 'Read' ? 'selected' : '' ?>
            >
                Read
            </option>

        </select>

        <button type="submit" class="search-btn">
            Search
        </button>

        <a href="inquiries.php" class="reset">
            Reset
        </a>

    </form>

    <div class="table-wrap">

        <table>

            <thead>

                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Listing</th>
                    <th>Message</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>

            </thead>

            <tbody>

                <?php if (empty($inquiries)): ?>

                    <tr>
                        <td colspan="7" class="empty">
                            No inquiries found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($inquiries as $inquiry): ?>

                        <tr>

                            <td>
                                <?= (int) $inquiry['inquiry_id'] ?>
                            </td>

                            <td>
                                <strong>
                                    <?= escape($inquiry['customer_name']) ?>
                                </strong>

                                <br><br>

                                <?= escape($inquiry['customer_email']) ?>
                            </td>

                            <td>
                                <?= escape(
                                    $inquiry['listing_title'] ?? 'Listing unavailable'
                                ) ?>
                            </td>

                            <td class="message-cell">
                                <?= nl2br(escape($inquiry['message'])) ?>
                            </td>

                            <td>

                                <span class="status <?= strtolower($inquiry['status']) === 'read' ? 'read' : 'unread' ?>">
                                    <?= escape($inquiry['status']) ?>
                                </span>

                            </td>

                            <td>
                                <?= escape($inquiry['created_at']) ?>
                            </td>

                           
<td>

    <a
        href="inquiry_details.php?id=<?= (int) $inquiry['inquiry_id'] ?>"
        style="
            display:inline-block;
            padding:9px 12px;
            background:#171717;
            color:#d4af37;
            text-decoration:none;
            border-radius:5px;
            margin-bottom:8px;
        "
    >
        View Details
    </a>

    <?php if ($inquiry['status'] === 'Unread'): ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= escape(csrfToken()) ?>">

            <input type="hidden" name="inquiry_id"
                   value="<?= (int) $inquiry['inquiry_id'] ?>">

            <input type="hidden" name="action" value="read">

            <button type="submit" class="read-btn">
                Mark Read
            </button>

        </form>

    <?php else: ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= escape(csrfToken()) ?>">

            <input type="hidden" name="inquiry_id"
                   value="<?= (int) $inquiry['inquiry_id'] ?>">

            <input type="hidden" name="action" value="unread">

            <button type="submit" class="unread-btn">
                Mark Unread
            </button>

        </form>

    <?php endif; ?>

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
