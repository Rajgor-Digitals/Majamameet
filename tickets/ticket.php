<?php
require_once '../includes/security.php';
require '../DataBaseConn/db.php';

$is_logged_in = isset($_SESSION['email']);
$user_email = $is_logged_in ? $_SESSION['email'] : '';
$event_code = trim($_GET['event_code'] ?? '');
$req_ticket_id = trim($_GET['ticket_id'] ?? '');
$req_token = trim($_GET['token'] ?? '');
$using_signed_link = false;

if (empty($event_code)) {
    die("Event code not provided.");
}

// Allow viewing via a valid signed email link even without logging in
if ($req_ticket_id !== '' && $req_token !== '') {
    $using_signed_link = true;
} elseif (!$is_logged_in) {
    header("Location: ../auth/login.php");
    exit();
}

// Fetch event + participant details including stored ticket_id, location, and status
if ($using_signed_link) {
    $sql = "SELECT 
                e.event_name,
                e.event_date,
                e.event_time,
                e.location,
                e.is_private,
                COALESCE(s.Name, e.host_email) AS host_name,
                ep.name AS participant_name,
                ep.user_email,
                ep.ticket_id,
                ep.status,
                ep.guest_count, ep.family_members
            FROM events e
            LEFT JOIN users s ON e.host_email = s.email
            JOIN event_participants ep ON ep.event_code = e.event_code
            WHERE e.event_code = ? AND ep.ticket_id = ? AND e.is_deleted = 0 AND ep.is_deleted = 0";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $event_code, $req_ticket_id);
} else {
    $sql = "SELECT 
                e.event_name,
                e.event_date,
                e.event_time,
                e.location,
                e.is_private,
                COALESCE(s.Name, e.host_email) AS host_name,
                ep.name AS participant_name,
                ep.user_email,
                ep.ticket_id,
                ep.status,
                ep.guest_count, ep.family_members
            FROM events e
            LEFT JOIN users s ON e.host_email = s.email
            JOIN event_participants ep ON ep.event_code = e.event_code
            WHERE e.event_code = ? AND ep.user_email = ? AND e.is_deleted = 0 AND ep.is_deleted = 0";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $event_code, $user_email);
}
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    if ($using_signed_link && !$is_logged_in) {
        http_response_code(403);
        die("This ticket link is invalid or no longer active. Please log in to view your tickets.");
    }
    die("No ticket found for this event.");
}

$row = $result->fetch_assoc();

// Verify HMAC signature strictly when accessed via signed email link
if ($using_signed_link) {
    if (!mm_ticket_verify($event_code, (string) ($row['user_email'] ?? ''), (string) ($row['ticket_id'] ?? ''), $req_token)) {
        http_response_code(403);
        die("Invalid or expired ticket link. Please log in to access your pass.");
    }
    $user_email = (string) ($row['user_email'] ?? '');
}

$participant_status = strtolower(trim((string) ($row['status'] ?? '')));
if ($participant_status !== 'approved') {
    $displayStatus = $participant_status !== '' ? htmlspecialchars($participant_status, ENT_QUOTES, 'UTF-8') : 'unavailable';
    die("Your registration for this event is currently " . $displayStatus . ". Entry pass is available once approved.");
}

$event_name = $row['event_name'];
$event_date = !empty($row['event_date']) ? date('d/m/Y', strtotime($row['event_date'])) : 'TBD';
$event_time = !empty($row['event_time']) ? date('h:i A', strtotime($row['event_time'])) : 'TBD';
$event_location = !empty($row['location']) ? $row['location'] : 'Online / TBD';
$is_private = !empty($row['is_private']);
$host_name = $row['host_name'];
$participant_name = !empty($row['participant_name']) ? $row['participant_name'] : $user_email;
$ticket_id = trim((string) ($row['ticket_id'] ?? ''));
if ($ticket_id === '') {
    die("Ticket ID has not been issued yet.");
}
$guest_count = max(1, (int) ($row['guest_count'] ?? 1));
$family_members = [];
if (!empty($row['family_members'])) {
    $decoded = json_decode($row['family_members'], true);
    if (is_array($decoded)) {
        $family_members = array_values(array_filter(array_map('trim', $decoded), function ($v) { return $v !== ''; }));
    }
}

