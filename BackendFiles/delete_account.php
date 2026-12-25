<?php
require '../DataBaseConn/db.php';
require_once '../includes/security.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['delete'])) {
    header("Location: ../user/profile.php");
    exit();
}

mm_require_csrf('../user/profile.php');

$user_email = $_SESSION['email'];
$confirm_password = $_POST['confirm_password'] ?? '';

if ($confirm_password === '') {
    header("Location: ../user/profile.php?err=PasswordRequired");
    exit();
}

// Verify current password before soft-deleting account
$pwStmt = $conn->prepare("SELECT password FROM users WHERE email = ? AND is_deleted = 0 LIMIT 1");
$pwStmt->bind_param("s", $user_email);
$pwStmt->execute();
$pwRes = $pwStmt->get_result();
$userRow = $pwRes->fetch_assoc();
$pwStmt->close();

if (!$userRow) {
    session_unset();
    session_destroy();
    mm_clear_session_cookie();
    header("Location: ../auth/login.php");
    exit();
}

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

// Soft-delete transaction: hide from frontend while preserving all rows & files in DB
$conn->begin_transaction();

try {
    // Step 1: Soft-delete all active participants of hosted events first, then the hosted events
    $del_part = $conn->prepare(
        "UPDATE event_participants ep
         JOIN events e ON ep.event_code = e.event_code
         SET ep.is_deleted = 1, ep.deleted_at = NOW()
         WHERE e.host_email = ? AND e.is_deleted = 0 AND ep.is_deleted = 0"
    );
    $del_part->bind_param("s", $user_email);
    $del_part->execute();
    $del_part->close();

    $del_event = $conn->prepare("UPDATE events SET is_deleted = 1, deleted_at = NOW() WHERE host_email = ? AND is_deleted = 0");
    $del_event->bind_param("s", $user_email);
    $del_event->execute();
    $del_event->close();

    // Step 2: Lock approved registrations to prevent concurrent double-restoration,
    // restore seats on active OTHER hosts' events in bulk, then soft-delete
    $lockAppStmt = $conn->prepare(
        "SELECT 1
         FROM event_participants
         WHERE user_email = ? AND status = 'approved' AND is_deleted = 0
         FOR UPDATE"
    );
    $lockAppStmt->bind_param("s", $user_email);
    $lockAppStmt->execute();
    $lockAppRes = $lockAppStmt->get_result();
    $hasApprovedRegs = ($lockAppRes && $lockAppRes->num_rows > 0);
    $lockAppStmt->close();

    if ($hasApprovedRegs) {
        $restore = $conn->prepare(
            "UPDATE events e
             JOIN (
                 SELECT event_code, SUM(GREATEST(1, COALESCE(guest_count, 1))) AS seats
                 FROM event_participants
                 WHERE user_email = ? AND status = 'approved' AND is_deleted = 0
                 GROUP BY event_code
             ) s ON e.event_code = s.event_code
             SET e.remaining_tickets = LEAST(e.total_tickets, e.remaining_tickets + s.seats)
             WHERE e.is_deleted = 0"
        );
        $restore->bind_param("s", $user_email);
        $restore->execute();
        $restore->close();
    }

    $del_user_part = $conn->prepare("UPDATE event_participants SET is_deleted = 1, deleted_at = NOW() WHERE user_email = ? AND is_deleted = 0");
    $del_user_part->bind_param("s", $user_email);
    $del_user_part->execute();
    $del_user_part->close();

    // Step 3: Soft-delete user account (data stays preserved in Users table)
    $del_user = $conn->prepare("UPDATE users SET is_deleted = 1, deleted_at = NOW() WHERE email = ? AND is_deleted = 0");
    $del_user->bind_param("s", $user_email);
    $del_user->execute();
    $del_user->close();

    // Commit transaction (cover images intentionally kept intact on disk)
    $conn->commit();

    // Clear session & cookie
    session_unset();
    session_destroy();
    mm_clear_session_cookie();

    header("Location: ../index.php?message=Account+deleted+successfully");
    exit();

} catch (Throwable $e) {
    $conn->rollback();
    header("Location: ../user/profile.php?err=DeleteFailed");
    exit();
}
?>
