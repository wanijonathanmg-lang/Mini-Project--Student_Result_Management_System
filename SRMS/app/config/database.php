
<?php

/**
 * SRMS Database Configuration
 * MySQL connection using PDO
 */

$host = 'localhost';
$dbname = 'srms_db';
$username = 'root';
$password = ''; // Change if your MySQL account has a password

$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);

} catch (PDOException $e) {
    error_log("SRMS database connection failed: " . $e->getMessage());

    die("Database connection failed. Please check the configuration.");
}
