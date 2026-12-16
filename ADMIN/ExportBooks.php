<?php
// Export all active books from ManageBooksAdmin as an Excel-compatible CSV.
require_once '../PHP/login/includes/session.php';
requireAdmin();
require_once '../PHP/login/config/database.php';

$conn = getDB();

// Export every non-archived book, not just the current page of the admin table.
$stmt = $conn->prepare(
    "SELECT id, BookName, Author, ISBN, Category, description,
            TotalCopies, AvailableCopies, added_at
     FROM ManageBooksAdmin
     WHERE is_archived = 0
     ORDER BY BookName ASC"
);

if (!$stmt || !$stmt->execute()) {
    http_response_code(500);
    exit('Unable to export book details.');
}

$result = $stmt->get_result();

function csvSafeValue($value): string
{
    $value = (string) ($value ?? '');

    // Prevent spreadsheet formula execution for text values.
    if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value)) {
        return "'" . $value;
    }

    return $value;
}

$filename = 'library_books_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$output = fopen('php://output', 'w');

// UTF-8 BOM helps Microsoft Excel display Nepali and other Unicode text correctly.
fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, [
    'Book ID',
    'Book Title',
    'Author',
    'ISBN',
    'Category',
    'Description',
    'Total Copies',
    'Available Copies',
    'Date Added'
]);

while ($book = $result->fetch_assoc()) {
    fputcsv($output, [
        (int) $book['id'],
        csvSafeValue($book['BookName']),
        csvSafeValue($book['Author']),
        csvSafeValue($book['ISBN']),
        csvSafeValue($book['Category']),
        csvSafeValue($book['description']),
        (int) $book['TotalCopies'],
        (int) $book['AvailableCopies'],
        csvSafeValue($book['added_at'])
    ]);
}

fclose($output);
$stmt->close();
exit;
