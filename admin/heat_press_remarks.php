<?php
require_once __DIR__ . '/../includes/auth.php';
require_remarks_enabled();

// Page-specific require_role(...) should remain below if the page already has it.
require_role(['admin', 'owner', 'heat_press']);



include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'heat_done') {
    $itemId = (int) ($_POST['item_id'] ?? 0);

    if ($itemId < 1) {
        $errors[] = 'Invalid item selected.';
    } else {
        $stmt = $conn->prepare('
            UPDATE order_items
            SET heat_press_status = "done", heat_press_done_at = NOW()
            WHERE id = ? AND heat_press_status = "noted"
        ');
        $stmt->bind_param('i', $itemId);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            log_activity('Completed noted heat press item', 'Noted heat press remark item marked done.', 'order_item', $itemId);
            $success = 'Noted heat press item marked done.';
        } else {
            $errors[] = 'Item could not be marked done. It may not be noted yet.';
        }
    }
}

function fetch_heat_press_remarks($status)
{
    global $conn;

    $stmt = $conn->prepare('
        SELECT
            order_items.*,
            orders.id AS order_id,
            orders.team,
            orders.personname,
            orders.phone,
            orders.deliverydate,
            designs.code_number AS design_code,
            users.full_name AS registered_by_name
        FROM order_items
        INNER JOIN orders ON orders.id = order_items.order_id
        LEFT JOIN designs ON designs.id = orders.design_id
        LEFT JOIN users ON users.id = orders.registered_by
        WHERE order_items.heat_press_status = ?
            AND order_items.heat_press_remark IS NOT NULL
            AND order_items.heat_press_remark <> ""
        ORDER BY orders.deliverydate IS NULL, orders.deliverydate ASC, orders.created_at DESC, order_items.serial_no ASC
    ');
    $stmt->bind_param('s', $status);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    return $rows;
}

$unresolvedRemarks = fetch_heat_press_remarks('remark');
$notedRemarks = fetch_heat_press_remarks('noted');

function render_heat_remark_table($remarks, $emptyMessage, $showDoneButton)
{
?>
  <div class="table-responsive mb-4">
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
          <th>Heat remark</th>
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
            <td class="fw-bold text-danger"><?php echo htmlspecialchars($remark['heat_press_remark']); ?></td>
            <td><?php echo htmlspecialchars($remark['deliverydate'] ?? ''); ?></td>
            <td>
              <div class="d-flex gap-2">
                <a class="btn btn-sm btn-outline-dark" href="order_detail.php?id=<?php echo (int) $remark['order_id']; ?>">View</a>
                <?php if ($showDoneButton): ?>
                  <form method="post" class="m-0">
                    <input type="hidden" name="action" value="heat_done">
                    <input type="hidden" name="item_id" value="<?php echo (int) $remark['id']; ?>">
                    <button class="btn btn-sm btn-dark" type="submit">Done</button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$remarks): ?>
          <tr><td colspan="12" class="text-center text-muted py-4"><?php echo htmlspecialchars($emptyMessage); ?></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
<?php
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
  <div>
    <h2 class="fw-bold mb-1">Heat Press Resolver</h2>
    <p class="text-muted mb-0">Track unresolved heat press remarks and finish rows that front desk or design has noted.</p>
  </div>
</div>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<?php if ($success !== ''): ?>
  <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<div class="d-flex align-items-center justify-content-between mb-2">
  <h4 class="fw-bold mb-0">Resolved / Noted Remarks</h4>
  <span class="badge text-bg-success"><?php echo count($notedRemarks); ?> ready</span>
</div>
<?php render_heat_remark_table($notedRemarks, 'No noted heat press remarks are ready.', true); ?>

<div class="d-flex align-items-center justify-content-between mb-2">
  <h4 class="fw-bold mb-0">Unresolved Remarks</h4>
  <span class="badge text-bg-warning"><?php echo count($unresolvedRemarks); ?> waiting</span>
</div>
<?php render_heat_remark_table($unresolvedRemarks, 'No unresolved heat press remarks.', false); ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
