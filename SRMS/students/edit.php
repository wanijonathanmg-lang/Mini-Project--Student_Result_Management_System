
<?php

require_once __DIR__ . '/../includes/bootstrap.php';

require_role(['admin']);

#ini_set('display_errors', '1');
#error_reporting(E_ALL);

$studentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$studentId || $studentId < 1) {
    http_response_code(400);
    exit('Invalid student ID.');
}

// Fetch student details.
$stmt = $pdo->prepare("
    SELECT
        s.student_id,
        s.user_id,
        s.admission_number,
        s.first_name,
        s.last_name,
        s.gender,
        s.date_of_birth,
        s.phone,
        s.admission_date,
        u.username,
        u.email,
        u.status,
        s.programme_id
    FROM students s
    INNER JOIN users u ON s.user_id = u.user_id
    WHERE s.student_id = :id
    LIMIT 1
");

$stmt->execute(['id' => $studentId]);
$student = $stmt->fetch();

if (!$student) {
    http_response_code(404);
    exit('Student not found.');
}

// Fetch available programmes.
$programmes = $pdo->query("
    SELECT programme_id, programme_name
    FROM programmes
    ORDER BY programme_name
")->fetchAll();

$error = '';
$success = '';

// Process submitted form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token()) {
        $error = 'Invalid form submission. Please refresh the page.';
    } else {

        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $gender = $_POST['gender'] ?? '';
        $dob = $_POST['date_of_birth'] ?? '';
        $phone = trim($_POST['phone'] ?? '');
        $programmeId = filter_var(
            $_POST['programme_id'] ?? '',
            FILTER_VALIDATE_INT
        );
        $admissionDate = $_POST['admission_date'] ?? '';
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $status = $_POST['status'] ?? '';

        // Validate required fields.
        if (
            $firstName === '' ||
            $lastName === '' ||
            !$programmeId ||
            $username === '' ||
            $email === ''
        ) {
            $error = 'Please complete all required fields.';
        } elseif (
            !in_array($gender, ['', 'Male', 'Female', 'Other'], true)
        ) {
            $error = 'Invalid gender selected.';
        } elseif (
            !in_array($status, ['active', 'inactive'], true)
        ) {
            $error = 'Invalid account status.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (
            strlen($firstName) > 100 ||
            strlen($lastName) > 100 ||
            strlen($username) > 50 ||
            strlen($email) > 100 ||
            strlen($phone) > 20
        ) {
            $error = 'One or more fields exceed the allowed length.';
        } else {

            // Validate optional dates.
            $validDate = function ($date) {
                if ($date === '') {
                    return true;
                }

                $parsed = DateTime::createFromFormat('!Y-m-d', $date);

                return $parsed && $parsed->format('Y-m-d') === $date;
            };

            if (!$validDate($dob) || !$validDate($admissionDate)) {
                $error = 'Please enter valid dates.';
            } else {

                // Confirm the selected programme exists.
                $checkProgramme = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM programmes
                    WHERE programme_id = ?
                ");
                $checkProgramme->execute([$programmeId]);

                if (!$checkProgramme->fetchColumn()) {
                    $error = 'Please select a valid programme.';
                } else {

                    // Check for duplicate usernames or email addresses.
                    $duplicate = $pdo->prepare("
                        SELECT user_id
                        FROM users
                        WHERE (username = :username OR email = :email)
                        AND user_id != :user_id
                        LIMIT 1
                    ");

                    $duplicate->execute([
                        'username' => $username,
                        'email' => $email,
                        'user_id' => $student['user_id']
                    ]);

                    if ($duplicate->fetch()) {
                        $error = 'Username or email is already in use.';
                    } else {

                        try {
                            $pdo->beginTransaction();

                            // Update student information.
                            // Notice: admission_number is NOT updated.
                            $updateStudent = $pdo->prepare("
                                UPDATE students
                                SET
                                    first_name = :first_name,
                                    last_name = :last_name,
                                    gender = :gender,
                                    date_of_birth = :dob,
                                    phone = :phone,
                                    programme_id = :programme_id,
                                    admission_date = :admission_date
                                WHERE student_id = :student_id
                            ");

                            $updateStudent->execute([
                                'first_name' => $firstName,
                                'last_name' => $lastName,
                                'gender' => $gender === '' ? null : $gender,
                                'dob' => $dob === '' ? null : $dob,
                                'phone' => $phone === '' ? null : $phone,
                                'programme_id' => $programmeId,
                                'admission_date' => $admissionDate === ''
                                    ? null : $admissionDate,
                                'student_id' => $studentId
                            ]);

                            // Update login account information.
                            $updateUser = $pdo->prepare("
                                UPDATE users
                                SET
                                    username = :username,
                                    email = :email,
                                    status = :status
                                WHERE user_id = :user_id
                            ");

                            $updateUser->execute([
                                'username' => $username,
                                'email' => $email,
                                'status' => $status,
                                'user_id' => $student['user_id']
                            ]);

                            $pdo->commit();

                            header(
                                'Location: view.php?id=' .
                                $studentId . '&updated=1'
                            );
                            exit;

                        } catch (PDOException $e) {

                            if ($pdo->inTransaction()) {
                                $pdo->rollBack();
                            }

                            error_log($e->getMessage());

                            $error = 'Unable to update student. Please check the information and try again.';
                        }
                    }
                }
            }
        }

        // Preserve submitted values when validation fails.
        $student['first_name'] = $firstName;
        $student['last_name'] = $lastName;
        $student['gender'] = $gender;
        $student['date_of_birth'] = $dob;
        $student['phone'] = $phone;
        $student['programme_id'] = $programmeId;
        $student['admission_date'] = $admissionDate;
        $student['username'] = $username;
        $student['email'] = $email;
        $student['status'] = $status;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Student | <?php echo e(APP_NAME); ?></title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 35px;
            background: #f3f5f9;
            font-family: Arial, sans-serif;
            color: #14294a;
        }

        .container {
            max-width: 1050px;
            margin: auto;
        }

        .card {
            background: white;
            padding: 30px;
            border: 1px solid #e5e8ed;
            border-radius: 12px;
            margin-top: 25px;
        }

        h1 {
            margin-bottom: 8px;
        }

        .subtitle {
            color: #7b8798;
        }

        .section {
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid #e8ebef;
        }

        .section h2 {
            font-size: 20px;
            margin-bottom: 20px;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .field label {
            display: block;
            font-size: 14px;
            margin-bottom: 8px;
            color: #64748b;
        }

        .field input,
        .field select {
            width: 100%;
            padding: 12px;
            border: 1px solid #dce1e8;
            border-radius: 7px;
            font-size: 15px;
        }

        .field input:focus,
        .field select:focus {
            outline: none;
            border-color: #14294a;
        }

        .field input[readonly] {
            background: #edf0f5;
            color: #65738a;
            cursor: not-allowed;
        }

        .full {
            grid-column: 1 / -1;
        }

        .actions {
            display: flex;
            gap: 12px;
            margin-top: 30px;
        }

        .btn {
            padding: 13px 22px;
            border: none;
            border-radius: 7px;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
            font-size: 15px;
        }

        .primary {
            background: #14294a;
            color: white;
        }

        .secondary {
            background: #e8edf5;
            color: #14294a;
        }

        .error {
            background: #fdeaea;
            color: #b42318;
            padding: 13px;
            border-radius: 7px;
            margin-top: 20px;
        }

        @media (max-width: 650px) {
            body {
                padding: 15px;
            }

            .grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Edit Student</h1>
    <p class="subtitle">
        Update student details and account information.
    </p>

    <div class="card">

        <?php if ($error !== ''): ?>
            <div class="error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo e(csrf_token()); ?>"
            >

            <div class="section">
                <h2>Personal Information</h2>

                <div class="grid">

                    <div class="field">
                        <label>First Name *</label>
                        <input
                            type="text"
                            name="first_name"
                            maxlength="100"
                            value="<?php echo e($student['first_name']); ?>"
                            required
                        >
                    </div>

                    <div class="field">
                        <label>Last Name *</label>
                        <input
                            type="text"
                            name="last_name"
                            maxlength="100"
                            value="<?php echo e($student['last_name']); ?>"
                            required
                        >
                    </div>

                    <div class="field">
                        <label>Gender</label>
                        <select name="gender">
                            <option value="">Select Gender</option>
                            <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
                                <option
                                    value="<?php echo e($g); ?>"
                                    <?php echo $student['gender'] === $g ? 'selected' : ''; ?>
                                >
                                    <?php echo e($g); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label>Date of Birth</label>
                        <input
                            type="date"
                            name="date_of_birth"
                            value="<?php echo e($student['date_of_birth'] ?? ''); ?>"
                        >
                    </div>

                    <div class="field">
                        <label>Phone Number</label>
                        <input
                            type="text"
                            name="phone"
                            maxlength="20"
                            value="<?php echo e($student['phone'] ?? ''); ?>"
                        >
                    </div>

                </div>
            </div>

            <div class="section">
                <h2>Academic Information</h2>

                <div class="grid">

                    <div class="field">
                        <label>Programme *</label>
                        <select name="programme_id" required>
                            <option value="">Select Programme</option>

                            <?php foreach ($programmes as $programme): ?>
                                <option
                                    value="<?php echo e($programme['programme_id']); ?>"
                                    <?php echo (int)$student['programme_id'] === (int)$programme['programme_id'] ? 'selected' : ''; ?>
                                >
                                    <?php echo e($programme['programme_name']); ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="field">
                        <label>Admission Date</label>
                        <input
                            type="date"
                            name="admission_date"
                            value="<?php echo e($student['admission_date'] ?? ''); ?>"
                        >
                    </div>

                    <div class="field">
                        <label>Admission Number — Permanent</label>
                        <input
                            type="text"
                            value="<?php echo e($student['admission_number']); ?>"
                            readonly
                        >
                    </div>

                </div>
            </div>

            <div class="section">
                <h2>Login Information</h2>

                <div class="grid">

                    <div class="field">
                        <label>Username *</label>
                        <input
                            type="text"
                            name="username"
                            maxlength="50"
                            value="<?php echo e($student['username']); ?>"
                            required
                        >
                    </div>

                    <div class="field">
                        <label>Email Address *</label>
                        <input
                            type="email"
                            name="email"
                            maxlength="100"
                            value="<?php echo e($student['email']); ?>"
                            required
                        >
                    </div>

                    <div class="field">
                        <label>Account Status *</label>
                        <select name="status" required>
                            <option
                                value="active"
                                <?php echo $student['status'] === 'active' ? 'selected' : ''; ?>
                            >
                                Active
                            </option>

                            <option
                                value="inactive"
                                <?php echo $student['status'] === 'inactive' ? 'selected' : ''; ?>
                            >
                                Inactive
                            </option>
                        </select>
                    </div>

                </div>
            </div>

            <div class="actions">
                <button type="submit" class="btn primary">
                    Save Changes
                </button>

                <a
                    href="view.php?id=<?php echo (int)$studentId; ?>"
                    class="btn secondary"
                >
                    Cancel
                </a>
            </div>

        </form>
    </div>

</div>

</body>
</html>
