<?php
require_once __DIR__ . '/../includes/auth.php';
require_remarks_enabled();

// Page-specific require_role(...) should remain below if the page already has it.
require_role(['admin', 'front_desk', 'graphics_design']);



include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'noted') {
    $itemId = (int) ($_POST['item_id'] ?? 0);

    if ($itemId < 1) {
        $errors[] = 'Invalid item selected.';
    } else {
        $stmt = $conn->prepare('
            UPDATE order_items
            SET print_status = "noted"
            WHERE id = ? AND print_status = "remark"
        ');
        $stmt->bind_param('i', $itemId);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            log_activity('Noted printing remark', 'Printing remark noted and returned to sublimation printing.', 'order_item', $itemId);
            $success = 'Remark noted. Sublimation printing can now print it.';
        } else {
            $errors[] = 'Remark could not be noted. It may already be handled.';
        }
    }
}

$remarks = [];
$result = $conn->query('
    SELECT
        order_items.*,
        orders.id AS order_id,
        orders.team,
        orders.personname,
        orders.phone,
        orders.deliverydate,
        orders.status AS order_status,
        designs.code_number AS design_code,
        users.full_name AS registered_by_name
    FROM order_items
    INNER JOIN orders ON orders.id = order_items.order_id
    LEFT JOIN designs ON designs.id = orders.design_id
    LEFT JOIN users ON users.id = orders.registered_by
    WHERE order_items.print_status = "remark"
        AND order_items.sublimation_remark IS NOT NULL
        AND order_items.sublimation_remark <> ""
    ORDER BY orders.deliverydate IS NULL, orders.deliverydate ASC, orders.created_at DESC, order_items.serial_no ASC
');

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $remarks[] = $row;
    }
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
  <div>
    <h2 class="fw-bold mb-1">Printing Remarks</h2>
    <p class="text-muted mb-0">Returned sublimation printing remarks for front desk and graphics design review.</p>
  </div>
  <span class="badge text-bg-danger fs-6"><?php echo count($remarks); ?> open</span>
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
        <th>Order</th>
        <th>Team</th>
        <th>Customer</th>
        <th>Design</th>
        <th>Row</th>
        <th>Back text</th>
        <th>No</th>
        <th>Size</th>
        <th>Type</th>
        <th>Printing remark</th>
        <th>Delivery</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($remarks as $remark): ?>
        <tr>
          <td>#<?php echo (int) $remark['order_id']; ?></td>
          <td><?php echo htmlspecialchars($remark['team']); ?></td>
          <td>
            <?php echo htmlspecialchars($remark['personname']); ?>
            <span class="d-block small text-muted"><?php echo htmlspecialchars($remark['phone'] ?? ''); ?></span>
          </td>
          <td><?php echo htmlspecialchars($remark['design_code'] ?? '-'); ?></td>
          <td><?php echo (int) $remark['serial_no']; ?></td>
          <td><?php echo htmlspecialchars($remark['back_text'] ?? ''); ?></td>
          <td><?php echo htmlspecialchars($remark['jersey_number'] ?? ''); ?></td>
          <td><?php echo htmlspecialchars($remark['size'] ?? ''); ?></td>
          <td><?php echo htmlspecialchars(str_replace('_', ' ', $remark['wearer_type'] ?? '')); ?></td>
          <td class="fw-bold text-danger"><?php echo htmlspecialchars($remark['sublimation_remark']); ?></td>
          <td><?php echo htmlspecialchars($remark['deliverydate'] ?? ''); ?></td>
          <td>
            <div class="d-flex gap-2">
              <a class="btn btn-sm btn-outline-dark" href="order_detail.php?id=<?php echo (int) $remark['order_id']; ?>">View</a>
              <form method="post" class="m-0">
                <input type="hidden" name="action" value="noted">
                <input type="hidden" name="item_id" value="<?php echo (int) $remark['id']; ?>">
                <button class="btn btn-sm btn-dark" type="submit">Noted</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$remarks): ?>
        <tr><td colspan="12" class="text-center text-muted py-4">No printing remarks are open.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
