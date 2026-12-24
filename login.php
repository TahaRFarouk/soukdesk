<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

if (!empty($_SESSION['user_id'])) {
    redirect('index.php');
}
if (query('SELECT 1 FROM users LIMIT 1')->fetchColumn() === false) {
    redirect('setup.php');
}

$email = strtolower(field($_POST, 'email'));
$errors = [];

if (is_post()) {
    check_csrf();
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $bucket = 'login:' . $email . ':' . ($_SERVER['REMOTE_ADDR'] ?? '');
    if (too_many_failures($bucket, 5)) {
        $errors[] = 'Too many tries. Wait 15 minutes and try again.';
    } else {
        $user = query('SELECT * FROM users WHERE email = ?', [$email])->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            log_in($user['id']);
            redirect('index.php');
        }
        record_failure($bucket);
        $errors[] = 'Email or password is incorrect.';
    }
}

page_header('Log in');
?>
<section class="panel narrow">
  <h1>Log in</h1>
  <?php show_errors($errors); ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Email <input name="email" type="email" required autocomplete="email" value="<?= e($email) ?>"></label>
    <label>Password <input name="password" type="password" required autocomplete="current-password"></label>
    <button>Log in</button>
  </form>
  <p>Waiting for a delivery? <a href="track.php">Track your order</a></p>
</section>
<?php page_footer(); ?>
