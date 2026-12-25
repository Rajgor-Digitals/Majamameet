<?php
include '../includes/header.php';
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$event_details = null;
$participants = [];
$pending_participants = [];
$host_name = "";
$error = "";
$remaining_tickets = null;
$event_code = "";
$host_email = $_SESSION['email'];

// Fetch host's created events for quick dropdown selection
$hostEvents = [];
$heSql = "SELECT event_code, event_name, event_date FROM events WHERE host_email = ? AND is_deleted = 0 ORDER BY event_date DESC, event_time DESC";
$heStmt = mysqli_prepare($conn, $heSql);
mysqli_stmt_bind_param($heStmt, "s", $host_email);
mysqli_stmt_execute($heStmt);
$heRes = mysqli_stmt_get_result($heStmt);
while ($heRow = mysqli_fetch_assoc($heRes)) {
    $hostEvents[] = $heRow;
}

if (isset($_GET['search']) && !empty($_GET['event_code'])) {
    $event_code = trim($_GET['event_code']);
} elseif (!empty($_GET['selected_event_code'])) {
    $event_code = trim($_GET['selected_event_code']);
} elseif (!empty($_GET['event_code'])) {
    $event_code = trim($_GET['event_code']);
}

if ($event_code) {
    $sql = "SELECT * FROM events WHERE event_code = ? AND host_email = ? AND is_deleted = 0";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $event_code, $host_email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $event_details = mysqli_fetch_assoc($result);

        $host_sql = "SELECT name FROM users WHERE email = ?";
        $stmt_host = mysqli_prepare($conn, $host_sql);
        mysqli_stmt_bind_param($stmt_host, "s", $host_email);
        mysqli_stmt_execute($stmt_host);
        $result_host = mysqli_stmt_get_result($stmt_host);
        $host_row = mysqli_fetch_assoc($result_host);
        $host_name = $host_row ? $host_row['name'] : $host_email;

        // Fetch Approved Participants
        $part_sql = "SELECT name, user_email, status, COALESCE(guest_count, 1) AS guest_count, family_members FROM event_participants WHERE event_code = ? AND status = 'approved' AND is_deleted = 0";
        $stmt_part = mysqli_prepare($conn, $part_sql);
        mysqli_stmt_bind_param($stmt_part, "s", $event_code);
        mysqli_stmt_execute($stmt_part);
        $result_part = mysqli_stmt_get_result($stmt_part);
        while ($row = mysqli_fetch_assoc($result_part)) {
            $participants[] = $row;
        }

        // Fetch Pending Requests
        $pending_sql = "SELECT name, user_email, status, requested_at, COALESCE(guest_count, 1) AS guest_count, family_members FROM event_participants WHERE event_code = ? AND status = 'pending' AND is_deleted = 0";
        $stmt_pending = mysqli_prepare($conn, $pending_sql);
        mysqli_stmt_bind_param($stmt_pending, "s", $event_code);
        mysqli_stmt_execute($stmt_pending);
        $result_pending = mysqli_stmt_get_result($stmt_pending);
        while ($row_p = mysqli_fetch_assoc($result_pending)) {
            $pending_participants[] = $row_p;
        }

        $remaining_tickets = $event_details['remaining_tickets'];
    } else {
        $error = "You are not the host of this event, or the event code was not found.";
    }
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$baseDir = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/\\');
$inviteUrl = $event_details ? ($scheme . '://' . $host . $baseDir . '/events/event_search.php?code=' . urlencode($event_details['event_code'])) : '';
?>
<head>
    <title>MajamaMeet | View Participants</title>
    <link rel="stylesheet" href="../frontend/SajavatSheet/view_participants.css?v=11">
</head>

