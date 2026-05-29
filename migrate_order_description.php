<?php
require_once __DIR__ . '/admin/includes/connect.php';

$stmt = $conn->prepare('
    SELECT COUNT(*) AS total
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = "orders"
        AND COLUMN_NAME = "description"
');
$stmt->execute();
$exists = (int) $stmt->get_result()->fetch_assoc()['total'] > 0;

if (!$exists) {
    $conn->query('ALTER TABLE orders ADD COLUMN description TEXT NULL AFTER optionalphone');
}

echo "orders description column is ready.\n";
?>
