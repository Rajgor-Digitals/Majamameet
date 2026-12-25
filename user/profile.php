<?php
require_once '../includes/security.php';
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$email = $_SESSION['email'];
$name = $_SESSION['name'] ?? 'Member';

$flashSuccess = '';
$flashError = '';
$activeTab = 'overview';

if (isset($_GET['msg']) && $_GET['msg'] === 'ProfileUpdated') {
    $flashSuccess = 'Your profile has been updated successfully.';
    $activeTab = 'settings';
}

if (isset($_GET['err'])) {
    if ($_GET['err'] === 'PasswordRequired') {
        $flashError = 'Please enter your current password to delete your account.';
        $activeTab = 'settings';
    } elseif ($_GET['err'] === 'WrongDeletePassword') {
        $flashError = 'Incorrect password. Account deletion was cancelled.';
        $activeTab = 'settings';
    } elseif ($_GET['err'] === 'DeleteFailed') {
        $flashError = 'Could not delete account due to a server error. Please try again.';
        $activeTab = 'settings';
    }
}

// Ensure 7-day cooldown tracking columns exist on Users
foreach (['name_changed_at', 'password_changed_at'] as $col) {
    $colCheck = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE '" . $col . "'");
    if ($colCheck && mysqli_num_rows($colCheck) === 0) {
        @mysqli_query($conn, "ALTER TABLE users ADD COLUMN " . $col . " DATETIME NULL");
    }
}

function up_cooldown_state($lastChangedAt, $cooldownDays = 7) {
    if (empty($lastChangedAt)) {
        return ['locked' => false, 'unlock_ts' => 0, 'days_left' => 0];
    }
    $lastTs = strtotime($lastChangedAt);
    if ($lastTs === false) {
        return ['locked' => false, 'unlock_ts' => 0, 'days_left' => 0];
    }
    $unlockTs = $lastTs + ($cooldownDays * 86400);
    if (time() < $unlockTs) {
        return [
            'locked' => true,
            'unlock_ts' => $unlockTs,
            'days_left' => (int) ceil(($unlockTs - time()) / 86400)
        ];
    }
    return ['locked' => false, 'unlock_ts' => 0, 'days_left' => 0];
}

// Fetch user record
$userStmt = mysqli_prepare($conn, "SELECT Name, email, is_verified, password, name_changed_at, password_changed_at FROM users WHERE email = ? AND is_deleted = 0 LIMIT 1");
mysqli_stmt_bind_param($userStmt, "s", $email);
mysqli_stmt_execute($userStmt);
$userRow = mysqli_fetch_assoc(mysqli_stmt_get_result($userStmt));

if (!$userRow) {
    session_unset();
    session_destroy();
    mm_clear_session_cookie();
    header("Location: ../auth/login.php");
    exit();
}

$nameCooldown = up_cooldown_state($userRow['name_changed_at'] ?? null);
$pwCooldown = up_cooldown_state($userRow['password_changed_at'] ?? null);

