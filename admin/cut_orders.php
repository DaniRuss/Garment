<?php
require_once __DIR__ . '/../includes/auth.php';

// Page-specific require_role(...) should remain below if the page already has it.
require_role(['admin', 'owner', 'cut']);



include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int) ($_POST['order_id'] ?? 0);

    if ($orderId < 1) {
        $errors[] = 'Invalid order selected.';
    } elseif (!has_role(['admin', 'cut'])) {
        $errors[] = 'Only admin or cut user can mark cutting as done.';
    } else {
        $stmt = $conn->prepare('UPDATE orders SET status = "cut" WHERE id = ? AND status = "in_progress"');
        $stmt->bind_param('i', $orderId);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            log_activity('Marked order cut', 'Order marked as cut.', 'order', $orderId);
            $success = 'Order marked as Cut.';
        } else {
            $errors[] = 'Order could not be marked as Cut. Design must be done first.';
        }
    }
}

$orders = [];
$result = $conn->query('
    SELECT
        orders.*,
        designs.code_number AS design_code,
        designs.image_path AS design_image,
        users.full_name AS actor_name,
        COUNT(order_items.id) AS print_total_items,
        SUM(CASE WHEN order_items.print_status = "printed" THEN 1 ELSE 0 END) AS print_printed_items,
        SUM(CASE WHEN order_items.print_status = "remark" THEN 1 ELSE 0 END) AS print_remark_items,
        SUM(CASE WHEN order_items.print_status = "noted" THEN 1 ELSE 0 END) AS print_noted_items,
        SUM(CASE WHEN order_items.heat_press_status = "done" THEN 1 ELSE 0 END) AS heat_done_items,
        SUM(CASE WHEN order_items.heat_press_status = "remark" THEN 1 ELSE 0 END) AS heat_remark_items,
        SUM(CASE WHEN order_items.sewing_status = "done" THEN 1 ELSE 0 END) AS sewing_done_items,
        SUM(CASE WHEN order_items.sewing_status = "remark" THEN 1 ELSE 0 END) AS sewing_remark_items
    FROM orders
    LEFT JOIN designs ON designs.id = orders.design_id
    LEFT JOIN users ON users.id = orders.registered_by
    LEFT JOIN order_items ON order_items.order_id = orders.id
    WHERE orders.status IN ("in_progress", "cut", "done", "payed", "shipped")
    GROUP BY orders.id
    ORDER BY FIELD(orders.status, "in_progress", "cut", "done", "payed", "shipped"), orders.created_at ASC
');

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
  <div>
    <h2 class="fw-bold mb-1">Cut Queue</h2>
    <p class="text-muted mb-0">Waiting orders stay on top. Completed cut work remains visible below as done.</p>
  </div>
</div>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<?php if ($success !== ''): ?>
  <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<div class="table-responsive">
  <table class="table table-hover table-striped align-middle">
    <thead>
      <tr>
        <th>#</th>
        <th>Team</th>
        <th>Customer</th>
        <th>Qty</th>
        <th>Order type</th>
        <th>Design</th>
        <th>Delivery</th>
        <th>Registered by</th>
        <?php if (can_view_order_status()): ?>
          <th>Status</th>
        <?php endif; ?>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($orders as $order): ?>
        <?php $cutDone = in_array($order['status'], ['cut', 'done', 'payed', 'shipped'], true); ?>
        <tr class="<?php echo $cutDone ? 'table-success' : ''; ?>">
          <td><?php echo (int) $order['id']; ?></td>
          <td><?php echo htmlspecialchars($order['team']); ?></td>
          <td><?php echo htmlspecialchars($order['personname']); ?></td>
          <td><?php echo (int) $order['quantity']; ?></td>
          <td><?php echo htmlspecialchars($order['ordertype']); ?></td>
          <td>
            <?php if ($order['design_image']): ?>
              <img src="<?php echo htmlspecialchars($order['design_image']); ?>" alt="" style="width: 54px; height: 42px; object-fit: contain; background: #f3f5f9;" class="rounded me-2">
            <?php endif; ?>
            <?php echo htmlspecialchars($order['design_code'] ?? '-'); ?>
          </td>
          <td><?php echo htmlspecialchars($order['deliverydate']); ?></td>
          <td><?php echo htmlspecialchars($order['actor_name'] ?? '-'); ?></td>
          <?php if (can_view_order_status()): ?>
            <td>
              <span class="badge <?php echo $cutDone ? 'text-bg-success' : 'text-bg-warning'; ?>">
                <?php echo htmlspecialchars($cutDone ? 'done' : combined_order_status_label($order['status'], $order['print_total_items'] ?? 0, $order['print_printed_items'] ?? 0, $order['print_remark_items'] ?? 0, $order['print_noted_items'] ?? 0, $order['heat_done_items'] ?? 0, $order['heat_remark_items'] ?? 0, $order['sewing_done_items'] ?? 0, $order['sewing_remark_items'] ?? 0)); ?>
              </span>
            </td>
          <?php endif; ?>
          <td>
            <div class="d-flex gap-2">
              <a class="btn btn-sm btn-outline-dark" href="order_detail.php?id=<?php echo (int) $order['id']; ?>">View</a>
              <?php if (has_role(['admin', 'cut']) && $order['status'] === 'in_progress'): ?>
                <form method="post" class="m-0">
                  <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
                  <button class="btn btn-sm btn-dark" type="submit">Cut (Done)</button>
                </form>
              <?php elseif ($cutDone): ?>
                <span class="btn btn-sm btn-outline-success disabled">Done</span>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$orders): ?>
        <tr><td colspan="<?php echo can_view_order_status() ? 10 : 9; ?>" class="text-center text-muted py-4">No orders in the cut queue.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
