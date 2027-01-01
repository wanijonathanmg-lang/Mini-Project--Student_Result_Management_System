<?php

require_once __DIR__ . '/includes/bootstrap.php';

// Only logged-in students can access this page.
// Only logged-in students and lecturers can access this page.
require_login();

if (!in_array($_SESSION['role'] ?? '', ['student', 'lecturer'], true)) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

// Retrieve the student's password information.
$stmt = $pdo->prepare(
    "SELECT password, must_change_password
     FROM users
     WHERE user_id = :user_id
     LIMIT 1"
);

$stmt->execute([
    'user_id' => $_SESSION['user_id']
]);

$user = $stmt->fetch();

// Account not found.
if (!$user) {
    session_unset();
    session_destroy();

    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

// Password has already been changed.
if ((int) $user['must_change_password'] !== 1) {
    $_SESSION['must_change_password'] = 0;

    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token()) {
        $error = 'Invalid form submission. Please refresh and try again.';
    } else {

        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (
            $currentPassword === '' ||
            $newPassword === '' ||
            $confirmPassword === ''
        ) {
            $error = 'Please complete all password fields.';
        } elseif (!password_verify($currentPassword, $user['password'])) {
            $error = 'Your current password is incorrect.';
        } elseif (strlen($newPassword) < 12) {
            $error = 'Your new password must contain at least 12 characters.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'The new passwords do not match.';
        } elseif ($newPassword === $currentPassword) {
            $error = 'Your new password must be different from your temporary password.';
        } else {

            $newPasswordHash = password_hash(
                $newPassword,
                PASSWORD_DEFAULT
            );

            try {

                $update = $pdo->prepare(
                    "UPDATE users
                     SET password = :password,
                         must_change_password = 0
                     WHERE user_id = :user_id
                       AND must_change_password = 1"
                );

                $update->execute([
                    'password' => $newPasswordHash,
                    'user_id' => $_SESSION['user_id']
                ]);

                if ($update->rowCount() === 1) {

                    $_SESSION['must_change_password'] = 0;

                    // Regenerate session ID after password change.
                    session_regenerate_id(true);

                    // Generate a fresh CSRF token.
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    header('Location: ' . BASE_URL . '/dashboard.php');
                    exit;
                } else {
                    $error = 'Password update could not be completed. Please try again.';
                }
            } catch (PDOException $e) {

                error_log('SRMS password update failed: ' . $e->getMessage());

                $error = 'Something went wrong. Please try again.';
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

    <title>Change Password | <?php echo e(APP_NAME); ?></title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f3f5f9;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px;
            color: #142947;
        }

        .password-container {
            width: 100%;
            max-width: 480px;
        }

        .brand {
            text-align: center;
            margin-bottom: 25px;
        }

        .brand h1 {
            font-size: 30px;
            color: #132846;
            letter-spacing: -1px;
        }

        .brand h1 span {
            color: #d5ad64;
        }

        .brand p {
            color: #7c899b;
            font-size: 13px;
            margin-top: 7px;
        }

        .password-card {
            background: #ffffff;
            padding: 38px;
            border-radius: 14px;
            box-shadow: 0 8px 30px rgba(20, 41, 71, 0.08);
            border: 1px solid #e7ebf1;
        }

        .card-icon {
            width: 58px;
            height: 58px;
            background: #eaf0f8;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
            margin-bottom: 22px;
        }

        .password-card h2 {
            font-size: 25px;
            margin-bottom: 10px;
            color: #142947;
        }

        .description {
            color: #7b8798;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 25px;
        }

        .alert {
            padding: 13px 15px;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.5;
            margin-bottom: 20px;
        }

        .alert-error {
            background: #fff0f0;
            border: 1px solid #ffd4d4;
            color: #bd3030;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #344761;
            margin-bottom: 9px;
        }

        .password-input {
            position: relative;
        }

        .password-input input {
            width: 100%;
            height: 48px;
            padding: 0 75px 0 14px;
            border: 1px solid #dce2eb;
            border-radius: 8px;
            font-size: 14px;
            color: #142947;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .password-input input:focus {
            border-color: #244b79;
            box-shadow: 0 0 0 3px rgba(36, 75, 121, 0.10);
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #31547e;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            padding: 5px;
        }

        .password-requirements {
            background: #f5f7fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 22px;
        }

        .password-requirements h3 {
            font-size: 12px;
            margin-bottom: 9px;
            color: #344761;
        }

        .password-requirements p {
            font-size: 12px;
            color: #778599;
            line-height: 1.8;
        }

        .submit-button {
            width: 100%;
            height: 49px;
            background: #142947;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }

        .submit-button:hover {
            background: #203f67;
        }

        .secure-note {
            text-align: center;
            margin-top: 22px;
            font-size: 12px;
            color: #929dad;
        }

        .page-footer {
            text-align: center;
            margin-top: 22px;
            color: #929dad;
            font-size: 12px;
        }

        @media (max-width: 480px) {

            body {
                padding: 15px;
            }

            .password-card {
                padding: 25px 20px;
            }

            .brand h1 {
                font-size: 26px;
            }

        }
    </style>

</head>

<body>

    <div class="password-container">

        <div class="brand">

            <h1>SRMS<span>.</span></h1>

            <p>University Academic Portal</p>

        </div>


        <div class="password-card">

            <div class="card-icon">
                🔐
            </div>

            <h2>Change Your Password</h2>

            <p class="description">
                Welcome to SRMS! Your account was created with a
                temporary password. Please create a new password
                to secure your account and continue.
            </p>


            <?php if ($error !== ''): ?>

                <div class="alert alert-error">
                    <?php echo e($error); ?>
                </div>

            <?php endif; ?>


            <form method="POST" action="">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo e(csrf_token()); ?>">


                <div class="form-group">

                    <label for="current_password">
                        Current Temporary Password
                    </label>

                    <div class="password-input">

                        <input
                            type="password"
                            id="current_password"
                            name="current_password"
                            required
                            autocomplete="current-password">

                        <button
                            type="button"
                            class="toggle-password"
                            data-target="current_password">
                            Show
                        </button>

                    </div>

                </div>


                <div class="form-group">

                    <label for="new_password">
                        New Password
                    </label>

                    <div class="password-input">

                        <input
                            type="password"
                            id="new_password"
                            name="new_password"
                            minlength="12"
                            maxlength="72"
                            required
                            autocomplete="new-password">

                        <button
                            type="button"
                            class="toggle-password"
                            data-target="new_password">
                            Show
                        </button>

                    </div>

                </div>


                <div class="form-group">

                    <label for="confirm_password">
                        Confirm New Password
                    </label>

                    <div class="password-input">

                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            minlength="12"
                            maxlength="72"
                            required
                            autocomplete="new-password">

                        <button
                            type="button"
                            class="toggle-password"
                            data-target="confirm_password">
                            Show
                        </button>

                    </div>

                </div>


                <div class="password-requirements">

                    <h3>Password Requirements</h3>

                    <p>
                        • At least 12 characters long<br>
                        • Must match the confirmation password<br>
                        • Must be different from your temporary password
                    </p>

                </div>


                <button
                    type="submit"
                    class="submit-button">
                    Change Password
                </button>

            </form>


            <p class="secure-note">
                🔒 Your password is securely encrypted before storage.
            </p>

        </div>


        <div class="page-footer">

            Student Result Management System

            &copy; <?php echo date('Y'); ?>

        </div>

    </div>


    <script>
        // Show and hide password fields.
        document.querySelectorAll('.toggle-password').forEach(button => {

            button.addEventListener('click', function() {

                const input = document.getElementById(
                    this.dataset.target
                );

                if (input.type === 'password') {
                    input.type = 'text';
                    this.textContent = 'Hide';
                } else {
                    input.type = 'password';
                    this.textContent = 'Show';
                }

            });

        });
    </script>

</body>

</html>