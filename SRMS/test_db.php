
<?php

require_once __DIR__ . '/app/config/database.php';

echo "<h1>SRMS Database Connection</h1>";

echo "<p>Database connection successful!</p>";

echo "<p>Connected database: " . $pdo->query(
    "SELECT DATABASE()"
)->fetchColumn() . "</p>";

echo "<p>MySQL version: " . $pdo->query(
    "SELECT VERSION()"
)->fetchColumn() . "</p>";

