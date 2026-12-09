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

    // 1. Verify Host & Check Remaining Tickets
    $event_sql = "SELECT remaining_tickets FROM events WHERE event_code = ? AND host_email = ?";
    $stmt = mysqli_prepare($conn, $event_sql);
    mysqli_stmt_bind_param($stmt, "ss", $event_code, $host_email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        if ($row['remaining_tickets'] > 0) {

            // 2. Generate Ticket ID
            $ticket_id = 'MTK-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));

            // 3. Approve Participant
            $update_sql = "UPDATE event_participants SET status = 'approved', ticket_id = ?, ticket_status = 'unused', approved_at = NOW() WHERE event_code = ? AND user_email = ? AND status = 'pending'";
            $stmt_update = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt_update, "sss", $ticket_id, $event_code, $user_email);

            if (mysqli_stmt_execute($stmt_update)) {
                // 4. Decrement Remaining Tickets
                $dec_sql = "UPDATE events SET remaining_tickets = remaining_tickets - 1 WHERE event_code = ?";
                $stmt_dec = mysqli_prepare($conn, $dec_sql);
                mysqli_stmt_bind_param($stmt_dec, "s", $event_code);
                mysqli_stmt_execute($stmt_dec);

                echo "<script>alert('✅ Participant Approved!'); window.location.href = '../events/view_participants.php?event_code=$event_code';</script>";
            } else {
                echo "<script>alert('❌ Failed to approve participant.'); window.location.href = '../events/view_participants.php?event_code=$event_code';</script>";
            }

        } else {
            echo "<script>alert('❌ No tickets remaining!'); window.location.href = '../events/view_participants.php?event_code=$event_code';</script>";
        }
    } else {
        echo "<script>alert('❌ Unauthorized action.'); window.location.href = '../user/dashboard.php';</script>";
    }
}
?>