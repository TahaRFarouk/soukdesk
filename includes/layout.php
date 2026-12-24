<?php
declare(strict_types=1);

function page_header(string $title): void
{
    $loggedIn = !empty($_SESSION['user_id']);
    $current = basename($_SERVER['SCRIPT_NAME']);
    $links = ['index.php' => 'Overview', 'orders.php' => 'Orders', 'products.php' => 'Products'];
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | <?= e(CONFIG['shop_name']) ?></title>
  <link rel="stylesheet" href="assets/app.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="<?= $loggedIn ? 'index.php' : 'track.php' ?>"><?= e(CONFIG['shop_name']) ?></a>
  <?php if ($loggedIn): ?>
  <nav aria-label="Main">
    <?php foreach ($links as $file => $label): ?>
      <a href="<?= $file ?>"<?= $file === $current ? ' aria-current="page"' : '' ?>><?= $label ?></a>
    <?php endforeach; ?>
  </nav>
  <form method="post" action="logout.php"><?= csrf_field() ?><button class="link">Log out</button></form>
  <?php endif; ?>
</header>
<main>
<?php foreach ($_SESSION['flash'] ?? [] as [$type, $message]): ?>
  <p class="notice <?= e($type) ?>" role="status"><?= e($message) ?></p>
<?php endforeach;
    unset($_SESSION['flash']);
}

function page_footer(): void
{
    echo "</main>\n</body>\n</html>\n";
}

function show_errors(array $errors): void
{
    foreach ($errors as $error) {
        echo '<p class="notice error" role="alert">' . e($error) . "</p>\n";
    }
}

function status_badge(string $status): string
{
    return '<span class="badge ' . e($status) . '">' . e(STATUS_LABELS[$status]) . '</span>';
}
