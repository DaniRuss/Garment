<?php
require_once __DIR__ . '/admin/includes/connect.php';

$conn->query('
    CREATE TABLE IF NOT EXISTS staff_requests (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        requested_by INT UNSIGNED NOT NULL,
        request_type VARCHAR(80) NOT NULL,
        details TEXT NOT NULL,
        response TEXT NULL,
        responded_by INT UNSIGNED NULL,
        status ENUM("open","responded") NOT NULL DEFAULT "open",
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        responded_at DATETIME NULL,
        INDEX idx_staff_requests_requested_by (requested_by),
        INDEX idx_staff_requests_status (status),
        CONSTRAINT fk_staff_requests_requested_by FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_staff_requests_responded_by FOREIGN KEY (responded_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
');

echo "Staff requests migration completed.";
?>
