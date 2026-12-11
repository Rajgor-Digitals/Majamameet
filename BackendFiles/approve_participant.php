<?php
require '../DataBaseConn/db.php';
require '../includes/mailer.php';
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$host_email = $_SESSION['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['event_code'], $_POST['user_email'])) {
    $event_code = trim($_POST['event_code']);
    $user_email = trim($_POST['user_email']);

    // 1. Verify Host & Check Remaining Tickets
    $event_sql = "SELECT event_name, remaining_tickets FROM events WHERE event_code = ? AND host_email = ?";
    $stmt = mysqli_prepare($conn, $event_sql);
    mysqli_stmt_bind_param($stmt, "ss", $event_code, $host_email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        if ($row['remaining_tickets'] > 0) {
            // Fetch participant name for email notification
            $pStmt = mysqli_prepare($conn, "SELECT name FROM event_participants WHERE event_code = ? AND user_email = ? AND status = 'pending'");
            mysqli_stmt_bind_param($pStmt, "ss", $event_code, $user_email);
            mysqli_stmt_execute($pStmt);
            $pRow = mysqli_fetch_assoc(mysqli_stmt_get_result($pStmt));

            if (!$pRow) {
                echo "<script>alert('⚠️ Participant request is no longer pending.'); window.location.href = '../events/view_participants.php?event_code=" . urlencode($event_code) . "';</script>";
                exit();
            }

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

                // 5. Send real-time Brevo email notification
                sendEventStatusEmail($user_email, $pRow['name'], $row['event_name'], $event_code, 'approved', $ticket_id, $base_url ?? '');

                echo "<script>alert('✅ Participant Approved and notified by email!'); window.location.href = '../events/view_participants.php?event_code=" . urlencode($event_code) . "';</script>";
            } else {
                echo "<script>alert('❌ Failed to approve participant.'); window.location.href = '../events/view_participants.php?event_code=" . urlencode($event_code) . "';</script>";
            }
        } else {
            echo "<script>alert('❌ No tickets remaining!'); window.location.href = '../events/view_participants.php?event_code=" . urlencode($event_code) . "';</script>";
        }
    } else {
        echo "<script>alert('❌ Unauthorized action.'); window.location.href = '../user/dashboard.php';</script>";
    }
}
?>
