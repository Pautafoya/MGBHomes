<?php
declare(strict_types=1);

// Front controller: every request that is not a real file lands here.
if (PHP_SAPI === 'cli-server') {
    // local development: php -S localhost:8080 index.php
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file) && !preg_match('#^/(app|storage)/#', $_SERVER['REQUEST_URI'])) {
        return false;
    }
}

require __DIR__ . '/app/bootstrap.php';

// Spanish pages are the same routes under /es; the dashboard has no translation.
$path = request_path();
if (preg_match('#^/es(/(?!admin(/|$)).*)?$#', $path, $m)) {
    lang('es');
    $path = $m[1] ?? '/';
}
define('PAGE_PATH', ltrim($path, '/'));

// Uploaded photos normally go out as plain files through the /media link. Where the
// server cannot create that link, they are sent from here.
if (preg_match('#^/media/((?:p/\d+|site)/[a-f0-9]+-[sml]\.(webp|jpg))$#', $path, $m) && is_file(MEDIA_DIR . '/' . $m[1])) {
    header('Content-Type: image/' . ($m[2] === 'jpg' ? 'jpeg' : 'webp'));
    header('Content-Length: ' . filesize(MEDIA_DIR . '/' . $m[1]));
    header('Cache-Control: public, max-age=31536000, immutable');
    readfile(MEDIA_DIR . '/' . $m[1]);
    exit;
}

dispatch($_SERVER['REQUEST_METHOD'], $path);
