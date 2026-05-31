<?php
require_once __DIR__ . '/../includes/auth.php';

// Page-specific require_role(...) should remain below if the page already has it.
require_role(['admin', 'owner', 'front_desk', 'graphics_design', 'heat_press']);



include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
$orders = [];
$result = $conn->query('
    SELECT
        orders.*,
        designs.code_number AS design_code,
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
    WHERE orders.status <> "shipped"
    GROUP BY orders.id
    ORDER BY orders.created_at DESC
');
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
}

$today = new DateTimeImmutable('today');

function is_vip_order($order)
{
    $type = strtolower(str_replace(['.', ' '], '', $order['customertype'] ?? ''));
    return $type === 'vip';
}

function delivery_days_remaining($deliveryDate, DateTimeImmutable $today)
{
    if (!$deliveryDate) {
        return null;
    }

    try {
        $delivery = new DateTimeImmutable($deliveryDate);
    } catch (Exception $e) {
        return null;
    }

    $diff = $today->diff($delivery);
    return $diff->invert ? -$diff->days : $diff->days;
}

function is_urgent_order($order, DateTimeImmutable $today)
{
    $days = delivery_days_remaining($order['deliverydate'] ?? null, $today);
    return $days !== null && $days <= 2;
}

foreach ($orders as &$order) {
    $order['_urgent'] = is_urgent_order($order, $today);
    $order['_days_remaining'] = delivery_days_remaining($order['deliverydate'] ?? null, $today);
}
unset($order);

function sort_order_rows(&$rows)
{
    usort($rows, function ($a, $b) {
        return strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
    });
}

function order_row_style($status)
{
    if ($status === 'done') {
        return '--bs-table-bg: #9fc5e8; --bs-table-striped-bg: #9fc5e8;';
    }

    if ($status === 'payed') {
        return '--bs-table-bg: #baf8ba; --bs-table-striped-bg: #baf8ba;';
    }

    return '';
}

$vipOrders = array_values(array_filter($orders, 'is_vip_order'));
$regularOrders = array_values(array_filter($orders, function ($order) {
    return !is_vip_order($order);
}));

sort_order_rows($vipOrders);
sort_order_rows($regularOrders);
$canViewCustomerPhones = has_role(['admin', 'owner', 'front_desk', 'graphics_design']);
?>

<?php function render_orders_table($orders, $emptyMessage) { ?>
  <?php global $canViewCustomerPhones; ?>
  <div class="table-responsive mb-4">
    <table class="table table-hover table-striped align-middle">
      <thead>
        <tr>
          <th>#</th>
          <th>Team</th>
          <th>Customer</th>
          <th>Customer type</th>
          <?php if ($canViewCustomerPhones): ?>
            <th>Phone</th>
            <th>Optional phone</th>
          <?php endif; ?>
          <th>Order type</th>
          <th>Quality</th>
          <th>Qty</th>
          <th>Delivery</th>
          <?php if (has_role(['owner', 'front_desk'])): ?>
            <th>Prepayment</th>
            <th>Outstanding</th>
          <?php endif; ?>
          <th>Design</th>
          <?php if (can_view_order_status()): ?>
            <th>Status</th>
          <?php endif; ?>
          <th>Actor</th>
          <th>Detail</th>
          <?php if (has_role('front_desk')): ?>
            <th>Edit</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $order): ?>
          <?php $rowStyle = order_row_style($order['status'] ?? ''); ?>
          <tr class="<?php echo $rowStyle === '' && $order['_urgent'] ? 'table-danger' : ''; ?>" style="<?php echo htmlspecialchars($rowStyle); ?>">
            <td><?php echo (int) $order['id']; ?></td>
            <td><?php echo htmlspecialchars($order['team']); ?></td>
            <td><?php echo htmlspecialchars($order['personname']); ?></td>
            <td><?php echo htmlspecialchars($order['customertype']); ?></td>
            <?php if ($canViewCustomerPhones): ?>
              <td><?php echo htmlspecialchars($order['phone']); ?></td>
              <td><?php echo htmlspecialchars($order['optionalphone']); ?></td>
            <?php endif; ?>
            <td><?php echo htmlspecialchars($order['ordertype']); ?></td>
            <td><?php echo htmlspecialchars($order['quality']); ?></td>
            <td><?php echo (int) $order['quantity']; ?></td>
            <td class="<?php echo $order['_urgent'] ? 'fw-bold text-danger' : ''; ?>">
              <?php echo htmlspecialchars($order['deliverydate']); ?>
              <?php if ($order['_urgent']): ?>
                <span class="d-block small">
                  <?php echo $order['_days_remaining'] < 0 ? 'Overdue' : $order['_days_remaining'] . ' day(s) left'; ?>
                </span>
              <?php endif; ?>
            </td>
            <?php if (has_role(['owner', 'front_desk'])): ?>
              <td><?php echo htmlspecialchars(number_format((float) $order['prepayment'], 2)); ?></td>
              <td><?php echo htmlspecialchars(number_format((float) $order['outstanding'], 2)); ?></td>
            <?php endif; ?>
            <td><?php echo htmlspecialchars($order['design_code'] ?? '-'); ?></td>
            <?php if (can_view_order_status()): ?>
              <td><?php echo htmlspecialchars(combined_order_status_label($order['status'], $order['print_total_items'] ?? 0, $order['print_printed_items'] ?? 0, $order['print_remark_items'] ?? 0, $order['print_noted_items'] ?? 0, $order['heat_done_items'] ?? 0, $order['heat_remark_items'] ?? 0, $order['sewing_done_items'] ?? 0, $order['sewing_remark_items'] ?? 0)); ?></td>
            <?php endif; ?>
            <td><?php echo htmlspecialchars($order['actor_name'] ?? '-'); ?></td>
            <td>
              <a class="btn btn-sm btn-outline-dark" href="order_detail.php?id=<?php echo (int) $order['id']; ?>">View</a>
            </td>
            <?php if (has_role('front_desk')): ?>
              <td>
                <?php if (can_edit_order_before_printing((int) $order['id'])): ?>
                  <a class="btn btn-sm btn-dark" href="edit_order.php?id=<?php echo (int) $order['id']; ?>">Edit</a>
                <?php else: ?>
                  <span class="btn btn-sm btn-outline-secondary disabled">Locked</span>
                <?php endif; ?>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
        <?php if (!$orders): ?>
          <?php
            $columnCount = 11;
            if ($canViewCustomerPhones) {
                $columnCount += 2;
            }
            if (has_role(['owner', 'front_desk'])) {
                $columnCount += 2;
            }
            if (can_view_order_status()) {
                $columnCount += 1;
            }
            if (has_role('front_desk')) {
                $columnCount += 1;
            }
          ?>
          <tr><td colspan="<?php echo $columnCount; ?>" class="text-center text-muted py-4"><?php echo htmlspecialchars($emptyMessage); ?></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
<?php } ?>

<div class="py-3 text-center">
  <img class="d-block mx-auto mb-4 system-logo" src="../assets/img/kenan-logo.jpg" alt="Kenan logo">
  <h2>Active Orders</h2>
</div>

<?php if ($vipOrders): ?>
  <div class="d-flex align-items-center justify-content-between mb-2">
    <h4 class="fw-bold mb-0">Pinned VIP Orders</h4>
    <span class="badge text-bg-dark">VIP</span>
  </div>
  <?php render_orders_table($vipOrders, 'No VIP active orders.'); ?>
<?php endif; ?>

<h4 class="fw-bold mb-2">Active Orders</h4>
<?php render_orders_table($regularOrders, $orders ? 'No regular active orders.' : 'No active orders yet.'); ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
