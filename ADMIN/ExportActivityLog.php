<?php
// ADMIN/ExportActivityLog.php
require_once '../PHP/login/includes/session.php';
requireAdmin();
require_once '../PHP/login/config/database.php';
require_once '../PHP/login/includes/functions.php';

$conn = getDB();

// Fetch every activity log record, including logs from all pagination pages.
$stmt = $conn->prepare(
    "SELECT
        ActivityLog.id,
        Accounts.fullname,
        ActivityLog.action,
        ActivityLog.target_table,
        ActivityLog.created_at
     FROM ActivityLog
     LEFT JOIN Accounts ON ActivityLog.user_id = Accounts.user_id
     ORDER BY ActivityLog.created_at ASC"
);

if (!$stmt || !$stmt->execute()) {
    http_response_code(500);
    exit('Unable to export activity logs.');
}

$result = $stmt->get_result();

// Send an Excel-compatible CSV download.
$filename = 'activity_log_' . date('Y-m-d_H-i-s') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// UTF-8 BOM helps Microsoft Excel display non-English text correctly.
echo "\xEF\xBB\xBF";

$output = fopen('php://output', 'w');

fputcsv($output, [
    'Log ID',
    'User Name',
    'Action',
    'Target Table',
    'Time'
]);

// Prevent spreadsheet formula injection in text fields.
$excelSafe = static function ($value) {
    $value = (string) ($value ?? '');
    if ($value !== '' && preg_match('/^[\s]*[=+\-@]/u', $value)) {
        return "'" . $value;
    }
    return $value;
};

while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        $row['id'],
        $excelSafe($row['fullname'] ?? 'Unknown User'),
        $excelSafe($row['action']),
        $excelSafe($row['target_table']),
        $row['created_at']
    ]);
}

fclose($output);
$stmt->close();
$conn->close();
exit;
