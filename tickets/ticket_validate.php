<?php
require_once '../includes/security.php';
require '../DataBaseConn/db.php';
require_once '../includes/rate_limit.php';

// ✅ If not logged in → redirect
if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$logged_in_email = $_SESSION['email'];
$valLimit = mm_rate_limit_hit($conn, 'ticket_validate', 'user_ip', strtolower($logged_in_email) . '|' . mm_client_ip(), 60, 60);
if (!$valLimit['allowed']) {
    mm_rate_limit_status_headers($valLimit);
    $_SESSION['mm_flash'] = [
        'type' => 'error',
        'message' => !empty($valLimit['db_error'])
            ? 'Ticket validation is temporarily unavailable. Please try again shortly.'
            : 'Too many validation requests. Please wait a moment and try again.'
    ];
    header("Location: ../user/dashboard.php");
    exit();
}
$ticket_id = isset($_GET['ticket_id']) ? trim($_GET['ticket_id']) : '';

if (!$ticket_id) {
    $_SESSION['mm_flash'] = ['type' => 'error', 'message' => 'No ticket ID provided.'];
    header("Location: ../user/dashboard.php");
    exit();
}

// ✅ Step 1: Fetch ticket + event info
$sql = "SELECT ep.ticket_id, ep.name AS participant_name, ep.user_email, ep.event_code, ep.ticket_status, COALESCE(ep.guest_count, 1) AS guest_count, ep.family_members,
               e.event_name, e.event_date, e.event_time, e.host_email,
               s.name AS host_name
        FROM event_participants ep
        JOIN events e ON ep.event_code = e.event_code
        JOIN users s ON e.host_email = s.email
        WHERE ep.ticket_id = ? AND ep.status = 'approved' AND ep.is_deleted = 0 AND e.is_deleted = 0";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $ticket_id);
$stmt->execute();
$result = $stmt->get_result();

$ticket_found = false;
$ownership_status = "invalid";
$ticket_status = "";

if ($row = $result->fetch_assoc()) {
    $ticket_found = true;
    $participant_name = strtoupper($row['participant_name']);
    $participant_email = $row['user_email'];
    $event_name = strtoupper($row['event_name']);
    $event_date = !empty($row['event_date']) ? date('d/m/Y', strtotime($row['event_date'])) : 'TBD';
    $event_time = !empty($row['event_time']) ? date('h:i A', strtotime($row['event_time'])) : 'TBD';
    $host_name = strtoupper($row['host_name']);
    $event_code = $row['event_code'];
    $ticket_host_email = $row['host_email'];
    $raw_status = strtolower(trim((string) ($row['ticket_status'] ?? '')));
    $ticket_status = ($raw_status === 'used') ? 'used' : 'unused';
    $guest_count = max(1, (int) ($row['guest_count'] ?? 1));
    $family_members = !empty($row['family_members']) ? json_decode($row['family_members'], true) : [];
    if (!is_array($family_members)) $family_members = [];

    // ✅ Step 2: Always check host ownership BEFORE revealing ticket status
    $hostCheckSql = "SELECT 1 FROM events WHERE event_code = ? AND host_email = ? AND is_deleted = 0";
    $hostCheckStmt = $conn->prepare($hostCheckSql);
    $hostCheckStmt->bind_param("ss", $event_code, $logged_in_email);
    $hostCheckStmt->execute();
    $hostCheckResult = $hostCheckStmt->get_result();

    if ($hostCheckResult->num_rows === 0) {
        $ownership_status = "unauthorized";
    } elseif ($ticket_status === "used") {
        $ownership_status = "used";
    } else {
        $ownership_status = "authorized";
    }
}

// ✅ Include your header
include '../includes/header.php';
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="../frontend/SajavatSheet/ticket_validate.css">

<div class="ticket-container">
    <div class="ticket-card">

        <!-- LEFT CONTENT -->
        <div class="ticket-left">
            <?php if (!$ticket_found): ?>
                <span class="ticket-status invalid-status"><i class="fas fa-times-circle"></i> Invalid Ticket</span>
                <div class="event-name">Ticket Not Found</div>
                <p>This ticket does not exist or has been removed.<br>Please contact the event host.</p>

            <?php elseif ($ownership_status === "authorized"): ?>
                <span class="ticket-status valid-status"><i class="fas fa-check-circle"></i> Valid Ticket</span>
                <div class="event-name"><?= htmlspecialchars($event_name) ?></div>

                <div class="ticket-info"><i class="fas fa-calendar-alt"></i> <strong>Date:</strong> <?= htmlspecialchars($event_date) ?></div>
                <div class="ticket-info"><i class="fas fa-clock"></i> <strong>Time:</strong> <?= htmlspecialchars($event_time) ?></div>
                <div class="ticket-info"><i class="fas fa-user"></i> <strong>Participant:</strong> <?= htmlspecialchars($participant_name) ?> (<?= htmlspecialchars($participant_email) ?>)</div>
                <div class="ticket-info"><i class="fas fa-users"></i> <strong>Admits:</strong> <?= $guest_count === 1 ? '1 Guest' : $guest_count . ' Guests (Group Pass)' ?></div>
                <?php if (!empty($family_members)): ?>
                    <div class="ticket-info"><i class="fas fa-user-friends"></i> <strong>Guests:</strong> <?= htmlspecialchars(implode(', ', $family_members)) ?></div>
                <?php endif; ?>
                <div class="ticket-info"><i class="fas fa-id-card"></i> <strong>Ticket ID:</strong> <?= htmlspecialchars($ticket_id) ?>
                    <br><strong>Event Code:</strong> <?= htmlspecialchars($event_code) ?></div>

            <?php elseif ($ownership_status === "used"): ?>
                <span class="ticket-status invalid-status"><i class="fas fa-ban"></i> Already Used</span>
                <div class="event-name"><?= htmlspecialchars($event_name) ?></div>
                <p>This ticket has already been marked as used.<br> It cannot be reused.</p>

            <?php else: ?>
                <span class="ticket-status unauth-status"><i class="fas fa-exclamation-triangle"></i> Unauthorized</span>
                <div class="event-name">Belongs to Another Host</div>
                <p>This ticket is valid but NOT for your event.<br> It belongs to <strong><?= htmlspecialchars($host_name) ?></strong>.</p>
            <?php endif; ?>

            <!-- ✅ Buttons -->
            <div class="ticket-buttons">
                <button class="scan-again" onclick="window.location.href='../tickets/host_ticket_scanner.php'"><i
                        class="fas fa-qrcode"></i> Scan Again</button>
                <button class="back-btn" onclick="window.location.href='../user/dashboard.php'"><i
                        class="fas fa-arrow-left"></i> Back to Dashboard</button>

                <?php if ($ticket_found && $ownership_status === "authorized" && $ticket_status === "unused"): ?>
                    <form method="POST" action="../BackendFiles/mark_ticket.php">
                        <?php echo mm_csrf_field(); ?>
                        <input type="hidden" name="ticket_id" value="<?php echo htmlspecialchars($ticket_id); ?>">
                        <button type="submit"
                            style="background:#28a745;color:white;border:none;padding:10px 20px;border-radius:8px;cursor:pointer;">
                            ✅ Mark as Used
                        </button>
                    </form>

                <?php endif; ?>
            </div>
        </div>

        <!-- RIGHT STRIP -->
        <div class="ticket-right">
            <div class="ticket-stub">
                <?= ($ticket_found ? "MAJAMAMEET TICKET" : "INVALID") ?>
            </div>
        </div>
    </div>
</div>
</div>

<?php include '../includes/footer.php'; ?>