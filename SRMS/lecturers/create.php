
<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role(['admin']);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$errors = [];
$first_name = '';
$last_name = '';
$staff_number = '';
$department_id = '';
$email = '';
$phone = '';

// Fetch departments
$stmt = $pdo->query(
    "SELECT department_id, department_name, department_code
     FROM departments
     ORDER BY department_name ASC"
);
$departments = $stmt->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token()) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';
    }

    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $staff_number = strtoupper(trim($_POST['staff_number'] ?? ''));
    $department_id = $_POST['department_id'] ?? '';
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');

    // Validate first name
    if ($first_name === '') {
        $errors[] = 'First name is required.';
    }

    // Validate last name
    if ($last_name === '') {
        $errors[] = 'Last name is required.';
    }

    // Validate staff number
    if ($staff_number === '') {
        $errors[] = 'Staff number is required.';
    } elseif (!preg_match('/^[A-Z0-9_-]{3,50}$/', $staff_number)) {
        $errors[] = 'Staff number must contain 3–50 letters, numbers, hyphens or underscores.';
    }

    // Validate department
    $validDepartmentIds = array_map(
        'intval',
        array_column($departments, 'department_id')
    );

    if (
        !filter_var($department_id, FILTER_VALIDATE_INT) ||
        !in_array((int)$department_id, $validDepartmentIds, true)
    ) {
        $errors[] = 'Please select a valid department.';
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Validate phone
    if (
        $phone !== '' &&
        !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)
    ) {
        $errors[] = 'Please enter a valid phone number.';
    }

    if (!$errors) {

        try {
            // Generate temporary password
            $temporaryPassword = bin2hex(random_bytes(6));

            // Hash password
            $passwordHash = password_hash(
                $temporaryPassword,
                PASSWORD_DEFAULT
            );

            // Use staff number as username
            $username = $staff_number;

            // Start transaction
            $pdo->beginTransaction();

            // Create lecturer login account
            $stmt = $pdo->prepare(
                "INSERT INTO users
                    (username, email, password, role, status, must_change_password)
                 VALUES
                    (:username, :email, :password, 'lecturer', 'active', 1)"
            );

            $stmt->execute([
                'username' => $username,
                'email' => $email,
                'password' => $passwordHash
            ]);

            $userId = (int)$pdo->lastInsertId();

            // Create lecturer profile
            $stmt = $pdo->prepare(
                "INSERT INTO lecturers
                    (user_id, department_id, staff_number,
                     first_name, last_name, phone)
                 VALUES
                    (:user_id, :department_id, :staff_number,
                     :first_name, :last_name, :phone)"
            );

            $stmt->execute([
                'user_id' => $userId,
                'department_id' => (int)$department_id,
                'staff_number' => $staff_number,
                'first_name' => $first_name,
                'last_name' => $last_name,
                'phone' => $phone !== '' ? $phone : null
            ]);

            $lecturerId = (int)$pdo->lastInsertId();

            // Commit transaction
            $pdo->commit();

            // Store credentials temporarily for one-time display
            $_SESSION['new_lecturer_credentials'] = [
                'lecturer_id' => $lecturerId,
                'name' => $first_name . ' ' . $last_name,
                'staff_number' => $staff_number,
                'username' => $username,
                'password' => $temporaryPassword,
                'email' => $email
            ];

            header(
                'Location: ' . BASE_URL . '/lecturers/create.php?created=1'
            );
            exit;

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($e->getCode() === '23000') {
                $errors[] = 'The staff number, username or email already exists.';
            } else {
                error_log('Lecturer registration failed: ' . $e->getMessage());
                $errors[] = 'Unable to register lecturer. Please try again.';
            }

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Lecturer registration error: ' . $e->getMessage());
            $errors[] = 'An unexpected error occurred. Please try again.';
        }
    }
}

// Retrieve credentials after successful registration
$createdLecturer = null;

