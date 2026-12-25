<?php
require_once '../includes/security.php';
require '../DataBaseConn/db.php';
require_once '../includes/rate_limit.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['event_code'])) {
    $event_code = trim($_POST['event_code']);
    mm_require_csrf('../events/event_search.php?code=' . urlencode($event_code));
    $user_email = $_SESSION['email'];

    $joinLimit = mm_rate_limit_hit($conn, 'join_event', 'user', strtolower($user_email), 15, 300);
    if (!$joinLimit['allowed']) {
        mm_rate_limit_status_headers($joinLimit);
        $_SESSION['mm_flash'] = [
            'type' => 'warning',
            'message' => !empty($joinLimit['db_error'])
                ? 'Registration service is temporarily unavailable. Please try again shortly.'
                : 'Too many join requests. Please wait a few minutes and try again.'
        ];
        header("Location: ../events/event_search.php?code=" . urlencode($event_code));
        exit();
    }
    $guest_count = max(1, min(10, intval($_POST['guest_count'] ?? 1)));

    $rawMembers = $_POST['family_members'] ?? [];
    $cleanMembers = [];
    if (is_array($rawMembers)) {
        foreach ($rawMembers as $mName) {
            $mName = mb_substr(trim((string) $mName), 0, 80);
            if ($mName !== '') {
                $cleanMembers[] = $mName;
            }
        }
    }
    $maxExtraMembers = max(0, $guest_count - 1);
    $family_members_json = ($maxExtraMembers > 0 && !empty($cleanMembers))
        ? json_encode(array_slice($cleanMembers, 0, $maxExtraMembers), JSON_UNESCAPED_UNICODE)
        : null;

    // ✅ 1. Get user's name
    $name_sql = "SELECT name FROM users WHERE email = ? AND is_deleted = 0";
    $stmt_name = mysqli_prepare($conn, $name_sql);
    if (!$stmt_name) {
        mm_handle_db_error($conn, 'join_handler name prepare');
    }
    mysqli_stmt_bind_param($stmt_name, "s", $user_email);
    mysqli_stmt_execute($stmt_name);
    $result_name = mysqli_stmt_get_result($stmt_name);

    $user_name = "Unknown";
    if ($row = mysqli_fetch_assoc($result_name)) {
        $user_name = $row['name'];
    }

    // ✅ 2. Get full event details for checks
    $event_sql = "SELECT host_email, event_date, event_time, remaining_tickets, is_private FROM events WHERE event_code = ? AND is_deleted = 0";
    $stmt_event = mysqli_prepare($conn, $event_sql);
    if (!$stmt_event) {
        mm_handle_db_error($conn, 'join_handler event prepare');
    }
    mysqli_stmt_bind_param($stmt_event, "s", $event_code);
    mysqli_stmt_execute($stmt_event);
    $result_event = mysqli_stmt_get_result($stmt_event);

    if ($event = mysqli_fetch_assoc($result_event)) {
        $host_email = $event['host_email'];
        $event_datetime = strtotime($event['event_date'] . ' ' . $event['event_time']);
        $now = time();
        $is_private = $event['is_private'];

        // ✅ Host check (case-insensitive)
        if (strcasecmp($user_email, $host_email) === 0) {
            $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'You are the host of this event and cannot join it as a participant.'];
            header("Location: ../events/event_search.php?code=" . urlencode($event_code));
            exit();
        }

        // ✅ Ongoing event check (within 0-3 hours of start)
        if ($event_datetime <= $now && ($event_datetime + (3 * 60 * 60)) > $now) {
            $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'This event is ongoing. You cannot join now.'];
            header("Location: ../events/event_search.php?code=" . urlencode($event_code));
            exit();
        }

        // ✅ Past event check
        if ($event_datetime < $now) {
            $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'This event has already ended. You cannot join.'];
            header("Location: ../events/event_search.php?code=" . urlencode($event_code));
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

    // ✅ 3. Check if already joined or requested (allow clean re-join if previously soft-deleted)
    $reactivateDeleted = false;
    $check_sql = "SELECT status, is_deleted FROM event_participants WHERE event_code = ? AND user_email = ?";
    $stmt_check = mysqli_prepare($conn, $check_sql);
    if (!$stmt_check) {
        mm_handle_db_error($conn, 'join_handler check prepare');
    }
    mysqli_stmt_bind_param($stmt_check, "ss", $event_code, $user_email);
    mysqli_stmt_execute($stmt_check);
    $result_check = mysqli_stmt_get_result($stmt_check);

    if (mysqli_num_rows($result_check) > 0) {
        $row = mysqli_fetch_assoc($result_check);
        if ((int) ($row['is_deleted'] ?? 0) === 1) {
            $reactivateDeleted = true;
        } else {
            if ($row['status'] == 'pending') {
                $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'Request already sent. Waiting for host approval.'];
            } elseif ($row['status'] == 'rejected') {
                $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'Your request to join this event was declined by the host.'];
            } else {
                $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'You have already joined this event.'];
            }
            header("Location: ../events/event_search.php?code=" . urlencode($event_code));
            exit();
        }
    }

    // ✅ 4. Join Logic (Public vs Private)
    if ($is_private) {
        // --- PRIVATE EVENT: Request to join (transactional to handle double-clicks cleanly) ---
        $status = 'pending';
        $ticket_status = 'unused';

        mysqli_begin_transaction($conn);
        try {
            if ($reactivateDeleted) {
                $reactivate_sql = "UPDATE event_participants SET name = ?, status = ?, ticket_id = NULL, ticket_status = ?, guest_count = ?, family_members = ?, requested_at = NOW(), approved_at = NULL, is_deleted = 0, deleted_at = NULL WHERE event_code = ? AND user_email = ? AND is_deleted = 1";
                $stmt_insert = mysqli_prepare($conn, $reactivate_sql);
                mysqli_stmt_bind_param($stmt_insert, "sssisss", $user_name, $status, $ticket_status, $guest_count, $family_members_json, $event_code, $user_email);
                if (!mysqli_stmt_execute($stmt_insert) || mysqli_stmt_affected_rows($stmt_insert) !== 1) {
                    throw new Exception('Reactivate failed');
                }
            } else {
                $insert_sql = "INSERT INTO event_participants (event_code, user_email, name, status, ticket_id, ticket_status, guest_count, family_members, requested_at) VALUES (?, ?, ?, ?, NULL, ?, ?, ?, NOW())";
                $stmt_insert = mysqli_prepare($conn, $insert_sql);
                mysqli_stmt_bind_param($stmt_insert, "sssssis", $event_code, $user_email, $user_name, $status, $ticket_status, $guest_count, $family_members_json);

                if (!mysqli_stmt_execute($stmt_insert)) {
                    throw new Exception('Insert failed');
                }
            }
            mysqli_commit($conn);
            $_SESSION['mm_joined_confirm'] = [
                'event_code' => $event_code,
                'guest_count' => $guest_count,
                'is_private' => 1
            ];
            header("Location: ../events/event_search.php?code=" . urlencode($event_code));
            exit();
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'Request already sent or could not be processed.'];
            header("Location: ../events/event_search.php?code=" . urlencode($event_code));
            exit();
        }

    } else {
        // --- PUBLIC EVENT: Join Immediately (atomic capacity check + insert) ---
        $status = 'approved';
        $ticket_status = 'unused';

        mysqli_begin_transaction($conn);
        try {
            $ticket_id = mm_generate_ticket_id($conn);
            $update_sql = "UPDATE events SET remaining_tickets = remaining_tickets - ? WHERE event_code = ? AND remaining_tickets >= ? AND is_deleted = 0";
            $stmt_update = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt_update, "isi", $guest_count, $event_code, $guest_count);
            mysqli_stmt_execute($stmt_update);

            if (mysqli_stmt_affected_rows($stmt_update) !== 1) {
                mysqli_rollback($conn);
                $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'Not enough tickets remaining for this event.'];
                header("Location: ../events/event_search.php?code=" . urlencode($event_code));
                exit();
            }

            if ($reactivateDeleted) {
                $reactivate_sql = "UPDATE event_participants SET name = ?, status = ?, ticket_id = ?, ticket_status = ?, guest_count = ?, family_members = ?, requested_at = NOW(), approved_at = NOW(), is_deleted = 0, deleted_at = NULL WHERE event_code = ? AND user_email = ? AND is_deleted = 1";
                $stmt_insert = mysqli_prepare($conn, $reactivate_sql);
                mysqli_stmt_bind_param($stmt_insert, "ssssisss", $user_name, $status, $ticket_id, $ticket_status, $guest_count, $family_members_json, $event_code, $user_email);
                if (!mysqli_stmt_execute($stmt_insert) || mysqli_stmt_affected_rows($stmt_insert) !== 1) {
                    throw new Exception('Reactivate failed');
                }
            } else {
                $insert_sql = "INSERT INTO event_participants (event_code, user_email, name, status, ticket_id, ticket_status, guest_count, family_members, requested_at, approved_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
                $stmt_insert = mysqli_prepare($conn, $insert_sql);
                mysqli_stmt_bind_param($stmt_insert, "ssssssis", $event_code, $user_email, $user_name, $status, $ticket_id, $ticket_status, $guest_count, $family_members_json);

                if (!mysqli_stmt_execute($stmt_insert)) {
                    throw new Exception('Insert failed');
                }
            }

            mysqli_commit($conn);
            $_SESSION['mm_joined_confirm'] = [
                'event_code' => $event_code,
                'guest_count' => $guest_count
            ];
            header("Location: ../events/event_search.php?code=" . urlencode($event_code));
            exit();
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'Failed to join the event.'];
            header("Location: ../events/event_search.php?code=" . urlencode($event_code));
            exit();
        }
    }
} else {
    header("Location: ../events/event_search.php");
    exit();
}
?>