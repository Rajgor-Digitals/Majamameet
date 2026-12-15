<?php
session_start();
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['delete'])) {
    header("Location: ../user/profile.php");
    exit();
}

$user_email = $_SESSION['email'];
$confirm_password = $_POST['confirm_password'] ?? '';

if ($confirm_password === '') {
    header("Location: ../user/profile.php?err=PasswordRequired");
    exit();
}

// Verify current password before deleting account
$pwStmt = $conn->prepare("SELECT password FROM Users WHERE email = ? LIMIT 1");
$pwStmt->bind_param("s", $user_email);
$pwStmt->execute();
$pwRes = $pwStmt->get_result();
$userRow = $pwRes->fetch_assoc();
$pwStmt->close();

$stored_password = $userRow['password'] ?? '';
$pw_info = password_get_info($stored_password);
$password_matches = false;

if ($stored_password !== '') {
    if (!empty($pw_info['algo'])) {
        $password_matches = password_verify($confirm_password, $stored_password);
    } else {
        // Legacy plaintext fallback for accounts created before password_hash()
        $password_matches = hash_equals($stored_password, $confirm_password);
    }
}
unset($stored_password, $userRow);

if (!$password_matches) {
    header("Location: ../user/profile.php?err=WrongDeletePassword");
    exit();
}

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

    // Step 2: Delete user's participation in other events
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
    echo "Error deleting account: " . htmlspecialchars($e->getMessage());
}

$conn->close();
?>
