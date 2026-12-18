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

/**
 * Link for someone who forgot their password. Nothing is stored: the code is signed with the
 * site secret and with the current password, so it stops working once the password changes
 * (one use) and after an hour.
 */
function reset_code(array $user, ?int $expires = null): string
{
    $expires ??= time() + 3600;
    return $user['id'] . '-' . $expires . '-' . hash_hmac('sha256', $user['id'] . '|' . $expires . '|' . $user['password_hash'], app_secret());
}

/** The user a reset code belongs to, or null when it is forged, used or expired. */
function reset_user(string $code): ?array
{
    [$id, $expires] = explode('-', $code, 3) + ['', ''];
    if (!ctype_digit($id) || !ctype_digit($expires) || (int) $expires < time()) {
        return null;
    }
    $user = row('SELECT * FROM users WHERE id = ?', [(int) $id]);
    return $user && hash_equals(reset_code($user, (int) $expires), $code) ? $user : null;
}

function send_reset_link(array $user): void
{
    $link = absolute_url('admin/reset/' . reset_code($user));
    $text = "Someone asked to reset the password of your MGB Custom Homes site admin account.\n\n"
        . "Open this link to choose a new password. It works once, for one hour:\n\n$link\n\n"
        . "If it was not you, ignore this email: your password stays the same.\n";
    $html = reset_email_html($link);
    if (PHP_SAPI === 'cli-server') {
        // the local development server never sends email: the message is kept in files instead
        file_put_contents(STORAGE_DIR . '/mail.log', "To: {$user['email']}\n$text\n", FILE_APPEND);
        file_put_contents(STORAGE_DIR . '/mail.html', $html);
        return;
    }
    // two versions of the same message: mail programs show the designed one, and the plain one where they cannot
    $host = preg_replace('/^www\.|:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    $mark = 'mgb-' . bin2hex(random_bytes(12));
    $body = "--$mark\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text))
        . "--$mark\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html))
        . "--$mark--\r\n";
    @mail($user['email'], 'Reset your password', $body, [
        'From' => 'MGB Custom Homes <no-reply@' . $host . '>',
        'MIME-Version' => '1.0',
        'Content-Type' => 'multipart/alternative; boundary="' . $mark . '"',
    ]);
}

/** The designed version of the reset email. Mail programs ignore style sheets, so every style is written on its element. */
function reset_email_html(string $link): string
{
    $logo = e(absolute_url('assets/img/logo.png'));
    $link = e($link);
    $font = "font-family:Inter,-apple-system,'Segoe UI',Helvetica,Arial,sans-serif";
    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light only"><title>Reset your password</title></head>
<body style="margin:0;padding:0;background:#F5F4F1">
<div style="display:none;max-height:0;overflow:hidden;opacity:0">Choose a new password for the MGB Custom Homes site admin. The link works once, for one hour.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F4F1">
<tr><td align="center" style="padding:40px 16px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px">
<tr><td align="center" style="padding:0 0 28px"><img src="$logo" width="150" alt="MGB Homes by Luis Martinez Gallardo" style="display:block;width:150px;height:auto;border:0"></td></tr>
<tr><td style="background:#FFFFFF;border:1px solid #E4E2DD;border-top:3px solid #BFD62F;padding:40px 36px">
<p style="margin:0 0 10px;$font;font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:#6D6E71">Site admin</p>
<h1 style="margin:0 0 16px;$font;font-size:24px;line-height:1.25;font-weight:600;color:#1D1D1F">Reset your password</h1>
<p style="margin:0 0 28px;$font;font-size:16px;line-height:1.6;color:#4A4A4D">Someone asked to reset the password of your MGB Custom Homes account. Use the button to choose a new one.</p>
<table role="presentation" cellpadding="0" cellspacing="0"><tr><td style="background:#1D1D1F"><a href="$link" style="display:inline-block;padding:15px 30px;$font;font-size:15px;font-weight:600;letter-spacing:.02em;color:#FFFFFF;text-decoration:none">Choose a new password</a></td></tr></table>
<p style="margin:28px 0 0;$font;font-size:14px;line-height:1.6;color:#6D6E71">The link works once, for one hour.</p>
<p style="margin:24px 0 0;padding:20px 0 0;border-top:1px solid #E4E2DD;$font;font-size:13px;line-height:1.6;color:#6D6E71">If the button does not work, copy this address into your browser:<br><a href="$link" style="color:#4A4A4D;word-break:break-all">$link</a></p>
</td></tr>
<tr><td align="center" style="padding:24px 16px 0;$font;font-size:13px;line-height:1.6;color:#8A8B8E">If it was not you, ignore this email: your password stays the same.<br>MGB Custom Homes · mgbcustomhomes.com</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
HTML;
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
