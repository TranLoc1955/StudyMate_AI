<?php
// Root index.php
// If executed directly from project root, seamlessly forward to public/index.php
if (file_exists(__DIR__ . '/public/index.php')) {
    require_once __DIR__ . '/public/index.php';
} else {
    header('Location: /?action=login#login');
    exit;
}
