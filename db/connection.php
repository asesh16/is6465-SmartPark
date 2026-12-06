<?php
// SmartPark database connection.
// Creates $pdo, the PDO connection used by login.php and the CRUD pages.
//
// The defaults below are for the local MySQL container in a Codespace only
// (see "Database setup" in README.md). They are not production credentials.
// To use a different database without editing this file, set any of these
// environment variables: SMARTPARK_DB_HOST, SMARTPARK_DB_PORT,
// SMARTPARK_DB_NAME, SMARTPARK_DB_USER, SMARTPARK_DB_PASSWORD.
//
// Connection errors are thrown as PDOException; callers catch them and show
// a friendly message instead of database details.

$dbHost = getenv('SMARTPARK_DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('SMARTPARK_DB_PORT') ?: '3306';
$dbName = getenv('SMARTPARK_DB_NAME') ?: 'smartpark';
$dbUser = getenv('SMARTPARK_DB_USER') ?: 'smartpark_user';
$dbPassword = getenv('SMARTPARK_DB_PASSWORD');

if ($dbPassword === false) {
    $dbPassword = 'local-development-password';
}

$pdo = new PDO(
    "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
    $dbUser,
    $dbPassword,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);

unset($dbHost, $dbPort, $dbName, $dbUser, $dbPassword);
