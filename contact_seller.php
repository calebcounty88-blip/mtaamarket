
<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

// Get listing ID
$listingId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$listingId) {
    exit('Invalid listing ID.');
}

// Fetch listing
$stmt = $pdo->prepare("
    SELECT listing_id, title
    FROM listings
    WHERE listing_id = ?
      AND status = 'active'
    LIMIT 1
");

$stmt->execute([$listingId]);
$listing = $stmt->fetch();

if (!$listing) {
    http_response_code(404);
    exit('This listing is unavailable.');
}

$errors = [];

$customerName = '';
$customerEmail = '';
$message = '';

// Process inquiry form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $customerName = trim($_POST['customer_name'] ?? '');
    $customerEmail = trim($_POST['customer_email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    // Verify CSRF token
    if (!verifyCsrfToken()) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';
    }

    // Validate name
    if ($customerName === '' || strlen($customerName) > 150) {
        $errors[] = 'Enter a valid name (maximum 150 characters).';
    }

    // Validate email
    if (
        $customerEmail === '' ||
        strlen($customerEmail) > 150 ||
        !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)
    ) {
        $errors[] = 'Enter a valid email address.';
    }

    // Validate message
    if ($message === '') {
        $errors[] = 'Please enter your inquiry message.';
    } elseif (strlen($message) > 5000) {
        $errors[] = 'Your message must not exceed 5000 characters.';
    }

    // Save inquiry
    if (empty($errors)) {

    try{

        $stmt = $pdo->prepare("
            INSERT INTO inquiries (
                listing_id,
                customer_name,
                customer_email,
                message
            )
            VALUES (?, ?, ?, ?)
        ");

        $stmt->execute([
            $listingId,
            $customerName,
            $customerEmail,
            $message
        ]);

        header("Location: contact_seller.php?id=" . $listingId . "&sent=1");
        exit;
     } catch (PDOException $e) {
        error_log($e->getMessage());

        $errors = 'Unable to send your inquiry right now. Please try again.';
     }
    }
    
}

$sent = isset($_GET['sent']) && $_GET['sent'] === '1';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Contact Seller | MtaaMarket</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>

        .inquiry-container {
            max-width: 650px;
            margin: 50px auto;
            padding: 30px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        .inquiry-container h1 {
            margin-bottom: 10px;
        }

        .inquiry-container p {
            color: #666;
        }

        .inquiry-container label {
            display: block;
            margin-top: 18px;
            margin-bottom: 7px;
            font-weight: bold;
        }

        .inquiry-container input,
        .inquiry-container textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 15px;
            box-sizing: border-box;
        }

        .inquiry-container textarea {
            min-height: 150px;
            resize: vertical;
        }

        .send-button {
            margin-top: 22px;
            padding: 13px 25px;
            background: #c49a35;
            color: #111;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
        }

        .success-message {
            background: #e5f7e9;
            color: #176b32;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .error-message {
            background: #ffe5e5;
            color: #a00000;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

    </style>

</head>

<body>

<div class="inquiry-container">

    <h1>Contact Seller</h1>

    <p>
        Product:
        <strong><?= escape($listing['title']) ?></strong>
    </p>

    <?php if ($sent): ?>

        <div class="success-message">
            Your inquiry has been sent successfully!
            The seller will be able to view your message.
        </div>

    <?php endif; ?>

    <?php if (!empty($errors)): ?>

        <div class="error-message">

            <?php foreach ($errors as $error): ?>

                <p><?= escape($error) ?></p>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <form method="POST" action="contact_seller.php?id=<?= (int)$listingId ?>">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= escape(csrfToken()) ?>"
        >

        <label>Your Full Name</label>

        <input
            type="text"
            name="customer_name"
            maxlength="150"
            value="<?= escape($customerName) ?>"
            required
        >

        <label>Email Address</label>

        <input
            type="email"
            name="customer_email"
            maxlength="150"
            value="<?= escape($customerEmail) ?>"
            required
        >

        <label>Your Message</label>

        <textarea
            name="message"
            placeholder="Write your inquiry here..."
            required
        ><?= escape($message) ?></textarea>

        <button type="submit" class="send-button">
            Send Inquiry
        </button>

    </form>

    <p>
        <a href="view_listing.php?id=<?= (int)$listingId ?>">
            ← Back to Listing
        </a>
    </p>

</div>

</body>

</html>
