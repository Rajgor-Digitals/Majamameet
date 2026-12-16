<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require '../DataBaseConn/db.php';
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['event_code'])) {
    $event_code = trim($_POST['event_code']);
    $user_email = $_SESSION['email'];
    $guest_count = max(1, min(10, intval($_POST['guest_count'] ?? 1)));

    $rawMembers = $_POST['family_members'] ?? [];
    $cleanMembers = [];
    if (is_array($rawMembers)) {
        foreach ($rawMembers as $mName) {
            $mName = trim((string) $mName);
            if ($mName !== '') {
                $cleanMembers[] = $mName;
            }
        }
    }
    $family_members_json = !empty($cleanMembers) ? json_encode(array_slice($cleanMembers, 0, 9), JSON_UNESCAPED_UNICODE) : null;

    // Ensure multi-guest columns exist on event_participants
    foreach ([
        'guest_count' => 'INT NOT NULL DEFAULT 1',
        'family_members' => 'TEXT NULL'
    ] as $col => $def) {
        $colChk = mysqli_query($conn, "SHOW COLUMNS FROM event_participants LIKE '" . $col . "'");
        if ($colChk && mysqli_num_rows($colChk) === 0) {
            @mysqli_query($conn, "ALTER TABLE event_participants ADD COLUMN " . $col . " " . $def);
        }
    }

    // ✅ 1. Get user's name
    $name_sql = "SELECT name FROM Users WHERE email = ?";
    $stmt_name = mysqli_prepare($conn, $name_sql);
    if (!$stmt_name) {
        die("Name prepare failed: " . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt_name, "s", $user_email);
    mysqli_stmt_execute($stmt_name);
    $result_name = mysqli_stmt_get_result($stmt_name);

    $user_name = "Unknown";
    if ($row = mysqli_fetch_assoc($result_name)) {
        $user_name = $row['name'];
    }

    // ✅ 2. Get full event details for checks
    $event_sql = "SELECT host_email, event_date, event_time, remaining_tickets, is_private FROM events WHERE event_code = ?";
    $stmt_event = mysqli_prepare($conn, $event_sql);
    if (!$stmt_event) {
        die("Event prepare failed: " . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt_event, "s", $event_code);
    mysqli_stmt_execute($stmt_event);
    $result_event = mysqli_stmt_get_result($stmt_event);

    if ($event = mysqli_fetch_assoc($result_event)) {
        $host_email = $event['host_email'];
        $event_datetime = strtotime($event['event_date'] . ' ' . $event['event_time']);
        $now = time();
        $is_private = $event['is_private'];

        // ✅ Host check
        if ($user_email === $host_email) {
            $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'You are the host of this event and cannot join it as a participant.'];
            header("Location: ../events/event_search.php");
            exit();
        }

        // ✅ Past event check
        if ($event_datetime < $now) {
            $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'This event has already ended. You cannot join.'];
            header("Location: ../events/event_search.php");
            exit();
        }

        // ✅ Ongoing event check (within 0-3 hours of start)
        if ($event_datetime <= $now && $event_datetime + (3 * 60 * 60) > $now) {
            $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'This event is ongoing. You cannot join now.'];
            header("Location: ../events/event_search.php");
            exit();
        }

        // ✅ Ticket availability check
        if ((int) $event['remaining_tickets'] <= 0) {
            $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'Sorry, no tickets left for this event.'];
            header("Location: ../events/event_search.php");
            exit();
        }
        if ((int) $event['remaining_tickets'] < $guest_count) {
            $rem = (int) $event['remaining_tickets'];
            $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => "Only {$rem} ticket(s) remaining for this event."];
            header("Location: ../events/event_search.php?code=" . urlencode($event_code));
            exit();
        }

    } else {
        $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'Event not found.'];
        header("Location: ../events/event_search.php");
        exit();
    }

    // ✅ 3. Check if already joined or requested
    $check_sql = "SELECT status FROM event_participants WHERE event_code = ? AND user_email = ?";
    $stmt_check = mysqli_prepare($conn, $check_sql);
    if (!$stmt_check) {
        die("Check prepare failed: " . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt_check, "ss", $event_code, $user_email);
    mysqli_stmt_execute($stmt_check);
    $result_check = mysqli_stmt_get_result($stmt_check);

    if (mysqli_num_rows($result_check) > 0) {
        $row = mysqli_fetch_assoc($result_check);
        if ($row['status'] == 'pending') {
            $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'Request already sent. Waiting for host approval.'];
        } else {
            $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'You have already joined this event.'];
        }
        header("Location: ../events/event_search.php");
        exit();
    }

    // ✅ 4. Join Logic (Public vs Private)
    if ($is_private) {
        // --- PRIVATE EVENT: Request to join ---
        $status = 'pending';
        $ticket_id = null;
        $ticket_status = 'unused';

        $insert_sql = "INSERT INTO event_participants (event_code, user_email, name, status, ticket_id, ticket_status, guest_count, family_members, requested_at) VALUES (?, ?, ?, ?, NULL, ?, ?, ?, NOW())";
        $stmt_insert = mysqli_prepare($conn, $insert_sql);
        mysqli_stmt_bind_param($stmt_insert, "sssssis", $event_code, $user_email, $user_name, $status, $ticket_status, $guest_count, $family_members_json);

        if (mysqli_stmt_execute($stmt_insert)) {
            $_SESSION['mm_joined_confirm'] = [
                'event_code' => $event_code,
                'guest_count' => $guest_count,
                'is_private' => 1
            ];
            header("Location: ../events/event_search.php?code=" . urlencode($event_code));
            exit();
        } else {
            $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'Failed to send request.'];
            header("Location: ../events/event_search.php");
            exit();
        }

    } else {
        // --- PUBLIC EVENT: Join Immediately ---
        $status = 'approved';
        $ticket_id = 'MTK-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
        $ticket_status = 'unused';

        $insert_sql = "INSERT INTO event_participants (event_code, user_email, name, status, ticket_id, ticket_status, guest_count, family_members, requested_at, approved_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
        $stmt_insert = mysqli_prepare($conn, $insert_sql);
        mysqli_stmt_bind_param($stmt_insert, "ssssssis", $event_code, $user_email, $user_name, $status, $ticket_id, $ticket_status, $guest_count, $family_members_json);

        if (mysqli_stmt_execute($stmt_insert)) {
            // ✅ Reduce remaining tickets by guest_count
            $update_sql = "UPDATE events SET remaining_tickets = remaining_tickets - ? WHERE event_code = ?";
            $stmt_update = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt_update, "is", $guest_count, $event_code);
            mysqli_stmt_execute($stmt_update);

            $_SESSION['mm_joined_confirm'] = [
                'event_code' => $event_code,
                'guest_count' => $guest_count
            ];
            header("Location: ../events/event_search.php?code=" . urlencode($event_code));
            exit();
        } else {
            $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'Failed to join the event.'];
            header("Location: ../events/event_search.php");
            exit();
        }
    }
} else {
    header("Location: ../events/event_search.php");
    exit();
}
?>