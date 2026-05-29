<?php
$db = new mysqli('127.0.0.1', 'root', '', 'erp');
if ($db->connect_errno) {
    fwrite(STDERR, "MySQL connection failed: " . $db->connect_error . "\n");
    exit(1);
}

$sql = "ALTER TABLE orders MODIFY status ENUM('new','in_progress','cut','shipped','cancelled') NOT NULL DEFAULT 'new'";
if (!$db->query($sql)) {
    fwrite(STDERR, "Migration failed: " . $db->error . "\n");
    exit(1);
}

echo "orders status enum updated\n";
?>
