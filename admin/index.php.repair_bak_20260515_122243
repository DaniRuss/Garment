<?php
require_once __DIR__ . '/../includes/auth.php';

require_role([
    'admin',
    'owner',
    'front_desk',
    'graphics_design',
    'cut',
    'sublimation_printing',
    'heat_press',
    'sewing'
]);

$counts = [
    'active_orders' => 0,
    'waiting_cut' => 0,
    'cut_done' => 0,
    'shipped_orders' => 0,
    'designs' => 0,
    'users' => 0,
];

$queries = [
    'active_orders' => 'SELECT COUNT(*) AS total FROM orders WHERE status <> "shipped"',
    'waiting_cut' => 'SELECT COUNT(*) AS total FROM orders WHERE status IN ("new", "in_progress")',
    'cut_done' => 'SELECT COUNT(*) AS total FROM orders WHERE status IN ("cut", "done", "payed", "shipped")',
    'shipped_orders' => 'SELECT COUNT(*) AS total FROM orders WHERE status = "shipped"',
    'designs' => 'SELECT COUNT(*) AS total FROM designs',
    'users' => 'SELECT COUNT(*) AS total FROM users WHERE status = "active"',
];

foreach ($queries as $key => $sql) {
    $result = $conn->query($sql);

    if ($result) {
        $row = $result->fetch_assoc();
        $counts[$key] = (int) ($row['total'] ?? 0);
    }
}

$statusCounts = [];

if (can_view_order_status()) {
    $statusResult = $conn->query('
        SELECT status, COUNT(*) AS total
        FROM orders
        GROUP BY status
        ORDER BY FIELD(status, "new", "in_progress", "cut", "done", "payed", "shipped", "cancelled")
    ');

    if ($statusResult) {
        while ($row = $statusResult->fetch_assoc()) {
            $statusCounts[$row['status']] = (int) $row['total'];
        }
    }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="container">
  <div class="d-flex align-items-center gap-3 mb-4">
    <img class="system-logo" src="../assets/img/kenan-logo.jpg" alt="Kenan logo">
    <div>
      <h1 class="h3 fw-bold mb-1">Kenan Garment ERP</h1>
      <p class="text-muted mb-0">Order, design, and production workflow overview.</p>
    </div>
  </div>

  <div class="row">
    <?php if (can_access('cut_queue')): ?>
      <div class="col-xl-3 col-md-6">
        <div class="card bg-warning text-dark mb-4">
          <div class="card-body">Waiting for cut</div>
          <div class="card-footer d-flex align-items-center justify-content-between">
            <a class="small text-dark stretched-link" href="cut_orders.php">
              <h6><?php echo $counts['waiting_cut']; ?></h6>
            </a>
            <div class="small text-dark"><i class="bi bi-hourglass-split"></i></div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="card bg-success text-white mb-4">
          <div class="card-body">Cut completed</div>
          <div class="card-footer d-flex align-items-center justify-content-between">
            <a class="small text-white stretched-link" href="cut_orders.php">
              <h6><?php echo $counts['cut_done']; ?></h6>
            </a>
            <div class="small text-white"><i class="bi bi-check2-circle"></i></div>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if (can_access('orders')): ?>
      <div class="col-xl-3 col-md-6">
        <div class="card bg-dark text-white mb-4">
          <div class="card-body">Active orders</div>
          <div class="card-footer d-flex align-items-center justify-content-between">
            <a class="small text-white stretched-link" href="orders.php">
              <h6><?php echo $counts['active_orders']; ?></h6>
            </a>
            <div class="small text-white"><i class="bi bi-clipboard-data"></i></div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="card bg-dark text-white mb-4">
          <div class="card-body">Shipped orders</div>
          <div class="card-footer d-flex align-items-center justify-content-between">
            <a class="small text-white stretched-link" href="shippedorders.php">
              <h6><?php echo $counts['shipped_orders']; ?></h6>
            </a>
            <div class="small text-white"><i class="bi bi-truck"></i></div>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if (can_access('designs')): ?>
      <div class="col-xl-3 col-md-6">
        <div class="card bg-dark text-white mb-4">
          <div class="card-body">Designs</div>
          <div class="card-footer d-flex align-items-center justify-content-between">
            <a class="small text-white stretched-link" href="gallery.php">
              <h6><?php echo $counts['designs']; ?></h6>
            </a>
            <div class="small text-white"><i class="bi bi-images"></i></div>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if (can_access('new_order')): ?>
      <div class="col-xl-3 col-md-6">
        <div class="card bg-dark text-white mb-4">
          <div class="card-body">New customer order</div>
          <div class="card-footer d-flex align-items-center justify-content-between">
            <a class="small text-white stretched-link" href="neworders.php">
              <h6>Open form</h6>
            </a>
            <div class="small text-white"><i class="bi bi-person-plus"></i></div>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <h2>ERP overview</h2>
  <p class="text-muted">Use the left menu for the work your role is allowed to manage.</p>

  <?php if (!empty($statusCounts)): ?>
    <div class="card mt-4">
      <div class="card-body">
        <h4 class="fw-bold mb-3">Order Status Report</h4>

        <div class="table-responsive">
          <table class="table table-striped align-middle">
            <thead>
              <tr>
                <th>Status</th>
                <th>Total orders</th>
              </tr>
            </thead>

            <tbody>
              <?php foreach (['new', 'in_progress', 'cut', 'done', 'payed', 'shipped', 'cancelled'] as $status): ?>
                <tr>
                  <td><?php echo htmlspecialchars(str_replace('_', ' ', $status)); ?></td>
                  <td class="fw-bold"><?php echo (int) ($statusCounts[$status] ?? 0); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>