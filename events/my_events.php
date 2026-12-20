<?php
require_once '../includes/security.php';
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$host_email = $_SESSION['email'];
$flashSuccess = '';
$flashError = '';

// Handle safe host-owned event soft deletion (keeps data & image in DB/disk, hides from frontend)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_event_id'])) {
    if (!mm_verify_csrf()) {
        $flashError = 'Your session expired. Please refresh and try again.';
    } else {
        $delete_id = (int) $_POST['delete_event_id'];

        mysqli_begin_transaction($conn);
        try {
            $checkSql = "SELECT event_code, event_name FROM events WHERE event_id = ? AND host_email = ? AND is_deleted = 0 FOR UPDATE";
            $checkStmt = mysqli_prepare($conn, $checkSql);
            mysqli_stmt_bind_param($checkStmt, "is", $delete_id, $host_email);
            mysqli_stmt_execute($checkStmt);
            $checkRes = mysqli_stmt_get_result($checkStmt);

            if ($delRow = mysqli_fetch_assoc($checkRes)) {
                $delCode = $delRow['event_code'];

                $delPartStmt = mysqli_prepare($conn, "UPDATE event_participants SET is_deleted = 1, deleted_at = NOW() WHERE event_code = ? AND is_deleted = 0");
                mysqli_stmt_bind_param($delPartStmt, "s", $delCode);
                if (!mysqli_stmt_execute($delPartStmt)) {
                    throw new Exception('Failed to delete participants');
                }

                $delEvStmt = mysqli_prepare($conn, "UPDATE events SET is_deleted = 1, deleted_at = NOW() WHERE event_id = ? AND host_email = ? AND is_deleted = 0");
                mysqli_stmt_bind_param($delEvStmt, "is", $delete_id, $host_email);
                if (!mysqli_stmt_execute($delEvStmt) || mysqli_stmt_affected_rows($delEvStmt) !== 1) {
                    throw new Exception('Failed to delete event');
                }

                mysqli_commit($conn);
                $_SESSION['mm_flash'] = ['type' => 'success', 'message' => 'Deleted "' . $delRow['event_name'] . '" successfully.'];
                header("Location: my_events.php");
                exit();
            } else {
                mysqli_rollback($conn);
                $flashError = 'Event not found or you do not have permission to delete it.';
            }
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $flashError = 'Could not delete the event. Please try again.';
        }
    }
}

include '../includes/header.php';

// Fetch host's created events with live approved guest headcount & pending counts
$gcChk = mysqli_query($conn, "SHOW COLUMNS FROM event_participants LIKE 'guest_count'");
$approvedExpr = ($gcChk && mysqli_num_rows($gcChk) > 0) ? "COALESCE(ep.guest_count, 1)" : "1";
$sql = "SELECT e.*,
        COALESCE(SUM(CASE WHEN ep.status = 'approved' AND ep.is_deleted = 0 THEN {$approvedExpr} ELSE 0 END), 0) AS approved_count,
        COALESCE(SUM(CASE WHEN ep.status = 'pending' AND ep.is_deleted = 0 THEN 1 ELSE 0 END), 0) AS pending_count
        FROM events e
        LEFT JOIN event_participants ep ON ep.event_code = e.event_code AND ep.is_deleted = 0
        WHERE e.host_email = ? AND e.is_deleted = 0
        GROUP BY e.event_id
        ORDER BY e.event_date DESC, e.event_time DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $host_email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$events = [];
$upcomingCount = 0;
$totalPending = 0;
$nowTs = time();

