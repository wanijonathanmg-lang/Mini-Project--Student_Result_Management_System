
<?php

require_once __DIR__ . '/includes/bootstrap.php';

// Require authentication.
require_login();

$username = $_SESSION['username'] ?? 'User';
$role = $_SESSION['role'] ?? '';

$roleNames = [
    'admin' => 'Administrator',
    'lecturer' => 'Lecturer',
    'student' => 'Student'
];

if (!isset($roleNames[$role])) {
    http_response_code(403);
    exit('Access denied. Invalid user role.');
}

$roleName = $roleNames[$role];

// Role-specific dashboard modules.
$modules = [
    'admin' => [
        ['id' => 'students', 'icon' => '👨‍🎓', 'name' => 'Student Management', 'description' => 'Register students and manage student information.'],
        ['id' => 'lecturers', 'icon' => '👨‍🏫', 'name' => 'Lecturer Management', 'description' => 'Manage lecturer accounts and academic assignments.'],
        ['id' => 'departments', 'icon' => '🏛️', 'name' => 'Departments & Programmes', 'description' => 'Organize departments and academic programmes.'],
        ['id' => 'courses', 'icon' => '📚', 'name' => 'Course Management', 'description' => 'Create and manage academic courses.'],
        ['id' => 'semesters', 'icon' => '📅', 'name' => 'Academic Years & Semesters', 'description' => 'Manage academic calendars and semesters.'],
        ['id' => 'assessments', 'icon' => '📝', 'name' => 'Assessments', 'description' => 'Configure assignments, tests and examinations.'],
        ['id' => 'results', 'icon' => '📊', 'name' => 'Results Management', 'description' => 'Manage student marks, grades and results.'],
        ['id' => 'analytics', 'icon' => '📈', 'name' => 'Academic Analytics', 'description' => 'Analyze student and course performance.'],
        ['id' => 'users', 'icon' => '⚙️', 'name' => 'User Management', 'description' => 'Manage system accounts and access roles.']
    ],

    'lecturer' => [
        ['id' => 'courses', 'icon' => '📚', 'name' => 'My Courses', 'description' => 'View your assigned courses.'],
        ['id' => 'assessments', 'icon' => '📝', 'name' => 'Assessments', 'description' => 'Manage assessments for assigned courses.'],
        ['id' => 'results', 'icon' => '📊', 'name' => 'Enter Results', 'description' => 'Record and manage student marks.'],
        ['id' => 'analytics', 'icon' => '📈', 'name' => 'Course Analytics', 'description' => 'Analyze performance in your assigned courses.']
    ],

    'student' => [
        ['id' => 'courses', 'icon' => '📚', 'name' => 'My Courses', 'description' => 'View your registered courses.'],
        ['id' => 'results', 'icon' => '📊', 'name' => 'My Results', 'description' => 'View your academic results.'],
        ['id' => 'grades', 'icon' => '🏅', 'name' => 'My Grades', 'description' => 'View grades and grade points.'],
        ['id' => 'analytics', 'icon' => '📈', 'name' => 'My Performance', 'description' => 'Track your academic progress.']
    ]
];

$activeModules = $modules[$role];

// Display initials in the profile avatar.
$initials = strtoupper(substr($username, 0, 1));

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard | <?php echo e(APP_NAME); ?></title>

    <link rel="stylesheet"
          href="assets/css/dashboard.css">
</head>

<body>

