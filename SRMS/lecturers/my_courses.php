
<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role(['lecturer']);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$errors = [];
$courses = [];

try {
    // Identify the lecturer using the logged-in account
    $stmt = $pdo->prepare(
        "SELECT lecturer_id, first_name, last_name, staff_number
         FROM lecturers
         WHERE user_id = :user_id
         LIMIT 1"
    );

    $stmt->execute([
        'user_id' => $_SESSION['user_id']
    ]);

    $lecturer = $stmt->fetch();

    if (!$lecturer) {
        http_response_code(403);
        exit('Lecturer profile not found.');
    }

    // Retrieve only courses assigned to this lecturer
    $stmt = $pdo->prepare(
        "SELECT
            c.course_id,
            c.course_code,
            c.course_name,
            c.credit_hours,
            s.semester_name,
            ay.year_name
         FROM lecturer_courses lc
         INNER JOIN courses c
            ON lc.course_id = c.course_id
         INNER JOIN semesters s
            ON lc.semester_id = s.semester_id
         INNER JOIN academic_years ay
            ON s.academic_year_id = ay.academic_year_id
         WHERE lc.lecturer_id = :lecturer_id
         ORDER BY s.start_date, c.course_code"
    );

    $stmt->execute([
        'lecturer_id' => $lecturer['lecturer_id']
    ]);

    $courses = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log('My Courses error: ' . $e->getMessage());
    $errors[] = 'Unable to load your assigned courses. Please try again.';
}

$totalCourses = count($courses);
$totalCredits = array_sum(
    array_column($courses, 'credit_hours')
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Courses | <?= e(APP_NAME) ?></title>

    <link rel="stylesheet"
          href="<?= BASE_URL ?>/assets/css/dashboard.css">

    <link rel="stylesheet"
          href="<?= BASE_URL ?>/assets/css/students.css">

    <style>
        .courses-container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 20px;
        }

        .courses-header {
            margin-bottom: 25px;
        }

        .courses-header h1 {
            color: #18304f;
            margin-bottom: 8px;
        }

        .courses-header p {
            color: #7b8493;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .summary-card,
        .courses-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 24px;
        }

        .summary-card h3 {
            color: #7b8493;
            font-size: 15px;
            margin-bottom: 10px;
        }

        .summary-card strong {
            color: #18304f;
            font-size: 28px;
        }

        .courses-table-wrapper {
            overflow-x: auto;
        }

        .courses-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        .courses-table th,
        .courses-table td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        .courses-table th {
            background: #f3f5f8;
            color: #18304f;
        }

        .course-code {
            font-weight: 700;
            color: #18304f;
        }

        .semester-label {
            display: inline-block;
            background: #eef3f9;
            color: #234d72;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 13px;
        }

        .empty-state {
            background: #f8fafc;
            padding: 30px;
            text-align: center;
            border-radius: 8px;
            color: #64748b;
        }

        .error-box {
            background: #fee2e2;
            color: #991b1b;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        @media (max-width: 650px) {
            .summary-grid {
                grid-template-columns: 1fr;
            }

            .courses-container {
                padding: 12px;
            }
        }
    </style>
</head>

<body>

<div class="courses-container">

    <div class="courses-header">
        <h1>My Courses</h1>

        <p>
            Welcome, <?= e($lecturer['first_name'] . ' ' . $lecturer['last_name']) ?>.
            Here are the academic courses assigned to you.
        </p>
    </div>

    <?php if ($errors): ?>
        <div class="error-box">
            <?= e($errors[0]) ?>
        </div>
    <?php else: ?>

        <div class="summary-grid">

            <div class="summary-card">
                <h3>Assigned Courses</h3>
                <strong><?= $totalCourses ?></strong>
            </div>

            <div class="summary-card">
                <h3>Total Credit Hours</h3>
                <strong><?= e($totalCredits) ?></strong>
            </div>

        </div>

        <div class="courses-card">

            <h2>Assigned Academic Courses</h2>

            <p>
                Staff Number: <?= e($lecturer['staff_number']) ?>
            </p>

            <?php if ($courses): ?>

                <div class="courses-table-wrapper">

                    <table class="courses-table">

                        <thead>
                            <tr>
                                <th>Course Code</th>
                                <th>Course Name</th>
                                <th>Credit Hours</th>
                                <th>Academic Year</th>
                                <th>Semester</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($courses as $course): ?>

                                <tr>
                                    <td class="course-code">
                                        <?= e($course['course_code']) ?>
                                    </td>

                                    <td>
                                        <?= e($course['course_name']) ?>
                                    </td>

                                    <td>
                                        <?= e($course['credit_hours']) ?>
                                    </td>

                                    <td>
                                        <?= e($course['year_name']) ?>
                                    </td>

                                    <td>
                                        <span class="semester-label">
                                            <?= e($course['semester_name']) ?>
                                        </span>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="empty-state">
                    No courses have been assigned to your account yet.
                    Please contact the administrator.
                </div>

            <?php endif; ?>

        </div>

    <?php endif; ?>

</div>

</body>
</html>
