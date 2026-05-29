<?php
require_once __DIR__ . '/../includes/auth.php';

// Page-specific require_role(...) should remain below if the page already has it.
require_role(['admin', 'owner', 'graphics_design', 'cut', 'sublimation_printing', 'heat_press', 'sewing']);


include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
$role = current_user()['role'];
ensure_order_update_notifications_table();

$markStmt = $conn->prepare('
    UPDATE order_update_notifications
    INNER JOIN orders ON orders.id = order_update_notifications.order_id
    SET order_update_notifications.read_at = COALESCE(order_update_notifications.read_at, NOW())
    WHERE order_update_notifications.target_role = ?
        AND order_update_notifications.read_at IS NULL
        AND order_update_notifications.message LIKE "%updated by front desk%"
        AND orders.status <> "shipped"
');
$markStmt->bind_param('s', $role);
$markStmt->execute();



$notifications = [];
$stmt = $conn->prepare('
    SELECT
        order_update_notifications.*,
        orders.team,
        orders.personname
    FROM order_update_notifications
    LEFT JOIN orders ON orders.id = order_update_notifications.order_id
    WHERE order_update_notifications.target_role = ?
        AND order_update_notifications.message LIKE "%updated by front desk%"
        AND orders.status <> "shipped"
    ORDER BY order_update_notifications.created_at DESC
    LIMIT 100
');
$stmt->bind_param('s', $role);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
  <div>
    <h2 class="fw-bold mb-1">Order Updates</h2>
    <p class="text-muted mb-0">Recent front desk edits for active production orders.</p>
  </div>
</div>

<div class="table-responsive">
  <table class="table table-hover table-striped align-middle">
    <thead>
      <tr>
        <th>Order</th>
        <th>Customer</th>
        <th>Message</th>
        <th>Time</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($notifications as $notification): ?>
        <tr>
          <td>#<?php echo (int) $notification['order_id']; ?> <?php echo htmlspecialchars($notification['team'] ?? ''); ?></td>
          <td><?php echo htmlspecialchars($notification['personname'] ?? '-'); ?></td>
          <td><?php echo htmlspecialchars($notification['message']); ?></td>
          <td><?php echo htmlspecialchars($notification['created_at']); ?></td>
          <td><a class="btn btn-sm btn-outline-dark" href="order_detail.php?id=<?php echo (int) $notification['order_id']; ?>">View</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$notifications): ?>
        <tr><td colspan="5" class="text-center text-muted py-4">No order updates yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
