<?php
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/load_env.php';
loadEnv(dirname(__DIR__) . '/.env');

require_once __DIR__ . '/postgres.php';
$databaseUrl = $_ENV['DATABASE_URL'] ?? getenv('DATABASE_URL');
if ($databaseUrl === false || $databaseUrl === '') {
    throw new RuntimeException('DATABASE_URL is required to connect to PostgreSQL.');
}

$conn = new PostgresConnection($databaseUrl);
?>