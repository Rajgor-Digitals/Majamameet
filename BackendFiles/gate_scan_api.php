<?php
require_once '../includes/security.php';
header('Content-Type: application/json; charset=utf-8');
require '../DataBaseConn/db.php';
require_once '../includes/rate_limit.php';

if (!isset($_SESSION['email'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Session expired. Please log in again.']);
    exit();
}

$host_email = $_SESSION['email'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

$scanLimit = mm_rate_limit_hit($conn, 'gate_scan', 'user_ip', strtolower($host_email) . '|' . mm_client_ip(), 120, 60);
if (!$scanLimit['allowed']) {
    mm_rate_limit_deny_json($scanLimit, 'Scanner request limit reached. Please wait a moment and continue scanning.');
}

function getEventCheckinStats($conn, $event_code, $host_email) {
    $statsSql = "SELECT
                    COALESCE(SUM(CASE WHEN ep.status = 'approved' THEN COALESCE(ep.guest_count, 1) ELSE 0 END), 0) AS total_approved,
                    COALESCE(SUM(CASE WHEN ep.status = 'approved' AND ep.ticket_status = 'used' THEN COALESCE(ep.guest_count, 1) ELSE 0 END), 0) AS checked_in
                 FROM event_participants ep
                 JOIN events e ON ep.event_code = e.event_code
                 WHERE ep.event_code = ? AND e.host_email = ? AND ep.is_deleted = 0 AND e.is_deleted = 0";
    $st = $conn->prepare($statsSql);
    $st->bind_param("ss", $event_code, $host_email);
    $st->execute();
    $res = $st->get_result()->fetch_assoc();
    $st->close();
    return [
        'total_approved' => (int) ($res['total_approved'] ?? 0),
        'checked_in' => (int) ($res['checked_in'] ?? 0)
    ];
}

if ($action === 'verify_scan' || $action === 'checkin_ticket') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
        exit();
    }
    mm_require_json_csrf();
    $rawTicket = trim($_POST['ticket_id'] ?? '');
    if (preg_match('/ticket_id=([^&#\s]+)/i', $rawTicket, $m)) {
        $ticket_id = urldecode($m[1]);
    } else {
        $ticket_id = $rawTicket;
    }

    $locked_event_code = trim($_POST['locked_event_code'] ?? '');

    if ($ticket_id === '') {
        echo json_encode(['status' => 'invalid', 'message' => 'No Ticket ID provided.']);
        exit();
    }

    $sql = "SELECT ep.ticket_id, ep.name AS participant_name, ep.user_email, ep.event_code,
                   ep.status AS reg_status, ep.ticket_status, ep.checked_in_at,
                   COALESCE(ep.guest_count, 1) AS guest_count, ep.family_members,
                   e.event_name, e.event_date, e.event_time, e.host_email
            FROM event_participants ep
            JOIN events e ON ep.event_code = e.event_code
            WHERE ep.ticket_id = ? AND ep.is_deleted = 0 AND e.is_deleted = 0
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $ticket_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        echo json_encode([
            'status' => 'invalid',
            'message' => 'Ticket ID "' . $ticket_id . '" was not found.',
            'ticket_id' => $ticket_id
        ]);
        exit();
    }

    if (strcasecmp($row['host_email'], $host_email) !== 0) {
        echo json_encode([
            'status' => 'unauthorized',
            'message' => 'Unauthorized: This ticket belongs to another host.',
            'ticket_id' => $row['ticket_id']
        ]);
        exit();
    }

    $guestCount = max(1, (int) ($row['guest_count'] ?? 1));
    $familyMembers = [];
    if (!empty($row['family_members'])) {
        $decoded = json_decode($row['family_members'], true);
        if (is_array($decoded)) {
            $familyMembers = array_values(array_filter(array_map('trim', $decoded), function ($v) { return $v !== ''; }));
        }
    }

    $attendee = [
        'name' => $row['participant_name'],
        'email' => $row['user_email'],
        'ticket_id' => $row['ticket_id'],
        'event_code' => $row['event_code'],
        'event_name' => $row['event_name'],
        'event_date' => !empty($row['event_date']) ? date('d/m/Y', strtotime($row['event_date'])) : '',
        'event_time' => !empty($row['event_time']) ? date('h:i A', strtotime($row['event_time'])) : '',
        'guest_count' => $guestCount,
        'family_members' => $familyMembers
    ];

    if ($locked_event_code !== '' && strcasecmp($row['event_code'], $locked_event_code) !== 0) {
        echo json_encode([
            'status' => 'wrong_event',
            'message' => 'Wrong Event: Ticket is for "' . $row['event_name'] . '".',
            'attendee' => $attendee
        ]);
        exit();
    }

    $regStatus = strtolower(trim((string) ($row['reg_status'] ?? '')));
    if ($regStatus !== 'approved') {
        $label = $regStatus !== '' ? $regStatus : 'unapproved';
        echo json_encode([
            'status' => 'invalid',
            'message' => 'Registration is currently "' . $label . '" (not approved).',
            'attendee' => $attendee
        ]);
        exit();
    }

    if (strtolower(trim($row['ticket_status'] ?? '')) === 'used') {
        $checkedAtFormatted = !empty($row['checked_in_at'])
            ? date('d/m/Y, h:i A', strtotime($row['checked_in_at']))
            : 'an earlier time';
        $attendee['checked_in_at'] = $checkedAtFormatted;
        echo json_encode([
            'status' => 'used',
            'checked_in_at' => $checkedAtFormatted,
            'message' => 'Duplicate Scan! Already checked in on ' . $checkedAtFormatted . '.',
            'attendee' => $attendee,
            'event_stats' => getEventCheckinStats($conn, $row['event_code'], $host_email)
        ]);
        exit();
    }

    // Single-use enforcement: 1st valid scan atomically marks approved unused ticket as 'used'
    $updSql = "UPDATE event_participants SET ticket_status = 'used', checked_in_at = NOW() WHERE ticket_id = ? AND status = 'approved' AND is_deleted = 0 AND (ticket_status IS NULL OR ticket_status = '' OR LOWER(ticket_status) = 'unused')";
    $upd = $conn->prepare($updSql);
    $upd->bind_param("s", $ticket_id);
    $upd->execute();
    $checkedInNow = ($upd->affected_rows > 0);
    $upd->close();

    $guestCount = max(1, (int) ($row['guest_count'] ?? 1));
    $guestLabel = $guestCount > 1 ? " Admits {$guestCount} guests." : "";

    if (!$checkedInNow) {
        echo json_encode([
            'status' => 'used',
            'checked_in' => false,
            'guest_count' => $guestCount,
            'message' => 'Duplicate Scan! This ticket has already been checked in.',
            'attendee' => $attendee,
            'event_stats' => getEventCheckinStats($conn, $row['event_code'], $host_email)
        ]);
        exit();
    }

    echo json_encode([
        'status' => 'valid',
        'checked_in' => true,
        'guest_count' => $guestCount,
        'message' => 'Entry Granted!' . $guestLabel . ' Ticket marked as used (single-scan complete).',
        'attendee' => $attendee,
        'event_stats' => getEventCheckinStats($conn, $row['event_code'], $host_email)
    ]);
    exit();
}

