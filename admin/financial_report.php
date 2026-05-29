<?php
require_once __DIR__ . '/../includes/auth.php';

// Page-specific require_role(...) should remain below if the page already has it.
require_role(['admin', 'owner']);



include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
$statuses = ['new', 'in_progress', 'cut', 'done', 'payed', 'shipped', 'cancelled'];
$paymentStates = [
    'paid' => 'Fully paid',
    'outstanding' => 'Has outstanding',
    'no_payment' => 'No prepayment',
];
$filters = [
    'period' => trim($_GET['period'] ?? ''),
    'from_date' => trim($_GET['from_date'] ?? ''),
    'to_date' => trim($_GET['to_date'] ?? ''),
    'status' => trim($_GET['status'] ?? ''),
    'order_type' => trim($_GET['order_type'] ?? ''),
    'customer_type' => trim($_GET['customer_type'] ?? ''),
    'payment_state' => trim($_GET['payment_state'] ?? ''),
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

function bind_financial_params($stmt, $types, &$params)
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

if ($filters['payment_state'] === 'paid') {
    $where[] = 'orders.outstanding <= 0 AND orders.prepayment > 0';
} elseif ($filters['payment_state'] === 'outstanding') {
    $where[] = 'orders.outstanding > 0';
} elseif ($filters['payment_state'] === 'no_payment') {
    $where[] = 'orders.prepayment <= 0';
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
    'total_value' => 0,
    'total_collected' => 0,
    'total_outstanding' => 0,
    'paid_orders' => 0,
    'outstanding_orders' => 0,
    'cancelled_orders' => 0,
];

$summaryStmt = $conn->prepare('
    SELECT
        COUNT(*) AS total_orders,
        COALESCE(SUM(orders.quantity), 0) AS total_quantity,
        COALESCE(SUM(orders.prepayment + orders.outstanding), 0) AS total_value,
        COALESCE(SUM(orders.prepayment), 0) AS total_collected,
        COALESCE(SUM(orders.outstanding), 0) AS total_outstanding,
        COALESCE(SUM(CASE WHEN orders.outstanding <= 0 AND orders.prepayment > 0 THEN 1 ELSE 0 END), 0) AS paid_orders,
        COALESCE(SUM(CASE WHEN orders.outstanding > 0 THEN 1 ELSE 0 END), 0) AS outstanding_orders,
        COALESCE(SUM(CASE WHEN orders.status = "cancelled" THEN 1 ELSE 0 END), 0) AS cancelled_orders
    ' . $baseSql);
bind_financial_params($summaryStmt, $types, $params);
$summaryStmt->execute();
$summary = $summaryStmt->get_result()->fetch_assoc() ?: $summary;

$byOrderType = [];
$orderTypeStmt = $conn->prepare('
    SELECT
        orders.ordertype,
        COUNT(*) AS total_orders,
        COALESCE(SUM(orders.quantity), 0) AS total_quantity,
        COALESCE(SUM(orders.prepayment + orders.outstanding), 0) AS total_value,
        COALESCE(SUM(orders.prepayment), 0) AS collected,
        COALESCE(SUM(orders.outstanding), 0) AS outstanding
    ' . $baseSql . '
    GROUP BY orders.ordertype
    ORDER BY total_value DESC, orders.ordertype ASC
');
bind_financial_params($orderTypeStmt, $types, $params);
$orderTypeStmt->execute();
$orderTypeResult = $orderTypeStmt->get_result();
while ($row = $orderTypeResult->fetch_assoc()) {
    $byOrderType[] = $row;
}

$byStatus = [];
$statusStmt = $conn->prepare('
    SELECT
        orders.status,
        COUNT(*) AS total_orders,
        COALESCE(SUM(orders.prepayment + orders.outstanding), 0) AS total_value,
        COALESCE(SUM(orders.prepayment), 0) AS collected,
        COALESCE(SUM(orders.outstanding), 0) AS outstanding
    ' . $baseSql . '
    GROUP BY orders.status
    ORDER BY FIELD(orders.status, "new", "in_progress", "cut", "done", "payed", "shipped", "cancelled")
');
bind_financial_params($statusStmt, $types, $params);
$statusStmt->execute();
$statusResult = $statusStmt->get_result();
while ($row = $statusResult->fetch_assoc()) {
    $byStatus[] = $row;
}

$byMonth = [];
$monthStmt = $conn->prepare('
    SELECT
        DATE_FORMAT(orders.created_at, "%Y-%m") AS report_month,
        COUNT(*) AS total_orders,
        COALESCE(SUM(orders.prepayment + orders.outstanding), 0) AS total_value,
        COALESCE(SUM(orders.prepayment), 0) AS collected,
        COALESCE(SUM(orders.outstanding), 0) AS outstanding
    ' . $baseSql . '
    GROUP BY report_month
    ORDER BY report_month DESC
    LIMIT 24
');
bind_financial_params($monthStmt, $types, $params);
$monthStmt->execute();
$monthResult = $monthStmt->get_result();
while ($row = $monthResult->fetch_assoc()) {
    $byMonth[] = $row;
}

$orders = [];
$orderStmt = $conn->prepare('
    SELECT
        orders.*,
        users.full_name AS registered_by_name,
        (orders.prepayment + orders.outstanding) AS total_value
    ' . $baseSql . '
    ORDER BY orders.created_at DESC
    LIMIT 500
');
bind_financial_params($orderStmt, $types, $params);
$orderStmt->execute();
$orderResult = $orderStmt->get_result();
while ($row = $orderResult->fetch_assoc()) {
    $orders[] = $row;
}

if ($_GET) {
    log_activity('Generated financial report', 'Financial report filters: ' . json_encode($filters), 'report', null);
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
  <div>
    <h2 class="fw-bold mb-1">Financial Report</h2>
    <p class="text-muted mb-0">Review collected payments, outstanding balances, and order value by type, status, and month.</p>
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
          <?php foreach ($statuses as $status): ?>
            <option value="<?php echo htmlspecialchars($status); ?>" <?php echo $filters['status'] === $status ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars(str_replace('_', ' ', $status)); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label">Payment</label>
        <select class="form-select" name="payment_state">
          <option value="">All</option>
          <?php foreach ($paymentStates as $state => $label): ?>
            <option value="<?php echo htmlspecialchars($state); ?>" <?php echo $filters['payment_state'] === $state ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($label); ?>
            </option>
          <?php endforeach; ?>
        </select>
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
        <label class="form-label">Customer type</label>
        <input type="text" class="form-control" name="customer_type" value="<?php echo htmlspecialchars($filters['customer_type']); ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Search</label>
        <input type="search" class="form-control" name="search" value="<?php echo htmlspecialchars($filters['search']); ?>" placeholder="Team, customer, phone, order type">
      </div>
      <div class="col-12 d-flex gap-2">
        <button class="btn btn-dark" type="submit">Generate</button>
        <a class="btn btn-outline-secondary" href="financial_report.php">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="row mb-4 g-3">
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">Order value</div><div class="h3 mb-0"><?php echo number_format((float) $summary['total_value'], 2); ?></div></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">Collected</div><div class="h3 mb-0"><?php echo number_format((float) $summary['total_collected'], 2); ?></div></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">Outstanding</div><div class="h3 mb-0"><?php echo number_format((float) $summary['total_outstanding'], 2); ?></div></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="text-muted">Orders / Qty</div><div class="h3 mb-0"><?php echo (int) $summary['total_orders']; ?> / <?php echo (int) $summary['total_quantity']; ?></div></div></div></div>
</div>

<div class="row mb-4 g-3">
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted">Fully paid orders</div><div class="h4 mb-0"><?php echo (int) $summary['paid_orders']; ?></div></div></div></div>
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted">Orders with balance</div><div class="h4 mb-0"><?php echo (int) $summary['outstanding_orders']; ?></div></div></div></div>
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted">Cancelled orders</div><div class="h4 mb-0"><?php echo (int) $summary['cancelled_orders']; ?></div></div></div></div>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-body">
        <h4 class="fw-bold mb-3">By Order Type</h4>
        <div class="table-responsive">
          <table class="table table-striped align-middle">
            <thead><tr><th>Type</th><th>Orders</th><th>Qty</th><th>Value</th><th>Collected</th><th>Outstanding</th></tr></thead>
            <tbody>
              <?php foreach ($byOrderType as $row): ?>
                <tr>
                  <td><?php echo htmlspecialchars($row['ordertype'] ?: 'Not specified'); ?></td>
                  <td><?php echo (int) $row['total_orders']; ?></td>
                  <td><?php echo (int) $row['total_quantity']; ?></td>
                  <td><?php echo number_format((float) $row['total_value'], 2); ?></td>
                  <td><?php echo number_format((float) $row['collected'], 2); ?></td>
                  <td><?php echo number_format((float) $row['outstanding'], 2); ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$byOrderType): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No order type financial totals.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-body">
        <h4 class="fw-bold mb-3">By Status</h4>
        <div class="table-responsive">
          <table class="table table-striped align-middle">
            <thead><tr><th>Status</th><th>Orders</th><th>Value</th><th>Collected</th><th>Outstanding</th></tr></thead>
            <tbody>
              <?php foreach ($byStatus as $row): ?>
                <tr>
                  <td><?php echo htmlspecialchars(str_replace('_', ' ', $row['status'])); ?></td>
                  <td><?php echo (int) $row['total_orders']; ?></td>
                  <td><?php echo number_format((float) $row['total_value'], 2); ?></td>
                  <td><?php echo number_format((float) $row['collected'], 2); ?></td>
                  <td><?php echo number_format((float) $row['outstanding'], 2); ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$byStatus): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No status financial totals.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="card mb-4">
  <div class="card-body">
    <h4 class="fw-bold mb-3">Monthly Financial Trend</h4>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>Month</th><th>Orders</th><th>Value</th><th>Collected</th><th>Outstanding</th></tr></thead>
        <tbody>
          <?php foreach ($byMonth as $row): ?>
            <tr>
              <td><?php echo htmlspecialchars($row['report_month']); ?></td>
              <td><?php echo (int) $row['total_orders']; ?></td>
              <td><?php echo number_format((float) $row['total_value'], 2); ?></td>
              <td><?php echo number_format((float) $row['collected'], 2); ?></td>
              <td><?php echo number_format((float) $row['outstanding'], 2); ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$byMonth): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">No monthly financial totals.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card mb-4">
  <div class="card-body">
    <h4 class="fw-bold mb-3">Order Ledger</h4>
    <div class="table-responsive">
      <table class="table table-hover table-striped align-middle">
        <thead><tr><th>#</th><th>Team</th><th>Customer</th><th>Type</th><th>Qty</th><th>Value</th><th>Collected</th><th>Outstanding</th><th>Status</th><th>Registered by</th><th>Created</th></tr></thead>
        <tbody>
          <?php foreach ($orders as $order): ?>
            <tr>
              <td><?php echo (int) $order['id']; ?></td>
              <td><?php echo htmlspecialchars($order['team']); ?></td>
              <td><?php echo htmlspecialchars($order['personname']); ?></td>
              <td><?php echo htmlspecialchars($order['ordertype']); ?></td>
              <td><?php echo (int) $order['quantity']; ?></td>
              <td><?php echo number_format((float) $order['total_value'], 2); ?></td>
              <td><?php echo number_format((float) $order['prepayment'], 2); ?></td>
              <td class="<?php echo (float) $order['outstanding'] > 0 ? 'fw-bold text-danger' : ''; ?>"><?php echo number_format((float) $order['outstanding'], 2); ?></td>
              <td><?php echo htmlspecialchars(str_replace('_', ' ', $order['status'])); ?></td>
              <td><?php echo htmlspecialchars($order['registered_by_name'] ?? '-'); ?></td>
              <td><?php echo htmlspecialchars($order['created_at']); ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$orders): ?>
            <tr><td colspan="11" class="text-center text-muted py-4">No financial records match this report.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
