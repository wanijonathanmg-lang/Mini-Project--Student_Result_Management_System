
<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role(['admin']);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$errors = [];
$success = false;

$lecturerId = '';
$academicYearId = '';
$semesterId = '';
$selectedCourses = [];
$availableCourses = [];

// Fetch active lecturers
$stmt = $pdo->query(
    "SELECT
        l.lecturer_id,
        l.staff_number,
        l.first_name,
        l.last_name
     FROM lecturers l
     INNER JOIN users u ON l.user_id = u.user_id
     WHERE u.status = 'active'
     ORDER BY l.first_name, l.last_name"
);

$lecturers = $stmt->fetchAll();

// Fetch academic years
$stmt = $pdo->query(
    "SELECT academic_year_id, year_name
     FROM academic_years
     ORDER BY start_date DESC"
);

$academicYears = $stmt->fetchAll();

// Fetch semesters
$stmt = $pdo->query(
    "SELECT semester_id, academic_year_id, semester_name
     FROM semesters
     ORDER BY start_date"
);

$semesters = $stmt->fetchAll();


// Handle Load Courses request
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['load'])) {

    $lecturerId = $_GET['lecturer_id'] ?? '';
    $academicYearId = $_GET['year'] ?? '';
    $semesterId = $_GET['semester'] ?? '';
}


// Handle assignment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token()) {
        $errors[] = 'Invalid request. Please refresh and try again.';
    }

    $lecturerId = $_POST['lecturer_id'] ?? '';
    $academicYearId = $_POST['academic_year_id'] ?? '';
    $semesterId = $_POST['semester_id'] ?? '';

    $selectedCourses = $_POST['courses'] ?? [];

    // Validate lecturer
    $validLecturerIds = array_map(
        'intval',
        array_column($lecturers, 'lecturer_id')
    );

    if (
        !filter_var($lecturerId, FILTER_VALIDATE_INT) ||
        !in_array((int)$lecturerId, $validLecturerIds, true)
    ) {
        $errors[] = 'Please select a valid active lecturer.';
    }

    // Validate academic year
    $validYearIds = array_map(
        'intval',
        array_column($academicYears, 'academic_year_id')
    );

    if (
        !filter_var($academicYearId, FILTER_VALIDATE_INT) ||
        !in_array((int)$academicYearId, $validYearIds, true)
    ) {
        $errors[] = 'Please select a valid academic year.';
    }

    // Validate semester belongs to selected academic year
    $validSemesterIds = [];

    foreach ($semesters as $semester) {
        if ((int)$semester['academic_year_id'] === (int)$academicYearId) {
            $validSemesterIds[] = (int)$semester['semester_id'];
        }
    }

    if (
        !filter_var($semesterId, FILTER_VALIDATE_INT) ||
        !in_array((int)$semesterId, $validSemesterIds, true)
    ) {
        $errors[] = 'Please select a valid semester for the selected academic year.';
    }

    // Validate selected courses
    if (!is_array($selectedCourses)) {
        $errors[] = 'Invalid course selection.';
        $selectedCourses = [];
    }

    $selectedCourses = array_values(array_unique($selectedCourses));

    if (count($selectedCourses) === 0) {
        $errors[] = 'Please select at least one course.';
    }

    if (count($selectedCourses) > 4) {
        $errors[] = 'You cannot select more than four courses in one semester.';
    }

    foreach ($selectedCourses as $courseId) {
        if (
            !is_string($courseId) ||
            !ctype_digit($courseId) ||
            (int)$courseId < 1
        ) {
            $errors[] = 'One or more selected course IDs are invalid.';
            break;
        }
    }


    if (!$errors) {

        try {

            $pdo->beginTransaction();

            // Confirm lecturer is still active
            $stmt = $pdo->prepare(
                "SELECT l.lecturer_id
                 FROM lecturers l
                 INNER JOIN users u ON l.user_id = u.user_id
                 WHERE l.lecturer_id = :lecturer_id
                   AND u.status = 'active'
                 FOR UPDATE"
            );

            $stmt->execute([
                'lecturer_id' => (int)$lecturerId
            ]);

            if (!$stmt->fetch()) {
                throw new DomainException(
                    'The selected lecturer is no longer active.'
                );
            }


            // Get semester number
            $stmt = $pdo->prepare(
                "SELECT
                    CAST(SUBSTRING(semester_name, 10) AS UNSIGNED)
                    AS semester_number
                 FROM semesters
                 WHERE semester_id = :semester_id
                   AND academic_year_id = :academic_year_id"
            );

            $stmt->execute([
                'semester_id' => (int)$semesterId,
                'academic_year_id' => (int)$academicYearId
            ]);

            $semesterData = $stmt->fetch();

            if (!$semesterData) {
                throw new DomainException(
                    'The selected semester is invalid.'
                );
            }

            $semesterNumber = (int)$semesterData['semester_number'];

            if ($semesterNumber < 1 || $semesterNumber > 6) {
                throw new DomainException(
                    'The selected semester is invalid.'
                );
            }


            // Build named placeholders for selected course IDs
            $coursePlaceholders = [];
            $courseParams = [];

            foreach ($selectedCourses as $index => $courseId) {

                $placeholder = ':course_' . $index;

                $coursePlaceholders[] = $placeholder;
                $courseParams[$placeholder] = (int)$courseId;
            }

            $inClause = implode(', ', $coursePlaceholders);


            // Verify selected courses belong to this semester
            $sql = "
                SELECT course_id
                FROM courses
                WHERE semester_number = :semester_number
                  AND course_id IN ($inClause)
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->bindValue(
                ':semester_number',
                $semesterNumber,
                PDO::PARAM_INT
            );

            foreach ($courseParams as $placeholder => $courseId) {

                $stmt->bindValue(
                    $placeholder,
                    $courseId,
                    PDO::PARAM_INT
                );
            }

            $stmt->execute();

            $validCourses = array_map(
                'intval',
                $stmt->fetchAll(PDO::FETCH_COLUMN)
            );

            if (count($validCourses) !== count($selectedCourses)) {
                throw new DomainException(
                    'One or more courses do not belong to the selected semester.'
                );
            }


            // Insert lecturer-course assignments
            $insert = $pdo->prepare(
                "INSERT INTO lecturer_courses
                    (lecturer_id, course_id, semester_id)
                 VALUES
                    (:lecturer_id, :course_id, :semester_id)"
            );

            $assignedCount = 0;
            $skippedCount = 0;

            foreach ($validCourses as $courseId) {

                try {

                    $insert->execute([
                        'lecturer_id' => (int)$lecturerId,
                        'course_id' => $courseId,
                        'semester_id' => (int)$semesterId
                    ]);

                    $assignedCount++;

                } catch (PDOException $e) {

                    // Skip only duplicate-key errors
                    if (
                        $e->getCode() === '23000' &&
                        isset($e->errorInfo[1]) &&
                        (int)$e->errorInfo[1] === 1062
                    ) {
                        $skippedCount++;
                    } else {
                        throw $e;
                    }
                }
            }


            if ($assignedCount === 0) {
                throw new DomainException(
                    'All selected courses are already assigned to this lecturer for this semester.'
                );
            }

            $pdo->commit();

            $success = true;
            $selectedCourses = [];

        } catch (DomainException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = $e->getMessage();

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                'Course assignment failed: ' . $e->getMessage()
            );

            // Generic message after removing temporary debugging
            $errors[] = 'Unable to assign courses. Please try again.';
        }
    }
}


