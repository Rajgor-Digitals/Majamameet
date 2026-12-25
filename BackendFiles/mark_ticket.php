<?php
require_once '../includes/security.php';
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$host_email = $_SESSION['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ticket_id'])) {
    $ticket_id = trim($_POST['ticket_id']);
    mm_require_csrf('../tickets/ticket_validate.php?ticket_id=' . urlencode($ticket_id));

    // Verify the logged-in user is the host of the event for this ticket
    $authStmt = $conn->prepare(
        "SELECT ep.ticket_status
         FROM event_participants ep
         JOIN events e ON ep.event_code = e.event_code
         WHERE ep.ticket_id = ? AND e.host_email = ? AND ep.status = 'approved' AND ep.is_deleted = 0 AND e.is_deleted = 0"
    );
    $authStmt->bind_param("ss", $ticket_id, $host_email);
    $authStmt->execute();
    $authResult = $authStmt->get_result();

    if ($authResult->num_rows === 0) {
        $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'Unauthorized: Only the event host can validate this ticket.'];
        header("Location: ../user/dashboard.php", true, 303);
        exit();
    }

    $updSql = "UPDATE event_participants SET ticket_status = 'used', checked_in_at = NOW() WHERE ticket_id = ? AND status = 'approved' AND is_deleted = 0 AND (ticket_status IS NULL OR ticket_status = '' OR LOWER(ticket_status) = 'unused')";
    $stmt = $conn->prepare($updSql);
    if (!$stmt) {
        mm_handle_db_error($conn, 'mark_ticket prepare');
    }
    $stmt->bind_param("s", $ticket_id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $_SESSION['mm_flash'] = ['type' => 'success', 'message' => 'Ticket marked as used.'];
        } else {
            $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'Ticket was already marked as used or is no longer eligible.'];
        }
        header("Location: ../tickets/ticket_validate.php?ticket_id=" . urlencode($ticket_id) . "&msg=marked");
        exit();
    } else {
        mm_log_error('DB_ERROR', 'mark_ticket execute failed');
        $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'Could not update ticket status. Please try again.'];
        header("Location: ../tickets/ticket_validate.php?ticket_id=" . urlencode($ticket_id));
        exit();
    }
} else {
    $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'Invalid request.'];
    header("Location: ../user/dashboard.php", true, 303);
    exit();
}
?>
