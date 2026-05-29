<?php

function ensure_order_shipped_at_column()
{
    global $conn;

    static $checked = false;
    if ($checked) {
        return;
    }

    $result = $conn->query('SHOW COLUMNS FROM orders LIKE "shipped_at"');
    if ($result && $result->num_rows === 0) {
        $conn->query('ALTER TABLE orders ADD COLUMN shipped_at DATETIME NULL AFTER created_at');
    }

    $checked = true;
}

function print_status_label_from_counts($totalItems, $printedItems, $remarkItems, $notedItems = 0)
{
    $totalItems = (int) $totalItems;
    $printedItems = (int) $printedItems;
    $remarkItems = (int) $remarkItems;
    $notedItems = (int) $notedItems;
    if (function_exists('remarks_enabled') && !remarks_enabled()) {
        $remarkItems = 0;
        $notedItems = 0;
    }

    if ($totalItems < 1) {
        return '';
    }

    if ($printedItems >= $totalItems) {
        return 'printed';
    }

    if ($notedItems > 0 && $remarkItems > 0) {
        return 'print remark / noted';
    }

    if ($notedItems > 0) {
        return 'print noted';
    }

    if ($printedItems > 0 && $remarkItems > 0) {
        return 'part printed / remark';
    }

    if ($printedItems > 0) {
        return 'part printed';
    }

    if ($remarkItems > 0) {
        return 'print remark';
    }

    return '';
}

function combined_order_status_label($orderStatus, $totalItems = 0, $printedItems = 0, $remarkItems = 0, $notedItems = 0, $heatDoneItems = 0, $heatRemarkItems = 0, $sewingDoneItems = 0, $sewingRemarkItems = 0)
{
    if (in_array($orderStatus, ['done', 'payed', 'shipped', 'cancelled'], true)) {
        return str_replace('_', ' ', $orderStatus);
    }

    $totalItems = (int) $totalItems;
    $heatDoneItems = (int) $heatDoneItems;
    $heatRemarkItems = (int) $heatRemarkItems;
    $sewingDoneItems = (int) $sewingDoneItems;
    $sewingRemarkItems = (int) $sewingRemarkItems;
    if (function_exists('remarks_enabled') && !remarks_enabled()) {
        $heatRemarkItems = 0;
        $sewingRemarkItems = 0;
    }

    if ($totalItems > 0 && $sewingDoneItems >= $totalItems) {
        return 'sewn';
    }

    if ($sewingDoneItems > 0) {
        return 'part sewn';
    }

    if ($sewingRemarkItems > 0) {
        return 'sewing remark';
    }

    if ($totalItems > 0 && $heatDoneItems >= $totalItems) {
        return 'heat pressed';
    }

    if ($heatDoneItems > 0) {
        return 'part heat pressed';
    }

    if ($heatRemarkItems > 0) {
        return 'heat press remark';
    }

    $labels = [];
    if ($orderStatus !== '') {
        $labels[] = str_replace('_', ' ', $orderStatus);
    }

    $printLabel = print_status_label_from_counts($totalItems, $printedItems, $remarkItems, $notedItems);
    if ($printLabel !== '') {
        $labels[] = $printLabel;
    }

    return implode(' and ', $labels);
}

?>
