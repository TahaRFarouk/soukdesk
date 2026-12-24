<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/orders.php';
require_login();

[$where, $params] = order_filter(field($_GET, 'status'), field($_GET, 'q'));
$orders = query("SELECT * FROM orders WHERE $where ORDER BY created_at DESC, id DESC", $params);

/** Stop Excel from running text such as "=1+1" as a formula. */
function safe_cell(string $text): string
{
    return preg_match('/^[=+\-@\t\r]/', $text) ? "'" . $text : $text;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="orders-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // Lets Excel show Arabic and accents correctly.
fputcsv($out, ['order', 'date', 'customer', 'phone', 'city', 'status', 'total', 'note'], ',', '"', '');
foreach ($orders as $order) {
    fputcsv($out, [
        $order['reference'],
        $order['created_at'],
        safe_cell($order['customer_name']),
        safe_cell($order['phone']),
        safe_cell($order['city']),
        $order['status'],
        $order['total'],
        safe_cell($order['note']),
    ], ',', '"', '');
}
