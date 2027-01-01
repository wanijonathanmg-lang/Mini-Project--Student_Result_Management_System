<?php

require_once __DIR__ . '/../includes/bootstrap.php';

// Only administrators can register students.
require_role(['admin']);
// Prevent caching of pages that may display temporary credentials.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$error = '';
$success = '';
$generatedCredentials = null;

$programmes = $pdo->query(
    "SELECT programme_id, programme_name, programme_code
     FROM programmes
     ORDER BY programme_name"
)->fetchAll();

// Process submitted registration form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token()) {
        $error = 'Invalid form submission. Please refresh the page.';
    } else {

        // Collect form data.
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $gender = $_POST['gender'] ?? '';
        $dateOfBirth = $_POST['date_of_birth'] ?? '';
        $phone = trim($_POST['phone'] ?? '');
        $programmeId = (int) ($_POST['programme_id'] ?? 0);
        $admissionDate = $_POST['admission_date'] ?? '';
        $email = trim($_POST['email'] ?? '');


        // Basic validation.
        if (
            $firstName === '' ||
            $lastName === '' ||

            $email === '' ||

            $programmeId <= 0
        ) {
            $error = 'Please complete all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (
            !in_array($gender, ['Male', 'Female', 'Other'], true)
            && $gender !== ''
        ) {
            $error = 'Please select a valid gender.';
        } else {

            try {

                // Confirm that the selected programme exists.
                $programmeStmt = $pdo->prepare(
                    "SELECT programme_id, programme_code
                     FROM programmes
                     WHERE programme_id = :programme_id"
                );

                $programmeStmt->execute([
                    'programme_id' => $programmeId
                ]);

                $programme = $programmeStmt->fetch();

                if (!$programme) {
                    throw new RuntimeException(
                        'Selected programme does not exist.'
                    );
                }
                // Generate a secure temporary password.
                $temporaryPassword = bin2hex(random_bytes(12));

                $passwordHash = password_hash(
                    $temporaryPassword,
                    PASSWORD_DEFAULT
                );



                // Generate a temporary unique username.
                // It will be replaced with the admission number.
                $temporaryUsername = 'TMP-' . bin2hex(random_bytes(12));

                $pdo->beginTransaction();

                $userStmt = $pdo->prepare(
                    "INSERT INTO users
        (
            username,
            email,
            password,
            role,
            status,
            must_change_password
        )
     VALUES
        (
            :username,
            :email,
            :password,
            'student',
            'active',
            1
        )"
                );

                $userStmt->execute([
                    'username' => $temporaryUsername,
                    'email' => $email,
                    'password' => $passwordHash
                ]);

                $userId = (int) $pdo->lastInsertId();

                // Temporary unique admission number.
                // It will be replaced immediately below.
                $temporaryNumber = 'TEMP-' . bin2hex(random_bytes(16));

                // Create student profile.
                $studentStmt = $pdo->prepare(
                    "INSERT INTO students
                        (
                            user_id,
                            programme_id,
                            admission_number,
                            first_name,
                            last_name,
                            gender,
                            date_of_birth,
                            phone,
                            admission_date
                        )
                     VALUES
                        (
                            :user_id,
                            :programme_id,
                            :admission_number,
                            :first_name,
                            :last_name,
                            :gender,
                            :date_of_birth,
                            :phone,
                            :admission_date
                        )"
                );

                $studentStmt->execute([
                    'user_id' => $userId,
                    'programme_id' => $programmeId,
                    'admission_number' => $temporaryNumber,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'gender' => $gender !== '' ? $gender : null,
                    'date_of_birth' => $dateOfBirth !== ''
                        ? $dateOfBirth : null,
                    'phone' => $phone !== '' ? $phone : null,
                    'admission_date' => $admissionDate !== ''
                        ? $admissionDate : null
                ]);

                // Use the generated student ID for the sequence.
                $studentId = (int) $pdo->lastInsertId();

                // Generate the final admission number.
                $year = $admissionDate !== ''
                    ? date('Y', strtotime($admissionDate))
                    : date('Y');

                $programmeCode = strtoupper(
                    preg_replace(
                        '/[^A-Za-z0-9]/',
                        '',
                        $programme['programme_code']
                    )
                );

                $admissionNumber = sprintf(
                    'MU%s%s%06d',
                    $year,
                    $programmeCode,
                    $studentId
                );

                // Replace temporary number.
                $updateStmt = $pdo->prepare(
                    "UPDATE students
                     SET admission_number = :admission_number
                     WHERE student_id = :student_id"
                );

                $updateStmt->execute([
                    'admission_number' => $admissionNumber,
                    'student_id' => $studentId


                ]);
                // Use the admission number as the student's username.
                $usernameStmt = $pdo->prepare(
                    "UPDATE users
     SET username = :username
     WHERE user_id = :user_id"
                );

                $usernameStmt->execute([
                    'username' => $admissionNumber,
                    'user_id' => $userId
                ]);
                // Commit both records together.
                $pdo->commit();

                // Keep credentials temporarily in the administrator's session.
                $_SESSION['new_student_credentials'] = [
                    'admission_number' => $admissionNumber,
                    'username' => $admissionNumber,
                    'password' => $temporaryPassword
                ];

                header('Location: create.php?created=1');
                exit;
            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                // Handle duplicate username/email/admission number.
                if (
                    $e instanceof PDOException &&
                    $e->getCode() === '23000'
                ) {
                    $error = 'Username, email or admission number already exists.';
                } elseif ($e instanceof RuntimeException) {
                    $error = $e->getMessage();
                } else {
                    error_log('Student registration error: ' . $e->getMessage());
                    $error = 'Registration failed. Please try again.';
                }
            }
        }
    }
}