<div class="vp-page">
    <div class="vp-container">
        <div class="vp-header">
            <h1>View Participants</h1>
            <p>Select one of your events or enter an event code to approve requests, manage attendees, and export lists.</p>
        </div>

        <!-- Event Picker & Code Lookup -->
        <div class="vp-card vp-picker-card">
            <?php
                $selectedEventLabel = '';
                $selectedEventDate = '';
                foreach ($hostEvents as $he) {
                    if ($event_code === $he['event_code']) {
                        $selectedEventLabel = $he['event_name'];
                        $selectedEventDate = date("d/m/Y", strtotime($he['event_date']));
                        break;
                    }
                }
                $isManualCodeMode = !empty($hostEvents) && ((isset($_GET['search']) && $event_code !== '') || ($event_code !== '' && $selectedEventLabel === ''));
            ?>
            <form method="GET" class="vp-picker-grid <?php echo !empty($hostEvents) ? 'has-events' : ''; ?> <?php echo $isManualCodeMode ? 'mode-code' : ''; ?>" id="vpPickerForm">
                <?php if (!empty($hostEvents)): ?>
                    <div class="vp-picker-mode-tabs" id="vpPickerModeTabs" role="tablist" aria-label="Event lookup method">
                        <button type="button" class="vp-picker-mode-btn <?php echo !$isManualCodeMode ? 'active' : ''; ?>" data-mode="select" role="tab" aria-selected="<?php echo !$isManualCodeMode ? 'true' : 'false'; ?>">
                            <i class="fa-solid fa-list-ul"></i> Select Event
                        </button>
                        <button type="button" class="vp-picker-mode-btn <?php echo $isManualCodeMode ? 'active' : ''; ?>" data-mode="code" role="tab" aria-selected="<?php echo $isManualCodeMode ? 'true' : 'false'; ?>">
                            <i class="fa-solid fa-key"></i> Enter 12-Digit Code
                        </button>
                    </div>
                <?php endif; ?>

                <div class="vp-field vp-select-field">
                    <label for="vpEventDropdownBtn">Quick Select Your Event</label>
                    <input type="hidden" id="selected_event_code" name="selected_event_code" value="<?php echo htmlspecialchars($event_code); ?>">
                    <div class="vp-dropdown" id="vpEventDropdown">
                        <button type="button" class="vp-dd-trigger" id="vpEventDropdownBtn" aria-haspopup="listbox" aria-expanded="false">
                            <span class="vp-dd-value <?php echo $selectedEventLabel === '' ? 'is-placeholder' : ''; ?>">
                                <?php if ($selectedEventLabel !== ''): ?>
                                    <span class="vp-dd-text"><?php echo htmlspecialchars($selectedEventLabel); ?></span>
                                    <span class="vp-dd-date-pill"><?php echo htmlspecialchars($selectedEventDate); ?></span>
                                <?php else: ?>
                                    <span class="vp-dd-text">Choose an event</span>
                                <?php endif; ?>
                            </span>
                            <i class="fa-solid fa-chevron-down vp-dd-arrow" aria-hidden="true"></i>
                        </button>
                        <div class="vp-dd-menu" id="vpEventDropdownMenu" role="listbox" aria-label="Hosted Events">
                            <?php if (!empty($hostEvents)): ?>
                                <?php foreach ($hostEvents as $he):
                                    $isSel = ($event_code === $he['event_code']);
                                    $heDate = date("d/m/Y", strtotime($he['event_date']));
                                ?>
                                    <button type="button"
                                        class="vp-dd-option <?php echo $isSel ? 'is-selected' : ''; ?>"
                                        role="option"
                                        aria-selected="<?php echo $isSel ? 'true' : 'false'; ?>"
                                        data-value="<?php echo htmlspecialchars($he['event_code']); ?>">
                                        <span class="vp-dd-opt-left">
                                            <i class="fa-solid fa-check vp-dd-check" aria-hidden="true"></i>
                                            <span class="vp-dd-opt-name"><?php echo htmlspecialchars($he['event_name']); ?></span>
                                        </span>
                                        <span class="vp-dd-date-pill"><?php echo htmlspecialchars($heDate); ?></span>
                                    </button>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="vp-dd-empty">No hosted events found yet.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="vp-field vp-code-field">
                    <label for="event_code_input">Or Enter 12-Character Code</label>
                    <input type="text" id="event_code_input" name="event_code" class="vp-input"
                        placeholder="e.g., BGUF1TNCWEMR" maxlength="12"
                        value="<?php echo htmlspecialchars($event_code); ?>">
                </div>

                <button type="submit" name="search" class="vp-search-btn vp-code-submit">
                    <i class="fa-solid fa-magnifying-glass"></i> Load Event
                </button>
            </form>

            <?php if (!empty($error)): ?>
                <div class="vp-error"><i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
        </div>

        <?php if (!$event_details && empty($error)): ?>
            <div class="vp-card vp-welcome-card">
                <div class="vp-welcome-icon"><i class="fa-solid fa-users-viewfinder"></i></div>
                <h3>Select an event to view attendees</h3>
                <p>Choose an event from the dropdown or enter a 12-character event code above.</p>
                <?php if (empty($hostEvents)): ?>
                    <a href="create_event.php" class="vp-search-btn" style="text-decoration:none; display:inline-flex; margin-top:10px;">
                        <i class="fa-solid fa-plus"></i> Create Your First Event
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($event_details): ?>
            <!-- Event Summary & Stats -->
            <div class="vp-card">
                <div class="vp-summary-top">
                    <div>
                        <div class="vp-summary-title-row">
                            <h2><?php echo htmlspecialchars($event_details['event_name']); ?></h2>
                            <?php if ($event_details['is_private']): ?>
                                <span class="vp-badge private"><i class="fa-solid fa-lock"></i> Private</span>
                            <?php else: ?>
                                <span class="vp-badge public"><i class="fa-solid fa-globe"></i> Public</span>
                            <?php endif; ?>
                        </div>
                        <div class="vp-summary-meta">
                            <span><i class="fa-regular fa-calendar"></i> <?php echo date("d/m/Y", strtotime($event_details['event_date'])); ?></span>
                            <span><i class="fa-regular fa-clock"></i> <?php echo htmlspecialchars(date('h:i A', strtotime($event_details['event_time']))); ?></span>
                            <span><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($event_details['location']); ?></span>
                            <span><i class="fa-solid fa-key"></i> <?php echo htmlspecialchars($event_details['event_code']); ?></span>
                        </div>
                    </div>

                    <div class="vp-quick-actions">
                        <button type="button" class="vp-action-link" id="vpCopyInviteBtn" data-link="<?php echo htmlspecialchars($inviteUrl); ?>">
                            <i class="fa-solid fa-link"></i> Copy Invite Link
                        </button>
                        <a href="../events/edit_event.php?id=<?php echo (int) $event_details['event_id']; ?>" class="vp-action-link outline">
                            <i class="fa-regular fa-pen-to-square"></i> Edit Event
                        </a>
                        <a href="../tickets/host_ticket_scanner.php" class="vp-action-link outline">
                            <i class="fa-solid fa-qrcode"></i> Scan Tickets
                        </a>
                    </div>
                </div>

                <div class="vp-stats">
                    <div class="vp-stat">
                        <div class="vp-stat-label">Approved</div>
                        <div class="vp-stat-val green"><?php echo count($participants); ?></div>
                    </div>
                    <div class="vp-stat">
                        <div class="vp-stat-label">Pending Requests</div>
                        <div class="vp-stat-val amber"><?php echo count($pending_participants); ?></div>
                    </div>
                    <div class="vp-stat">
                        <div class="vp-stat-label">Remaining Tickets</div>
                        <div class="vp-stat-val"><?php echo (int) $remaining_tickets; ?></div>
                    </div>
                    <div class="vp-stat">
                        <div class="vp-stat-label">Total Capacity</div>
                        <div class="vp-stat-val"><?php echo (int) $event_details['total_tickets']; ?></div>
                    </div>
                </div>
            </div>

            <!-- Mobile Tab Switcher (hidden on desktop >= 640px) -->
            <?php $defaultMobileTab = !empty($pending_participants) ? 'pending' : 'approved'; ?>
            <div class="vp-mobile-tabs" role="tablist" aria-label="Participant lists">
                <button type="button"
                    class="vp-mobile-tab <?php echo $defaultMobileTab === 'approved' ? 'active' : ''; ?>"
                    data-vp-tab="approved"
                    role="tab"
                    aria-selected="<?php echo $defaultMobileTab === 'approved' ? 'true' : 'false'; ?>">
                    Approved <span class="vp-tab-badge"><?php echo count($participants); ?></span>
                </button>
                <button type="button"
                    class="vp-mobile-tab <?php echo $defaultMobileTab === 'pending' ? 'active' : ''; ?>"
                    data-vp-tab="pending"
                    role="tab"
                    aria-selected="<?php echo $defaultMobileTab === 'pending' ? 'true' : 'false'; ?>">
                    Pending <span class="vp-tab-badge <?php echo count($pending_participants) > 0 ? 'amber' : ''; ?>"><?php echo count($pending_participants); ?></span>
                </button>
            </div>

            <!-- Pending Approval Requests -->
            <?php if (!empty($pending_participants)): ?>
                <div class="vp-card pending-card vp-tab-panel <?php echo $defaultMobileTab === 'pending' ? 'is-mobile-active' : ''; ?>" data-vp-panel="pending">
                    <div class="vp-section-head pending">
                        <h3><i class="fa-solid fa-hourglass-half"></i> Pending Requests (<?php echo count($pending_participants); ?>)</h3>
                        <div class="vp-table-tools">
                            <input type="text" id="vpPendingFilterInput" class="vp-filter-input" placeholder="Search pending name or email...">
                        </div>
                    </div>
                    <div class="vp-table-wrap">
                        <table class="vp-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Requested At</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_participants as $p):
                                    $pInitial = strtoupper(substr(trim($p['name'] ?: 'U'), 0, 1));
                                ?>
                                    <tr class="vp-pending-row"
                                        data-name="<?php echo htmlspecialchars($p['name']); ?>"
                                        data-email="<?php echo htmlspecialchars($p['user_email']); ?>">
                                        <td data-label="Attendee">
                                            <div class="vp-person">
                                                <span class="vp-avatar pending"><?php echo htmlspecialchars($pInitial); ?></span>
                                                <div class="vp-person-info">
                                                    <strong><?php echo htmlspecialchars($p['name']); ?></strong>
                                                    <span class="vp-status-pill pending">Pending<?php echo ((int) ($p['guest_count'] ?? 1) > 1) ? ' &bull; ' . (int) $p['guest_count'] . ' Guests' : ''; ?></span>
                                                    <?php
                                                        $pMembers = !empty($p['family_members']) ? json_decode($p['family_members'], true) : [];
                                                        if (is_array($pMembers) && !empty($pMembers)):
                                                    ?>
                                                        <small style="display:block;color:#4A554A;font-size:0.75rem;margin-top:2px;">Guests: <?php echo htmlspecialchars(implode(', ', $pMembers)); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td data-label="Email">
                                            <a href="mailto:<?php echo htmlspecialchars($p['user_email']); ?>" class="vp-email-link">
                                                <?php echo htmlspecialchars($p['user_email']); ?>
                                            </a>
                                        </td>
                                        <td data-label="Requested"><?php echo date("d/m/Y, g:i A", strtotime($p['requested_at'])); ?></td>
                                        <td data-label="Action">
                                            <div class="vp-btn-group">
                                                <form method="POST" action="../BackendFiles/approve_participant.php">
                                                    <?php echo mm_csrf_field(); ?>
                                                    <input type="hidden" name="event_code" value="<?php echo htmlspecialchars($event_details['event_code']); ?>">
                                                    <input type="hidden" name="user_email" value="<?php echo htmlspecialchars($p['user_email']); ?>">
                                                    <button type="submit" class="vp-btn vp-btn-approve">
                                                        <i class="fa-solid fa-check"></i> Approve
                                                    </button>
                                                </form>
                                                <form method="POST" action="../BackendFiles/reject_participant.php" data-mm-confirm="Reject this request?">
                                                    <?php echo mm_csrf_field(); ?>
                                                    <input type="hidden" name="event_code" value="<?php echo htmlspecialchars($event_details['event_code']); ?>">
                                                    <input type="hidden" name="user_email" value="<?php echo htmlspecialchars($p['user_email']); ?>">
                                                    <button type="submit" class="vp-btn vp-btn-danger">
                                                        <i class="fa-solid fa-xmark"></i> Reject
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <div class="vp-empty" id="vpPendingNoMatch" style="display: none;">No pending requests match your search.</div>
                    </div>
                </div>
            <?php else: ?>
                <div class="vp-card vp-mobile-only-empty vp-tab-panel <?php echo $defaultMobileTab === 'pending' ? 'is-mobile-active' : ''; ?>" data-vp-panel="pending">
                    <div class="vp-empty"><i class="fa-regular fa-circle-check" style="color:#0B462B; margin-right:6px;"></i> No pending approval requests right now.</div>
                </div>
            <?php endif; ?>

            <!-- Approved Participants List -->
            <div class="vp-card vp-tab-panel <?php echo $defaultMobileTab === 'approved' ? 'is-mobile-active' : ''; ?>" data-vp-panel="approved">
                <div class="vp-section-head">
                    <h3><i class="fa-solid fa-users" style="color:#0B462B;"></i> Approved Participants (<?php echo count($participants); ?>)</h3>
                    <?php if (count($participants) > 0): ?>
                        <div class="vp-table-tools">
                            <input type="text" id="vpFilterInput" class="vp-filter-input" placeholder="Search attendee name or email...">
                            <div class="vp-export-group">
                                <button type="button" class="vp-action-link outline" id="vpExportCsvBtn">
                                    <i class="fa-solid fa-file-csv"></i> Export CSV
                                </button>
                                <button type="button" class="vp-action-link outline" id="vpExportPdfBtn">
                                    <i class="fa-solid fa-file-pdf"></i> Export PDF
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (count($participants) > 0): ?>
                    <div class="vp-table-wrap">
                        <table class="vp-table" id="vpApprovedTable">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($participants as $p):
                                    $aInitial = strtoupper(substr(trim($p['name'] ?: 'U'), 0, 1));
                                    $aGuestCount = max(1, (int) ($p['guest_count'] ?? 1));
                                    $aMembersList = !empty($p['family_members']) ? json_decode($p['family_members'], true) : [];
                                    if (!is_array($aMembersList)) $aMembersList = [];
                                    $aMembersList = array_values(array_filter(array_map('trim', $aMembersList), function ($v) { return $v !== ''; }));
                                ?>
                                    <tr class="vp-approved-row"
                                        data-name="<?php echo htmlspecialchars($p['name']); ?>"
                                        data-email="<?php echo htmlspecialchars($p['user_email']); ?>"
                                        data-guests="<?php echo $aGuestCount; ?>"
                                        data-members="<?php echo htmlspecialchars(json_encode($aMembersList, JSON_UNESCAPED_UNICODE)); ?>">
                                        <td data-label="Attendee">
                                            <div class="vp-person">
                                                <span class="vp-avatar"><?php echo htmlspecialchars($aInitial); ?></span>
                                                <div class="vp-person-info">
                                                    <strong><?php echo htmlspecialchars($p['name']); ?></strong>
                                                    <span class="vp-status-pill approved">Approved<?php echo ((int) ($p['guest_count'] ?? 1) > 1) ? ' &bull; ' . (int) $p['guest_count'] . ' Guests' : ''; ?></span>
                                                    <?php
                                                        $aMembers = !empty($p['family_members']) ? json_decode($p['family_members'], true) : [];
                                                        if (is_array($aMembers) && !empty($aMembers)):
                                                    ?>
                                                        <small style="display:block;color:#4A554A;font-size:0.75rem;margin-top:2px;">Guests: <?php echo htmlspecialchars(implode(', ', $aMembers)); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td data-label="Email">
                                            <a href="mailto:<?php echo htmlspecialchars($p['user_email']); ?>" class="vp-email-link">
                                                <?php echo htmlspecialchars($p['user_email']); ?>
                                            </a>
                                        </td>
                                        <td data-label="Action">
                                            <form method="POST" action="../BackendFiles/remove_participant.php"
                                                data-mm-confirm="Are you sure you want to remove this participant?">
                                                <?php echo mm_csrf_field(); ?>
                                                <input type="hidden" name="event_code" value="<?php echo htmlspecialchars($event_details['event_code']); ?>">
                                                <input type="hidden" name="user_email" value="<?php echo htmlspecialchars($p['user_email']); ?>">
                                                <button type="submit" class="vp-btn vp-btn-danger">
                                                    <i class="fa-regular fa-trash-can"></i> Remove
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <div class="vp-empty" id="vpNoMatch" style="display: none;">No approved participants match your search.</div>
                    </div>
                <?php else: ?>
                    <div class="vp-empty">No approved participants have joined this event yet.</div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    const pickerForm = document.getElementById('vpPickerForm');
    const ddWrap = document.getElementById('vpEventDropdown');
    const ddBtn = document.getElementById('vpEventDropdownBtn');
    const ddMenu = document.getElementById('vpEventDropdownMenu');
    const ddHidden = document.getElementById('selected_event_code');
    if (ddWrap && ddBtn && ddMenu && ddHidden && pickerForm) {
        function closeDropdown() {
            ddWrap.classList.remove('is-open');
            ddBtn.setAttribute('aria-expanded', 'false');
        }

        ddBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = ddWrap.classList.toggle('is-open');
            ddBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        ddMenu.querySelectorAll('.vp-dd-option').forEach(opt => {
            opt.addEventListener('click', function () {
                const val = opt.getAttribute('data-value') || '';
                ddHidden.value = val;
                const codeInput = document.getElementById('event_code_input');
                if (codeInput) codeInput.value = val;
                closeDropdown();
                pickerForm.submit();
            });
        });

        document.addEventListener('click', function (e) {
            if (!ddWrap.contains(e.target)) {
                closeDropdown();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeDropdown();
            }
        });
    }

    const modeBtns = Array.from(document.querySelectorAll('.vp-picker-mode-btn'));
    if (pickerForm && modeBtns.length > 0) {
        modeBtns.forEach(btn => {
            btn.addEventListener('click', function () {
                const mode = btn.getAttribute('data-mode');
                const isCode = mode === 'code';
                pickerForm.classList.toggle('mode-code', isCode);
                modeBtns.forEach(b => {
                    const active = b.getAttribute('data-mode') === mode;
                    b.classList.toggle('active', active);
                    b.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                if (isCode) {
                    const input = document.getElementById('event_code_input');
                    if (input) input.focus();
                }
            });
        });
    }

    const mobileTabs = Array.from(document.querySelectorAll('.vp-mobile-tab'));
    const mobilePanels = Array.from(document.querySelectorAll('.vp-tab-panel'));
    if (mobileTabs.length > 0 && mobilePanels.length > 0) {
        mobileTabs.forEach(tab => {
            tab.addEventListener('click', function () {
                const target = tab.getAttribute('data-vp-tab');
                mobileTabs.forEach(t => {
                    const isActive = t.getAttribute('data-vp-tab') === target;
                    t.classList.toggle('active', isActive);
                    t.setAttribute('aria-selected', isActive ? 'true' : 'false');
                });
                mobilePanels.forEach(p => {
                    p.classList.toggle('is-mobile-active', p.getAttribute('data-vp-panel') === target);
                });
            });
        });
    }

    const copyBtn = document.getElementById('vpCopyInviteBtn');
    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            const link = copyBtn.getAttribute('data-link');
            if (!link || !navigator.clipboard) return;
            const orig = copyBtn.innerHTML;
            navigator.clipboard.writeText(link).then(() => {
                copyBtn.innerHTML = '<i class="fa-solid fa-check"></i> Copied!';
                setTimeout(() => { copyBtn.innerHTML = orig; }, 1600);
            });
        });
    }

    function bindParticipantFilter(inputId, rowSelector, noMatchId) {
        const inputEl = document.getElementById(inputId);
        const noMatchEl = document.getElementById(noMatchId);
        const listRows = Array.from(document.querySelectorAll(rowSelector));
        if (!inputEl) return listRows;

        inputEl.addEventListener('input', function () {
            const q = inputEl.value.trim().toLowerCase();
            let visibleCount = 0;
            listRows.forEach(row => {
                const text = ((row.getAttribute('data-name') || '') + ' ' + (row.getAttribute('data-email') || '')).toLowerCase();
                const show = !q || text.indexOf(q) !== -1;
                row.style.display = show ? '' : 'none';
                if (show) visibleCount++;
            });
            if (noMatchEl) {
                noMatchEl.style.display = visibleCount === 0 ? 'block' : 'none';
            }
        });
        return listRows;
    }

    bindParticipantFilter('vpPendingFilterInput', '.vp-pending-row', 'vpPendingNoMatch');
    const rows = bindParticipantFilter('vpFilterInput', '.vp-approved-row', 'vpNoMatch');

    const exportBtn = document.getElementById('vpExportCsvBtn');
    if (exportBtn && rows.length > 0) {
        exportBtn.addEventListener('click', function () {
            const lines = ['Name,Email,Total Guests,Accompanying Guests,Status'];
            rows.forEach(row => {
                const name = '"' + (row.getAttribute('data-name') || '').replace(/"/g, '""') + '"';
                const email = '"' + (row.getAttribute('data-email') || '').replace(/"/g, '""') + '"';
                const guests = parseInt(row.getAttribute('data-guests') || '1', 10) || 1;
                let members = [];
                try {
                    members = JSON.parse(row.getAttribute('data-members') || '[]');
                } catch (_) { members = []; }
                const membersStr = '"' + (Array.isArray(members) ? members.join('; ') : '').replace(/"/g, '""') + '"';
                lines.push(name + ',' + email + ',' + guests + ',' + membersStr + ',"Approved"');
            });
            const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'participants_' + <?= json_encode($event_code ?: 'event') ?> + '.csv';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        });
    }

    let pdfLibsPromise = null;
    function loadScript(src) {
        return new Promise((resolve, reject) => {
            const s = document.createElement('script');
            s.src = src;
            s.async = true;
            s.onload = () => resolve();
            s.onerror = () => reject(new Error('Failed to load ' + src));
            document.head.appendChild(s);
        });
    }
    function ensurePdfLibs() {
        if (window.jspdf && window.jspdf.jsPDF) {
            return Promise.resolve();
        }
        if (!pdfLibsPromise) {
            pdfLibsPromise = loadScript('https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js')
                .then(() => loadScript('https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js'))
                .catch(err => { pdfLibsPromise = null; throw err; });
        }
        return pdfLibsPromise;
    }

    const exportPdfBtn = document.getElementById('vpExportPdfBtn');
    if (exportPdfBtn && rows.length > 0) {
        exportPdfBtn.addEventListener('click', async function () {
            const origHtml = exportPdfBtn.innerHTML;
            if (!(window.jspdf && window.jspdf.jsPDF)) {
                exportPdfBtn.disabled = true;
                exportPdfBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Loading...';
                try {
                    await ensurePdfLibs();
                } catch (_) {
                    exportPdfBtn.disabled = false;
                    exportPdfBtn.innerHTML = origHtml;
                    window.print();
                    return;
                } finally {
                    exportPdfBtn.disabled = false;
                    exportPdfBtn.innerHTML = origHtml;
                }
            }
            const eventTitle = <?php echo json_encode($event_details['event_name'] ?? 'Event'); ?>;
            const eventDate = <?php echo json_encode(!empty($event_details['event_date']) ? date("d/m/Y", strtotime($event_details['event_date'])) : ''); ?>;
            const eventTime = <?php echo json_encode(!empty($event_details['event_time']) ? date("h:i A", strtotime($event_details['event_time'])) : ''); ?>;
            const eventLoc = <?php echo json_encode($event_details['location'] ?? ''); ?>;
            const eventCode = <?php echo json_encode($event_code ?: 'event'); ?>;
            const eventPrivacy = <?php echo json_encode(!empty($event_details['is_private']) ? 'Private Event' : 'Public Event'); ?>;
            const totalCap = <?php echo (int) ($event_details['total_tickets'] ?? 0); ?>;
            const remainingCap = <?php echo (int) ($remaining_tickets ?? 0); ?>;

            let totalGuestHeadcount = 0;
            const tableRows = rows.map((row, idx) => {
                const leadName = row.getAttribute('data-name') || '';
                const email = row.getAttribute('data-email') || '';
                const guests = parseInt(row.getAttribute('data-guests') || '1', 10) || 1;
                totalGuestHeadcount += guests;
                let members = [];
                try {
                    members = JSON.parse(row.getAttribute('data-members') || '[]');
                } catch (_) { members = []; }
                const attendeeCell = (Array.isArray(members) && members.length > 0)
                    ? leadName + '\nGuests: ' + members.join(', ')
                    : leadName;
                return [
                    String(idx + 1),
                    attendeeCell,
                    email,
                    String(guests),
                    'Approved'
                ];
            });

            if (window.jspdf && window.jspdf.jsPDF) {
                const { jsPDF } = window.jspdf;
                const doc = new jsPDF({ orientation: 'portrait', unit: 'pt', format: 'a4' });
                const pageW = doc.internal.pageSize.getWidth();
                const pageH = doc.internal.pageSize.getHeight();
                const margin = 40;
                const contentW = pageW - margin * 2;
                const centerX = pageW / 2;
                const oneThirdH = 268; // ~1/3 of A4 page (841.89pt)

                // Top 1/3 Light Mint Surface
                doc.setFillColor(246, 255, 242);
                doc.rect(0, 0, pageW, oneThirdH, 'F');

                // Crisp mint top accent bar
                doc.setFillColor(184, 255, 158);
                doc.rect(0, 0, pageW, 6, 'F');

                // Bottom border of 1/3 section
                doc.setDrawColor(207, 232, 199);
                doc.setLineWidth(1);
                doc.line(0, oneThirdH, pageW, oneThirdH);

                // Centered Dark-Shade Bold Brand Title
                doc.setTextColor(11, 70, 43);
                doc.setFont('helvetica', 'bold');
                doc.setFontSize(26);
                doc.text('MajamaMeet', centerX, 46, { align: 'center' });

                doc.setTextColor(55, 85, 65);
                doc.setFont('helvetica', 'bold');
                doc.setFontSize(8.5);
                doc.text('OFFICIAL ATTENDEE SHEET', centerX, 61, { align: 'center' });

                // Centered Event Title
                doc.setTextColor(24, 26, 24);
                doc.setFont('helvetica', 'bold');
                doc.setFontSize(14);
                const titleLines = doc.splitTextToSize(eventTitle, contentW - 20);
                doc.text(titleLines[0] || 'Event', centerX, 88, { align: 'center' });

                // 2-Column Event Details Card inside 1/3 section
                const cardY = 104;
                const cardH = 144;
                doc.setFillColor(255, 255, 255);
                doc.setDrawColor(217, 235, 211);
                doc.setLineWidth(0.9);
                doc.roundedRect(margin, cardY, contentW, cardH, 8, 8, 'FD');

                // Vertical center divider between 2 columns
                doc.setDrawColor(228, 238, 224);
                doc.setLineWidth(0.8);
                doc.line(centerX, cardY + 14, centerX, cardY + cardH - 14);

                const col1X = margin + 18;
                const col2X = centerX + 18;
                const colMaxW = (contentW / 2) - 32;

                function drawMetaField(x, y, label, value, valueColor) {
                    doc.setTextColor(107, 114, 128);
                    doc.setFont('helvetica', 'bold');
                    doc.setFontSize(7.5);
                    doc.text(label, x, y);

                    doc.setTextColor(valueColor ? valueColor[0] : 24, valueColor ? valueColor[1] : 26, valueColor ? valueColor[2] : 24);
                    doc.setFont('helvetica', 'bold');
                    doc.setFontSize(10);
                    const lines = doc.splitTextToSize(String(value || '—'), colMaxW);
                    doc.text(lines[0] || '—', x, y + 14);
                }

                // Left Column: Date, Time, Location
                drawMetaField(col1X, cardY + 26, 'EVENT DATE', eventDate || '—');
                drawMetaField(col1X, cardY + 68, 'EVENT TIME', eventTime || '—');
                drawMetaField(col1X, cardY + 110, 'LOCATION', eventLoc || 'Online / TBD');

                // Right Column: Event Code, Visibility, Capacity
                drawMetaField(col2X, cardY + 26, 'EVENT CODE', eventCode, [11, 70, 43]);
                drawMetaField(col2X, cardY + 68, 'VISIBILITY', eventPrivacy);
                drawMetaField(
                    col2X,
                    cardY + 110,
                    'APPROVED / CAPACITY',
                    tableRows.length + ' Approved' + (totalCap > 0 ? '  •  ' + remainingCap + ' Left of ' + totalCap : '')
                );

                // Attendee Table Section Heading (starts below 1/3 section)
                const now = new Date();
                const pad = n => String(n).padStart(2, '0');
                const generatedAt = pad(now.getDate()) + '/' + pad(now.getMonth() + 1) + '/' + now.getFullYear();

                const tableLabelY = oneThirdH + 26;
                doc.setTextColor(24, 26, 24);
                doc.setFont('helvetica', 'bold');
                doc.setFontSize(11.5);
                doc.text('Attendee List', margin, tableLabelY);

                doc.setTextColor(100, 116, 100);
                doc.setFont('helvetica', 'normal');
                doc.setFontSize(9);
                doc.text(
                    totalGuestHeadcount + ' total guest' + (totalGuestHeadcount === 1 ? '' : 's') + ' (' + tableRows.length + ' booking' + (tableRows.length === 1 ? '' : 's') + ')   •   Exported ' + generatedAt,
                    pageW - margin,
                    tableLabelY,
                    { align: 'right' }
                );

                if (typeof doc.autoTable === 'function') {
                    doc.autoTable({
                        startY: tableLabelY + 12,
                        margin: { left: margin, right: margin, bottom: 52 },
                        head: [['#', 'Attendee & Guests', 'Email Address', 'Guests', 'Status']],
                        body: tableRows,
                        theme: 'grid',
                        headStyles: {
                            fillColor: [237, 255, 229],
                            textColor: [11, 70, 43],
                            fontStyle: 'bold',
                            fontSize: 9,
                            lineColor: [217, 235, 211],
                            lineWidth: 0.6,
                            cellPadding: { top: 8, right: 8, bottom: 8, left: 8 }
                        },
                        styles: {
                            fontSize: 9.2,
                            textColor: [24, 26, 24],
                            lineColor: [228, 238, 224],
                            lineWidth: 0.5,
                            cellPadding: { top: 7, right: 8, bottom: 7, left: 8 }
                        },
                        alternateRowStyles: {
                            fillColor: [250, 255, 248]
                        },
                        columnStyles: {
                            0: { cellWidth: 28, halign: 'center', textColor: [100, 116, 100] },
                            3: { cellWidth: 46, halign: 'center', fontStyle: 'bold', textColor: [11, 70, 43] },
                            4: { cellWidth: 62, halign: 'center', fontStyle: 'bold', textColor: [11, 70, 43] }
                        },
                        didDrawPage: function (data) {
                            const pageCount = doc.internal.getNumberOfPages();
                            doc.setDrawColor(228, 238, 224);
                            doc.setLineWidth(0.6);
                            doc.line(margin, pageH - 36, pageW - margin, pageH - 36);

                            doc.setFont('helvetica', 'normal');
                            doc.setFontSize(8);
                            doc.setTextColor(125, 138, 125);
                            doc.text('MajamaMeet  •  Event Management & Digital QR Passes', margin, pageH - 22);
                            doc.text('Page ' + data.pageNumber + ' of ' + pageCount, pageW - margin, pageH - 22, { align: 'right' });
                        }
                    });
                }

                doc.save('participants_' + eventCode + '.pdf');
            } else {
                window.print();
            }
        });
    }
})();
</script>

<?php include '../includes/footer.php'; ?>
