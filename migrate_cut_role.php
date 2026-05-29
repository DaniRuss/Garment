<?php
require_once __DIR__ . '/admin/includes/connect.php';

$conn->query("ALTER TABLE users MODIFY role ENUM('admin','owner','graphics_design','front_desk','cut','sublimation_printing','heat_press','sewing') NOT NULL");

echo "cut role is ready.\n";
?>
