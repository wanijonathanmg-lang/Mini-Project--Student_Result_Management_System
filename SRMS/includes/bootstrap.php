
<?php

// Start the session.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load database connection.
require_once __DIR__ . '/../app/config/database.php';

// Application settings.
define('APP_NAME', 'Student Result Management System');
define('BASE_URL', '/SRMS');

// Escape output before displaying it in HTML.
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Generate or retrieve a CSRF token.
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

// Verify submitted CSRF token.
function verify_csrf_token(): bool
{
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token']
        );
}



function require_login(): void
{
    // Redirect unauthenticated users to login.
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    // Verify the account is still active in the database.
    global $pdo;

    try {

        $stmt = $pdo->prepare(
            "SELECT role, status, must_change_password
             FROM users
             WHERE user_id = :user_id
             LIMIT 1"
        );

        $stmt->execute([
            'user_id' => $_SESSION['user_id']
        ]);

        $user = $stmt->fetch();
    } catch (PDOException $e) {

        error_log('SRMS session verification failed: ' . $e->getMessage());

        http_response_code(503);
        exit('Unable to verify your account. Please try again later.');
    }

    // Account no longer exists or has been deactivated.
    if (!$user || $user['status'] !== 'active') {

        session_unset();
        session_destroy();

        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    // Refresh role and password-change status from the database.
    $_SESSION['role'] = $user['role'];

    $_SESSION['must_change_password'] =
        (int) $user['must_change_password'];

    // Force students to change temporary passwords.
    // The password-change page is the only exception.
    if (
        in_array($user['role'], ['student', 'lecturer'], true) &&
        (int) $user['must_change_password'] === 1 &&
        basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'change_password.php'
    ) {
        header('Location: ' . BASE_URL . '/change_password.php');
        exit;
    }
}



// Restrict a page to specific roles.
function require_role(array $allowedRoles): void
{
    require_login();

    if (!in_array($_SESSION['role'] ?? '', $allowedRoles, true)) {
        http_response_code(403);
        exit('403 - Access denied.');
    }
}