// Handle inline profile & password update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $activeTab = 'settings';
    if (!mm_verify_csrf()) {
        $flashError = 'Your session expired. Please refresh and try again.';
    } else {
    $currentName = $userRow['Name'] ?? $name;
    $newName = $nameCooldown['locked'] ? $currentName : trim($_POST['name'] ?? '');
    $oldPassword = $_POST['old_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $nameChanged = ($newName !== $currentName);
    $passwordChanged = ($newPassword !== '');

    $storedPassword = $userRow['password'] ?? '';
    $pwInfo = password_get_info($storedPassword);
    $oldMatches = false;
    if ($storedPassword === '') {
        // Passwordless Google user can update profile or set initial password
        $oldMatches = true;
    } else {
        if (!empty($pwInfo['algo'])) {
            $oldMatches = password_verify($oldPassword, $storedPassword);
        } else {
            $oldMatches = hash_equals($storedPassword, $oldPassword);
        }
    }
    unset($storedPassword);

    if ($newName === '') {
        $flashError = 'Please enter a valid full name.';
    } elseif (mb_strlen($newName) > 100) {
        $flashError = 'Full name must be 100 characters or fewer.';
    } elseif ($nameChanged && $nameCooldown['locked']) {
        $flashError = 'You can change your name again on ' . date('d M Y', $nameCooldown['unlock_ts']) . ' (7-day limit).';
    } elseif ($passwordChanged && $pwCooldown['locked']) {
        $flashError = 'You can change your password again on ' . date('d M Y', $pwCooldown['unlock_ts']) . ' (7-day limit).';
    } elseif (!$nameChanged && !$passwordChanged) {
        $flashError = 'No changes detected. Update your name or enter a new password.';
    } elseif (!$oldMatches) {
        $flashError = 'Current password does not match.';
    } elseif ($passwordChanged) {
        if ($newPassword !== $confirmPassword) {
            $flashError = 'New passwords do not match.';
        } elseif ($oldPassword !== '' && hash_equals($oldPassword, $newPassword)) {
            $flashError = 'New password cannot be the same as your current password.';
        } elseif (strlen($newPassword) < 8 || strlen($newPassword) > 72 || !preg_match('/[A-Z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword) || !preg_match('/[^A-Za-z0-9]/', $newPassword)) {
            $flashError = 'New password must be 8-72 characters with an uppercase letter, number, and symbol.';
        } else {
            $hashedNew = password_hash($newPassword, PASSWORD_DEFAULT);
            $nowStr = date('Y-m-d H:i:s');
            if ($nameChanged) {
                $upStmt = mysqli_prepare($conn, "UPDATE users SET Name = ?, password = ?, name_changed_at = ?, password_changed_at = ? WHERE email = ?");
                mysqli_stmt_bind_param($upStmt, "sssss", $newName, $hashedNew, $nowStr, $nowStr, $email);
            } else {
                $upStmt = mysqli_prepare($conn, "UPDATE users SET password = ?, password_changed_at = ? WHERE email = ?");
                mysqli_stmt_bind_param($upStmt, "sss", $hashedNew, $nowStr, $email);
            }
            if (mysqli_stmt_execute($upStmt)) {
                if ($nameChanged) {
                    $_SESSION['name'] = $newName;
                }
                unset($_SESSION['must_set_password']);
                session_regenerate_id(true);
                mm_rotate_csrf_token();
                header("Location: profile.php?msg=ProfileUpdated");
                exit();
            } else {
                $flashError = 'Could not update profile. Please try again.';
            }
        }
    } else {
        $nowStr = date('Y-m-d H:i:s');
        $upStmt = mysqli_prepare($conn, "UPDATE users SET Name = ?, name_changed_at = ? WHERE email = ?");
        mysqli_stmt_bind_param($upStmt, "sss", $newName, $nowStr, $email);
        if (mysqli_stmt_execute($upStmt)) {
            $_SESSION['name'] = $newName;
            header("Location: profile.php?msg=ProfileUpdated");
            exit();
        } else {
            $flashError = 'Could not update profile. Please try again.';
        }
    }
    }
}

$name = $userRow['Name'] ?? $name;
$isVerified = !empty($userRow['is_verified']);
$hasPassword = !empty($userRow['password']);

// Stats
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS count FROM events WHERE host_email = ? AND is_deleted = 0");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$events_created = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['count'] ?? 0);

$stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS count
     FROM event_participants ep
     JOIN events e ON ep.event_code = e.event_code
     WHERE ep.user_email = ? AND ep.is_deleted = 0 AND e.is_deleted = 0"
);
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$events_joined = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['count'] ?? 0);

$stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS count
     FROM event_participants ep
     JOIN events e ON ep.event_code = e.event_code
     WHERE ep.user_email = ? AND ep.status = 'approved' AND e.event_date >= CURDATE() AND ep.is_deleted = 0 AND e.is_deleted = 0"
);
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$active_tickets = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['count'] ?? 0);

