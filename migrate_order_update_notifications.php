<?php
require_once __DIR__ . '/admin/includes/connect.php';
require_once __DIR__ . '/includes/order_update_notifications.php';

ensure_order_update_notifications_table();

echo "Order update notifications table is ready.\n";
