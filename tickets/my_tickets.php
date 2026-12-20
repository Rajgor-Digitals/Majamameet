<?php
require_once '../includes/security.php';
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

include '../includes/header.php';

$user_email = $_SESSION['email'];
$nowTs = time();

// Fetch all tickets/registrations for this user safely with prepared statement
$gcCheck = mysqli_query($conn, "SHOW COLUMNS FROM event_participants LIKE 'guest_count'");
$guestSelect = ($gcCheck && mysqli_num_rows($gcCheck) > 0) ? ", COALESCE(ep.guest_count, 1) AS guest_count" : ", 1 AS guest_count";

$sql = "SELECT e.event_name, e.event_code, e.host_email, e.event_date, e.event_time,
               e.location, e.is_private,
               u.name AS host_name,
               ep.ticket_id, ep.status, ep.requested_at{$guestSelect}
        FROM event_participants ep
        JOIN events e ON ep.event_code = e.event_code
        LEFT JOIN Users u ON u.email = e.host_email
        WHERE ep.user_email = ? AND ep.is_deleted = 0 AND e.is_deleted = 0
        ORDER BY e.event_date DESC, e.event_time DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $user_email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$tickets = [];
$activeCount = 0;
$pendingCount = 0;
$pastCount = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $st = strtolower(trim($row['status'] ?? 'approved'));
    if ($st === '') $st = 'approved';

    $dtStr = trim(($row['event_date'] ?? '') . ' ' . ($row['event_time'] ?? '23:59:59'));
    $eventTs = strtotime($dtStr);
    $isPast = ($eventTs !== false && $eventTs < $nowTs);

    if ($st === 'pending') {
        $pendingCount++;
        $filterBucket = 'pending';
    } elseif ($isPast) {
        $pastCount++;
        $filterBucket = 'past';
    } elseif ($st === 'approved') {
        $activeCount++;
        $filterBucket = 'active';
    } else {
        $filterBucket = 'past';
    }

    $row['_status'] = $st;
    $row['_is_past'] = $isPast;
    $row['_bucket'] = $filterBucket;
    $tickets[] = $row;
}
?>
<head>
    <title>MajamaMeet | My Tickets</title>
    <link rel="stylesheet" href="../frontend/SajavatSheet/my_ticket.css?v=4">
</head>

