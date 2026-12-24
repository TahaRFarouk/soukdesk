<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/orders.php';
require __DIR__ . '/includes/layout.php';
require_login();

$id = (int) field($_GET, 'id');
$order = query('SELECT * FROM orders WHERE id = ?', [$id])->fetch();
if ($order === false) {
    flash('error', 'Order not found.');
    redirect('orders.php');
}

if (is_post()) {
    check_csrf();
    $newStatus = field($_POST, 'status');
    try {
        change_status($id, $newStatus);
        flash('success', 'Order marked as ' . strtolower(STATUS_LABELS[$newStatus]) . '.');
    } catch (DomainException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('order.php?id=' . $id);
}

$items = query('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$id])->fetchAll();
$actions = [
    'confirmed' => 'Confirm order',
    'shipped' => 'Mark as shipped',
    'delivered' => 'Mark as delivered',
    'returned' => 'Mark as returned',
    'cancelled' => 'Cancel order',
];

page_header('Order ' . $order['reference']);
?>
<p><a href="orders.php">All orders</a></p>
<div class="page-title">
  <h1>Order <?= e($order['reference']) ?></h1>
  <?= status_badge($order['status']) ?>
</div>

<div class="columns">
  <section class="panel">
    <h2>Products</h2>
    <div class="table-scroll">
    <table>
      <thead><tr><th>Product</th><th class="number">Price</th><th class="number">Quantity</th><th class="number">Total</th></tr></thead>
      <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td><?= e($item['product_name']) ?></td>
          <td class="number"><?= e(money($item['unit_price'])) ?></td>
          <td class="number"><?= $item['quantity'] ?></td>
          <td class="number"><?= e(money($item['unit_price'] * $item['quantity'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><th colspan="3">To collect on delivery</th><th class="number"><?= e(money($order['total'])) ?></th></tr></tfoot>
    </table>
    </div>
  </section>

  <section class="panel">
    <h2>Customer</h2>
    <p><strong><?= e($order['customer_name']) ?></strong><br>
      <a href="tel:<?= e(str_replace(' ', '', $order['phone'])) ?>"><?= e($order['phone']) ?></a><br>
      <?= e($order['city']) ?></p>
    <?php if ($order['note'] !== ''): ?><p><?= nl2br(e($order['note'])) ?></p><?php endif; ?>
    <p class="muted">Ordered <?= e(date('j M Y, H:i', strtotime($order['created_at']))) ?></p>

    <?php if (NEXT_STATUSES[$order['status']] !== []): ?>
    <form method="post" class="button-row">
      <?= csrf_field() ?>
      <?php foreach (NEXT_STATUSES[$order['status']] as $next): ?>
        <?php $undo = $next === 'cancelled' || $next === 'returned'; ?>
        <button name="status" value="<?= $next ?>"<?= $undo ? ' class="quiet" onclick="return confirm(\'This is final and puts the items back in stock. Continue?\')"' : '' ?>><?= $actions[$next] ?></button>
      <?php endforeach; ?>
    </form>
    <?php endif; ?>
  </section>
</div>
<?php page_footer(); ?>
