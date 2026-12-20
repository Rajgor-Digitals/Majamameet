<?php
require '../DataBaseConn/db.php';
session_start();
require_once '../includes/security.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_email = $_SESSION['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['event_code'])) {
    $event_code = trim($_POST['event_code']);
    $redirect_to = ($_POST['redirect'] ?? '') === 'joined'
        ? '../events/joined_events.php'
        : '../events/event_search.php?code=' . urlencode($event_code);
    mm_require_csrf($redirect_to);

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE event_participants SET is_deleted = 1, deleted_at = NOW() WHERE event_code = ? AND user_email = ? AND status = 'pending' AND is_deleted = 0"
    );
    mysqli_stmt_bind_param($stmt, "ss", $event_code, $user_email);
    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) > 0) {
        $_SESSION['mm_flash'] = ['type' => 'success', 'message' => 'Join request canceled.'];
    } else {
        $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'No pending request found to cancel.'];
    }
    header("Location: {$redirect_to}");
    exit();
}

header("Location: ../events/event_search.php");
exit();
?>
