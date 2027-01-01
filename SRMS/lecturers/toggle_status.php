
<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/lecturers/index.php');
    exit;
}

if (!verify_csrf_token()) {
    http_response_code(403);
    exit('Invalid request. Please refresh and try again.');
}

$lecturerId = filter_input(INPUT_POST, 'lecturer_id', FILTER_VALIDATE_INT);

if (!$lecturerId || $lecturerId < 1) {
    header('Location: ' . BASE_URL . '/lecturers/index.php?error=invalid_id');
    exit;
}

try {
    // Retrieve the lecturer's linked user account
    $stmt = $pdo->prepare(
        "SELECT l.lecturer_id, l.staff_number, u.user_id, u.status
         FROM lecturers l
         INNER JOIN users u ON l.user_id = u.user_id
         WHERE l.lecturer_id = :lecturer_id
         LIMIT 1"
    );

    $stmt->execute([
        'lecturer_id' => $lecturerId
    ]);

    $lecturer = $stmt->fetch();

    if (!$lecturer) {
        header('Location: ' . BASE_URL . '/lecturers/index.php?error=not_found');
        exit;
    }

    // Determine the new account status
    $newStatus = $lecturer['status'] === 'active'
        ? 'inactive'
        : 'active';

    // Update the linked user account
    $update = $pdo->prepare(
        "UPDATE users
         SET status = :status
         WHERE user_id = :user_id"
    );

    $update->execute([
        'status' => $newStatus,
        'user_id' => $lecturer['user_id']
    ]);

    $message = $newStatus === 'active' ? 'activated' : 'deactivated';

    header(
        'Location: ' . BASE_URL .
        '/lecturers/index.php?status=' . $message
    );
    exit;

} catch (PDOException $e) {

    error_log('Lecturer status update failed: ' . $e->getMessage());

    http_response_code(500);
    exit('Unable to update lecturer account status. Please try again.');
}
