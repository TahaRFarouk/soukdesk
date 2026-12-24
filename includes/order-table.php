<?php
declare(strict_types=1);

function order_table(array $orders): void
{
    ?>
<div class="table-scroll">
<table>
  <thead><tr><th>Order</th><th>Customer</th><th>City</th><th>Status</th><th>Date</th><th class="number">Total</th></tr></thead>
  <tbody>
  <?php foreach ($orders as $order): ?>
    <tr>
      <td><a href="order.php?id=<?= $order['id'] ?>"><?= e($order['reference']) ?></a></td>
      <td><?= e($order['customer_name']) ?></td>
      <td><?= e($order['city']) ?></td>
      <td><?= status_badge($order['status']) ?></td>
      <td><?= e(date('j M Y', strtotime($order['created_at']))) ?></td>
      <td class="number"><?= e(money($order['total'])) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php
}
