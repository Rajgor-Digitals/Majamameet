<?php
include '../includes/header.php';
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$email = $_SESSION['email'];
$nowTs = time();

// Fetch hosted (created) events with approved guest headcount & pending counts
$gcChk = mysqli_query($conn, "SHOW COLUMNS FROM event_participants LIKE 'guest_count'");
$approvedExpr = ($gcChk && mysqli_num_rows($gcChk) > 0) ? "COALESCE(ep.guest_count, 1)" : "1";
$createdSql = "SELECT e.*,
               COALESCE(SUM(CASE WHEN ep.status = 'approved' AND ep.is_deleted = 0 THEN {$approvedExpr} ELSE 0 END), 0) AS approved_count,
               COALESCE(SUM(CASE WHEN ep.status = 'pending' AND ep.is_deleted = 0 THEN 1 ELSE 0 END), 0) AS pending_count
               FROM events e
               LEFT JOIN event_participants ep ON ep.event_code = e.event_code AND ep.is_deleted = 0
               WHERE e.host_email = ? AND e.is_deleted = 0
               GROUP BY e.event_id
               ORDER BY e.event_date DESC, e.event_time DESC";
$createdStmt = mysqli_prepare($conn, $createdSql);
mysqli_stmt_bind_param($createdStmt, "s", $email);
mysqli_stmt_execute($createdStmt);
$createdRes = mysqli_stmt_get_result($createdStmt);

// Fetch joined events with participant approval status & host name
$joinedSql = "SELECT e.*, ep.status AS join_status, ep.requested_at, u.name AS host_name
              FROM event_participants ep
              JOIN events e ON e.event_code = ep.event_code
              LEFT JOIN users u ON u.email = e.host_email
              WHERE ep.user_email = ? AND ep.is_deleted = 0 AND e.is_deleted = 0
              ORDER BY e.event_date DESC, e.event_time DESC";
$joinedStmt = mysqli_prepare($conn, $joinedSql);
mysqli_stmt_bind_param($joinedStmt, "s", $email);
mysqli_stmt_execute($joinedStmt);
$joinedRes = mysqli_stmt_get_result($joinedStmt);

$historyItems = [];
$hostedCount = 0;
$joinedCount = 0;
$completedCount = 0;
$upcomingCount = 0;

while ($row = mysqli_fetch_assoc($createdRes)) {
    $evTime = !empty($row['event_time']) ? $row['event_time'] : '23:59:59';
    $eventTs = strtotime(trim(($row['event_date'] ?? '') . ' ' . $evTime));
    $isPast = ($eventTs !== false && $eventTs < $nowTs);
    $hostedCount++;
    if ($isPast) {
        $completedCount++;
    } else {
        $upcomingCount++;
    }
    $row['_role'] = 'hosted';
    $row['_is_past'] = $isPast;
    $row['_sort_ts'] = $eventTs ?: 0;
    $historyItems[] = $row;
}

while ($row = mysqli_fetch_assoc($joinedRes)) {
    $evTime = !empty($row['event_time']) ? $row['event_time'] : '23:59:59';
    $eventTs = strtotime(trim(($row['event_date'] ?? '') . ' ' . $evTime));
    $isPast = ($eventTs !== false && $eventTs < $nowTs);
    $joinedCount++;
    if ($isPast && ($row['join_status'] ?? '') === 'approved') {
        $completedCount++;
    } elseif (!$isPast && ($row['join_status'] ?? '') !== 'rejected') {
        $upcomingCount++;
    }
    $row['_role'] = 'joined';
    $row['_is_past'] = $isPast;
    $row['_sort_ts'] = $eventTs ?: 0;
    $historyItems[] = $row;
}

// Sort combined timeline newest/upcoming first
usort($historyItems, function ($a, $b) {
    return $b['_sort_ts'] <=> $a['_sort_ts'];
});

$totalCount = count($historyItems);
?>
<head>
    <title>MajamaMeet | Event History</title>
    <link rel="stylesheet" href="../frontend/SajavatSheet/event_history.css?v=4">
</head>

