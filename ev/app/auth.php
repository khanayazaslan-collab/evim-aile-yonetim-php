<?php
declare(strict_types=1);

require_once __DIR__ . '/core.php';

/**
 * Derive a local keyed digest for rate-limit identifiers.  The digest is
 * intentionally not reversible and raw usernames/IP addresses are never
 * stored or written to logs. A deployment may provide app_key in config.php;
 * the shipped example contains no secret and still yields a per-config key.
 */
function login_identifier_hash(string $identifier): string
{
    $cfg = config();
    $configuredKey = (string)($cfg['app_key'] ?? '');
    $keyMaterial = $configuredKey !== ''
        ? $configuredKey
        : implode('|', [
            (string)($cfg['db_host'] ?? ''),
            (string)($cfg['db_port'] ?? ''),
            (string)($cfg['db_name'] ?? ''),
            (string)($cfg['db_user'] ?? ''),
            (string)($cfg['timezone'] ?? ''),
        ]);
    return hash_hmac('sha256', $identifier, hash('sha256', $keyMaterial, true));
}

function request_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return is_string($ip) && $ip !== '' ? $ip : 'unknown-client';
}

function login_identity(string $username): string
{
    $username = trim($username);
    return function_exists('mb_strtolower') ? mb_strtolower($username, 'UTF-8') : strtolower($username);
}

function login_rate_limited(string $identityHash, string $ipHash): bool
{
    $identityCount = (int)(scalar(
        'SELECT COUNT(*) FROM login_attempts WHERE identity_hash = ? AND success = 0 AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)',
        [$identityHash]
    ) ?? 0);
    if ($identityCount >= 5) {
        return true;
    }
    $ipCount = (int)(scalar(
        'SELECT COUNT(*) FROM login_attempts WHERE ip_hash = ? AND success = 0 AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)',
        [$ipHash]
    ) ?? 0);
    return $ipCount >= 5;
}

function record_login_attempt(string $identityHash, string $ipHash, bool $success): void
{
    // Retention is bounded to one day as required by the contract.
    q('DELETE FROM login_attempts WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
    q(
        'INSERT INTO login_attempts (identity_hash, ip_hash, success) VALUES (?, ?, ?)',
        [$identityHash, $ipHash, $success ? 1 : 0]
    );
}

function generic_login_failure(): never
{
    flash('Kullanıcı adı veya parola geçersiz.', 'error');
    go('dashboard');
}

function handle_login(): never
{
    verify_csrf();

    $username = $_POST['username'] ?? null;
    $password = $_POST['password'] ?? null;
    if (!is_string($username) || !is_string($password) || strlen($username) > 50 || strlen($password) > 72 || $username === '') {
        generic_login_failure();
    }

    $identity = login_identity($username);
    $identityHash = login_identifier_hash($identity);
    $ipHash = login_identifier_hash(request_ip());

    try {
        if (login_rate_limited($identityHash, $ipHash)) {
            generic_login_failure();
        }

        // Fetch only what is needed for authentication; never expose a hash to
        // the view or audit log.
        $candidate = one(
            'SELECT id, name, username, role, active, auth_version, password_hash FROM users WHERE username = ? LIMIT 1',
            [$username]
        );
        $valid = $candidate !== null
            && password_verify($password, (string)$candidate['password_hash'])
            && (int)$candidate['active'] === 1;

        if (!$valid) {
            record_login_attempt($identityHash, $ipHash, false);
            generic_login_failure();
        }

        record_login_attempt($identityHash, $ipHash, true);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$candidate['id'];
        $_SESSION['auth_version'] = (int)$candidate['auth_version'];
        $_SESSION['login_at'] = time();
        $_SESSION['last_activity'] = time();
        // Rotate the CSRF token after authentication while retaining no stale
        // anonymous session state.
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        try {
            audit('login_success');
        } catch (Throwable $auditFailure) {
            log_internal_error($auditFailure);
        }
        flash('Hoş geldiniz.', 'success');
        go('dashboard');
    } catch (EvInputException) {
        generic_login_failure();
    } catch (Throwable $exception) {
        log_internal_error($exception);
        generic_login_failure();
    }
}

function handle_logout(): never
{
    verify_csrf();
    try {
        if (user() !== null) {
            try {
                audit('logout');
            } catch (Throwable $auditFailure) {
                log_internal_error($auditFailure);
            }
        }
    } finally {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => (string)($params['path'] ?? '/'),
                'domain' => (string)($params['domain'] ?? ''),
                'secure' => (bool)($params['secure'] ?? false),
                'httponly' => (bool)($params['httponly'] ?? true),
                'samesite' => (string)($params['samesite'] ?? 'Lax'),
            ]);
        }
        session_destroy();
    }
    go('dashboard');
}

/**
 * Handle only login/logout actions. Other actions deliberately return so a
 * front controller may dispatch handle_auth() before handle_action().
 */
function handle_auth(): void
{
    $action = $_POST['action'] ?? null;
    if (!is_string($action) || $action === '') {
        return;
    }
    if ($action === 'login') {
        handle_login();
    }
    if ($action === 'logout') {
        handle_logout();
    }
}
