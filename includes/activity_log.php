<?php

function ensure_activity_logs_table()
{
    global $conn;

    static $checked = false;
    if ($checked) {
        return;
    }

    $conn->query('
        CREATE TABLE IF NOT EXISTS activity_logs (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NULL,
            action VARCHAR(120) NOT NULL,
            entity_type VARCHAR(80) NULL,
            entity_id INT UNSIGNED NULL,
            details TEXT NULL,
            ip_address VARCHAR(45) NULL,
            user_agent VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_activity_logs_created_at (created_at),
            INDEX idx_activity_logs_action (action),
            INDEX idx_activity_logs_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ');

    $checked = true;
}

function log_activity($action, $details = '', $entityType = null, $entityId = null, $userId = null)
{
    global $conn;

    if (!$conn) {
        return;
    }

    ensure_activity_logs_table();

    if ($userId === null && function_exists('current_user')) {
        $user = current_user();
        $userId = $user['id'] ?? null;
    }

    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
    $userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
    $stmt = $conn->prepare('
        INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details, ip_address, user_agent)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->bind_param('ississs', $userId, $action, $entityType, $entityId, $details, $ipAddress, $userAgent);
    $stmt->execute();
}

?>
