<?php
include '../includes/header.php';
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_email = $_SESSION['email'];

$sql = "SELECT e.event_name, e.event_code, e.host_email, e.event_date, e.event_time,
               e.location, e.description, e.is_private,
               u.name AS host_name,
               ep.status, ep.ticket_id, ep.requested_at
        FROM event_participants ep
        JOIN events e ON ep.event_code = e.event_code
        LEFT JOIN users u ON u.email = e.host_email
        WHERE ep.user_email = ? AND ep.is_deleted = 0 AND e.is_deleted = 0
        ORDER BY e.event_date DESC, ep.requested_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $user_email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$events = [];
$approvedCount = 0;
$pendingCount = 0;
$upcomingCount = 0;
$nowTs = time();

while ($row = mysqli_fetch_assoc($result)) {
    $st = strtolower(trim($row['status'] ?? 'approved'));
    if ($st === 'approved' || $st === '') {
        $approvedCount++;
        $st = 'approved';
    } elseif ($st === 'pending') {
        $pendingCount++;
    }
    $row['_status'] = $st;

    $dtStr = trim(($row['event_date'] ?? '') . ' ' . ($row['event_time'] ?? '23:59:59'));
    $eventTs = strtotime($dtStr);
    if ($eventTs !== false && $eventTs >= $nowTs) {
        $upcomingCount++;
    }
    $row['_event_ts'] = $eventTs ?: 0;
    $events[] = $row;
}
?>
<head>
    <title>MajamaMeet | My Events</title>
    <link rel="stylesheet" href="../frontend/SajavatSheet/joined_events.css?v=5">
</head>

