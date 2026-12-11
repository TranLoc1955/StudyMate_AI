<?php
// public/index.php

// In PHP built-in server mode, let static files be served directly
if (php_sapi_name() === 'cli-server') {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if ($uriPath !== '/' && $uriPath !== '/index.html' && file_exists(__DIR__ . $uriPath) && is_file(__DIR__ . $uriPath)) {
        return false;
    }
}

require_once __DIR__ . '/../app/bootstrap.php';

use App\Core\Request;
use App\Core\Router;
use App\Core\Response;

$request = new Request();
$router = new Router();

// Global Middlewares
$router->use(\App\Middlewares\CorsMiddleware::class);
$router->use(\App\Middlewares\MaintenanceMiddleware::class);

// If request path is root '/', check if index.html exists in public and serve it
$path = $request->getPath();
if ($path === '/' || $path === '/index.html') {
    if (file_exists(__DIR__ . '/index.html')) {
        header('Content-Type: text/html; charset=utf-8');
        readfile(__DIR__ . '/index.html');
        exit;
    }
}

// Load API Routes
require_once __DIR__ . '/../routes/api.php';

// Dispatch Request
$router->dispatch($request);
