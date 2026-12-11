<?php
// config/database.php

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => true,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
];

// If Cloud MySQL requires SSL (e.g. TiDB Cloud, Aiven, PlanetScale)
if (getenv('DB_SSL') === 'true' || getenv('MYSQL_ATTR_SSL_CA') || getenv('DB_SSL_CA')) {
    $caPath = getenv('DB_SSL_CA') ?: getenv('MYSQL_ATTR_SSL_CA');
    if ($caPath && file_exists($caPath)) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
    } else {
        // Fallback for cloud providers with managed SSL
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
    }
}

return [
    'driver'    => 'mysql',
    'host'      => getenv('DB_HOST') ?: '127.0.0.1',
    'port'      => getenv('DB_PORT') ?: '3306',
    'database'  => getenv('DB_DATABASE') ?: getenv('DB_NAME') ?: 'studymate_db',
    'username'  => getenv('DB_USERNAME') ?: getenv('DB_USER') ?: 'root',
    'password'  => getenv('DB_PASSWORD') ?: '',
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'options'   => $options,
];