<div class="app-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="brand">
            <h2>SRMS<span>.</span></h2>
            <p>University Academic Portal</p>
        </div>

        <p class="nav-heading">Main Menu</p>

        <ul class="sidebar-nav">

            <li>
                <a href="#overview" class="active">
                    <span class="nav-icon">▦</span>
                    Dashboard
                </a>
            </li>

        </ul>

        <p class="nav-heading">Academic Modules</p>

        <ul class="sidebar-nav">

            <?php foreach ($activeModules as $module): ?>

                <li>
                    <a href="#<?php echo e($module['id']); ?>">
                        <span class="nav-icon">
                            <?php echo e($module['icon']); ?>
                        </span>

                        <?php echo e($module['name']); ?>
                    </a>
                </li>

            <?php endforeach; ?>

        </ul>

        <p class="nav-heading">Account</p>

        <ul class="sidebar-nav">
            <li>
                <a href="#account">
                    <span class="nav-icon">👤</span>
                    My Account
                </a>
            </li>
        </ul>

        <div class="sidebar-footer">

            <p>Student Result Management System</p>

            <form action="logout.php"
                  method="POST"
                  class="logout-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo e(csrf_token()); ?>"
                >

                <button type="submit" class="logout-button">
                    ↪ Logout
                </button>

            </form>

        </div>

    </aside>


    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- TOP HEADER -->
        <header class="topbar">

            <h2>Dashboard Overview</h2>

            <div class="user-profile">

                <div class="user-avatar">
                    <?php echo e($initials); ?>
                </div>

                <div class="user-info">

                    <strong><?php echo e($username); ?></strong>

                    <small><?php echo e($roleName); ?></small>

                </div>

            </div>

        </header>


        <!-- DASHBOARD CONTENT -->
        <section class="page-content" id="overview">

            <div class="welcome-section">

                <h1>Welcome back, <?php echo e($username); ?>!</h1>

                <p>
                    Here is your academic management overview.
                    Manage your activities from one place.
                </p>

            </div>


            <!-- STATISTICS -->
            <div class="stats-grid">

                <?php if ($role === 'admin'): ?>

                    <div class="stat-card">
                        <div class="stat-icon">👨‍🎓</div>
                        <h3>--</h3>
                        <p>Total Students</p>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">👨‍🏫</div>
                        <h3>--</h3>
                        <p>Total Lecturers</p>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">📚</div>
                        <h3>--</h3>
                        <p>Total Courses</p>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">📝</div>
                        <h3>--</h3>
                        <p>Recorded Results</p>
                    </div>

                <?php elseif ($role === 'lecturer'): ?>

                    <div class="stat-card">
                        <div class="stat-icon">📚</div>
                        <h3>--</h3>
                        <p>Assigned Courses</p>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">👨‍🎓</div>
                        <h3>--</h3>
                        <p>Registered Students</p>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">📝</div>
                        <h3>--</h3>
                        <p>Assessments</p>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">📊</div>
                        <h3>--</h3>
                        <p>Results Recorded</p>
                    </div>

                <?php else: ?>

                    <div class="stat-card">
                        <div class="stat-icon">📚</div>
                        <h3>--</h3>
                        <p>Registered Courses</p>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">📝</div>
                        <h3>--</h3>
                        <p>Completed Assessments</p>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">🏅</div>
                        <h3>--</h3>
                        <p>Current Grade</p>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">📈</div>
                        <h3>--</h3>
                        <p>Academic Average</p>
                    </div>

                <?php endif; ?>

            </div>


            <!-- MODULES -->
            <div class="section-heading">
                <h2>Academic Management</h2>
            </div>

            <div class="modules-grid">

                <?php foreach ($activeModules as $module): ?>

                    <a
                        href="#<?php echo e($module['id']); ?>"
                        class="module-card"
                        id="<?php echo e($module['id']); ?>"
                    >

                        <div class="module-icon">
                            <?php echo e($module['icon']); ?>
                        </div>

                        <h3>
                            <?php echo e($module['name']); ?>
                        </h3>

                        <p>
                            <?php echo e($module['description']); ?>
                        </p>

                        <span class="module-status">
                            Module setup pending
                        </span>

                    </a>

                <?php endforeach; ?>

            </div>


            <!-- ACCOUNT SECTION -->
            <div class="section-heading" style="margin-top: 35px;"
                 id="account">

                <h2>Account Information</h2>

            </div>

            <div class="module-card">

                <h3><?php echo e($username); ?></h3>

                <p>
                    Account role: <?php echo e($roleName); ?>
                </p>

                <p>
                    You are currently logged into the SRMS portal.
                </p>

            </div>

        </section>


        <footer class="page-footer">

            Student Result Management System &copy;
            <?php echo date('Y'); ?>

            | Academic Management Portal

        </footer>

    </main>

</div>

</body>
</html>
