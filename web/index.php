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

dispatch($_SERVER['REQUEST_METHOD'], $path);
