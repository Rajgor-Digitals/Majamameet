<?php
include '../includes/header.php';
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_email = $_SESSION['email'];
$event_details = null;
$participant_status = null;
$host_name = "";
$error = "";
$searched_code = "";

if (isset($_POST['search'])) {
    $raw = trim($_POST['event_code'] ?? '');
    if (preg_match('/code=([A-Za-z0-9]{12})/i', $raw, $m)) {
        $searched_code = strtoupper($m[1]);
    } else {
        $searched_code = strtoupper($raw);
    }
} elseif (isset($_GET['code'])) {
    $searched_code = strtoupper(trim($_GET['code'] ?? ''));
}

if ($searched_code !== '') {
    $sql = "SELECT * FROM events WHERE event_code = ?";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        die("Prepare failed (event): " . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt, "s", $searched_code);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $event_details = mysqli_fetch_assoc($result);

        // Get host name
        $host_email = $event_details['host_email'];
        $user_sql = "SELECT name FROM Users WHERE email = ?";
        $user_stmt = mysqli_prepare($conn, $user_sql);
        mysqli_stmt_bind_param($user_stmt, "s", $host_email);
        mysqli_stmt_execute($user_stmt);
        $user_result = mysqli_stmt_get_result($user_stmt);
        if ($user = mysqli_fetch_assoc($user_result)) {
            $host_name = $user['name'];
        } else {
            $host_name = $host_email;
        }

        // Check current user's participation status
        $part_stmt = mysqli_prepare($conn, "SELECT status FROM event_participants WHERE event_code = ? AND user_email = ?");
        mysqli_stmt_bind_param($part_stmt, "ss", $searched_code, $user_email);
        mysqli_stmt_execute($part_stmt);
        $part_row = mysqli_fetch_assoc(mysqli_stmt_get_result($part_stmt));
        if ($part_row) {
            $participant_status = $part_row['status'];
        }
    } else {
        $error = "No event found with code \"" . $searched_code . "\". Please check the 12-character code and try again.";
    }
}
?>
<head>
    <title>MajamaMeet | Join Event</title>
    <link rel="stylesheet" href="../frontend/SajavatSheet/event_search.css?v=6">
</head>

