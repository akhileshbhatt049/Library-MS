<?php
// Export all book requests for Admin — Library Management System

require_once '../PHP/login/includes/session.php';
requireAdmin();
require_once '../PHP/login/config/database.php';

$conn = getDB();

// Export every request, regardless of the current status filter or page.
$stmt = $conn->prepare(
    "SELECT id, BookTitle, Author, Name, Email, Reason, Status, RejectReason, created_at
     FROM Request_Book
     ORDER BY created_at DESC, id DESC"
);

if (!$stmt || !$stmt->execute()) {
    http_response_code(500);
    exit('Unable to export book requests.');
}

$result = $stmt->get_result();

// Return safe CSV text so spreadsheet applications do not execute formulas.
function csvCell($value): string
{
    $value = (string) ($value ?? '');
    if ($value !== '' && preg_match('/^[\s]*[=+@\-]/u', $value)) {
        $value = "'" . $value;
    }
    return $value;
}

$filename = 'admin_book_requests_' . date('Y-m-d_H-i-s') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');
if ($output === false) {
    $stmt->close();
    http_response_code(500);
    exit('Unable to create export file.');
}

// UTF-8 BOM helps Microsoft Excel display Nepali and other Unicode text correctly.
fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, [
    'Request ID',
    'Book Title',
    'Author',
    'Requested By',
    'Email',
    'Reason',
    'Status',
    'Rejection Reason',
    'Date Requested'
]);

while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        csvCell($row['id']),
        csvCell($row['BookTitle']),
        csvCell($row['Author']),
        csvCell($row['Name']),
        csvCell($row['Email']),
        csvCell($row['Reason']),
        csvCell($row['Status']),
        csvCell($row['RejectReason']),
        csvCell($row['created_at'])
    ]);
}

fclose($output);
$stmt->close();
exit;
