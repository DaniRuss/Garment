<?php
require_once __DIR__ . '/../includes/auth.php';

// Page-specific require_role(...) should remain below if the page already has it.
require_role(['admin', 'owner']);



include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
$statuses = ['new', 'in_progress', 'cut', 'done', 'payed', 'shipped', 'cancelled'];
$workflowStatusFilters = [
    'print_status' => [
        'label' => 'Printing',
        'column' => 'print_status',
        'statuses' => ['pending', 'printed', 'remark', 'noted'],
    ],
    'heat_press_status' => [
        'label' => 'Heat press',
        'column' => 'heat_press_status',
        'statuses' => ['pending', 'done', 'remark', 'noted'],
    ],
    'sewing_status' => [
        'label' => 'Sewing',
        'column' => 'sewing_status',
        'statuses' => ['pending', 'done', 'remark', 'noted'],
    ],
];
if (!remarks_enabled()) {
    foreach ($workflowStatusFilters as &$workflowStatusFilter) {
        $workflowStatusFilter['statuses'] = array_values(array_diff($workflowStatusFilter['statuses'], ['remark', 'noted']));
    }
    unset($workflowStatusFilter);
}
$filters = [
    'period' => trim($_GET['period'] ?? ''),
    'from_date' => trim($_GET['from_date'] ?? ''),
    'to_date' => trim($_GET['to_date'] ?? ''),
    'status' => trim($_GET['status'] ?? ''),
    'order_type' => trim($_GET['order_type'] ?? ''),
    'customer_type' => trim($_GET['customer_type'] ?? ''),
    'design_code' => trim($_GET['design_code'] ?? ''),
    'search' => trim($_GET['search'] ?? ''),
];
$periods = [
    'today' => 'Today',
    'this_week' => 'This week',
    'this_month' => 'This month',
    'this_year' => 'This year',
];

if (isset($periods[$filters['period']])) {
    $today = new DateTimeImmutable('today');
    if ($filters['period'] === 'today') {
        $filters['from_date'] = $today->format('Y-m-d');
        $filters['to_date'] = $today->format('Y-m-d');
    } elseif ($filters['period'] === 'this_week') {
        $filters['from_date'] = $today->modify('monday this week')->format('Y-m-d');
        $filters['to_date'] = $today->modify('sunday this week')->format('Y-m-d');
    } elseif ($filters['period'] === 'this_month') {
        $filters['from_date'] = $today->modify('first day of this month')->format('Y-m-d');
        $filters['to_date'] = $today->modify('last day of this month')->format('Y-m-d');
    } elseif ($filters['period'] === 'this_year') {
        $filters['from_date'] = $today->format('Y-01-01');
        $filters['to_date'] = $today->format('Y-12-31');
    }
}

function bind_report_params($stmt, $types, &$params)
{
    if ($types === '') {
        return;
    }

    $refs = [];
    foreach ($params as $key => &$value) {
        $refs[$key] = &$value;
    }
    $stmt->bind_param($types, ...$refs);
}

$where = [];
$types = '';
$params = [];

if ($filters['from_date'] !== '') {
    $where[] = 'DATE(orders.created_at) >= ?';
    $types .= 's';
    $params[] = $filters['from_date'];
}

if ($filters['to_date'] !== '') {
    $where[] = 'DATE(orders.created_at) <= ?';
    $types .= 's';
    $params[] = $filters['to_date'];
}

if (in_array($filters['status'], $statuses, true)) {
    $where[] = 'orders.status = ?';
    $types .= 's';
    $params[] = $filters['status'];
} elseif (strpos($filters['status'], ':') !== false) {
    [$workflowKey, $workflowStatus] = explode(':', $filters['status'], 2);
    if (isset($workflowStatusFilters[$workflowKey]) && in_array($workflowStatus, $workflowStatusFilters[$workflowKey]['statuses'], true)) {
        $where[] = 'EXISTS (SELECT 1 FROM order_items AS status_items WHERE status_items.order_id = orders.id AND status_items.' . $workflowStatusFilters[$workflowKey]['column'] . ' = ?)';
        $types .= 's';
        $params[] = $workflowStatus;
    }
}

if ($filters['order_type'] !== '') {
    $where[] = 'orders.ordertype = ?';
    $types .= 's';
    $params[] = $filters['order_type'];
}

