<?php

// For trying the site on this computer with PHP's own server (php -S localhost:8001 dev-router.php): a
// file is served as it is, and every other address goes to the page, as .htaccess does on the host.
$file = __DIR__.parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($file !== __DIR__.'/' && is_file($file)) {
    return false;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__.'/index.php';
