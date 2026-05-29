<?php
require_once __DIR__ . '/admin/includes/connect.php';

function add_column_if_missing($table, $column, $definition)
{
    global $conn;

    $stmt = $conn->prepare('
        SELECT COUNT(*) AS total
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = ?
            AND COLUMN_NAME = ?
    ');
    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    $exists = (int) $stmt->get_result()->fetch_assoc()['total'] > 0;

    if (!$exists) {
        $conn->query("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
    }
}

add_column_if_missing('orders', 'goal_keeper_design_id', 'INT UNSIGNED NULL AFTER design_id');
add_column_if_missing('orders', 'coach_design_id', 'INT UNSIGNED NULL AFTER goal_keeper_design_id');

echo "order role design columns are ready.\n";
?>
