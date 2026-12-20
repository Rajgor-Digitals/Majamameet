<?php
require '../DataBaseConn/db.php';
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

    // 1. Verify the logged-in user is the host of this active event
    $host_stmt = mysqli_prepare($conn, "SELECT event_code FROM events WHERE event_code = ? AND host_email = ? AND is_deleted = 0");
    mysqli_stmt_bind_param($host_stmt, "ss", $event_code, $host_email);
    mysqli_stmt_execute($host_stmt);
    $host_result = mysqli_stmt_get_result($host_stmt);

    if (mysqli_num_rows($host_result) === 0) {
        $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'Unauthorized action.'];
        header("Location: ../user/dashboard.php");
        exit();
    }

    // 2. Lock participant row inside transaction and soft-delete atomically
    $gcCheck = mysqli_query($conn, "SHOW COLUMNS FROM event_participants LIKE 'guest_count'");
    $hasGuestCol = ($gcCheck && mysqli_num_rows($gcCheck) > 0);
    $checkSql = $hasGuestCol
        ? "SELECT status, COALESCE(guest_count, 1) AS guest_count FROM event_participants WHERE event_code = ? AND user_email = ? AND is_deleted = 0 FOR UPDATE"
        : "SELECT status, 1 AS guest_count FROM event_participants WHERE event_code = ? AND user_email = ? AND is_deleted = 0 FOR UPDATE";

    mysqli_begin_transaction($conn);
    try {
        $check_stmt = mysqli_prepare($conn, $checkSql);
        mysqli_stmt_bind_param($check_stmt, "ss", $event_code, $user_email);
        mysqli_stmt_execute($check_stmt);
        $result = mysqli_stmt_get_result($check_stmt);

        if ($participant = mysqli_fetch_assoc($result)) {
            $guestCount = max(1, (int) ($participant['guest_count'] ?? 1));
            $currentStatus = $participant['status'];
            $delete_stmt = mysqli_prepare($conn, "UPDATE event_participants SET is_deleted = 1, deleted_at = NOW() WHERE event_code = ? AND user_email = ? AND status = ? AND is_deleted = 0");
            mysqli_stmt_bind_param($delete_stmt, "sss", $event_code, $user_email, $currentStatus);
            mysqli_stmt_execute($delete_stmt);

            if (mysqli_stmt_affected_rows($delete_stmt) === 1) {
                if ($currentStatus === 'approved') {
                    // Restore consumed seats without exceeding total_tickets
                    $stmt_update = mysqli_prepare($conn, "UPDATE events SET remaining_tickets = LEAST(total_tickets, remaining_tickets + ?) WHERE event_code = ? AND is_deleted = 0");
                    mysqli_stmt_bind_param($stmt_update, "is", $guestCount, $event_code);
                    mysqli_stmt_execute($stmt_update);
                }
                $_SESSION['mm_flash'] = ['type' => 'success', 'message' => 'Participant removed.'];
            } else {
                $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'Participant was already removed or updated.'];
            }
        } else {
            $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'Participant record not found.'];
        }
        mysqli_commit($conn);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'Could not remove participant.'];
    }

    header("Location: ../events/view_participants.php?event_code=" . urlencode($event_code));
    exit();
}

header("Location: ../events/view_participants.php");
exit();
?>