while ($row = mysqli_fetch_assoc($result)) {
    $eventTs = strtotime($row['event_date'] . ' ' . $row['event_time']);
    $row['_is_upcoming'] = ($eventTs !== false && $eventTs >= $nowTs);
    if ($row['_is_upcoming']) {
        $upcomingCount++;
    }
    $totalPending += (int) $row['pending_count'];
    $events[] = $row;
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$baseDir = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/\\');
$joinBaseUrl = $scheme . '://' . $host . $baseDir . '/events/event_search.php?code=';
?>
<head>
    <title>MajamaMeet | Created Events</title>
    <link rel="stylesheet" href="../frontend/SajavatSheet/my_events.css?v=2">
</head>

<div class="me-page">
    <div class="me-container">
        <div class="me-header">
            <div class="me-title-group">
                <h1>My Created Events</h1>
                <p>Manage event details, share invite codes, approve attendees, and scan entry passes.</p>
            </div>
            <a href="../events/create_event.php" class="me-create-btn">
                <i class="fa-solid fa-plus"></i> Create Event
            </a>
        </div>

        <?php if ($flashSuccess !== ''): ?>
            <div class="me-alert success"><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($flashSuccess); ?></div>
        <?php endif; ?>
        <?php if ($flashError !== ''): ?>
            <div class="me-alert error"><i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($flashError); ?></div>
        <?php endif; ?>

        <?php if (count($events) > 0): ?>
            <div class="me-stats">
                <div class="me-stat-card">
                    <div class="me-stat-label">Total Events</div>
                    <div class="me-stat-val"><?php echo count($events); ?></div>
                </div>
                <div class="me-stat-card">
                    <div class="me-stat-label">Upcoming</div>
                    <div class="me-stat-val accent"><?php echo $upcomingCount; ?></div>
                </div>
                <div class="me-stat-card">
                    <div class="me-stat-label">Pending Requests</div>
                    <div class="me-stat-val"><?php echo $totalPending; ?></div>
                </div>
            </div>

            <div class="me-toolbar">
                <div class="me-search-wrap">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="meSearchInput" class="me-search-input" placeholder="Search by event name, code, or location...">
                </div>
                <div class="me-filter-pills" role="tablist" aria-label="Filter events">
                    <button type="button" class="me-pill active" data-filter="all">All</button>
                    <button type="button" class="me-pill" data-filter="upcoming">Upcoming</button>
                    <button type="button" class="me-pill" data-filter="past">Completed</button>
                </div>
            </div>

            <div class="me-grid" id="meGrid">
                <?php foreach ($events as $row):
                    $isUpcoming = $row['_is_upcoming'];
                    $isPrivate = ((int) ($row['is_private'] ?? 0)) === 1;
                    $approvedCount = (int) $row['approved_count'];
                    $pendingCount = (int) $row['pending_count'];
                    $totalTickets = (int) $row['total_tickets'];
                    $remainingTickets = isset($row['remaining_tickets']) ? (int) $row['remaining_tickets'] : max(0, $totalTickets - $approvedCount);
                    $isOnline = (bool) preg_match('#^https?://#i', $row['location'] ?? '');
                    $inviteLink = $joinBaseUrl . urlencode($row['event_code']);
                ?>
                <article class="me-card"
                         data-status="<?php echo $isUpcoming ? 'upcoming' : 'past'; ?>"
                         data-search="<?php echo htmlspecialchars(strtolower($row['event_name'] . ' ' . $row['event_code'] . ' ' . $row['location'])); ?>">
                    <div class="me-cover">
                        <?php if (!empty($row['event_image'])): ?>
                            <img src="../<?php echo htmlspecialchars($row['event_image']); ?>" alt="<?php echo htmlspecialchars($row['event_name']); ?>">
                        <?php else: ?>
                            <div class="me-cover-empty">
                                <i class="fa-regular fa-image"></i>
                                <span>No Cover Banner</span>
                            </div>
                        <?php endif; ?>
                        <div class="me-badges">
                            <span class="me-badge <?php echo $isPrivate ? 'private' : 'public'; ?>">
                                <i class="fa-solid <?php echo $isPrivate ? 'fa-lock' : 'fa-globe'; ?>"></i>
                                <?php echo $isPrivate ? 'Private' : 'Public'; ?>
                            </span>
                            <span class="me-badge <?php echo $isUpcoming ? 'upcoming' : 'past'; ?>">
                                <?php echo $isUpcoming ? 'Upcoming' : 'Completed'; ?>
                            </span>
                        </div>
                    </div>

                    <div class="me-body">
                        <h3 class="me-card-title"><?php echo htmlspecialchars($row['event_name']); ?></h3>
                        <p class="me-card-desc"><?php echo htmlspecialchars($row['description']); ?></p>

                        <div class="me-meta-grid">
                            <div class="me-meta-item">
                                <i class="fa-regular fa-calendar"></i>
                                <span><?php echo date("d/m/Y", strtotime($row['event_date'])); ?></span>
                            </div>
                            <div class="me-meta-item">
                                <i class="fa-regular fa-clock"></i>
                                <span><?php echo htmlspecialchars(date('h:i A', strtotime($row['event_time']))); ?></span>
                            </div>
                            <div class="me-meta-item full">
                                <i class="fa-solid <?php echo $isOnline ? 'fa-video' : 'fa-location-dot'; ?>"></i>
                                <span><?php echo htmlspecialchars($row['location']); ?></span>
                            </div>
                        </div>

                        <div class="me-code-box">
                            <span class="me-code-text"><?php echo htmlspecialchars($row['event_code']); ?></span>
                            <div class="me-copy-btns">
                                <button type="button" class="me-mini-btn" data-copy="<?php echo htmlspecialchars($row['event_code']); ?>">
                                    <i class="fa-regular fa-copy"></i> Code
                                </button>
                                <button type="button" class="me-mini-btn" data-copy="<?php echo htmlspecialchars($inviteLink); ?>">
                                    <i class="fa-solid fa-link"></i> Link
                                </button>
                            </div>
                        </div>

                        <div class="me-ticket-row">
                            <span>
                                <i class="fa-solid fa-ticket" style="color:#0B462B;"></i>
                                <?php echo $approvedCount; ?> / <?php echo $totalTickets; ?> Joined (<?php echo $remainingTickets; ?> left)
                            </span>
                            <?php if ($pendingCount > 0): ?>
                                <span class="me-pending-pill">
                                    <i class="fa-solid fa-hourglass-half"></i> <?php echo $pendingCount; ?> Pending
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="me-actions">
                            <a href="../events/view_participants.php?event_code=<?php echo urlencode($row['event_code']); ?>" class="me-btn me-btn-primary">
                                <i class="fa-solid fa-users"></i> Participants
                            </a>
                            <a href="../events/edit_event.php?id=<?php echo (int) $row['event_id']; ?>" class="me-btn me-btn-secondary">
                                <i class="fa-regular fa-pen-to-square"></i> Edit
                            </a>
                            <a href="../tickets/host_ticket_scanner.php" class="me-btn me-btn-outline">
                                <i class="fa-solid fa-qrcode"></i> Scan Entry
                            </a>
                            <form method="POST" class="me-delete-form" data-mm-confirm="Delete this event and all participant records?">
                                <?php echo mm_csrf_field(); ?>
                                <input type="hidden" name="delete_event_id" value="<?php echo (int) $row['event_id']; ?>">
                                <button type="submit" class="me-btn me-btn-danger">
                                    <i class="fa-regular fa-trash-can"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
            <div class="me-empty" id="meNoMatch" style="display: none;">
                <div class="me-empty-icon"><i class="fa-solid fa-magnifying-glass"></i></div>
                <h3>No matching events</h3>
                <p>Try a different keyword or filter tab.</p>
            </div>
        <?php else: ?>
            <div class="me-empty">
                <div class="me-empty-icon"><i class="fa-regular fa-calendar-plus"></i></div>
                <h3>No created events yet</h3>
                <p>Create your first event to share an invite code, manage attendees, and issue QR tickets.</p>
                <a href="../events/create_event.php" class="me-create-btn">
                    <i class="fa-solid fa-plus"></i> Create Your First Event
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    const searchInput = document.getElementById('meSearchInput');
    const filterPills = document.querySelectorAll('.me-pill[data-filter]');
    const cards = Array.from(document.querySelectorAll('.me-card'));
    let activeFilter = 'all';

    function applyFilters() {
        const q = (searchInput ? searchInput.value : '').trim().toLowerCase();
        let visible = 0;
        cards.forEach(card => {
            const status = card.getAttribute('data-status');
            const hay = card.getAttribute('data-search') || '';
            const matchesFilter = activeFilter === 'all' || status === activeFilter;
            const matchesSearch = !q || hay.indexOf(q) !== -1;
            const show = (matchesFilter && matchesSearch);
            card.style.display = show ? '' : 'none';
            if (show) visible++;
        });
        const noMatch = document.getElementById('meNoMatch');
        if (noMatch) {
            noMatch.style.display = (cards.length > 0 && visible === 0) ? 'block' : 'none';
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }

    filterPills.forEach(pill => {
        pill.addEventListener('click', () => {
            activeFilter = pill.getAttribute('data-filter');
            filterPills.forEach(p => p.classList.toggle('active', p === pill));
            applyFilters();
        });
    });

    document.querySelectorAll('.me-mini-btn[data-copy]').forEach(btn => {
        btn.addEventListener('click', () => {
            const val = btn.getAttribute('data-copy');
            if (!val) return;
            const origHtml = btn.innerHTML;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(val).then(() => {
                    btn.innerHTML = '<i class="fa-solid fa-check"></i> Copied';
                    setTimeout(() => { btn.innerHTML = origHtml; }, 1400);
                });
            }
        });
    });
})();
</script>

<?php include '../includes/footer.php'; ?>
