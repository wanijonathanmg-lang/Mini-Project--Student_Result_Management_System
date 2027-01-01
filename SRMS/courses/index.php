
<?php

require_once __DIR__ . '/../includes/bootstrap.php';

// Only administrators can manage courses.
require_role(['admin']);

// Prevent caching of management information.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// Search input.
$search = trim($_GET['search'] ?? '');

// Retrieve courses and their associated programmes.
$sql = "
    SELECT
        c.course_id,
        c.course_code,
        c.course_name,
        c.credit_hours,
        c.semester_number,
        p.programme_name,
        p.programme_code
    FROM courses c
    INNER JOIN programmes p
        ON c.programme_id = p.programme_id
";

$params = [];

if ($search !== '') {
    $sql .= "
        WHERE c.course_code LIKE :search
           OR c.course_name LIKE :search
           OR p.programme_name LIKE :search
           OR p.programme_code LIKE :search
    ";

    $params['search'] = '%' . $search . '%';
}

$sql .= " ORDER BY c.course_code ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$courses = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Course Management | <?php echo e(APP_NAME); ?></title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <link rel="stylesheet" href="../assets/css/students.css">

    <style>

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        .page-header h1 {
            color: #142947;
            margin-bottom: 7px;
        }

        .page-header p {
            color: #7c899b;
        }

        .primary-button {
            display: inline-block;
            background: #142947;
            color: white;
            text-decoration: none;
            padding: 11px 18px;
            border-radius: 7px;
            font-weight: 600;
        }

        .primary-button:hover {
            background: #244b79;
        }

        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .search-form input {
            flex: 1;
            min-width: 200px;
            padding: 11px 13px;
            border: 1px solid #dce2eb;
            border-radius: 7px;
            outline: none;
        }

        .search-form button {
            padding: 10px 18px;
            border: none;
            border-radius: 7px;
            background: #244b79;
            color: white;
            cursor: pointer;
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
        }

        .course-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        .course-table th,
        .course-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #edf0f4;
            font-size: 13px;
        }

        .course-table th {
            background: #f5f7fa;
            color: #344761;
            font-weight: 600;
        }

        .course-table td {
            color: #526176;
        }

        .course-code {
            color: #244b79;
            font-weight: 700;
        }

        .empty-state {
            text-align: center;
            padding: 35px;
            color: #7c899b;
        }

        .result-count {
            margin-bottom: 15px;
            color: #7c899b;
            font-size: 13px;
        }

        @media (max-width: 600px) {

            .page-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .primary-button {
                width: 100%;
                text-align: center;
            }

        }

    </style>

</head>

<body>

    <div class="page-content">

        <!-- PAGE HEADER -->

        <div class="page-header">

            <div>

                <h1>Course Management</h1>

                <p>
                    View and manage academic courses across programmes.
                </p>

            </div>

            <a href="create.php" class="primary-button">
                + Add New Course
            </a>

        </div>


        <!-- SEARCH -->

        <div class="module-card">

            <form method="GET" action="" class="search-form">

                <input
                    type="search"
                    name="search"
                    placeholder="Search course code, name or programme..."
                    value="<?php echo e($search); ?>"
                >

                <button type="submit">
                    Search
                </button>

                <?php if ($search !== ''): ?>

                    <a href="index.php" class="cancel-button">
                        Clear
                    </a>

                <?php endif; ?>

            </form>


            <!-- COURSE COUNT -->

            <p class="result-count">

                <?php echo count($courses); ?>

                course(s) found.

            </p>


            <!-- COURSE TABLE -->

            <div class="table-container">

                <table class="course-table">

                    <thead>

                        <tr>

                            <th>Course Code</th>

                            <th>Course Name</th>

                            <th>Programme</th>

                            <th>Credit Hours</th>

                            <th>Semester</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if (count($courses) > 0): ?>

                            <?php foreach ($courses as $course): ?>

                                <tr>

                                    <td class="course-code">

                                        <?php echo e($course['course_code']); ?>

                                    </td>

                                    <td>

                                        <?php echo e($course['course_name']); ?>

                                    </td>

                                    <td>

                                        <?php echo e($course['programme_name']); ?>

                                    </td>

                                    <td>

                                        <?php echo e($course['credit_hours']); ?>

                                    </td>

                                    <td>

                                        <?php echo e($course['semester_number']); ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="5" class="empty-state">

                                    No courses found.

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
