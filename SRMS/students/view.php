
<?php

require_once __DIR__ . '/../includes/bootstrap.php';

// Only administrators can view student management records.
require_role(['admin']);

// Validate the student ID from the URL.
$studentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$studentId || $studentId < 1) {
    http_response_code(400);
    exit('Invalid student ID.');
}

// Retrieve student and related academic information.
$sql = "
    SELECT
        s.student_id,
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
        p.programme_name,
        p.programme_code,
        d.department_name,
        d.department_code
    FROM students s
    INNER JOIN users u
        ON s.user_id = u.user_id
    INNER JOIN programmes p
        ON s.programme_id = p.programme_id
    INNER JOIN departments d
        ON p.department_id = d.department_id
    WHERE s.student_id = :student_id
    LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute(['student_id' => $studentId]);

$student = $stmt->fetch();

if (!$student) {
    http_response_code(404);
    exit('Student record not found.');
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Profile | <?php echo e(APP_NAME); ?></title>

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

        .header {
            margin-bottom: 25px;
        }

        .header h1 {
            margin-bottom: 8px;
            font-size: 30px;
        }

        .header p {
            color: #7b8798;
        }

        .card {
            background: white;
            border: 1px solid #e5e8ed;
            border-radius: 12px;
            padding: 28px;
            margin-bottom: 22px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
        }

        .card h2 {
            font-size: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e8ebef;
            margin-top: 0;
        }

        .details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
        }

        .detail label {
            display: block;
            color: #8791a1;
            font-size: 13px;
            margin-bottom: 7px;
        }

        .detail strong {
            font-size: 15px;
            overflow-wrap: anywhere;
        }

        .status {
            display: inline-block;
            background: #e6f6ed;
            color: #16834b;
            padding: 6px 13px;
            border-radius: 20px;
            font-size: 13px;
        }

        .actions {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        .btn {
            display: inline-block;
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 7px;
            font-weight: bold;
        }

        .btn-primary {
            background: #14294a;
            color: white;
        }

        .btn-secondary {
            background: #e8edf5;
            color: #14294a;
        }

        @media (max-width: 650px) {
            body {
                padding: 15px;
            }

            .details {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Student Profile</h1>
        <p>View complete student and academic information.</p>
    </div>

    <div class="card">
        <h2>Personal Information</h2>

        <div class="details">

            <div class="detail">
                <label>First Name</label>
                <strong><?php echo e($student['first_name']); ?></strong>
            </div>

            <div class="detail">
                <label>Last Name</label>
                <strong><?php echo e($student['last_name']); ?></strong>
            </div>

            <div class="detail">
                <label>Gender</label>
                <strong><?php echo e($student['gender'] ?? 'Not provided'); ?></strong>
            </div>

            <div class="detail">
                <label>Date of Birth</label>
                <strong><?php echo e($student['date_of_birth'] ?? 'Not provided'); ?></strong>
            </div>

            <div class="detail">
                <label>Phone Number</label>
                <strong><?php echo e($student['phone'] ?? 'Not provided'); ?></strong>
            </div>

            <div class="detail">
                <label>Admission Number</label>
                <strong><?php echo e($student['admission_number']); ?></strong>
            </div>

        </div>
    </div>

    <div class="card">
        <h2>Academic Information</h2>

        <div class="details">

            <div class="detail">
                <label>Programme</label>
                <strong><?php echo e($student['programme_name']); ?></strong>
            </div>

            <div class="detail">
                <label>Programme Code</label>
                <strong><?php echo e($student['programme_code']); ?></strong>
            </div>

            <div class="detail">
                <label>Department</label>
                <strong><?php echo e($student['department_name']); ?></strong>
            </div>

            <div class="detail">
                <label>Department Code</label>
                <strong><?php echo e($student['department_code']); ?></strong>
            </div>

            <div class="detail">
                <label>Admission Date</label>
                <strong><?php echo e($student['admission_date'] ?? 'Not provided'); ?></strong>
            </div>

        </div>
    </div>

    <div class="card">
        <h2>Login Information</h2>

        <div class="details">

            <div class="detail">
                <label>Username</label>
                <strong><?php echo e($student['username']); ?></strong>
            </div>

            <div class="detail">
                <label>Email Address</label>
                <strong><?php echo e($student['email']); ?></strong>
            </div>

            <div class="detail">
                <label>Account Status</label>
                <strong>
                    <span class="status">
                        <?php echo e(ucfirst($student['status'])); ?>
                    </span>
                </strong>
            </div>

        </div>
    </div>

    <div class="actions">
        <a href="index.php" class="btn btn-primary">
            Back to Students
        </a>
    </div>

</div>

</body>
</html>
