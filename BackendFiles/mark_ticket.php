<?php
session_start();
require '../DataBaseConn/db.php';
require_once '../includes/security.php';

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
        http_response_code(403);
        echo "<h2 style='color:red;text-align:center;'>❌ Unauthorized: Only the event host can validate this ticket.</h2>";
        exit();
    }

    $chkCol = $conn->query("SHOW COLUMNS FROM event_participants LIKE 'checked_in_at'");
    $updSql = ($chkCol && $chkCol->num_rows > 0)
        ? "UPDATE event_participants SET ticket_status = 'used', checked_in_at = NOW() WHERE ticket_id = ? AND is_deleted = 0 AND (ticket_status IS NULL OR ticket_status = '' OR LOWER(ticket_status) = 'unused')"
        : "UPDATE event_participants SET ticket_status = 'used' WHERE ticket_id = ? AND is_deleted = 0 AND (ticket_status IS NULL OR ticket_status = '' OR LOWER(ticket_status) = 'unused')";
    $stmt = $conn->prepare($updSql);
    $stmt->bind_param("s", $ticket_id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $_SESSION['mm_flash'] = ['type' => 'success', 'message' => 'Ticket marked as used.'];
        } else {
            $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'Ticket was already marked as used.'];
        }
        header("Location: ../tickets/ticket_validate.php?ticket_id=" . urlencode($ticket_id) . "&msg=marked");
        exit();
    } else {
        echo "<h2 style='color:red;text-align:center;'>❌ Error updating ticket!</h2>";
    }
} else {
    echo "<h2 style='color:red;text-align:center;'>❌ Invalid request!</h2>";
}
?>
