<?php
declare(strict_types=1);

/** Escape for HTML output. */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Folder the site lives in ('' at the domain root, '/sub' in a subfolder). */
function base_path(): string
{
    static $base = null;
    return $base ??= rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
}

/** Request path without the base folder, always starting with '/'. */
function request_path(): string
{
    $path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    $base = base_path();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    return '/' . trim($path, '/');
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

/** Language of the page being served: 'en' or 'es'. Spanish pages live under /es. */
function lang(?string $set = null): string
{
    static $lang = 'en';
    return $set === null ? $lang : $lang = $set;
}

/**
 * Text of the site's interface in the page language. %s placeholders are filled in order.
 * A "context|" prefix tells apart words that translate differently, e.g. t('form|About').
 */
function t(string $text, string|int ...$args): string
{
    static $es = null;
    if (lang() === 'es') {
        $es ??= require APP_DIR . '/lang/es.php';
    }
    $text = $es[$text] ?? preg_replace('/^[a-z]+\|/', '', $text);
    return $args ? vsprintf($text, $args) : $text;
}

/** Link to a public page, kept in the visitor's language. */
function page(string $path = '', ?string $lang = null): string
{
    return url((($lang ?? lang()) === 'es' ? 'es/' : '') . ltrim($path, '/'));
}

function absolute_url(string $path = ''): string
{
    $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($path);
}

/** Full address of a link made with url(), page() or image_url(). */
function absolute(string $link): string
{
    return substr(absolute_url(), 0, -strlen(url())) . $link;
}

/** URL of a static file with its modification time, so browsers never show a stale copy. */
function asset(string $path): string
{
    $file = ROOT_DIR . '/assets/' . $path;
    return url('assets/' . $path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/** Redirect after a form. $path is relative to the site, or a ready-made link when $isUrl is set. */
function redirect(string $path, bool $isUrl = false): never
{
    header('Location: ' . ($isUrl ? $path : url($path)), true, 303);
    exit;
}

/** Render a template from app/views and return its HTML. */
function view(string $name, array $data = []): string
{
    extract($data, EXTR_SKIP);
    ob_start();
    require APP_DIR . "/views/$name.php";
    return (string) ob_get_clean();
}

/** Render a template inside a layout and send it. */
function render(string $name, array $data = [], string $layout = 'layout'): void
{
    $data['content'] = view($name, $data);
    echo view($layout, $data);
}

function not_found(): never
{
    http_response_code(404);
    render('404', ['title' => t('Page not found'), 'nav' => '']);
    exit;
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Trimmed string from POST. */
function post(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/** Turn a textarea with one item per line into a clean list. */
function lines(string $text): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/u', $text) ?: []), 'strlen'));
}

function slugify(string $text): string
{
    $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
    $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($text)), '-');
    return $slug !== '' ? $slug : 'property';
}

/** "tel:" link for a phone number written for people, e.g. (936) 263-1239. */
function tel_href(string $phone): string
{
    $digits = (string) preg_replace('/\D+/', '', $phone);
    return 'tel:+' . (strlen($digits) === 10 ? '1' : '') . $digits;
}

/** Text with one accent letter marked as *x* becomes that letter in green. */
function accent(string $text): string
{
    return (string) preg_replace('/\*(.+?)\*/u', '<span class="g">$1</span>', e($text));
}

/** Paragraphs from text separated by blank lines. */
function paragraphs(string $text): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R{2,}/u', trim($text)) ?: []), 'strlen'));
}
