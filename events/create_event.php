<?php
require_once '../includes/security.php';
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$created_code = $_SESSION['create_event_code'] ?? "";
$error = $_SESSION['create_event_error'] ?? "";
$old = $_SESSION['create_event_old'] ?? [];
unset($_SESSION['create_event_code'], $_SESSION['create_event_error'], $_SESSION['create_event_old']);

// Session-backed single-use idempotency tokens (prevents duplicate event creation on retries / concurrent tabs)
// File-based PHP session lock stays held across validation, upload, INSERT, and token update.
$ce_token_ttl = 3600;
$ce_max_tokens = 20;
$now = time();
if (!isset($_SESSION['ce_idempotency']) || !is_array($_SESSION['ce_idempotency'])) {
    $_SESSION['ce_idempotency'] = [];
}
foreach ($_SESSION['ce_idempotency'] as $tk => $meta) {
    if (!is_array($meta) || ($now - (int) ($meta['created_at'] ?? 0)) > $ce_token_ttl) {
        unset($_SESSION['ce_idempotency'][$tk]);
    }
}
if (count($_SESSION['ce_idempotency']) > $ce_max_tokens) {
    uasort($_SESSION['ce_idempotency'], function ($a, $b) {
        return ((int) ($a['created_at'] ?? 0)) <=> ((int) ($b['created_at'] ?? 0));
    });
    $_SESSION['ce_idempotency'] = array_slice($_SESSION['ce_idempotency'], -$ce_max_tokens, null, true);
}

// Event Creation Logic (POST-Redirect-GET prevents duplicate inserts on refresh)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_event'])) {
    if (!mm_verify_csrf()) {
        $_SESSION['create_event_error'] = "Your session expired. Please refresh and try again.";
        header("Location: create_event.php");
        exit();
    }

    $idempotency_token = trim((string) ($_POST['idempotency_token'] ?? ''));
    if (!preg_match('/^[a-f0-9]{32}$/', $idempotency_token) || !isset($_SESSION['ce_idempotency'][$idempotency_token])) {
        $_SESSION['create_event_error'] = "Invalid or expired form submission. Please refresh and try again.";
        header("Location: create_event.php");
        exit();
    }
    $existing_event_code = $_SESSION['ce_idempotency'][$idempotency_token]['event_code'] ?? null;
    if (is_string($existing_event_code) && $existing_event_code !== '') {
        // Replay detected: redirect to the originally created event without re-uploading or inserting
        $_SESSION['create_event_code'] = $existing_event_code;
        header("Location: create_event.php");
        exit();
    }
    $event_name = trim($_POST['event_name'] ?? '');
    $event_date = trim($_POST['event_date'] ?? '');
    $event_time = trim($_POST['event_time'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $total_tickets = intval($_POST['total_tickets'] ?? 0);
    $is_private = isset($_POST['is_private']) ? 1 : 0;
    $approval_required = $is_private;

    $host_email = $_SESSION['email'];

    $today = date('Y-m-d');
    $three_years_later = date('Y-m-d', strtotime('+3 years'));
    $selected_datetime = strtotime("$event_date $event_time");
    $current_time = time();

    $dateObj = DateTime::createFromFormat('Y-m-d', $event_date);
    $validDate = ($dateObj && $dateObj->format('Y-m-d') === $event_date);

    if ($event_name === '' || $event_date === '' || $event_time === '' || $location === '' || $description === '') {
        $error = "Event name, date, time, location, and description are required.";
    } elseif (mb_strlen($event_name) > 100) {
        $error = "Event name must be 100 characters or fewer.";
    } elseif (mb_strlen($description) > 300) {
        $error = "Description must be 300 characters or fewer.";
    } elseif (!$validDate) {
        $error = "Please enter a valid event date.";
    } elseif ($selected_datetime === false || $selected_datetime < $current_time) {
        $error = "Event date/time cannot be in the past.";
    } elseif ($event_date > $three_years_later) {
        $error = "Event date cannot be more than 3 years from today.";
    } elseif ($total_tickets < 1) {
        $error = "Total tickets must be at least 1.";
    } else {
        // Handle file upload
        $image_path = null;
        if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['event_image']['error'] !== UPLOAD_ERR_OK) {
                $error = "❌ Image upload failed. Please choose a JPG, PNG, or WebP image under 3 MB.";
            } else {
            $file_name = $_FILES['event_image']['name'];
            $file_tmp = $_FILES['event_image']['tmp_name'];
            $file_size = $_FILES['event_image']['size'];

            $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
            $allowed_mime = ['image/jpeg', 'image/png', 'image/webp'];
            $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $imgInfo = @getimagesize($file_tmp);

            if (!in_array($ext, $allowed_ext, true)) {
                $error = "❌ Only JPG, JPEG, PNG, and WebP files are allowed.";
            } elseif ($file_size > 3 * 1024 * 1024) {
                $error = "❌ File size must not exceed 3 MB.";
            } elseif ($imgInfo === false || !in_array($imgInfo['mime'] ?? '', $allowed_mime, true)) {
                $error = "❌ Uploaded file is not a valid JPG, PNG, or WebP image.";
            } else {
                if (!is_dir("../uploads")) {
                    mkdir("../uploads", 0755, true);
                }
                $new_name = uniqid("event_", true) . "." . $ext;
                $image_path = "uploads/" . $new_name;

                if (!move_uploaded_file($file_tmp, "../" . $image_path)) {
                    $error = "❌ Failed to upload image.";
                }
            }
            }
        }

        if (empty($error)) {
            $chars = "0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ";
            $event_code = "";
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $candidate = "";
                for ($i = 0; $i < 12; $i++) {
                    $candidate .= $chars[random_int(0, 35)];
                }
                $chkCode = mysqli_prepare($conn, "SELECT 1 FROM events WHERE event_code = ? LIMIT 1");
                mysqli_stmt_bind_param($chkCode, "s", $candidate);
                mysqli_stmt_execute($chkCode);
                if (mysqli_num_rows(mysqli_stmt_get_result($chkCode)) === 0) {
                    $event_code = $candidate;
                    break;
                }
            }
            if ($event_code === "") {
                $event_code = strtoupper(substr(bin2hex(random_bytes(6)), 0, 12));
            }

            $sql = "INSERT INTO events (event_name, event_date, event_time, location, description, host_email, event_code, total_tickets, remaining_tickets, event_image, is_private, approval_required)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param(
                $stmt,
                "sssssssiisii",
                $event_name,
                $event_date,
                $event_time,
                $location,
                $description,
                $host_email,
                $event_code,
                $total_tickets,
                $total_tickets,
                $image_path,
                $is_private,
                $approval_required
            );

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['ce_idempotency'][$idempotency_token]['event_code'] = $event_code;
                $_SESSION['ce_idempotency'][$idempotency_token]['created_at'] = time();
                $_SESSION['create_event_code'] = $event_code;
                header("Location: create_event.php");
                exit();
            } else {
                if (!empty($image_path) && file_exists("../" . $image_path)) {
                    @unlink("../" . $image_path);
                }
                $error = "❌ Failed to create event. Please try again.";
            }
        }
    }

    if (!empty($error)) {
        $_SESSION['create_event_error'] = $error;
        $_SESSION['create_event_old'] = [
            'event_name' => $event_name,
            'event_date' => $event_date,
            'event_time' => $event_time,
            'location' => $location,
            'description' => $description,
            'total_tickets' => $_POST['total_tickets'] ?? '',
            'is_private' => $is_private,
        ];
        header("Location: create_event.php");
        exit();
    }
}

