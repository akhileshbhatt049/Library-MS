<?php
// Admin User Accounts Export — Library Management System
require_once '../PHP/login/includes/session.php';
requireAdmin();
require_once '../PHP/login/config/database.php';

$conn = getDB();

// Export every non-admin account. Do not export password hashes.
$sql = "SELECT
            id,
            user_id,
            fullname,
            email,
            phone,
            status,
            created_at,
            last_login,
            failed_login_attempts,
            login_locked_until
        FROM Accounts
        WHERE is_admin = 0
        ORDER BY id DESC";

$result = $conn->query($sql);

if (!$result) {
    http_response_code(500);
    exit('Unable to export user accounts.');
}

// Make CSV values safe to open in spreadsheet applications.
function safeCsvValue($value): string
{
    $value = (string) ($value ?? '');

    // Prevent spreadsheet formula injection for text values.
    if (preg_match('/^[\s]*[=+\-@]/u', $value)) {
        $value = "'" . $value;
    }

    return $value;
}

$filename = 'user_accounts_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');
if ($output === false) {
    http_response_code(500);
    exit('Unable to create export file.');
}

// UTF-8 BOM helps Excel display Unicode names correctly.
fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, [
    'Account ID',
    'User ID',
    'Full Name',
    'Email',
    'Phone',
    'Account Status',
    'Account Created',
    'Last Login',
    'Failed Login Attempts',
    'Login Locked Until'
]);

while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        safeCsvValue($row['id']),
        safeCsvValue($row['user_id']),
        safeCsvValue($row['fullname']),
        safeCsvValue($row['email']),
        safeCsvValue($row['phone']),
        safeCsvValue($row['status']),
        safeCsvValue($row['created_at']),
        safeCsvValue($row['last_login'] ?: 'Never logged in'),
        safeCsvValue($row['failed_login_attempts']),
        safeCsvValue($row['login_locked_until'] ?: 'Not locked')
    ]);
}

fclose($output);
$result->free();
exit;