<div class="mt-page">
    <div class="mt-container">
        <!-- Header -->
        <div class="mt-header">
            <h1>My Tickets</h1>
            <p>Access your confirmed digital entry passes, ticket IDs, and event gate details.</p>
        </div>

        <!-- Summary Stats -->
        <div class="mt-stats">
            <div class="mt-stat">
                <span class="mt-stat-label">Total Passes</span>
                <strong class="mt-stat-val"><?php echo count($tickets); ?></strong>
            </div>
            <div class="mt-stat">
                <span class="mt-stat-label">Active (Upcoming)</span>
                <strong class="mt-stat-val green"><?php echo $activeCount; ?></strong>
            </div>
            <div class="mt-stat">
                <span class="mt-stat-label">Pending</span>
                <strong class="mt-stat-val amber"><?php echo $pendingCount; ?></strong>
            </div>
            <div class="mt-stat">
                <span class="mt-stat-label">Completed</span>
                <strong class="mt-stat-val muted"><?php echo $pastCount; ?></strong>
            </div>
        </div>

        <?php if (!empty($tickets)): ?>
            <!-- Filter & Search Controls -->
            <div class="mt-controls">
                <div class="mt-tabs" role="tablist" aria-label="Ticket filter">
                    <button type="button" class="mt-tab active" data-bucket="all" role="tab" aria-selected="true">
                        All <span class="mt-tab-badge"><?php echo count($tickets); ?></span>
                    </button>
                    <button type="button" class="mt-tab" data-bucket="active" role="tab" aria-selected="false">
                        Active <span class="mt-tab-badge"><?php echo $activeCount; ?></span>
                    </button>
                    <button type="button" class="mt-tab" data-bucket="pending" role="tab" aria-selected="false">
                        Pending <span class="mt-tab-badge"><?php echo $pendingCount; ?></span>
                    </button>
                    <button type="button" class="mt-tab" data-bucket="past" role="tab" aria-selected="false">
                        Past <span class="mt-tab-badge"><?php echo $pastCount; ?></span>
                    </button>
                </div>

                <div class="mt-search-wrap">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="mtSearchInput" class="mt-search-input" placeholder="Search by event, venue, ticket ID, or code...">
                </div>
            </div>

            <!-- Tickets Grid -->
            <div class="mt-grid" id="mtGrid">
                <?php foreach ($tickets as $t):
                    $st = $t['_status'];
                    $isPast = $t['_is_past'];
                    $bucket = $t['_bucket'];
                    $isPrivate = !empty($t['is_private']);
                    $hostDisplay = !empty($t['host_name']) ? $t['host_name'] : $t['host_email'];
                    $dateFormatted = !empty($t['event_date']) ? date('d/m/Y', strtotime($t['event_date'])) : 'TBD';
                    $timeFormatted = !empty($t['event_time']) ? date('h:i A', strtotime($t['event_time'])) : 'TBD';
                    $ticketId = trim($t['ticket_id'] ?? '');
                    $searchHaystack = strtolower(
                        ($t['event_name'] ?? '') . ' ' .
                        ($t['location'] ?? '') . ' ' .
                        ($t['event_code'] ?? '') . ' ' .
                        $ticketId
                    );
                ?>
                    <article class="mt-card <?php echo $isPast ? 'is-past' : 'status-' . htmlspecialchars($st); ?>"
                        data-bucket="<?php echo htmlspecialchars($bucket); ?>"
                        data-search="<?php echo htmlspecialchars($searchHaystack); ?>">

                        <div class="mt-card-top">
                            <div class="mt-badges">
                                <?php if ($st === 'approved' && !$isPast): ?>
                                    <span class="mt-badge active"><i class="fa-solid fa-circle-check"></i> Confirmed Pass</span>
                                <?php elseif ($st === 'approved' && $isPast): ?>
                                    <span class="mt-badge past"><i class="fa-regular fa-calendar-check"></i> Completed</span>
                                <?php elseif ($st === 'pending'): ?>
                                    <span class="mt-badge pending"><i class="fa-solid fa-hourglass-half"></i> Pending Approval</span>
                                <?php else: ?>
                                    <span class="mt-badge declined"><i class="fa-solid fa-ban"></i> Declined</span>
                                <?php endif; ?>

                                <span class="mt-badge privacy">
                                    <?php echo $isPrivate ? '<i class="fa-solid fa-lock"></i> Private' : '<i class="fa-solid fa-globe"></i> Public'; ?>
                                </span>
                            </div>
                        </div>

                        <h2 class="mt-card-title"><?php echo htmlspecialchars($t['event_name']); ?></h2>

                        <div class="mt-meta">
                            <span><i class="fa-regular fa-calendar"></i> <?php echo htmlspecialchars($dateFormatted); ?></span>
                            <span><i class="fa-regular fa-clock"></i> <?php echo htmlspecialchars($timeFormatted); ?></span>
                            <span><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($t['location'] ?: 'Online / TBD'); ?></span>
                            <span><i class="fa-solid fa-user-tie"></i> <?php echo htmlspecialchars($hostDisplay); ?></span>
                            <?php if ((int) ($t['guest_count'] ?? 1) > 1): ?>
                                <span><i class="fa-solid fa-users"></i> <?php echo (int) $t['guest_count']; ?> Guests (Group Pass)</span>
                            <?php endif; ?>
                        </div>

                        <div class="mt-stub-strip">
                            <div>
                                <small>Ticket ID</small>
                                <strong><?php echo $ticketId !== '' ? htmlspecialchars($ticketId) : 'Pending Issuance'; ?></strong>
                            </div>
                            <div>
                                <small>Event Code</small>
                                <strong><?php echo htmlspecialchars(strtoupper($t['event_code'])); ?></strong>
                            </div>
                        </div>

                        <div class="mt-actions">
                            <?php if ($st === 'approved'): ?>
                                <a href="../tickets/ticket.php?event_code=<?php echo urlencode($t['event_code']); ?>" class="mt-btn primary">
                                    <i class="fa-solid fa-qrcode"></i> View &amp; Download Pass
                                </a>
                                <?php if ($ticketId !== ''): ?>
                                    <button type="button" class="mt-btn outline mt-copy-id" data-id="<?php echo htmlspecialchars($ticketId); ?>">
                                        <i class="fa-regular fa-copy"></i> Copy ID
                                    </button>
                                <?php endif; ?>
                            <?php elseif ($st === 'pending'): ?>
                                <a href="../events/event_search.php?code=<?php echo urlencode($t['event_code']); ?>" class="mt-btn outline">
                                    <i class="fa-solid fa-eye"></i> View Registration
                                </a>
                            <?php else: ?>
                                <a href="../events/event_search.php" class="mt-btn outline">
                                    <i class="fa-solid fa-magnifying-glass"></i> Explore Events
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div class="mt-empty" id="mtNoMatch" style="display: none;">
                <div class="mt-empty-icon"><i class="fa-solid fa-filter-circle-xmark"></i></div>
                <h3>No matching tickets found</h3>
                <p>Try adjusting your search or switching between All, Active, and Past tabs.</p>
            </div>
        <?php else: ?>
            <div class="mt-empty">
                <div class="mt-empty-icon"><i class="fa-solid fa-ticket"></i></div>
                <h3>No tickets yet</h3>
                <p>Join an event using an invite code or link to receive your scannable digital entry pass.</p>
                <div class="mt-empty-actions">
                    <a href="../events/event_search.php" class="mt-btn primary">
                        <i class="fa-solid fa-magnifying-glass"></i> Join an Event
                    </a>
                    <a href="../events/create_event.php" class="mt-btn outline">
                        <i class="fa-solid fa-calendar-plus"></i> Host an Event
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    const cards = Array.from(document.querySelectorAll('.mt-card'));
    const tabs = Array.from(document.querySelectorAll('.mt-tab'));
    const searchInput = document.getElementById('mtSearchInput');
    const noMatchEl = document.getElementById('mtNoMatch');
    let activeBucket = 'all';

    function applyFilters() {
        const q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        let visible = 0;

        cards.forEach(card => {
            const matchBucket = activeBucket === 'all' || card.getAttribute('data-bucket') === activeBucket;
            const matchSearch = !q || (card.getAttribute('data-search') || '').indexOf(q) !== -1;
            const show = matchBucket && matchSearch;
            card.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        if (noMatchEl) {
            noMatchEl.style.display = visible === 0 ? 'block' : 'none';
        }
    }

    tabs.forEach(tab => {
        tab.addEventListener('click', function () {
            activeBucket = tab.getAttribute('data-bucket') || 'all';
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

    document.querySelectorAll('.mt-copy-id').forEach(btn => {
        btn.addEventListener('click', function () {
            const tid = btn.getAttribute('data-id');
            if (!tid || !navigator.clipboard) return;
            const orig = btn.innerHTML;
            navigator.clipboard.writeText(tid).then(() => {
                btn.innerHTML = '<i class="fa-solid fa-check"></i> Copied';
                setTimeout(() => { btn.innerHTML = orig; }, 1500);
            });
        });
    });
})();
</script>

<?php include '../includes/footer.php'; ?>
