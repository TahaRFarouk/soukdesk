<?php
declare(strict_types=1);

// Loaded by every page: settings, session, database and small helpers.

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

$configFile = __DIR__ . '/../config.php';
if (!is_file($configFile)) {
    http_response_code(503);
    exit('Setup needed: copy config.example.php to config.php and import schema.sql. See README.md.');
}
define('CONFIG', require $configFile);
date_default_timezone_set(CONFIG['timezone']);

if (PHP_SAPI !== 'cli') {
    session_name('SOUKDESK');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            CONFIG['db_host'],
            CONFIG['db_port'],
            CONFIG['db_name']
        );
        try {
            $pdo = new PDO($dsn, CONFIG['db_user'], CONFIG['db_pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $ex) {
            error_log('Database connection failed: ' . $ex->getMessage());
            http_response_code(503);
            exit('Cannot connect to the database. Check config.php and that MySQL is running.');
        }
        // Make NOW() in MySQL match the timezone used by PHP.
        $pdo->prepare('SET time_zone = ?')->execute([date('P')]);
    }
    return $pdo;
}

/** Run a prepared query and return the statement. */
function query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/** Escape text before printing it in HTML. */
function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money(int $amount): string
{
    return number_format($amount, 0, '.', ' ') . ' ' . CONFIG['currency'];
}

/** Read a text field from POST or GET. Arrays and missing fields become ''. */
function field(array $source, string $key): string
{
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function check_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', field($_POST, 'csrf')) || empty($_SESSION['csrf'])) {
        http_response_code(403);
        exit('This form has expired. Go back, reload the page and try again.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        redirect('login.php');
    }
}

function log_in(int $userId): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    $_SESSION['user_id'] = $userId;
}

/** True when this bucket has too many failures in the last 15 minutes. */
function too_many_failures(string $bucket, int $limit): bool
{
    $count = query(
        'SELECT COUNT(*) FROM failed_attempts WHERE bucket = ? AND created_at > NOW() - INTERVAL 15 MINUTE',
        [hash('sha256', $bucket)]
    )->fetchColumn();
    return (int) $count >= $limit;
}

function record_failure(string $bucket): void
{
    query('INSERT INTO failed_attempts (bucket) VALUES (?)', [hash('sha256', $bucket)]);
    query('DELETE FROM failed_attempts WHERE created_at < NOW() - INTERVAL 1 DAY');
}
