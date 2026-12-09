<?php
require '../DataBaseConn/db.php';
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$host_email = $_SESSION['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['event_code'], $_POST['user_email'])) {
    $event_code = $_POST['event_code'];
    $user_email = $_POST['user_email'];

    // 1. Verify Host
    $event_sql = "SELECT event_code FROM events WHERE event_code = ? AND host_email = ?";
    $stmt = mysqli_prepare($conn, $event_sql);
    mysqli_stmt_bind_param($stmt, "ss", $event_code, $host_email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        // 2. Reject Participant
        $update_sql = "UPDATE event_participants SET status = 'rejected' WHERE event_code = ? AND user_email = ? AND status = 'pending'";
        $stmt_update = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($stmt_update, "ss", $event_code, $user_email);

        if (mysqli_stmt_execute($stmt_update)) {
            echo "<script>alert('🚫 Participant Rejected.'); window.location.href = '../events/view_participants.php?event_code=$event_code';</script>";
        } else {
            echo "<script>alert('❌ Failed to reject participant.'); window.location.href = '../events/view_participants.php?event_code=$event_code';</script>";
        }

    } else {
        echo "<script>alert('❌ Unauthorized action.'); window.location.href = '../user/dashboard.php';</script>";
    }
}
?>