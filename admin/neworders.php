<?php
require_once __DIR__ . '/../includes/auth.php';

require_role(['admin', 'front_desk']);

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';

$errors = [];
$success = '';
$selectedPlayersDesignId = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? (int) ($_POST['players_design_id'] ?? 0)
    : (int) ($_GET['design_id'] ?? 0);
$selectedGoalKeeperDesignId = $_SERVER['REQUEST_METHOD'] === 'POST' ? (int) ($_POST['goal_keeper_design_id'] ?? 0) : 0;
$selectedCoachDesignId = $_SERVER['REQUEST_METHOD'] === 'POST' ? (int) ($_POST['coach_design_id'] ?? 0) : 0;
$selectedMartialArtDesignId = $_SERVER['REQUEST_METHOD'] === 'POST' ? (int) ($_POST['martial_art_design_id'] ?? 0) : 0;
$selectedChurchDesignId = $_SERVER['REQUEST_METHOD'] === 'POST' ? (int) ($_POST['church_design_id'] ?? 0) : 0;
$categories = ['Sunday League', 'Project', 'Professional League'];

$designs = [];
$designResult = $conn->query('SELECT id, code_number, best_for, dominating_color, secondary_color, image_path, description FROM designs ORDER BY created_at DESC');
if ($designResult) {
    while ($row = $designResult->fetch_assoc()) {
        $designs[] = $row;
    }
}

function validate_role_design($designId, $role, $required, &$errors)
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
    $registeredBy = current_user()['id'];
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

    $playersDesignId = validate_role_design($playersDesignId, 'players', true, $errors);
    $goalKeeperDesignId = validate_role_design($goalKeeperDesignId, 'goal_keeper', false, $errors);
    $coachDesignId = validate_role_design($coachDesignId, 'coach', false, $errors);
    $martialArtDesignId = validate_role_design($martialArtDesignId, 'martial_art', false, $errors);
    $churchDesignId = validate_role_design($churchDesignId, 'church', false, $errors);

    if ($quantity > 0) {
        for ($i = 0; $i < $quantity; $i++) {
            $rowNumber = $i + 1;
            $backText = trim($itemBackTexts[$i] ?? '');
            $itemNumber = trim($itemNumbers[$i] ?? '');
            $itemSize = trim($itemSizes[$i] ?? '');
            $itemType = $itemTypes[$i] ?? '';
            $itemRemark = remarks_enabled() ? trim($itemRemarks[$i] ?? '') : '';

            if ($backText === '' || $itemNumber === '' || $itemSize === '' || $itemType === '') {
                $errors[] = "Order item row {$rowNumber} must be filled before saving.";
                break;
            }

            if ($itemType === 'coach') {
                $coach++;
            }
        }
    }

    if (!$errors) {
        $stmt = $conn->prepare('
            INSERT INTO orders
                (team, personname, customertype, quality, ordertype, quantity, necktype, phone, optionalphone, description, sponsorname, deliverydate, prepayment, outstanding, coach, design_id, goal_keeper_design_id, coach_design_id, martial_art_design_id, church_design_id, registered_by)
            VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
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
            $registeredBy
        );

        if ($stmt->execute()) {
            $orderId = $stmt->insert_id;

            $itemStmt = $conn->prepare('
                INSERT INTO order_items (order_id, serial_no, back_text, jersey_number, size, wearer_type, remark)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ');

            for ($i = 0; $i < $quantity; $i++) {
                $rowNumber = $i + 1;
                $backText = trim($itemBackTexts[$i] ?? '');
                $itemNumber = trim($itemNumbers[$i] ?? '');
                $itemSize = trim($itemSizes[$i] ?? '');
                $itemType = $itemTypes[$i] ?? null;
                $itemRemark = remarks_enabled() ? trim($itemRemarks[$i] ?? '') : '';

                if (!in_array($itemType, ['coach', 'players', 'goal_keeper'], true)) {
                    $itemType = null;
                }

                $itemStmt->bind_param('iisssss', $orderId, $rowNumber, $backText, $itemNumber, $itemSize, $itemType, $itemRemark);
                $itemStmt->execute();
            }

            log_activity(
                'Registered customer order',
                'Order for ' . $team . ' / ' . $personname . ' with quantity ' . $quantity . '.',
                'order',
                $orderId
            );
            $success = 'Customer order registered successfully and sent to the designer cut queue.';
        } else {
            $errors[] = 'Order could not be saved: ' . $conn->error;
        }
    }
}
?>
<link href="../assets/css/csstyles.css" rel="stylesheet">
<style>
  .design-selection-panel {
    border: 1px solid #d8e0eb;
    border-radius: 8px;
    padding: 18px;
    background: #f8fafc;
  }
  .design-selection-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 14px;
  }
  .design-selection-heading h4 {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 800;
    color: #162033;
  }
  .design-selection-heading .badge {
    font-size: .75rem;
  }
  .design-option-card {
    height: 100%;
    border: 1px solid #dbe3ef;
    border-radius: 8px;
    padding: 12px;
    background: #fff;
    box-shadow: 0 10px 24px rgba(15, 23, 42, .05);
  }
  .optional-design-choice.is-hidden {
    display: none;
  }
  .design-add-tray {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin-bottom: 14px;
    padding: 10px;
    border: 1px dashed #c7d3e3;
    border-radius: 8px;
    background: #fff;
  }
  .design-add-tray .btn {
    border-radius: 8px;
    font-weight: 700;
  }
  .design-remove-btn {
    margin-left: auto;
    border: 0;
    background: transparent;
    color: #8190a5;
    line-height: 1;
    padding: 4px;
  }
  .design-remove-btn:hover {
    color: #dc3545;
  }
  .design-option-title {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 10px;
    font-weight: 800;
    color: #263142;
  }
  .design-option-title i {
    width: 28px;
    height: 28px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    background: #e8f1ff;
    color: #0d6efd;
    font-size: 1.1rem;
  }
  .design-preview {
    min-height: 120px;
    border: 1px dashed #c7d3e3;
    border-radius: 8px;
    padding: 10px;
    background: #fbfdff;
  }
  .design-preview.is-selected {
    border-style: solid;
    border-color: #b8c8dd;
    background: #fff;
  }
  .design-preview-card {
    display: grid;
    grid-template-columns: 96px minmax(0, 1fr);
    gap: 12px;
    align-items: center;
  }
  .design-preview img {
    width: 96px;
    height: 96px;
    object-fit: contain;
    border: 1px solid #edf1f7;
    border-radius: 8px;
    background: #f8fafc;
  }
  .design-code {
    font-size: 1rem;
    font-weight: 800;
    color: #111827;
  }
  .design-meta {
    color: #5f6f85;
    font-size: .9rem;
  }
  .design-empty-state {
    min-height: 98px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    color: #6b7a90;
    text-align: center;
  }
  .design-empty-state i {
    font-size: 1.45rem;
    color: #91a3ba;
  }
  .order-items-table input,
  .order-items-table select {
    min-width: 120px;
  }
  .design-search {
    margin-bottom: 8px;
  }
  @media (max-width: 575.98px) {
    .design-selection-heading {
      align-items: flex-start;
      flex-direction: column;
    }
    .design-preview-card {
      grid-template-columns: 82px minmax(0, 1fr);
    }
    .design-preview img {
      width: 82px;
      height: 82px;
    }
  }
