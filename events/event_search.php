<?php
include '../includes/header.php';
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_email = $_SESSION['email'];
$joinedConfirm = $_SESSION['mm_joined_confirm'] ?? null;
unset($_SESSION['mm_joined_confirm']);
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
    $sql = "SELECT * FROM events WHERE event_code = ? AND is_deleted = 0";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        mm_handle_db_error($conn, 'event_search event prepare');
    }
    mysqli_stmt_bind_param($stmt, "s", $searched_code);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $event_details = mysqli_fetch_assoc($result);

        // Get host name
        $host_email = $event_details['host_email'];
        $user_sql = "SELECT name FROM users WHERE email = ?";
        $user_stmt = mysqli_prepare($conn, $user_sql);
        mysqli_stmt_bind_param($user_stmt, "s", $host_email);
        mysqli_stmt_execute($user_stmt);
        $user_result = mysqli_stmt_get_result($user_stmt);
        if ($user = mysqli_fetch_assoc($user_result)) {
            $host_name = $user['name'];
        } else {
            $host_name = $host_email;
        }

        // Check current user's active participation status
        $part_stmt = mysqli_prepare($conn, "SELECT status FROM event_participants WHERE event_code = ? AND user_email = ? AND is_deleted = 0");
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
    <link rel="stylesheet" href="../frontend/SajavatSheet/event_search.css?v=16">
</head>

