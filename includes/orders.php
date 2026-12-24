<?php
declare(strict_types=1);

// Order rules: creating orders, moving them between statuses, keeping stock correct.

const STATUS_LABELS = [
    'new' => 'New',
    'confirmed' => 'Confirmed',
    'shipped' => 'Shipped',
    'delivered' => 'Delivered',
    'returned' => 'Returned',
    'cancelled' => 'Cancelled',
];

// Which status can follow which. Delivered, returned and cancelled are final.
const NEXT_STATUSES = [
    'new' => ['confirmed', 'cancelled'],
    'confirmed' => ['shipped', 'cancelled'],
    'shipped' => ['delivered', 'returned'],
    'delivered' => [],
    'returned' => [],
    'cancelled' => [],
];

/** Returns a list of problems. An empty list means the customer details are fine. */
function validate_customer(string $name, string $phone, string $city, string $note): array
{
    $errors = [];
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors[] = 'Enter the customer name (2 to 100 characters).';
    }
    $digits = strlen(preg_replace('/\D/', '', $phone));
    if (!preg_match('/^\+?[0-9 ]{8,20}$/', $phone) || $digits < 8) {
        $errors[] = 'Enter a valid phone number, for example 0550 00 00 00.';
    }
    if (mb_strlen($city) < 2 || mb_strlen($city) > 80) {
        $errors[] = 'Enter the delivery city.';
    }
    if (mb_strlen($note) > 500) {
        $errors[] = 'The note is too long (500 characters maximum).';
    }
    return $errors;
}

/**
 * Create an order and take its items out of stock.
 * $quantities is [product_id => quantity]. Returns the new order id.
 * Throws DomainException with a message for the user when it is not possible.
 */
function create_order(string $name, string $phone, string $city, string $note, array $quantities): int
{
    if ($quantities === []) {
        throw new DomainException('Add at least one product.');
    }
    ksort($quantities); // Always lock products in the same order to avoid deadlocks.

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $items = [];
        $total = 0;
        foreach ($quantities as $productId => $quantity) {
            // FOR UPDATE: two orders at the same time cannot sell the same last item.
            $product = query('SELECT * FROM products WHERE id = ? AND active = 1 FOR UPDATE', [$productId])->fetch();
            if ($product === false) {
                throw new DomainException('One of the products no longer exists.');
            }
            if ($quantity < 1 || $quantity > $product['stock']) {
                throw new DomainException("Only {$product['stock']} left of {$product['name']}.");
            }
            $total += $product['price'] * $quantity;
            $items[] = [$product, $quantity];
        }

        query(
            'INSERT INTO orders (reference, customer_name, phone, city, note, total) VALUES (?, ?, ?, ?, ?, ?)',
            [new_reference(), $name, $phone, $city, $note, $total]
        );
        $orderId = (int) $pdo->lastInsertId();

        foreach ($items as [$product, $quantity]) {
            query(
                'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity) VALUES (?, ?, ?, ?, ?)',
                [$orderId, $product['id'], $product['name'], $product['price'], $quantity]
            );
            query('UPDATE products SET stock = stock - ? WHERE id = ?', [$quantity, $product['id']]);
        }
        $pdo->commit();
        return $orderId;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/** Move an order to a new status. Cancelled and returned orders go back into stock. */
function change_status(int $orderId, string $newStatus): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $current = query('SELECT status FROM orders WHERE id = ? FOR UPDATE', [$orderId])->fetchColumn();
        if ($current === false) {
            throw new DomainException('Order not found.');
        }
        if (!in_array($newStatus, NEXT_STATUSES[$current], true)) {
            throw new DomainException('This order cannot be moved to that status.');
        }
        query('UPDATE orders SET status = ? WHERE id = ?', [$newStatus, $orderId]);

        if ($newStatus === 'cancelled' || $newStatus === 'returned') {
            query(
                'UPDATE products p JOIN order_items i ON i.product_id = p.id
                    SET p.stock = p.stock + i.quantity WHERE i.order_id = ?',
                [$orderId]
            );
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/** Random 8-character reference without characters that look alike (0/O, 1/I/L). */
function new_reference(): string
{
    $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    do {
        $reference = '';
        for ($i = 0; $i < 8; $i++) {
            $reference .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $taken = query('SELECT 1 FROM orders WHERE reference = ?', [$reference])->fetchColumn();
    } while ($taken !== false);
    return $reference;
}

/** Build the WHERE part for the order list and the CSV export. Returns [sql, params]. */
function order_filter(string $status, string $search): array
{
    $where = ['1 = 1'];
    $params = [];
    if (isset(STATUS_LABELS[$status])) {
        $where[] = 'status = ?';
        $params[] = $status;
    }
    if ($search !== '') {
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $where[] = '(customer_name LIKE ? OR phone LIKE ? OR reference LIKE ? OR city LIKE ?)';
        array_push($params, $like, $like, $like, $like);
    }
    return [implode(' AND ', $where), $params];
}
