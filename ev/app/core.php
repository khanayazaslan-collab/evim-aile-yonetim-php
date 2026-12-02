<?php
declare(strict_types=1);

/**
 * Shared application bootstrap and helpers.
 *
 * This file intentionally contains no application-specific HTML and no
 * credentials.  It is safe to include from the front controller on every
 * request; the installer does not need to include it while creating tables.
 */

const EV_ALLOWED_PAGES = [
    'dashboard', 'tasks', 'expenses', 'shopping', 'inventory', 'meals',
    'calendar', 'bills', 'maintenance', 'members', 'reports', 'security',
    'profile',
];

final class EvInputException extends RuntimeException
{
}

final class EvForbiddenException extends RuntimeException
{
}

/** @var array<string,mixed>|null */
$GLOBALS['ev_config_cache'] = null;
/** @var PDO|null */
$GLOBALS['ev_pdo'] = null;

/**
 * Return the runtime configuration.  A missing config is represented by
 * harmless defaults so the front controller can render a setup explanation;
 * db() still refuses to connect until config.php exists.
 *
 * @return array<string,mixed>
 */
function config(): array
{
    if (is_array($GLOBALS['ev_config_cache'])) {
        return $GLOBALS['ev_config_cache'];
    }

    $path = __DIR__ . '/../config/config.php';
    $defaults = [
        'db_host' => '127.0.0.1',
        'db_port' => 3306,
        'db_name' => 'ev_yonetim',
        'db_user' => 'ev_app',
        'db_pass' => '',
        'timezone' => 'Europe/Istanbul',
        '__missing' => true,
    ];

    if (!is_file($path)) {
        $GLOBALS['ev_config_cache'] = $defaults;
        return $defaults;
    }

    /** @var mixed $loaded */
    $loaded = require $path;
    if (!is_array($loaded)) {
        throw new RuntimeException('Invalid application configuration.');
    }

    $config = array_merge($defaults, $loaded);
    $config['__missing'] = false;
    $GLOBALS['ev_config_cache'] = $config;
    return $config;
}

/**
 * Return the shared PDO connection configured for native prepared statements.
 */
function db(): PDO
{
    if ($GLOBALS['ev_pdo'] instanceof PDO) {
        return $GLOBALS['ev_pdo'];
    }

    $cfg = config();
    if (($cfg['__missing'] ?? false) === true) {
        throw new RuntimeException('Application configuration is missing.');
    }

    $host = (string)($cfg['db_host'] ?? '127.0.0.1');
    $port = (int)($cfg['db_port'] ?? 3306);
    $name = (string)($cfg['db_name'] ?? 'ev_yonetim');
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $name);

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ];
    if (defined('PDO::MYSQL_ATTR_INIT_COMMAND')) {
        $options[PDO::MYSQL_ATTR_INIT_COMMAND] = 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci';
    }

    $pdo = new PDO($dsn, (string)($cfg['db_user'] ?? ''), (string)($cfg['db_pass'] ?? ''), $options);
    $GLOBALS['ev_pdo'] = $pdo;
    return $pdo;
}

/**
 * Execute a fixed SQL statement with native bound parameters.
 *
 * @param array<int|string,mixed> $params
 */
function q(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    foreach ($params as $key => $value) {
        $parameter = is_int($key)
            ? $key + 1
            : (str_starts_with((string)$key, ':') ? (string)$key : ':' . (string)$key);
        if ($value === null) {
            $type = PDO::PARAM_NULL;
        } elseif (is_bool($value)) {
            $type = PDO::PARAM_BOOL;
        } elseif (is_int($value)) {
            $type = PDO::PARAM_INT;
        } else {
            $type = PDO::PARAM_STR;
        }
        $statement->bindValue($parameter, $value, $type);
    }
    $statement->execute();
    return $statement;
}

/**
 * @param array<int|string,mixed> $params
 * @return array<int,array<string,mixed>>
 */
function all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

/**
 * @param array<int|string,mixed> $params
 * @return array<string,mixed>|null
 */
function one(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

/**
 * @param array<int|string,mixed> $params
 */
function scalar(string $sql, array $params = []): mixed
{
    $value = q($sql, $params)->fetchColumn();
    return $value === false ? null : $value;
}

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(mixed $value): string
{
    if ($value === null || $value === '') {
        return '0,00 ₺';
    }
    return number_format((float)$value, 2, ',', '.') . ' ₺';
}

function today(): string
{
    return (new DateTimeImmutable('now'))->format('Y-m-d');
}

function valid_date(string $value): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return false;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date instanceof DateTimeImmutable && $date->format('Y-m-d') === $value;
}

/**
 * @return array{0:string,1:string}
 */
function month_range(string $month): array
{
    if (!preg_match('/^\d{4}-(?:0[1-9]|1[0-2])$/', $month)) {
        throw new EvInputException('Geçerli bir ay seçin.');
    }
    $first = DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01');
    if (!$first instanceof DateTimeImmutable || $first->format('Y-m') !== $month) {
        throw new EvInputException('Geçerli bir ay seçin.');
    }
    return [$first->format('Y-m-d'), $first->modify('+1 month')->format('Y-m-d')];
}

