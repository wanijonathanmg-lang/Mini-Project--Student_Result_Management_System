<?php

require_once __DIR__ . '/../includes/bootstrap.php';

// Only administrators can manage students.
require_role(['admin']);

// Get filter values from the URL.
$search = trim($_GET['search'] ?? '');

$programmeFilter = filter_var(
    $_GET['programme_id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$programmeFilter || $programmeFilter < 1) {
    $programmeFilter = 0;
}

$statusFilter = $_GET['status'] ?? '';

if (!in_array($statusFilter, ['active', 'inactive', ''], true)) {
    $statusFilter = '';
}

// Build SQL conditions safely.
$conditions = [];
$params = [];

if ($search !== '') {
    $like = '%' . $search . '%';

    $conditions[] = "(
        s.first_name LIKE :search_first
        OR s.last_name LIKE :search_last
        OR CONCAT(s.first_name, ' ', s.last_name) LIKE :search_full
        OR s.admission_number LIKE :search_admission
        OR u.username LIKE :search_username
        OR u.email LIKE :search_email
    )";

    $params['search_first'] = $like;
    $params['search_last'] = $like;
    $params['search_full'] = $like;
    $params['search_admission'] = $like;
    $params['search_username'] = $like;
    $params['search_email'] = $like;
}

if ($programmeFilter > 0) {
    $conditions[] = "s.programme_id = :programme_id";
    $params['programme_id'] = $programmeFilter;
}

if ($statusFilter !== '') {
    $conditions[] = "u.status = :status";
    $params['status'] = $statusFilter;
}

// Fetch programme options for the filter.
$programmeStmt = $pdo->query(
    "SELECT programme_id, programme_name
     FROM programmes
     ORDER BY programme_name ASC"
);

$programmes = $programmeStmt->fetchAll();

// Build the student query.
$sql = "
    SELECT
        s.student_id,
        s.admission_number,
        s.first_name,
        s.last_name,
        s.gender,
        s.phone,
        s.admission_date,
        p.programme_name,
        u.username,
        u.email,
        u.status
    FROM students s
    INNER JOIN users u ON s.user_id = u.user_id
    INNER JOIN programmes p ON s.programme_id = p.programme_id
";

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY s.student_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$students = $stmt->fetchAll();

$totalStudents = count($students);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Management | SRMS</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/students.css">
</head>

<body>

    <div class="page-content">

        <div class="welcome-section">
            <h1>Student Management</h1>
            <p>View, search and manage registered student records.</p>
        </div>

        <div class="module-card">

            <div class="student-list-header">

                <div>
                    <h2>Registered Students</h2>

                    <p>
                        Matching Students:
                        <strong><?php echo $totalStudents; ?></strong>
                    </p>
                </div>

                <a href="create.php" class="primary-button">
                    + Register New Student
                </a>

            </div>

            <!-- Search and filter form -->
            <form method="GET" action="index.php" class="student-filter-form">

                <div class="filter-grid">

                    <div class="filter-field">
                        <label for="search">Search Students</label>

                        <input
                            type="search"
                            id="search"
                            name="search"
                            placeholder="Name, admission number, username or email"
                            value="<?php echo e($search); ?>">
                    </div>

                    <div class="filter-field">
                        <label for="programme_id">Programme</label>

                        <select id="programme_id" name="programme_id">

                            <option value="">All Programmes</option>

                            <?php foreach ($programmes as $programme): ?>

                                <option
                                    value="<?php echo (int) $programme['programme_id']; ?>"
                                    <?php echo $programmeFilter == $programme['programme_id'] ? 'selected' : ''; ?>>
                                    <?php echo e($programme['programme_name']); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="filter-field">
                        <label for="status">Account Status</label>

                        <select id="status" name="status">

                            <option value="">All Statuses</option>

                            <option
                                value="active"
                                <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>
                                Active
                            </option>

                            <option
                                value="inactive"
                                <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>>
                                Inactive
                            </option>

                        </select>
                    </div>

                </div>

                <div class="filter-actions">

                    <button type="submit" class="primary-button">
                        Search / Filter
                    </button>

                    <a href="index.php" class="reset-button">
                        Clear Filters
                    </a>

                </div>

            </form>

            <!-- Students table -->
            <div class="table-container">

                <table class="student-table">

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Admission Number</th>
                            <th>Student Name</th>
                            <th>Programme</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($students)): ?>

                            <tr>
                                <td colspan="8">
                                    <?php if ($search !== '' || $programmeFilter > 0 || $statusFilter !== ''): ?>
                                        No students match your search or filters.
                                    <?php else: ?>
                                        No students registered yet.
                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($students as $index => $student): ?>

                                <tr>

                                    <td><?php echo $index + 1; ?></td>

                                    <td>
                                        <?php echo e($student['admission_number']); ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo e(
                                            $student['first_name'] . ' ' .
                                                $student['last_name']
                                        );
                                        ?>
                                    </td>

                                    <td>
                                        <?php echo e($student['programme_name']); ?>
                                    </td>

                                    <td>
                                        <?php echo e($student['username']); ?>
                                    </td>

                                    <td>
                                        <?php echo e($student['email']); ?>
                                    </td>

                                    <td>
                                        <span class="status-badge">
                                            <?php echo e(ucfirst($student['status'])); ?>
                                        </span>
                                    </td>


                                    <td class="student-actions">

                                        <a href="view.php?id=<?php echo (int) $student['student_id']; ?>">
                                            View
                                        </a>

                                        |

                                        <a href="edit.php?id=<?php echo (int) $student['student_id']; ?>">
                                            Edit
                                        </a>

                                        |

                                        <form
                                            method="POST"
                                            action="toggle_status.php"
                                            class="status-action-form"
                                            onsubmit="return confirm('Are you sure you want to change this student account status?');">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php echo e(csrf_token()); ?>">

                                            <input
                                                type="hidden"
                                                name="student_id"
                                                value="<?php echo (int) $student['student_id']; ?>">

                                            <?php if ($student['status'] === 'active'): ?>

                                                <button type="submit" class="deactivate-button">
                                                    Deactivate
                                                </button>

                                            <?php else: ?>

                                                <button type="submit" class="activate-button">
                                                    Activate
                                                </button>

                                            <?php endif; ?>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</body>

</html>