// Load courses for the selected semester
$displaySemesterId = $semesterId;

if (
    $displaySemesterId !== '' &&
    filter_var($displaySemesterId, FILTER_VALIDATE_INT)
) {

    $stmt = $pdo->prepare(
        "SELECT
            course_id,
            course_code,
            course_name,
            credit_hours,
            semester_number
         FROM courses
         WHERE semester_number = (
             SELECT CAST(SUBSTRING(semester_name, 10) AS UNSIGNED)
             FROM semesters
             WHERE semester_id = :semester_id
         )
         ORDER BY course_code"
    );

    $stmt->execute([
        'semester_id' => (int)$displaySemesterId
    ]);

    $availableCourses = $stmt->fetchAll();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Assign Courses | <?= e(APP_NAME) ?></title>

    <link rel="stylesheet"
          href="<?= BASE_URL ?>/assets/css/dashboard.css">

    <link rel="stylesheet"
          href="<?= BASE_URL ?>/assets/css/students.css">

    <style>

        .assignment-container {
            max-width: 1050px;
            margin: 30px auto;
            padding: 20px;
        }

        .assignment-card {
            background: #fff;
            padding: 30px;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
        }

        .assignment-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 9px;
        }

        .form-group select {
            width: 100%;
            padding: 13px;
            border: 1px solid #d1d5db;
            border-radius: 7px;
            background: #fff;
            font-size: 15px;
        }

        .course-heading {
            margin: 28px 0 15px;
            color: #18304f;
        }

        .course-option {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 16px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            margin-bottom: 12px;
            cursor: pointer;
        }

        .course-option input {
            margin-top: 4px;
            width: 17px;
            height: 17px;
        }

        .course-option strong {
            display: block;
            color: #18304f;
            margin-bottom: 5px;
        }

        .course-option small {
            color: #7b8493;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 25px;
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
            color: #065f46;
            padding: 15px 18px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .empty-state {
            padding: 22px;
            background: #f8fafc;
            border-radius: 8px;
            color: #64748b;
        }

        @media (max-width: 650px) {

            .assignment-grid {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .assignment-card {
                padding: 20px;
            }
        }

    </style>

</head>

<body>

<div class="assignment-container">

    <div class="page-header">

        <h1>Assign Courses to Lecturer</h1>

        <p>
            Allocate academic courses to lecturers for a selected semester.
        </p>

    </div>


    <?php if ($success): ?>

        <div class="success-box">
            Courses assigned successfully.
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


    <div class="assignment-card">

        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >

            <div class="assignment-grid">

                <div class="form-group">

                    <label for="lecturer_id">
                        Select Lecturer
                    </label>

                    <select
                        id="lecturer_id"
                        name="lecturer_id"
                        required
                    >

                        <option value="">
                            Choose Lecturer
                        </option>

                        <?php foreach ($lecturers as $lecturer): ?>

                            <option
                                value="<?= e($lecturer['lecturer_id']) ?>"
                                <?= (string)$lecturerId ===
                                    (string)$lecturer['lecturer_id']
                                    ? 'selected' : '' ?>
                            >

                                <?= e(
                                    $lecturer['first_name'] . ' ' .
                                    $lecturer['last_name']
                                ) ?>

                                (<?= e($lecturer['staff_number']) ?>)

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="form-group">

                    <label for="academic_year_id">
                        Academic Year
                    </label>

                    <select
                        id="academic_year_id"
                        name="academic_year_id"
                        required
                    >

                        <option value="">
                            Choose Academic Year
                        </option>

                        <?php foreach ($academicYears as $year): ?>

                            <option
                                value="<?= e($year['academic_year_id']) ?>"
                                <?= (string)$academicYearId ===
                                    (string)$year['academic_year_id']
                                    ? 'selected' : '' ?>
                            >

                                <?= e($year['year_name']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            </div>


            <div class="form-group">

                <label for="semester_id">
                    Select Semester
                </label>

                <select
                    id="semester_id"
                    name="semester_id"
                    required
                >

                    <option value="">
                        Choose Semester
                    </option>

                    <?php foreach ($semesters as $semester): ?>

                        <option
                            value="<?= e($semester['semester_id']) ?>"
                            data-year="<?= e($semester['academic_year_id']) ?>"
                            <?= (string)$semesterId ===
                                (string)$semester['semester_id']
                                ? 'selected' : '' ?>
                        >

                            <?= e($semester['semester_name']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <h2 class="course-heading">
                Available Courses
            </h2>


            <?php if ($availableCourses): ?>

                <p>
                    Select the courses you want to assign to this lecturer.
                </p>


                <?php foreach ($availableCourses as $course): ?>

                    <label class="course-option">

                        <input
                            type="checkbox"
                            name="courses[]"
                            value="<?= e($course['course_id']) ?>"
                            <?= in_array(
                                (string)$course['course_id'],
                                array_map('strval', $selectedCourses),
                                true
                            ) ? 'checked' : '' ?>
                        >

                        <span>

                            <strong>

                                <?= e($course['course_code']) ?>
                                — <?= e($course['course_name']) ?>

                            </strong>

                            <small>
                                Credit Hours:
                                <?= e($course['credit_hours']) ?>
                            </small>

                        </span>

                    </label>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty-state">

                    Select an academic year and semester, then click
                    Load Courses to display the available courses.

                </div>

            <?php endif; ?>


            <div class="form-actions">

                <button type="submit" class="btn-primary">
                    Assign Selected Courses
                </button>

                <a
                    href="<?= BASE_URL ?>/lecturers/index.php"
                    class="btn-secondary"
                >
                    Cancel
                </a>

            </div>

        </form>


        <!-- Separate form for loading courses -->

        <form method="GET" action="" style="margin-top:15px;">

            <input
                type="hidden"
                name="load"
                value="1"
            >

            <input
                type="hidden"
                name="lecturer_id"
                id="load_lecturer"
            >

            <input
                type="hidden"
                name="year"
                id="load_year"
            >

            <input
                type="hidden"
                name="semester"
                id="load_semester"
            >

            <button type="submit" class="btn-primary">
                Load Courses
            </button>

        </form>

    </div>

</div>


<script>

const lecturerSelect = document.getElementById('lecturer_id');
const yearSelect = document.getElementById('academic_year_id');
const semesterSelect = document.getElementById('semester_id');


function filterSemesters() {

    const selectedYear = yearSelect.value;

    Array.from(semesterSelect.options).forEach(option => {

        if (!option.value) return;

        const matches = option.dataset.year === selectedYear;

        option.hidden = !matches;

        if (!matches && option.selected) {
            semesterSelect.value = '';
        }

    });

}


yearSelect.addEventListener('change', filterSemesters);

filterSemesters();


const loadForm = document.querySelector('form[method="GET"]');

loadForm.addEventListener('submit', function () {

    document.getElementById('load_lecturer').value =
        lecturerSelect.value;

    document.getElementById('load_year').value =
        yearSelect.value;

    document.getElementById('load_semester').value =
        semesterSelect.value;

});

</script>

</body>
</html>
