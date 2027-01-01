
<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role(['admin']);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$errors = [];
$success = '';

$course_code = '';
$course_name = '';
$programme_id = '';
$credit_hours = '';
$semester_number = '';

// Fetch available programmes
$stmt = $pdo->query(
    "SELECT programme_id, programme_name, programme_code
     FROM programmes
     ORDER BY programme_name ASC"
);
$programmes = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token()) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';
    }

    $course_code = strtoupper(trim($_POST['course_code'] ?? ''));
    $course_name = trim($_POST['course_name'] ?? '');
    $programme_id = $_POST['programme_id'] ?? '';
    $credit_hours = $_POST['credit_hours'] ?? '';
    $semester_number = $_POST['semester_number'] ?? '';

    if ($course_code === '') {
        $errors[] = 'Course code is required.';
    } elseif (!preg_match('/^[A-Z0-9_-]{2,20}$/', $course_code)) {
        $errors[] = 'Course code must contain 2–20 letters, numbers, hyphens or underscores.';
    }

    if ($course_name === '') {
        $errors[] = 'Course name is required.';
    }

    if (
        !filter_var($programme_id, FILTER_VALIDATE_INT) ||
        !in_array((int)$programme_id, array_column($programmes, 'programme_id'), true)
    ) {
        $errors[] = 'Please select a valid programme.';
    }

    if (
        !filter_var($credit_hours, FILTER_VALIDATE_INT) ||
        (int)$credit_hours < 1 ||
        (int)$credit_hours > 10
    ) {
        $errors[] = 'Credit hours must be between 1 and 10.';
    }

    if (
        !filter_var($semester_number, FILTER_VALIDATE_INT) ||
        (int)$semester_number < 1 ||
        (int)$semester_number > 12
    ) {
        $errors[] = 'Semester number must be between 1 and 12.';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO courses
                    (programme_id, course_code, course_name, credit_hours, semester_number)
                 VALUES
                    (:programme_id, :course_code, :course_name, :credit_hours, :semester_number)"
            );

            $stmt->execute([
                'programme_id' => (int)$programme_id,
                'course_code' => $course_code,
                'course_name' => $course_name,
                'credit_hours' => (int)$credit_hours,
                'semester_number' => (int)$semester_number
            ]);

            header('Location: ' . BASE_URL . '/courses/index.php?created=1');
            exit;

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'This course code already exists. Please use another code.';
            } else {
                error_log('Course creation failed: ' . $e->getMessage());
                $errors[] = 'Unable to register the course. Please try again.';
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
    <title>Add New Course | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/students.css">

    <style>
        .course-form-card {
            max-width: 850px;
            margin: 30px auto;
            padding: 30px;
            background: #fff;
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
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 7px;
            font-size: 15px;
            box-sizing: border-box;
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
            padding: 12px 22px;
            border-radius: 7px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-secondary {
            padding: 12px 22px;
            border-radius: 7px;
            background: #e5e7eb;
            color: #1f2937;
            text-decoration: none;
        }

        .error-box {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px 16px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        @media (max-width: 650px) {
            .form-grid {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .course-form-card {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<div class="page-container">

    <div class="page-header">
        <h1>Add New Course</h1>
        <p>Register an academic course under an existing programme.</p>
    </div>

    <div class="course-form-card">

        <?php if ($errors): ?>
            <div class="error-box">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <input type="hidden" name="csrf_token"
                   value="<?= e(csrf_token()) ?>">

            <div class="form-grid">

                <div class="form-group">
                    <label for="course_code">Course Code</label>
                    <input
                        type="text"
                        id="course_code"
                        name="course_code"
                        placeholder="e.g. CS301"
                        value="<?= e($course_code) ?>"
                        maxlength="20"
                        required>
                </div>

                <div class="form-group">
                    <label for="course_name">Course Name</label>
                    <input
                        type="text"
                        id="course_name"
                        name="course_name"
                        placeholder="e.g. Database Management Systems"
                        value="<?= e($course_name) ?>"
                        required>
                </div>

                <div class="form-group">
                    <label for="programme_id">Academic Programme</label>
                    <select id="programme_id" name="programme_id" required>
                        <option value="">Select Programme</option>

                        <?php foreach ($programmes as $programme): ?>
                            <option
                                value="<?= e($programme['programme_id']) ?>"
                                <?= (string)$programme_id === (string)$programme['programme_id'] ? 'selected' : '' ?>>
                                <?= e($programme['programme_name']) ?>
                                (<?= e($programme['programme_code']) ?>)
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label for="credit_hours">Credit Hours</label>
                    <input
                        type="number"
                        id="credit_hours"
                        name="credit_hours"
                        min="1"
                        max="10"
                        placeholder="e.g. 3"
                        value="<?= e($credit_hours) ?>"
                        required>
                </div>

                <div class="form-group">
                    <label for="semester_number">Semester Number</label>
                    <select id="semester_number" name="semester_number" required>
                        <option value="">Select Semester</option>

                        <?php for ($i = 1; $i <= 12; $i++): ?>
                            <option value="<?= $i ?>"
                                <?= (string)$semester_number === (string)$i ? 'selected' : '' ?>>
                                Semester <?= $i ?>
                            </option>
                        <?php endfor; ?>

                    </select>
                </div>

            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">
                    Save Course
                </button>

                <a href="<?= BASE_URL ?>/courses/index.php"
                   class="btn-secondary">
                    Cancel
                </a>
            </div>

        </form>

    </div>

</div>

</body>
</html>
