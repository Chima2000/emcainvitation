<?php

/**
 * PHP built-in server router for `php artisan serve`.
 *
 * The theme ships static files under public/admin/. Using file_exists() would treat
 * that directory as a hit and make PHP set SCRIPT_NAME to /admin/index.php with
 * PATH_INFO for every /admin/* URL, so Laravel routes like /admin/users 404.
 * Only real files are served statically; everything else goes through public/index.php.
 */
$publicPath = getcwd();

$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? ''
);

if ($uri !== '/' && is_file($publicPath.$uri)) {
    return false;
}

// Force the front controller so PATH_INFO under /admin/* is not mis-parsed.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $publicPath.DIRECTORY_SEPARATOR.'index.php';
unset($_SERVER['PATH_INFO']);

$formattedDateTime = date('D M j H:i:s Y');

$requestMethod = $_SERVER['REQUEST_METHOD'];
$remoteAddress = $_SERVER['REMOTE_ADDR'].':'.$_SERVER['REMOTE_PORT'];

file_put_contents('php://stdout', "[$formattedDateTime] $remoteAddress [$requestMethod] URI: $uri\n");

require_once $publicPath.'/index.php';
