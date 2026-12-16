<?php
// Export all contact messages for administrators.
require_once '../PHP/login/includes/session.php';
requireAdmin();
require_once '../PHP/login/config/database.php';

$conn = getDB();

// Prevent spreadsheet formula execution for untrusted text fields.
function csvSafeValue($value): string
{
    $value = (string) ($value ?? '');
    if (preg_match('/^[\s]*[=+\-@]/u', $value)) {
        return "'" . $value;
    }
    return $value;
}

$stmt = $conn->prepare(
    "SELECT id, Name AS sender_name, Email AS sender_email,
            Message AS message, is_read, created_at
     FROM Contacts
     ORDER BY created_at DESC, id DESC"
);
$stmt->execute();
$messages = $stmt->get_result();

$filename = 'contact_messages_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$output = fopen('php://output', 'w');
if ($output === false) {
    $stmt->close();
    exit('Unable to create export file.');
}

// UTF-8 BOM helps Microsoft Excel display non-ASCII characters correctly.
fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, [
    'Message ID',
    'Name',
    'Email',
    'Message',
    'Status',
    'Submitted At'
]);

while ($row = $messages->fetch_assoc()) {
    fputcsv($output, [
        (int) $row['id'],
        csvSafeValue($row['sender_name']),
        csvSafeValue($row['sender_email']),
        csvSafeValue($row['message']),
        ((int) $row['is_read'] === 1) ? 'Read' : 'Unread',
        $row['created_at']
    ]);
}

fclose($output);
$stmt->close();
$conn->close();
exit;