function is_preview_https(): bool
{
    return getenv('EV_PREVIEW_HTTPS') === '1';
}

function is_https_request(): bool
{
    $https = $_SERVER['HTTPS'] ?? '';
    return ($https !== '' && strtolower((string)$https) !== 'off' && (string)$https !== '0')
        || (string)($_SERVER['SERVER_PORT'] ?? '') === '443';
}

function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }

    $csp = "default-src 'self'; base-uri 'self'; form-action 'self'; object-src 'none'; "
        . "img-src 'self' data:; script-src 'self'; style-src 'self' 'unsafe-inline'";
        if (!is_preview_https()) {
            $csp .= "; frame-ancestors 'self'";
        }
    header('Content-Security-Policy: ' . $csp);
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');
}

function start_app_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $preview = is_preview_https();
    session_name('EVYONETIM');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $preview || is_https_request(),
        'httponly' => true,
        'samesite' => $preview ? 'None' : 'Lax',
    ]);
    session_start();
}

/** @param array<string,mixed> $row */
function can_manage(array $row): bool
{
    $active = user();
    if ($active === null) {
        return false;
    }
    return (int)$active['id'] === (int)($row['created_by'] ?? 0)
        || (string)$active['role'] === 'admin';
}

/**
 * Resolve and validate the currently authenticated user.  Auth version is
 * checked on every request so reset/disable immediately invalidates sessions.
 *
 * @return array<string,mixed>|null
 */
function user(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE || !isset($_SESSION['user_id'])) {
        return null;
    }

    $userId = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($userId === false) {
        return null;
    }

    $now = time();
    $loginAt = (int)($_SESSION['login_at'] ?? 0);
    $lastActivity = (int)($_SESSION['last_activity'] ?? 0);
    if ($loginAt <= 0 || $lastActivity <= 0 || ($now - $lastActivity) > 1200 || ($now - $loginAt) > 28800) {
        $_SESSION = [];
        return null;
    }

    $row = one(
        'SELECT id, name, username, role, active, auth_version, created_at FROM users WHERE id = ? LIMIT 1',
        [$userId]
    );
    if ($row === null || (int)$row['active'] !== 1 || (int)$row['auth_version'] !== (int)($_SESSION['auth_version'] ?? 0)) {
        $_SESSION = [];
        return null;
    }

    $_SESSION['last_activity'] = $now;
    return $row;
}

/** @return array<string,mixed> */
function require_user(): array
{
    $active = user();
    if ($active === null) {
        deny_request(403);
    }
    return $active;
}

function is_admin(): bool
{
    $active = user();
    return $active !== null && (string)$active['role'] === 'admin';
}

function require_admin(): void
{
    if (!is_admin()) {
        deny_request(403);
    }
}

function deny_request(int $status = 403): never
{
    http_response_code($status);
    exit('İstek işlenemedi.');
}

function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        start_app_session();
    }
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || strlen($_SESSION['csrf_token']) < 32) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['csrf'] ?? null;
    $expected = csrf_token();
    if (!is_string($sent) || !hash_equals($expected, $sent)) {
        deny_request(403);
    }
}

function flash(string $message, string $type = 'success'): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        start_app_session();
    }
    $allowed = ['success', 'error', 'info', 'warning'];
    if (!in_array($type, $allowed, true)) {
        $type = 'info';
    }
    $_SESSION['flashes'][] = ['message' => $message, 'type' => $type];
}

/** @return array<int,array{message:string,type:string}> */
function flashes(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return [];
    }
    $items = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    if (!is_array($items)) {
        return [];
    }
    $result = [];
    foreach ($items as $item) {
        if (is_array($item) && isset($item['message'], $item['type'])) {
            $result[] = ['message' => (string)$item['message'], 'type' => (string)$item['type']];
        }
    }
    return $result;
}

function safe_page(?string $page, string $default = 'dashboard'): string
{
    if ($page !== null && in_array($page, EV_ALLOWED_PAGES, true)) {
        return $page;
    }
    return in_array($default, EV_ALLOWED_PAGES, true) ? $default : 'dashboard';
}

function go(string $page = 'dashboard'): never
{
    $target = safe_page($page);
    if (!headers_sent()) {
        header('Location: index.php?page=' . rawurlencode($target), true, 303);
    }
    exit;
}

function action_return_page(string $default): string
{
    $submitted = $_POST['return_page'] ?? null;
    return safe_page(is_string($submitted) ? $submitted : null, $default);
}

function audit(string $event, string $detail = ''): void
{
    if (strlen($event) > 60) {
        $event = substr($event, 0, 60);
    }
    // Do not allow control characters or accidentally oversized sensitive text
    // into the audit table. Callers must pass identifiers/counts only.
    $detail = preg_replace('/[\x00-\x1F\x7F]/', ' ', $detail) ?? '';
    $detail = substr($detail, 0, 255);
    $userId = null;
    if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['user_id'])) {
        $candidate = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $userId = $candidate === false ? null : (int)$candidate;
    }
    q('INSERT INTO audit_logs (user_id, event, detail) VALUES (?, ?, ?)', [$userId, $event, $detail]);
}

