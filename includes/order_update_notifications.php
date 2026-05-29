<?php

function ensure_order_update_notifications_table()
{
    global $conn;

    static $checked = false;
    if ($checked) {
        return;
    }

    $conn->query('
        CREATE TABLE IF NOT EXISTS order_update_notifications (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            order_id INT UNSIGNED NOT NULL,
            target_role VARCHAR(60) NOT NULL,
            message VARCHAR(255) NOT NULL,
            read_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_order_update_notifications_role_read (target_role, read_at),
            INDEX idx_order_update_notifications_order (order_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ');

    $checked = true;
}

function create_order_update_notifications($orderId, $message, array $targetRoles)
{
    global $conn;

    ensure_order_update_notifications_table();
    $stmt = $conn->prepare('
        INSERT INTO order_update_notifications (order_id, target_role, message)
        VALUES (?, ?, ?)
    ');

    foreach (array_unique($targetRoles) as $role) {
        $stmt->bind_param('iss', $orderId, $role, $message);
        $stmt->execute();
    }
}

function count_unread_order_update_notifications($role)
{
    global $conn;

    ensure_order_update_notifications_table();
    $stmt = $conn->prepare('
        SELECT COUNT(*) AS total
        FROM order_update_notifications
        INNER JOIN orders ON orders.id = order_update_notifications.order_id
        WHERE order_update_notifications.target_role = ?
            AND order_update_notifications.read_at IS NULL
            AND order_update_notifications.message LIKE "%updated by front desk%"
            AND orders.status <> "shipped"
    ');
    $stmt->bind_param('s', $role);
    $stmt->execute();

    return (int) $stmt->get_result()->fetch_assoc()['total'];
}

function can_edit_order_before_printing($orderId)
{
    global $conn;

    $stmt = $conn->prepare('
        SELECT
            orders.status,
            SUM(CASE WHEN order_items.print_status <> "pending" THEN 1 ELSE 0 END) AS printing_started_items
        FROM orders
        LEFT JOIN order_items ON order_items.order_id = orders.id
        WHERE orders.id = ?
        GROUP BY orders.id
        LIMIT 1
    ');
    $stmt->bind_param('i', $orderId);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();

    return $order
        && !in_array($order['status'], ['done', 'payed', 'shipped', 'cancelled'], true)
        && (int) ($order['printing_started_items'] ?? 0) === 0;
}

?>
