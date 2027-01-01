<?php

require_once __DIR__ . '/includes/bootstrap.php';

// Redirect users who are already logged in.
if (!empty($_SESSION['user_id'])) {

    // Students who must change their password cannot skip this step.
    if (
        ($_SESSION['role'] ?? '') === 'student' &&
        (int) ($_SESSION['must_change_password'] ?? 0) === 1
    ) {
        header('Location: ' . BASE_URL . '/change_password.php');
        exit;
    }

    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token()) {
        $error = 'Invalid form submission. Please refresh and try again.';
    } else {

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = 'Please enter your username and password.';
        } else {

            $stmt = $pdo->prepare(
                "SELECT user_id, username, password, role, status,
                        must_change_password
                 FROM users
                 WHERE username = :username
                 LIMIT 1"
            );

            $stmt->execute(['username' => $username]);

            $user = $stmt->fetch();

            if (
                $user &&
                $user['status'] === 'active' &&
                password_verify($password, $user['password'])
            ) {

                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                $_SESSION['must_change_password'] =
                    (int) $user['must_change_password'];

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                // Force students to change temporary passwords.
                if (
                    in_array($user['role'], ['student', 'lecturer'], true) &&
                    (int) $user['must_change_password'] === 1 &&
                    basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'change_password.php'
                ) {
                    header('Location: ' . BASE_URL . '/change_password.php');
                    exit;
                }

                header('Location: ' . BASE_URL . '/dashboard.php');
                exit;
            } else {
                $error = 'Invalid username or password.';
            }
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | <?php echo e(APP_NAME); ?></title>
</head>

<body>

    <h1><?php echo e(APP_NAME); ?></h1>

    <h2>Login to Your Account</h2>

    <?php if ($error !== ''): ?>
        <p style="color: red;">
            <?php echo e($error); ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo e(csrf_token()); ?>">

        <label for="username">Username</label><br>

        <input
            type="text"
            id="username"
            name="username"
            required
            autocomplete="username">

        <br><br>

        <label for="password">Password</label><br>

        <input
            type="password"
            id="password"
            name="password"
            required
            autocomplete="current-password">

        <br><br>

        <button type="submit">Login</button>

    </form>

</body>

</html>