</style>

<div class="container">
  <main>
    <div class="py-3 text-center">
      <img class="d-block mx-auto mb-4 system-logo" src="../assets/img/kenan-logo.jpg" alt="Kenan logo">
      <h2>Customer Order Registration</h2>
    </div>

    <?php foreach ($errors as $error): ?>
      <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endforeach; ?>

    <?php if ($success !== ''): ?>
      <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form class="needs-validation" method="post">
      <div class="row g-3">
        <div class="col-sm-4">
          <label class="form-label">Team name</label>
          <input type="text" class="form-control" name="team" required>
        </div>
        <div class="col-sm-4">
          <label class="form-label">Customer name</label>
          <input type="text" class="form-control" name="personname" required>
        </div>
        <div class="col-sm-4">
          <label class="form-label">Customer type</label>
          <select class="form-select" name="customertype">
            <option>VIP</option>
            <option>Agent</option>
            <option>Regular</option>
          </select>
        </div>
        <div class="col-sm-4">
          <label class="form-label">Fabric quality</label>
          <select class="form-select" name="quality">
            <option>Regular</option>
            <option>Premium</option>
          </select>
        </div>
        <div class="col-sm-4">
          <label class="form-label">Order type</label>
          <select class="form-select" name="ordertype">
            <option>Full jersey</option>
            <option>T-shirt</option>
            <option>Pants</option>
            <option>Half zip</option>
            <option>Full tracksuit</option>
            <option>Bag</option>
          </select>
        </div>
        <div class="col-sm-4">
          <label class="form-label">Quantity</label>
          <input type="number" min="1" class="form-control" name="quantity" required>
        </div>
        <div class="col-sm-4">
          <label class="form-label">Neck type</label>
          <select class="form-select" name="necktype">
            <option>Round</option>
            <option>Insert</option>
            <option>V-neck</option>
            <option>Collar</option>
          </select>
        </div>
        <div class="col-sm-4">
          <label class="form-label">Phone</label>
          <input type="text" class="form-control" name="phone">
        </div>
        <div class="col-sm-4">
          <label class="form-label">Optional phone</label>
          <input type="text" class="form-control" name="optionalphone">
        </div>
        <div class="col-sm-4">
          <label class="form-label">Category</label>
          <select class="form-select" name="sponsorname">
            <option value="">Select category</option>
            <?php foreach ($categories as $category): ?>
              <option value="<?php echo htmlspecialchars($category); ?>"><?php echo htmlspecialchars($category); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-sm-4">
          <label class="form-label">Delivery date</label>
          <input type="date" class="form-control" name="deliverydate">
        </div>
        <div class="col-sm-4">
          <label class="form-label">Prepayment</label>
          <input type="number" min="0" step="0.01" class="form-control" name="prepayment">
        </div>
        <div class="col-sm-4">
          <label class="form-label">Outstanding</label>
          <input type="number" min="0" step="0.01" class="form-control" name="outstanding">
        </div>
        <div class="col-sm-4">
          <label class="form-label">Coach clothes count</label>
          <div class="form-control bg-light" id="coachCountDisplay">0</div>
        </div>
        <div class="col-12">
          <label class="form-label">Description <span class="text-muted">(optional)</span></label>
          <textarea class="form-control" name="description" rows="3" placeholder="Add any extra order details"></textarea>
        </div>
        <div class="col-12">
          <section class="design-selection-panel">
            <div class="design-selection-heading">
              <h4>Selected designs</h4>
              <span class="badge text-bg-primary">Front desk design choices</span>
            </div>
            <div class="design-add-tray">
              <span class="text-muted me-1">Add another design:</span>
              <button class="btn btn-sm btn-outline-primary add-design-choice" type="button" data-choice="goal-keeper-choice"><i class="bx bx-plus"></i> Goal keeper</button>
              <button class="btn btn-sm btn-outline-primary add-design-choice" type="button" data-choice="coach-choice"><i class="bx bx-plus"></i> Coach</button>
              <button class="btn btn-sm btn-outline-primary add-design-choice" type="button" data-choice="martial-art-choice"><i class="bx bx-plus"></i> Martial art</button>
              <button class="btn btn-sm btn-outline-primary add-design-choice" type="button" data-choice="religion-choice"><i class="bx bx-plus"></i> Religion</button>
            </div>
          <div class="row g-3">
            <div class="col-md-4">
              <div class="design-option-card">
              <div class="design-option-title"><i class="bx bx-football"></i><span>Players</span></div>
              <input type="search" class="form-control design-search" placeholder="Search players design code" data-target="playersDesignSelect">
              <select class="form-select role-design-select mb-2" id="playersDesignSelect" name="players_design_id" data-preview="playersDesignPreview" required>
                <option value="">Select players design</option>
                <?php foreach ($designs as $design): ?>
                  <option
                    value="<?php echo (int) $design['id']; ?>"
                    data-code="<?php echo htmlspecialchars($design['code_number']); ?>"
                    data-image="<?php echo htmlspecialchars($design['image_path']); ?>"
                    data-best-for="<?php echo htmlspecialchars(str_replace('_', ' ', $design['best_for'])); ?>"
                    data-color="<?php echo htmlspecialchars($design['dominating_color']); ?>"
                    data-secondary-color="<?php echo htmlspecialchars($design['secondary_color'] ?? ''); ?>"
                    data-description="<?php echo htmlspecialchars($design['description'] ?? ''); ?>"
                    <?php echo $selectedPlayersDesignId === (int) $design['id'] ? 'selected' : ''; ?>
                  >
                    <?php echo htmlspecialchars($design['code_number'] . ' - ' . $design['dominating_color'] . (!empty($design['secondary_color']) ? ' / ' . $design['secondary_color'] : '')); ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="design-preview" id="playersDesignPreview">
                <div class="text-muted">Select players design.</div>
              </div>
              </div>
            </div>
            <div class="col-md-4 optional-design-choice is-hidden" id="goal-keeper-choice">
              <div class="design-option-card">
              <div class="design-option-title"><i class="bx bx-shield-quarter"></i><span>Goal keeper</span><button class="design-remove-btn" type="button" data-choice="goal-keeper-choice" aria-label="Remove goal keeper design"><i class="bx bx-x"></i></button></div>
              <input type="search" class="form-control design-search" placeholder="Search goal keeper design code" data-target="goalKeeperDesignSelect">
              <select class="form-select role-design-select mb-2" id="goalKeeperDesignSelect" name="goal_keeper_design_id" data-preview="goalKeeperDesignPreview">
                <option value="">No goal keeper design</option>
                <?php foreach ($designs as $design): ?>
                  <option
                    value="<?php echo (int) $design['id']; ?>"
                    data-code="<?php echo htmlspecialchars($design['code_number']); ?>"
                    data-image="<?php echo htmlspecialchars($design['image_path']); ?>"
                    data-best-for="<?php echo htmlspecialchars(str_replace('_', ' ', $design['best_for'])); ?>"
                    data-color="<?php echo htmlspecialchars($design['dominating_color']); ?>"
                    data-secondary-color="<?php echo htmlspecialchars($design['secondary_color'] ?? ''); ?>"
                    data-description="<?php echo htmlspecialchars($design['description'] ?? ''); ?>"
                    <?php echo $selectedGoalKeeperDesignId === (int) $design['id'] ? 'selected' : ''; ?>
                  >
                    <?php echo htmlspecialchars($design['code_number'] . ' - ' . $design['dominating_color'] . (!empty($design['secondary_color']) ? ' / ' . $design['secondary_color'] : '')); ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="design-preview" id="goalKeeperDesignPreview">
                <div class="text-muted">Optional goal keeper design.</div>
              </div>
              </div>
            </div>
            <div class="col-md-4 optional-design-choice is-hidden" id="coach-choice">
              <div class="design-option-card">
              <div class="design-option-title"><i class="bx bx-user-voice"></i><span>Coach</span><button class="design-remove-btn" type="button" data-choice="coach-choice" aria-label="Remove coach design"><i class="bx bx-x"></i></button></div>
              <input type="search" class="form-control design-search" placeholder="Search coach design code" data-target="coachDesignSelect">
              <select class="form-select role-design-select mb-2" id="coachDesignSelect" name="coach_design_id" data-preview="coachDesignPreview">
                <option value="">No coach design</option>
                <?php foreach ($designs as $design): ?>
                  <option
                    value="<?php echo (int) $design['id']; ?>"
                    data-code="<?php echo htmlspecialchars($design['code_number']); ?>"
                    data-image="<?php echo htmlspecialchars($design['image_path']); ?>"
                    data-best-for="<?php echo htmlspecialchars(str_replace('_', ' ', $design['best_for'])); ?>"
                    data-color="<?php echo htmlspecialchars($design['dominating_color']); ?>"
                    data-secondary-color="<?php echo htmlspecialchars($design['secondary_color'] ?? ''); ?>"
                    data-description="<?php echo htmlspecialchars($design['description'] ?? ''); ?>"
                    <?php echo $selectedCoachDesignId === (int) $design['id'] ? 'selected' : ''; ?>
                  >
                    <?php echo htmlspecialchars($design['code_number'] . ' - ' . $design['dominating_color'] . (!empty($design['secondary_color']) ? ' / ' . $design['secondary_color'] : '')); ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="design-preview" id="coachDesignPreview">
                <div class="text-muted">Optional coach design.</div>
              </div>
              </div>
            </div>
            <div class="col-md-4 optional-design-choice is-hidden" id="martial-art-choice">
              <div class="design-option-card">
              <div class="design-option-title"><i class="bx bx-run"></i><span>Martial art</span><button class="design-remove-btn" type="button" data-choice="martial-art-choice" aria-label="Remove martial art design"><i class="bx bx-x"></i></button></div>
              <input type="search" class="form-control design-search" placeholder="Search martial art design code" data-target="martialArtDesignSelect">
              <select class="form-select role-design-select mb-2" id="martialArtDesignSelect" name="martial_art_design_id" data-preview="martialArtDesignPreview">
                <option value="">No martial art design</option>
                <?php foreach ($designs as $design): ?>
                  <option
                    value="<?php echo (int) $design['id']; ?>"
                    data-code="<?php echo htmlspecialchars($design['code_number']); ?>"
                    data-image="<?php echo htmlspecialchars($design['image_path']); ?>"
                    data-best-for="<?php echo htmlspecialchars(str_replace('_', ' ', $design['best_for'])); ?>"
                    data-color="<?php echo htmlspecialchars($design['dominating_color']); ?>"
                    data-secondary-color="<?php echo htmlspecialchars($design['secondary_color'] ?? ''); ?>"
                    data-description="<?php echo htmlspecialchars($design['description'] ?? ''); ?>"
                    <?php echo $selectedMartialArtDesignId === (int) $design['id'] ? 'selected' : ''; ?>
                  >
                    <?php echo htmlspecialchars($design['code_number'] . ' - ' . $design['dominating_color'] . (!empty($design['secondary_color']) ? ' / ' . $design['secondary_color'] : '')); ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="design-preview" id="martialArtDesignPreview">
                <div class="text-muted">Optional martial art design.</div>
              </div>
              </div>
            </div>
            <div class="col-md-4 optional-design-choice is-hidden" id="religion-choice">
              <div class="design-option-card">
              <div class="design-option-title"><i class="bx bx-building-house"></i><span>Religion</span><button class="design-remove-btn" type="button" data-choice="religion-choice" aria-label="Remove religion design"><i class="bx bx-x"></i></button></div>
              <input type="search" class="form-control design-search" placeholder="Search religion design code" data-target="churchDesignSelect">
              <select class="form-select role-design-select mb-2" id="churchDesignSelect" name="church_design_id" data-preview="churchDesignPreview">
                <option value="">No religion design</option>
                <?php foreach ($designs as $design): ?>
                  <option
                    value="<?php echo (int) $design['id']; ?>"
                    data-code="<?php echo htmlspecialchars($design['code_number']); ?>"
                    data-image="<?php echo htmlspecialchars($design['image_path']); ?>"
                    data-best-for="<?php echo htmlspecialchars(str_replace('_', ' ', $design['best_for'])); ?>"
                    data-color="<?php echo htmlspecialchars($design['dominating_color']); ?>"
                    data-secondary-color="<?php echo htmlspecialchars($design['secondary_color'] ?? ''); ?>"
                    data-description="<?php echo htmlspecialchars($design['description'] ?? ''); ?>"
                    <?php echo $selectedChurchDesignId === (int) $design['id'] ? 'selected' : ''; ?>
                  >
                    <?php echo htmlspecialchars($design['code_number'] . ' - ' . $design['dominating_color'] . (!empty($design['secondary_color']) ? ' / ' . $design['secondary_color'] : '')); ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="design-preview" id="churchDesignPreview">
                <div class="text-muted">Optional religion design.</div>
              </div>
              </div>
            </div>
          </div>
          </section>
        </div>
      </div>

      <hr class="my-4">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h4 class="mb-0">Order item table</h4>
        <span class="text-muted">Rows are created from quantity.</span>
      </div>
      <div class="table-responsive">
        <table class="table table-bordered align-middle order-items-table">
          <thead class="table-light">
            <tr>
              <th style="width: 70px;">ተራ ቁጥር</th>
              <th>የጀርባ ላይ ጽሁፍ(Back text)</th>
              <th>ቁጥር(No)</th>
              <th>ሳይዝ(size)</th>
              <th>type(coach,players or goal keeper)</th>
            </tr>
          </thead>
          <tbody id="orderItemsBody">
            <tr>
              <td colspan="5" class="text-center text-muted py-4">Enter quantity to create rows.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <hr class="my-4">
      <button class="w-50 btn btn-lg btn-dark" type="submit">Register order</button>
    </form>
  </main>
