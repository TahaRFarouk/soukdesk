<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/orders.php';
require __DIR__ . '/includes/layout.php';
require_login();

$counts = query('SELECT status, COUNT(*) FROM orders GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$waiting = ($counts['new'] ?? 0) + ($counts['confirmed'] ?? 0);
$finished = ($counts['delivered'] ?? 0) + ($counts['returned'] ?? 0);
$returnRate = $finished > 0 ? round(($counts['returned'] ?? 0) / $finished * 100) . '%' : 'None yet';
$income = (int) query(
    "SELECT COALESCE(SUM(total), 0) FROM orders
      WHERE status = 'delivered' AND created_at >= NOW() - INTERVAL 30 DAY"
)->fetchColumn();

// Orders per day for the last 14 days, including days with no orders.
$perDay = query(
    'SELECT DATE(created_at), COUNT(*) FROM orders
      WHERE created_at >= CURDATE() - INTERVAL 13 DAY GROUP BY DATE(created_at)'
)->fetchAll(PDO::FETCH_KEY_PAIR);
$days = [];
for ($i = 13; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $days[$date] = (int) ($perDay[$date] ?? 0);
}
$busiest = max(1, ...array_values($days));

$lowStock = query(
    'SELECT * FROM products WHERE active = 1 AND stock <= low_stock_at ORDER BY stock, name LIMIT 6'
)->fetchAll();
$recent = query('SELECT * FROM orders ORDER BY created_at DESC, id DESC LIMIT 6')->fetchAll();

page_header('Overview');
?>
<div class="page-title">
  <h1>Overview</h1>
  <a class="button" href="order-new.php">New order</a>
</div>

<dl class="stats">
  <div><dt>Waiting to ship</dt><dd><?= $waiting ?></dd></div>
  <div><dt>On the way</dt><dd><?= (int) ($counts['shipped'] ?? 0) ?></dd></div>
  <div><dt>Delivered income, 30 days</dt><dd><?= e(money($income)) ?></dd></div>
  <div><dt>Return rate</dt><dd><?= e($returnRate) ?></dd></div>
</dl>

<div class="columns">
  <section class="panel">
    <h2>Orders in the last 14 days</h2>
    <ol class="bars">
      <?php foreach ($days as $date => $count): ?>
        <li>
          <span class="count"><?= $count ?></span>
          <span class="bar" style="height: <?= round($count / $busiest * 130) ?>px"></span>
          <span class="day"><?= e(date('j', strtotime($date))) ?><span class="sr-only"><?= e(date(' F', strtotime($date))) ?></span></span>
        </li>
      <?php endforeach; ?>
    </ol>
  </section>

  <section class="panel">
    <h2>Low stock</h2>
    <?php if ($lowStock === []): ?>
      <p>Every product has enough stock.</p>
    <?php else: ?>
      <ul class="stock-list">
        <?php foreach ($lowStock as $product): ?>
          <li><a href="products.php?edit=<?= $product['id'] ?>"><?= e($product['name']) ?></a>
            <strong><?= $product['stock'] === 0 ? 'Sold out' : $product['stock'] . ' left' ?></strong></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>

<section class="panel">
  <h2>Latest orders</h2>
  <?php if ($recent === []): ?>
    <p>No orders yet. <a href="products.php">Add your products</a>, then create the first order.</p>
  <?php else: ?>
    <?php require __DIR__ . '/includes/order-table.php'; order_table($recent); ?>
  <?php endif; ?>
</section>
<?php page_footer(); ?>
