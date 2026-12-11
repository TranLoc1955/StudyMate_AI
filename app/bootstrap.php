<?php
// app/bootstrap.php

spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

// Load Environment Variables
\App\Core\Env::load(__DIR__ . '/../.env');

// Set Timezone
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Ho_Chi_Minh');

// Error Handling
error_reporting(E_ALL);
$debug = filter_var(getenv('APP_DEBUG') ?: true, FILTER_VALIDATE_BOOLEAN);
ini_set('display_errors', $debug ? '1' : '0');

set_exception_handler(function (\Throwable $e) use ($debug) {
    \App\Core\Logger::error("Unhandled Exception: " . $e->getMessage(), [
        'file'  => $e->getFile(),
        'line'  => $e->getLine(),
        'trace' => $e->getTraceAsString(),
    ]);

    $message = $debug ? $e->getMessage() : 'Đã có lỗi nội bộ phát sinh từ hệ thống.';
    $errors = $debug ? [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ] : null;

    \App\Core\Response::error($message, 500, $errors);
});

set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new \ErrorException($message, 0, $severity, $file, $line);
});
