<?php
require_once __DIR__ . '/../includes/auth.php';

// Page-specific require_role(...) should remain below if the page already has it.
require_role(['admin', 'owner', 'front_desk', 'graphics_design', 'cut', 'sublimation_printing', 'heat_press', 'sewing']);



include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
ensure_order_shipped_at_column();

$errors = [];
$success = '';
$orderId = (int) ($_GET['id'] ?? 0);
if ($orderId < 1) {
    http_response_code(404);
    echo '<div class="alert alert-danger">Order not found.</div>';
    include 'includes/footer.php';
    exit;
}

$stmt = $conn->prepare('
    SELECT
        orders.*,
        player_designs.code_number AS design_code,
        player_designs.best_for AS design_best_for,
        player_designs.dominating_color AS design_color,
        player_designs.secondary_color AS design_secondary_color,
        player_designs.image_path AS design_image,
        player_designs.description AS design_description,
        goal_keeper_designs.code_number AS goal_keeper_design_code,
        goal_keeper_designs.best_for AS goal_keeper_design_best_for,
        goal_keeper_designs.dominating_color AS goal_keeper_design_color,
        goal_keeper_designs.secondary_color AS goal_keeper_design_secondary_color,
        goal_keeper_designs.image_path AS goal_keeper_design_image,
        goal_keeper_designs.description AS goal_keeper_design_description,
        coach_designs.code_number AS coach_design_code,
        coach_designs.best_for AS coach_design_best_for,
        coach_designs.dominating_color AS coach_design_color,
        coach_designs.secondary_color AS coach_design_secondary_color,
        coach_designs.image_path AS coach_design_image,
        coach_designs.description AS coach_design_description,
        martial_art_designs.code_number AS martial_art_design_code,
        martial_art_designs.best_for AS martial_art_design_best_for,
        martial_art_designs.dominating_color AS martial_art_design_color,
        martial_art_designs.secondary_color AS martial_art_design_secondary_color,
        martial_art_designs.image_path AS martial_art_design_image,
        martial_art_designs.description AS martial_art_design_description,
        church_designs.code_number AS church_design_code,
        church_designs.best_for AS church_design_best_for,
        church_designs.dominating_color AS church_design_color,
        church_designs.secondary_color AS church_design_secondary_color,
        church_designs.image_path AS church_design_image,
        church_designs.description AS church_design_description,
        users.full_name AS registered_by_name
    FROM orders
    LEFT JOIN designs AS player_designs ON player_designs.id = orders.design_id
    LEFT JOIN designs AS goal_keeper_designs ON goal_keeper_designs.id = orders.goal_keeper_design_id
    LEFT JOIN designs AS coach_designs ON coach_designs.id = orders.coach_design_id
    LEFT JOIN designs AS martial_art_designs ON martial_art_designs.id = orders.martial_art_design_id
    LEFT JOIN designs AS church_designs ON church_designs.id = orders.church_design_id
    LEFT JOIN users ON users.id = orders.registered_by
    WHERE orders.id = ?
    LIMIT 1
');
$stmt->bind_param('i', $orderId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    http_response_code(404);
    echo '<div class="alert alert-danger">Order not found.</div>';
    include 'includes/footer.php';
    exit;
}

$accessStmt = $conn->prepare('
    SELECT
        COUNT(*) AS total_items,
        SUM(CASE WHEN print_status = "printed" THEN 1 ELSE 0 END) AS printed_items,
        SUM(CASE WHEN heat_press_status = "done" THEN 1 ELSE 0 END) AS heat_done_items
    FROM order_items
    WHERE order_id = ?
');
$accessStmt->bind_param('i', $orderId);
$accessStmt->execute();
$workflowAccess = $accessStmt->get_result()->fetch_assoc() ?: ['total_items' => 0, 'printed_items' => 0, 'heat_done_items' => 0];
$workflowTotalItems = (int) ($workflowAccess['total_items'] ?? 0);
$workflowPrintedItems = (int) ($workflowAccess['printed_items'] ?? 0);
$workflowHeatDoneItems = (int) ($workflowAccess['heat_done_items'] ?? 0);
$heatPressWorkflowReady = in_array($order['status'], ['cut', 'done', 'payed', 'shipped'], true)
    && $workflowTotalItems > 0
    && ($workflowPrintedItems >= $workflowTotalItems || $workflowHeatDoneItems > 0);
$canViewCustomerPhones = has_role(['admin', 'owner', 'front_desk', 'graphics_design']);
$remarksEnabled = remarks_enabled();
$canUpdateWorkflow = $order['status'] !== 'shipped';

if (has_role('sewing') && ($workflowTotalItems < 1 || $workflowHeatDoneItems < 1)) {
    http_response_code(403);
    echo '<div class="alert alert-danger">This order is not ready for sewing.</div>';
    include 'includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_design_done') {
    if (!has_role(['admin', 'graphics_design'])) {
        $errors[] = 'Only admin or graphics design user can mark design as done.';
    } elseif ($order['status'] !== 'new') {
        $errors[] = 'Design could not be marked done. This order has already moved forward.';
    } else {
        $designStmt = $conn->prepare('UPDATE orders SET status = "in_progress" WHERE id = ? AND status = "new"');
        $designStmt->bind_param('i', $orderId);
        $designStmt->execute();

        if ($designStmt->affected_rows > 0) {
            $order['status'] = 'in_progress';
            log_activity('Marked design done', 'Graphics design marked order ready for cutting.', 'order', $orderId);
            create_order_update_notifications(
                $orderId,
                'Order #' . $orderId . ' design is done and ready for cutting.',
                ['admin', 'owner', 'front_desk', 'cut']
            );
            $success = 'Design marked Done. Order sent to cut queue.';
        } else {
            $errors[] = 'Design could not be marked done. This order has already moved forward.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_cut') {
    if (!has_role(['admin', 'cut'])) {
        $errors[] = 'Only admin or cut user can mark cutting as done.';
    } elseif ($order['status'] !== 'in_progress') {
        $errors[] = 'Order could not be marked as Cut. Design must be done first.';
    } else {
        $cutStmt = $conn->prepare('UPDATE orders SET status = "cut" WHERE id = ? AND status = "in_progress"');
        $cutStmt->bind_param('i', $orderId);
        $cutStmt->execute();

        if ($cutStmt->affected_rows > 0) {
            $order['status'] = 'cut';
            log_activity('Marked order cut', 'Order marked as cut from order detail.', 'order', $orderId);
            $success = 'Order marked as Cut.';
        } else {
            $errors[] = 'Order could not be marked as Cut. Design must be done first.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['save_print_remarks', 'mark_printed'], true)) {
    if (!has_role(['admin', 'sublimation_printing'])) {
        $errors[] = 'Only admin or sublimation printing user can update printing status.';
    } elseif (!$canUpdateWorkflow) {
        $errors[] = 'Shipped orders cannot be updated.';
    } else {
        $printRemarks = $remarksEnabled ? ($_POST['print_remark'] ?? []) : [];
        $saveRemarkStmt = $conn->prepare('
            UPDATE order_items
            SET
                sublimation_remark = ?,
                print_status = CASE
                    WHEN ? <> "" THEN "remark"
                    WHEN print_status = "remark" THEN "pending"
                    ELSE print_status
                END
            WHERE id = ? AND order_id = ?
        ');

        foreach ($printRemarks as $itemId => $printRemark) {
            $itemId = (int) $itemId;
            $printRemark = trim($printRemark);
            $saveRemarkStmt->bind_param('ssii', $printRemark, $printRemark, $itemId, $orderId);
            $saveRemarkStmt->execute();
        }

        if (($_POST['action'] ?? '') === 'mark_printed') {
            $printedStmt = $conn->prepare('
                UPDATE order_items
                SET print_status = "printed"
                WHERE order_id = ?
                    AND (sublimation_remark IS NULL OR sublimation_remark = "")
            ');
            $printedStmt->bind_param('i', $orderId);
            $printedStmt->execute();
            log_activity('Marked order printed', 'Printable rows marked as printed from order detail.', 'order', $orderId);
            $success = $remarksEnabled
                ? 'Printable rows marked as Printed. Rows with remarks were saved and sent back to front desk.'
                : 'Printable rows marked as Printed.';
        } else {
            log_activity('Saved printing remarks', 'Sublimation printing remarks updated.', 'order', $orderId);
            $success = 'Printing remarks saved.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'note_print_remark') {
    if (!$remarksEnabled) {
        $errors[] = 'Remarks are currently hidden.';
    } elseif (!has_role(['admin', 'front_desk', 'graphics_design'])) {
        $errors[] = 'Only front desk or graphics design can note printing remarks.';
    } else {
        $itemId = (int) ($_POST['item_id'] ?? 0);
        $noteStmt = $conn->prepare('
            UPDATE order_items
            SET print_status = "noted"
            WHERE id = ? AND order_id = ? AND print_status = "remark"
        ');
        $noteStmt->bind_param('ii', $itemId, $orderId);
        $noteStmt->execute();

        if ($noteStmt->affected_rows > 0) {
            log_activity('Noted printing remark', 'Printing remark noted from order detail.', 'order_item', $itemId);
            $success = 'Printing remark noted. Sublimation printing can now print it.';
        } else {
            $errors[] = 'Printing remark could not be noted. It may already be handled.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['save_heat_remarks', 'mark_heat_done'], true)) {
    if (!has_role(['admin', 'heat_press'])) {
        $errors[] = 'Only admin or heat press user can update heat press status.';
    } elseif (!$canUpdateWorkflow) {
        $errors[] = 'Shipped orders cannot be updated.';
    } elseif (has_role('heat_press') && !$heatPressWorkflowReady) {
        $errors[] = 'This order is not ready for heat press.';
    } else {
        $heatRemarks = $remarksEnabled ? ($_POST['heat_press_remark'] ?? []) : [];
        $heatStmt = $conn->prepare('
            UPDATE order_items
            SET
                heat_press_remark = ?,
                heat_press_status = CASE
                    WHEN ? <> "" THEN "remark"
                    WHEN heat_press_status IN ("remark", "noted") THEN "pending"
                    ELSE heat_press_status
                END
            WHERE id = ? AND order_id = ?
        ');
        foreach ($heatRemarks as $itemId => $remark) {
            $itemId = (int) $itemId;
            $remark = trim($remark);
            $heatStmt->bind_param('ssii', $remark, $remark, $itemId, $orderId);
            $heatStmt->execute();
        }

        if (($_POST['action'] ?? '') === 'mark_heat_done') {
            $doneStmt = $conn->prepare('
                UPDATE order_items
                SET heat_press_status = "done", heat_press_done_at = NOW()
                WHERE order_id = ?
                    AND print_status = "printed"
                    AND (heat_press_remark IS NULL OR heat_press_remark = "")
            ');
            $doneStmt->bind_param('i', $orderId);
            $doneStmt->execute();
            log_activity('Marked heat press done', 'Heat press rows marked done.', 'order', $orderId);
            $success = $remarksEnabled
                ? 'Heat press rows without remarks marked as done. Rows with remarks were saved and sent back.'
                : 'Ready heat press rows marked done.';
        } else {
            $success = 'Heat press remarks saved.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_sewing') {
    if (!has_role(['admin', 'sewing'])) {
        $errors[] = 'Only admin or sewing user can update sewing status.';
    } elseif (!$canUpdateWorkflow) {
        $errors[] = 'Shipped orders cannot be updated.';
    } else {
        $sewingRemarks = $remarksEnabled ? ($_POST['sewing_remark'] ?? []) : [];
        $doneItemId = (int) ($_POST['done_item_id'] ?? 0);
        $sewingStmt = $conn->prepare('
            UPDATE order_items
            SET
                sewing_remark = ?,
                sewing_status = CASE
                    WHEN ? <> "" THEN "remark"
                    WHEN sewing_status IN ("remark", "noted") THEN "pending"
                    ELSE sewing_status
                END,
                sewing_remark_at = CASE WHEN ? <> "" THEN COALESCE(sewing_remark_at, NOW()) ELSE sewing_remark_at END
            WHERE id = ? AND order_id = ?
        ');
        foreach ($sewingRemarks as $itemId => $remark) {
            $itemId = (int) $itemId;
            $remark = trim($remark);
            $sewingStmt->bind_param('sssii', $remark, $remark, $remark, $itemId, $orderId);
            $sewingStmt->execute();
        }

        if ($doneItemId > 0) {
            $doneStmt = $conn->prepare('
                UPDATE order_items
                SET sewing_status = "done", sewing_done_at = NOW()
                WHERE id = ?
                    AND order_id = ?
                    AND heat_press_status = "done"
                    AND (sewing_remark IS NULL OR sewing_remark = "")
            ');
            $doneStmt->bind_param('ii', $doneItemId, $orderId);
            $doneStmt->execute();
            if ($remarksEnabled) {
                $success = $doneStmt->affected_rows > 0 ? 'Sewing row marked done. Remarks were saved.' : 'Sewing row has a remark and was saved, but was not marked done.';
            } else {
                $success = $doneStmt->affected_rows > 0 ? 'Sewing row marked done.' : 'Sewing row could not be marked done yet.';
            }
        } elseif (isset($_POST['mark_sewing_done_all'])) {
            $checkStmt = $conn->prepare('
                SELECT
                    COUNT(*) AS total_items,
                    SUM(CASE WHEN heat_press_status = "done" THEN 1 ELSE 0 END) AS heat_done_items,
                    SUM(CASE WHEN sewing_remark IS NOT NULL AND sewing_remark <> "" THEN 1 ELSE 0 END) AS sewing_remark_items
                FROM order_items
                WHERE order_id = ?
            ');
            $checkStmt->bind_param('i', $orderId);
            $checkStmt->execute();
            $sewingReady = $checkStmt->get_result()->fetch_assoc();
            $totalItems = (int) ($sewingReady['total_items'] ?? 0);
            $heatDoneItems = (int) ($sewingReady['heat_done_items'] ?? 0);
            $sewingRemarkItems = (int) ($sewingReady['sewing_remark_items'] ?? 0);

            if ($totalItems < 1) {
                $errors[] = 'No order item rows found.';
            } elseif ($heatDoneItems < $totalItems) {
                $errors[] = 'All rows must be heat pressed before sewing can mark the order done.';
            } elseif ($sewingRemarkItems > 0) {
                $errors[] = $remarksEnabled
                    ? 'Remove or resolve all sewing remarks before marking the order done.'
                    : 'Some sewing rows cannot be completed yet.';
            } else {
                $doneAllStmt = $conn->prepare('
                    UPDATE order_items
                    SET sewing_status = "done", sewing_done_at = COALESCE(sewing_done_at, NOW())
                    WHERE order_id = ? AND heat_press_status = "done"
                ');
                $doneAllStmt->bind_param('i', $orderId);
                $doneAllStmt->execute();

                $orderDoneStmt = $conn->prepare('UPDATE orders SET status = "done" WHERE id = ? AND status NOT IN ("payed", "shipped")');
                $orderDoneStmt->bind_param('i', $orderId);
                $orderDoneStmt->execute();
                $order['status'] = 'done';
                log_activity('Marked order done', 'Sewing marked all rows done.', 'order', $orderId);
                $success = 'Order marked Done and sent to front desk.';
            }
        } else {
            $success = $remarksEnabled ? 'Sewing remarks saved.' : 'Sewing update saved.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_paid') {
    if (!has_role(['owner', 'front_desk'])) {
        $errors[] = 'Only owner or front desk can mark payment.';
    } elseif ($order['status'] !== 'done') {
        $errors[] = 'Only done orders can be paid and shipped.';
    } else {
        $payStmt = $conn->prepare('
            UPDATE orders
            SET prepayment = prepayment + outstanding,
                outstanding = 0,
                status = "shipped",
                shipped_at = NOW()
            WHERE id = ? AND status = "done"
        ');
        $payStmt->bind_param('i', $orderId);
        $payStmt->execute();

        if ($payStmt->affected_rows > 0) {
            $order['prepayment'] = (float) $order['prepayment'] + (float) $order['outstanding'];
            $order['outstanding'] = 0;
            $order['status'] = 'shipped';
            $order['shipped_at'] = date('Y-m-d H:i:s');
            log_activity('Marked order shipped', 'Outstanding moved to prepayment and order moved to shipped orders.', 'order', $orderId);
            $success = 'Payment applied. Order moved to shipped orders.';
        } else {
            $errors[] = 'Payment could not be applied.';
        }
    }
}

$itemFilters = [
    'size' => trim($_GET['item_size'] ?? ''),
    'type' => trim($_GET['item_type'] ?? ''),
    'search' => trim($_GET['item_search'] ?? ''),
    'sort' => trim($_GET['item_sort'] ?? 'size'),
    'dir' => strtolower(trim($_GET['item_dir'] ?? 'asc')),
];
$itemTypes = [
    'coach' => 'Coach',
    'players' => 'Players',
    'goal_keeper' => 'Goal keeper',
];
$showHeatPressColumns = has_role(['admin', 'owner', 'front_desk', 'graphics_design', 'heat_press', 'sewing']);

function bind_dynamic_params($stmt, $types, &$params)
{
    if ($types === '') {
        return;
    }

    $refs = [];
    foreach ($params as $key => &$value) {
        $refs[$key] = &$value;
    }
    $stmt->bind_param($types, ...$refs);
}

$itemSizes = [];
$sizeStmt = $conn->prepare('
    SELECT DISTINCT size
    FROM order_items
    WHERE order_id = ? AND size IS NOT NULL AND size <> ""
    ORDER BY
        CASE
            WHEN FIELD(UPPER(size), "XS", "S", "M", "L", "XL", "2XL", "XXL", "3XL", "XXXL", "4XL", "XXXXL", "5XL") = 0 THEN 1
            ELSE 0
        END,
        FIELD(UPPER(size), "XS", "S", "M", "L", "XL", "2XL", "XXL", "3XL", "XXXL", "4XL", "XXXXL", "5XL"),
        size ASC
');
$sizeStmt->bind_param('i', $orderId);
$sizeStmt->execute();
$sizeResult = $sizeStmt->get_result();
while ($row = $sizeResult->fetch_assoc()) {
    $itemSizes[] = $row['size'];
}

$itemWhere = ['order_id = ?'];
$itemParamTypes = 'i';
$itemParams = [$orderId];

if ($itemFilters['size'] !== '') {
    $itemWhere[] = 'size = ?';
    $itemParamTypes .= 's';
    $itemParams[] = $itemFilters['size'];
}

if (isset($itemTypes[$itemFilters['type']])) {
    $itemWhere[] = 'wearer_type = ?';
    $itemParamTypes .= 's';
    $itemParams[] = $itemFilters['type'];
}

if ($itemFilters['search'] !== '' && $remarksEnabled) {
    $itemWhere[] = '(back_text LIKE ? OR jersey_number LIKE ? OR remark LIKE ? OR sublimation_remark LIKE ?)';
    $itemParamTypes .= 'ssss';
    $itemSearchTerm = '%' . $itemFilters['search'] . '%';
    array_push($itemParams, $itemSearchTerm, $itemSearchTerm, $itemSearchTerm, $itemSearchTerm);
} elseif ($itemFilters['search'] !== '') {
    $itemWhere[] = '(back_text LIKE ? OR jersey_number LIKE ?)';
    $itemParamTypes .= 'ss';
    $itemSearchTerm = '%' . $itemFilters['search'] . '%';
    array_push($itemParams, $itemSearchTerm, $itemSearchTerm);
}

$knownSizeSql = 'FIELD(UPPER(size), "XS", "S", "M", "L", "XL", "2XL", "XXL", "3XL", "XXXL", "4XL", "XXXXL", "5XL")';
$itemSortOptions = [
    'serial_no' => 'Row number',
    'jersey_number' => 'No',
    'size' => 'Size',
    'wearer_type' => 'Type',
    'back_text' => 'Back text',
    'remark' => 'Remark',
];
$itemSortSql = [
    'serial_no' => 'serial_no %1$s',
    'jersey_number' => 'CASE WHEN jersey_number REGEXP "^[0-9]+$" THEN 0 ELSE 1 END ASC, CAST(jersey_number AS UNSIGNED) %1$s, jersey_number %1$s',
    'size' => 'CASE WHEN ' . $knownSizeSql . ' = 0 THEN 1 ELSE 0 END ASC, ' . $knownSizeSql . ' %1$s, size %1$s',
    'wearer_type' => 'wearer_type %1$s',
    'back_text' => 'back_text %1$s',
    'remark' => 'remark %1$s',
];
if (!$remarksEnabled) {
    unset($itemSortOptions['remark'], $itemSortSql['remark']);
}
$itemSort = isset($itemSortOptions[$itemFilters['sort']]) ? $itemFilters['sort'] : 'size';
$itemDir = $itemFilters['dir'] === 'desc' ? 'DESC' : 'ASC';
$itemOrderSql = sprintf($itemSortSql[$itemSort], $itemDir) . ', serial_no ASC';
$itemFilterActive = $itemFilters['size'] !== '' || isset($itemTypes[$itemFilters['type']]) || $itemFilters['search'] !== '';
$items = [];
$itemStmt = $conn->prepare('
    SELECT *
    FROM order_items
    WHERE ' . implode(' AND ', $itemWhere) . '
    ORDER BY ' . $itemOrderSql . '
');
bind_dynamic_params($itemStmt, $itemParamTypes, $itemParams);
$itemStmt->execute();
$itemResult = $itemStmt->get_result();
while ($row = $itemResult->fetch_assoc()) {
    $items[] = $row;
}

$printSummary = ['total_items' => 0, 'printed_items' => 0, 'remark_items' => 0];
$printSummaryStmt = $conn->prepare('
    SELECT
        COUNT(*) AS total_items,
        SUM(CASE WHEN print_status = "printed" THEN 1 ELSE 0 END) AS printed_items,
        SUM(CASE WHEN print_status = "remark" THEN 1 ELSE 0 END) AS remark_items,
        SUM(CASE WHEN print_status = "noted" THEN 1 ELSE 0 END) AS noted_items,
        SUM(CASE WHEN heat_press_status = "done" THEN 1 ELSE 0 END) AS heat_done_items,
        SUM(CASE WHEN heat_press_status = "remark" THEN 1 ELSE 0 END) AS heat_remark_items,
        SUM(CASE WHEN sewing_status = "done" THEN 1 ELSE 0 END) AS sewing_done_items,
        SUM(CASE WHEN sewing_status = "remark" THEN 1 ELSE 0 END) AS sewing_remark_items
    FROM order_items
    WHERE order_id = ?
');
$printSummaryStmt->bind_param('i', $orderId);
$printSummaryStmt->execute();
$printSummary = $printSummaryStmt->get_result()->fetch_assoc() ?: $printSummary;
$combinedStatusLabel = combined_order_status_label(
    $order['status'],
    (int) ($printSummary['total_items'] ?? 0),
    (int) ($printSummary['printed_items'] ?? 0),
    (int) ($printSummary['remark_items'] ?? 0),
    (int) ($printSummary['noted_items'] ?? 0),
    (int) ($printSummary['heat_done_items'] ?? 0),
    (int) ($printSummary['heat_remark_items'] ?? 0),
    (int) ($printSummary['sewing_done_items'] ?? 0),
    (int) ($printSummary['sewing_remark_items'] ?? 0)
);

$itemSizeSummary = [];
foreach ($items as $item) {
    $size = trim((string) ($item['size'] ?? ''));
    $size = $size === '' ? '-' : $size;
    $itemSizeSummary[$size] = ($itemSizeSummary[$size] ?? 0) + 1;
}

$sizeRank = ['XS', 'S', 'M', 'L', 'XL', '2XL', 'XXL', '3XL', 'XXXL', '4XL', 'XXXXL', '5XL'];
uksort($itemSizeSummary, function ($a, $b) use ($sizeRank) {
    $aRank = array_search(strtoupper($a), $sizeRank, true);
    $bRank = array_search(strtoupper($b), $sizeRank, true);
    $aRank = $aRank === false ? 999 : $aRank;
    $bRank = $bRank === false ? 999 : $bRank;

    if ($aRank !== $bRank) {
        return $aRank <=> $bRank;
    }

    return strcasecmp($a, $b);
});

$images = [];
$imageStmt = $conn->prepare('SELECT * FROM order_images WHERE order_id = ? ORDER BY uploaded_at ASC');
$imageStmt->bind_param('i', $orderId);
$imageStmt->execute();
$imageResult = $imageStmt->get_result();
while ($row = $imageResult->fetch_assoc()) {
    $images[] = $row;
}

function detail_value($value)
{
    return htmlspecialchars((string) ($value === null || $value === '' ? '-' : $value));
}

function detail_workflow_status($value)
{
    if (!remarks_enabled() && in_array($value, ['remark', 'noted'], true)) {
        return 'pending';
    }

    return str_replace('_', ' ', $value ?: 'pending');
}

function item_sort_link($label, $sortKey)
{
    global $orderId, $itemFilters, $itemSort, $itemDir;

    $nextDir = ($itemSort === $sortKey && $itemDir === 'ASC') ? 'desc' : 'asc';
    $indicator = $itemSort === $sortKey ? ($itemDir === 'ASC' ? ' ASC' : ' DESC') : '';
    $class = $itemSort === $sortKey ? 'text-dark fw-bold text-decoration-none' : 'text-dark text-decoration-none';
    $query = [
        'id' => $orderId,
        'item_size' => $itemFilters['size'],
        'item_type' => $itemFilters['type'],
        'item_search' => $itemFilters['search'],
        'item_sort' => $sortKey,
        'item_dir' => $nextDir,
    ];

    return '<a class="' . $class . '" href="order_detail.php?' . htmlspecialchars(http_build_query($query)) . '">' . htmlspecialchars($label . $indicator) . '</a>';
}
?>

<style>
  .order-print-image {
    width: 100%;
    max-height: 360px;
    object-fit: contain;
    background: #f7f8fb;
  }

  @media print {
    @page {
      size: A4 portrait;
      margin: 8mm;
    }

    html,
    body {
      background: #fff !important;
      font-size: 10px;
      margin: 0 !important;
      padding: 0 !important;
    }

    .navbar,
    .sidebar,
    footer,
    .no-print,
    .btn {
      display: none !important;
    }

    .container-fluid,
    .row,
    main {
      position: static !important;
      margin: 0 !important;
      padding: 0 !important;
      width: 100% !important;
      max-width: 100% !important;
      display: block !important;
    }

    .print-surface {
      position: absolute !important;
      top: 0 !important;
      left: 0 !important;
      width: 100% !important;
    }

    .card {
      border: 1px solid #d8dde8 !important;
      box-shadow: none !important;
      break-inside: avoid;
      page-break-inside: avoid;
      margin-bottom: 6px !important;
    }

    .card-body {
      padding: 6px !important;
    }

    .col-lg-8,
    .col-lg-4 {
      display: block !important;
      width: 100% !important;
      max-width: 100% !important;
    }

    h2 {
      font-size: 16px !important;
      margin-bottom: 2px !important;
    }

    h4 {
      font-size: 12px !important;
      margin-bottom: 4px !important;
    }

    .table {
      font-size: 9px;
      margin-bottom: 0 !important;
    }

    .table th,
    .table td {
      padding: 3px 5px !important;
      vertical-align: top !important;
    }

    .order-print-image {
      max-height: 170px !important;
    }

    a {
      color: #111827 !important;
      text-decoration: none !important;
    }
  }
</style>

<div class="print-surface">
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
  <div>
    <a href="<?php echo has_role('cut') ? 'cut_orders.php' : (has_role('sublimation_printing') ? 'print_orders.php' : (has_role('heat_press') ? 'heat_press_orders.php' : (has_role('sewing') ? 'sewing_orders.php' : 'orders.php'))); ?>" class="btn btn-outline-dark btn-sm mb-3 no-print">Back</a>
    <h2 class="fw-bold mb-1">Order #<?php echo (int) $order['id']; ?></h2>
    <p class="text-muted mb-0"><?php echo detail_value($order['team']); ?> - <?php echo detail_value($order['personname']); ?></p>
  </div>
  <div class="d-flex align-items-center gap-2">
    <?php if (has_role(['admin', 'graphics_design']) && $order['status'] === 'new'): ?>
      <form method="post" class="m-0 no-print">
        <input type="hidden" name="action" value="mark_design_done">
        <button type="submit" class="btn btn-dark">Design Done</button>
      </form>
    <?php endif; ?>
    <?php if (has_role(['admin', 'cut']) && $order['status'] === 'in_progress'): ?>
      <form method="post" class="m-0 no-print">
        <input type="hidden" name="action" value="mark_cut">
        <button type="submit" class="btn btn-dark">Cut (Done)</button>
      </form>
    <?php endif; ?>
    <?php if (has_role(['owner', 'front_desk']) && $order['status'] === 'done'): ?>
      <form method="post" class="m-0 no-print">
        <input type="hidden" name="action" value="mark_paid">
        <button type="submit" class="btn btn-success">Pay &amp; Ship</button>
      </form>
    <?php endif; ?>
    <?php if (can_view_order_status()): ?>
      <span class="badge text-bg-dark fs-6"><?php echo detail_value($combinedStatusLabel); ?></span>
    <?php endif; ?>
    <?php if (has_role('front_desk') && can_edit_order_before_printing((int) $order['id'])): ?>
      <a class="btn btn-outline-dark no-print" href="edit_order.php?id=<?php echo (int) $order['id']; ?>">Edit</a>
    <?php endif; ?>
  </div>
</div>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger no-print"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<?php if ($success !== ''): ?>
  <div class="alert alert-success no-print"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card mb-4">
      <div class="card-body">
        <h4 class="fw-bold mb-3">Customer and Order Detail</h4>
        <div class="table-responsive">
          <table class="table table-bordered align-middle">
            <tbody>
              <tr>
                <th>Team</th><td><?php echo detail_value($order['team']); ?></td>
                <th>Customer</th><td><?php echo detail_value($order['personname']); ?></td>
                <th>Customer type</th><td><?php echo detail_value($order['customertype']); ?></td>
              </tr>
              <?php if ($canViewCustomerPhones): ?>
                <tr>
                  <th>Phone</th><td><?php echo detail_value($order['phone']); ?></td>
                  <th>Optional phone</th><td><?php echo detail_value($order['optionalphone']); ?></td>
                  <th>Category</th><td><?php echo detail_value($order['sponsorname']); ?></td>
                </tr>
              <?php else: ?>
                <tr>
                  <th>Category</th><td><?php echo detail_value($order['sponsorname']); ?></td>
                  <th></th><td></td>
                  <th></th><td></td>
                </tr>
              <?php endif; ?>
              <tr>
                <th>Fabric quality</th><td><?php echo detail_value($order['quality']); ?></td>
                <th>Order type</th><td><?php echo detail_value($order['ordertype']); ?></td>
                <th>Neck type</th><td><?php echo detail_value($order['necktype']); ?></td>
              </tr>
              <tr>
                <th>Quantity</th><td><?php echo (int) $order['quantity']; ?></td>
                <th>Coach count</th><td><?php echo (int) $order['coach']; ?></td>
                <?php if (can_view_order_status()): ?>
                  <th>Status</th><td><?php echo detail_value($combinedStatusLabel); ?></td>
                <?php else: ?>
                  <th></th><td></td>
                <?php endif; ?>
              </tr>
              <tr>
                <th>Delivery date</th><td><?php echo detail_value($order['deliverydate']); ?></td>
                <th>Registered by</th><td><?php echo detail_value($order['registered_by_name']); ?></td>
                <th>Registered at</th><td><?php echo detail_value($order['created_at']); ?></td>
              </tr>
              <?php if (has_role('admin')): ?>
                <tr>
                  <th>Prepayment</th><td><?php echo detail_value($order['prepayment']); ?></td>
                  <th>Outstanding</th><td><?php echo detail_value($order['outstanding']); ?></td>
                  <th></th><td></td>
                </tr>
              <?php endif; ?>
              <?php if (($order['status'] ?? '') === 'shipped'): ?>
                <tr>
                  <th>Shipped date</th><td><?php echo detail_value($order['shipped_at'] ?? $order['created_at']); ?></td>
                  <th></th><td></td>
                  <th></th><td></td>
                </tr>
              <?php endif; ?>
              <tr>
                <th>Description</th><td colspan="5"><?php echo nl2br(detail_value($order['description'] ?? '')); ?></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
          <h4 class="fw-bold mb-0">Order Item Table</h4>
          <span class="text-muted small no-print"><?php echo count($items); ?> item(s) shown</span>
        </div>
        <form method="get" class="row g-2 align-items-end mb-3 no-print">
          <input type="hidden" name="id" value="<?php echo (int) $orderId; ?>">
          <div class="col-md-2">
            <label class="form-label">Size</label>
            <select class="form-select" name="item_size">
              <option value="">All sizes</option>
              <?php foreach ($itemSizes as $size): ?>
                <option value="<?php echo htmlspecialchars($size); ?>" <?php echo $itemFilters['size'] === $size ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($size); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Type</label>
            <select class="form-select" name="item_type">
              <option value="">All types</option>
              <?php foreach ($itemTypes as $typeValue => $typeLabel): ?>
                <option value="<?php echo htmlspecialchars($typeValue); ?>" <?php echo $itemFilters['type'] === $typeValue ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($typeLabel); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Search</label>
            <input type="search" class="form-control" name="item_search" value="<?php echo htmlspecialchars($itemFilters['search']); ?>" placeholder="<?php echo $remarksEnabled ? 'Back text, number, or remark' : 'Back text or number'; ?>">
          </div>
          <input type="hidden" name="item_sort" value="<?php echo htmlspecialchars($itemSort); ?>">
          <input type="hidden" name="item_dir" value="<?php echo htmlspecialchars(strtolower($itemDir)); ?>">
          <div class="col-md-5 d-flex gap-2">
            <button class="btn btn-dark w-100" type="submit">Filter</button>
            <a class="btn btn-outline-secondary" href="order_detail.php?id=<?php echo (int) $orderId; ?>">Reset</a>
          </div>
        </form>
        <?php if ($canUpdateWorkflow && has_role(['admin', 'sublimation_printing', 'heat_press', 'sewing'])): ?>
          <form method="post" class="m-0">
            <?php if ($canUpdateWorkflow && has_role(['admin', 'sewing'])): ?>
              <input type="hidden" name="action" value="update_sewing">
            <?php endif; ?>
        <?php endif; ?>
        <div class="table-responsive">
          <table class="table table-bordered align-middle">
            <thead class="table-light">
              <tr>
                <th>ተራ ቁጥር</th>
                <th><?php echo item_sort_link('Back text', 'back_text'); ?></th>
                <th><?php echo item_sort_link('No', 'jersey_number'); ?></th>
                <th><?php echo item_sort_link('Size', 'size'); ?></th>
                <th><?php echo item_sort_link('Type', 'wearer_type'); ?></th>
                <?php if ($remarksEnabled): ?>
                  <th>Remark</th>
                  <th>Print remark</th>
                <?php endif; ?>
                <th>Print status</th>
                <?php if ($showHeatPressColumns): ?>
                  <?php if ($remarksEnabled): ?>
                    <th>Heat remark</th>
                  <?php endif; ?>
                  <th>Heat status</th>
                <?php endif; ?>
                <?php if ($canUpdateWorkflow && has_role(['admin', 'sewing'])): ?>
                  <?php if ($remarksEnabled): ?>
                    <th>Sewing remark</th>
                  <?php endif; ?>
                  <th>Sewing status</th>
                  <th>Sewing action</th>
                <?php endif; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($items as $item): ?>
                <tr>
                  <td><?php echo (int) $item['serial_no']; ?></td>
                  <td><?php echo detail_value($item['back_text']); ?></td>
                  <td><?php echo detail_value($item['jersey_number']); ?></td>
                  <td><?php echo detail_value($item['size']); ?></td>
                  <td><?php echo detail_value(str_replace('_', ' ', $item['wearer_type'])); ?></td>
                  <?php if ($remarksEnabled): ?>
                    <td><?php echo detail_value($item['remark']); ?></td>
                    <td>
                      <?php if (has_role(['admin', 'sublimation_printing'])): ?>
                        <input type="text" class="form-control" name="print_remark[<?php echo (int) $item['id']; ?>]" value="<?php echo htmlspecialchars($item['sublimation_remark'] ?? ''); ?>" placeholder="Printing remark">
                      <?php else: ?>
                        <?php echo detail_value($item['sublimation_remark'] ?? ''); ?>
                      <?php endif; ?>
                    </td>
                  <?php endif; ?>
                  <td>
                    <?php echo detail_value(detail_workflow_status($item['print_status'] ?? 'pending')); ?>
                    <?php if ($remarksEnabled && has_role(['admin', 'front_desk', 'graphics_design']) && ($item['print_status'] ?? '') === 'remark'): ?>
                      <form method="post" class="mt-2 no-print">
                        <input type="hidden" name="action" value="note_print_remark">
                        <input type="hidden" name="item_id" value="<?php echo (int) $item['id']; ?>">
                        <button class="btn btn-sm btn-outline-dark" type="submit">Noted</button>
                      </form>
                    <?php endif; ?>
                  </td>
                  <?php if ($showHeatPressColumns): ?>
                    <?php if ($remarksEnabled): ?>
                      <td>
                        <?php if (has_role(['admin', 'heat_press'])): ?>
                          <input type="text" class="form-control" name="heat_press_remark[<?php echo (int) $item['id']; ?>]" value="<?php echo htmlspecialchars($item['heat_press_remark'] ?? ''); ?>" placeholder="Heat press remark">
                        <?php else: ?>
                          <?php echo detail_value($item['heat_press_remark'] ?? ''); ?>
                        <?php endif; ?>
                      </td>
                    <?php endif; ?>
                    <td><?php echo detail_value(detail_workflow_status($item['heat_press_status'] ?? 'pending')); ?></td>
                  <?php endif; ?>
                  <?php if ($canUpdateWorkflow && has_role(['admin', 'sewing'])): ?>
                    <?php if ($remarksEnabled): ?>
                      <td><input type="text" class="form-control" name="sewing_remark[<?php echo (int) $item['id']; ?>]" value="<?php echo htmlspecialchars($item['sewing_remark'] ?? ''); ?>" placeholder="Sewing remark"></td>
                    <?php endif; ?>
                    <td><?php echo detail_value(detail_workflow_status($item['sewing_status'] ?? 'pending')); ?></td>
                    <td>
                      <?php if (($item['heat_press_status'] ?? '') === 'done'): ?>
                        <button class="btn btn-sm btn-dark" type="submit" name="done_item_id" value="<?php echo (int) $item['id']; ?>">Done</button>
                      <?php else: ?>
                        <span class="btn btn-sm btn-outline-secondary disabled">Waiting heat</span>
                      <?php endif; ?>
                    </td>
                  <?php endif; ?>
                </tr>
              <?php endforeach; ?>
              <?php if (!$items): ?>
                <?php
                  $itemColumnCount = $remarksEnabled ? 8 : 6;
                  if ($showHeatPressColumns) {
                      $itemColumnCount += $remarksEnabled ? 2 : 1;
                  }
                  if ($canUpdateWorkflow && has_role(['admin', 'sewing'])) {
                      $itemColumnCount += $remarksEnabled ? 3 : 2;
                  }
                ?>
                <tr><td colspan="<?php echo $itemColumnCount; ?>" class="text-center text-muted py-4"><?php echo $itemFilterActive ? 'No item rows match these filters.' : 'No item rows saved for this order.'; ?></td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php if ($canUpdateWorkflow && has_role(['admin', 'sublimation_printing', 'heat_press', 'sewing'])): ?>
            <div class="d-flex flex-column flex-md-row gap-2 mt-3 no-print">
              <?php if (has_role(['admin', 'sublimation_printing'])): ?>
                <button class="btn btn-dark" type="submit" name="action" value="mark_printed">Printed</button>
              <?php endif; ?>
              <?php if (has_role('admin') || (has_role('heat_press') && $heatPressWorkflowReady)): ?>
                <button class="btn btn-dark" type="submit" name="action" value="mark_heat_done">Heat Press Done</button>
              <?php endif; ?>
              <?php if (has_role(['admin', 'sewing'])): ?>
                <button class="btn btn-dark" type="submit" name="mark_sewing_done_all" value="1">Done All</button>
              <?php endif; ?>
            </div>
          </form>
        <?php endif; ?>
        <div class="mt-3">
          <h5 class="fw-bold mb-2">Size Summary</h5>
          <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Size</th>
                  <th>Total</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($itemSizeSummary as $size => $total): ?>
                  <tr>
                    <td><?php echo detail_value($size); ?></td>
                    <td class="fw-bold"><?php echo (int) $total; ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$itemSizeSummary): ?>
                  <tr><td colspan="2" class="text-center text-muted py-3">No sizes to summarize.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card mb-4">
      <div class="card-body">
        <h4 class="fw-bold mb-3">Selected Designs</h4>
        <p class="fw-bold mb-3">Order type: <?php echo detail_value($order['ordertype']); ?></p>
        <?php
          $selectedDesigns = [
              'Players' => [
                  'code' => $order['design_code'],
                  'best_for' => $order['design_best_for'],
                  'color' => $order['design_color'],
                  'secondary_color' => $order['design_secondary_color'],
                  'image' => $order['design_image'],
                  'description' => $order['design_description'],
              ],
              'Goal keeper' => [
                  'code' => $order['goal_keeper_design_code'],
                  'best_for' => $order['goal_keeper_design_best_for'],
                  'color' => $order['goal_keeper_design_color'],
                  'secondary_color' => $order['goal_keeper_design_secondary_color'],
                  'image' => $order['goal_keeper_design_image'],
                  'description' => $order['goal_keeper_design_description'],
              ],
              'Coach' => [
                  'code' => $order['coach_design_code'],
                  'best_for' => $order['coach_design_best_for'],
                  'color' => $order['coach_design_color'],
                  'secondary_color' => $order['coach_design_secondary_color'],
                  'image' => $order['coach_design_image'],
                  'description' => $order['coach_design_description'],
              ],
              'Martial Art' => [
                  'code' => $order['martial_art_design_code'],
                  'best_for' => $order['martial_art_design_best_for'],
                  'color' => $order['martial_art_design_color'],
                  'secondary_color' => $order['martial_art_design_secondary_color'],
                  'image' => $order['martial_art_design_image'],
                  'description' => $order['martial_art_design_description'],
              ],
              'Church' => [
                  'code' => $order['church_design_code'],
                  'best_for' => $order['church_design_best_for'],
                  'color' => $order['church_design_color'],
                  'secondary_color' => $order['church_design_secondary_color'],
                  'image' => $order['church_design_image'],
                  'description' => $order['church_design_description'],
              ],
          ];
        ?>
        <?php foreach ($selectedDesigns as $label => $design): ?>
          <div class="border rounded p-2 mb-3">
            <h5 class="fw-bold mb-2"><?php echo htmlspecialchars($label); ?></h5>
            <?php if ($design['code']): ?>
              <?php if ($design['image']): ?>
                <img src="<?php echo htmlspecialchars($design['image']); ?>" class="img-fluid rounded mb-3 order-print-image" alt="Design <?php echo detail_value($design['code']); ?>">
              <?php endif; ?>
              <table class="table table-bordered align-middle mb-2">
                <tbody>
                  <tr><th>Code</th><td><?php echo detail_value($design['code']); ?></td></tr>
                  <tr><th>Best for</th><td><?php echo detail_value(str_replace('_', ' ', $design['best_for'])); ?></td></tr>
                  <tr><th>Colors</th><td><?php echo detail_value($design['color'] . (!empty($design['secondary_color']) ? ' / ' . $design['secondary_color'] : '')); ?></td></tr>
                </tbody>
              </table>
              <?php if ($design['description']): ?>
                <p class="text-muted mt-2 mb-0"><?php echo nl2br(detail_value($design['description'])); ?></p>
              <?php endif; ?>
            <?php else: ?>
              <p class="text-muted mb-0">No <?php echo htmlspecialchars(strtolower($label)); ?> design selected.</p>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

  </div>
</div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
