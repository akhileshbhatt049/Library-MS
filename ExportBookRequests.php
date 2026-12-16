<?php
require_once 'PHP/login/config/database.php';
require_once 'PHP/login/includes/session.php';

requireUser();

$conn = getDB();
$email = currentUserEmail();

$stmt = $conn->prepare(
    "SELECT BookTitle, Author, Status, created_at
     FROM Request_Book
     WHERE Email = ?
     ORDER BY created_at ASC"
);
$stmt->bind_param('s', $email);
$stmt->execute();
$requests = $stmt->get_result();

// Download an Excel-compatible CSV file.
$filename = 'my_book_requests_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$output = fopen('php://output', 'w');

// UTF-8 BOM helps Microsoft Excel display UTF-8 text correctly.
fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, ['Book Title', 'Author', 'Status', 'Date']);

while ($row = $requests->fetch_assoc()) {
    fputcsv($output, [
        $row['BookTitle'],
        $row['Author'],
        $row['Status'],
        $row['created_at'] ? date('M j, Y', strtotime($row['created_at'])) : ''
    ]);
}

fclose($output);
$stmt->close();
$conn->close();
exit;
