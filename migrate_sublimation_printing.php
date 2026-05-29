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

$conn->query("ALTER TABLE users MODIFY role ENUM('admin','owner','graphics_design','front_desk','cut','sublimation_printing','heat_press','sewing') NOT NULL");
$conn->query("ALTER TABLE orders MODIFY status ENUM('new','in_progress','cut','done','payed','shipped','cancelled') NOT NULL DEFAULT 'new'");
add_column_if_missing('order_items', 'sublimation_remark', 'VARCHAR(255) NULL AFTER remark');
add_column_if_missing('order_items', 'print_status', "ENUM('pending','printed','remark') NOT NULL DEFAULT 'pending' AFTER sublimation_remark");
$conn->query("ALTER TABLE order_items MODIFY print_status ENUM('pending','printed','remark','noted') NOT NULL DEFAULT 'pending'");
add_column_if_missing('order_items', 'heat_press_remark', 'VARCHAR(255) NULL AFTER print_status');
add_column_if_missing('order_items', 'heat_press_status', "ENUM('pending','done','remark','noted') NOT NULL DEFAULT 'pending' AFTER heat_press_remark");
add_column_if_missing('order_items', 'heat_press_done_at', 'DATETIME NULL AFTER heat_press_status');
add_column_if_missing('order_items', 'sewing_remark', 'VARCHAR(255) NULL AFTER heat_press_done_at');
add_column_if_missing('order_items', 'sewing_status', "ENUM('pending','done','remark','noted') NOT NULL DEFAULT 'pending' AFTER sewing_remark");
add_column_if_missing('order_items', 'sewing_done_at', 'DATETIME NULL AFTER sewing_status');
add_column_if_missing('order_items', 'sewing_remark_at', 'DATETIME NULL AFTER sewing_done_at');
$conn->query("ALTER TABLE order_items MODIFY heat_press_status ENUM('pending','done','remark','noted') NOT NULL DEFAULT 'pending'");
$conn->query("ALTER TABLE order_items MODIFY sewing_status ENUM('pending','done','remark','noted') NOT NULL DEFAULT 'pending'");

echo "sublimation printing workflow is ready.\n";
?>