</div>

<script>
  const quantityInput = document.querySelector('input[name="quantity"]');
  const orderItemsBody = document.getElementById('orderItemsBody');
  const roleDesignSelects = document.querySelectorAll('.role-design-select');
  const designSearches = document.querySelectorAll('.design-search');
  const optionalDesignChoices = document.querySelectorAll('.optional-design-choice');
  const addDesignButtons = document.querySelectorAll('.add-design-choice');
  const removeDesignButtons = document.querySelectorAll('.design-remove-btn');

  function itemRow(index) {
    return `
      <tr>
        <td class="text-center">${index}</td>
        <td><input type="text" class="form-control" name="item_back_text[]" placeholder="Back text" required></td>
        <td><input type="text" class="form-control" name="item_number[]" placeholder="${index}" required></td>
        <td>
          <select class="form-select" name="item_size[]" required>
            <option value="">Select</option>
            <option>XS</option>
            <option>S</option>
            <option>M</option>
            <option>L</option>
            <option>XL</option>
            <option>XXL</option>
            <option>XXXL</option>
          </select>
        </td>
        <td>
          <select class="form-select item-type-select" name="item_type[]" required>
            <option value="">Select</option>
            <option value="coach">Coach</option>
            <option value="players">Players</option>
            <option value="goal_keeper">Goal keeper</option>
          </select>
        </td>
      </tr>
    `;
  }

  function buildOrderRows() {
    const quantity = Math.max(0, parseInt(quantityInput.value || '0', 10));
    if (!quantity) {
      orderItemsBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Enter quantity to create rows.</td></tr>';
      return;
    }

    let rows = '';
    for (let i = 1; i <= quantity; i++) {
      rows += itemRow(i);
    }
    orderItemsBody.innerHTML = rows;
    updateCoachCount();
  }

  function updateCoachCount() {
    const count = document.querySelectorAll('.item-type-select option[value="coach"]:checked').length;
    document.getElementById('coachCountDisplay').textContent = count;
  }

  function escapeHTML(value) {
    return String(value || '').replace(/[&<>"']/g, character => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#039;',
    }[character]));
  }

  function updateDesignPreview(select) {
    const preview = document.getElementById(select.dataset.preview);
    const option = select.selectedOptions[0];
    if (!option || !option.value) {
      preview.classList.remove('is-selected');
      preview.innerHTML = `
        <div class="design-empty-state">
          <i class="bx bx-image-add"></i>
          <span>No design selected</span>
        </div>
      `;
      return;
    }

    const image = escapeHTML(option.dataset.image);
    const code = escapeHTML(option.dataset.code);
    const bestFor = escapeHTML(option.dataset.bestFor);
    const color = escapeHTML(option.dataset.color);
    const secondaryColor = escapeHTML(option.dataset.secondaryColor);
    const description = escapeHTML(option.dataset.description);

    preview.classList.add('is-selected');
    preview.innerHTML = `
      <div class="design-preview-card">
        <img src="${image}" alt="Design ${code}">
        <div>
          <div class="design-code">${code}</div>
          <div class="design-meta">${bestFor}</div>
          <div class="design-meta">${color}${secondaryColor ? ' / ' + secondaryColor : ''}</div>
          ${description ? `<div class="small mt-1">${description}</div>` : ''}
        </div>
      </div>
    `;
  }

  function setDesignChoiceVisible(choiceId, isVisible) {
    const choice = document.getElementById(choiceId);
    if (!choice) {
      return;
    }

    choice.classList.toggle('is-hidden', !isVisible);
    const addButton = document.querySelector(`.add-design-choice[data-choice="${choiceId}"]`);
    if (addButton) {
      addButton.classList.toggle('d-none', isVisible);
    }
  }

  function clearDesignChoice(choiceId) {
    const choice = document.getElementById(choiceId);
    if (!choice) {
      return;
    }

    const searchInput = choice.querySelector('.design-search');
    const select = choice.querySelector('.role-design-select');
    if (searchInput) {
      searchInput.value = '';
    }
    if (select) {
      select.value = '';
      Array.from(select.options).forEach(option => {
        option.hidden = false;
      });
      updateDesignPreview(select);
    }
    setDesignChoiceVisible(choiceId, false);
  }

  function showSelectedOptionalDesignChoices() {
    optionalDesignChoices.forEach(choice => {
      const select = choice.querySelector('.role-design-select');
      setDesignChoiceVisible(choice.id, Boolean(select && select.value));
    });
  }

  quantityInput.addEventListener('input', buildOrderRows);
  orderItemsBody.addEventListener('change', event => {
    if (event.target.classList.contains('item-type-select')) {
      updateCoachCount();
    }
  });
  roleDesignSelects.forEach(select => {
    select.addEventListener('change', () => {
      updateDesignPreview(select);
    });
    updateDesignPreview(select);
  });
  addDesignButtons.forEach(button => {
    button.addEventListener('click', () => {
      setDesignChoiceVisible(button.dataset.choice, true);
    });
  });
  removeDesignButtons.forEach(button => {
    button.addEventListener('click', () => {
      clearDesignChoice(button.dataset.choice);
    });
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
  showSelectedOptionalDesignChoices();
  buildOrderRows();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
