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
        if (!$conn->query("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}")) {
            echo "Failed adding {$column}: " . $conn->error . "\n";
            exit(1);
        }
    }
}

add_column_if_missing('orders', 'martial_art_design_id', 'INT UNSIGNED NULL AFTER coach_design_id');
add_column_if_missing('orders', 'church_design_id', 'INT UNSIGNED NULL AFTER martial_art_design_id');

echo "Extra order design columns are ready.\n";
