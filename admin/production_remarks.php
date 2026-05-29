<?php
require_once __DIR__ . '/../includes/auth.php';
require_remarks_enabled();

// Page-specific require_role(...) should remain below if the page already has it.
require_role(['admin', 'owner', 'front_desk', 'graphics_design']);



include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'noted') {
    $itemId = (int) ($_POST['item_id'] ?? 0);
    $workflow = $_POST['workflow'] ?? '';

    if ($itemId < 1 || !in_array($workflow, ['heat_press', 'sewing'], true)) {
        $errors[] = 'Invalid remark selected.';
    } elseif ($workflow === 'heat_press') {
        $stmt = $conn->prepare('UPDATE order_items SET heat_press_status = "noted" WHERE id = ? AND heat_press_status = "remark"');
        $stmt->bind_param('i', $itemId);
        $stmt->execute();
        if ($stmt->affected_rows > 0) {
            log_activity('Noted heat press remark', 'Heat press remark noted and returned to heat press.', 'order_item', $itemId);
            $success = 'Heat press remark noted.';
        } else {
            $errors[] = 'Heat press remark could not be noted.';
        }
    } else {
        $stmt = $conn->prepare('UPDATE order_items SET sewing_status = "noted" WHERE id = ? AND sewing_status = "remark"');
        $stmt->bind_param('i', $itemId);
        $stmt->execute();
        if ($stmt->affected_rows > 0) {
            log_activity('Noted sewing remark', 'Sewing remark noted and returned to sewing.', 'order_item', $itemId);
            $success = 'Sewing remark noted.';
        } else {
            $errors[] = 'Sewing remark could not be noted.';
        }
    }
}

$remarks = [];
$result = $conn->query('
    SELECT
        order_items.id,
        order_items.order_id,
        order_items.serial_no,
        order_items.back_text,
        order_items.jersey_number,
        order_items.size,
        order_items.wearer_type,
        order_items.heat_press_remark,
        order_items.heat_press_status,
        order_items.sewing_remark,
        order_items.sewing_status,
        orders.team,
        orders.personname,
        orders.phone,
        orders.deliverydate,
        designs.code_number AS design_code
    FROM order_items
    INNER JOIN orders ON orders.id = order_items.order_id
    LEFT JOIN designs ON designs.id = orders.design_id
    WHERE (order_items.heat_press_status = "remark" AND order_items.heat_press_remark IS NOT NULL AND order_items.heat_press_remark <> "")
        OR (order_items.sewing_status = "remark" AND order_items.sewing_remark IS NOT NULL AND order_items.sewing_remark <> "")
    ORDER BY orders.deliverydate IS NULL, orders.deliverydate ASC, orders.created_at DESC, order_items.serial_no ASC
');

if ($result) {
    while ($row = $result->fetch_assoc()) {
        if (($row['heat_press_status'] ?? '') === 'remark' && ($row['heat_press_remark'] ?? '') !== '') {
            $heatRow = $row;
            $heatRow['_workflow'] = 'heat_press';
            $heatRow['_workflow_label'] = 'Heat press';
            $heatRow['_remark'] = $row['heat_press_remark'];
            $remarks[] = $heatRow;
        }
        if (($row['sewing_status'] ?? '') === 'remark' && ($row['sewing_remark'] ?? '') !== '') {
            $sewingRow = $row;
            $sewingRow['_workflow'] = 'sewing';
            $sewingRow['_workflow_label'] = 'Sewing';
            $sewingRow['_remark'] = $row['sewing_remark'];
            $remarks[] = $sewingRow;
        }
    }
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
  <div>
    <h2 class="fw-bold mb-1">Production Remarks</h2>
    <p class="text-muted mb-0">Heat press and sewing rows sent back for front desk and designer review.</p>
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
        <th>Workflow</th>
        <th>Row</th>
        <th>Back text</th>
        <th>No</th>
        <th>Size</th>
        <th>Type</th>
        <th>Remark</th>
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
          <td><?php echo htmlspecialchars($remark['_workflow_label']); ?></td>
          <td><?php echo (int) $remark['serial_no']; ?></td>
          <td><?php echo htmlspecialchars($remark['back_text'] ?? ''); ?></td>
          <td><?php echo htmlspecialchars($remark['jersey_number'] ?? ''); ?></td>
          <td><?php echo htmlspecialchars($remark['size'] ?? ''); ?></td>
          <td><?php echo htmlspecialchars(str_replace('_', ' ', $remark['wearer_type'] ?? '')); ?></td>
          <td class="fw-bold text-danger"><?php echo htmlspecialchars($remark['_remark']); ?></td>
          <td><?php echo htmlspecialchars($remark['deliverydate'] ?? ''); ?></td>
          <td>
            <div class="d-flex gap-2">
              <a class="btn btn-sm btn-outline-dark" href="order_detail.php?id=<?php echo (int) $remark['order_id']; ?>">View</a>
              <form method="post" class="m-0">
                <input type="hidden" name="action" value="noted">
                <input type="hidden" name="workflow" value="<?php echo htmlspecialchars($remark['_workflow']); ?>">
                <input type="hidden" name="item_id" value="<?php echo (int) $remark['id']; ?>">
                <button class="btn btn-sm btn-dark" type="submit">Noted</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$remarks): ?>
        <tr><td colspan="12" class="text-center text-muted py-4">No production remarks are open.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
