<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../includes/auth.php';

require_role(['admin', 'owner', 'sewing']);

$orders = [];

$result = $conn->query('
    SELECT
        orders.*,
        designs.code_number AS design_code,
        users.full_name AS actor_name,

        COUNT(order_items.id) AS total_items,

        SUM(CASE WHEN order_items.print_status = "printed" THEN 1 ELSE 0 END) AS printed_items,

        SUM(CASE WHEN order_items.heat_press_status = "done" THEN 1 ELSE 0 END) AS heat_done_items,

        SUM(CASE WHEN order_items.sewing_status = "done" THEN 1 ELSE 0 END) AS sewing_done_items,

        SUM(CASE WHEN order_items.sewing_status = "remark" THEN 1 ELSE 0 END) AS sewing_remark_items,

        SUM(CASE WHEN order_items.sewing_status = "noted" THEN 1 ELSE 0 END) AS sewing_noted_items

    FROM orders

    LEFT JOIN designs
        ON designs.id = orders.design_id

    LEFT JOIN users
        ON users.id = orders.registered_by

    LEFT JOIN order_items
        ON order_items.order_id = orders.id

    WHERE orders.status IN ("cut", "done", "payed", "shipped")

    GROUP BY orders.id

    HAVING COUNT(order_items.id) > 0
       AND (
            SUM(CASE WHEN order_items.heat_press_status = "done" THEN 1 ELSE 0 END) > 0
            OR
            SUM(CASE WHEN order_items.sewing_status = "done" THEN 1 ELSE 0 END) > 0
       )

    ORDER BY
        CASE
            WHEN SUM(CASE WHEN order_items.sewing_status = "done" THEN 1 ELSE 0 END) >= COUNT(order_items.id)
            THEN 2
            ELSE 1
        END,
        orders.created_at ASC
');

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
} else {
    die("Query failed: " . $conn->error);
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="container-fluid">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">Sewing Queue</h2>
            <p class="text-muted mb-0">
                Ready orders stay on top. Completed sewing work remains visible below as done.
            </p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover table-striped align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Team</th>
                    <th>Customer</th>
                    <th>Qty</th>
                    <th>Design</th>
                    <th>Delivery</th>

                    <?php if (can_view_order_status()): ?>
                        <th>Status</th>
                    <?php endif; ?>

                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($orders as $order): ?>
                    <?php
                    $totalItems = (int) ($order['total_items'] ?? 0);
                    $printedItems = (int) ($order['printed_items'] ?? 0);
                    $heatDoneItems = (int) ($order['heat_done_items'] ?? 0);
                    $sewingDoneItems = (int) ($order['sewing_done_items'] ?? 0);
                    $sewingRemarkItems = (int) ($order['sewing_remark_items'] ?? 0);

                    $sewingDone = $totalItems > 0 && $sewingDoneItems >= $totalItems;

                    $statusLabel = $sewingDone
                        ? 'done'
                        : combined_order_status_label(
                            $order['status'] ?? '',
                            $totalItems,
                            $printedItems,
                            0,
                            0,
                            $heatDoneItems,
                            0,
                            $sewingDoneItems,
                            $sewingRemarkItems
                        );
                    ?>

                    <tr class="<?php echo $sewingDone ? 'table-success' : ''; ?>">
                        <td><?php echo (int) ($order['id'] ?? 0); ?></td>

                        <td><?php echo htmlspecialchars($order['team'] ?? '-'); ?></td>

                        <td><?php echo htmlspecialchars($order['personname'] ?? '-'); ?></td>

                        <td><?php echo (int) ($order['quantity'] ?? 0); ?></td>

                        <td><?php echo htmlspecialchars($order['design_code'] ?? '-'); ?></td>

                        <td><?php echo htmlspecialchars($order['deliverydate'] ?? '-'); ?></td>

                        <?php if (can_view_order_status()): ?>
                            <td>
                                <span class="badge <?php echo $sewingDone ? 'text-bg-success' : 'text-bg-dark'; ?>">
                                    <?php echo htmlspecialchars($statusLabel); ?>
                                </span>
                            </td>
                        <?php endif; ?>

                        <td>
                            <a class="btn btn-sm btn-outline-dark" href="order_detail.php?id=<?php echo (int) ($order['id'] ?? 0); ?>">
                                View
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$orders): ?>
                    <tr>
                        <td colspan="<?php echo can_view_order_status() ? 8 : 7; ?>" class="text-center text-muted py-4">
                            No sewing orders are ready.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>