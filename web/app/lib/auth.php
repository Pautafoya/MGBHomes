<?php
declare(strict_types=1);

/** Sessions are only started for the dashboard, so public pages stay cookie-free and fast. */
function session_boot(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_name('mgb_admin');
    session_set_cookie_params(['lifetime' => 0, 'path' => base_path() . '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function current_user(): ?array
{
    session_boot();
    static $user = false;
    if ($user === false) {
        $user = isset($_SESSION['uid']) ? row('SELECT id, email, name FROM users WHERE id = ?', [$_SESSION['uid']]) : null;
    }
    return $user;
}

/** Gate for every dashboard page. */
function require_login(): array
{
    if (!rows('SELECT 1 FROM users LIMIT 1')) {
        redirect('admin/setup');
    }
    $user = current_user();
    if (!$user) {
        redirect('admin/login');
    }
    return $user;
}

function csrf_token(): string
{
    session_boot();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(20));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Every dashboard POST must carry the session token (form field or X-CSRF header). */
function csrf_check(): void
{
    session_boot();
    $sent = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent) || $sent === '') {
        http_response_code(419);
        exit('Your session expired. Go back, reload the page and try again.');
    }
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/** At most 8 failed sign-ins per IP every 15 minutes. */
function login_blocked(): bool
{
    q('DELETE FROM login_attempts WHERE at < ?', [time() - 900]);
    return (int) row('SELECT COUNT(*) AS n FROM login_attempts WHERE ip = ?', [client_ip()])['n'] >= 8;
}

function login(string $email, string $password): bool
{
    $user = row('SELECT * FROM users WHERE email = ?', [strtolower($email)]);
    if (!$user || !password_verify($password, $user['password_hash'])) {
        q('INSERT INTO login_attempts (ip, at) VALUES (?, ?)', [client_ip(), time()]);
        return false;
    }
    session_boot();
    session_regenerate_id(true);
    $_SESSION['uid'] = $user['id'];
    return true;
}

function logout(): void
{
    session_boot();
    $_SESSION = [];
    session_destroy();
}

/** One-time message shown on the next dashboard page. */
function flash(?string $message = null): ?string
{
    session_boot();
    if ($message !== null) {
        $_SESSION['flash'] = $message;
        return null;
    }
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}
