
<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role(['admin']);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// Validate lecturer ID
$lecturerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$lecturerId || $lecturerId < 1) {
    header('Location: ' . BASE_URL . '/lecturers/index.php');
    exit;
}

// Fetch lecturer information
$stmt = $pdo->prepare(
    "SELECT
        l.lecturer_id,
        l.user_id,
        l.staff_number,
        l.first_name,
        l.last_name,
        l.department_id,
        l.phone,
        u.email
     FROM lecturers l
     INNER JOIN users u ON l.user_id = u.user_id
     WHERE l.lecturer_id = :lecturer_id
     LIMIT 1"
);

$stmt->execute(['lecturer_id' => $lecturerId]);
$lecturer = $stmt->fetch();

if (!$lecturer) {
    header('Location: ' . BASE_URL . '/lecturers/index.php?not_found=1');
    exit;
}

// Fetch departments
$stmt = $pdo->query(
    "SELECT department_id, department_name, department_code
     FROM departments
     ORDER BY department_name ASC"
);

$departments = $stmt->fetchAll();

$errors = [];

$first_name = $lecturer['first_name'];
$last_name = $lecturer['last_name'];
$department_id = (string)$lecturer['department_id'];
$email = $lecturer['email'];
$phone = $lecturer['phone'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF protection
    if (!verify_csrf_token()) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';
    }

    // Retrieve submitted values
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $department_id = $_POST['department_id'] ?? '';
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');

    // Validate first name
    if ($first_name === '' || strlen($first_name) > 100) {
        $errors[] = 'First name is required and must not exceed 100 characters.';
    }

    // Validate last name
    if ($last_name === '' || strlen($last_name) > 100) {
        $errors[] = 'Last name is required and must not exceed 100 characters.';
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
    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 100
    ) {
        $errors[] = 'Please enter a valid email address (maximum 100 characters).';
    }

    // Validate phone
    if (
        $phone !== '' &&
        (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone))
    ) {
        $errors[] = 'Please enter a valid phone number.';
    }

    if (!$errors) {

        try {

            $pdo->beginTransaction();

            // Update lecturer profile
            $stmt = $pdo->prepare(
                "UPDATE lecturers
                 SET first_name = :first_name,
                     last_name = :last_name,
                     department_id = :department_id,
                     phone = :phone
                 WHERE lecturer_id = :lecturer_id"
            );

            $stmt->execute([
                'first_name' => $first_name,
                'last_name' => $last_name,
                'department_id' => (int)$department_id,
                'phone' => $phone !== '' ? $phone : null,
                'lecturer_id' => $lecturerId
            ]);

            // Update login account email
            $stmt = $pdo->prepare(
                "UPDATE users
                 SET email = :email
                 WHERE user_id = :user_id"
            );

            $stmt->execute([
                'email' => $email,
                'user_id' => $lecturer['user_id']
            ]);

            $pdo->commit();

            header(
                'Location: ' . BASE_URL .
                '/lecturers/view.php?id=' . $lecturerId . '&updated=1'
            );
            exit;

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($e->getCode() === '23000') {
                $errors[] = 'This email address is already registered to another account.';
            } else {
                error_log('Lecturer update failed: ' . $e->getMessage());
                $errors[] = 'Unable to update lecturer information. Please try again.';
            }

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Lecturer update error: ' . $e->getMessage());
            $errors[] = 'An unexpected error occurred. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Lecturer | <?= e(APP_NAME) ?></title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/students.css">

    <style>
        .edit-container {
            max-width: 950px;
            margin: 30px auto;
            padding: 20px;
        }

        .edit-card {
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
            color: #344054;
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

        .form-group input:disabled {
            background: #f3f4f6;
            color: #6b7280;
            cursor: not-allowed;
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

        @media (max-width: 650px) {
            .form-grid {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .edit-card {
                padding: 20px;
            }
        }
    </style>

</head>

<body>

<div class="edit-container">

    <div class="page-header">
        <h1>Edit Lecturer</h1>
        <p>Update lecturer profile and account information.</p>
    </div>

    <?php if ($errors): ?>

        <div class="error-box">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>

    <?php endif; ?>

    <div class="edit-card">

        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <div class="form-grid">

                <div class="form-group">
                    <label for="first_name">First Name</label>

                    <input
                        type="text"
                        id="first_name"
                        name="first_name"
                        value="<?= e($first_name) ?>"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="last_name">Last Name</label>

                    <input
                        type="text"
                        id="last_name"
                        name="last_name"
                        value="<?= e($last_name) ?>"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="staff_number">Staff Number</label>

                    <input
                        type="text"
                        id="staff_number"
                        value="<?= e($lecturer['staff_number']) ?>"
                        disabled
                    >

                    <p class="form-note">
                        Staff number cannot be changed here.
                    </p>
                </div>

                <div class="form-group">
                    <label for="department_id">Department</label>

                    <select
                        id="department_id"
                        name="department_id"
                        required
                    >

                        <option value="">Select Department</option>

                        <?php foreach ($departments as $department): ?>

                            <option
                                value="<?= e($department['department_id']) ?>"
                                <?= (string)$department_id === (string)$department['department_id'] ? 'selected' : '' ?>
                            >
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
                        value="<?= e($email) ?>"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        value="<?= e($phone) ?>"
                        maxlength="20"
                        placeholder="Optional"
                    >
                </div>

            </div>

            <div class="form-actions">

                <button type="submit" class="btn-primary">
                    Save Changes
                </button>

                <a
                    href="<?= BASE_URL ?>/lecturers/view.php?id=<?= (int)$lecturerId ?>"
                    class="btn-secondary"
                >
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>

</body>
</html>
