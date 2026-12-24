<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/orders.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/order-table.php';
require_login();

const PER_PAGE = 15;

$status = field($_GET, 'status');
$search = field($_GET, 'q');
[$where, $params] = order_filter($status, $search);

$found = (int) query("SELECT COUNT(*) FROM orders WHERE $where", $params)->fetchColumn();
$pages = max(1, (int) ceil($found / PER_PAGE));
$page = min($pages, max(1, (int) field($_GET, 'page')));
$offset = ($page - 1) * PER_PAGE;
$orders = query(
    "SELECT * FROM orders WHERE $where ORDER BY created_at DESC, id DESC LIMIT " . PER_PAGE . " OFFSET $offset",
    $params
)->fetchAll();
$filters = ['status' => $status, 'q' => $search];

page_header('Orders');
?>
<div class="page-title">
  <h1>Orders</h1>
  <a class="button" href="order-new.php">New order</a>
</div>

<form class="filters" method="get">
  <label>Search
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Name, phone, city or order">
  </label>
  <label>Status
    <select name="status">
      <option value="">All</option>
      <?php foreach (STATUS_LABELS as $key => $label): ?>
        <option value="<?= $key ?>"<?= $key === $status ? ' selected' : '' ?>><?= $label ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <button>Filter</button>
  <a class="button quiet" href="export.php?<?= e(http_build_query($filters)) ?>">Download CSV</a>
</form>

<section class="panel">
  <?php if ($orders === []): ?>
    <p>No orders match. <a href="orders.php">Show all orders</a></p>
  <?php else: ?>
    <?php order_table($orders); ?>
    <p class="pager">
      <span><?= $found ?> <?= $found === 1 ? 'order' : 'orders' ?>, page <?= $page ?> of <?= $pages ?></span>
      <?php if ($page > 1): ?><a href="?<?= e(http_build_query($filters + ['page' => $page - 1])) ?>">Previous</a><?php endif; ?>
      <?php if ($page < $pages): ?><a href="?<?= e(http_build_query($filters + ['page' => $page + 1])) ?>">Next</a><?php endif; ?>
    </p>
  <?php endif; ?>
</section>
<?php page_footer(); ?>
