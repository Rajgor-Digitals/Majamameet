<?php
require_once '../includes/security.php';
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_email = $_SESSION['email'];

// Fetch host's events with live guest-summed approved & checked-in counts
$eventsSql = "SELECT e.event_id, e.event_name, e.event_code, e.event_date, e.event_time,
                     COALESCE(SUM(CASE WHEN ep.status = 'approved' THEN COALESCE(ep.guest_count, 1) ELSE 0 END), 0) AS total_approved,
                     COALESCE(SUM(CASE WHEN ep.status = 'approved' AND ep.ticket_status = 'used' THEN COALESCE(ep.guest_count, 1) ELSE 0 END), 0) AS checked_in
              FROM events e
              LEFT JOIN event_participants ep ON ep.event_code = e.event_code AND ep.is_deleted = 0
              WHERE e.host_email = ? AND e.is_deleted = 0
              GROUP BY e.event_id
              ORDER BY e.event_date DESC, e.event_time DESC";
$evStmt = $conn->prepare($eventsSql);
$evStmt->bind_param("s", $user_email);
$evStmt->execute();
$evRes = $evStmt->get_result();

$hostEvents = [];
$totalPasses = 0;
$totalCheckedIn = 0;
$activeEventsCount = 0;
$today = date('Y-m-d');

while ($ev = $evRes->fetch_assoc()) {
    $hostEvents[] = $ev;
    $totalPasses += (int) $ev['total_approved'];
    $totalCheckedIn += (int) $ev['checked_in'];
    if (($ev['event_date'] ?? '') >= $today) {
        $activeEventsCount++;
    }
}
$evStmt->close();

if (count($hostEvents) === 0) {
    $_SESSION['mm_flash'] = ['type' => 'warning', 'message' => 'You are not the host of any event yet.'];
    header("Location: ../user/dashboard.php");
    exit();
}

