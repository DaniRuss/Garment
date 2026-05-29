<?php
$db = new mysqli('127.0.0.1', 'root', '', 'erp');
if ($db->connect_errno) {
    fwrite(STDERR, "MySQL connection failed: " . $db->connect_error . "\n");
    exit(1);
}

$columns = [];
$result = $db->query('SHOW COLUMNS FROM designs');
while ($row = $result->fetch_assoc()) {
    $columns[] = $row['Field'];
}

if (!in_array('secondary_color', $columns, true)) {
    $sql = "ALTER TABLE designs ADD COLUMN secondary_color ENUM('blue','red','yellow','white','black','purple','green') NULL AFTER dominating_color";
    if (!$db->query($sql)) {
        fwrite(STDERR, "Migration failed: " . $db->error . "\n");
        exit(1);
    }
}

echo "designs table updated\n";
?>