<div class="je-page">
    <?php if (!empty($joinedConfirm['event_code'])):
        $jcCode = $joinedConfirm['event_code'];
        $jcGuests = max(1, (int) ($joinedConfirm['guest_count'] ?? 1));
        $jcIsPrivate = !empty($joinedConfirm['is_private']);
        $jcTicketUrl = '../tickets/ticket.php?event_code=' . urlencode($jcCode);
    ?>
        <!-- Entry Confirmed / Request Sent Animated Overlay -->
        <div class="je-confirm-overlay <?php echo $jcIsPrivate ? 'is-pending' : ''; ?>" id="jeConfirmOverlay" role="dialog" aria-modal="true" aria-labelledby="jeConfirmTitle">
            <div class="je-confirm-card">
                <div class="je-confirm-icon-wrap">
                    <div class="je-confirm-ring"></div>
                    <div class="je-confirm-halo"></div>
                    <span class="je-spark s1"></span>
                    <span class="je-spark s2"></span>
                    <span class="je-spark s3"></span>
                    <span class="je-spark s4"></span>
                    <span class="je-spark s5"></span>
                    <span class="je-spark s6"></span>
                    <?php if ($jcIsPrivate): ?>
                        <div class="je-pending-badge-circle">
                            <i class="fa-solid fa-envelope-circle-check"></i>
                        </div>
                    <?php else: ?>
                        <svg class="je-confirm-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
                            <circle class="je-confirm-bg" cx="26" cy="26" r="24" />
                            <circle class="je-confirm-circle" cx="26" cy="26" r="24" fill="none" />
                            <path class="je-confirm-check" fill="none" d="M15 27.2l7 7 15.5-16.5" />
                        </svg>
                    <?php endif; ?>
                </div>

                <?php if ($jcIsPrivate): ?>
                    <span class="je-confirm-pill"><i class="fa-regular fa-clock"></i> Pending Approval &bull; <?php echo $jcGuests === 1 ? '1 Guest' : $jcGuests . ' Guests'; ?></span>
                    <h2 id="jeConfirmTitle">Request Sent to Host!</h2>
                    <p id="jeConfirmSub">Your join request has been sent to the event admin. You will receive an email &amp; pass once approved.</p>
                    <button type="button" class="je-btn primary full" id="jeConfirmDoneBtn">
                        <i class="fa-solid fa-check"></i> Got It
                    </button>
                <?php else: ?>
                    <span class="je-confirm-pill"><i class="fa-solid fa-ticket"></i> <?php echo $jcGuests === 1 ? '1 Guest' : $jcGuests . ' Guests'; ?></span>
                    <h2 id="jeConfirmTitle">Entry Confirmed!</h2>
                    <p id="jeConfirmSub">Your spot is booked. Opening your digital pass...</p>
                    <div class="je-confirm-progress"><span></span></div>
                    <a href="<?php echo htmlspecialchars($jcTicketUrl); ?>" class="je-btn primary full">
                        <i class="fa-solid fa-qrcode"></i> View My Ticket Now
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <script>
            (function () {
                const overlay = document.getElementById('jeConfirmOverlay');
                const prevPadRight = document.body.style.paddingRight;
                const sbWidth = window.innerWidth - document.documentElement.clientWidth;
                if (overlay) {
                    // Move directly onto body so .je-page's enter animation never leaves the sidebar unblurred
                    document.body.appendChild(overlay);
                    if (sbWidth > 0) document.body.style.paddingRight = sbWidth + 'px';
                    document.body.style.overflow = 'hidden';
                }
                <?php if ($jcIsPrivate): ?>
                const doneBtn = document.getElementById('jeConfirmDoneBtn');
                let isClosing = false;
                function closePendingOverlay() {
                    if (!overlay || isClosing) return;
                    isClosing = true;
                    overlay.classList.add('closing');
                    setTimeout(function () {
                        if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
                        document.body.style.overflow = '';
                        document.body.style.paddingRight = prevPadRight;
                    }, 300);
                }
                if (doneBtn) doneBtn.addEventListener('click', closePendingOverlay);
                if (overlay) {
                    overlay.addEventListener('click', function (e) {
                        if (e.target === overlay) closePendingOverlay();
                    });
                    document.addEventListener('keydown', function (e) {
                        if (e.key === 'Escape') closePendingOverlay();
                    });
                }
                <?php else: ?>
                const targetUrl = <?php echo json_encode($jcTicketUrl); ?>;
                setTimeout(function () {
                    if (overlay) overlay.classList.add('closing');
                }, 2050);
                setTimeout(function () {
                    window.location.href = targetUrl;
                }, 2350);
                <?php endif; ?>
            })();
        </script>
    <?php endif; ?>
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
                        <?php
                            $evTs = strtotime(trim(($event_details['event_date'] ?? '') . ' ' . (!empty($event_details['event_time']) ? $event_details['event_time'] : '23:59:59')));
                            $isEventEnded = ($evTs !== false && $evTs < time());
                        ?>
                        <div class="je-action-area">
                            <?php if (strcasecmp($event_details['host_email'], $user_email) === 0): ?>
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
                                    <form method="POST" action="../BackendFiles/cancel_request.php" data-mm-confirm="Cancel your join request?">
                                        <?php echo mm_csrf_field(); ?>
                                        <input type="hidden" name="event_code" value="<?php echo htmlspecialchars($event_details['event_code']); ?>">
                                        <button type="submit" class="je-btn danger">Cancel Request</button>
                                    </form>
                                </div>
                            <?php elseif ($participant_status === 'rejected'): ?>
                                <div class="je-status-box rejected">
                                    <span><i class="fa-solid fa-ban"></i> Your join request was declined by the host.</span>
                                </div>
                            <?php elseif ($isEventEnded): ?>
                                <div class="je-status-box rejected">
                                    <span><i class="fa-solid fa-clock"></i> Registration closed &mdash; this event has already started or ended.</span>
                                </div>
                            <?php elseif ($remTickets > 0): ?>
                                <?php $maxGuests = min(10, (int) $remTickets); ?>
                                <form method="POST" action="../BackendFiles/join_handler.php" class="je-join-form">
                                    <?php echo mm_csrf_field(); ?>
                                    <input type="hidden" name="event_code" value="<?php echo htmlspecialchars($event_details['event_code']); ?>">

                                    <div class="je-guest-box">
                                        <div class="je-guest-row">
                                            <label class="je-guest-label" id="jeGuestLabel">
                                                <i class="fa-solid fa-users"></i> Total Guests (including you)
                                            </label>
                                            <input type="hidden" id="jeGuestCount" name="guest_count" value="1">
                                            <div class="je-dd" id="jeGuestDd">
                                                <button type="button" class="je-dd-trigger" id="jeGuestTrigger"
                                                    aria-haspopup="listbox" aria-expanded="false" aria-labelledby="jeGuestLabel">
                                                    <span class="je-dd-val">
                                                        <i class="fa-solid fa-user"></i>
                                                        <span id="jeGuestTriggerText">1 Guest (Just Me)</span>
                                                    </span>
                                                    <i class="fa-solid fa-chevron-down je-dd-chev"></i>
                                                </button>
                                                <div class="je-dd-menu" id="jeGuestMenu" role="listbox">
                                                    <?php for ($g = 1; $g <= $maxGuests; $g++):
                                                        $gLabel = $g === 1 ? '1 Guest (Just Me)' : $g . ' Guests (Group / Family)';
                                                    ?>
                                                        <button type="button" class="je-dd-opt <?php echo $g === 1 ? 'active' : ''; ?>"
                                                            data-value="<?php echo $g; ?>"
                                                            data-label="<?php echo htmlspecialchars($gLabel); ?>"
                                                            role="option" aria-selected="<?php echo $g === 1 ? 'true' : 'false'; ?>">
                                                            <span class="je-dd-opt-main">
                                                                <i class="fa-solid <?php echo $g === 1 ? 'fa-user' : 'fa-users'; ?>"></i>
                                                                <span><?php echo htmlspecialchars($gLabel); ?></span>
                                                            </span>
                                                            <i class="fa-solid fa-check je-dd-check"></i>
                                                        </button>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="jeGuestNames" class="je-guest-names"></div>
                                    </div>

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

    // Custom Guest Dropdown + Multi-guest name inputs
    const guestInput = document.getElementById('jeGuestCount');
    const guestDd = document.getElementById('jeGuestDd');
    const guestTrigger = document.getElementById('jeGuestTrigger');
    const guestTriggerText = document.getElementById('jeGuestTriggerText');
    const guestMenu = document.getElementById('jeGuestMenu');
    const guestNamesWrap = document.getElementById('jeGuestNames');

    function renderGuestInputs(count) {
        if (!guestNamesWrap) return;
        guestNamesWrap.innerHTML = '';
        if (count <= 1) return;
        for (let i = 2; i <= count; i++) {
            const inp = document.createElement('input');
            inp.type = 'text';
            inp.name = 'family_members[]';
            inp.className = 'je-guest-input';
            inp.placeholder = 'Guest ' + i + ' Full Name (optional)';
            inp.maxLength = 80;
            guestNamesWrap.appendChild(inp);
        }
    }

    if (guestDd && guestTrigger && guestMenu && guestInput) {
        guestTrigger.addEventListener('click', function () {
            const willOpen = !guestDd.classList.contains('open');
            if (willOpen) {
                const rect = guestTrigger.getBoundingClientRect();
                const spaceBelow = window.innerHeight - rect.bottom;
                const spaceAbove = rect.top;
                const useDropup = (spaceBelow < 230 && spaceAbove > spaceBelow);
                guestDd.classList.toggle('dropup', useDropup);
                const avail = Math.max(130, Math.min(240, (useDropup ? spaceAbove : spaceBelow) - 16));
                guestMenu.style.maxHeight = avail + 'px';
            }
            guestDd.classList.toggle('open', willOpen);
            guestTrigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });

        guestMenu.querySelectorAll('.je-dd-opt').forEach(function (opt) {
            opt.addEventListener('click', function () {
                const val = parseInt(opt.getAttribute('data-value'), 10) || 1;
                const label = opt.getAttribute('data-label') || '';
                guestInput.value = val;
                if (guestTriggerText) guestTriggerText.textContent = label;
                const triggerIcon = guestTrigger.querySelector('.je-dd-val i');
                if (triggerIcon) {
                    triggerIcon.className = 'fa-solid ' + (val === 1 ? 'fa-user' : 'fa-users');
                }
                guestMenu.querySelectorAll('.je-dd-opt').forEach(function (o) {
                    const isSel = o === opt;
                    o.classList.toggle('active', isSel);
                    o.setAttribute('aria-selected', isSel ? 'true' : 'false');
                });
                guestDd.classList.remove('open');
                guestTrigger.setAttribute('aria-expanded', 'false');
                renderGuestInputs(val);
            });
        });

        document.addEventListener('click', function (e) {
            if (!guestDd.contains(e.target)) {
                guestDd.classList.remove('open');
                guestTrigger.setAttribute('aria-expanded', 'false');
            }
        });
    }
})();
</script>

<?php include '../includes/footer.php'; ?>
