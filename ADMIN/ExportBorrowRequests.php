<?php
// Export all borrow requests for the Admin panel.
require_once '../PHP/login/includes/session.php';
requireAdmin();
require_once '../PHP/login/config/database.php';
require_once '../PHP/login/includes/functions.php';

$conn = getDB();

$stmt = $conn->prepare(
    "SELECT
        id,
        BookName,
        Author,
        ISBN,
        Name,
        StudentID,
        Email,
        phone,
        BorrowDate,
        ReturnDate,
        Status,
        RejectReason,
        created_at
     FROM BorrowBook
     ORDER BY created_at ASC, id ASC"
);

if (!$stmt || !$stmt->execute()) {
    http_response_code(500);
    exit('Unable to export borrow requests.');
}

$result = $stmt->get_result();

$filename = 'borrow_requests_' . date('Y-m-d_H-i-s') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$output = fopen('php://output', 'w');
if ($output === false) {
    $stmt->close();
    http_response_code(500);
    exit('Unable to create export file.');
}

// UTF-8 BOM helps Microsoft Excel display UTF-8 text correctly.
fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, [
    'Request ID',
    'Book Title',
    'Author',
    'ISBN',
    'Student Name',
    'Student ID',
    'Email',
    'Phone',
    'Borrow Date',
    'Return Date',
    'Status',
    'Rejection Reason',
    'Request Date'
]);

// Prevent spreadsheet formula injection in text fields.
function safeCsvValue($value): string
{
    $value = (string) ($value ?? '');
    if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value)) {
        return "'" . $value;
    }
    return $value;
}

while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        (int) $row['id'],
        safeCsvValue($row['BookName']),
        safeCsvValue($row['Author']),
        safeCsvValue($row['ISBN']),
        safeCsvValue($row['Name']),
        safeCsvValue($row['StudentID']),
        safeCsvValue($row['Email']),
        safeCsvValue($row['phone']),
        $row['BorrowDate'] ?? '',
        $row['ReturnDate'] ?? '',
        safeCsvValue($row['Status']),
        safeCsvValue($row['RejectReason']),
        $row['created_at'] ?? ''
    ]);
}

fclose($output);
$stmt->close();
exit;