if ($filters['customer_type'] !== '') {
    $where[] = 'orders.customertype LIKE ?';
    $types .= 's';
    $params[] = '%' . $filters['customer_type'] . '%';
}

if ($filters['design_code'] !== '') {
    $where[] = 'designs.code_number LIKE ?';
    $types .= 's';
    $params[] = '%' . $filters['design_code'] . '%';
}

if ($filters['search'] !== '') {
    $where[] = '(orders.team LIKE ? OR orders.personname LIKE ? OR orders.phone LIKE ? OR orders.ordertype LIKE ?)';
    $types .= 'ssss';
    $searchTerm = '%' . $filters['search'] . '%';
    array_push($params, $searchTerm, $searchTerm, $searchTerm, $searchTerm);
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$baseSql = '
    FROM orders
    LEFT JOIN designs ON designs.id = orders.design_id
    LEFT JOIN users ON users.id = orders.registered_by
    ' . $whereSql . '
';

$orderTypes = [];
$orderTypeResult = $conn->query('SELECT DISTINCT ordertype FROM orders WHERE ordertype IS NOT NULL AND ordertype <> "" ORDER BY ordertype ASC');
if ($orderTypeResult) {
    while ($row = $orderTypeResult->fetch_assoc()) {
        $orderTypes[] = $row['ordertype'];
    }
}

$summary = [
    'total_orders' => 0,
    'total_quantity' => 0,
    'total_prepayment' => 0,
    'total_outstanding' => 0,
];

$workflowSummary = [
    'total_items' => 0,
    'print_pending_items' => 0,
    'printed_items' => 0,
    'print_remark_items' => 0,
    'print_noted_items' => 0,
    'heat_pending_items' => 0,
    'heat_done_items' => 0,
    'heat_remark_items' => 0,
    'heat_noted_items' => 0,
    'sewing_pending_items' => 0,
    'sewing_done_items' => 0,
    'sewing_remark_items' => 0,
    'sewing_noted_items' => 0,
];

$orderTypeSummary = [];

$summaryStmt = $conn->prepare('
    SELECT
        COUNT(*) AS total_orders,
        COALESCE(SUM(orders.quantity), 0) AS total_quantity,
        COALESCE(SUM(orders.prepayment), 0) AS total_prepayment,
        COALESCE(SUM(orders.outstanding), 0) AS total_outstanding
    ' . $baseSql);
bind_report_params($summaryStmt, $types, $params);
$summaryStmt->execute();
$summary = $summaryStmt->get_result()->fetch_assoc() ?: $summary;

$statusCounts = [];
$statusStmt = $conn->prepare('
    SELECT orders.status, COUNT(*) AS total
    ' . $baseSql . '
    GROUP BY orders.status
    ORDER BY FIELD(orders.status, "new", "in_progress", "cut", "done", "payed", "shipped", "cancelled")
');
bind_report_params($statusStmt, $types, $params);
$statusStmt->execute();
$statusResult = $statusStmt->get_result();
while ($row = $statusResult->fetch_assoc()) {
    $statusCounts[$row['status']] = (int) $row['total'];
}

$orderTypeStmt = $conn->prepare('
    SELECT
        orders.ordertype,
        COUNT(*) AS total_orders,
        COALESCE(SUM(orders.quantity), 0) AS total_quantity,
        COALESCE(SUM(orders.prepayment), 0) AS total_prepayment,
        COALESCE(SUM(orders.outstanding), 0) AS total_outstanding
    ' . $baseSql . '
    GROUP BY orders.ordertype
    ORDER BY total_quantity DESC, orders.ordertype ASC
');
bind_report_params($orderTypeStmt, $types, $params);
$orderTypeStmt->execute();
$orderTypeResult = $orderTypeStmt->get_result();
while ($row = $orderTypeResult->fetch_assoc()) {
    $orderTypeSummary[] = $row;
}

$workflowStmt = $conn->prepare('
    SELECT
        COUNT(order_items.id) AS total_items,
        COALESCE(SUM(CASE WHEN order_items.print_status = "pending" THEN 1 ELSE 0 END), 0) AS print_pending_items,
        COALESCE(SUM(CASE WHEN order_items.print_status = "printed" THEN 1 ELSE 0 END), 0) AS printed_items,
        COALESCE(SUM(CASE WHEN order_items.print_status = "remark" THEN 1 ELSE 0 END), 0) AS print_remark_items,
        COALESCE(SUM(CASE WHEN order_items.print_status = "noted" THEN 1 ELSE 0 END), 0) AS print_noted_items,
        COALESCE(SUM(CASE WHEN order_items.heat_press_status = "pending" THEN 1 ELSE 0 END), 0) AS heat_pending_items,
        COALESCE(SUM(CASE WHEN order_items.heat_press_status = "done" THEN 1 ELSE 0 END), 0) AS heat_done_items,
        COALESCE(SUM(CASE WHEN order_items.heat_press_status = "remark" THEN 1 ELSE 0 END), 0) AS heat_remark_items,
        COALESCE(SUM(CASE WHEN order_items.heat_press_status = "noted" THEN 1 ELSE 0 END), 0) AS heat_noted_items,
        COALESCE(SUM(CASE WHEN order_items.sewing_status = "pending" THEN 1 ELSE 0 END), 0) AS sewing_pending_items,
        COALESCE(SUM(CASE WHEN order_items.sewing_status = "done" THEN 1 ELSE 0 END), 0) AS sewing_done_items,
        COALESCE(SUM(CASE WHEN order_items.sewing_status = "remark" THEN 1 ELSE 0 END), 0) AS sewing_remark_items,
        COALESCE(SUM(CASE WHEN order_items.sewing_status = "noted" THEN 1 ELSE 0 END), 0) AS sewing_noted_items
    FROM orders
    LEFT JOIN designs ON designs.id = orders.design_id
    LEFT JOIN users ON users.id = orders.registered_by
    LEFT JOIN order_items ON order_items.order_id = orders.id
    ' . $whereSql
);
bind_report_params($workflowStmt, $types, $params);
$workflowStmt->execute();
$workflowSummary = $workflowStmt->get_result()->fetch_assoc() ?: $workflowSummary;

$orders = [];
$orderStmt = $conn->prepare('
    SELECT
        orders.*,
        designs.code_number AS design_code,
        users.full_name AS registered_by_name,
        (SELECT COUNT(*) FROM order_items WHERE order_items.order_id = orders.id) AS print_total_items,
        (SELECT COUNT(*) FROM order_items WHERE order_items.order_id = orders.id AND order_items.print_status = "printed") AS print_printed_items,
        (SELECT COUNT(*) FROM order_items WHERE order_items.order_id = orders.id AND order_items.print_status = "remark") AS print_remark_items,
        (SELECT COUNT(*) FROM order_items WHERE order_items.order_id = orders.id AND order_items.print_status = "noted") AS print_noted_items,
        (SELECT COUNT(*) FROM order_items WHERE order_items.order_id = orders.id AND order_items.heat_press_status = "done") AS heat_done_items,
        (SELECT COUNT(*) FROM order_items WHERE order_items.order_id = orders.id AND order_items.heat_press_status = "remark") AS heat_remark_items,
        (SELECT COUNT(*) FROM order_items WHERE order_items.order_id = orders.id AND order_items.sewing_status = "done") AS sewing_done_items,
        (SELECT COUNT(*) FROM order_items WHERE order_items.order_id = orders.id AND order_items.sewing_status = "remark") AS sewing_remark_items
    ' . $baseSql . '
    ORDER BY orders.created_at DESC
    LIMIT 500
');
bind_report_params($orderStmt, $types, $params);
$orderStmt->execute();
$orderResult = $orderStmt->get_result();
while ($row = $orderResult->fetch_assoc()) {
    $orders[] = $row;
}

if ($_GET) {
    log_activity('Generated ad hoc report', 'Order report filters: ' . json_encode($filters), 'report', null);
}

function report_order_row_style($status)
{
    if ($status === 'done') {
        return '--bs-table-bg: #9fc5e8; --bs-table-striped-bg: #9fc5e8;';
    }

    if ($status === 'payed') {
        return '--bs-table-bg: #baf8ba; --bs-table-striped-bg: #baf8ba;';
    }

    return '';
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
  <div>
    <h2 class="fw-bold mb-1">Ad Hoc System Report</h2>
    <p class="text-muted mb-0">Owner and admin can filter, review, and print order performance.</p>
  </div>
  <button class="btn btn-outline-dark" type="button" onclick="window.print()">Print report</button>
</div>

<div class="card mb-4">
  <div class="card-body">
    <form method="get" class="row g-3">
      <div class="col-md-2">
        <label class="form-label">Period</label>
        <select class="form-select" name="period">
          <option value="">Custom / All</option>
          <?php foreach ($periods as $periodValue => $periodLabel): ?>
            <option value="<?php echo htmlspecialchars($periodValue); ?>" <?php echo $filters['period'] === $periodValue ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($periodLabel); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label">From</label>
        <input type="date" class="form-control" name="from_date" value="<?php echo htmlspecialchars($filters['from_date']); ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label">To</label>
        <input type="date" class="form-control" name="to_date" value="<?php echo htmlspecialchars($filters['to_date']); ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label">Status</label>
        <select class="form-select" name="status">
          <option value="">All</option>
          <optgroup label="Order status">
          <?php foreach ($statuses as $status): ?>
            <option value="<?php echo htmlspecialchars($status); ?>" <?php echo $filters['status'] === $status ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars(str_replace('_', ' ', $status)); ?>
            </option>
          <?php endforeach; ?>
          </optgroup>
          <?php foreach ($workflowStatusFilters as $workflowKey => $workflowFilter): ?>
            <optgroup label="<?php echo htmlspecialchars($workflowFilter['label']); ?>">
              <?php foreach ($workflowFilter['statuses'] as $status): ?>
                <?php $filterValue = $workflowKey . ':' . $status; ?>
                <option value="<?php echo htmlspecialchars($filterValue); ?>" <?php echo $filters['status'] === $filterValue ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($workflowFilter['label'] . ' - ' . str_replace('_', ' ', $status)); ?>
                </option>
              <?php endforeach; ?>
            </optgroup>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label">Customer type</label>
        <input type="text" class="form-control" name="customer_type" value="<?php echo htmlspecialchars($filters['customer_type']); ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label">Order type</label>
        <select class="form-select" name="order_type">
          <option value="">All</option>
          <?php foreach ($orderTypes as $orderType): ?>
            <option value="<?php echo htmlspecialchars($orderType); ?>" <?php echo $filters['order_type'] === $orderType ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($orderType); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label">Design code</label>
        <input type="text" class="form-control" name="design_code" value="<?php echo htmlspecialchars($filters['design_code']); ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label">Search</label>
        <input type="search" class="form-control" name="search" value="<?php echo htmlspecialchars($filters['search']); ?>">
      </div>
      <div class="col-12 d-flex gap-2">
        <button class="btn btn-dark" type="submit">Generate</button>
        <a class="btn btn-outline-secondary" href="reports.php">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="row mb-4">
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">Orders</div><div class="h3 mb-0"><?php echo (int) $summary['total_orders']; ?></div></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">Quantity</div><div class="h3 mb-0"><?php echo (int) $summary['total_quantity']; ?></div></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">Prepayment</div><div class="h3 mb-0"><?php echo number_format((float) $summary['total_prepayment'], 2); ?></div></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">Outstanding</div><div class="h3 mb-0"><?php echo number_format((float) $summary['total_outstanding'], 2); ?></div></div></div></div>
</div>

<div class="card mb-4">
  <div class="card-body">
    <h4 class="fw-bold mb-3">Order Type Summary</h4>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>Order type</th><th>Total orders</th><th>Total quantity</th><th>Prepayment</th><th>Outstanding</th></tr></thead>
        <tbody>
          <?php foreach ($orderTypeSummary as $row): ?>
            <tr>
              <td><?php echo htmlspecialchars($row['ordertype'] ?: 'Not specified'); ?></td>
              <td><?php echo (int) $row['total_orders']; ?></td>
              <td class="fw-bold"><?php echo (int) $row['total_quantity']; ?></td>
              <td><?php echo number_format((float) $row['total_prepayment'], 2); ?></td>
              <td><?php echo number_format((float) $row['total_outstanding'], 2); ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$orderTypeSummary): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">No order type totals match this report.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card mb-4">
  <div class="card-body">
    <h4 class="fw-bold mb-3">Production Status Summary</h4>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead>
          <tr>
            <th>Workflow</th><th>Total rows</th><th>Pending</th><th>Printed / Done</th>
            <?php if (remarks_enabled()): ?><th>Remark</th><th>Noted</th><?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>Printing</td>
            <td class="fw-bold"><?php echo (int) $workflowSummary['total_items']; ?></td>
            <td><?php echo (int) $workflowSummary['print_pending_items']; ?></td>
            <td><?php echo (int) $workflowSummary['printed_items']; ?></td>
            <?php if (remarks_enabled()): ?>
              <td class="text-danger fw-bold"><?php echo (int) $workflowSummary['print_remark_items']; ?></td>
              <td><?php echo (int) $workflowSummary['print_noted_items']; ?></td>
            <?php endif; ?>
          </tr>
          <tr>
            <td>Heat press</td>
            <td class="fw-bold"><?php echo (int) $workflowSummary['total_items']; ?></td>
            <td><?php echo (int) $workflowSummary['heat_pending_items']; ?></td>
            <td><?php echo (int) $workflowSummary['heat_done_items']; ?></td>
            <?php if (remarks_enabled()): ?>
              <td class="text-danger fw-bold"><?php echo (int) $workflowSummary['heat_remark_items']; ?></td>
              <td><?php echo (int) $workflowSummary['heat_noted_items']; ?></td>
            <?php endif; ?>
          </tr>
          <tr>
            <td>Sewing</td>
            <td class="fw-bold"><?php echo (int) $workflowSummary['total_items']; ?></td>
            <td><?php echo (int) $workflowSummary['sewing_pending_items']; ?></td>
            <td><?php echo (int) $workflowSummary['sewing_done_items']; ?></td>
            <?php if (remarks_enabled()): ?>
              <td class="text-danger fw-bold"><?php echo (int) $workflowSummary['sewing_remark_items']; ?></td>
              <td><?php echo (int) $workflowSummary['sewing_noted_items']; ?></td>
            <?php endif; ?>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card mb-4">
  <div class="card-body">
    <h4 class="fw-bold mb-3">Status Summary</h4>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>Status</th><th>Total orders</th></tr></thead>
        <tbody>
          <?php foreach ($statuses as $status): ?>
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

<div class="table-responsive">
  <table class="table table-hover table-striped align-middle">
    <thead>
      <tr>
        <th>#</th><th>Team</th><th>Customer</th><th>Type</th><th>Phone</th><th>Order</th><th>Qty</th><th>Prepayment</th><th>Outstanding</th><th>Delivery</th><th>Design</th><th>Status</th><th>Registered by</th><th>Created</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($orders as $order): ?>
        <?php $rowStyle = report_order_row_style($order['status'] ?? ''); ?>
        <tr style="<?php echo htmlspecialchars($rowStyle); ?>">
          <td><?php echo (int) $order['id']; ?></td>
          <td><?php echo htmlspecialchars($order['team']); ?></td>
          <td><?php echo htmlspecialchars($order['personname']); ?></td>
          <td><?php echo htmlspecialchars($order['customertype']); ?></td>
          <td><?php echo htmlspecialchars($order['phone']); ?></td>
          <td><?php echo htmlspecialchars($order['ordertype']); ?></td>
          <td><?php echo (int) $order['quantity']; ?></td>
          <td><?php echo htmlspecialchars($order['prepayment']); ?></td>
          <td><?php echo htmlspecialchars($order['outstanding']); ?></td>
          <td><?php echo htmlspecialchars($order['deliverydate']); ?></td>
          <td><?php echo htmlspecialchars($order['design_code'] ?? '-'); ?></td>
          <td><?php echo htmlspecialchars(combined_order_status_label($order['status'], $order['print_total_items'] ?? 0, $order['print_printed_items'] ?? 0, $order['print_remark_items'] ?? 0, $order['print_noted_items'] ?? 0, $order['heat_done_items'] ?? 0, $order['heat_remark_items'] ?? 0, $order['sewing_done_items'] ?? 0, $order['sewing_remark_items'] ?? 0)); ?></td>
          <td><?php echo htmlspecialchars($order['registered_by_name'] ?? '-'); ?></td>
          <td><?php echo htmlspecialchars($order['created_at']); ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$orders): ?>
        <tr><td colspan="14" class="text-center text-muted py-4">No orders match this report.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
