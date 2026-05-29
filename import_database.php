<?php
$sqlFile = __DIR__ . '/database.sql';

if (!file_exists($sqlFile)) {
    fwrite(STDERR, "database.sql was not found.\n");
    exit(1);
}

$db = new mysqli('127.0.0.1', 'root', '');
if ($db->connect_errno) {
    fwrite(STDERR, "MySQL connection failed: " . $db->connect_error . "\n");
    exit(1);
}

$sql = file_get_contents($sqlFile);
if (!$db->multi_query($sql)) {
    fwrite(STDERR, "Import failed: " . $db->error . "\n");
    exit(1);
}

do {
    if ($result = $db->store_result()) {
        $result->free();
    }
} while ($db->more_results() && $db->next_result());

if ($db->errno) {
    fwrite(STDERR, "Import failed: " . $db->error . "\n");
    exit(1);
}

echo "database imported\n";
?>
