<?php
declare(strict_types=1);

// Public page: a customer checks an order with its reference and the end of their phone number.
// It never shows the customer's name, phone or address.

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/orders.php';
require __DIR__ . '/includes/layout.php';

$reference = strtoupper(field($_POST, 'reference'));
$lastDigits = field($_POST, 'digits');
$errors = [];
$order = null;

if (is_post()) {
    check_csrf();
    $bucket = 'track:' . ($_SERVER['REMOTE_ADDR'] ?? '');
    if (too_many_failures($bucket, 10)) {
        $errors[] = 'Too many tries. Wait 15 minutes and try again.';
    } else {
        $found = query('SELECT * FROM orders WHERE reference = ?', [$reference])->fetch();
        $digits = $found ? substr(preg_replace('/\D/', '', $found['phone']), -4) : '';
        if ($found && hash_equals($digits, $lastDigits)) {
            $order = $found;
        } else {
            record_failure($bucket);
            $errors[] = 'No order matches. Check the order number and the last 4 digits of your phone.';
        }
    }
}

$steps = ['new', 'confirmed', 'shipped', 'delivered'];

page_header('Track your order');
?>
<section class="panel narrow">
  <h1>Track your order</h1>
  <?php show_errors($errors); ?>
  <?php if ($order !== null): ?>
    <p>Order <strong><?= e($order['reference']) ?></strong>, <?= e(money($order['total'])) ?></p>
    <?php $reached = array_search($order['status'], $steps, true); ?>
    <?php if ($reached === false): ?>
      <p>This order was <?= e(strtolower(STATUS_LABELS[$order['status']])) ?>.</p>
    <?php else: ?>
      <ol class="steps">
        <?php foreach ($steps as $i => $step): ?>
          <li<?= $i <= $reached ? ' class="done"' : '' ?><?= $i === $reached ? ' aria-current="step"' : '' ?>><?= $step === 'new' ? 'Received' : STATUS_LABELS[$step] ?></li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
    <p><a href="track.php">Track another order</a></p>
  <?php else: ?>
    <form method="post">
      <?= csrf_field() ?>
      <label>Order number <input name="reference" required maxlength="8" autocomplete="off" value="<?= e($reference) ?>"></label>
      <label>Last 4 digits of your phone <input name="digits" required inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="off"></label>
      <button>Track order</button>
    </form>
  <?php endif; ?>
</section>
<?php page_footer(); ?>
