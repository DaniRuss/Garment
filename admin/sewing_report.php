<?php
require_once __DIR__ . '/../includes/auth.php';

// Page-specific require_role(...) should remain below if the page already has it.
require_role(['admin', 'owner', 'sewing']);



include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
$period = $_GET['period'] ?? 'day';
if (!in_array($period, ['day', 'week', 'month'], true)) {
    $period = 'day';
}

$periodSql = [
    'day' => 'DATE(COALESCE(sewing_done_at, sewing_remark_at, created_at))',
    'week' => 'YEARWEEK(COALESCE(sewing_done_at, sewing_remark_at, created_at), 1)',
    'month' => 'DATE_FORMAT(COALESCE(sewing_done_at, sewing_remark_at, created_at), "%Y-%m")',
][$period];

$rows = [];
$result = $conn->query('
    SELECT
        ' . $periodSql . ' AS period_label,
        SUM(CASE WHEN sewing_status = "done" THEN 1 ELSE 0 END) AS done_total,
        SUM(CASE WHEN sewing_status IN ("remark", "noted") THEN 1 ELSE 0 END) AS sent_back_total
    FROM order_items
    WHERE sewing_status IN ("done", "remark", "noted")
    GROUP BY period_label
    ORDER BY period_label DESC
    LIMIT 120
');
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
}
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
  <div>
    <h2 class="fw-bold mb-1">Sewing Report</h2>
    <p class="text-muted mb-0">Monitor sewn rows and rows sent back by sewing.</p>
  </div>
  <form method="get" class="d-flex gap-2">
    <select class="form-select" name="period">
      <option value="day" <?php echo $period === 'day' ? 'selected' : ''; ?>>Daily</option>
      <option value="week" <?php echo $period === 'week' ? 'selected' : ''; ?>>Weekly</option>
      <option value="month" <?php echo $period === 'month' ? 'selected' : ''; ?>>Monthly</option>
    </select>
    <button class="btn btn-dark" type="submit">View</button>
  </form>
</div>
<div class="table-responsive">
  <table class="table table-hover table-striped align-middle">
    <thead><tr><th>Period</th><th>Sewn</th><th>Sent back</th><th>Total handled</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td><?php echo htmlspecialchars($row['period_label']); ?></td>
          <td class="fw-bold"><?php echo (int) $row['done_total']; ?></td>
          <td class="fw-bold text-danger"><?php echo (int) $row['sent_back_total']; ?></td>
          <td><?php echo (int) $row['done_total'] + (int) $row['sent_back_total']; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="4" class="text-center text-muted py-4">No sewing report data yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