include '../includes/header.php';
?>
<head>
    <title>MajamaMeet | Gate Ticket Scanner</title>
    <link rel="stylesheet" href="../frontend/SajavatSheet/host_ticket_scanner.css?v=4">
    <style>
        .sc-skel-sr {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }
        .sc-skel-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
            overflow-x: hidden;
        }
        .sc-skel-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            min-height: 56px;
            padding: 10px 12px;
            border-radius: 12px;
            background: #f8faf7;
            border: 1px solid #e6ece4;
            box-sizing: border-box;
            min-width: 0;
        }
        .sc-skel-info {
            flex: 1 1 auto;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 7px;
        }
        .sc-skel-bar {
            display: block;
            height: 11px;
            border-radius: 6px;
            background: linear-gradient(90deg, #e8ede6 25%, #f4f7f2 50%, #e8ede6 75%);
            background-size: 200% 100%;
            animation: scSkelShimmer 1.3s ease-in-out infinite;
        }
        .sc-skel-name { width: 52%; height: 13px; }
        .sc-skel-meta { width: 76%; max-width: 240px; }
        .sc-skel-pill {
            flex: 0 0 68px;
            height: 30px;
            border-radius: 999px;
        }
        @keyframes scSkelShimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        @media (prefers-reduced-motion: reduce) {
            .sc-skel-bar {
                animation: none;
                background: #e8ede6;
            }
        }
    </style>
</head>

<div class="sc-page">
    <div class="sc-container">
        <!-- Hero Gate Header -->
        <div class="sc-header">
            <span class="sc-eyebrow"><i class="fa-solid fa-shield-halved"></i> MajamaMeet Gate Pass</span>
            <h1>Live Entry Scanner</h1>
            <p>Continuous QR check-in, event-locked validation, and instant attendee lookup.</p>
        </div>

        <!-- Event-Locked Gate Bar + Live Progress -->
        <div class="sc-card sc-gate-bar">
            <div class="sc-gate-lock">
                <label for="scEventLockSelect"><i class="fa-solid fa-location-crosshairs"></i> Gate Event Mode</label>
                <select id="scEventLockSelect" class="sc-select">
                    <option value="">All My Events (<?php echo count($hostEvents); ?>)</option>
                    <?php foreach ($hostEvents as $he): ?>
                        <option value="<?php echo htmlspecialchars($he['event_code']); ?>"
                            data-approved="<?php echo (int) $he['total_approved']; ?>"
                            data-checked="<?php echo (int) $he['checked_in']; ?>"
                            data-name="<?php echo htmlspecialchars($he['event_name']); ?>">
                            <?php echo htmlspecialchars($he['event_name']); ?> (<?php echo date('d/m/Y', strtotime($he['event_date'])); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="sc-gate-progress">
                <div class="sc-gp-top">
                    <span id="scProgressLabel">All Events Check-In Progress</span>
                    <strong id="scProgressCount"><?php echo $totalCheckedIn; ?> / <?php echo $totalPasses; ?> Checked In</strong>
                </div>
                <div class="sc-gp-track">
                    <?php $initPct = $totalPasses > 0 ? min(100, round(($totalCheckedIn / $totalPasses) * 100)) : 0; ?>
                    <div class="sc-gp-fill" id="scProgressFill" style="width: <?php echo $initPct; ?>%;"></div>
                </div>
            </div>
        </div>

        <div class="sc-layout">
            <!-- Left Column: Flagship Viewfinder + Live Result -->
            <div class="sc-main-col">
                <div class="sc-card sc-camera-card">
                    <div class="sc-card-head">
                        <div class="sc-card-title">
                            <i class="fa-solid fa-expand"></i>
                            <span>QR Gate Viewfinder</span>
                        </div>

                        <div class="sc-head-toggles">
                            <span class="sc-mini-toggle active" title="Each ticket can only be scanned once">
                                <i class="fa-solid fa-lock"></i> 1-Scan Only
                            </span>
                            <span class="sc-status-pill" id="scStatusPill">
                                <span class="sc-dot"></span>
                                <span id="scStatusText">Standby</span>
                            </span>
                        </div>
                    </div>

                    <!-- Custom Sleek Camera Stage -->
                    <div class="sc-stage" id="scStage">
                        <div id="reader"></div>

                        <div class="sc-reticle" aria-hidden="true">
                            <span class="sc-corner tl"></span>
                            <span class="sc-corner tr"></span>
                            <span class="sc-corner bl"></span>
                            <span class="sc-corner br"></span>
                            <div class="sc-laser"></div>
                        </div>

                        <div class="sc-standby" id="scStandby">
                            <div class="sc-standby-icon"><i class="fa-solid fa-qrcode"></i></div>
                            <h3>Ready for Continuous Gate Scan</h3>
                            <p>Tap <strong>Start Camera</strong> to scan passes continuously without page reloads.</p>
                        </div>
                    </div>

                    <!-- In-Page Instant Verification Result Card -->
                    <div class="sc-result-card" id="scResultCard" style="display: none;">
                        <div class="sc-res-icon" id="scResIcon"><i class="fa-solid fa-check"></i></div>
                        <div class="sc-res-body">
                            <div class="sc-res-badge" id="scResBadge">Entry Granted</div>
                            <h3 id="scResTitle">Attendee Name</h3>
                            <p id="scResMeta">Ticket ID • Event Name</p>
                        </div>
                        <div class="sc-res-actions" id="scResActions"></div>
                    </div>

                    <!-- Error / Permission Notice -->
                    <div class="sc-cam-error" id="scCamError" style="display: none;">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <span id="scCamErrorText">Unable to access camera.</span>
                    </div>

                    <!-- Custom Camera Controls + Torch / Sound / Vibrate -->
                    <div class="sc-controls">
                        <div class="sc-cam-select-wrap" id="scCamSelectWrap" style="display: none;">
                            <i class="fa-solid fa-video"></i>
                            <select id="scCameraSelect" class="sc-cam-select" aria-label="Select camera"></select>
                        </div>

                        <div class="sc-btn-row">
                            <button type="button" class="sc-btn primary" id="scToggleCamBtn">
                                <i class="fa-solid fa-camera"></i> <span>Start Camera</span>
                            </button>
                            <label for="scQrFileInput" class="sc-btn outline">
                                <i class="fa-regular fa-image"></i> <span>Scan QR Image</span>
                            </label>
                            <input type="file" id="scQrFileInput" accept="image/*" hidden>
                        </div>

                        <div class="sc-utility-bar">
                            <button type="button" class="sc-util-btn" id="scTorchBtn" disabled title="Flashlight (supported mobile cameras)">
                                <i class="fa-solid fa-lightbulb"></i> <span>Flashlight</span>
                            </button>
                            <button type="button" class="sc-util-btn active" id="scSoundBtn" aria-pressed="true">
                                <i class="fa-solid fa-volume-high"></i> <span>Sound On</span>
                            </button>
                            <button type="button" class="sc-util-btn active" id="scVibrateBtn" aria-pressed="true">
                                <i class="fa-solid fa-mobile-screen"></i> <span>Vibrate On</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Name/Email/Ticket Lookup + Recent Check-Ins -->
            <div class="sc-side-col">
                <!-- Fallback Attendee Lookup (Name, Email, or Ticket ID) -->
                <div class="sc-card">
                    <div class="sc-card-head">
                        <div class="sc-card-title">
                            <i class="fa-solid fa-user-check"></i>
                            <span>Attendee &amp; Ticket Lookup</span>
                        </div>
                    </div>
                    <p class="sc-side-desc">
                        Search by <strong>Name</strong>, <strong>Email</strong>, or <strong>Ticket ID</strong> if a phone battery died or QR won't scan.
                    </p>
                    <form class="sc-manual-form" id="scLookupForm">
                        <div class="sc-input-wrap">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="text" id="scLookupInput" class="sc-input"
                                placeholder="Name, email, or Ticket ID..." autocomplete="off">
                            <button type="button" class="sc-paste-btn" id="scPasteBtn" title="Paste from clipboard">
                                <i class="fa-regular fa-clipboard"></i> Paste
                            </button>
                        </div>
                        <button type="submit" class="sc-btn primary">
                            <i class="fa-solid fa-shield-halved"></i> Search / Verify
                        </button>
                    </form>

                    <div class="sc-lookup-results" id="scLookupResults"></div>
                </div>

                <!-- Recent Gate Check-Ins Feed -->
                <div class="sc-card">
                    <div class="sc-card-head">
                        <div class="sc-card-title">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                            <span>Recent Gate Scans</span>
                        </div>
                        <button type="button" class="sc-clear-log" id="scClearLogBtn">Clear</button>
                    </div>
                    <div class="sc-recent-list" id="scRecentList">
                        <div class="sc-recent-empty">No scans recorded in this session yet.</div>
                    </div>
                </div>

                <!-- Quick Shortcuts -->
                <div class="sc-card">
                    <div class="sc-shortcut-list">
                        <a href="../events/view_participants.php" class="sc-shortcut">
                            <span><i class="fa-solid fa-users"></i> View Participants</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                        <a href="../events/my_events.php" class="sc-shortcut">
                            <span><i class="fa-solid fa-calendar-check"></i> Created Events</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Group Entry Popup Modal -->
<div class="sc-group-backdrop" id="scGroupModal" role="dialog" aria-modal="true" aria-labelledby="scGroupCount">
    <div class="sc-group-modal">
        <span class="sc-group-badge"><i class="fa-solid fa-users"></i> Group Entry</span>
        <div class="sc-group-count" id="scGroupCount">2 Total Guests</div>
        <div class="sc-group-lead" id="scGroupLead">Lead Attendee</div>
        <div class="sc-group-sub" id="scGroupSub">Ticket Verified</div>
        <div class="sc-group-members" id="scGroupMembersBox" style="display: none;">
            <strong>Accompanying Guests</strong>
            <ul id="scGroupMembersList"></ul>
        </div>
        <button type="button" class="sc-group-close" id="scGroupCloseBtn">
            <i class="fa-solid fa-check"></i> Continue Scanning
        </button>
    </div>
</div>

<!-- QR Code Scanner Library -->
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js" defer></script>
<script>
(function () {
    const API_URL = '../BackendFiles/gate_scan_api.php';
    const STORAGE_KEY = 'majamameet_gate_scans_<?php echo md5($user_email); ?>';

    const eventLockSelect = document.getElementById('scEventLockSelect');
    const progressLabel = document.getElementById('scProgressLabel');
    const progressCount = document.getElementById('scProgressCount');
    const progressFill = document.getElementById('scProgressFill');

    const stageEl = document.getElementById('scStage');
    const standbyEl = document.getElementById('scStandby');
    const statusPill = document.getElementById('scStatusPill');
    const statusText = document.getElementById('scStatusText');
    const errBox = document.getElementById('scCamError');
    const errText = document.getElementById('scCamErrorText');
    const toggleBtn = document.getElementById('scToggleCamBtn');
    const camSelectWrap = document.getElementById('scCamSelectWrap');
    const camSelect = document.getElementById('scCameraSelect');
    const fileInput = document.getElementById('scQrFileInput');

    const torchBtn = document.getElementById('scTorchBtn');
    const soundBtn = document.getElementById('scSoundBtn');
    const vibrateBtn = document.getElementById('scVibrateBtn');

    const resultCard = document.getElementById('scResultCard');
    const resIcon = document.getElementById('scResIcon');
    const resBadge = document.getElementById('scResBadge');
    const resTitle = document.getElementById('scResTitle');
    const resMeta = document.getElementById('scResMeta');
    const resActions = document.getElementById('scResActions');

    const lookupForm = document.getElementById('scLookupForm');
    const lookupInput = document.getElementById('scLookupInput');
    const pasteBtn = document.getElementById('scPasteBtn');
    const lookupResults = document.getElementById('scLookupResults');
    const recentList = document.getElementById('scRecentList');
    const clearLogBtn = document.getElementById('scClearLogBtn');

    let html5Qr = null;
    let isScanning = false;
    let scanCooldown = false;
    let soundOn = true;
    let vibrateOn = true;
    let torchOn = false;

    function computeGlobalStats() {
        let checked = 0;
        let approved = 0;
        Array.from(eventLockSelect.options).forEach(opt => {
            if (opt.value) {
                checked += parseInt(opt.getAttribute('data-checked') || '0', 10);
                approved += parseInt(opt.getAttribute('data-approved') || '0', 10);
            }
        });
        return { checked, approved };
    }

    function updateProgressUI(checked, total, labelText) {
        const pct = total > 0 ? Math.min(100, Math.round((checked / total) * 100)) : 0;
        if (labelText) progressLabel.textContent = labelText;
        progressCount.textContent = checked + ' / ' + total + ' Checked In';
        progressFill.style.width = pct + '%';
    }

    if (eventLockSelect) {
        eventLockSelect.addEventListener('change', function () {
            const opt = eventLockSelect.options[eventLockSelect.selectedIndex];
            if (!eventLockSelect.value) {
                const g = computeGlobalStats();
                updateProgressUI(g.checked, g.approved, 'All Events Check-In Progress');
            } else {
                const app = parseInt(opt.getAttribute('data-approved') || '0', 10);
                const chk = parseInt(opt.getAttribute('data-checked') || '0', 10);
                const name = opt.getAttribute('data-name') || 'Selected Event';
                updateProgressUI(chk, app, name + ' — Gate Progress');
            }
        });
    }

    let sharedAudioCtx = null;

    function playFeedback(isSuccess) {
        if (vibrateOn && navigator.vibrate) {
            navigator.vibrate(isSuccess ? [80] : [110, 60, 110]);
        }
        if (!soundOn) return;
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            if (!sharedAudioCtx) {
                sharedAudioCtx = new AudioCtx();
            }
            if (sharedAudioCtx.state === 'suspended') {
                sharedAudioCtx.resume().catch(() => {});
            }
            const ctx = sharedAudioCtx;
            const now = ctx.currentTime;

            if (isSuccess) {
                // Classic loud POS / Gate QR scanner single crisp beep (2000 Hz)
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'square';
                osc.frequency.setValueAtTime(2000, now);
                gain.gain.setValueAtTime(0.001, now);
                gain.gain.linearRampToValueAtTime(0.85, now + 0.01);
                gain.gain.setValueAtTime(0.85, now + 0.14);
                gain.gain.exponentialRampToValueAtTime(0.001, now + 0.18);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(now);
                osc.stop(now + 0.19);
            } else {
                // Loud double low error beep for invalid / already used passes
                [0, 0.18].forEach((offset) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'square';
                    osc.frequency.setValueAtTime(420, now + offset);
                    gain.gain.setValueAtTime(0.001, now + offset);
                    gain.gain.linearRampToValueAtTime(0.75, now + offset + 0.01);
                    gain.gain.setValueAtTime(0.75, now + offset + 0.11);
                    gain.gain.exponentialRampToValueAtTime(0.001, now + offset + 0.14);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(now + offset);
                    osc.stop(now + offset + 0.15);
                });
            }
        } catch (_) {}
    }

    function setCamError(msg) {
        if (msg) {
            errText.textContent = msg;
            errBox.style.display = 'flex';
        } else {
            errBox.style.display = 'none';
        }
    }

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, s => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[s]));
    }

    function loadRecentScans() {
        try {
            return JSON.parse(sessionStorage.getItem(STORAGE_KEY) || '[]');
        } catch (_) {
            return [];
        }
    }

    function saveRecentScan(entry) {
        const list = loadRecentScans();
        list.unshift(entry);
        const trimmed = list.slice(0, 8);
        try {
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(trimmed));
        } catch (_) {}
        renderRecentScans(trimmed);
    }

    function renderRecentScans(list) {
        if (!recentList) return;
        if (!list || list.length === 0) {
            recentList.innerHTML = '<div class="sc-recent-empty">No scans recorded in this session yet.</div>';
            return;
        }
        recentList.innerHTML = list.map(item => `
            <div class="sc-recent-item">
                <div class="sc-recent-info">
                    <strong>${escapeHtml(item.name)}</strong>
                    <small>${escapeHtml(item.ticket_id)} • ${escapeHtml(item.time)}</small>
                </div>
                <span class="sc-recent-pill ${escapeHtml(item.tone)}">${escapeHtml(item.label)}</span>
            </div>
        `).join('');
    }

    renderRecentScans(loadRecentScans());

    if (clearLogBtn) {
        clearLogBtn.addEventListener('click', function () {
            sessionStorage.removeItem(STORAGE_KEY);
            renderRecentScans([]);
        });
    }

    function showResultCard(data) {
        const st = data.status || 'invalid';
        const att = data.attendee || {};
        resultCard.style.display = 'flex';
        resultCard.className = 'sc-result-card';
        resActions.innerHTML = '';

        let tone = 'error';
        let iconHtml = '<i class="fa-solid fa-xmark"></i>';
        let badgeText = 'Invalid Pass';

        const guestCount = parseInt(att.guest_count || data.guest_count || 1, 10);

        if (st === 'valid') {
            tone = 'valid';
            iconHtml = '<i class="fa-solid fa-check"></i>';
            badgeText = guestCount > 1 ? ('Group Entry • ' + guestCount + ' Guests') : 'Entry Granted';
        } else if (st === 'used') {
            tone = 'error';
            iconHtml = '<i class="fa-solid fa-ban"></i>';
            badgeText = 'Blocked Entry — Already Used';
        } else if (st === 'wrong_event') {
            tone = 'warn';
            iconHtml = '<i class="fa-solid fa-triangle-exclamation"></i>';
            badgeText = 'Wrong Event';
        } else if (st === 'unauthorized') {
            tone = 'error';
            iconHtml = '<i class="fa-solid fa-shield-halved"></i>';
            badgeText = 'Unauthorized Host';
        }

        resultCard.classList.add('tone-' + tone);
        resIcon.innerHTML = iconHtml;
        resBadge.textContent = badgeText;
        resTitle.textContent = att.name ? att.name : (data.message || 'Verification Result');
        if (st === 'used') {
            resMeta.textContent = (data.message || 'Already scanned.') + (att.ticket_id ? ' • Ticket: ' + att.ticket_id : '');
        } else {
            resMeta.textContent = att.ticket_id
                ? (att.ticket_id + ' • ' + (att.event_name || '') + (att.email ? ' • ' + att.email : ''))
                : (data.message || '');
        }

        if (data.event_stats && att.event_code) {
            const opt = Array.from(eventLockSelect.options).find(o => o.value === att.event_code);
            if (opt) {
                opt.setAttribute('data-checked', String(data.event_stats.checked_in));
                opt.setAttribute('data-approved', String(data.event_stats.total_approved));
            }
            if (eventLockSelect.value === att.event_code) {
                updateProgressUI(
                    data.event_stats.checked_in,
                    data.event_stats.total_approved,
                    (att.event_name || 'Event') + ' — Gate Progress'
                );
            } else if (!eventLockSelect.value) {
                const g = computeGlobalStats();
                updateProgressUI(g.checked, g.approved, 'All Events Check-In Progress');
            }
        }

        const nowTime = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        saveRecentScan({
            name: att.name || data.ticket_id || 'Unknown Pass',
            ticket_id: att.ticket_id || data.message || 'Unverified',
            time: nowTime,
            tone: tone,
            label: badgeText
        });

        playFeedback(st === 'valid');

        if (st === 'valid' && guestCount > 1) {
            showGroupEntryModal(att, guestCount);
        }
    }

    const groupModal = document.getElementById('scGroupModal');
    const groupCountEl = document.getElementById('scGroupCount');
    const groupLeadEl = document.getElementById('scGroupLead');
    const groupSubEl = document.getElementById('scGroupSub');
    const groupMembersBox = document.getElementById('scGroupMembersBox');
    const groupMembersList = document.getElementById('scGroupMembersList');
    const groupCloseBtn = document.getElementById('scGroupCloseBtn');

    function showGroupEntryModal(att, count) {
        if (!groupModal) return;
        if (groupCountEl) groupCountEl.textContent = count + ' Total Guests';
        if (groupLeadEl) groupLeadEl.textContent = att.name || 'Group Lead';
        if (groupSubEl) {
            groupSubEl.textContent = (att.event_name || 'Event') + (att.ticket_id ? ' • ' + att.ticket_id : '');
        }
        const members = Array.isArray(att.family_members) ? att.family_members : [];
        if (groupMembersBox && groupMembersList) {
            groupMembersList.innerHTML = '';
            if (members.length > 0) {
                members.forEach(function (m) {
                    const li = document.createElement('li');
                    li.textContent = m;
                    groupMembersList.appendChild(li);
                });
                groupMembersBox.style.display = 'block';
            } else {
                groupMembersBox.style.display = 'none';
            }
        }
        groupModal.classList.add('open');
    }

    if (groupCloseBtn && groupModal) {
        groupCloseBtn.addEventListener('click', function () {
            groupModal.classList.remove('open');
        });
        groupModal.addEventListener('click', function (e) {
            if (e.target === groupModal) groupModal.classList.remove('open');
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && groupModal.classList.contains('open')) {
                groupModal.classList.remove('open');
            }
        });
    }

    async function verifyTicketId(rawValue, actionName) {
        const formData = new FormData();
        formData.append('action', actionName || 'verify_scan');
        formData.append('ticket_id', rawValue);
        formData.append('locked_event_code', eventLockSelect ? eventLockSelect.value : '');

        try {
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
            const resp = await fetch(API_URL, {
                method: 'POST',
                headers: csrfToken ? { 'X-CSRF-Token': csrfToken } : {},
                body: formData
            });
            const data = await resp.json();
            showResultCard(data);
        } catch (_) {
            showResultCard({ status: 'invalid', message: 'Network error while verifying ticket.' });
        }
    }

    function setScanningState(active) {
        isScanning = active;
        stageEl.classList.toggle('is-scanning', active);
        statusPill.classList.toggle('live', active);
        statusText.textContent = active ? 'Live Camera' : 'Standby';
        standbyEl.style.display = active ? 'none' : 'flex';
        toggleBtn.innerHTML = active
            ? '<i class="fa-solid fa-stop"></i> <span>Stop Camera</span>'
            : '<i class="fa-solid fa-camera"></i> <span>Start Camera</span>';

        if (!active) {
            torchOn = false;
            torchBtn.disabled = true;
            torchBtn.classList.remove('active');
        }
    }

    function checkTorchSupport() {
        try {
            if (!html5Qr || !html5Qr.getRunningTrackCameraCapabilities) return;
            const caps = html5Qr.getRunningTrackCameraCapabilities();
            if (caps && caps.torchFeature && caps.torchFeature().isSupported()) {
                torchBtn.disabled = false;
            }
        } catch (_) {}
    }

    async function startScanner(cameraIdOrConfig) {
        if (typeof Html5Qrcode === 'undefined') {
            setCamError('QR scanner library failed to load. Use Attendee & Ticket Lookup.');
            return;
        }
        setCamError('');
        if (!html5Qr) {
            html5Qr = new Html5Qrcode('reader');
        }
        try {
            await html5Qr.start(
                cameraIdOrConfig,
                { fps: 12, qrbox: { width: 220, height: 220 }, aspectRatio: 1.333 },
                function (decodedText) {
                    if (scanCooldown || (groupModal && groupModal.classList.contains('open'))) return;
                    scanCooldown = true;
                    statusPill.classList.add('verified');
                    statusText.textContent = 'Scanned';
                    verifyTicketId(decodedText, 'verify_scan').finally(() => {
                        setTimeout(() => {
                            scanCooldown = false;
                            if (isScanning) {
                                statusPill.classList.remove('verified');
                                statusText.textContent = 'Live Camera';
                            }
                        }, 1800);
                    });
                },
                function () {}
            );
            setScanningState(true);
            setTimeout(checkTorchSupport, 400);
        } catch (_) {
            setScanningState(false);
            setCamError('Camera permission denied or unavailable. Use Scan QR Image or Attendee Lookup.');
        }
    }

    async function stopScanner() {
        if (html5Qr && isScanning) {
            try { await html5Qr.stop(); } catch (_) {}
        }
        setScanningState(false);
    }

    toggleBtn.addEventListener('click', async function () {
        if (isScanning) {
            await stopScanner();
            return;
        }
        if (typeof Html5Qrcode !== 'undefined' && Html5Qrcode.getCameras) {
            try {
                const cameras = await Html5Qrcode.getCameras();
                if (cameras && cameras.length > 0) {
                    if (cameras.length > 1) {
                        camSelect.innerHTML = '';
                        cameras.forEach((cam, idx) => {
                            const opt = document.createElement('option');
                            opt.value = cam.id;
                            opt.textContent = cam.label || ('Camera ' + (idx + 1));
                            camSelect.appendChild(opt);
                        });
                        const backCam = cameras.find(c => /back|rear|environment/i.test(c.label || ''));
                        if (backCam) {
                            camSelect.value = backCam.id;
                            camSelectWrap.style.display = 'flex';
                            await startScanner(camSelect.value);
                            return;
                        }
                        camSelectWrap.style.display = 'flex';
                        await startScanner({ facingMode: 'environment' });
                        return;
                    }
                    await startScanner(cameras[0].id);
                    return;
                }
            } catch (_) {}
        }
        await startScanner({ facingMode: 'environment' });
    });

    camSelect.addEventListener('change', async function () {
        if (isScanning) {
            await stopScanner();
            await startScanner(camSelect.value);
        }
    });

    torchBtn.addEventListener('click', async function () {
        if (!html5Qr || !isScanning) return;
        try {
            const caps = html5Qr.getRunningTrackCameraCapabilities();
            const feat = caps && caps.torchFeature ? caps.torchFeature() : null;
            if (feat && feat.isSupported()) {
                torchOn = !torchOn;
                await feat.apply(torchOn);
                torchBtn.classList.toggle('active', torchOn);
            }
        } catch (_) {}
    });

    soundBtn.addEventListener('click', function () {
        soundOn = !soundOn;
        soundBtn.classList.toggle('active', soundOn);
        soundBtn.setAttribute('aria-pressed', soundOn ? 'true' : 'false');
        soundBtn.querySelector('span').textContent = soundOn ? 'Sound On' : 'Sound Off';
    });

    vibrateBtn.addEventListener('click', function () {
        vibrateOn = !vibrateOn;
        vibrateBtn.classList.toggle('active', vibrateOn);
        vibrateBtn.setAttribute('aria-pressed', vibrateOn ? 'true' : 'false');
        vibrateBtn.querySelector('span').textContent = vibrateOn ? 'Vibrate On' : 'Vibrate Off';
    });

    fileInput.addEventListener('change', async function (e) {
        const file = e.target.files && e.target.files[0];
        if (!file) return;
        setCamError('');
        if (isScanning) await stopScanner();
        if (!html5Qr && typeof Html5Qrcode !== 'undefined') {
            html5Qr = new Html5Qrcode('reader');
        }
        if (!html5Qr) {
            setCamError('QR scanner library unavailable.');
            return;
        }
        try {
            const decoded = await html5Qr.scanFile(file, true);
            await verifyTicketId(decoded, 'verify_scan');
        } catch (_) {
            setCamError('No valid QR code found in that image.');
        }
        fileInput.value = '';
    });

    // Attendee Name / Email / Ticket ID Lookup
    let lookupTimer = null;
    let lookupController = null;
    let lookupSeq = 0;

    function cancelPendingLookup() {
        if (lookupTimer) {
            clearTimeout(lookupTimer);
            lookupTimer = null;
        }
        if (lookupController) {
            lookupController.abort();
            lookupController = null;
        }
    }

    async function runLookup(q) {
        cancelPendingLookup();
        const trimmed = String(q || '').trim();
        if (!trimmed) {
            lookupSeq++;
            lookupResults.setAttribute('aria-busy', 'false');
            lookupResults.innerHTML = '';
            return;
        }
        const seq = ++lookupSeq;
        lookupController = new AbortController();
        const locked = eventLockSelect ? eventLockSelect.value : '';
        lookupResults.setAttribute('aria-busy', 'true');
        lookupResults.innerHTML = `
            <div class="sc-skel-list" role="status" aria-live="polite">
                <span class="sc-skel-sr">Searching attendees...</span>
                <div class="sc-skel-row" aria-hidden="true">
                    <div class="sc-skel-info">
                        <span class="sc-skel-bar sc-skel-name"></span>
                        <span class="sc-skel-bar sc-skel-meta"></span>
                    </div>
                    <span class="sc-skel-bar sc-skel-pill"></span>
                </div>
                <div class="sc-skel-row" aria-hidden="true">
                    <div class="sc-skel-info">
                        <span class="sc-skel-bar sc-skel-name"></span>
                        <span class="sc-skel-bar sc-skel-meta"></span>
                    </div>
                    <span class="sc-skel-bar sc-skel-pill"></span>
                </div>
                <div class="sc-skel-row" aria-hidden="true">
                    <div class="sc-skel-info">
                        <span class="sc-skel-bar sc-skel-name"></span>
                        <span class="sc-skel-bar sc-skel-meta"></span>
                    </div>
                    <span class="sc-skel-bar sc-skel-pill"></span>
                </div>
            </div>
        `;

        try {
            const url = API_URL + '?action=search_attendee&q=' + encodeURIComponent(trimmed) + '&locked_event_code=' + encodeURIComponent(locked);
            const resp = await fetch(url, { signal: lookupController.signal });
            if (seq !== lookupSeq) return;

            if (!resp.ok) {
                let errMsg = 'Unable to search attendees right now. Please try again.';
                if (resp.status === 429) {
                    errMsg = 'Too many search requests. Please wait a moment and try again.';
                } else if (resp.status === 503) {
                    errMsg = 'Attendee search is temporarily unavailable. Please try again shortly.';
                }
                lookupResults.innerHTML = `<div class="sc-lookup-empty">${escapeHtml(errMsg)}</div>`;
                return;
            }

            const data = await resp.json();
            if (seq !== lookupSeq) return;

            const matches = data.matches || [];
            if (matches.length === 0) {
                lookupResults.innerHTML = '<div class="sc-lookup-empty">No matching approved attendees found.</div>';
                return;
            }
            lookupResults.innerHTML = matches.map(m => {
                const isUsed = (m.ticket_status || '').toLowerCase() === 'used';
                return `
                    <div class="sc-lookup-row">
                        <div class="sc-lookup-info">
                            <strong>${escapeHtml(m.name)}</strong>
                            <small>${escapeHtml(m.user_email)} • ${escapeHtml(m.ticket_id)}</small>
                            <small class="sc-lookup-ev">${escapeHtml(m.event_name)}</small>
                        </div>
                        ${isUsed
                            ? '<span class="sc-recent-pill warn">Checked In</span>'
                            : `<button type="button" class="sc-checkin-mini" data-tid="${escapeHtml(m.ticket_id)}">Check In</button>`}
                    </div>
                `;
            }).join('');

            lookupResults.querySelectorAll('.sc-checkin-mini').forEach(btn => {
                btn.addEventListener('click', async function () {
                    const tid = btn.getAttribute('data-tid');
                    btn.disabled = true;
                    btn.textContent = '...';
                    await verifyTicketId(tid, 'checkin_ticket');
                    await runLookup(lookupInput.value.trim());
                });
            });
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            if (seq !== lookupSeq) return;
            lookupResults.innerHTML = '<div class="sc-lookup-empty">Network error while searching attendees. Please check your connection.</div>';
        } finally {
            if (seq === lookupSeq) {
                lookupResults.setAttribute('aria-busy', 'false');
                lookupController = null;
            }
        }
    }

    if (lookupInput) {
        lookupInput.addEventListener('input', function () {
            cancelPendingLookup();
            const val = lookupInput.value.trim();
            if (val.length < 2) {
                lookupSeq++;
                lookupResults.setAttribute('aria-busy', 'false');
                lookupResults.innerHTML = '';
                return;
            }
            lookupTimer = setTimeout(() => {
                lookupTimer = null;
                runLookup(val);
            }, 350);
        });
    }

    if (lookupForm) {
        lookupForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            cancelPendingLookup();
            const val = lookupInput.value.trim();
            if (!val) {
                lookupSeq++;
                lookupResults.innerHTML = '';
                return;
            }
            if (/ticket_id=/i.test(val)) {
                await verifyTicketId(val, 'verify_scan');
            } else {
                await runLookup(val);
            }
        });
    }

    if (pasteBtn && lookupInput && navigator.clipboard && navigator.clipboard.readText) {
        pasteBtn.addEventListener('click', function () {
            navigator.clipboard.readText().then(text => {
                lookupInput.value = (text || '').trim();
                lookupInput.focus();
                if (/ticket_id=/i.test(lookupInput.value)) {
                    verifyTicketId(lookupInput.value, 'verify_scan');
                } else if (lookupInput.value.length >= 2) {
                    runLookup(lookupInput.value);
                }
            }).catch(() => {});
        });
    }
})();
</script>

<?php include '../includes/footer.php'; ?>