/** @return array<int,array<string,mixed>> */
function active_members(): array
{
    return all(
        "SELECT id, name, username, role, active FROM users WHERE active = 1 ORDER BY name ASC, id ASC"
    );
}

/** @return array{0:string,1:array<int,mixed>} */
function visible_expense_sql(): array
{
    $active = user();
    if ($active === null) {
        return ['1 = 0', []];
    }
    return ["(visibility = 'shared' OR created_by = ?)", [(int)$active['id']]];
}

/**
 * Parse a bounded decimal using at most two fractional digits and return a
 * canonical two-decimal string. Values are compared as integer cents to avoid
 * floating point boundary errors.
 */
function decimal_input(mixed $raw, int $maxCents, bool $allowZero = false): string
{
    if (!is_string($raw) && !is_int($raw) && !is_float($raw)) {
        throw new EvInputException('Tutar veya miktar geçersiz.');
    }
    $value = trim((string)$raw);
    if (str_contains($value, ',') && str_contains($value, '.')) {
        throw new EvInputException('Tutar veya miktar geçersiz.');
    }
    $value = str_replace(',', '.', $value);
    if (!preg_match('/^\d{1,12}(?:\.\d{1,2})?$/', $value)) {
        throw new EvInputException('Tutar veya miktar geçersiz.');
    }
    [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
    $fraction = str_pad($fraction, 2, '0');
    $cents = ((int)$whole * 100) + (int)$fraction;
    $minimum = $allowZero ? 0 : 1;
    if ($cents < $minimum || $cents > $maxCents) {
        throw new EvInputException('Tutar veya miktar sınır dışında.');
    }
    return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
}

function positive_id(mixed $raw, string $message = 'Kayıt seçimi geçersiz.'): int
{
    if (is_int($raw)) {
        $id = $raw;
    } elseif (is_string($raw) && preg_match('/^[1-9]\d{0,9}$/', trim($raw))) {
        $id = (int)trim($raw);
    } else {
        throw new EvInputException($message);
    }
    if ($id < 1) {
        throw new EvInputException($message);
    }
    return $id;
}

function text_input(mixed $raw, int $maxBytes, bool $required = true, string $message = 'Metin alanı geçersiz.'): string
{
    if (!is_string($raw)) {
        if ($raw === null && !$required) {
            return '';
        }
        throw new EvInputException($message);
    }
    $value = trim($raw);
    if (!$required && $value === '') {
        return '';
    }
    if ($required && $value === '') {
        throw new EvInputException($message);
    }
    if (strlen($value) > $maxBytes || preg_match('//u', $value) !== 1 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $value) === 1) {
        throw new EvInputException($message);
    }
    return $value;
}

/**
 * Run a callback in a transaction and always roll back on an exception.
 *
 * @template T
 * @param Closure(PDO):T $callback
 * @return T
 */
function in_transaction(Closure $callback): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $callback($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function action_failure(string $message): never
{
    throw new EvInputException($message);
}

function normalize_product(string $value): string
{
    return function_exists('mb_strtolower') ? mb_strtolower(trim($value), 'UTF-8') : strtolower(trim($value));
}

function next_recurrence_date(?string $dueDate, string $recurrence): ?string
{
    if ($dueDate === null || $dueDate === '') {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate);
    if (!$date instanceof DateTimeImmutable) {
        return null;
    }
    return match ($recurrence) {
        'daily' => $date->modify('+1 day')->format('Y-m-d'),
        'weekly' => $date->modify('+7 days')->format('Y-m-d'),
        'monthly' => (function () use ($date): string {
            $day = (int)$date->format('d');
            $firstNext = $date->modify('first day of next month');
            $lastDay = (int)$firstNext->modify('last day of this month')->format('d');
            return $firstNext->setDate(
                (int)$firstNext->format('Y'),
                (int)$firstNext->format('m'),
                min($day, $lastDay)
            )->format('Y-m-d');
        })(),
        default => null,
    };
}

function log_internal_error(Throwable $exception): void
{
    // Deliberately omit message, SQL, credentials, usernames and stack traces.
    error_log('Evim application failure: ' . get_class($exception));
}

function install_exception_handler(): void
{
    set_exception_handler(static function (Throwable $exception): void {
        log_internal_error($exception);
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
            header('Cache-Control: no-store');
            header('X-Content-Type-Options: nosniff');
        }
        echo '<!doctype html><html lang="tr"><head><meta charset="utf-8"><title>Evim</title></head>'
            . '<body><main><h1>İstek işlenemedi</h1><p>Beklenmeyen bir uygulama hatası oluştu. Lütfen daha sonra tekrar deneyin.</p></main></body></html>';
        exit;
    });
}

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
install_exception_handler();
send_security_headers();
try {
    $timezone = (string)(config()['timezone'] ?? 'Europe/Istanbul');
    if (@date_default_timezone_set($timezone) === false) {
        date_default_timezone_set('Europe/Istanbul');
    }
} catch (Throwable) {
    date_default_timezone_set('Europe/Istanbul');
}
start_app_session();
