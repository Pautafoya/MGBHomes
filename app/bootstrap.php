<?php
declare(strict_types=1);

define('ROOT_DIR', dirname(__DIR__));
const APP_DIR = __DIR__;
const STORAGE_DIR = ROOT_DIR . '/storage';
const UPLOAD_DIR = ROOT_DIR . '/uploads';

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
