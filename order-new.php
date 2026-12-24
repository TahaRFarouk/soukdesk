<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/orders.php';
require __DIR__ . '/includes/layout.php';
require_login();

$products = query('SELECT * FROM products WHERE active = 1 AND stock > 0 ORDER BY name')->fetchAll();
$name = field($_POST, 'name');
$phone = field($_POST, 'phone');
$city = field($_POST, 'city');
$note = field($_POST, 'note');
$rows = [['', '1']];
$errors = [];

if (is_post()) {
    check_csrf();
    $errors = validate_customer($name, $phone, $city, $note);

    // Turn the rows into [product_id => quantity]. The same product twice is added together.
    $productIds = is_array($_POST['product'] ?? null) ? array_slice(array_values($_POST['product']), 0, 50) : [];
    $amounts = is_array($_POST['quantity'] ?? null) ? array_values($_POST['quantity']) : [];
    $quantities = [];
    $rows = [];
    foreach ($productIds as $i => $productId) {
        $productId = filter_var($productId, FILTER_VALIDATE_INT);
        if (!$productId) {
            continue;
        }
        $amount = filter_var($amounts[$i] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 9999]]);
        $rows[] = [(string) $productId, (string) ($amount ?: 1)];
        if ($amount === false) {
            $errors[] = 'Quantities must be whole numbers from 1 to 9999.';
            continue;
        }
        $quantities[$productId] = ($quantities[$productId] ?? 0) + $amount;
    }
    $rows = $rows ?: [['', '1']];

    if ($errors === []) {
        try {
            $orderId = create_order($name, $phone, $city, $note, $quantities);
            flash('success', 'Order created.');
            redirect('order.php?id=' . $orderId);
        } catch (DomainException $ex) {
            $errors[] = $ex->getMessage();
        }
    }
}

page_header('New order');
?>
<h1>New order</h1>
<?php show_errors(array_unique($errors)); ?>
<?php if ($products === []): ?>
  <section class="panel"><p>There is nothing in stock. <a href="products.php">Add products</a> first.</p></section>
<?php else: ?>
<form method="post" class="panel" id="order-form">
  <?= csrf_field() ?>
  <div class="form-grid">
    <label>Customer name <input name="name" required maxlength="100" value="<?= e($name) ?>"></label>
    <label>Phone <input name="phone" type="tel" required maxlength="20" placeholder="0550 00 00 00" value="<?= e($phone) ?>"></label>
    <label>City <input name="city" required maxlength="80" value="<?= e($city) ?>"></label>
  </div>
  <fieldset>
    <legend>Products</legend>
    <div id="rows">
    <?php foreach ($rows as [$selected, $amount]): ?>
      <div class="item-row">
        <label>Product
          <select name="product[]">
            <option value="">Choose a product</option>
            <?php foreach ($products as $product): ?>
              <option value="<?= $product['id'] ?>" data-price="<?= $product['price'] ?>"<?= (string) $product['id'] === $selected ? ' selected' : '' ?>><?= e($product['name'] . ', ' . money($product['price']) . ' (' . $product['stock'] . ' left)') ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Quantity <input name="quantity[]" type="number" min="1" max="9999" value="<?= e($amount) ?>"></label>
      </div>
    <?php endforeach; ?>
    </div>
    <button type="button" class="quiet" id="add-row">Add another product</button>
  </fieldset>
  <label>Note (optional) <textarea name="note" maxlength="500" rows="2"><?= e($note) ?></textarea></label>
  <p class="order-total" aria-live="polite">Total: <strong id="total">0</strong> <?= e(CONFIG['currency']) ?></p>
  <button>Create order</button>
</form>
<script src="assets/order-form.js"></script>
<?php endif; ?>
<?php page_footer(); ?>