<div class="me-page">
    <div class="me-container">
        <!-- Header -->
        <div class="me-header">
            <h1>My Events</h1>
            <p>Track your registered events, approval statuses, live countdowns, and digital entry passes.</p>
        </div>

        <!-- Summary Stats -->
        <div class="me-stats">
            <div class="me-stat">
                <span class="me-stat-label">Total Events</span>
                <strong class="me-stat-val"><?php echo count($events); ?></strong>
            </div>
            <div class="me-stat">
                <span class="me-stat-label">Approved</span>
                <strong class="me-stat-val green"><?php echo $approvedCount; ?></strong>
            </div>
            <div class="me-stat">
                <span class="me-stat-label">Pending</span>
                <strong class="me-stat-val amber"><?php echo $pendingCount; ?></strong>
            </div>
            <div class="me-stat">
                <span class="me-stat-label">Upcoming</span>
                <strong class="me-stat-val"><?php echo $upcomingCount; ?></strong>
            </div>
        </div>

        <?php if (!empty($events)): ?>
            <!-- Filter & Search Controls -->
            <div class="me-controls">
                <div class="me-tabs" role="tablist" aria-label="Filter my events">
                    <button type="button" class="me-tab active" data-filter="all" role="tab" aria-selected="true">
                        All <span class="me-tab-badge"><?php echo count($events); ?></span>
                    </button>
                    <button type="button" class="me-tab" data-filter="approved" role="tab" aria-selected="false">
                        Approved <span class="me-tab-badge"><?php echo $approvedCount; ?></span>
                    </button>
                    <button type="button" class="me-tab" data-filter="pending" role="tab" aria-selected="false">
                        Pending <span class="me-tab-badge amber"><?php echo $pendingCount; ?></span>
                    </button>
                </div>

                <div class="me-search-wrap">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="meSearchInput" class="me-search-input" placeholder="Search by event name, venue, host, or code...">
                </div>
            </div>

            <!-- Event Cards Grid -->
            <div class="me-grid" id="meGrid">
                <?php foreach ($events as $index => $row):
                    $st = $row['_status'];
                    $isPrivate = !empty($row['is_private']);
                    $hostDisplay = !empty($row['host_name']) ? $row['host_name'] : $row['host_email'];
                    $dateFormatted = !empty($row['event_date']) ? date("d/m/Y", strtotime($row['event_date'])) : 'TBD';
                    $timeFormatted = !empty($row['event_time']) ? date("h:i A", strtotime($row['event_time'])) : 'TBD';
                    $isoTarget = trim(($row['event_date'] ?? '') . 'T' . (!empty($row['event_time']) ? $row['event_time'] : '00:00:00'));
                    $searchHaystack = strtolower(
                        ($row['event_name'] ?? '') . ' ' .
                        ($row['location'] ?? '') . ' ' .
                        $hostDisplay . ' ' .
                        ($row['event_code'] ?? '')
                    );
                ?>
                    <article class="me-card status-<?php echo htmlspecialchars($st); ?>"
                        data-status="<?php echo htmlspecialchars($st); ?>"
                        data-search="<?php echo htmlspecialchars($searchHaystack); ?>">

                        <div class="me-card-top">
                            <div class="me-badges">
                                <?php if ($st === 'approved'): ?>
                                    <span class="me-badge approved"><i class="fa-solid fa-circle-check"></i> Approved</span>
                                <?php elseif ($st === 'pending'): ?>
                                    <span class="me-badge pending"><i class="fa-solid fa-hourglass-half"></i> Pending Approval</span>
                                <?php else: ?>
                                    <span class="me-badge rejected"><i class="fa-solid fa-ban"></i> Declined</span>
                                <?php endif; ?>

                                <span class="me-badge privacy">
                                    <?php echo $isPrivate ? '<i class="fa-solid fa-lock"></i> Private' : '<i class="fa-solid fa-globe"></i> Public'; ?>
                                </span>
                            </div>

                            <span class="me-countdown" data-target="<?php echo htmlspecialchars($isoTarget); ?>">
                                <i class="fa-regular fa-clock"></i> <span>--</span>
                            </span>
                        </div>

                        <h2 class="me-card-title"><?php echo htmlspecialchars($row['event_name']); ?></h2>

                        <div class="me-meta">
                            <span><i class="fa-regular fa-calendar"></i> <?php echo htmlspecialchars($dateFormatted); ?></span>
                            <span><i class="fa-regular fa-clock"></i> <?php echo htmlspecialchars($timeFormatted); ?></span>
                            <span><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($row['location'] ?: 'Online / TBD'); ?></span>
                            <span><i class="fa-solid fa-user-tie"></i> <?php echo htmlspecialchars($hostDisplay); ?></span>
                        </div>

                        <?php if (!empty($row['description'])): ?>
                            <p class="me-desc"><?php echo htmlspecialchars($row['description']); ?></p>
                        <?php endif; ?>

                        <div class="me-codes-strip">
                            <span>Code: <strong><?php echo htmlspecialchars($row['event_code']); ?></strong></span>
                            <?php if ($st === 'approved' && !empty($row['ticket_id'])): ?>
                                <span>Ticket: <strong><?php echo htmlspecialchars($row['ticket_id']); ?></strong></span>
                            <?php elseif (!empty($row['requested_at'])): ?>
                                <span>Requested: <strong><?php echo date("d/m/Y", strtotime($row['requested_at'])); ?></strong></span>
                            <?php endif; ?>
                        </div>

                        <div class="me-actions">
                            <?php if ($st === 'approved'): ?>
                                <a href="../tickets/ticket.php?event_code=<?php echo urlencode($row['event_code']); ?>" class="me-btn primary">
                                    <i class="fa-solid fa-qrcode"></i> View Entry Pass
                                </a>
                                <button type="button" class="me-btn outline me-copy-code" data-code="<?php echo htmlspecialchars($row['event_code']); ?>">
                                    <i class="fa-regular fa-copy"></i> Copy Code
                                </button>
                            <?php elseif ($st === 'pending'): ?>
                                <a href="event_search.php?code=<?php echo urlencode($row['event_code']); ?>" class="me-btn outline">
                                    <i class="fa-solid fa-eye"></i> Event Details
                                </a>
                                <form method="POST" action="../BackendFiles/cancel_request.php" data-mm-confirm="Cancel your join request?" data-mm-pending="Cancelling...">
                                    <?php echo mm_csrf_field(); ?>
                                    <input type="hidden" name="event_code" value="<?php echo htmlspecialchars($row['event_code']); ?>">
                                    <input type="hidden" name="redirect" value="joined">
                                    <button type="submit" class="me-btn danger">
                                        <i class="fa-solid fa-xmark"></i> Cancel Request
                                    </button>
                                </form>
                            <?php else: ?>
                                <a href="event_search.php" class="me-btn outline">
                                    <i class="fa-solid fa-magnifying-glass"></i> Find Other Events
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div class="me-empty" id="meNoMatch" style="display: none;">
                <div class="me-empty-icon"><i class="fa-solid fa-filter-circle-xmark"></i></div>
                <h3>No matching events found</h3>
                <p>Try clearing your search or switching status filters.</p>
            </div>
        <?php else: ?>
            <div class="me-empty">
                <div class="me-empty-icon"><i class="fa-regular fa-calendar-plus"></i></div>
                <h3>You haven't joined any events yet</h3>
                <p>Enter an invite code or link on the Join Event page to register and receive your digital pass.</p>
                <div class="me-empty-actions">
                    <a href="event_search.php" class="me-btn primary">
                        <i class="fa-solid fa-magnifying-glass"></i> Join an Event
                    </a>
                    <a href="create_event.php" class="me-btn outline">
                        <i class="fa-solid fa-calendar-plus"></i> Host an Event
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    const cards = Array.from(document.querySelectorAll('.me-card'));
    const tabs = Array.from(document.querySelectorAll('.me-tab'));
    const searchInput = document.getElementById('meSearchInput');
    const noMatchEl = document.getElementById('meNoMatch');
    let activeFilter = 'all';

    function applyFilters() {
        const q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        let visible = 0;

        cards.forEach(card => {
            const matchStatus = activeFilter === 'all' || card.getAttribute('data-status') === activeFilter;
            const matchSearch = !q || (card.getAttribute('data-search') || '').indexOf(q) !== -1;
            const show = matchStatus && matchSearch;
            card.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        if (noMatchEl) {
            noMatchEl.style.display = visible === 0 ? 'block' : 'none';
        }
    }

    tabs.forEach(tab => {
        tab.addEventListener('click', function () {
            activeFilter = tab.getAttribute('data-filter') || 'all';
            tabs.forEach(t => {
                const isActive = t === tab;
                t.classList.toggle('active', isActive);
                t.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });
            applyFilters();
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }

    document.querySelectorAll('.me-copy-code').forEach(btn => {
        btn.addEventListener('click', function () {
            const code = btn.getAttribute('data-code');
            if (!code || !navigator.clipboard) return;
            const orig = btn.innerHTML;
            navigator.clipboard.writeText(code).then(() => {
                btn.innerHTML = '<i class="fa-solid fa-check"></i> Copied';
                setTimeout(() => { btn.innerHTML = orig; }, 1500);
            });
        });
    });

    // Live Countdowns
    const countdownEls = Array.from(document.querySelectorAll('.me-countdown'));
    function updateCountdowns() {
        const now = Date.now();
        countdownEls.forEach(el => {
            const targetStr = el.getAttribute('data-target');
            const targetTs = targetStr ? new Date(targetStr).getTime() : NaN;
            const span = el.querySelector('span');
            if (!span || Number.isNaN(targetTs)) return;

            const diff = targetTs - now;
            if (diff <= 0) {
                span.textContent = 'Event Started';
                el.classList.add('started');
            } else {
                const days = Math.floor(diff / 86400000);
                const hours = Math.floor((diff % 86400000) / 3600000);
                const mins = Math.floor((diff % 3600000) / 60000);
                const secs = Math.floor((diff % 60000) / 1000);
                span.textContent = days > 0 ? `${days}d ${hours}h ${mins}m` : `${hours}h ${mins}m ${secs}s`;
            }
        });
    }

    if (countdownEls.length > 0) {
        updateCountdowns();
        setInterval(updateCountdowns, 1000);
    }
})();
</script>

<?php include '../includes/footer.php'; ?>
