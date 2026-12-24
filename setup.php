<?php
declare(strict_types=1);

// Creates the owner account. It only works while there are no users.

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

if (query('SELECT 1 FROM users LIMIT 1')->fetchColumn() !== false) {
    redirect('login.php');
}

$name = field($_POST, 'name');
$email = strtolower(field($_POST, 'email'));
$errors = [];

if (is_post()) {
    check_csrf();
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
        $errors[] = 'Enter your name (2 to 80 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($password) < 10) {
        $errors[] = 'Use at least 10 characters for the password.';
    }
    if ($errors === []) {
        query('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)', [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        log_in((int) db()->lastInsertId());
        flash('success', 'Your account is ready. Start by adding your products.');
        redirect('products.php');
    }
}

page_header('Create your account');
?>
<section class="panel narrow">
  <h1>Create the owner account</h1>
  <?php show_errors($errors); ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Your name <input name="name" required maxlength="80" autocomplete="name" value="<?= e($name) ?>"></label>
    <label>Email <input name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e($email) ?>"></label>
    <label>Password (10 characters or more) <input name="password" type="password" required minlength="10" autocomplete="new-password"></label>
    <button>Create account</button>
  </form>
</section>
<?php page_footer(); ?>
