<?php
require_once __DIR__ . '/admin/includes/connect.php';

$conn->query("ALTER TABLE designs MODIFY dominating_color ENUM('blue','red','yellow','white','black','purple','green') NOT NULL");
$conn->query("ALTER TABLE designs MODIFY secondary_color ENUM('blue','red','yellow','white','black','purple','green') NULL");

echo "design color enum updated with green\n";
