<?php
require_once __DIR__ . '/../includes/auth.php';

// Page-specific require_role(...) should remain below if the page already has it.
require_role(['admin', 'owner', 'front_desk']);



include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
ensure_order_shipped_at_column();

$orders = [];
$result = $conn->query('
    SELECT
        orders.*,
        COALESCE(orders.shipped_at, orders.created_at) AS shipped_date,
        designs.code_number AS design_code
    FROM orders
    LEFT JOIN designs ON designs.id = orders.design_id
    WHERE orders.status = "shipped"
    ORDER BY COALESCE(orders.shipped_at, orders.created_at) DESC
');
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
}
?>

<div class="py-3 text-center">
  <img class="d-block mx-auto mb-4 system-logo" src="../assets/img/kenan-logo.jpg" alt="Kenan logo">
  <h2>Shipped Orders</h2>
</div>

<div class="table-responsive">
  <table class="table table-hover table-striped align-middle">
    <thead>
      <tr>
        <th>#</th>
        <th>Team</th>
        <th>Customer</th>
        <th>Phone</th>
        <th>Order type</th>
        <th>Qty</th>
        <th>Delivery</th>
        <th>Shipped date</th>
        <th>Design</th>
        <th>Detail</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($orders as $order): ?>
        <tr>
          <td><?php echo (int) $order['id']; ?></td>
          <td><?php echo htmlspecialchars($order['team']); ?></td>
          <td><?php echo htmlspecialchars($order['personname']); ?></td>
          <td><?php echo htmlspecialchars($order['phone']); ?></td>
          <td><?php echo htmlspecialchars($order['ordertype']); ?></td>
          <td><?php echo (int) $order['quantity']; ?></td>
          <td><?php echo htmlspecialchars($order['deliverydate']); ?></td>
          <td><?php echo htmlspecialchars($order['shipped_date']); ?></td>
          <td><?php echo htmlspecialchars($order['design_code'] ?? '-'); ?></td>
          <td>
            <a class="btn btn-sm btn-outline-dark" href="order_detail.php?id=<?php echo (int) $order['id']; ?>">View</a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$orders): ?>
        <tr><td colspan="10" class="text-center text-muted py-4">No shipped orders yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
