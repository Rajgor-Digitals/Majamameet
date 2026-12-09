<?php
session_start();
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_email = $_SESSION['email'];

// Start transaction
$conn->begin_transaction();

try {
    // Step 1: Get all event codes hosted by this user
    $stmt = $conn->prepare("SELECT event_code FROM events WHERE host_email = ?");
    $stmt->bind_param("s", $user_email);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $event_code = $row['event_code'];

        // Delete participants of this event
        $del_part = $conn->prepare("DELETE FROM event_participants WHERE event_code = ?");
        $del_part->bind_param("s", $event_code);
        $del_part->execute();
        $del_part->close();

        // Delete the event itself
        $del_event = $conn->prepare("DELETE FROM events WHERE event_code = ?");
        $del_event->bind_param("s", $event_code);
        $del_event->execute();
        $del_event->close();
    }
    $stmt->close();

    // Step 2: Delete user’s participation in other events
    $del_user_part = $conn->prepare("DELETE FROM event_participants WHERE user_email = ?");
    $del_user_part->bind_param("s", $user_email);
    $del_user_part->execute();
    $del_user_part->close();

    // Step 3: Delete user account
    $del_user = $conn->prepare("DELETE FROM Users WHERE email = ?");
    $del_user->bind_param("s", $user_email);
    $del_user->execute();
    $del_user->close();

    // Commit transaction
    $conn->commit();

    // Clear session
    session_unset();
    session_destroy();

    header("Location: ../index.php?message=Account+deleted+successfully");
    exit();

} catch (Exception $e) {
    // Rollback if something goes wrong
    $conn->rollback();
    echo "Error deleting account: " . $e->getMessage();
}

$conn->close();
?>