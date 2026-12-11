<?php
// tests/test_phase1.php

require_once __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;
use App\Core\Logger;
use App\Core\Env;

echo "=== TEST PHASE 1: PROJECT FOUNDATION ===" . PHP_EOL;

// 1. Env Test
echo "App Name: " . Env::get('APP_NAME') . PHP_EOL;
echo "DB Host: " . Env::get('DB_HOST') . PHP_EOL;

// 2. Database Test
try {
    $db = Database::getConnection();
    echo "✓ Database Connection: SUCCESS" . PHP_EOL;
    
    $users = Database::queryOne("SELECT count(*) as total FROM users");
    echo "✓ Users count in database: " . $users['total'] . PHP_EOL;

    $roles = Database::query("SELECT id, code, name FROM roles");
    echo "✓ Roles loaded: " . count($roles) . " roles found." . PHP_EOL;
    foreach ($roles as $r) {
        echo "  - [{$r['id']}] {$r['code']}: {$r['name']}" . PHP_EOL;
    }
} catch (\Exception $e) {
    echo "✗ Database Error: " . $e->getMessage() . PHP_EOL;
    exit(1);
}

// 3. Logger Test
Logger::info("Test Phase 1 foundation executed successfully.");
$logContent = file_get_contents(__DIR__ . '/../storage/logs/app.log');
if (str_contains($logContent, 'Test Phase 1 foundation')) {
    echo "✓ Logger: SUCCESS (storage/logs/app.log verified)" . PHP_EOL;
} else {
    echo "✗ Logger: FAILED" . PHP_EOL;
    exit(1);
}

echo "=== ALL PHASE 1 FOUNDATION TESTS PASSED ===" . PHP_EOL;
