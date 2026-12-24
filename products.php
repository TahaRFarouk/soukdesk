<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require_login();

$errors = [];
$editId = (int) field($_GET, 'edit');
$form = ['name' => '', 'price' => '', 'stock' => '', 'low_stock_at' => '5'];

if ($editId > 0) {
    $product = query('SELECT * FROM products WHERE id = ? AND active = 1', [$editId])->fetch();
    if ($product === false) {
        flash('error', 'Product not found.');
        redirect('products.php');
    }
    $form = array_intersect_key($product, $form);
}

if (is_post() && field($_POST, 'action') === 'remove') {
    check_csrf();
    // Hidden instead of deleted, because old orders still point to it.
    query('UPDATE products SET active = 0 WHERE id = ?', [(int) field($_POST, 'id')]);
    flash('success', 'Product removed. Old orders are not changed.');
    redirect('products.php');
}

if (is_post()) {
    check_csrf();
    $form = [
        'name' => field($_POST, 'name'),
        'price' => field($_POST, 'price'),
        'stock' => field($_POST, 'stock'),
        'low_stock_at' => field($_POST, 'low_stock_at'),
    ];
    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 120) {
        $errors[] = 'Enter a product name (2 to 120 characters).';
    }
    $limits = ['price' => [1, 10000000], 'stock' => [0, 100000], 'low_stock_at' => [0, 100000]];
    $labels = ['price' => 'Price', 'stock' => 'Stock', 'low_stock_at' => 'Low stock warning'];
    foreach ($limits as $key => [$min, $max]) {
        $range = ['options' => ['min_range' => $min, 'max_range' => $max]];
        if (filter_var($form[$key], FILTER_VALIDATE_INT, $range) === false) {
            $errors[] = "{$labels[$key]} must be a whole number from $min to $max.";
        }
    }
    if ($errors === []) {
        $values = [$form['name'], (int) $form['price'], (int) $form['stock'], (int) $form['low_stock_at']];
        if ($editId > 0) {
            query('UPDATE products SET name = ?, price = ?, stock = ?, low_stock_at = ? WHERE id = ?', [...$values, $editId]);
            flash('success', 'Product saved.');
        } else {
            query('INSERT INTO products (name, price, stock, low_stock_at) VALUES (?, ?, ?, ?)', $values);
            flash('success', 'Product added.');
        }
        redirect('products.php');
    }
}

$products = query('SELECT * FROM products WHERE active = 1 ORDER BY name')->fetchAll();

page_header('Products');
?>
<h1>Products</h1>
<?php show_errors($errors); ?>
<form method="post" class="panel">
  <h2><?= $editId > 0 ? 'Edit product' : 'Add a product' ?></h2>
  <?= csrf_field() ?>
  <div class="form-grid">
    <label>Name <input name="name" required maxlength="120" value="<?= e($form['name']) ?>"></label>
    <label>Price (<?= e(CONFIG['currency']) ?>) <input name="price" type="number" required min="1" value="<?= e($form['price']) ?>"></label>
    <label>In stock <input name="stock" type="number" required min="0" value="<?= e($form['stock']) ?>"></label>
    <label>Warn me at <input name="low_stock_at" type="number" required min="0" value="<?= e($form['low_stock_at']) ?>"></label>
  </div>
  <div class="button-row">
    <button><?= $editId > 0 ? 'Save product' : 'Add product' ?></button>
    <?php if ($editId > 0): ?><a class="button quiet" href="products.php">Cancel</a><?php endif; ?>
  </div>
</form>

<section class="panel">
  <?php if ($products === []): ?>
    <p>No products yet. Add the first one above.</p>
  <?php else: ?>
  <div class="table-scroll">
  <table>
    <thead><tr><th>Product</th><th class="number">Price</th><th class="number">In stock</th><th><span class="sr-only">Actions</span></th></tr></thead>
    <tbody>
    <?php foreach ($products as $product): ?>
      <tr>
        <td><?= e($product['name']) ?></td>
        <td class="number"><?= e(money($product['price'])) ?></td>
        <td class="number"><?= $product['stock'] ?><?php if ($product['stock'] <= $product['low_stock_at']): ?> <span class="badge low">Low</span><?php endif; ?></td>
        <td class="row-actions">
          <a href="products.php?edit=<?= $product['id'] ?>">Edit</a>
          <form method="post" action="products.php" onsubmit="return confirm('Remove this product?')">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="remove">
            <input type="hidden" name="id" value="<?= $product['id'] ?>">
            <button class="link">Remove</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
</section>
<?php page_footer(); ?>
