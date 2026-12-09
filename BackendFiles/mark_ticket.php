<?php
session_start();
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ticket_id'])) {
    $ticket_id = $_POST['ticket_id'];

    // Update ticket status
    $stmt = $conn->prepare("UPDATE event_participants SET ticket_status = 'used' WHERE ticket_id = ?");
    $stmt->bind_param("s", $ticket_id);

    if ($stmt->execute()) {
        // Redirect back with success
        header("Location: ../tickets/ticket_validate.php?ticket_id=$ticket_id&msg=marked");
        exit();
    } else {
        echo "<h2 style='color:red;text-align:center;'>❌ Error updating ticket!</h2>";
    }
} else {
    echo "<h2 style='color:red;text-align:center;'>❌ Invalid request!</h2>";
}
?>