// Recent Activity (up to 10 items)
$stmt = mysqli_prepare(
    $conn,
    "(SELECT event_name, event_date, location, 'created' AS type, 'host' AS status
      FROM events WHERE host_email = ? AND is_deleted = 0)
     UNION ALL
     (SELECT e.event_name, e.event_date, e.location, 'joined' AS type, ep.status AS status
      FROM event_participants ep
      JOIN events e ON ep.event_code = e.event_code
      WHERE ep.user_email = ? AND ep.is_deleted = 0 AND e.is_deleted = 0)
     ORDER BY event_date DESC
     LIMIT 10"
);
mysqli_stmt_bind_param($stmt, "ss", $email, $email);
mysqli_stmt_execute($stmt);
$actRes = mysqli_stmt_get_result($stmt);
$activities = [];
while ($row = mysqli_fetch_assoc($actRes)) {
    $activities[] = $row;
}
include '../includes/header.php';
?>
<link rel="stylesheet" href="../frontend/SajavatSheet/profile.css?v=5">

<div class="up-page">
    <div class="up-shell">
        <?php if ($flashSuccess !== ''): ?>
            <div class="up-alert success" id="upAlert" role="status">
                <div class="up-alert-main">
                    <i class="fa-solid fa-circle-check"></i>
                    <span><?php echo htmlspecialchars($flashSuccess); ?></span>
                </div>
                <button type="button" class="up-alert-close" aria-label="Dismiss"
                    onclick="document.getElementById('upAlert').remove()">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        <?php endif; ?>

        <?php if ($flashError !== ''): ?>
            <div class="up-alert error" id="upAlertErr" role="alert">
                <div class="up-alert-main">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?php echo htmlspecialchars($flashError); ?></span>
                </div>
                <button type="button" class="up-alert-close" aria-label="Dismiss"
                    onclick="document.getElementById('upAlertErr').remove()">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        <?php endif; ?>

        <?php
            $nameParts = preg_split('/\s+/', trim($name));
            $initials = '';
            foreach ($nameParts as $part) {
                if ($part !== '') {
                    $initials .= strtoupper(substr($part, 0, 1));
                }
                if (strlen($initials) >= 2) break;
            }
            if ($initials === '') $initials = 'MM';
        ?>

        <!-- Clean Top Profile Header + Tabs -->
        <section class="up-header-card">
            <div class="up-header-top">
                <div class="up-initials-avatar" aria-hidden="true"><?php echo htmlspecialchars($initials); ?></div>

                <div class="up-user-meta">
                    <div class="up-user-title">
                        <h1><?php echo htmlspecialchars($name); ?></h1>
                        <?php if ($isVerified): ?>
                            <span class="up-pill verified"><i class="fa-solid fa-circle-check"></i> Verified</span>
                        <?php else: ?>
                            <span class="up-pill unverified"><i class="fa-solid fa-clock"></i> Unverified</span>
                        <?php endif; ?>
                    </div>
                    <div class="up-user-sub">
                        <span><?php echo htmlspecialchars($email); ?></span>
                        <button type="button" class="up-copy-chip" id="copyEmailBtn"
                            data-email="<?php echo htmlspecialchars($email); ?>">
                            <i class="fa-regular fa-copy"></i> Copy
                        </button>
                    </div>
                </div>

                <div class="up-header-actions">
                    <button type="button" class="up-btn up-btn-primary" data-switch-tab="settings">
                        <i class="fa-solid fa-sliders"></i> Edit Profile
                    </button>
                    <a href="../BackendFiles/logout.php" class="up-btn up-btn-secondary">
                        <i class="fa-solid fa-right-from-bracket"></i> Logout
                    </a>
                </div>
            </div>

            <div class="up-tabs" role="tablist" aria-label="Profile sections">
                <button type="button" class="up-tab <?php echo $activeTab === 'overview' ? 'active' : ''; ?>"
                    data-tab="overview" role="tab" aria-selected="<?php echo $activeTab === 'overview' ? 'true' : 'false'; ?>">
                    <i class="fa-regular fa-user"></i> Overview
                </button>
                <button type="button" class="up-tab <?php echo $activeTab === 'activity' ? 'active' : ''; ?>"
                    data-tab="activity" role="tab" aria-selected="<?php echo $activeTab === 'activity' ? 'true' : 'false'; ?>">
                    <i class="fa-solid fa-bolt"></i> Activity
                </button>
                <button type="button" class="up-tab <?php echo $activeTab === 'settings' ? 'active' : ''; ?>"
                    data-tab="settings" role="tab" aria-selected="<?php echo $activeTab === 'settings' ? 'true' : 'false'; ?>">
                    <i class="fa-solid fa-shield-halved"></i> Settings
                </button>
                <button type="button" class="up-tab <?php echo $activeTab === 'contact' ? 'active' : ''; ?>"
                    data-tab="contact" role="tab" aria-selected="<?php echo $activeTab === 'contact' ? 'true' : 'false'; ?>">
                    <i class="fa-solid fa-headset"></i> Contact Us
                </button>
                <button type="button" class="up-tab <?php echo $activeTab === 'faq' ? 'active' : ''; ?>"
                    data-tab="faq" role="tab" aria-selected="<?php echo $activeTab === 'faq' ? 'true' : 'false'; ?>">
                    <i class="fa-regular fa-circle-question"></i> FAQ
                </button>
            </div>
        </section>

        <!-- TAB 1: OVERVIEW -->
        <div class="up-panel <?php echo $activeTab === 'overview' ? 'active' : ''; ?>" id="panel-overview">
            <section class="up-card">
                <h2 class="up-card-title">
                    <span><i class="fa-solid fa-chart-simple"></i> Your Summary</span>
                </h2>
                <div class="up-metrics">
                    <a href="../events/my_events.php" class="up-metric">
                        <strong><?php echo $events_created; ?></strong>
                        <span>Hosted</span>
                    </a>
                    <a href="../events/joined_events.php" class="up-metric">
                        <strong><?php echo $events_joined; ?></strong>
                        <span>Joined</span>
                    </a>
                    <a href="../tickets/my_tickets.php" class="up-metric">
                        <strong><?php echo $active_tickets; ?></strong>
                        <span>Active Passes</span>
                    </a>
                </div>
            </section>

            <section class="up-card">
                <h2 class="up-card-title">
                    <span><i class="fa-regular fa-id-card"></i> Account Information</span>
                </h2>
                <div class="up-info-grid">
                    <div class="up-info-item">
                        <div class="up-info-label">Full Name</div>
                        <div class="up-info-value"><?php echo htmlspecialchars($name); ?></div>
                    </div>
                    <div class="up-info-item">
                        <div class="up-info-label">Email Address</div>
                        <div class="up-info-value"><?php echo htmlspecialchars($email); ?></div>
                    </div>
                    <div class="up-info-item">
                        <div class="up-info-label">Verification Status</div>
                        <div class="up-info-value"><?php echo $isVerified ? 'Verified Account' : 'Pending Verification'; ?></div>
                    </div>
                    <div class="up-info-item">
                        <div class="up-info-label">Password Security</div>
                        <div class="up-info-value"><?php echo $hasPassword ? 'Password Configured' : 'Not Set'; ?></div>
                    </div>
                </div>
            </section>

            <section class="up-card">
                <h2 class="up-card-title">
                    <span><i class="fa-solid fa-clock-rotate-left"></i> Latest Activity</span>
                    <?php if (count($activities) > 3): ?>
                        <button type="button" class="up-copy-chip" data-switch-tab="activity">View All</button>
                    <?php endif; ?>
                </h2>

                <?php if (!empty($activities)): ?>
                    <div class="up-act-list">
                        <?php foreach (array_slice($activities, 0, 3) as $act):
                            $isCreated = ($act['type'] === 'created');
                            $href = $isCreated ? '../events/my_events.php' : '../tickets/my_tickets.php';
                            $st = strtolower($act['status'] ?? 'approved');
                            if (!in_array($st, ['host', 'approved', 'pending', 'rejected'], true)) $st = 'approved';
                        ?>
                            <a href="<?php echo $href; ?>" class="up-act-row">
                                <span class="up-act-badge <?php echo $isCreated ? 'created' : 'joined'; ?>">
                                    <i class="fa-solid <?php echo $isCreated ? 'fa-bullhorn' : 'fa-ticket'; ?>"></i>
                                </span>
                                <div class="up-act-body">
                                    <div class="up-act-name"><?php echo htmlspecialchars($act['event_name']); ?></div>
                                    <div class="up-act-sub">
                                        <?php echo date('d M Y', strtotime($act['event_date'])); ?>
                                        <?php if (!empty($act['location'])): ?>
                                            &middot; <?php echo htmlspecialchars($act['location']); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <span class="up-status-tag <?php echo $st; ?>"><?php echo $isCreated ? 'Host' : ucfirst($st); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="up-empty">
                        <i class="fa-regular fa-calendar-xmark"></i>
                        <p>No recent events yet. Create or join an event to get started.</p>
                        <a href="../events/event_search.php" class="up-btn up-btn-primary">Explore Events</a>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <!-- TAB 2: ACTIVITY -->
        <div class="up-panel <?php echo $activeTab === 'activity' ? 'active' : ''; ?>" id="panel-activity">
            <section class="up-card">
                <h2 class="up-card-title">
                    <span><i class="fa-solid fa-bolt"></i> All Recent Activity</span>
                </h2>
                <?php if (!empty($activities)): ?>
                    <div class="up-act-list">
                        <?php foreach ($activities as $act):
                            $isCreated = ($act['type'] === 'created');
                            $href = $isCreated ? '../events/my_events.php' : '../tickets/my_tickets.php';
                            $st = strtolower($act['status'] ?? 'approved');
                            if (!in_array($st, ['host', 'approved', 'pending', 'rejected'], true)) $st = 'approved';
                        ?>
                            <a href="<?php echo $href; ?>" class="up-act-row">
                                <span class="up-act-badge <?php echo $isCreated ? 'created' : 'joined'; ?>">
                                    <i class="fa-solid <?php echo $isCreated ? 'fa-bullhorn' : 'fa-ticket'; ?>"></i>
                                </span>
                                <div class="up-act-body">
                                    <div class="up-act-name"><?php echo htmlspecialchars($act['event_name']); ?></div>
                                    <div class="up-act-sub">
                                        <?php echo date('d M Y', strtotime($act['event_date'])); ?>
                                        <?php if (!empty($act['location'])): ?>
                                            &middot; <?php echo htmlspecialchars($act['location']); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <span class="up-status-tag <?php echo $st; ?>"><?php echo $isCreated ? 'Host' : ucfirst($st); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="up-empty">
                        <i class="fa-regular fa-calendar-xmark"></i>
                        <p>You haven't hosted or joined any events yet.</p>
                        <a href="../events/create_event.php" class="up-btn up-btn-primary">Create an Event</a>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <!-- TAB 3: SETTINGS (Inline Edit + Danger Zone) -->
        <div class="up-panel <?php echo $activeTab === 'settings' ? 'active' : ''; ?>" id="panel-settings">
            <section class="up-card">
                <h2 class="up-card-title">
                    <span><i class="fa-solid fa-user-pen"></i> Edit Profile & Password</span>
                </h2>
                <form method="POST" class="up-form" autocomplete="off">
                    <?php echo mm_csrf_field(); ?>
                    <div class="up-form-grid">
                        <div class="up-field">
                            <label for="upName">Full Name</label>
                            <?php if ($nameCooldown['locked']): ?>
                                <input type="text" id="upName" class="up-input up-input-locked"
                                    value="<?php echo htmlspecialchars($name); ?>" readonly disabled>
                                <p class="up-hint">Name can be changed again in <?php echo $nameCooldown['days_left']; ?> day(s) (on <?php echo date('d M Y', $nameCooldown['unlock_ts']); ?>).</p>
                            <?php else: ?>
                                <input type="text" id="upName" name="name" class="up-input"
                                    value="<?php echo htmlspecialchars($name); ?>" required>
                                <p class="up-hint">Once changed, your name can only be updated again after 7 days.</p>
                            <?php endif; ?>
                        </div>
                        <div class="up-field">
                            <label for="upEmail">Email Address</label>
                            <input type="email" id="upEmail" class="up-input up-input-locked"
                                value="<?php echo htmlspecialchars($email); ?>" readonly disabled>
                            <p class="up-hint">Email address cannot be changed.</p>
                        </div>
                    </div>

                    <div class="up-divider"></div>

                    <?php $bothLocked = ($nameCooldown['locked'] && $pwCooldown['locked']); ?>

                    <div class="up-field">
                        <label for="upOldPw">Current Password <?php echo $hasPassword ? '(required to save changes)' : '(optional — no password set yet)'; ?></label>
                        <input type="password" id="upOldPw" name="old_password"
                            class="up-input <?php echo $bothLocked ? 'up-input-locked' : ''; ?>"
                            placeholder="<?php echo $bothLocked ? 'All changes are currently on 7-day cooldown' : ($hasPassword ? 'Enter current password' : 'Leave blank if signing in via Google'); ?>"
                            autocomplete="new-password"
                            readonly <?php echo $bothLocked ? 'disabled' : 'onfocus="this.removeAttribute(\'readonly\');"' . ($hasPassword ? ' required' : ''); ?>>
                    </div>

                    <div class="up-form-grid">
                        <div class="up-field">
                            <label for="upNewPw">New Password (optional)</label>
                            <div class="up-input-wrap">
                                <input type="password" id="upNewPw" name="new_password"
                                    class="up-input <?php echo $pwCooldown['locked'] ? 'up-input-locked' : ''; ?>"
                                    placeholder="<?php echo $pwCooldown['locked'] ? 'Locked for ' . $pwCooldown['days_left'] . ' day(s)' : 'Leave blank to keep current'; ?>"
                                    <?php echo $pwCooldown['locked'] ? 'readonly disabled' : ''; ?>>
                                <?php if (!$pwCooldown['locked']): ?>
                                    <button type="button" class="up-eye-btn" data-toggle-pw="upNewPw" aria-label="Show password">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="up-field">
                            <label for="upConfirmPw">Confirm New Password</label>
                            <div class="up-input-wrap">
                                <input type="password" id="upConfirmPw" name="confirm_password"
                                    class="up-input <?php echo $pwCooldown['locked'] ? 'up-input-locked' : ''; ?>"
                                    placeholder="<?php echo $pwCooldown['locked'] ? 'Locked for ' . $pwCooldown['days_left'] . ' day(s)' : 'Repeat new password'; ?>"
                                    <?php echo $pwCooldown['locked'] ? 'readonly disabled' : ''; ?>>
                                <?php if (!$pwCooldown['locked']): ?>
                                    <button type="button" class="up-eye-btn" data-toggle-pw="upConfirmPw" aria-label="Show password">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php if ($pwCooldown['locked']): ?>
                        <p class="up-hint">Password can be changed again in <?php echo $pwCooldown['days_left']; ?> day(s) (on <?php echo date('d M Y', $pwCooldown['unlock_ts']); ?>).</p>
                    <?php else: ?>
                        <p class="up-hint">New passwords must be 8–72 characters with an uppercase letter, number, and symbol. Once changed, password can be updated again after 7 days.</p>
                    <?php endif; ?>

                    <div class="up-action-row">
                        <button type="submit" name="update_profile" class="up-btn up-btn-primary" <?php echo $bothLocked ? 'disabled style="opacity:0.6;cursor:not-allowed;"' : ''; ?>>
                            <i class="fa-solid fa-floppy-disk"></i> Save Changes
                        </button>
                    </div>
                </form>
            </section>

            <section class="up-danger">
                <h3><i class="fa-solid fa-triangle-exclamation"></i> Delete Account</h3>
                <p>Permanently remove your account, hosted events, and ticket registrations. This cannot be undone.</p>
                <div class="up-action-row">
                    <button type="button" class="up-btn up-btn-danger" id="openDeleteModalBtn">
                        <i class="fa-solid fa-trash-can"></i> Delete Account
                    </button>
                </div>
            </section>
        </div>

        <!-- TAB 4: CONTACT US -->
        <div class="up-panel <?php echo $activeTab === 'contact' ? 'active' : ''; ?>" id="panel-contact">
            <section class="up-card">
                <h2 class="up-card-title">
                    <span><i class="fa-solid fa-headset"></i> Contact Support</span>
                </h2>
                <div class="up-contact-grid">
                    <a href="tel:+918849051678" class="up-contact-card">
                        <span class="up-contact-icon"><i class="fa-solid fa-phone"></i></span>
                        <div class="up-contact-meta">
                            <span>Contact No</span>
                            <strong>+91 8849051678</strong>
                        </div>
                    </a>

                    <a href="mailto:majamameet@gmail.com" class="up-contact-card">
                        <span class="up-contact-icon"><i class="fa-solid fa-envelope"></i></span>
                        <div class="up-contact-meta">
                            <span>Email</span>
                            <strong>majamameet@gmail.com</strong>
                        </div>
                    </a>

                    <a href="https://wa.me/918849051678?text=Hello%20MajamaMeet%2C%20I%20need%20help!" target="_blank" rel="noopener" class="up-contact-card">
                        <span class="up-contact-icon"><i class="fa-brands fa-whatsapp"></i></span>
                        <div class="up-contact-meta">
                            <span>WhatsApp</span>
                            <strong>Chat on WhatsApp</strong>
                        </div>
                    </a>

                    <a href="https://instagram.com/majamameet_" target="_blank" rel="noopener" class="up-contact-card">
                        <span class="up-contact-icon"><i class="fa-brands fa-instagram"></i></span>
                        <div class="up-contact-meta">
                            <span>Instagram</span>
                            <strong>@majamameet_</strong>
                        </div>
                    </a>
                </div>
            </section>
        </div>

        <!-- TAB 5: FAQ -->
        <div class="up-panel <?php echo $activeTab === 'faq' ? 'active' : ''; ?>" id="panel-faq">
            <section class="up-card">
                <h2 class="up-card-title">
                    <span><i class="fa-regular fa-circle-question"></i> Frequently Asked Questions</span>
                    <a href="../pages/FAQ.php" class="up-copy-chip">Full FAQ</a>
                </h2>
                <div class="up-faq-list">
                    <details class="up-faq-item" open>
                        <summary>What is MajamaMeet? <i class="fa-solid fa-chevron-down"></i></summary>
                        <p>MajamaMeet is a free online event management platform where you can create, host, and join events with instant QR tickets and participant approvals.</p>
                    </details>
                    <details class="up-faq-item">
                        <summary>How do I create or join an event? <i class="fa-solid fa-chevron-down"></i></summary>
                        <p>Use <strong>Create Event</strong> from the sidebar to publish an event and get a 12-character invite code, or use <strong>Join Event</strong> to search and register with a host's code.</p>
                    </details>
                    <details class="up-faq-item">
                        <summary>How does ticket QR scanning work? <i class="fa-solid fa-chevron-down"></i></summary>
                        <p>Every approved attendee receives a digital QR pass in <strong>My Tickets</strong>. Hosts can open <strong>Scan Tickets</strong> in any phone or laptop browser to verify entry in real time.</p>
                    </details>
                    <details class="up-faq-item">
                        <summary>Why can't I change my email or update name/password again right away? <i class="fa-solid fa-chevron-down"></i></summary>
                        <p>Your account email is permanently locked to protect your hosted events and tickets. Display name and password changes have a 7-day security cooldown between updates.</p>
                    </details>
                </div>
            </section>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="up-modal-backdrop" id="deleteModal" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
    <div class="up-modal">
        <h4 id="deleteModalTitle">Delete your account?</h4>
        <p>This permanently deletes <strong><?php echo htmlspecialchars($email); ?></strong>, your hosted events, and your registrations. Enter your current password to confirm.</p>
        <form action="../BackendFiles/delete_account.php" method="POST" class="up-form" autocomplete="off" style="margin: 0;">
            <?php echo mm_csrf_field(); ?>
            <div class="up-field">
                <label for="deleteConfirmPw">Current Password</label>
                <input type="password" id="deleteConfirmPw" name="confirm_password" class="up-input"
                    placeholder="Enter your current password" autocomplete="new-password"
                    readonly onfocus="this.removeAttribute('readonly');" required>
            </div>
            <div class="up-modal-actions">
                <button type="button" class="up-btn up-btn-secondary" id="cancelDeleteBtn">Cancel</button>
                <button type="submit" name="delete" class="up-btn up-btn-danger">
                    <i class="fa-solid fa-trash-can"></i> Yes, Delete
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const tabs = document.querySelectorAll('.up-tab[data-tab]');
    const panels = document.querySelectorAll('.up-panel');

    function activateTab(tabName) {
        tabs.forEach(function (t) {
            const active = t.getAttribute('data-tab') === tabName;
            t.classList.toggle('active', active);
            t.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach(function (p) {
            p.classList.toggle('active', p.id === 'panel-' + tabName);
        });
    }

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            activateTab(tab.getAttribute('data-tab'));
        });
    });

    document.querySelectorAll('[data-switch-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            activateTab(btn.getAttribute('data-switch-tab'));
        });
    });

    // Copy email
    const copyBtn = document.getElementById('copyEmailBtn');
    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            const val = copyBtn.getAttribute('data-email');
            if (!val || !navigator.clipboard) return;
            const orig = copyBtn.innerHTML;
            navigator.clipboard.writeText(val).then(function () {
                copyBtn.innerHTML = '<i class="fa-solid fa-check"></i> Copied';
                setTimeout(function () { copyBtn.innerHTML = orig; }, 1500);
            });
        });
    }

    // Password visibility toggles
    document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById(btn.getAttribute('data-toggle-pw'));
            const icon = btn.querySelector('i');
            if (!input) return;
            const isPw = input.type === 'password';
            input.type = isPw ? 'text' : 'password';
            if (icon) {
                icon.classList.toggle('fa-eye', !isPw);
                icon.classList.toggle('fa-eye-slash', isPw);
            }
        });
    });

    // Delete modal
    const modal = document.getElementById('deleteModal');
    const openBtn = document.getElementById('openDeleteModalBtn');
    const cancelBtn = document.getElementById('cancelDeleteBtn');
    const deletePwInput = document.getElementById('deleteConfirmPw');

    function closeDeleteModal() {
        if (modal) modal.classList.remove('open');
        if (deletePwInput) deletePwInput.value = '';
    }

    if (openBtn && modal) {
        openBtn.addEventListener('click', function () {
            if (deletePwInput) deletePwInput.value = '';
            modal.classList.add('open');
        });
    }
    if (cancelBtn && modal) {
        cancelBtn.addEventListener('click', closeDeleteModal);
    }
    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeDeleteModal();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.classList.contains('open')) {
                closeDeleteModal();
            }
        });
    }
})();
</script>

<?php include '../includes/footer.php'; ?>
