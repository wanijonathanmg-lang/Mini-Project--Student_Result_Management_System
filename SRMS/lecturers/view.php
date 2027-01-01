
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

// Fetch lecturer profile and account information
$stmt = $pdo->prepare(
    "SELECT
        l.lecturer_id,
        l.staff_number,
        l.first_name,
        l.last_name,
        l.phone,
        l.department_id,
        d.department_name,
        d.department_code,
        u.user_id,
        u.username,
        u.email,
        u.status,
        u.must_change_password,
        u.created_at
     FROM lecturers l
     INNER JOIN users u ON l.user_id = u.user_id
     INNER JOIN departments d ON l.department_id = d.department_id
     WHERE l.lecturer_id = :lecturer_id
     LIMIT 1"
);

$stmt->execute([
    'lecturer_id' => $lecturerId
]);

$lecturer = $stmt->fetch();

// Return to listing if lecturer does not exist
if (!$lecturer) {
    header('Location: ' . BASE_URL . '/lecturers/index.php?not_found=1');
    exit;
}

// Fetch assigned courses
$stmt = $pdo->prepare(
    "SELECT
        c.course_code,
        c.course_name,
        c.credit_hours,
        c.semester_number,
        s.semester_name,
        ay.year_name
     FROM lecturer_courses lc
     INNER JOIN courses c ON lc.course_id = c.course_id
     INNER JOIN semesters s ON lc.semester_id = s.semester_id
     INNER JOIN academic_years ay ON s.academic_year_id = ay.academic_year_id
     WHERE lc.lecturer_id = :lecturer_id
     ORDER BY s.academic_year_id DESC, s.semester_id DESC, c.course_code ASC"
);

$stmt->execute([
    'lecturer_id' => $lecturerId
]);

$assignedCourses = $stmt->fetchAll();

$totalCourses = count($assignedCourses);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lecturer Profile | <?= e(APP_NAME) ?></title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/students.css">

    <style>
        .profile-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px;
        }

        .profile-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 28px;
        }

        .profile-header h1 {
            color: #18304f;
            font-size: 34px;
            margin: 0 0 8px;
        }

        .profile-header p {
            color: #7b8493;
            margin: 0;
        }

        .back-button {
            display: inline-block;
            background: #e5e7eb;
            color: #1f2937;
            padding: 12px 18px;
            border-radius: 7px;
            text-decoration: none;
            font-weight: 600;
            white-space: nowrap;
        }

        .profile-card {
            background: #fff;
            padding: 28px;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .profile-card h2 {
            color: #18304f;
            font-size: 21px;
            margin: 0 0 22px;
        }

        .profile-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 24px;
        }

        .detail-item {
            padding-bottom: 15px;
            border-bottom: 1px solid #edf0f4;
        }

        .detail-label {
            display: block;
            color: #7b8493;
            font-size: 13px;
            margin-bottom: 7px;
        }

        .detail-value {
            color: #344054;
            font-weight: 600;
            font-size: 15px;
            overflow-wrap: anywhere;
        }

        .status-active {
            color: #15803d;
        }

        .status-inactive {
            color: #dc2626;
        }

        .status-warning {
            color: #b45309;
        }

        .course-count {
            color: #7b8493;
            margin-bottom: 18px;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .course-table {
            width: 100%;
            min-width: 650px;
            border-collapse: collapse;
        }

        .course-table th {
            background: #f3f5f8;
            color: #344054;
            padding: 15px;
            text-align: left;
        }

        .course-table td {
            padding: 15px;
            border-bottom: 1px solid #e5e7eb;
            color: #596579;
        }

        .empty-state {
            padding: 30px;
            text-align: center;
            color: #7b8493;
        }

        @media (max-width: 700px) {
            .profile-container {
                padding: 18px;
            }

            .profile-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .profile-header h1 {
                font-size: 27px;
            }

            .profile-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .profile-card {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<div class="profile-container">

    <div class="profile-header">
        <div>
            <h1>Lecturer Profile</h1>
            <p>View lecturer information and academic assignments.</p>
        </div>

        <a href="<?= BASE_URL ?>/lecturers/index.php"
           class="back-button">
            ← Back to Lecturers
        </a>
    </div>

    <!-- Personal Information -->
    <div class="profile-card">

        <h2>Personal Information</h2>

        <div class="profile-grid">

            <div class="detail-item">
                <span class="detail-label">First Name</span>
                <span class="detail-value">
                    <?= e($lecturer['first_name']) ?>
                </span>
            </div>

            <div class="detail-item">
                <span class="detail-label">Last Name</span>
                <span class="detail-value">
                    <?= e($lecturer['last_name']) ?>
                </span>
            </div>

            <div class="detail-item">
                <span class="detail-label">Staff Number</span>
                <span class="detail-value">
                    <?= e($lecturer['staff_number']) ?>
                </span>
            </div>

            <div class="detail-item">
                <span class="detail-label">Phone Number</span>
                <span class="detail-value">
                    <?= e($lecturer['phone'] ?: 'Not provided') ?>
                </span>
            </div>

            <div class="detail-item">
                <span class="detail-label">Department</span>
                <span class="detail-value">
                    <?= e($lecturer['department_name']) ?>
                    (<?= e($lecturer['department_code']) ?>)
                </span>
            </div>

        </div>

    </div>

    <!-- Account Information -->
    <div class="profile-card">

        <h2>Account Information</h2>

        <div class="profile-grid">

            <div class="detail-item">
                <span class="detail-label">Username</span>
                <span class="detail-value">
                    <?= e($lecturer['username']) ?>
                </span>
            </div>

            <div class="detail-item">
                <span class="detail-label">Email Address</span>
                <span class="detail-value">
                    <?= e($lecturer['email']) ?>
                </span>
            </div>

            <div class="detail-item">
                <span class="detail-label">Account Status</span>
                <span class="detail-value <?= $lecturer['status'] === 'active' ? 'status-active' : 'status-inactive' ?>">
                    <?= e(ucfirst($lecturer['status'])) ?>
                </span>
            </div>

            <div class="detail-item">
                <span class="detail-label">Password Setup</span>
                <span class="detail-value <?= (int)$lecturer['must_change_password'] === 1 ? 'status-warning' : 'status-active' ?>">
                    <?= (int)$lecturer['must_change_password'] === 1
                        ? 'Password change required'
                        : 'Password setup completed' ?>
                </span>
            </div>

            <div class="detail-item">
                <span class="detail-label">Account Created</span>
                <span class="detail-value">
                    <?= e($lecturer['created_at'] ?? 'Not available') ?>
                </span>
            </div>

        </div>

    </div>

    <!-- Assigned Courses -->
    <div class="profile-card">

        <h2>Assigned Courses</h2>

        <div class="course-count">
            <?= $totalCourses ?> assigned course(s) found.
        </div>

        <div class="table-wrapper">

            <table class="course-table">

                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Name</th>
                        <th>Academic Year</th>
                        <th>Semester</th>
                        <th>Credit Hours</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($assignedCourses): ?>

                    <?php foreach ($assignedCourses as $course): ?>

                        <tr>
                            <td><strong><?= e($course['course_code']) ?></strong></td>
                            <td><?= e($course['course_name']) ?></td>
                            <td><?= e($course['year_name']) ?></td>
                            <td><?= e($course['semester_name']) ?></td>
                            <td><?= e($course['credit_hours']) ?></td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty-state">
                            No courses have been assigned to this lecturer yet.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