$today = date('Y-m-d');
$max_date = date('Y-m-d', strtotime('+3 years'));
$ce_form_token = bin2hex(random_bytes(16));
$_SESSION['ce_idempotency'][$ce_form_token] = [
    'created_at' => time(),
    'event_code' => null,
];
if (count($_SESSION['ce_idempotency']) > $ce_max_tokens) {
    uasort($_SESSION['ce_idempotency'], function ($a, $b) {
        return ((int) ($a['created_at'] ?? 0)) <=> ((int) ($b['created_at'] ?? 0));
    });
    $_SESSION['ce_idempotency'] = array_slice($_SESSION['ce_idempotency'], -$ce_max_tokens, null, true);
}
include '../includes/header.php';
?>

<head>
    <title>MajamaMeet | Create Event</title>
</head>
<link rel="stylesheet" href="../frontend/SajavatSheet/create_event.css?v=15">
<style>
    .ce-skel-sr {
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
    .ce-skel-list {
        display: flex;
        flex-direction: column;
        padding: 4px 0;
        overflow-x: hidden;
    }
    .ce-skel-loc-row {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 48px;
        padding: 8px 14px;
        box-sizing: border-box;
        min-width: 0;
    }
    .ce-skel-loc-row + .ce-skel-loc-row {
        border-top: 1px solid #f0f3ee;
    }
    .ce-skel-bar {
        display: block;
        border-radius: 6px;
        background: linear-gradient(90deg, #e8ede6 25%, #f4f7f2 50%, #e8ede6 75%);
        background-size: 200% 100%;
        animation: ceSkelShimmer 1.3s ease-in-out infinite;
    }
    .ce-skel-icon {
        flex: 0 0 18px;
        height: 18px;
        border-radius: 50%;
    }
    .ce-skel-text {
        flex: 1 1 auto;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .ce-skel-main { width: 58%; height: 12px; }
    .ce-skel-sub { width: 82%; max-width: 260px; height: 10px; }
    @keyframes ceSkelShimmer {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }
    @media (prefers-reduced-motion: reduce) {
        .ce-skel-bar {
            animation: none;
            background: #e8ede6;
        }
    }
</style>

<div class="create-page-wrap">
    <div class="create-inner">
        <!-- Header + 4-Step Progress -->
        <div class="ce-header">
            <h1>Create Your Event</h1>
            <p>Bring people together with MajamaMeet.</p>

            <div class="ce-stepper" aria-label="Event creation progress">
                <div class="ce-step active" id="step-1">
                    <div class="ce-step-circle">1</div>
                    <span class="ce-step-label">Event Basics</span>
                </div>
                <div class="ce-step-line" id="line-1"></div>
                <div class="ce-step" id="step-2">
                    <div class="ce-step-circle">2</div>
                    <span class="ce-step-label">Location</span>
                </div>
                <div class="ce-step-line" id="line-2"></div>
                <div class="ce-step" id="step-3">
                    <div class="ce-step-circle">3</div>
                    <span class="ce-step-label">Registration</span>
                </div>
                <div class="ce-step-line" id="line-3"></div>
                <div class="ce-step" id="step-4">
                    <div class="ce-step-circle">4</div>
                    <span class="ce-step-label">Cover &amp; Launch</span>
                </div>
            </div>
        </div>

        <?php if (!empty($created_code)): ?>
            <!-- Celebratory Creation Modal Animation -->
            <div class="ce-celebrate-overlay" id="ceCelebrateModal" role="dialog" aria-modal="true" aria-labelledby="ceCelebrateTitle">
                <div class="ce-celebrate-card">
                    <div class="ce-cel-icon-wrap">
                        <div class="ce-cel-halo"></div>
                        <span class="ce-spark s1"></span>
                        <span class="ce-spark s2"></span>
                        <span class="ce-spark s3"></span>
                        <span class="ce-spark s4"></span>
                        <span class="ce-spark s5"></span>
                        <span class="ce-spark s6"></span>
                        <svg class="ce-cel-check" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
                            <circle class="ce-cel-circle" cx="26" cy="26" r="25" fill="none" />
                            <path class="ce-cel-path" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8" />
                        </svg>
                    </div>
                    <h3 id="ceCelebrateTitle">Event Created!</h3>
                    <p class="ce-cel-sub">Your event is live and ready to share with attendees.</p>
                    <div class="ce-cel-code-box">
                        <span class="ce-cel-code-label">Event Code</span>
                        <strong class="ce-cel-code-val"><?php echo htmlspecialchars($created_code); ?></strong>
                    </div>
                    <?php $celInviteUrl = $base_url . '/events/event_search.php?code=' . urlencode($created_code); ?>
                    <div class="ce-cel-link-box">
                        <span class="ce-cel-link-text" title="<?php echo htmlspecialchars($celInviteUrl); ?>">
                            <?php echo htmlspecialchars($celInviteUrl); ?>
                        </span>
                        <button type="button" class="ce-cel-copy-chip" data-cel-copy="<?php echo htmlspecialchars($celInviteUrl); ?>">
                            <i class="fas fa-link"></i> Copy Link
                        </button>
                    </div>
                    <div class="ce-cel-actions">
                        <a href="my_events.php" class="ce-cel-primary">
                            <i class="fas fa-list"></i> Manage in Created Events
                        </a>
                        <button type="button" class="ce-cel-secondary" id="ceCloseCelebrateBtn">
                            Done
                        </button>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="ce-alert error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" id="createEventForm" data-mm-pending="Creating Event...">
            <?php echo mm_csrf_field(); ?>
            <input type="hidden" name="idempotency_token" value="<?php echo htmlspecialchars($ce_form_token, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="ce-grid">
                <!-- Left Column: Form Cards -->
                <div class="ce-form-col">
                    <!-- 1. Event Details -->
                    <div class="ce-card">
                        <div class="ce-card-head">
                            <i class="fas fa-calendar-alt"></i>
                            <h3>Event Details</h3>
                        </div>

                        <div class="ce-field">
                            <label class="ce-label" for="event_name">
                                <span>Event Title <span class="req">*</span></span>
                            </label>
                            <input type="text" id="event_name" name="event_name" class="ce-input"
                                   placeholder="e.g., Tech Connect 2027" maxlength="100"
                                   value="<?php echo htmlspecialchars($old['event_name'] ?? ''); ?>" required>
                        </div>

                        <div class="ce-field">
                            <label class="ce-label" for="description">
                                <span>Short Description <span class="req">*</span></span>
                                <span class="ce-char-count" id="descCount">0/300</span>
                            </label>
                            <textarea id="description" name="description" class="ce-textarea" rows="3" maxlength="300"
                                      placeholder="Tell attendees what your event is about..." required><?php echo htmlspecialchars($old['description'] ?? ''); ?></textarea>
                        </div>

                        <div class="ce-row-2">
                            <div class="ce-field">
                                <label class="ce-label" for="event_date">
                                    <span>Event Date <span class="req">*</span></span>
                                </label>
                                <input type="date" name="event_date" id="event_date" class="ce-input"
                                       value="<?php echo htmlspecialchars($old['event_date'] ?? ''); ?>"
                                       required min="<?php echo $today; ?>" max="<?php echo $max_date; ?>">
                                <div class="ce-hint">Up to <?php echo date('d/m/Y', strtotime('+3 years')); ?></div>
                            </div>

                            <div class="ce-field">
                                <label class="ce-label" for="event_time">
                                    <span>Start Time <span class="req">*</span></span>
                                </label>
                                <input type="time" name="event_time" id="event_time" class="ce-input"
                                       value="<?php echo htmlspecialchars($old['event_time'] ?? ''); ?>"
                                       required <?php echo empty($old['event_date']) ? 'disabled' : ''; ?>>
                                <div class="ce-hint">Select a date first (24-hour format)</div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Location -->
                    <div class="ce-card">
                        <div class="ce-card-head">
                            <i class="fas fa-map-marker-alt"></i>
                            <h3>Location</h3>
                        </div>

                        <div class="ce-mode-grid">
                            <div class="ce-mode-option selected" id="modePhysical" role="button" tabindex="0">
                                <span class="ce-mode-check"><i class="fas fa-check"></i></span>
                                <i class="fas fa-map-pin mode-icon"></i>
                                <strong>Physical Venue</strong>
                                <span>Add venue and location</span>
                            </div>
                            <div class="ce-mode-option online" id="modeOnline" role="button" tabindex="0">
                                <span class="ce-mode-check"><i class="fas fa-check"></i></span>
                                <i class="fas fa-video mode-icon"></i>
                                <strong>Online Event</strong>
                                <span>Add meeting link</span>
                            </div>
                        </div>

                        <div class="ce-field">
                            <label class="ce-label" for="location" id="locationLabel">
                                <span>Venue Address / Location <span class="req">*</span></span>
                            </label>
                            <div class="ce-loc-wrap">
                                <input type="text" id="location" name="location" class="ce-input"
                                       placeholder="Start typing a city, venue, or address..."
                                       autocomplete="off"
                                       value="<?php echo htmlspecialchars($old['location'] ?? ''); ?>" required>
                                <div class="ce-loc-dropdown" id="locationDropdown" role="listbox" aria-label="Map location suggestions"></div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Registration & Tickets -->
                    <div class="ce-card">
                        <div class="ce-card-head">
                            <i class="fas fa-ticket-alt"></i>
                            <h3>Registration &amp; Tickets</h3>
                        </div>

                        <div class="ce-field">
                            <label class="ce-label" for="total_tickets">
                                <span>Ticket Capacity <span class="req">*</span></span>
                            </label>
                            <input type="number" id="total_tickets" name="total_tickets" class="ce-input"
                                   placeholder="e.g., 100"
                                   value="<?php echo htmlspecialchars($old['total_tickets'] ?? ''); ?>" required min="1">
                        </div>

                        <label class="ce-toggle-row <?php echo !empty($old['is_private']) ? 'is-on' : ''; ?>" for="is_private" id="privateToggleRow">
                            <div class="ce-toggle-left">
                                <div class="ce-toggle-icon">
                                    <i class="fas fa-lock"></i>
                                </div>
                                <div class="ce-toggle-text">
                                    <strong>Make this event Private <span class="ce-private-pill" id="privateStatusPill">Approval Required</span></strong>
                                    <span>Guests request to join and wait for your approval before receiving a ticket</span>
                                </div>
                            </div>
                            <span class="ce-switch">
                                <input type="checkbox" name="is_private" id="is_private" value="1"
                                       <?php echo !empty($old['is_private']) ? 'checked' : ''; ?>>
                                <span class="ce-switch-slider"></span>
                            </span>
                        </label>
                    </div>

                    <!-- 4. Event Cover -->
                    <div class="ce-card">
                        <div class="ce-card-head">
                            <i class="fas fa-image"></i>
                            <h3>Event Cover</h3>
                        </div>

                        <div class="ce-cover-single">
                            <label for="event_image" class="ce-dropzone" id="coverDropzone">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <strong id="dropzoneTitle">Upload event cover</strong>
                                <span id="dropzoneSub">Recommended: 16:9 JPG, PNG, or WebP &bull; Max 3MB</span>
                            </label>
                            <input type="file" name="event_image" id="event_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" style="display:none;">
                            <button type="button" class="ce-remove-file-btn" id="removeImageBtn" style="display:none;">
                                <i class="fas fa-times"></i> Remove cover image
                            </button>
                        </div>
                    </div>

                    <!-- Action Bar -->
                    <div class="ce-action-bar">
                        <a href="../user/dashboard.php" class="ce-back-pill">
                            <i class="fas fa-arrow-left"></i> Back to Dashboard
                        </a>
                        <button type="submit" name="create_event" class="ce-submit-btn">
                            <span>Create Event</span>
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </div>

                <!-- Right Column: Live Preview & Pro Tip -->
                <div class="ce-preview-col">
                    <div class="ce-card">
                        <div class="ce-card-head">
                            <i class="fas fa-eye"></i>
                            <h3>Live Preview</h3>
                        </div>

                        <div class="ce-preview-cover" id="liveCoverBox">
                            <span class="ce-cover-placeholder"><i class="fas fa-image" style="margin-right:6px;"></i>No banner</span>
                            <img id="liveCoverImg" src="" alt="Live Event Cover">
                        </div>

                        <h4 class="ce-preview-title" id="liveTitle">Your Event Title</h4>

                        <ul class="ce-preview-meta">
                            <li>
                                <i class="fas fa-calendar-day"></i>
                                <span id="liveDateTime">Select date &amp; time</span>
                            </li>
                            <li>
                                <i class="fas fa-map-marker-alt" id="liveLocIcon"></i>
                                <span id="liveLocation">Event venue or link</span>
                            </li>
                        </ul>

                        <p class="ce-preview-desc" id="liveDesc">
                            Your event description will appear here as you type.
                        </p>

                        <div class="ce-preview-cta">
                            Join Event <i class="fas fa-arrow-right" style="margin-left:5px;"></i>
                        </div>
                    </div>

                    <div class="ce-tip-card">
                        <i class="fas fa-lightbulb"></i>
                        <div>
                            <strong>Pro Tip</strong>
                            <p>Add a compelling 16:9 event cover and a clear description to attract more participants!</p>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
(function () {
    const titleInput = document.getElementById('event_name');
    const descInput = document.getElementById('description');
    const descCount = document.getElementById('descCount');
    const dateInput = document.getElementById('event_date');
    const timeInput = document.getElementById('event_time');
    const locationInput = document.getElementById('location');
    const locationLabel = document.getElementById('locationLabel');
    const ticketsInput = document.getElementById('total_tickets');
    const privateInput = document.getElementById('is_private');
    const imageInput = document.getElementById('event_image');

    const modePhysical = document.getElementById('modePhysical');
    const modeOnline = document.getElementById('modeOnline');

    const dropzoneTitle = document.getElementById('dropzoneTitle');
    const dropzoneSub = document.getElementById('dropzoneSub');
    const removeImageBtn = document.getElementById('removeImageBtn');
    const liveCoverBox = document.getElementById('liveCoverBox');
    const liveCoverImg = document.getElementById('liveCoverImg');

    const liveTitle = document.getElementById('liveTitle');
    const liveDateTime = document.getElementById('liveDateTime');
    const liveLocation = document.getElementById('liveLocation');
    const liveLocIcon = document.getElementById('liveLocIcon');
    const liveDesc = document.getElementById('liveDesc');

    // Restrict past dates using local calendar date
    const nowLocal = new Date();
    const localTodayStr = nowLocal.getFullYear() + '-' + String(nowLocal.getMonth() + 1).padStart(2, '0') + '-' + String(nowLocal.getDate()).padStart(2, '0');
    dateInput.setAttribute('min', localTodayStr);

    function syncTimeConstraint() {
        if (!dateInput.value) {
            timeInput.disabled = true;
            timeInput.removeAttribute('min');
            return;
        }
        timeInput.disabled = false;
        const today = new Date();
        const todayStr = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');
        if (dateInput.value === todayStr) {
            const h = today.getHours().toString().padStart(2, '0');
            const m = today.getMinutes().toString().padStart(2, '0');
            timeInput.setAttribute('min', `${h}:${m}`);
        } else {
            timeInput.removeAttribute('min');
        }
    }

    dateInput.addEventListener('change', function () {
        syncTimeConstraint();
        updatePreview();
    });
    if (dateInput.value) {
        syncTimeConstraint();
    }

    let isOnlineMode = false;
    function setLocationMode(isOnline) {
        isOnlineMode = isOnline;
        modePhysical.classList.toggle('selected', !isOnline);
        modeOnline.classList.toggle('selected', isOnline);
        if (isOnline) {
            locationLabel.innerHTML = '<span>Meeting Link <span class="req">*</span></span>';
            locationInput.placeholder = 'e.g., https://meet.google.com/abc-defg-hij';
            liveLocIcon.className = 'fas fa-video';
            closeLocationDropdown();
        } else {
            locationLabel.innerHTML = '<span>Venue Address / Location <span class="req">*</span></span>';
            locationInput.placeholder = 'Start typing a city, venue, or address...';
            liveLocIcon.className = 'fas fa-map-marker-alt';
        }
    }

    modePhysical.addEventListener('click', () => setLocationMode(false));
    modeOnline.addEventListener('click', () => setLocationMode(true));
    [modePhysical, modeOnline].forEach((el, idx) => {
        el.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                setLocationMode(idx === 1);
            }
        });
    });
    if (/^https?:\/\//i.test(locationInput.value.trim())) {
        setLocationMode(true);
    }

    // Map Location Autocomplete (OpenStreetMap Photon API — zero API key required)
    const locationDropdown = document.getElementById('locationDropdown');
    let locTimer = null;
    let locController = null;
    let locActiveIdx = -1;

    function closeLocationDropdown() {
        if (!locationDropdown) return;
        locationDropdown.classList.remove('open');
        locationDropdown.innerHTML = '';
        locActiveIdx = -1;
    }

    function formatPhotonPlace(props) {
        const title = props.name || props.street || props.city || props.state || 'Selected Location';
        const parts = [];
        if (props.street && props.street !== title) {
            parts.push(props.housenumber ? `${props.housenumber} ${props.street}` : props.street);
        }
        if (props.city && props.city !== title) parts.push(props.city);
        else if (props.town && props.town !== title) parts.push(props.town);
        else if (props.county && props.county !== title) parts.push(props.county);
        if (props.state && props.state !== title) parts.push(props.state);
        if (props.country) parts.push(props.country);
        const sub = parts.join(', ');
        const full = sub ? `${title}, ${sub}` : title;
        return { title, sub, full };
    }

    function renderLocationSuggestions(features) {
        if (!locationDropdown) return;
        locationDropdown.setAttribute('aria-busy', 'false');
        locationDropdown.innerHTML = '';
        locActiveIdx = -1;

        if (!features || features.length === 0) {
            locationDropdown.innerHTML = '<div class="ce-loc-status"><i class="fas fa-info-circle"></i> No matching map locations found.</div>';
            locationDropdown.classList.add('open');
            return;
        }

        features.forEach((feat) => {
            const { title, sub, full } = formatPhotonPlace(feat.properties || {});
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'ce-loc-item';
            btn.setAttribute('role', 'option');
            btn.setAttribute('data-full', full);
            btn.innerHTML = '<i class="fas fa-map-marker-alt"></i>' +
                '<span class="ce-loc-text"><span class="ce-loc-main"></span><span class="ce-loc-sub"></span></span>';
            btn.querySelector('.ce-loc-main').textContent = title;
            btn.querySelector('.ce-loc-sub').textContent = sub || 'Map location';
            btn.addEventListener('click', () => {
                locationInput.value = full;
                closeLocationDropdown();
                updatePreview();
            });
            locationDropdown.appendChild(btn);
        });
        locationDropdown.classList.add('open');
    }

    if (locationInput && locationDropdown) {
        locationInput.addEventListener('input', () => {
            if (isOnlineMode) return;
            const q = locationInput.value.trim();
            clearTimeout(locTimer);
            if (q.length < 3) {
                locationDropdown.setAttribute('aria-busy', 'false');
                closeLocationDropdown();
                return;
            }
            locTimer = setTimeout(async () => {
                if (locController) locController.abort();
                locController = new AbortController();
                locationDropdown.setAttribute('aria-busy', 'true');
                locationDropdown.innerHTML =
                    '<div class="ce-skel-list" role="status" aria-live="polite">' +
                    '<span class="ce-skel-sr">Searching map locations...</span>' +
                    '<div class="ce-skel-loc-row" aria-hidden="true"><span class="ce-skel-bar ce-skel-icon"></span><span class="ce-skel-text"><span class="ce-skel-bar ce-skel-main"></span><span class="ce-skel-bar ce-skel-sub"></span></span></div>' +
                    '<div class="ce-skel-loc-row" aria-hidden="true"><span class="ce-skel-bar ce-skel-icon"></span><span class="ce-skel-text"><span class="ce-skel-bar ce-skel-main"></span><span class="ce-skel-bar ce-skel-sub"></span></span></div>' +
                    '<div class="ce-skel-loc-row" aria-hidden="true"><span class="ce-skel-bar ce-skel-icon"></span><span class="ce-skel-text"><span class="ce-skel-bar ce-skel-main"></span><span class="ce-skel-bar ce-skel-sub"></span></span></div>' +
                    '</div>';
                locationDropdown.classList.add('open');
                try {
                    const res = await fetch(
                        'https://photon.komoot.io/api/?q=' + encodeURIComponent(q) + '&limit=8&lang=en',
                        { signal: locController.signal }
                    );
                    let features = [];
                    if (res.ok) {
                        const data = await res.json();
                        features = data.features || [];
                    }

                    // Fallback to OpenStreetMap Nominatim for venues/addresses Photon misses
                    if (features.length < 3) {
                        const nomRes = await fetch(
                            'https://nominatim.openstreetmap.org/search?format=json&addressdetails=1&limit=6&q=' + encodeURIComponent(q),
                            { signal: locController.signal }
                        );
                        if (nomRes.ok) {
                            const nomData = await nomRes.json();
                            const seen = new Set(features.map(f => formatPhotonPlace(f.properties || {}).full.toLowerCase()));
                            nomData.forEach(item => {
                                const addr = item.address || {};
                                const name = item.name || (item.display_name ? item.display_name.split(',')[0].trim() : 'Location');
                                const props = {
                                    name: name,
                                    street: addr.road || '',
                                    city: addr.city || addr.town || addr.village || '',
                                    state: addr.state || '',
                                    country: addr.country || ''
                                };
                                const formatted = formatPhotonPlace(props);
                                if (!seen.has(formatted.full.toLowerCase())) {
                                    seen.add(formatted.full.toLowerCase());
                                    features.push({ properties: props });
                                }
                            });
                        }
                    }

                    renderLocationSuggestions(features.slice(0, 8));
                } catch (err) {
                    if (err.name !== 'AbortError') {
                        locationDropdown.setAttribute('aria-busy', 'false');
                        closeLocationDropdown();
                    }
                }
            }, 300);
        });

        locationInput.addEventListener('keydown', (e) => {
            const items = locationDropdown.querySelectorAll('.ce-loc-item');
            if (!locationDropdown.classList.contains('open') || items.length === 0) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                locActiveIdx = (locActiveIdx + 1) % items.length;
                items.forEach((el, idx) => el.classList.toggle('active', idx === locActiveIdx));
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                locActiveIdx = (locActiveIdx - 1 + items.length) % items.length;
                items.forEach((el, idx) => el.classList.toggle('active', idx === locActiveIdx));
            } else if (e.key === 'Enter' && locActiveIdx >= 0) {
                e.preventDefault();
                items[locActiveIdx].click();
            } else if (e.key === 'Escape') {
                closeLocationDropdown();
            }
        });

        document.addEventListener('click', (e) => {
            if (!e.target.closest('.ce-loc-wrap')) closeLocationDropdown();
        });
    }

    function formatDateTime(dateStr, timeStr) {
        if (!dateStr && !timeStr) return 'Select date & time';
        let parts = [];
        if (dateStr) {
            const d = new Date(dateStr + 'T00:00:00');
            parts.push(d.toLocaleDateString('en-GB'));
        }
        if (timeStr) {
            const [hh, mm] = timeStr.split(':');
            const hNum = parseInt(hh, 10);
            const ampm = hNum >= 12 ? 'PM' : 'AM';
            const h12 = hNum % 12 || 12;
            parts.push(`${h12}:${mm} ${ampm}`);
        }
        return parts.join(' • ');
    }

    function updateStepper() {
        const s1 = titleInput.value.trim() && descInput.value.trim() && dateInput.value && timeInput.value;
        const s2 = locationInput.value.trim();
        const s3 = parseInt(ticketsInput.value, 10) > 0;
        const s4 = imageInput.files.length > 0;

        const states = [s1, s2, s3, s4];
        let firstIncomplete = states.findIndex(v => !v);
        if (firstIncomplete === -1) firstIncomplete = 3;

        for (let i = 0; i < 4; i++) {
            const el = document.getElementById('step-' + (i + 1));
            el.classList.remove('active', 'done');
            if (states[i]) el.classList.add('done');
            else if (i === firstIncomplete) el.classList.add('active');

            if (i < 3) {
                document.getElementById('line-' + (i + 1)).classList.toggle('done', Boolean(states[i]));
            }
        }
    }

    function updatePreview() {
        liveTitle.textContent = titleInput.value.trim() || 'Your Event Title';
        liveDesc.textContent = descInput.value.trim() || 'Your event description will appear here as you type.';
        descCount.textContent = `${descInput.value.length}/300`;
        liveDateTime.textContent = formatDateTime(dateInput.value, timeInput.value);
        liveLocation.textContent = locationInput.value.trim() || 'Event venue or link';

        const privateToggleRow = document.getElementById('privateToggleRow');
        if (privateToggleRow) {
            privateToggleRow.classList.toggle('is-on', privateInput.checked);
        }

        updateStepper();
    }

    [titleInput, descInput, timeInput, locationInput, ticketsInput].forEach(el => {
        el.addEventListener('input', updatePreview);
        el.addEventListener('change', updatePreview);
    });
    privateInput.addEventListener('change', updatePreview);

    const coverDropzone = document.getElementById('coverDropzone');

    function handleSelectedFile(file) {
        if (!file) return;

        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            if (window.mmNotify) window.mmNotify("Only JPG, JPEG, PNG, and WebP files are allowed.", "error");
            imageInput.value = "";
            return;
        }

        if (file.size > 3 * 1024 * 1024) {
            if (window.mmNotify) window.mmNotify("File size must not exceed 3 MB.", "error");
            imageInput.value = "";
            return;
        }

        const reader = new FileReader();
        reader.onload = function (e) {
            liveCoverImg.src = e.target.result;
            liveCoverBox.classList.add('has-img');
            dropzoneTitle.textContent = file.name;
            dropzoneSub.textContent = 'Cover selected — shown in Live Preview (click or drop to change)';
            removeImageBtn.style.display = 'inline-flex';
            updateStepper();
        };
        reader.readAsDataURL(file);
    }

    imageInput.addEventListener('change', function (event) {
        handleSelectedFile(event.target.files[0]);
    });

    ['dragenter', 'dragover'].forEach((evt) => {
        coverDropzone.addEventListener(evt, (e) => {
            e.preventDefault();
            e.stopPropagation();
            coverDropzone.classList.add('drag-over');
        });
    });

    ['dragleave', 'drop'].forEach((evt) => {
        coverDropzone.addEventListener(evt, (e) => {
            e.preventDefault();
            e.stopPropagation();
            coverDropzone.classList.remove('drag-over');
        });
    });

    coverDropzone.addEventListener('drop', (e) => {
        const files = e.dataTransfer && e.dataTransfer.files;
        if (files && files.length > 0) {
            const dt = new DataTransfer();
            dt.items.add(files[0]);
            imageInput.files = dt.files;
            handleSelectedFile(files[0]);
        }
    });

    removeImageBtn.addEventListener('click', function () {
        imageInput.value = '';
        liveCoverImg.src = '';
        liveCoverBox.classList.remove('has-img');
        dropzoneTitle.textContent = 'Upload event cover';
        dropzoneSub.textContent = 'Recommended: 16:9 JPG, PNG, or WebP • Max 3MB';
        removeImageBtn.style.display = 'none';
        updateStepper();
    });

    const celebrateModal = document.getElementById('ceCelebrateModal');
    const closeCelebrateBtn = document.getElementById('ceCloseCelebrateBtn');
    const cePrevPadRight = document.body.style.paddingRight;
    const ceSbWidth = window.innerWidth - document.documentElement.clientWidth;
    let ceClosing = false;
    if (celebrateModal) {
        // Mount directly on body so no ancestor transform/stacking context clips or offsets it
        document.body.appendChild(celebrateModal);
        if (ceSbWidth > 0) document.body.style.paddingRight = ceSbWidth + 'px';
        document.body.style.overflow = 'hidden';
    }
    function dismissCelebrateModal() {
        if (!celebrateModal || ceClosing) return;
        ceClosing = true;
        celebrateModal.classList.add('closing');
        setTimeout(() => {
            celebrateModal.remove();
            document.body.style.overflow = '';
            document.body.style.paddingRight = cePrevPadRight;
        }, 260);
    }
    if (closeCelebrateBtn) {
        closeCelebrateBtn.addEventListener('click', dismissCelebrateModal);
    }
    if (celebrateModal) {
        celebrateModal.addEventListener('click', function (e) {
            if (e.target === celebrateModal) dismissCelebrateModal();
        });
        celebrateModal.querySelectorAll('[data-cel-copy]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const textToCopy = btn.getAttribute('data-cel-copy');
                if (!textToCopy || !navigator.clipboard) return;
                const origHtml = btn.innerHTML;
                navigator.clipboard.writeText(textToCopy).then(() => {
                    btn.innerHTML = '<i class="fas fa-check"></i> Copied!';
                    setTimeout(() => { btn.innerHTML = origHtml; }, 1600);
                });
            });
        });
    }

    updatePreview();
})();
</script>
