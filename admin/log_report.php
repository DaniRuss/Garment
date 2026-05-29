<?php
require_once __DIR__ . '/../includes/auth.php';

// Page-specific require_role(...) should remain below if the page already has it.
require_role(['admin', 'owner']);



include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
ensure_activity_logs_table();

$filters = [
    'from_date' => trim($_GET['from_date'] ?? ''),
    'to_date' => trim($_GET['to_date'] ?? ''),
    'user_id' => (int) ($_GET['user_id'] ?? 0),
    'action' => trim($_GET['action'] ?? ''),
    'search' => trim($_GET['search'] ?? ''),
];

function bind_log_report_params($stmt, $types, &$params)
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

$users = [];
$userResult = $conn->query('SELECT id, full_name, username, role FROM users ORDER BY full_name ASC');
if ($userResult) {
    while ($row = $userResult->fetch_assoc()) {
        $users[] = $row;
    }
}

$actions = [];
$actionResult = $conn->query('SELECT DISTINCT action FROM activity_logs ORDER BY action ASC');
if ($actionResult) {
    while ($row = $actionResult->fetch_assoc()) {
        $actions[] = $row['action'];
    }
}

$where = [];
$types = '';
$params = [];

if ($filters['from_date'] !== '') {
    $where[] = 'DATE(activity_logs.created_at) >= ?';
    $types .= 's';
    $params[] = $filters['from_date'];
}

if ($filters['to_date'] !== '') {
    $where[] = 'DATE(activity_logs.created_at) <= ?';
    $types .= 's';
    $params[] = $filters['to_date'];
}

if ($filters['user_id'] > 0) {
    $where[] = 'activity_logs.user_id = ?';
    $types .= 'i';
    $params[] = $filters['user_id'];
}

if ($filters['action'] !== '') {
    $where[] = 'activity_logs.action = ?';
    $types .= 's';
    $params[] = $filters['action'];
}

if ($filters['search'] !== '') {
    $where[] = '(activity_logs.details LIKE ? OR activity_logs.entity_type LIKE ? OR activity_logs.ip_address LIKE ? OR users.username LIKE ? OR users.full_name LIKE ?)';
    $types .= 'sssss';
    $searchTerm = '%' . $filters['search'] . '%';
    array_push($params, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm);
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$summary = ['total_logs' => 0, 'active_users' => 0];
$summaryStmt = $conn->prepare('
    SELECT COUNT(*) AS total_logs, COUNT(DISTINCT activity_logs.user_id) AS active_users
    FROM activity_logs
    LEFT JOIN users ON users.id = activity_logs.user_id
    ' . $whereSql
);
bind_log_report_params($summaryStmt, $types, $params);
$summaryStmt->execute();
$summary = $summaryStmt->get_result()->fetch_assoc() ?: $summary;

$logs = [];
$logStmt = $conn->prepare('
    SELECT
        activity_logs.*,
        users.full_name,
        users.username,
        users.role
    FROM activity_logs
    LEFT JOIN users ON users.id = activity_logs.user_id
    ' . $whereSql . '
    ORDER BY activity_logs.created_at DESC
    LIMIT 500
');
bind_log_report_params($logStmt, $types, $params);
$logStmt->execute();
$logResult = $logStmt->get_result();
while ($row = $logResult->fetch_assoc()) {
    $logs[] = $row;
}

if ($_GET) {
    log_activity('Viewed log report', 'Log report filters: ' . json_encode($filters), 'report', null);
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
  <div>
    <h2 class="fw-bold mb-1">System Log Report</h2>
    <p class="text-muted mb-0">Owner and admin can review important system activity.</p>
  </div>
  <button class="btn btn-outline-dark" type="button" onclick="window.print()">Print report</button>
</div>

<div class="card mb-4">
  <div class="card-body">
    <form method="get" class="row g-3">
      <div class="col-md-2">
        <label class="form-label">From</label>
        <input type="date" class="form-control" name="from_date" value="<?php echo htmlspecialchars($filters['from_date']); ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label">To</label>
        <input type="date" class="form-control" name="to_date" value="<?php echo htmlspecialchars($filters['to_date']); ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">User</label>
        <select class="form-select" name="user_id">
          <option value="0">All users</option>
          <?php foreach ($users as $user): ?>
            <option value="<?php echo (int) $user['id']; ?>" <?php echo $filters['user_id'] === (int) $user['id'] ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($user['full_name'] . ' (' . $user['username'] . ')'); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Action</label>
        <select class="form-select" name="action">
          <option value="">All actions</option>
          <?php foreach ($actions as $action): ?>
            <option value="<?php echo htmlspecialchars($action); ?>" <?php echo $filters['action'] === $action ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($action); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label">Search</label>
        <input type="search" class="form-control" name="search" value="<?php echo htmlspecialchars($filters['search']); ?>">
      </div>
      <div class="col-12 d-flex gap-2">
        <button class="btn btn-dark" type="submit">Generate</button>
        <a class="btn btn-outline-secondary" href="log_report.php">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="row mb-4">
  <div class="col-md-6"><div class="card"><div class="card-body"><div class="text-muted">Log entries</div><div class="h3 mb-0"><?php echo (int) $summary['total_logs']; ?></div></div></div></div>
  <div class="col-md-6"><div class="card"><div class="card-body"><div class="text-muted">Users in result</div><div class="h3 mb-0"><?php echo (int) $summary['active_users']; ?></div></div></div></div>
</div>

<div class="table-responsive">
  <table class="table table-hover table-striped align-middle">
    <thead>
      <tr>
        <th>Date</th>
        <th>User</th>
        <th>Action</th>
        <th>Entity</th>
        <th>Details</th>
        <th>IP</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($logs as $log): ?>
        <tr>
          <td><?php echo htmlspecialchars($log['created_at']); ?></td>
          <td>
            <?php echo htmlspecialchars($log['full_name'] ?? 'System'); ?>
            <?php if (!empty($log['username'])): ?>
              <span class="d-block small text-muted"><?php echo htmlspecialchars($log['username'] . ' - ' . str_replace('_', ' ', $log['role'])); ?></span>
            <?php endif; ?>
          </td>
          <td><?php echo htmlspecialchars($log['action']); ?></td>
          <td>
            <?php echo htmlspecialchars($log['entity_type'] ?? '-'); ?>
            <?php if (!empty($log['entity_id'])): ?>
              <span class="d-block small text-muted">#<?php echo (int) $log['entity_id']; ?></span>
            <?php endif; ?>
          </td>
          <td><?php echo htmlspecialchars($log['details'] ?? ''); ?></td>
          <td><?php echo htmlspecialchars($log['ip_address'] ?? ''); ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$logs): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">No system log entries match this report.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
