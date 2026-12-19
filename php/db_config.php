<?php
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/load_env.php';
loadEnv(dirname(__DIR__) . '/.env');

$host = $_ENV['DB_HOST'];
$user = $_ENV['DB_USER'];
$pass = $_ENV['DB_PASS'];
$dbname = $_ENV['DB_NAME'];

$conn = new mysqli($host, $user, $pass, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Ensure MySQL also uses PH timezone
$conn->query("SET time_zone = '+08:00'");
?>