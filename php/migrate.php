<?php

require_once __DIR__ . '/load_env.php';
loadEnv(dirname(__DIR__) . '/.env');
require_once __DIR__ . '/postgres.php';

$databaseUrl = $_ENV['DATABASE_URL'] ?? getenv('DATABASE_URL');
if ($databaseUrl === false || $databaseUrl === '') {
    throw new RuntimeException('DATABASE_URL is required to initialize PostgreSQL.');
}

$schemaPath = dirname(__DIR__) . '/database/schema.sql';
$schema = file_get_contents($schemaPath);
if ($schema === false) {
    throw new RuntimeException('Unable to read the PostgreSQL schema file.');
}

$connection = new PostgresConnection($databaseUrl);
$statements = preg_split('/;\s*(?=(?:CREATE|INSERT|DROP)\b)/i', $schema);
foreach ($statements as $statement) {
    $statement = trim($statement);
    if ($statement !== '') {
        $connection->executeRaw($statement);
    }
}

$bootstrapPassword = getenv('BOOTSTRAP_ADMIN_PASSWORD');
if ($bootstrapPassword === false || $bootstrapPassword === '') {
    throw new RuntimeException('BOOTSTRAP_ADMIN_PASSWORD is required to initialize the administrator account.');
}

$adminEmail = 'admin@responsys.local';
$adminRole = 'admin';
$adminCheck = $connection->prepare('SELECT user_id FROM users WHERE role = ? OR email = ? LIMIT 1');
$adminCheck->bind_param('ss', $adminRole, $adminEmail);
$adminCheck->execute();

if ($adminCheck->get_result()->fetch_assoc() === false) {
    $firstName = 'System';
    $middleName = '';
    $lastName = 'Administrator';
    $suffix = null;
    $contactNumber = '00000000000';
    $passwordHash = hash('sha256', $bootstrapPassword);
    $accountType = 'MDRRMO Account';
    $position = 'System Administrator';
    $address = 'Padre Garcia, Batangas';
    $profilePicture = 'images/profile_pics/default.webp';
    $legalDocument = null;
    $accountStatus = 'active';

    $adminInsert = $connection->prepare(
        'INSERT INTO users (first_name, middle_name, last_name, suffix, contact_no, email, password, account_type, role, position, address, profile_picture, legal_document, account_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $adminInsert->bind_param(
        'ssssssssssssss',
        $firstName,
        $middleName,
        $lastName,
        $suffix,
        $contactNumber,
        $adminEmail,
        $passwordHash,
        $accountType,
        $adminRole,
        $position,
        $address,
        $profilePicture,
        $legalDocument,
        $accountStatus
    );
    $adminInsert->execute();
    error_log('Created the initial administrator account: ' . $adminEmail);
}

$connection->close();
