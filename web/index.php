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

dispatch($_SERVER['REQUEST_METHOD'], request_path());
