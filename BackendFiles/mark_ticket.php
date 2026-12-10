<?php
session_start();
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$host_email = $_SESSION['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ticket_id'])) {
    $ticket_id = trim($_POST['ticket_id']);

    // Verify the logged-in user is the host of the event for this ticket
    $authStmt = $conn->prepare(
        "SELECT ep.ticket_status
         FROM event_participants ep
         JOIN events e ON ep.event_code = e.event_code
         WHERE ep.ticket_id = ? AND e.host_email = ? AND ep.status = 'approved'"
    );
    $authStmt->bind_param("ss", $ticket_id, $host_email);
    $authStmt->execute();
    $authResult = $authStmt->get_result();

    if ($authResult->num_rows === 0) {
        http_response_code(403);
        echo "<h2 style='color:red;text-align:center;'>❌ Unauthorized: Only the event host can validate this ticket.</h2>";
        exit();
    }

    $stmt = $conn->prepare("UPDATE event_participants SET ticket_status = 'used' WHERE ticket_id = ? AND ticket_status = 'unused'");
    $stmt->bind_param("s", $ticket_id);

    if ($stmt->execute()) {
        header("Location: ../tickets/ticket_validate.php?ticket_id=" . urlencode($ticket_id) . "&msg=marked");
        exit();
    } else {
        echo "<h2 style='color:red;text-align:center;'>❌ Error updating ticket!</h2>";
    }
} else {
    echo "<h2 style='color:red;text-align:center;'>❌ Invalid request!</h2>";
}
?>
