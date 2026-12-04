<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Production requests stay on the standalone installer until the final lock exists.
$environment = (string) (getenv('APP_ENV') ?: 'production');
$environmentFile = dirname(__DIR__).'/.env';
if (is_file($environmentFile) && preg_match('/^APP_ENV=(?:"([^"]+)"|([^\r\n#]+))/m', (string) file_get_contents($environmentFile), $match)) {
    $environment = trim(($match[1] ?? '') !== '' ? $match[1] : ($match[2] ?? ''));
}
if ($environment === 'production' && ! is_file(dirname(__DIR__).'/storage/framework/installed.lock')) {
    header('Location: /install.php', true, 302);
    exit;
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
