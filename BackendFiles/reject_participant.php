<?php
require '../DataBaseConn/db.php';
require '../includes/mailer.php';
session_start();
require_once '../includes/security.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$host_email = $_SESSION['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['event_code'], $_POST['user_email'])) {
    $event_code = trim($_POST['event_code']);
    $user_email = trim($_POST['user_email']);
    mm_require_csrf('../events/view_participants.php?event_code=' . urlencode($event_code));

    // 1. Verify Host
    $event_sql = "SELECT event_name FROM events WHERE event_code = ? AND host_email = ? AND is_deleted = 0";
    $stmt = mysqli_prepare($conn, $event_sql);
    mysqli_stmt_bind_param($stmt, "ss", $event_code, $host_email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($eventRow = mysqli_fetch_assoc($result)) {
        $pStmt = mysqli_prepare($conn, "SELECT name FROM event_participants WHERE event_code = ? AND user_email = ? AND status = 'pending' AND is_deleted = 0");
        mysqli_stmt_bind_param($pStmt, "ss", $event_code, $user_email);
        mysqli_stmt_execute($pStmt);
        $pRow = mysqli_fetch_assoc(mysqli_stmt_get_result($pStmt));

        // 2. Reject Participant
        $update_sql = "UPDATE event_participants SET status = 'rejected' WHERE event_code = ? AND user_email = ? AND status = 'pending' AND is_deleted = 0";
        $stmt_update = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($stmt_update, "ss", $event_code, $user_email);

        if (mysqli_stmt_execute($stmt_update)) {
            if (mysqli_stmt_affected_rows($stmt_update) > 0) {
                if ($pRow) {
                    sendEventStatusEmail($user_email, $pRow['name'], $eventRow['event_name'], $event_code, 'rejected', null, $base_url ?? '');
                }
                $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'Participant request rejected.'];
            } else {
                $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'Participant request is no longer pending.'];
            }
            header("Location: ../events/view_participants.php?event_code=" . urlencode($event_code));
            exit();
        } else {
            $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'Failed to reject participant.'];
            header("Location: ../events/view_participants.php?event_code=" . urlencode($event_code));
            exit();
        }
    } else {
        $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'Unauthorized action.'];
        header("Location: ../user/dashboard.php");
        exit();
    }
}
header("Location: ../events/view_participants.php");
exit();
?>
