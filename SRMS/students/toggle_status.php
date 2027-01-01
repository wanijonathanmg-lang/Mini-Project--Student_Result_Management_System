
<?php

require_once __DIR__ . '/../includes/bootstrap.php';

// Only administrators can change student account status.
require_role(['admin']);

// Only accept POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('405 - Method not allowed.');
}

// Verify CSRF token.
if (!verify_csrf_token()) {
    http_response_code(403);
    exit('Invalid security token. Please try again.');
}

// Validate student ID.
$studentId = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT);

if (!$studentId || $studentId < 1) {
    exit('Invalid student ID.');
}

try {

    // Find the student's account.
    $stmt = $pdo->prepare(
        "SELECT
            s.student_id,
            u.user_id,
            u.status
         FROM students s
         INNER JOIN users u ON s.user_id = u.user_id
         WHERE s.student_id = :student_id
         LIMIT 1"
    );

    $stmt->execute([
        'student_id' => $studentId
    ]);

    $student = $stmt->fetch();

    if (!$student) {
        exit('Student account not found.');
    }

    // Toggle the account status.
    $newStatus = $student['status'] === 'active'
        ? 'inactive'
        : 'active';

    // Update only the user's account status.
    $update = $pdo->prepare(
        "UPDATE users
         SET status = :status
         WHERE user_id = :user_id"
    );

    $update->execute([
        'status' => $newStatus,
        'user_id' => $student['user_id']
    ]);

    header('Location: index.php?status_updated=' . $newStatus);
    exit;

} catch (PDOException $e) {

    error_log('Student status update failed: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to update student account status. Please try again.');
}