if (isset($_GET['created']) && $_GET['created'] === '1') {

    $generatedCredentials =
        $_SESSION['new_student_credentials'] ?? null;

    unset($_SESSION['new_student_credentials']);

    if ($generatedCredentials !== null) {
        $success = 'Student registered successfully!';
    }
}


?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register Student | SRMS</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/students.css">
</head>

<body>

    <div class="page-content">

        <div class="welcome-section">
            <h1>Register New Student</h1>
            <p>Create a student account and academic profile.</p>
        </div>

        <?php if ($error !== ''): ?>
            <p style="color: red;">
                <?php echo e($error); ?>
            </p>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <p style="color: green;">
                <?php echo e($success); ?>
            </p>
        <?php endif; ?>
        <?php if ($generatedCredentials !== null): ?>

            <div class="module-card">

                <h2>Student Login Credentials</h2>

                <p>
                    Registration successful. Provide these credentials
                    securely to the student.
                </p>

                <p>
                    <strong>Admission Number:</strong>
                    <?php echo e($generatedCredentials['admission_number']); ?>
                </p>

                <p>
                    <strong>Username:</strong>
                    <?php echo e($generatedCredentials['username']); ?>
                </p>

                <p>
                    <strong>Temporary Password:</strong>
                    <code><?php echo e($generatedCredentials['password']); ?></code>
                </p>

                <p>
                    The student must change this password after their first login.
                </p>


                <button
                    type="button"
                    id="copyCredentialsButton">
                    Copy Credentials
                </button>

                <script>
                    const credentialsText = <?php
                                            echo json_encode(
                                                "Username: " . $generatedCredentials['username'] .
                                                    "\nTemporary Password: " . $generatedCredentials['password'],
                                                JSON_HEX_TAG |
                                                    JSON_HEX_APOS |
                                                    JSON_HEX_AMP |
                                                    JSON_HEX_QUOT
                                            );
                                            ?>;

                    document
                        .getElementById('copyCredentialsButton')
                        .addEventListener('click', async function() {
                            try {
                                await navigator.clipboard.writeText(credentialsText);
                                alert('Credentials copied successfully.');
                            } catch (error) {
                                alert('Unable to copy credentials. Please copy them manually.');
                            }
                        });
                </script>


            </div>

        <?php endif; ?>


        <div class="module-card student-form">

            <form method="POST" action="">

                <input type="hidden"
                    name="csrf_token"
                    value="<?php echo e(csrf_token()); ?>">


                <!-- PERSONAL INFORMATION -->
                <section class="form-section">

                    <h2>Personal Information</h2>

                    <div class="form-grid">

                        <div class="form-group">
                            <label>First Name *</label>
                            <input
                                type="text"
                                name="first_name"
                                maxlength="100"
                                required>
                        </div>

                        <div class="form-group">
                            <label>Last Name *</label>
                            <input
                                type="text"
                                name="last_name"
                                maxlength="100"
                                required>
                        </div>

                        <div class="form-group">
                            <label>Gender</label>
                            <select name="gender">
                                <option value="">Select Gender</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Date of Birth</label>
                            <input type="date" name="date_of_birth">
                        </div>

                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="tel" name="phone" maxlength="20">
                        </div>

                    </div>

                </section>

                <!-- ACADEMIC INFORMATION -->
                <section class="form-section">
                    <h2>Academic Information</h2>

                    <div class="form-grid">

                        <div class="form-group">
                            <label>Programme *</label>

                            <select name="programme_id" required>
                                <option value="">Select Programme</option>

                                <?php foreach ($programmes as $programme): ?>
                                    <option value="<?php echo e($programme['programme_id']); ?>">
                                        <?php echo e($programme['programme_name']); ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div class="form-group">
                            <label>Admission Date</label>
                            <input type="date" name="admission_date">
                        </div>

                        <div class="form-group">
                            <label>Admission Number</label>
                            <input type="text"
                                value="Automatically generated"
                                disabled>
                        </div>

                    </div>
                </section>

                <!-- LOGIN INFORMATION -->
                <section class="form-section">

                    <h2>Login Information</h2>

                    <p>
                        The system will automatically generate the student's
                        username and temporary password after registration.
                    </p>

                    <div class="form-grid">

                        <div class="form-group">

                            <label>Email Address *</label>

                            <input
                                type="email"
                                name="email"
                                maxlength="100"
                                required
                                autocomplete="email">

                        </div>

                    </div>

                </section>



                <!-- FORM ACTIONS -->
                <div class="form-actions">
                    <button type="submit" class="primary-button">
                        Register Student
                    </button>

                    <a href="../dashboard.php" class="cancel-button">
                        Cancel
                    </a>
                </div>

            </form>

        </div>
    </div>


    </div>

</body>

</html>