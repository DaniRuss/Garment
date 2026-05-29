<?php
require_once __DIR__ . '/../includes/auth.php';

// Page-specific require_role(...) should remain below if the page already has it.
require_role(['admin', 'owner', 'front_desk', 'graphics_design', 'cut', 'sublimation_printing', 'heat_press', 'sewing']);


include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
function ensure_staff_requests_table()
{
    global $conn;

    $conn->query('
        CREATE TABLE IF NOT EXISTS staff_requests (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            requested_by INT UNSIGNED NOT NULL,
            request_type VARCHAR(80) NOT NULL,
            details TEXT NOT NULL,
            response TEXT NULL,
            responded_by INT UNSIGNED NULL,
            status ENUM("open","responded") NOT NULL DEFAULT "open",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            responded_at DATETIME NULL,
            INDEX idx_staff_requests_requested_by (requested_by),
            INDEX idx_staff_requests_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ');
}

ensure_staff_requests_table();


$user = current_user();
$isResponder = has_role(['admin', 'owner']);
$errors = [];
$success = '';
$requestTypes = [
    'machine_maintenance' => 'Machine maintenance',
    'stock_issue' => 'Stock issue',
    'material_request' => 'Material request',
    'supply_issue' => 'Supply issue',
    'workplace_issue' => 'Workplace issue',
    'other' => 'Other',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_request') {
        if ($isResponder) {
            $errors[] = 'Admin and owner can respond to requests, not submit staff requests.';
        } else {
            $requestType = $_POST['request_type'] ?? '';
            $details = trim($_POST['details'] ?? '');

            if (!isset($requestTypes[$requestType])) {
                $errors[] = 'Please select a valid request type.';
            }

            if ($details === '') {
                $errors[] = 'Please write the request detail.';
            }

            if (!$errors) {
                $existingStmt = $conn->prepare('
                    SELECT id, status
                    FROM staff_requests
                    WHERE requested_by = ? AND request_type = ? AND details = ?
                    ORDER BY created_at DESC
                    LIMIT 1
                ');
                $existingStmt->bind_param('iss', $user['id'], $requestType, $details);
                $existingStmt->execute();
                $existingRequest = $existingStmt->get_result()->fetch_assoc();

                if ($existingRequest) {
                    $success = ($existingRequest['status'] ?? '') === 'responded'
                        ? 'This request already has a response below.'
                        : 'This request is already open below.';
                } else {
                $stmt = $conn->prepare('
                    INSERT INTO staff_requests (requested_by, request_type, details)
                    VALUES (?, ?, ?)
                ');
                $stmt->bind_param('iss', $user['id'], $requestType, $details);
                if ($stmt->execute()) {
                    log_activity('Submitted request', 'Submitted ' . $requestTypes[$requestType] . ' request.', 'staff_request', $stmt->insert_id);
                    $success = 'Request sent to owner and admin.';
                } else {
                    $errors[] = 'Request could not be sent: ' . $conn->error;
                }
                }
            }
        }
    } elseif ($action === 'respond_request') {
        if (!$isResponder) {
            $errors[] = 'Only admin or owner can respond to requests.';
        } else {
            $requestId = (int) ($_POST['request_id'] ?? 0);
            $response = trim($_POST['response'] ?? '');

            if ($requestId < 1) {
                $errors[] = 'Invalid request selected.';
            }

            if ($response === '') {
                $errors[] = 'Please write a response.';
            }

            if (!$errors) {
                $requestStmt = $conn->prepare('SELECT requested_by, request_type, details FROM staff_requests WHERE id = ? LIMIT 1');
                $requestStmt->bind_param('i', $requestId);
                $requestStmt->execute();
                $requestRow = $requestStmt->get_result()->fetch_assoc();

                $stmt = $conn->prepare('
                    UPDATE staff_requests
                    SET response = ?, responded_by = ?, status = "responded", responded_at = NOW()
                    WHERE id = ?
                ');
                $stmt->bind_param('sii', $response, $user['id'], $requestId);
                $stmt->execute();

                if ($stmt->affected_rows > 0) {
                    if ($requestRow) {
                        $duplicateStmt = $conn->prepare('
                            UPDATE staff_requests
                            SET response = ?, responded_by = ?, status = "responded", responded_at = NOW()
                            WHERE requested_by = ? AND request_type = ? AND details = ? AND status = "open"
                        ');
                        $duplicateStmt->bind_param('siiss', $response, $user['id'], $requestRow['requested_by'], $requestRow['request_type'], $requestRow['details']);
                        $duplicateStmt->execute();
                    }
                    log_activity('Responded to request', 'Responded to staff request.', 'staff_request', $requestId);
                    $success = 'Response saved.';
                } else {
                    $errors[] = 'Response could not be saved.';
                }
            }
        }
    }
}

$requests = [];
if ($isResponder) {
    $result = $conn->query('
        SELECT staff_requests.*, requester.full_name AS requester_name, requester.role AS requester_role, responder.full_name AS responder_name
        FROM staff_requests
        LEFT JOIN users AS requester ON requester.id = staff_requests.requested_by
        LEFT JOIN users AS responder ON responder.id = staff_requests.responded_by
        ORDER BY FIELD(staff_requests.status, "open", "responded"), staff_requests.created_at DESC
    ');
} else {
    $stmt = $conn->prepare('
        SELECT staff_requests.*, requester.full_name AS requester_name, requester.role AS requester_role, responder.full_name AS responder_name
        FROM staff_requests
        LEFT JOIN users AS requester ON requester.id = staff_requests.requested_by
        LEFT JOIN users AS responder ON responder.id = staff_requests.responded_by
        WHERE staff_requests.requested_by = ?
        ORDER BY staff_requests.created_at DESC
    ');
    $stmt->bind_param('i', $user['id']);
    $stmt->execute();
    $result = $stmt->get_result();
}

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $requests[] = $row;
    }
}

if (!$isResponder) {
    $mergedRequests = [];
    $requestIndexByContent = [];
    foreach ($requests as $request) {
        $key = ($request['request_type'] ?? '') . "\n" . ($request['details'] ?? '');
        if (!isset($requestIndexByContent[$key])) {
            $requestIndexByContent[$key] = count($mergedRequests);
            $mergedRequests[] = $request;
            continue;
        }

        $index = $requestIndexByContent[$key];
        if (($mergedRequests[$index]['status'] ?? '') !== 'responded' && ($request['status'] ?? '') === 'responded') {
            $mergedRequests[$index]['status'] = 'responded';
            $mergedRequests[$index]['response'] = $request['response'];
            $mergedRequests[$index]['responded_by'] = $request['responded_by'];
            $mergedRequests[$index]['responder_name'] = $request['responder_name'];
            $mergedRequests[$index]['responded_at'] = $request['responded_at'];
        }
    }
    $requests = $mergedRequests;
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
  <div>
    <h2 class="fw-bold mb-1">Requests</h2>
    <p class="text-muted mb-0"><?php echo $isResponder ? 'Review staff requests and send responses.' : 'Send requests to owner and admin, then view their response here.'; ?></p>
  </div>
</div>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<?php if ($success !== ''): ?>
  <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<?php if (!$isResponder): ?>
  <div class="card mb-4">
    <div class="card-body">
      <h4 class="fw-bold mb-3">New Request</h4>
      <form method="post" class="row g-3">
        <input type="hidden" name="action" value="create_request">
        <div class="col-md-4">
          <label class="form-label">Request type</label>
          <select class="form-select" name="request_type" required>
            <option value="">Select type</option>
            <?php foreach ($requestTypes as $value => $label): ?>
              <option value="<?php echo htmlspecialchars($value); ?>"><?php echo htmlspecialchars($label); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Request detail</label>
          <textarea class="form-control" name="details" rows="5" required></textarea>
        </div>
        <div class="col-12">
          <button class="btn btn-dark" type="submit">Send request</button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<div class="table-responsive">
  <table class="table table-hover table-striped align-middle">
    <thead>
      <tr>
        <th>#</th>
        <?php if ($isResponder): ?><th>Requested by</th><?php endif; ?>
        <th>Type</th>
        <th>Request and response</th>
        <th>Status</th>
        <th>Created</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($requests as $request): ?>
        <tr class="<?php echo ($request['status'] ?? '') === 'responded' ? 'table-success' : ''; ?>">
          <td><?php echo (int) $request['id']; ?></td>
          <?php if ($isResponder): ?>
            <td>
              <?php echo htmlspecialchars($request['requester_name'] ?? '-'); ?>
              <span class="d-block small text-muted"><?php echo htmlspecialchars(str_replace('_', ' ', $request['requester_role'] ?? '')); ?></span>
            </td>
          <?php endif; ?>
          <td><?php echo htmlspecialchars($requestTypes[$request['request_type']] ?? str_replace('_', ' ', $request['request_type'])); ?></td>
          <td style="min-width: 360px;">
            <div class="fw-semibold mb-1">Request</div>
            <div class="mb-3"><?php echo nl2br(htmlspecialchars($request['details'])); ?></div>
            <div class="fw-semibold mb-1">Response</div>
            <?php if ($isResponder && ($request['status'] ?? '') === 'open'): ?>
              <form method="post" class="d-flex flex-column gap-2">
                <input type="hidden" name="action" value="respond_request">
                <input type="hidden" name="request_id" value="<?php echo (int) $request['id']; ?>">
                <textarea class="form-control" name="response" rows="3" required></textarea>
                <button class="btn btn-sm btn-dark align-self-start" type="submit">Send response</button>
              </form>
            <?php elseif (!empty($request['response'])): ?>
              <?php echo nl2br(htmlspecialchars($request['response'])); ?>
              <span class="d-block small text-muted">
                <?php echo htmlspecialchars($request['responder_name'] ?? 'Admin/Owner'); ?>
                <?php if (!empty($request['responded_at'])): ?>
                  - <?php echo htmlspecialchars($request['responded_at']); ?>
                <?php endif; ?>
              </span>
            <?php else: ?>
              <span class="text-muted">Waiting for response.</span>
            <?php endif; ?>
          </td>
          <td><span class="badge <?php echo ($request['status'] ?? '') === 'responded' ? 'text-bg-success' : 'text-bg-warning'; ?>"><?php echo htmlspecialchars($request['status']); ?></span></td>
          <td><?php echo htmlspecialchars($request['created_at']); ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$requests): ?>
        <tr><td colspan="<?php echo $isResponder ? 6 : 5; ?>" class="text-center text-muted py-4">No requests yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