if (isset($_GET['created'])) {
    $createdLecturer = $_SESSION['new_lecturer_credentials'] ?? null;
    unset($_SESSION['new_lecturer_credentials']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Lecturer | <?= e(APP_NAME) ?></title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/students.css">

    <style>
        .lecturer-form-container {
            max-width: 950px;
            margin: 30px auto;
        }

        .lecturer-form-card {
            background: #fff;
            padding: 30px;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 13px;
            border: 1px solid #d1d5db;
            border-radius: 7px;
            font-size: 15px;
            box-sizing: border-box;
        }

        .form-note {
            color: #7b8493;
            font-size: 13px;
            margin-top: 7px;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 15px;
        }

        .btn-primary {
            background: #18304f;
            color: white;
            border: none;
            padding: 13px 22px;
            border-radius: 7px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-secondary {
            padding: 13px 22px;
            border-radius: 7px;
            background: #e5e7eb;
            color: #1f2937;
            text-decoration: none;
        }

        .error-box {
            background: #fee2e2;
            color: #991b1b;
            padding: 14px 18px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .success-box {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            padding: 22px;
            border-radius: 9px;
            margin-bottom: 25px;
        }

        .credentials-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }

        .credentials-table td {
            padding: 10px;
            border-bottom: 1px solid #d1fae5;
            word-break: break-word;
        }

        .copy-btn {
            background: #065f46;
            color: white;
            padding: 10px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        @media (max-width: 650px) {
            .form-grid {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .lecturer-form-card {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<div class="lecturer-form-container">

    <div class="page-header">
        <h1>Add New Lecturer</h1>
        <p>Register a lecturer and create their system login account.</p>
    </div>

    <?php if ($createdLecturer): ?>

        <div class="success-box">

            <h2>Lecturer Registered Successfully!</h2>

            <p>
                The lecturer profile and login account have been created.
                Copy these credentials and provide them securely to the lecturer.
            </p>

            <table class="credentials-table">
                <tr>
                    <td><strong>Lecturer Name</strong></td>
                    <td><?= e($createdLecturer['name']) ?></td>
                </tr>

                <tr>
                    <td><strong>Staff Number</strong></td>
                    <td><?= e($createdLecturer['staff_number']) ?></td>
                </tr>

                <tr>
                    <td><strong>Username</strong></td>
                    <td><?= e($createdLecturer['username']) ?></td>
                </tr>

                <tr>
                    <td><strong>Temporary Password</strong></td>
                    <td><?= e($createdLecturer['password']) ?></td>
                </tr>

                <tr>
                    <td><strong>Email</strong></td>
                    <td><?= e($createdLecturer['email']) ?></td>
                </tr>
            </table>

            <button type="button" class="copy-btn" id="copyCredentials">
                Copy Login Credentials
            </button>

            <p id="copyMessage" aria-live="polite"></p>

        </div>

    <?php endif; ?>

    <?php if ($errors): ?>
        <div class="error-box">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="lecturer-form-card">

        <form method="POST" action="">

            <input type="hidden" name="csrf_token"
                   value="<?= e(csrf_token()) ?>">

            <div class="form-grid">

                <div class="form-group">
                    <label for="first_name">First Name</label>
                    <input
                        type="text"
                        id="first_name"
                        name="first_name"
                        value="<?= e($first_name) ?>"
                        maxlength="100"
                        required>
                </div>

                <div class="form-group">
                    <label for="last_name">Last Name</label>
                    <input
                        type="text"
                        id="last_name"
                        name="last_name"
                        value="<?= e($last_name) ?>"
                        maxlength="100"
                        required>
                </div>

                <div class="form-group">
                    <label for="staff_number">Staff Number</label>
                    <input
                        type="text"
                        id="staff_number"
                        name="staff_number"
                        placeholder="e.g. MU-LEC-001"
                        value="<?= e($staff_number) ?>"
                        maxlength="50"
                        required>

                    <p class="form-note">
                        This will also become the lecturer's username.
                    </p>
                </div>

                <div class="form-group">
                    <label for="department_id">Department</label>
                    <select id="department_id" name="department_id" required>
                        <option value="">Select Department</option>

                        <?php foreach ($departments as $department): ?>
                            <option
                                value="<?= e($department['department_id']) ?>"
                                <?= (string)$department_id === (string)$department['department_id'] ? 'selected' : '' ?>>
                                <?= e($department['department_name']) ?>
                                (<?= e($department['department_code']) ?>)
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="lecturer@example.com"
                        value="<?= e($email) ?>"
                        maxlength="100"
                        required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        placeholder="Optional"
                        value="<?= e($phone) ?>"
                        maxlength="20">
                </div>

            </div>

            <div class="form-actions">

                <button type="submit" class="btn-primary">
                    Register Lecturer
                </button>

                <a href="<?= BASE_URL ?>/lecturers/index.php"
                   class="btn-secondary">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>

<?php if ($createdLecturer): ?>
<script>
const credentials = <?= json_encode(
    "Staff Number: " . $createdLecturer['staff_number'] . "\n" .
    "Username: " . $createdLecturer['username'] . "\n" .
    "Temporary Password: " . $createdLecturer['password'] . "\n" .
    "Email: " . $createdLecturer['email'],
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

document.getElementById('copyCredentials').addEventListener('click', async function () {
    const message = document.getElementById('copyMessage');

    try {
        await navigator.clipboard.writeText(credentials);
        message.textContent = 'Credentials copied successfully.';
    } catch (error) {
        message.textContent = 'Copy failed. Please copy the credentials manually.';
    }
});
</script>
<?php endif; ?>

</body>
</html>