if ($action === 'search_attendee') {
    $q = trim($_GET['q'] ?? $_POST['q'] ?? '');
    $locked_event_code = trim($_GET['locked_event_code'] ?? $_POST['locked_event_code'] ?? '');

    if ($q === '') {
        echo json_encode(['status' => 'ok', 'matches' => []]);
        exit();
    }

    $escapedQ = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
    $like = '%' . $escapedQ . '%';
    if ($locked_event_code !== '') {
        $sql = "SELECT ep.ticket_id, ep.name, ep.user_email, ep.ticket_status, ep.event_code, e.event_name
                FROM event_participants ep
                JOIN events e ON ep.event_code = e.event_code
                WHERE e.host_email = ? AND ep.status = 'approved' AND ep.event_code = ? AND ep.is_deleted = 0 AND e.is_deleted = 0
                  AND (ep.name LIKE ? ESCAPE '\\\\' OR ep.user_email LIKE ? ESCAPE '\\\\' OR ep.ticket_id LIKE ? ESCAPE '\\\\')
                ORDER BY ep.name ASC
                LIMIT 8";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssss", $host_email, $locked_event_code, $like, $like, $like);
    } else {
        $sql = "SELECT ep.ticket_id, ep.name, ep.user_email, ep.ticket_status, ep.event_code, e.event_name
                FROM event_participants ep
                JOIN events e ON ep.event_code = e.event_code
                WHERE e.host_email = ? AND ep.status = 'approved' AND ep.is_deleted = 0 AND e.is_deleted = 0
                  AND (ep.name LIKE ? ESCAPE '\\\\' OR ep.user_email LIKE ? ESCAPE '\\\\' OR ep.ticket_id LIKE ? ESCAPE '\\\\')
                ORDER BY e.event_date DESC, ep.name ASC
                LIMIT 8";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $host_email, $like, $like, $like);
    }

    $stmt->execute();
    $res = $stmt->get_result();
    $matches = [];
    while ($r = $res->fetch_assoc()) {
        $matches[] = $r;
    }
    $stmt->close();

    echo json_encode(['status' => 'ok', 'matches' => $matches]);
    exit();
}

echo json_encode(['status' => 'error', 'message' => 'Unknown action.']);
