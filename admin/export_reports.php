
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

// Only administrators can export reports
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

// Collect marketplace statistics
$reports = [];

$queries = [
    'Total Users' => "SELECT COUNT(*) FROM users",
    'Total Customers' => "SELECT COUNT(*) FROM users WHERE role = 'customer'",
    'Total Sellers' => "SELECT COUNT(*) FROM users WHERE role = 'seller'",
    'Total Listings' => "SELECT COUNT(*) FROM listings",
    'Active Listings' => "SELECT COUNT(*) FROM listings WHERE status = 'active'",
    'Inactive Listings' => "SELECT COUNT(*) FROM listings WHERE status = 'inactive'",
    'Total Businesses' => "SELECT COUNT(*) FROM business_profiles",
    'Verified Businesses' => "SELECT COUNT(*) FROM business_profiles WHERE verification_status = 'verified'",
    'Pending Businesses' => "SELECT COUNT(*) FROM business_profiles WHERE verification_status = 'pending'",
    'Rejected Businesses' => "SELECT COUNT(*) FROM business_profiles WHERE verification_status = 'rejected'",
    'Total Categories' => "SELECT COUNT(*) FROM categories",
    'Total Inquiries' => "SELECT COUNT(*) FROM inquiries",
    'Read Inquiries' => "SELECT COUNT(*) FROM inquiries WHERE status = 'Read'",
    'Unread Inquiries' => "SELECT COUNT(*) FROM inquiries WHERE status = 'Unread'",
    'Replied Inquiries' => "SELECT COUNT(DISTINCT inquiry_id) FROM inquiry_replies"
];

foreach ($queries as $label => $sql) {
    $reports[] = [$label, (int) $pdo->query($sql)->fetchColumn()];
}

// Prepare CSV download
$filename = 'mtaamarket_report_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// CSV headings
fputcsv($output, ['MtaaMarket Marketplace Report']);
fputcsv($output, ['Generated On', date('d M Y H:i:s')]);
fputcsv($output, []);
fputcsv($output, ['Statistic', 'Total']);

// Report data
foreach ($reports as $report) {
    fputcsv($output, $report);
}

fclose($output);
exit;
