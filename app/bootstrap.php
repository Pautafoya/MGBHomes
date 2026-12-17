<?php
declare(strict_types=1);

define('ROOT_DIR', dirname(__DIR__));
const APP_DIR = __DIR__;
const UPLOAD_DIR = ROOT_DIR . '/uploads'; // photos that ship with the site

// Everything the site creates (database, secret key, photos uploaded in the dashboard)
// lives in "mgb-data", next to the web folder and outside of it. Publishing a new version
// replaces the web folder, so nothing that must survive can be kept inside.
$data = dirname(ROOT_DIR) . '/mgb-data';
if (!is_dir($data . '/storage') && !@mkdir($data . '/storage', 0755, true)) {
    $data = null; // the folder above is not writable: keep the data inside the site
}
define('DATA_OUTSIDE', $data !== null);
define('STORAGE_DIR', DATA_OUTSIDE ? $data . '/storage' : ROOT_DIR . '/storage');
define('MEDIA_DIR', DATA_OUTSIDE ? $data . '/uploads' : UPLOAD_DIR);
if (DATA_OUTSIDE) {
    is_dir(MEDIA_DIR) || @mkdir(MEDIA_DIR, 0755, true);
    // "/media" is a link to those photos, so the web server sends them as plain files
    // (some servers switch symlink() off; the photos are then sent by index.php)
    if (function_exists('symlink') && !file_exists(ROOT_DIR . '/media')) {
        @symlink(MEDIA_DIR, ROOT_DIR . '/media');
    }
}
unset($data);

mb_internal_encoding('UTF-8');
date_default_timezone_set('America/Chicago');
error_reporting(E_ALL);
ini_set('display_errors', PHP_SAPI === 'cli-server' ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_DIR . '/php-error.log');

foreach (['helpers', 'db', 'content', 'images', 'auth', 'mail', 'router'] as $lib) {
    require APP_DIR . "/lib/$lib.php";
}
require APP_DIR . '/routes.php';
