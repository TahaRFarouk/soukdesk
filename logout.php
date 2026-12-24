<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (is_post()) {
    check_csrf();
    $_SESSION = [];
    session_regenerate_id(true);
}
redirect('login.php');
