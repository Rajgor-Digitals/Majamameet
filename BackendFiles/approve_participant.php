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
        // Fetch participant name and guest_count
        $gcCheck = mysqli_query($conn, "SHOW COLUMNS FROM event_participants LIKE 'guest_count'");
        $hasGuestCol = ($gcCheck && mysqli_num_rows($gcCheck) > 0);
        $pSelect = $hasGuestCol ? "SELECT name, COALESCE(guest_count, 1) AS guest_count FROM event_participants WHERE event_code = ? AND user_email = ? AND status = 'pending'" : "SELECT name, 1 AS guest_count FROM event_participants WHERE event_code = ? AND user_email = ? AND status = 'pending'";

        $pStmt = mysqli_prepare($conn, $pSelect);
        mysqli_stmt_bind_param($pStmt, "ss", $event_code, $user_email);
        mysqli_stmt_execute($pStmt);
        $pRow = mysqli_fetch_assoc(mysqli_stmt_get_result($pStmt));

        if (!$pRow) {
            $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'Participant request is no longer pending.'];
            header("Location: ../events/view_participants.php?event_code=" . urlencode($event_code));
            exit();
        }

        $guestCount = max(1, (int) ($pRow['guest_count'] ?? 1));

        if ((int) $row['remaining_tickets'] >= $guestCount) {
            // 2. Generate Ticket ID
            $ticket_id = 'MTK-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));

            // 3. Approve Participant
            $update_sql = "UPDATE event_participants SET status = 'approved', ticket_id = ?, ticket_status = 'unused', approved_at = NOW() WHERE event_code = ? AND user_email = ? AND status = 'pending'";
            $stmt_update = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt_update, "sss", $ticket_id, $event_code, $user_email);

            if (mysqli_stmt_execute($stmt_update)) {
                // 4. Decrement Remaining Tickets by guestCount
                $dec_sql = "UPDATE events SET remaining_tickets = remaining_tickets - ? WHERE event_code = ?";
                $stmt_dec = mysqli_prepare($conn, $dec_sql);
                mysqli_stmt_bind_param($stmt_dec, "is", $guestCount, $event_code);
                mysqli_stmt_execute($stmt_dec);

                // 5. Send real-time Brevo email notification
                sendEventStatusEmail($user_email, $pRow['name'], $row['event_name'], $event_code, 'approved', $ticket_id, $base_url ?? '');

                $_SESSION['mm_flash'] = ['type' => 'success', 'message' => 'Participant approved and notified by email.'];
                header("Location: ../events/view_participants.php?event_code=" . urlencode($event_code));
                exit();
            } else {
                $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'Failed to approve participant.'];
                header("Location: ../events/view_participants.php?event_code=" . urlencode($event_code));
                exit();
            }
        } else {
            $_SESSION['mm_flash'] = ['type' => 'error', 'message' => "Not enough tickets remaining for {$guestCount} guest(s)."];
            header("Location: ../events/view_participants.php?event_code=" . urlencode($event_code));
            exit();
        }
    } else {
        $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'Unauthorized action.'];
        header("Location: ../user/dashboard.php");
        exit();
    }
}
?>
