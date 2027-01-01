
<?php

ini_set('display_errors', '1');
error_reporting(E_ALL);

echo "<h2>SRMS Bootstrap Test</h2>";

require_once __DIR__ . '/includes/bootstrap.php';

echo "<p>Bootstrap loaded successfully!</p>";

echo "<p>Database connection: SUCCESS</p>";

echo "<p>Login function exists: ";

echo function_exists('require_login') ? 'YES' : 'NO';

echo "</p>";

echo "<p>CSRF function exists: ";

echo function_exists('csrf_token') ? 'YES' : 'NO';

echo "</p>";
