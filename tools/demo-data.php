<?php
declare(strict_types=1);

// Fills an EMPTY database with invented products and orders for screenshots and testing.
// Run from the project folder: php tools/demo-data.php

if (PHP_SAPI !== 'cli') {
    exit('Run this from the command line.');
}
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/orders.php';

if ((int) query('SELECT COUNT(*) FROM products')->fetchColumn() > 0) {
    exit("The database already has products. Nothing was changed.\n");
}

mt_srand(7); // Same demo data every time.

$products = [
    ['Canvas tote bag', 1800, 60], ['Linen shirt', 4200, 40], ['Ceramic mug', 950, 55],
    ['Wool scarf', 2600, 34], ['Leather wallet', 3500, 28], ['Olive wood spoon', 700, 48],
];
foreach ($products as $product) {
    query('INSERT INTO products (name, price, stock) VALUES (?, ?, ?)', $product);
}
$ids = query('SELECT id FROM products ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);

$names = ['Demo Amina', 'Demo Yacine', 'Demo Lina', 'Demo Karim', 'Demo Sara', 'Demo Nabil', 'Demo Ines', 'Demo Walid'];
$cities = ['Algiers', 'Oran', 'Constantine', 'Annaba', 'Blida', 'Setif'];

for ($i = 0; $i < 48; $i++) {
    $quantities = [];
    foreach (array_rand(array_flip($ids), 2) as $n => $id) {
        if ($n === 0 || mt_rand(0, 2) === 0) {
            $quantities[$id] = mt_rand(1, 3);
        }
    }
    $phone = sprintf('0500 00 %02d %02d', intdiv($i, 100), $i);
    try {
        $orderId = create_order($names[mt_rand(0, 7)], $phone, $cities[mt_rand(0, 5)], '', $quantities);
    } catch (DomainException) {
        continue; // Sold out in the demo.
    }
    $age = intdiv((47 - $i) * (47 - $i), 160);
    if ($age > 8) {
        $path = mt_rand(0, 7) === 0 ? ['confirmed', 'shipped', 'returned'] : ['confirmed', 'shipped', 'delivered'];
    } elseif ($age > 2) {
        $path = mt_rand(0, 2) === 0 ? ['confirmed', 'shipped', 'delivered'] : ['confirmed', 'shipped'];
    } else {
        $path = [[], ['confirmed'], ['cancelled']][mt_rand(0, 9) % 3];
    }
    foreach ($path as $status) {
        change_status($orderId, $status);
    }
    query('UPDATE orders SET created_at = NOW() - INTERVAL ? DAY WHERE id = ?', [$age, $orderId]);
}
query('UPDATE products SET stock = 3 WHERE name = ?', ['Leather wallet']);
query('UPDATE products SET stock = 0 WHERE name = ?', ['Wool scarf']);
echo "Demo data added.\n";