// Build QR validation URL (no secret or token is ever embedded in the QR code)
$ticket_url = $base_url . "/tickets/ticket_validate.php?ticket_id=" . urlencode($ticket_id);
$flashMsg = $_SESSION['mm_flash'] ?? null;
unset($_SESSION['mm_flash']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <link rel="icon" href="../frontend/favicon.svg?v=3" type="image/svg+xml">
    <title>MajamaMeet | Entry Pass - <?= htmlspecialchars($event_name) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../frontend/SajavatSheet/ticket.css?v=2">
</head>

<body>
    <div class="pass-page">
        <?php if (!empty($flashMsg['message'])): ?>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 16px;margin-bottom:14px;border-radius:14px;background:#FFFFFF;border:1px solid #D9EBD3;border-left:4px solid #0B462B;box-shadow:0 8px 24px rgba(11,70,43,0.08);font-size:0.9rem;font-weight:600;color:#181A18;" id="passFlashBanner">
                <span style="display:inline-flex;align-items:center;gap:9px;">
                    <i class="fa-solid fa-circle-check" style="color:#0B462B;"></i>
                    <?= htmlspecialchars($flashMsg['message']) ?>
                </span>
                <button type="button" onclick="document.getElementById('passFlashBanner').remove()" aria-label="Dismiss" style="background:transparent;border:none;color:#64748B;cursor:pointer;min-width:32px;min-height:32px;">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        <?php endif; ?>
        <!-- Top Actions (excluded from PNG download & print) -->
        <div class="pass-toolbar">
            <?php if ($is_logged_in): ?>
                <a href="../events/joined_events.php" class="pass-btn outline">
                    <i class="fa-solid fa-arrow-left"></i> Back
                </a>
            <?php else: ?>
                <a href="../index.php" class="pass-btn outline">
                    <i class="fa-solid fa-house"></i> Home
                </a>
            <?php endif; ?>
            <div class="pass-toolbar-right">
                <button type="button" class="pass-btn outline" onclick="window.print()">
                    <i class="fa-solid fa-print"></i> Print
                </button>
                <button type="button" class="pass-btn primary" id="downloadBtn">
                    <i class="fa-solid fa-download"></i> Download Pass
                </button>
            </div>
        </div>

        <!-- Digital Entry Pass -->
        <div class="pass-wrapper">
            <article class="pass-card" id="ticket">
                <div class="pass-accent"></div>

                <div class="pass-main">
                    <div class="pass-brand-row">
                        <div class="pass-brand">MajamaMeet</div>
                        <span class="pass-status-pill">
                            <i class="fa-solid fa-circle-check"></i> CONFIRMED ENTRY
                        </span>
                    </div>

                    <div class="pass-event-head">
                        <span class="pass-type-tag">
                            <?php if ($is_private): ?>
                                <i class="fa-solid fa-lock"></i> Private Event
                            <?php else: ?>
                                <i class="fa-solid fa-globe"></i> Public Event
                            <?php endif; ?>
                        </span>
                        <h1><?= htmlspecialchars($event_name) ?></h1>
                    </div>

                    <div class="pass-details-grid">
                        <div class="pass-detail">
                            <span class="pass-label"><i class="fa-regular fa-calendar"></i> Date</span>
                            <strong><?= htmlspecialchars($event_date) ?></strong>
                        </div>
                        <div class="pass-detail">
                            <span class="pass-label"><i class="fa-regular fa-clock"></i> Time</span>
                            <strong><?= htmlspecialchars($event_time) ?></strong>
                        </div>
                        <div class="pass-detail wide">
                            <span class="pass-label"><i class="fa-solid fa-location-dot"></i> Venue / Location</span>
                            <strong><?= htmlspecialchars($event_location) ?></strong>
                        </div>
                        <div class="pass-detail">
                            <span class="pass-label"><i class="fa-regular fa-user"></i> Attendee</span>
                            <strong><?= htmlspecialchars($participant_name) ?></strong>
                        </div>
                        <div class="pass-detail">
                            <span class="pass-label"><i class="fa-regular fa-envelope"></i> Registered Email</span>
                            <strong><?= htmlspecialchars($user_email) ?></strong>
                        </div>
                        <div class="pass-detail">
                            <span class="pass-label"><i class="fa-solid fa-users"></i> Admits</span>
                            <strong><?= $guest_count === 1 ? '1 Guest' : $guest_count . ' Guests (Group Pass)' ?></strong>
                        </div>
                        <div class="pass-detail">
                            <span class="pass-label"><i class="fa-solid fa-user-tie"></i> Hosted By</span>
                            <strong><?= htmlspecialchars($host_name) ?></strong>
                        </div>
                        <?php if (!empty($family_members)): ?>
                            <div class="pass-detail wide">
                                <span class="pass-label"><i class="fa-solid fa-user-group"></i> Accompanying Guests</span>
                                <strong><?= htmlspecialchars(implode(', ', $family_members)) ?></strong>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Perforated Divider -->
                <div class="pass-divider" aria-hidden="true">
                    <span class="notch notch-a"></span>
                    <span class="notch notch-b"></span>
                </div>

                <!-- QR Verification Stub -->
                <div class="pass-stub">
                    <div class="pass-qr-frame">
                        <img id="passQrImg" src="" alt="Entry QR Code" class="pass-qr-img" width="164" height="164">
                        <div id="passQrFallback" style="display:none;width:164px;height:164px;align-items:center;justify-content:center;text-align:center;font-size:0.78rem;color:#991B1B;background:#FEF2F2;border-radius:10px;padding:12px;">
                            Unable to generate QR code. Please refresh this page or show your Ticket ID at entry.
                        </div>
                        <noscript>
                            <div style="width:164px;padding:12px;text-align:center;font-size:0.78rem;color:#4A554A;">
                                Enable JavaScript to display the QR code, or present your Ticket ID below.
                            </div>
                        </noscript>
                    </div>

                    <div class="pass-id-box">
                        <small>TICKET ID</small>
                        <strong><?= htmlspecialchars($ticket_id) ?></strong>
                    </div>

                    <div class="pass-code-meta">
                        <span>Event Code: <strong><?= htmlspecialchars($event_code) ?></strong></span>
                        <p>Present this QR pass at the entry gate for verification.</p>
                    </div>
                </div>
            </article>
        </div>
    </div>

    <script src="../frontend/js/qrcode.min.js?v=1.0.0"></script>
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js" defer></script>
    <script>
        (function () {
            const ticketUrl = <?= json_encode($ticket_url, JSON_UNESCAPED_SLASHES) ?>;
            const qrImg = document.getElementById('passQrImg');
            const qrFallback = document.getElementById('passQrFallback');
            const downloadBtn = document.getElementById('downloadBtn');
            let qrReady = false;

            function showQrError() {
                qrReady = false;
                if (qrImg) qrImg.style.display = 'none';
                if (qrFallback) qrFallback.style.display = 'flex';
            }

            function renderLocalQr() {
                if (typeof QRCode === 'undefined' || !qrImg) {
                    showQrError();
                    return;
                }
                try {
                    const temp = document.createElement('div');
                    temp.style.position = 'fixed';
                    temp.style.left = '-9999px';
                    temp.style.top = '-9999px';
                    document.body.appendChild(temp);

                    new QRCode(temp, {
                        text: ticketUrl,
                        width: 208,
                        height: 208,
                        colorDark: '#181A18',
                        colorLight: '#FFFFFF',
                        correctLevel: QRCode.CorrectLevel.M
                    });

                    const srcCanvas = temp.querySelector('canvas');
                    if (srcCanvas && srcCanvas.getContext) {
                        // Add a crisp 6px white quiet zone (total 220x220 PNG)
                        const padded = document.createElement('canvas');
                        padded.width = 220;
                        padded.height = 220;
                        const ctx = padded.getContext('2d');
                        ctx.fillStyle = '#FFFFFF';
                        ctx.fillRect(0, 0, 220, 220);
                        ctx.drawImage(srcCanvas, 6, 6, 208, 208);

                        qrImg.src = padded.toDataURL('image/png');
                        qrImg.style.display = 'block';
                        if (qrFallback) qrFallback.style.display = 'none';
                        qrReady = true;
                    } else {
                        showQrError();
                    }
                    document.body.removeChild(temp);
                } catch (_) {
                    showQrError();
                }
            }

            renderLocalQr();

            if (downloadBtn) {
                downloadBtn.addEventListener('click', function () {
                    if (!qrReady) {
                        alert('QR code is not ready yet. Please wait a moment or use Print / Save as PDF instead.');
                        return;
                    }
                    if (typeof html2canvas !== 'function') {
                        alert('Download library is still loading or blocked. Please use Print / Save as PDF instead.');
                        return;
                    }
                    const btn = this;
                    const orig = btn.innerHTML;
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';

                    html2canvas(document.getElementById('ticket'), {
                        scale: 2,
                        backgroundColor: null,
                        useCORS: true
                    }).then(function (canvas) {
                        const link = document.createElement('a');
                        link.download = <?= json_encode('majamameet_pass_' . $ticket_id . '.png') ?>;
                        link.href = canvas.toDataURL('image/png');
                        link.click();
                    }).catch(function () {
                        alert('Could not export PNG pass. Please use Print / Save as PDF instead.');
                    }).finally(function () {
                        btn.disabled = false;
                        btn.innerHTML = orig;
                    });
                });
            }
        })();
    </script>
</body>

</html>
