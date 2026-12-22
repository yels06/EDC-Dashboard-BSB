<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));
$base = dirname(__DIR__);
if (file_exists($file = $base.'/storage/framework/maintenance.php')) {
    require $file;
}
require $base.'/vendor/autoload.php';
$app = require $base.'/bootstrap/app.php';
$app->handleRequest(Request::capture());
