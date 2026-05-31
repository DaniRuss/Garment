<?php
require_once __DIR__ . '/session.php';
start_app_session();

require_once __DIR__ . '/../admin/includes/connect.php';
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/activity_log.php';
require_once __DIR__ . '/order_status.php';
require_once __DIR__ . '/order_update_notifications.php';

function current_user()
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in()
{
    return current_user() !== null;
}

function has_role($roles)
{
    $user = current_user();
    if (!$user) {
        return false;
    }

    if (!is_array($roles)) {
        $roles = [$roles];
    }

    return in_array($user['role'], $roles, true);
}

function require_login()
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_role($roles)
{
    require_login();

    if (!has_role($roles)) {
        http_response_code(403);
        echo '<div class="container py-5"><h1>' . te('Access denied') . '</h1><p>' . te('Your account cannot open this page.') . '</p></div>';
        exit;
    }
}

function can_access($feature)
{
    $role = current_user()['role'] ?? '';
    $remarkFeatures = ['sublimation_remarks', 'heat_press_remarks', 'printing_remarks', 'production_remarks'];

    if (!remarks_enabled() && in_array($feature, $remarkFeatures, true)) {
        return false;
    }

    $permissions = [
        'dashboard' => ['admin', 'owner', 'front_desk', 'graphics_design', 'cut', 'sublimation_printing', 'heat_press', 'sewing'],
        'orders' => ['admin', 'owner', 'front_desk', 'graphics_design', 'heat_press'],
        'new_order' => ['admin', 'front_desk'],
        'cut_queue' => ['admin', 'owner', 'cut'],
        'print_queue' => ['admin', 'owner', 'sublimation_printing'],
        'sublimation_remarks' => ['admin', 'owner', 'sublimation_printing'],
        'heat_press_queue' => ['admin', 'owner', 'heat_press'],
        'heat_press_remarks' => ['admin', 'owner', 'heat_press'],
        'sewing_queue' => ['admin', 'owner', 'sewing'],
        'sewing_report' => ['admin', 'owner', 'sewing'],
        'printing_remarks' => ['admin', 'front_desk', 'graphics_design'],
        'production_remarks' => ['admin', 'owner', 'front_desk', 'graphics_design'],
        'requests' => ['admin', 'owner', 'front_desk', 'graphics_design', 'cut', 'sublimation_printing', 'heat_press', 'sewing'],
        'order_updates' => ['admin', 'owner', 'graphics_design', 'cut', 'sublimation_printing', 'heat_press', 'sewing'],
        'designs' => ['admin', 'owner', 'front_desk', 'graphics_design'],
        'upload_design' => ['admin', 'graphics_design'],
        'reports' => ['admin', 'owner'],
        'financial_report' => ['admin', 'owner'],
        'log_report' => ['admin', 'owner'],
        'users' => ['admin'],
    ];

    return isset($permissions[$feature]) && in_array($role, $permissions[$feature], true);
}

function remarks_enabled()
{
    // Keep remark data and workflow support in place while the UI is temporarily hidden.
    return false;
}

function require_remarks_enabled()
{
    require_login();

    if (!remarks_enabled()) {
        http_response_code(404);
        echo '<div class="container py-5"><h1>Page not found</h1></div>';
        exit;
    }
}

function can_view_order_status()
{
    return has_role(['admin', 'owner', 'front_desk', 'graphics_design', 'cut', 'sublimation_printing', 'heat_press', 'sewing']);
}
?>
