<?php
require_once __DIR__ . '/auth.php';
require_login();

$user = current_user();
$orderUpdateCount = 0;
if (can_access('order_updates')) {
    $orderUpdateCount = count_unread_order_update_notifications($user['role']);
}
$printingRemarkCount = 0;
if (can_access('printing_remarks')) {
    $remarkResult = $conn->query('SELECT COUNT(*) AS total FROM order_items WHERE print_status = "remark" AND sublimation_remark IS NOT NULL AND sublimation_remark <> ""');
    if ($remarkResult) {
        $printingRemarkCount = (int) $remarkResult->fetch_assoc()['total'];
    }
}
$sublimationRemarkCount = 0;
if (can_access('sublimation_remarks')) {
    $sublimationRemarkResult = $conn->query('SELECT COUNT(*) AS total FROM order_items WHERE print_status IN ("remark", "noted") AND sublimation_remark IS NOT NULL AND sublimation_remark <> ""');
    if ($sublimationRemarkResult) {
        $sublimationRemarkCount = (int) $sublimationRemarkResult->fetch_assoc()['total'];
    }
}
$heatPressRemarkCount = 0;
if (can_access('heat_press_remarks')) {
    $heatPressRemarkResult = $conn->query('SELECT COUNT(*) AS total FROM order_items WHERE heat_press_status IN ("remark", "noted") AND heat_press_remark IS NOT NULL AND heat_press_remark <> ""');
    if ($heatPressRemarkResult) {
        $heatPressRemarkCount = (int) $heatPressRemarkResult->fetch_assoc()['total'];
    }
}
$productionRemarkCount = 0;
if (can_access('production_remarks')) {
    $productionRemarkResult = $conn->query('
        SELECT COUNT(*) AS total
        FROM order_items
        WHERE (heat_press_status = "remark" AND heat_press_remark IS NOT NULL AND heat_press_remark <> "")
            OR (sewing_status = "remark" AND sewing_remark IS NOT NULL AND sewing_remark <> "")
    ');
    if ($productionRemarkResult) {
        $productionRemarkCount = (int) $productionRemarkResult->fetch_assoc()['total'];
    }
}
$requestCount = 0;
if (can_access('requests')) {
    $conn->query('
        CREATE TABLE IF NOT EXISTS staff_requests (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            requested_by INT UNSIGNED NOT NULL,
            request_type VARCHAR(80) NOT NULL,
            details TEXT NOT NULL,
            response TEXT NULL,
            responded_by INT UNSIGNED NULL,
            status ENUM("open","responded") NOT NULL DEFAULT "open",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            responded_at DATETIME NULL,
            INDEX idx_staff_requests_requested_by (requested_by),
            INDEX idx_staff_requests_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ');
    if (has_role(['admin', 'owner'])) {
        $requestResult = $conn->query('SELECT COUNT(*) AS total FROM staff_requests WHERE status = "open"');
    } else {
        $requestUserId = (int) ($user['id'] ?? 0);
        $requestResult = $conn->query('SELECT COUNT(*) AS total FROM staff_requests WHERE requested_by = ' . $requestUserId . ' AND status = "responded"');
    }
    if ($requestResult) {
        $requestCount = (int) $requestResult->fetch_assoc()['total'];
    }
}
?>
<style>
  .sidebar-user {
    border-top: 1px solid #e5e8ef;
    color: #6c757d;
    font-size: .875rem;
  }
  .navbar-dark {
    background: #111827 !important;
  }
  .sidebar {
    background: #fff !important;
  }
  .sidebar .nav-link {
    border-radius: 6px;
    margin: 2px 10px;
    padding: 10px 12px;
    color: #4b5563;
  }
  .sidebar .nav-link:hover {
    background: #f3f5f9;
    color: #111827;
  }
  .language-switcher .btn {
    border-color: rgba(255, 255, 255, .35);
    color: #fff;
  }
  .language-switcher .btn.active {
    background: #fff;
    color: #111827;
  }
</style>

<link href="../assets/css/dashboard.css" rel="stylesheet">
</head>
<body>

<div class="navbar navbar-dark sticky-top flex-md-nowrap p-0 shadow bg-dark">
  <a class="navbar-brand col-md-3 col-lg-2 me-0 px-3 fs-6 brand-mark" href="index.php">
    <img class="system-logo" src="../assets/img/kenan-logo.jpg" alt="Kenan logo">
    <span>Kenan ERP</span>
  </a>
  <button class="navbar-toggler position-absolute d-md-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
    <span class="navbar-toggler-icon"></span>
  </button>
  <div class="form-control form-control-dark w-100 rounded-0 border-0 bg-dark text-white">
    <?php echo htmlspecialchars($user['full_name']); ?> - <?php echo te(str_replace('_', ' ', $user['role'])); ?>
  </div>
  <div class="navbar-nav flex-row align-items-center">
    <div class="nav-item text-nowrap px-2 language-switcher">
      <div class="btn-group btn-group-sm" role="group" aria-label="<?php echo te('Language'); ?>">
        <a class="btn <?php echo current_lang() === 'en' ? 'active' : ''; ?>" href="<?php echo lang_switch_url('en'); ?>">EN</a>
        <a class="btn <?php echo current_lang() === 'am' ? 'active' : ''; ?>" href="<?php echo lang_switch_url('am'); ?>">አማ</a>
      </div>
    </div>
    <div class="nav-item text-nowrap">
      <a class="nav-link px-3" href="logout.php"><?php echo te('Sign out'); ?></a>
    </div>
  </div>
</div>

<div class="container-fluid">
  <div class="row">
    <nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
      <div class="position-sticky pt-3 sidebar-sticky">
        <ul class="nav flex-column">
          <li class="nav-item">
            <a class="nav-link" href="index.php">
              <span data-feather="home" class="align-text-bottom"></span>
              <?php echo te('Dashboard'); ?>
            </a>
          </li>
          <?php if (can_access('new_order')): ?>
          <li class="nav-item">
            <a class="nav-link" href="neworders.php">
              <span data-feather="plus-circle" class="align-text-bottom"></span>
              <?php echo te('New customer order'); ?>
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('orders')): ?>
          <li class="nav-item">
            <a class="nav-link" href="orders.php">
              <span data-feather="file" class="align-text-bottom"></span>
              <?php echo te('Active orders'); ?>
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="shippedorders.php">
              <span data-feather="shopping-cart" class="align-text-bottom"></span>
              <?php echo te('Shipped orders'); ?>
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('cut_queue')): ?>
          <li class="nav-item">
            <a class="nav-link" href="cut_orders.php">
              <span data-feather="scissors" class="align-text-bottom"></span>
              <?php echo te('Cut queue'); ?>
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('print_queue')): ?>
          <li class="nav-item">
            <a class="nav-link" href="print_orders.php">
              <span data-feather="printer" class="align-text-bottom"></span>
              <?php echo te('Printing queue'); ?>
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('heat_press_queue')): ?>
          <li class="nav-item">
            <a class="nav-link" href="heat_press_orders.php">
              <span data-feather="zap" class="align-text-bottom"></span>
              <?php echo te('Heat press queue'); ?>
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('heat_press_remarks')): ?>
          <li class="nav-item">
            <a class="nav-link d-flex align-items-center justify-content-between" href="heat_press_remarks.php">
              <span>
                <span data-feather="check-square" class="align-text-bottom"></span>
                <?php echo te('Heat press resolver'); ?>
              </span>
              <?php if ($heatPressRemarkCount > 0): ?>
                <span class="badge text-bg-warning"><?php echo (int) $heatPressRemarkCount; ?></span>
              <?php endif; ?>
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('sewing_queue')): ?>
          <li class="nav-item">
            <a class="nav-link" href="sewing_orders.php">
              <span data-feather="tool" class="align-text-bottom"></span>
              <?php echo te('Sewing queue'); ?>
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('sewing_report')): ?>
          <li class="nav-item">
            <a class="nav-link" href="sewing_report.php">
              <span data-feather="clipboard" class="align-text-bottom"></span>
              <?php echo te('Sewing report'); ?>
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('sublimation_remarks')): ?>
          <li class="nav-item">
            <a class="nav-link d-flex align-items-center justify-content-between" href="sublimation_remarks.php">
              <span>
                <span data-feather="check-square" class="align-text-bottom"></span>
                <?php echo te('Remark resolver'); ?>
              </span>
              <?php if ($sublimationRemarkCount > 0): ?>
                <span class="badge text-bg-warning"><?php echo (int) $sublimationRemarkCount; ?></span>
              <?php endif; ?>
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('printing_remarks')): ?>
          <li class="nav-item">
            <a class="nav-link d-flex align-items-center justify-content-between" href="printing_remarks.php">
              <span>
                <span data-feather="alert-circle" class="align-text-bottom"></span>
                <?php echo te('Printing remarks'); ?>
              </span>
              <?php if ($printingRemarkCount > 0): ?>
                <span class="badge text-bg-danger"><?php echo (int) $printingRemarkCount; ?></span>
              <?php endif; ?>
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('production_remarks')): ?>
          <li class="nav-item">
            <a class="nav-link d-flex align-items-center justify-content-between" href="production_remarks.php">
              <span>
                <span data-feather="alert-triangle" class="align-text-bottom"></span>
                <?php echo te('Production remarks'); ?>
              </span>
              <?php if ($productionRemarkCount > 0): ?>
                <span class="badge text-bg-danger"><?php echo (int) $productionRemarkCount; ?></span>
              <?php endif; ?>
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('order_updates')): ?>
          <li class="nav-item">
            <a class="nav-link d-flex align-items-center justify-content-between" href="order_updates.php">
              <span>
                <span data-feather="bell" class="align-text-bottom"></span>
                <?php echo te('Order updates'); ?>
              </span>
              <?php if ($orderUpdateCount > 0): ?>
                <span class="badge text-bg-info"><?php echo (int) $orderUpdateCount; ?></span>
              <?php endif; ?>
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('requests')): ?>
          <li class="nav-item">
            <a class="nav-link d-flex align-items-center justify-content-between" href="requests.php">
              <span>
                <span data-feather="message-square" class="align-text-bottom"></span>
                <?php echo te('Requests'); ?>
              </span>
              <?php if ($requestCount > 0): ?>
                <span class="badge text-bg-warning"><?php echo (int) $requestCount; ?></span>
              <?php endif; ?>
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('designs')): ?>
          <li class="nav-item">
            <a class="nav-link" href="gallery.php">
              <span data-feather="image" class="align-text-bottom"></span>
              <?php echo te('Design gallery'); ?>
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('upload_design')): ?>
          <li class="nav-item">
            <a class="nav-link" href="designs.php">
              <span data-feather="upload" class="align-text-bottom"></span>
              <?php echo te('Upload design'); ?>
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('reports')): ?>
          <li class="nav-item">
            <a class="nav-link" href="reports.php">
              <span data-feather="bar-chart-2" class="align-text-bottom"></span>
              <?php echo te('Ad hoc report'); ?>
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('financial_report')): ?>
          <li class="nav-item">
            <a class="nav-link" href="financial_report.php">
              <span data-feather="dollar-sign" class="align-text-bottom"></span>
              <?php echo te('Financial report'); ?>
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('log_report')): ?>
          <li class="nav-item">
            <a class="nav-link" href="log_report.php">
              <span data-feather="activity" class="align-text-bottom"></span>
              <?php echo te('Log report'); ?>
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('users')): ?>
          <li class="nav-item">
            <a class="nav-link" href="users.php">
              <span data-feather="users" class="align-text-bottom"></span>
              <?php echo te('User registration'); ?>
            </a>
          </li>
          <?php endif; ?>
        </ul>

        <div class="px-3 py-3 mt-4 sidebar-user">
          <?php echo te('Logged in as'); ?><br>
          <strong><?php echo htmlspecialchars($user['username']); ?></strong>
        </div>
      </div>
    </nav>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 mt-3">
