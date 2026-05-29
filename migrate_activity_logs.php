<?php
require_once __DIR__ . '/admin/includes/connect.php';
require_once __DIR__ . '/includes/activity_log.php';

ensure_activity_logs_table();

echo "activity_logs table is ready.\n";
?>
