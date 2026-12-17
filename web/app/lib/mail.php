<?php
declare(strict_types=1);

/**
 * Public forms carry a signed timestamp instead of a session: pages stay cacheable,
 * and a form posted by a script (too fast, too old or forged) is ignored.
 */
function form_token(): string
{
    $time = (string) time();
    return $time . '.' . hash_hmac('sha256', $time, app_secret());
}

/** Seconds since the form was served, or null when the token is not ours. */
function form_token_age(string $token): ?int
{
    [$time, $mac] = explode('.', $token, 2) + ['', ''];
    if (!ctype_digit($time) || !hash_equals(hash_hmac('sha256', $time, app_secret()), $mac)) {
        return null;
    }
    return time() - (int) $time;
}

/**
 * Save a message from the contact or listing form and email it to the office.
 * Returns an error message for the visitor, or null when it went through.
 */
function receive_message(?array $property): ?string
{
    // "website" is a hidden field people never see; only scripts fill it in
    // and nobody fills in a form in under three seconds
    $age = form_token_age(post('_t'));
    if (post('website') !== '' || $age === null || $age < 3) {
        return null; // pretend it worked
    }
    if ($age > 86400) {
        return t('This page was open for a long time. Please press Send once more.');
    }
    $data = [
        'property_id' => $property['id'] ?? null,
        'subject'     => $property ? 'Inquiry about ' . $property['name'] : 'Contact form',
        'first_name'  => mb_substr(post('first_name'), 0, 80),
        'last_name'   => mb_substr(post('last_name'), 0, 80),
        'email'       => mb_substr(post('email'), 0, 160),
        'phone'       => mb_substr(post('phone'), 0, 40),
        'topic'       => mb_substr(post('topic'), 0, 80),
        'message'     => mb_substr(post('message'), 0, 4000),
        'ip'          => client_ip(),
    ];
    if ($data['first_name'] === '' || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        return t('Please add your name and a valid email so we can reply.');
    }
    $recent = row("SELECT COUNT(*) AS n FROM messages WHERE ip = ? AND created_at > datetime('now', '-1 hour')", [$data['ip']]);
    if ((int) $recent['n'] >= 5) {
        return t('We already received your messages. If it is urgent, please call us.');
    }
    insert('messages', $data);
    notify_office($data);
    return null;
}

function notify_office(array $m): void
{
    $to = setting('notify_email', setting('email'));
    // never email from the local development server
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || PHP_SAPI === 'cli-server') {
        return;
    }
    $clean = fn (string $s) => trim((string) preg_replace('/[\r\n]+/', ' ', $s));
    $host = preg_replace('/^www\.|:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    $body = "{$m['subject']}\n\n"
        . "Name: {$m['first_name']} {$m['last_name']}\nEmail: {$m['email']}\nPhone: {$m['phone']}\nAbout: {$m['topic']}\n\n"
        . $m['message'] . "\n\n— Sent from the website (" . absolute_url() . ")\n";
    $headers = [
        'From' => 'MGB Custom Homes website <no-reply@' . $host . '>',
        'Reply-To' => $clean($m['first_name'] . ' ' . $m['last_name']) . ' <' . $clean($m['email']) . '>',
        'Content-Type' => 'text/plain; charset=UTF-8',
    ];
    @mail($to, '=?UTF-8?B?' . base64_encode($clean($m['subject'] . ' — ' . $m['first_name'] . ' ' . $m['last_name'])) . '?=', $body, $headers);
}
