<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role(['admin']);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        l.lecturer_id,
        l.staff_number,
        l.first_name,
        l.last_name,
        l.phone,
        d.department_name,
        u.username,
        u.email,
        u.status
    FROM lecturers l
    INNER JOIN users u ON l.user_id = u.user_id
    INNER JOIN departments d ON l.department_id = d.department_id
";

$params = [];

if ($search !== '') {
    $sql .= "
        WHERE l.staff_number LIKE :staff_number
        OR l.first_name LIKE :first_name
        OR l.last_name LIKE :last_name
        OR d.department_name LIKE :department_name
        OR u.email LIKE :email
    ";

    $keyword = '%' . $search . '%';

    $params = [
        'staff_number' => $keyword,
        'first_name' => $keyword,
        'last_name' => $keyword,
        'department_name' => $keyword,
        'email' => $keyword
    ];
}

$sql .= " ORDER BY l.lecturer_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$lecturers = $stmt->fetchAll();

$totalLecturers = count($lecturers);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lecturer Management | <?= e(APP_NAME) ?></title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/students.css">

    <style>
        .lecturer-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
        }

        .lecturer-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
        }

        .lecturer-header h1 {
            margin: 0 0 8px;
            color: #18304f;
            font-size: 36px;
        }

        .lecturer-header p {
            margin: 0;
            color: #7b8493;
        }

        .add-lecturer-btn {
            display: inline-block;
            background: #18304f;
            color: #fff;
            padding: 15px 22px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            white-space: nowrap;
        }

        .lecturer-card {
            background: #fff;
            padding: 25px;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
        }

        .search-form {
            display: flex;
            gap: 12px;
            margin-bottom: 25px;
        }

        .search-form input {
            flex: 1;
            min-width: 0;
            padding: 14px 16px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 15px;
        }

        .search-form button {
            padding: 12px 24px;
            background: #28527a;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }

        .lecturer-count {
            color: #7b8493;
            margin-bottom: 20px;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .lecturer-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        .lecturer-table th {
            background: #f3f5f8;
            color: #344054;
            text-align: left;
            padding: 17px;
        }

        .lecturer-table td {
            padding: 17px;
            border-bottom: 1px solid #e5e7eb;
            color: #596579;
        }

        .lecturer-table td strong {
            color: #344054;
        }

        .status-active {
            color: #15803d;
            font-weight: 600;
        }

        .status-inactive {
            color: #dc2626;
            font-weight: 600;
        }

        .empty-state {
            text-align: center;
            padding: 30px;
            color: #7b8493;
        }

        @media (max-width: 700px) {
            .lecturer-container {
                padding: 18px;
            }

            .lecturer-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .lecturer-header h1 {
                font-size: 28px;
            }

            .lecturer-card {
                padding: 16px;
            }
        }
    </style>
</head>

<body>

    <div class="lecturer-container">

        <div class="lecturer-header">
            <div>
                <h1>Lecturer Management</h1>
                <p>View and manage lecturers across academic departments.</p>
            </div>

            <a href="<?= BASE_URL ?>/lecturers/create.php"
                class="add-lecturer-btn">
                + Add New Lecturer
            </a>
        </div>

        <div class="lecturer-card">

            <form method="GET" class="search-form">
                <input
                    type="text"
                    name="search"
                    placeholder="Search staff number, name, department or email..."
                    value="<?= e($search) ?>">

                <button type="submit">Search</button>
            </form>

            <div class="lecturer-count">
                <?= $totalLecturers ?>
                lecturer(s) found.
            </div>

            <div class="table-wrapper">
                <table class="lecturer-table">

                    <thead>
                        <tr>
                            <th>Staff Number</th>
                            <th>Lecturer Name</th>
                            <th>Department</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Username</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($lecturers): ?>

                            <?php foreach ($lecturers as $lecturer): ?>

                                <tr>
                                    <td>
                                        <strong><?= e($lecturer['staff_number']) ?></strong>
                                    </td>

                                    <td>
                                        <?= e($lecturer['first_name'] . ' ' . $lecturer['last_name']) ?>
                                    </td>

                                    <td>
                                        <?= e($lecturer['department_name']) ?>
                                    </td>

                                    <td>
                                        <?= e($lecturer['email']) ?>
                                    </td>

                                    <td>
                                        <?= e($lecturer['phone'] ?? '—') ?>
                                    </td>

                                    <td>
                                        <?= e($lecturer['username']) ?>
                                    </td>

                                    <td>
                                        <span class="<?= $lecturer['status'] === 'active' ? 'status-active' : 'status-inactive' ?>">
                                            <?= e(ucfirst($lecturer['status'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display:flex; gap:12px; align-items:center;">

                                            <a href="<?= BASE_URL ?>/lecturers/view.php?id=<?= (int)$lecturer['lecturer_id'] ?>">
                                                View Profile
                                            </a>

                                            <a href="<?= BASE_URL ?>/lecturers/edit.php?id=<?= (int)$lecturer['lecturer_id'] ?>">
                                                Edit
                                            </a>

                                            <form
                                                method="POST"
                                                action="<?= BASE_URL ?>/lecturers/toggle_status.php"
                                                onsubmit="return confirm('Are you sure you want to <?= $lecturer['status'] === 'active' ? 'deactivate' : 'activate' ?> this lecturer account?');"
                                                style="margin:0;">

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= e(csrf_token()) ?>">

                                                <input
                                                    type="hidden"
                                                    name="lecturer_id"
                                                    value="<?= (int)$lecturer['lecturer_id'] ?>">

                                                <button type="submit">
                                                    <?= $lecturer['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                                                </button>

                                            </form>

                                        </div>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="8" class="empty-state">
                                    No lecturers found.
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