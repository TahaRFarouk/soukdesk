<?php
declare(strict_types=1);

// Tests for the order rules. Uses the database in config.php and deletes what it creates.
// Run from the project folder: php tools/test.php

if (PHP_SAPI !== 'cli') {
    exit('Run this from the command line.');
}
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/orders.php';

$failed = 0;
function check(string $what, bool $ok): void
{
    global $failed;
    $failed += $ok ? 0 : 1;
    echo ($ok ? 'PASS  ' : 'FAIL  ') . $what . "\n";
}
function refused(callable $action): bool
{
    try {
        $action();
        return false;
    } catch (DomainException) {
        return true;
    }
}

query('INSERT INTO products (name, price, stock) VALUES (?, ?, ?)', ['Test product', 1000, 5]);
$productId = (int) db()->lastInsertId();
$stock = fn (): int => query('SELECT stock FROM products WHERE id = ?', [$productId])->fetchColumn();
$order = fn (int $quantity): int => create_order('Test customer', '0500 00 00 00', 'Algiers', '', [$productId => $quantity]);
$made = [];

try {
    $made[] = $id = $order(2);
    check('a new order takes items out of stock', $stock() === 3);
    check('the total is price x quantity', query('SELECT total FROM orders WHERE id = ?', [$id])->fetchColumn() === 2000);
    check('ordering more than the stock is refused', refused(fn () => $order(4)));
    check('a refused order does not change the stock', $stock() === 3);
    check('an empty order is refused', refused(fn () => create_order('Test', '0500 00 00 00', 'Oran', '', [])));
    check('a new order cannot jump to delivered', refused(fn () => change_status($id, 'delivered')));
    change_status($id, 'cancelled');
    check('cancelling puts items back in stock', $stock() === 5);
    check('a cancelled order cannot be cancelled again', refused(fn () => change_status($id, 'cancelled')));

    $made[] = $id = $order(1);
    foreach (['confirmed', 'shipped', 'returned'] as $status) {
        change_status($id, $status);
    }
    check('returning puts items back in stock', $stock() === 5);

    $made[] = $id = $order(1);
    foreach (['confirmed', 'shipped', 'delivered'] as $status) {
        change_status($id, $status);
    }
    check('delivered items stay out of stock', $stock() === 4);
    query('UPDATE products SET price = 9999 WHERE id = ?', [$productId]);
    check('changing a price does not change old orders', query('SELECT unit_price FROM order_items WHERE order_id = ?', [$id])->fetchColumn() === 1000);

    check('a good phone number is accepted', validate_customer('Lina', '+213 500 00 00 00', 'Oran', '') === []);
    check('a phone number with letters is refused', validate_customer('Lina', '0500 abc', 'Oran', '') !== []);
} finally {
    foreach ($made as $id) {
        query('DELETE FROM orders WHERE id = ?', [$id]);
    }
    query('DELETE FROM products WHERE id = ?', [$productId]);
}

echo $failed === 0 ? "\nAll tests passed.\n" : "\n$failed failed.\n";
exit($failed === 0 ? 0 : 1);
