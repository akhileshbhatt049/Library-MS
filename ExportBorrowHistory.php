<?php
require_once 'PHP/login/config/database.php';
require_once 'PHP/login/includes/session.php';
require_once 'PHP/login/includes/functions.php';

requireUser();
$conn = getDB();
$email = currentUserEmail();

$stmt = $conn->prepare(
    "SELECT BookName, ISBN, Status, ReturnDate
     FROM BorrowBook
     WHERE Email = ?
     ORDER BY created_at ASC"
);
$stmt->bind_param('s', $email);
$stmt->execute();
$history = $stmt->get_result();

$filename = 'Borrow_History_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$output = fopen('php://output', 'w');

// UTF-8 BOM helps Microsoft Excel display Unicode text correctly.
fwrite($output, "\xEF\xBB\xBF");

// Export every visible Borrow History column except Action.
fputcsv($output, ['Book', 'ISBN', 'Status', 'Return Date'], ',', '"', '\\');

while ($row = $history->fetch_assoc()) {
    $returnDate = !empty($row['ReturnDate'])
        ? date('M j, Y', strtotime($row['ReturnDate']))
        : '—';

    $values = [
        $row['BookName'],
        $row['ISBN'],
        $row['Status'],
        $returnDate,
    ];

    // Prevent spreadsheet formula execution from text values.
    foreach ($values as &$value) {
        $value = (string) ($value ?? '');
        if (preg_match('/^[\s]*[=+\-@]/u', $value)) {
            $value = "'" . $value;
        }
    }
    unset($value);

    fputcsv($output, $values, ',', '"', '\\');
}

fclose($output);
$stmt->close();
$conn->close();
exit;
