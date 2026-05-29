<?php
require_once __DIR__ . '/admin/includes/connect.php';

$sql = "
    ALTER TABLE designs
    MODIFY best_for ENUM('coach','players','goal_keeper','martial_art','church') NOT NULL
";

if ($conn->query($sql)) {
    echo "Design best-for categories migrated successfully.\n";
} else {
    echo "Migration failed: " . $conn->error . "\n";
    exit(1);
}