<div class="eh-page">
    <div class="eh-container">
        <!-- Header -->
        <div class="eh-header">
            <h1>Event History</h1>
            <p>Track your hosted and joined events, attendance outcomes, and past event records in one place.</p>
        </div>

        <!-- Summary Stats -->
        <div class="eh-stats">
            <div class="eh-stat">
                <span class="eh-stat-label">Total Activity</span>
                <strong class="eh-stat-val"><?php echo $totalCount; ?></strong>
            </div>
            <div class="eh-stat">
                <span class="eh-stat-label">Hosted</span>
                <strong class="eh-stat-val green"><?php echo $hostedCount; ?></strong>
            </div>
            <div class="eh-stat">
                <span class="eh-stat-label">Joined</span>
                <strong class="eh-stat-val"><?php echo $joinedCount; ?></strong>
            </div>
            <div class="eh-stat">
                <span class="eh-stat-label">Completed</span>
                <strong class="eh-stat-val muted"><?php echo $completedCount; ?></strong>
            </div>
        </div>

        <!-- Filter & Search Controls -->
        <div class="eh-controls-card">
            <div class="eh-tabs" role="tablist" aria-label="Event history role filter">
                <button type="button" class="eh-tab active" data-role="all" role="tab" aria-selected="true">
                    All <span class="eh-tab-badge"><?php echo $totalCount; ?></span>
                </button>
                <button type="button" class="eh-tab" data-role="hosted" role="tab" aria-selected="false">
                    Hosted <span class="eh-tab-badge"><?php echo $hostedCount; ?></span>
                </button>
                <button type="button" class="eh-tab" data-role="joined" role="tab" aria-selected="false">
                    Joined <span class="eh-tab-badge"><?php echo $joinedCount; ?></span>
                </button>
            </div>

            <div class="eh-search-row">
                <div class="eh-search-wrap">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="ehSearchInput" class="eh-search-input" placeholder="Search by event name, location, or code...">
                </div>

                <div class="eh-time-pills" role="group" aria-label="Timeframe filter">
                    <button type="button" class="eh-pill active" data-time="all">All Time</button>
                    <button type="button" class="eh-pill" data-time="upcoming">Upcoming (<?php echo $upcomingCount; ?>)</button>
                    <button type="button" class="eh-pill" data-time="past">Past (<?php echo $completedCount; ?>)</button>
                </div>
            </div>
        </div>

        <!-- History Cards Grid -->
        <?php if ($totalCount > 0): ?>
            <div class="eh-grid" id="ehGrid">
                <?php foreach ($historyItems as $item):
                    $role = $item['_role'];
                    $isPast = $item['_is_past'];
                    $timeState = $isPast ? 'past' : 'upcoming';
                    $joinStatus = strtolower(trim($item['join_status'] ?? 'approved'));
                    $eventDateFormatted = !empty($item['event_date']) ? date('d/m/Y', strtotime($item['event_date'])) : 'TBD';
                    $eventTimeFormatted = !empty($item['event_time']) ? date('h:i A', strtotime($item['event_time'])) : 'TBD';
                    $searchHaystack = strtolower(
                        ($item['event_name'] ?? '') . ' ' .
                        ($item['location'] ?? '') . ' ' .
                        ($item['event_code'] ?? '')
                    );
                ?>
                    <article class="eh-card <?php echo $isPast ? 'is-past' : ''; ?>"
                        data-role="<?php echo htmlspecialchars($role); ?>"
                        data-time="<?php echo htmlspecialchars($timeState); ?>"
                        data-search="<?php echo htmlspecialchars($searchHaystack); ?>">

                        <div class="eh-card-top">
                            <div class="eh-badges">
                                <?php if ($role === 'hosted'): ?>
                                    <span class="eh-badge role-hosted"><i class="fa-solid fa-crown"></i> Hosted</span>
                                <?php else: ?>
                                    <span class="eh-badge role-joined"><i class="fa-solid fa-ticket"></i> Joined</span>
                                <?php endif; ?>

                                <?php if ($isPast): ?>
                                    <span class="eh-badge state-past"><i class="fa-regular fa-circle-check"></i> Completed</span>
                                <?php else: ?>
                                    <span class="eh-badge state-upcoming"><i class="fa-regular fa-clock"></i> Upcoming</span>
                                <?php endif; ?>

                                <?php if ($role === 'hosted'): ?>
                                    <?php if (!empty($item['is_private'])): ?>
                                        <span class="eh-badge privacy"><i class="fa-solid fa-lock"></i> Private</span>
                                    <?php else: ?>
                                        <span class="eh-badge privacy"><i class="fa-solid fa-globe"></i> Public</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php if ($joinStatus === 'approved'): ?>
                                        <span class="eh-badge status-approved">Approved</span>
                                    <?php elseif ($joinStatus === 'pending'): ?>
                                        <span class="eh-badge status-pending">Pending</span>
                                    <?php else: ?>
                                        <span class="eh-badge status-declined">Declined</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <h3 class="eh-card-title"><?php echo htmlspecialchars($item['event_name']); ?></h3>

                        <div class="eh-meta">
                            <span><i class="fa-regular fa-calendar"></i> <?php echo htmlspecialchars($eventDateFormatted); ?></span>
                            <span><i class="fa-regular fa-clock"></i> <?php echo htmlspecialchars($eventTimeFormatted); ?></span>
                            <span><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($item['location'] ?: 'Online / TBD'); ?></span>
                            <span><i class="fa-solid fa-key"></i> <?php echo htmlspecialchars($item['event_code']); ?></span>
                        </div>

                        <?php if (!empty($item['description'])): ?>
                            <p class="eh-desc"><?php echo htmlspecialchars($item['description']); ?></p>
                        <?php endif; ?>

                        <div class="eh-card-footer">
                            <?php if ($role === 'hosted'): ?>
                                <div class="eh-host-summary">
                                    <span><strong><?php echo (int) ($item['approved_count'] ?? 0); ?></strong> Approved</span>
                                    <?php if ((int) ($item['pending_count'] ?? 0) > 0): ?>
                                        <span class="eh-pending-dot"><strong><?php echo (int) $item['pending_count']; ?></strong> Pending</span>
                                    <?php endif; ?>
                                    <span><strong><?php echo (int) ($item['total_tickets'] ?? 0); ?></strong> Cap</span>
                                </div>
                                <div class="eh-actions">
                                    <a href="view_participants.php?event_code=<?php echo urlencode($item['event_code']); ?>" class="eh-btn primary">
                                        <i class="fa-solid fa-users"></i> Participants
                                    </a>
                                    <?php if (!$isPast): ?>
                                        <a href="edit_event.php?id=<?php echo (int) $item['event_id']; ?>" class="eh-btn outline">
                                            <i class="fa-regular fa-pen-to-square"></i> Edit
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="eh-host-summary">
                                    <span>Host: <strong><?php echo htmlspecialchars($item['host_email']); ?></strong></span>
                                </div>
                                <div class="eh-actions">
                                    <?php if ($joinStatus === 'approved'): ?>
                                        <a href="../tickets/ticket.php?event_code=<?php echo urlencode($item['event_code']); ?>" class="eh-btn primary">
                                            <i class="fa-solid fa-qrcode"></i> View Ticket
                                        </a>
                                    <?php else: ?>
                                        <a href="joined_events.php" class="eh-btn outline">
                                            <i class="fa-solid fa-circle-info"></i> View Status
                                        </a>
                                    <?php endif; ?>
                                    <button type="button" class="eh-btn outline eh-copy-code" data-code="<?php echo htmlspecialchars($item['event_code']); ?>">
                                        <i class="fa-regular fa-copy"></i> Copy Code
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div class="eh-empty" id="ehNoMatch" style="display: none;">
                <div class="eh-empty-icon"><i class="fa-solid fa-filter-circle-xmark"></i></div>
                <h3>No matching events found</h3>
                <p>Try adjusting your search query or switching between All, Hosted, and Joined filters.</p>
            </div>
        <?php else: ?>
            <div class="eh-empty">
                <div class="eh-empty-icon"><i class="fa-regular fa-calendar-xmark"></i></div>
                <h3>No event history yet</h3>
                <p>Events you host or join will appear here with attendance details and quick actions.</p>
                <div class="eh-empty-cta">
                    <a href="create_event.php" class="eh-btn primary"><i class="fa-solid fa-plus"></i> Create Event</a>
                    <a href="event_search.php" class="eh-btn outline"><i class="fa-solid fa-magnifying-glass"></i> Explore Events</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    const cards = Array.from(document.querySelectorAll('.eh-card'));
    const roleTabs = Array.from(document.querySelectorAll('.eh-tab'));
    const timePills = Array.from(document.querySelectorAll('.eh-pill'));
    const searchInput = document.getElementById('ehSearchInput');
    const gridEl = document.getElementById('ehGrid');
    const noMatchEl = document.getElementById('ehNoMatch');

    let activeRole = 'all';
    let activeTime = 'all';

    function replaySwitch(el) {
        if (!el) return;
        el.classList.remove('is-switching');
        void el.offsetWidth;
        el.classList.add('is-switching');
    }

    function applyFilters(shouldAnimate) {
        const q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        let visibleCount = 0;

        cards.forEach(card => {
            const matchesRole = activeRole === 'all' || card.getAttribute('data-role') === activeRole;
            const matchesTime = activeTime === 'all' || card.getAttribute('data-time') === activeTime;
            const matchesSearch = !q || (card.getAttribute('data-search') || '').indexOf(q) !== -1;

            const show = matchesRole && matchesTime && matchesSearch;
            card.style.display = show ? '' : 'none';
            if (show) visibleCount++;
        });

        if (noMatchEl) {
            const showEmpty = visibleCount === 0;
            noMatchEl.style.display = showEmpty ? 'block' : 'none';
            if (showEmpty && shouldAnimate) replaySwitch(noMatchEl);
        }

        if (shouldAnimate && visibleCount > 0) {
            replaySwitch(gridEl);
        }
    }

    roleTabs.forEach(tab => {
        tab.addEventListener('click', function () {
            const nextRole = tab.getAttribute('data-role') || 'all';
            if (nextRole === activeRole) return;
            activeRole = nextRole;
            roleTabs.forEach(t => {
                const isActive = t === tab;
                t.classList.toggle('active', isActive);
                t.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });
            applyFilters(true);
        });
    });

    timePills.forEach(pill => {
        pill.addEventListener('click', function () {
            const nextTime = pill.getAttribute('data-time') || 'all';
            if (nextTime === activeTime) return;
            activeTime = nextTime;
            timePills.forEach(p => p.classList.toggle('active', p === pill));
            applyFilters(true);
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            applyFilters(false);
        });
    }

    document.querySelectorAll('.eh-copy-code').forEach(btn => {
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
})();
</script>

<?php include '../includes/footer.php'; ?>
