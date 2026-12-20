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

    // 1. Lock event & pending participant inside transaction (consistent lock order: events -> event_participants)
    $gcCheck = mysqli_query($conn, "SHOW COLUMNS FROM event_participants LIKE 'guest_count'");
    $hasGuestCol = ($gcCheck && mysqli_num_rows($gcCheck) > 0);
    $pSelect = $hasGuestCol
        ? "SELECT name, COALESCE(guest_count, 1) AS guest_count FROM event_participants WHERE event_code = ? AND user_email = ? AND status = 'pending' AND is_deleted = 0 FOR UPDATE"
        : "SELECT name, 1 AS guest_count FROM event_participants WHERE event_code = ? AND user_email = ? AND status = 'pending' AND is_deleted = 0 FOR UPDATE";

    mysqli_begin_transaction($conn);
    try {
        $event_sql = "SELECT event_name, event_date, event_time, remaining_tickets FROM events WHERE event_code = ? AND host_email = ? AND is_deleted = 0 FOR UPDATE";
        $stmt = mysqli_prepare($conn, $event_sql);
        mysqli_stmt_bind_param($stmt, "ss", $event_code, $host_email);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$row) {
            mysqli_rollback($conn);
            $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'Unauthorized action.'];
            header("Location: ../user/dashboard.php");
            exit();
        }

        $eventTs = strtotime(($row['event_date'] ?? '') . ' ' . (!empty($row['event_time']) ? $row['event_time'] : '23:59:59'));
        if ($eventTs !== false && $eventTs < time()) {
            mysqli_rollback($conn);
            $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'Cannot approve requests for an event that has already ended.'];
            header("Location: ../events/view_participants.php?event_code=" . urlencode($event_code));
            exit();
        }

        $pStmt = mysqli_prepare($conn, $pSelect);
        mysqli_stmt_bind_param($pStmt, "ss", $event_code, $user_email);
        mysqli_stmt_execute($pStmt);
        $pRow = mysqli_fetch_assoc(mysqli_stmt_get_result($pStmt));

        if (!$pRow) {
            mysqli_rollback($conn);
            $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'Participant request is no longer pending.'];
            header("Location: ../events/view_participants.php?event_code=" . urlencode($event_code));
            exit();
        }

        $guestCount = max(1, (int) ($pRow['guest_count'] ?? 1));
        if ((int) $row['remaining_tickets'] < $guestCount) {
            mysqli_rollback($conn);
            $_SESSION['mm_flash'] = ['type' => 'error', 'message' => "Not enough tickets remaining for {$guestCount} guest(s)."];
            header("Location: ../events/view_participants.php?event_code=" . urlencode($event_code));
            exit();
        }

        $ticket_id = 'MTK-' . strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 8));
        $update_sql = "UPDATE event_participants SET status = 'approved', ticket_id = ?, ticket_status = 'unused', approved_at = NOW() WHERE event_code = ? AND user_email = ? AND status = 'pending' AND is_deleted = 0";
        $stmt_update = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($stmt_update, "sss", $ticket_id, $event_code, $user_email);
        mysqli_stmt_execute($stmt_update);

        if (mysqli_stmt_affected_rows($stmt_update) !== 1) {
            mysqli_rollback($conn);
            $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'Participant request is no longer pending.'];
            header("Location: ../events/view_participants.php?event_code=" . urlencode($event_code));
            exit();
        }

        $dec_sql = "UPDATE events SET remaining_tickets = remaining_tickets - ? WHERE event_code = ? AND remaining_tickets >= ? AND is_deleted = 0";
        $stmt_dec = mysqli_prepare($conn, $dec_sql);
        mysqli_stmt_bind_param($stmt_dec, "isi", $guestCount, $event_code, $guestCount);
        mysqli_stmt_execute($stmt_dec);

        if (mysqli_stmt_affected_rows($stmt_dec) !== 1) {
            mysqli_rollback($conn);
            $_SESSION['mm_flash'] = ['type' => 'error', 'message' => "Not enough tickets remaining for {$guestCount} guest(s)."];
            header("Location: ../events/view_participants.php?event_code=" . urlencode($event_code));
            exit();
        }

        mysqli_commit($conn);
        $mailRes = sendEventStatusEmail($user_email, $pRow['name'], $row['event_name'], $event_code, 'approved', $ticket_id, $base_url ?? '');
        $_SESSION['mm_flash'] = !empty($mailRes['success'])
            ? ['type' => 'success', 'message' => 'Participant approved and notified by email.']
            : ['type' => 'success', 'message' => 'Participant approved (email notification could not be sent).'];
        header("Location: ../events/view_participants.php?event_code=" . urlencode($event_code));
        exit();
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'Failed to approve participant.'];
        header("Location: ../events/view_participants.php?event_code=" . urlencode($event_code));
        exit();
    }
}
header("Location: ../events/view_participants.php");
exit();
?>
