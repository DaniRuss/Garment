<?php
require_once __DIR__ . '/../includes/auth.php';

// Page-specific require_role(...) should remain below if the page already has it.
require_role(['front_desk']);



include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
$errors = [];
$success = '';
$orderId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$categories = ['Sunday League', 'Project', 'Professional League'];
$allowedBestFor = ['coach', 'players', 'goal_keeper'];

if ($orderId < 1) {
    http_response_code(404);
    echo '<div class="alert alert-danger">Order not found.</div>';
    include 'includes/footer.php';
    exit;
}

$designs = [];
$designResult = $conn->query('SELECT id, code_number, best_for, dominating_color, secondary_color, image_path, description FROM designs ORDER BY created_at DESC');
if ($designResult) {
    while ($row = $designResult->fetch_assoc()) {
        $designs[] = $row;
    }
}

function fetch_edit_order($orderId)
{
    global $conn;

    $stmt = $conn->prepare('SELECT * FROM orders WHERE id = ? AND status NOT IN ("done", "payed", "shipped", "cancelled") LIMIT 1');
    $stmt->bind_param('i', $orderId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function fetch_edit_items($orderId)
{
    global $conn;

    $items = [];
    $stmt = $conn->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY serial_no ASC');
    $stmt->bind_param('i', $orderId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $items[(int) $row['serial_no']] = $row;
    }
    return $items;
}

function validate_edit_design($designId, $role, $required, &$errors)
{
    global $conn;

    if ($designId === null) {
        if ($required) {
            $errors[] = ucfirst(str_replace('_', ' ', $role)) . ' design is required.';
        }
        return null;
    }

    $stmt = $conn->prepare('SELECT id FROM designs WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $designId);
    $stmt->execute();
    $design = $stmt->get_result()->fetch_assoc();

    if (!$design) {
        $errors[] = ucfirst(str_replace('_', ' ', $role)) . ' design was not found.';
        return null;
    }

    return (int) $design['id'];
}

$order = fetch_edit_order($orderId);
if (!$order) {
    http_response_code(404);
    echo '<div class="alert alert-danger">Active order not found. Shipped orders cannot be edited here.</div>';
    include 'includes/footer.php';
    exit;
}

if (!can_edit_order_before_printing($orderId)) {
    http_response_code(403);
    echo '<div class="alert alert-danger">This order cannot be edited because sublimation printing has already started or the order is no longer active.</div>';
    include 'includes/footer.php';
    exit;
}

$items = fetch_edit_items($orderId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $team = trim($_POST['team'] ?? '');
    $personname = trim($_POST['personname'] ?? '');
    $customertype = trim($_POST['customertype'] ?? '');
    $quality = trim($_POST['quality'] ?? '');
    $ordertype = trim($_POST['ordertype'] ?? '');
    $quantity = (int) ($_POST['quantity'] ?? 0);
    $necktype = trim($_POST['necktype'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $optionalphone = trim($_POST['optionalphone'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $sponsorname = trim($_POST['sponsorname'] ?? '');
    $deliverydate = $_POST['deliverydate'] ?: null;
    $prepayment = (float) ($_POST['prepayment'] ?? 0);
    $outstanding = (float) ($_POST['outstanding'] ?? 0);
    $playersDesignId = ($_POST['players_design_id'] ?? '') !== '' ? (int) $_POST['players_design_id'] : null;
    $goalKeeperDesignId = ($_POST['goal_keeper_design_id'] ?? '') !== '' ? (int) $_POST['goal_keeper_design_id'] : null;
    $coachDesignId = ($_POST['coach_design_id'] ?? '') !== '' ? (int) $_POST['coach_design_id'] : null;
    $martialArtDesignId = ($_POST['martial_art_design_id'] ?? '') !== '' ? (int) $_POST['martial_art_design_id'] : null;
    $churchDesignId = ($_POST['church_design_id'] ?? '') !== '' ? (int) $_POST['church_design_id'] : null;
    $itemBackTexts = $_POST['item_back_text'] ?? [];
    $itemNumbers = $_POST['item_number'] ?? [];
    $itemSizes = $_POST['item_size'] ?? [];
    $itemTypes = $_POST['item_type'] ?? [];
    $itemRemarks = $_POST['item_remark'] ?? [];
    $coach = 0;

    if ($team === '' || $personname === '' || $quality === '' || $ordertype === '' || $quantity < 1) {
        $errors[] = 'Team, customer name, quality, order type, and quantity are required.';
    }

    if ($sponsorname !== '' && !in_array($sponsorname, $categories, true)) {
        $errors[] = 'Please select a valid category.';
    }

    $playersDesignId = validate_edit_design($playersDesignId, 'players', true, $errors);
    $goalKeeperDesignId = validate_edit_design($goalKeeperDesignId, 'goal_keeper', false, $errors);
    $coachDesignId = validate_edit_design($coachDesignId, 'coach', false, $errors);
    $martialArtDesignId = validate_edit_design($martialArtDesignId, 'martial_art', false, $errors);
    $churchDesignId = validate_edit_design($churchDesignId, 'church', false, $errors);

    for ($i = 1; $i <= $quantity; $i++) {
        $backText = trim($itemBackTexts[$i] ?? '');
        $itemNumber = trim($itemNumbers[$i] ?? '');
        $itemSize = trim($itemSizes[$i] ?? '');
        $itemType = $itemTypes[$i] ?? '';

        if ($backText === '' || $itemNumber === '' || $itemSize === '' || !in_array($itemType, $allowedBestFor, true)) {
            $errors[] = "Order item row {$i} must be filled before saving.";
            break;
        }

        if ($itemType === 'coach') {
            $coach++;
        }
    }

    if (!$errors) {
        $stmt = $conn->prepare('
            UPDATE orders
            SET team = ?, personname = ?, customertype = ?, quality = ?, ordertype = ?, quantity = ?,
                necktype = ?, phone = ?, optionalphone = ?, description = ?, sponsorname = ?, deliverydate = ?,
                prepayment = ?, outstanding = ?, coach = ?, design_id = ?, goal_keeper_design_id = ?, coach_design_id = ?,
                martial_art_design_id = ?, church_design_id = ?
            WHERE id = ? AND status NOT IN ("done", "payed", "shipped", "cancelled")
        ');
        $stmt->bind_param(
            'sssssissssssddiiiiiii',
            $team,
            $personname,
            $customertype,
            $quality,
            $ordertype,
            $quantity,
            $necktype,
            $phone,
            $optionalphone,
            $description,
            $sponsorname,
            $deliverydate,
            $prepayment,
            $outstanding,
            $coach,
            $playersDesignId,
            $goalKeeperDesignId,
            $coachDesignId,
            $martialArtDesignId,
            $churchDesignId,
            $orderId
        );
        $stmt->execute();

        $deleteStmt = $conn->prepare('DELETE FROM order_items WHERE order_id = ? AND serial_no > ?');
        $deleteStmt->bind_param('ii', $orderId, $quantity);
        $deleteStmt->execute();

        $updateStmt = $conn->prepare('
            UPDATE order_items
            SET back_text = ?, jersey_number = ?, size = ?, wearer_type = ?, remark = ?
            WHERE order_id = ? AND serial_no = ?
        ');
        $insertStmt = $conn->prepare('
            INSERT INTO order_items (order_id, serial_no, back_text, jersey_number, size, wearer_type, remark)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');

        for ($i = 1; $i <= $quantity; $i++) {
            $backText = trim($itemBackTexts[$i] ?? '');
            $itemNumber = trim($itemNumbers[$i] ?? '');
            $itemSize = trim($itemSizes[$i] ?? '');
            $itemType = $itemTypes[$i] ?? null;
            $itemRemark = remarks_enabled()
                ? trim($itemRemarks[$i] ?? '')
                : (string) ($items[$i]['remark'] ?? '');

            $updateStmt->bind_param('sssssii', $backText, $itemNumber, $itemSize, $itemType, $itemRemark, $orderId, $i);
            $updateStmt->execute();

            if ($updateStmt->affected_rows < 1 && empty($items[$i])) {
                $insertStmt->bind_param('iisssss', $orderId, $i, $backText, $itemNumber, $itemSize, $itemType, $itemRemark);
                $insertStmt->execute();
            }
        }

        log_activity('Edited customer order', 'Order #' . $orderId . ' updated by front desk.', 'order', $orderId);
        create_order_update_notifications(
            $orderId,
            'Order #' . $orderId . ' was updated by front desk. Please review the latest details.',
            ['admin', 'owner', 'graphics_design', 'cut', 'sublimation_printing', 'heat_press', 'sewing']
        );
        $success = 'Order updated successfully.';
        $order = fetch_edit_order($orderId);
        $items = fetch_edit_items($orderId);
    }
}

function selected_attr($current, $value)
{
    return (string) $current === (string) $value ? 'selected' : '';
}
?>

<style>
  .design-preview {
    border: 1px solid #dee2e6;
    border-radius: 6px;
    padding: 12px;
    background: #fff;
  }
  .design-preview img {
    width: 100%;
    height: 160px;
    object-fit: contain;
    border-radius: 4px;
  }
  .design-search {
    margin-bottom: 8px;
  }
  .order-items-table input,
  .order-items-table select {
    min-width: 120px;
  }
</style>

<div class="container">
  <div class="py-3 text-center">
    <img class="d-block mx-auto mb-4 system-logo" src="../assets/img/kenan-logo.jpg" alt="Kenan logo">
    <h2>Edit Active Order #<?php echo (int) $orderId; ?></h2>
  </div>

  <?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
  <?php endforeach; ?>

  <?php if ($success !== ''): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
  <?php endif; ?>

  <form class="needs-validation" method="post">
    <input type="hidden" name="id" value="<?php echo (int) $orderId; ?>">
    <div class="row g-3">
      <div class="col-sm-4">
        <label class="form-label">Team name</label>
        <input type="text" class="form-control" name="team" value="<?php echo htmlspecialchars($order['team']); ?>" required>
      </div>
      <div class="col-sm-4">
        <label class="form-label">Customer name</label>
        <input type="text" class="form-control" name="personname" value="<?php echo htmlspecialchars($order['personname']); ?>" required>
      </div>
      <div class="col-sm-4">
        <label class="form-label">Customer type</label>
        <select class="form-select" name="customertype">
          <?php foreach (['VIP', 'Agent', 'Regular'] as $type): ?>
            <option <?php echo selected_attr($order['customertype'], $type); ?>><?php echo htmlspecialchars($type); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-4">
        <label class="form-label">Fabric quality</label>
        <select class="form-select" name="quality">
          <?php foreach (['Regular', 'Premium'] as $quality): ?>
            <option <?php echo selected_attr($order['quality'], $quality); ?>><?php echo htmlspecialchars($quality); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-4">
        <label class="form-label">Order type</label>
        <select class="form-select" name="ordertype">
          <?php foreach (['Full jersey', 'T-shirt', 'Pants', 'Half zip', 'Full tracksuit', 'Bag'] as $type): ?>
            <option <?php echo selected_attr($order['ordertype'], $type); ?>><?php echo htmlspecialchars($type); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-4">
        <label class="form-label">Quantity</label>
        <input type="number" min="1" class="form-control" name="quantity" value="<?php echo (int) $order['quantity']; ?>" required>
      </div>
      <div class="col-sm-4">
        <label class="form-label">Neck type</label>
        <select class="form-select" name="necktype">
          <?php foreach (['Round', 'Insert', 'V-neck', 'Collar'] as $type): ?>
            <option <?php echo selected_attr($order['necktype'], $type); ?>><?php echo htmlspecialchars($type); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-4">
        <label class="form-label">Phone</label>
        <input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($order['phone'] ?? ''); ?>">
      </div>
      <div class="col-sm-4">
        <label class="form-label">Optional phone</label>
        <input type="text" class="form-control" name="optionalphone" value="<?php echo htmlspecialchars($order['optionalphone'] ?? ''); ?>">
      </div>
      <div class="col-sm-4">
        <label class="form-label">Category</label>
        <select class="form-select" name="sponsorname">
          <option value="">Select category</option>
          <?php foreach ($categories as $category): ?>
            <option value="<?php echo htmlspecialchars($category); ?>" <?php echo selected_attr($order['sponsorname'], $category); ?>><?php echo htmlspecialchars($category); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-4">
        <label class="form-label">Delivery date</label>
        <input type="date" class="form-control" name="deliverydate" value="<?php echo htmlspecialchars($order['deliverydate'] ?? ''); ?>">
      </div>
      <div class="col-sm-4">
        <label class="form-label">Prepayment</label>
        <input type="number" min="0" step="0.01" class="form-control" name="prepayment" value="<?php echo htmlspecialchars($order['prepayment']); ?>">
      </div>
      <div class="col-sm-4">
        <label class="form-label">Outstanding</label>
        <input type="number" min="0" step="0.01" class="form-control" name="outstanding" value="<?php echo htmlspecialchars($order['outstanding']); ?>">
      </div>
      <div class="col-sm-4">
        <label class="form-label">Coach clothes count</label>
        <div class="form-control bg-light" id="coachCountDisplay"><?php echo (int) $order['coach']; ?></div>
      </div>
      <div class="col-12">
        <label class="form-label">Description <span class="text-muted">(optional)</span></label>
        <textarea class="form-control" name="description" rows="3" placeholder="Add any extra order details"><?php echo htmlspecialchars($order['description'] ?? ''); ?></textarea>
      </div>

      <div class="col-12">
        <label class="form-label">Selected designs</label>
        <div class="row g-3">
          <?php
            $designFields = [
                ['players', 'players_design_id', 'playersDesignSelect', 'playersDesignPreview', 'Players design', $order['design_id'], true],
                ['goal_keeper', 'goal_keeper_design_id', 'goalKeeperDesignSelect', 'goalKeeperDesignPreview', 'Goal keeper design', $order['goal_keeper_design_id'], false],
                ['coach', 'coach_design_id', 'coachDesignSelect', 'coachDesignPreview', 'Coach design', $order['coach_design_id'], false],
                ['martial_art', 'martial_art_design_id', 'martialArtDesignSelect', 'martialArtDesignPreview', 'Martial Art design', $order['martial_art_design_id'] ?? null, false],
                ['church', 'church_design_id', 'churchDesignSelect', 'churchDesignPreview', 'Church design', $order['church_design_id'] ?? null, false],
            ];
          ?>
          <?php foreach ($designFields as [$role, $name, $selectId, $previewId, $label, $selectedId, $required]): ?>
            <div class="col-md-4">
              <input type="search" class="form-control design-search" placeholder="Search <?php echo htmlspecialchars(strtolower($label)); ?> code" data-target="<?php echo htmlspecialchars($selectId); ?>">
              <select class="form-select role-design-select mb-2" id="<?php echo htmlspecialchars($selectId); ?>" name="<?php echo htmlspecialchars($name); ?>" data-preview="<?php echo htmlspecialchars($previewId); ?>" <?php echo $required ? 'required' : ''; ?>>
                <option value=""><?php echo $required ? 'Select ' . htmlspecialchars(strtolower($label)) : 'No ' . htmlspecialchars(strtolower($label)); ?></option>
                <?php foreach ($designs as $design): ?>
                  <option
                    value="<?php echo (int) $design['id']; ?>"
                    data-code="<?php echo htmlspecialchars($design['code_number']); ?>"
                    data-image="<?php echo htmlspecialchars($design['image_path']); ?>"
                    data-best-for="<?php echo htmlspecialchars(str_replace('_', ' ', $design['best_for'])); ?>"
                    data-color="<?php echo htmlspecialchars($design['dominating_color']); ?>"
                    data-secondary-color="<?php echo htmlspecialchars($design['secondary_color'] ?? ''); ?>"
                    data-description="<?php echo htmlspecialchars($design['description'] ?? ''); ?>"
                    <?php echo (int) $selectedId === (int) $design['id'] ? 'selected' : ''; ?>
                  >
                    <?php echo htmlspecialchars($design['code_number'] . ' - ' . $design['dominating_color'] . (!empty($design['secondary_color']) ? ' / ' . $design['secondary_color'] : '')); ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="design-preview" id="<?php echo htmlspecialchars($previewId); ?>">
                <div class="text-muted">No design selected.</div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

    </div>

    <hr class="my-4">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h4 class="mb-0">Order item table</h4>
      <span class="text-muted">Rows follow quantity.</span>
    </div>
    <div class="table-responsive">
      <table class="table table-bordered align-middle order-items-table">
        <thead class="table-light">
          <tr>
            <th style="width: 70px;">#</th>
            <th>Back text</th>
            <th>No</th>
            <th>Size</th>
            <th>Type</th>
          </tr>
        </thead>
        <tbody id="orderItemsBody"></tbody>
      </table>
    </div>

    <hr class="my-4">
    <button class="btn btn-lg btn-dark" type="submit">Save changes</button>
    <a class="btn btn-lg btn-outline-secondary" href="order_detail.php?id=<?php echo (int) $orderId; ?>">Cancel</a>
  </form>
</div>

<script>
  const existingItems = <?php echo json_encode(array_values($items)); ?>;
  const quantityInput = document.querySelector('input[name="quantity"]');
  const orderItemsBody = document.getElementById('orderItemsBody');
  const roleDesignSelects = document.querySelectorAll('.role-design-select');
  const designSearches = document.querySelectorAll('.design-search');

  function itemRow(index, item = {}) {
    const type = item.wearer_type || '';
    const size = item.size || '';
    return `
      <tr>
        <td class="text-center">${index}</td>
        <td><input type="text" class="form-control" name="item_back_text[${index}]" value="${escapeHtml(item.back_text || '')}" required></td>
        <td><input type="text" class="form-control" name="item_number[${index}]" value="${escapeHtml(item.jersey_number || '')}" required></td>
        <td>
          <select class="form-select" name="item_size[${index}]" required>
            ${['', 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'].map(value => `<option value="${value}" ${size === value ? 'selected' : ''}>${value || 'Select'}</option>`).join('')}
          </select>
        </td>
        <td>
          <select class="form-select item-type-select" name="item_type[${index}]" required>
            <option value="">Select</option>
            <option value="coach" ${type === 'coach' ? 'selected' : ''}>Coach</option>
            <option value="players" ${type === 'players' ? 'selected' : ''}>Players</option>
            <option value="goal_keeper" ${type === 'goal_keeper' ? 'selected' : ''}>Goal keeper</option>
          </select>
        </td>
      </tr>
    `;
  }

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, char => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#039;'
    }[char]));
  }

  function buildOrderRows() {
    const quantity = Math.max(0, parseInt(quantityInput.value || '0', 10));
    let rows = '';
    for (let i = 1; i <= quantity; i++) {
      rows += itemRow(i, existingItems.find(item => parseInt(item.serial_no, 10) === i) || {});
    }
    orderItemsBody.innerHTML = rows || '<tr><td colspan="5" class="text-center text-muted py-4">Enter quantity to create rows.</td></tr>';
    updateCoachCount();
  }

  function updateCoachCount() {
    const count = document.querySelectorAll('.item-type-select option[value="coach"]:checked').length;
    document.getElementById('coachCountDisplay').textContent = count;
  }

  function updateDesignPreview(select) {
    const preview = document.getElementById(select.dataset.preview);
    const option = select.selectedOptions[0];
    if (!option || !option.value) {
      preview.innerHTML = '<div class="text-muted">No design selected.</div>';
      return;
    }

    const secondaryColor = option.dataset.secondaryColor;
    preview.innerHTML = `
      <img src="${option.dataset.image}" alt="Design ${option.dataset.code}">
      <div class="mt-2 fw-bold">${option.dataset.code}</div>
      <div class="text-muted">${option.dataset.bestFor} - ${option.dataset.color}${secondaryColor ? ' / ' + secondaryColor : ''}</div>
      ${option.dataset.description ? `<div class="small mt-1">${option.dataset.description}</div>` : ''}
    `;
  }

  quantityInput.addEventListener('input', buildOrderRows);
  orderItemsBody.addEventListener('change', event => {
    if (event.target.classList.contains('item-type-select')) {
      updateCoachCount();
    }
  });
  roleDesignSelects.forEach(select => {
    select.addEventListener('change', () => updateDesignPreview(select));
    updateDesignPreview(select);
  });
  designSearches.forEach(input => {
    input.addEventListener('input', () => {
      const select = document.getElementById(input.dataset.target);
      const term = input.value.trim().toLowerCase();
      const matchedOptions = [];
      Array.from(select.options).forEach(option => {
        if (!option.value) {
          option.hidden = false;
          return;
        }
        const haystack = [
          option.dataset.code || '',
          option.dataset.color || '',
          option.dataset.secondaryColor || '',
          option.dataset.description || '',
        ].join(' ').toLowerCase();
        const isMatch = term !== '' && haystack.includes(term);
        option.hidden = term !== '' && !isMatch;
        if (isMatch) {
          matchedOptions.push(option);
        }
      });

      const exactMatch = matchedOptions.find(option => (option.dataset.code || '').toLowerCase() === term);
      const optionToSelect = exactMatch || (matchedOptions.length === 1 ? matchedOptions[0] : null);
      if (optionToSelect) {
        select.value = optionToSelect.value;
        updateDesignPreview(select);
      } else if (term === '') {
        updateDesignPreview(select);
      }
    });
  });
  buildOrderRows();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