<div class="je-page">
    <div class="je-container">
        <!-- Page Header -->
        <div class="je-header">
            <h1>Join an Event</h1>
            <p>Enter a 12-character invite code or paste an invite link to find and join an event.</p>
        </div>

        <!-- Code / Invite Link Lookup Card -->
        <div class="je-card je-finder-card">
            <form method="POST" class="je-finder-form" id="jeCodeForm">
                <div class="je-input-group">
                    <i class="fa-solid fa-key je-input-icon"></i>
                    <input type="text" id="jeCodeInput" name="event_code" class="je-input"
                        placeholder="Enter 12-char code or link..."
                        required maxlength="120"
                        value="<?php echo htmlspecialchars($searched_code); ?>">
                    <button type="button" class="je-paste-btn" id="jePasteBtn" title="Paste from clipboard">
                        <i class="fa-regular fa-clipboard"></i> <span>Paste</span>
                    </button>
                </div>
                <button type="submit" name="search" class="je-submit-btn">
                    <i class="fa-solid fa-magnifying-glass"></i> Find Event
                </button>
            </form>

            <?php if (!empty($error)): ?>
                <div class="je-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Searched Event Result -->
        <?php if ($event_details): ?>
            <?php
                $is_private = !empty($event_details['is_private']);
                $remTickets = (int) ($event_details['remaining_tickets'] ?? 0);
                $totTickets = (int) ($event_details['total_tickets'] ?? 0);
                $fillPct = $totTickets > 0 ? max(0, min(100, round((($totTickets - $remTickets) / $totTickets) * 100))) : 0;
            ?>
            <div class="je-card je-result-card">
                <div class="je-result-topbar">
                    <span class="je-badge <?php echo $is_private ? 'private' : 'public'; ?>">
                        <?php if ($is_private): ?>
                            <i class="fa-solid fa-lock"></i> Private Event &bull; Approval Required
                        <?php else: ?>
                            <i class="fa-solid fa-globe"></i> Public Event &bull; Instant Ticket
                        <?php endif; ?>
                    </span>
                    <a href="event_search.php" class="je-clear-link"><i class="fa-solid fa-xmark"></i> Clear</a>
                </div>

                <div class="je-result-body <?php echo !empty($event_details['event_image']) ? 'has-media' : ''; ?>">
                    <?php if (!empty($event_details['event_image'])): ?>
                        <div class="je-result-media">
                            <img src="../<?php echo htmlspecialchars($event_details['event_image']); ?>" alt="<?php echo htmlspecialchars($event_details['event_name']); ?>">
                        </div>
                    <?php endif; ?>

                    <div class="je-result-info">
                        <h2><?php echo htmlspecialchars($event_details['event_name']); ?></h2>

                        <div class="je-meta-grid">
                            <div class="je-meta-item">
                                <i class="fa-regular fa-calendar"></i>
                                <div>
                                    <small>Date</small>
                                    <strong><?php echo date("d/m/Y", strtotime($event_details['event_date'])); ?></strong>
                                </div>
                            </div>
                            <div class="je-meta-item">
                                <i class="fa-regular fa-clock"></i>
                                <div>
                                    <small>Time</small>
                                    <strong><?php echo htmlspecialchars(date("h:i A", strtotime($event_details['event_time']))); ?></strong>
                                </div>
                            </div>
                            <div class="je-meta-item">
                                <i class="fa-solid fa-location-dot"></i>
                                <div>
                                    <small>Location</small>
                                    <strong><?php echo htmlspecialchars($event_details['location'] ?: 'Online / TBD'); ?></strong>
                                </div>
                            </div>
                            <div class="je-meta-item">
                                <i class="fa-solid fa-user-tie"></i>
                                <div>
                                    <small>Hosted By</small>
                                    <strong><?php echo htmlspecialchars($host_name); ?></strong>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($event_details['description'])): ?>
                            <p class="je-desc"><?php echo nl2br(htmlspecialchars($event_details['description'])); ?></p>
                        <?php endif; ?>

                        <div class="je-capacity-box">
                            <div class="je-capacity-head">
                                <span><i class="fa-solid fa-ticket"></i> Tickets Available</span>
                                <strong><?php echo $remTickets; ?> left<?php echo $totTickets > 0 ? ' of ' . $totTickets : ''; ?></strong>
                            </div>
                            <?php if ($totTickets > 0): ?>
                                <div class="je-capacity-bar">
                                    <div class="je-capacity-fill" style="width: <?php echo $fillPct; ?>%;"></div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Action / Status Box -->
                        <div class="je-action-area">
                            <?php if ($event_details['host_email'] === $user_email): ?>
                                <div class="je-status-box host">
                                    <span><i class="fa-solid fa-crown"></i> You are the host of this event.</span>
                                    <a href="view_participants.php?event_code=<?php echo urlencode($event_details['event_code']); ?>" class="je-btn primary">
                                        Manage Participants
                                    </a>
                                </div>
                            <?php elseif ($participant_status === 'approved'): ?>
                                <div class="je-status-box approved">
                                    <span><i class="fa-solid fa-circle-check"></i> Approved &mdash; You're going!</span>
                                    <a href="../tickets/ticket.php?event_code=<?php echo urlencode($event_details['event_code']); ?>" class="je-btn primary">
                                        <i class="fa-solid fa-qrcode"></i> View Ticket
                                    </a>
                                </div>
                            <?php elseif ($participant_status === 'pending'): ?>
                                <div class="je-status-box pending">
                                    <span><i class="fa-solid fa-hourglass-half"></i> Join request pending host approval</span>
                                    <form method="POST" action="../BackendFiles/cancel_request.php" onsubmit="return confirm('Cancel your join request?');">
                                        <input type="hidden" name="event_code" value="<?php echo htmlspecialchars($event_details['event_code']); ?>">
                                        <button type="submit" class="je-btn danger">Cancel Request</button>
                                    </form>
                                </div>
                            <?php elseif ($participant_status === 'rejected'): ?>
                                <div class="je-status-box rejected">
                                    <span><i class="fa-solid fa-ban"></i> Your join request was declined by the host.</span>
                                </div>
                            <?php elseif ($remTickets > 0): ?>
                                <form method="POST" action="../BackendFiles/join_handler.php">
                                    <input type="hidden" name="event_code" value="<?php echo htmlspecialchars($event_details['event_code']); ?>">
                                    <button class="je-btn primary full" type="submit">
                                        <?php if ($is_private): ?>
                                            <i class="fa-solid fa-paper-plane"></i> Request to Join Event
                                        <?php else: ?>
                                            <i class="fa-solid fa-ticket"></i> Join Event &amp; Get Ticket
                                        <?php endif; ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <div class="je-status-box rejected">
                                    <span><i class="fa-solid fa-circle-xmark"></i> Sold Out &mdash; No tickets remaining.</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    const codeInput = document.getElementById('jeCodeInput');
    const codeForm = document.getElementById('jeCodeForm');
    const pasteBtn = document.getElementById('jePasteBtn');

    function extractCode(raw) {
        const val = (raw || '').trim();
        const match = val.match(/code=([A-Za-z0-9]{12})/i);
        return (match ? match[1] : val).toUpperCase().slice(0, 12);
    }

    if (codeForm && codeInput) {
        codeForm.addEventListener('submit', function () {
            codeInput.value = extractCode(codeInput.value);
        });
    }

    if (pasteBtn && codeInput && navigator.clipboard && navigator.clipboard.readText) {
        pasteBtn.addEventListener('click', function () {
            navigator.clipboard.readText().then(text => {
                const extracted = extractCode(text);
                if (extracted) {
                    codeInput.value = extracted;
                    codeInput.focus();
                }
            }).catch(() => {});
        });
    }
})();
</script>

<?php include '../includes/footer.php'; ?>
