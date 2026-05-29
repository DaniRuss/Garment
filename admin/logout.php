<?php
require_once '../includes/auth.php';

if (is_logged_in()) {
    log_activity('User logout', 'User signed out.', 'user', (int) current_user()['id']);
}

session_unset();
session_destroy();

header('Location: login.php');
exit;
?>
