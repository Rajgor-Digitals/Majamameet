<?php
require_once '../includes/security.php';
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: ../events/my_events.php");
    exit();
}

$event_id = intval($_GET['id']);
$host_email = $_SESSION['email'];

// Fetch event details (active host-owned only)
$sql = "SELECT * FROM events WHERE event_id = ? AND host_email = ? AND is_deleted = 0 LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    mm_handle_db_error($conn, 'edit_event fetch prepare');
}
mysqli_stmt_bind_param($stmt, "is", $event_id, $host_email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) !== 1) {
    header("Location: ../events/my_events.php");
    exit();
}

$event = mysqli_fetch_assoc($result);
$booked_tickets = max(0, (int) $event['total_tickets'] - (int) $event['remaining_tickets']);

$success = "";
$error = "";

// Update Event Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_event'])) {
    if (!mm_verify_csrf()) {
        $error = "Your session expired. Please refresh and try again.";
    } else {
    $event_name = trim($_POST['event_name'] ?? '');
    $event_date = trim($_POST['event_date'] ?? '');
    $event_time = trim($_POST['event_time'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $total_tickets = intval($_POST['total_tickets'] ?? 0);

    $dateObj = DateTime::createFromFormat('Y-m-d', $event_date);
    $validDate = ($dateObj && $dateObj->format('Y-m-d') === $event_date);

    if ($event_name === '' || $event_date === '' || $event_time === '' || $location === '' || $description === '') {
        $error = "Please fill in all required event fields.";
    } elseif (mb_strlen($event_name) > 100) {
        $error = "Event title must be 100 characters or fewer.";
    } elseif (mb_strlen($description) > 300) {
        $error = "Description must be 300 characters or fewer.";
    } elseif (!$validDate) {
        $error = "Please enter a valid event date.";
    } elseif ($total_tickets < 1) {
        $error = "Total tickets must be at least 1.";
    } else {
        $new_image_path = $event['event_image'] ?? null;
        $uploaded_new_image = false;
        $remove_current_image = (($_POST['remove_image'] ?? '0') === '1');

        if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['event_image']['error'] !== UPLOAD_ERR_OK) {
                $error = "Failed to upload image. Please try again.";
            } else {
                $file_name = $_FILES['event_image']['name'];
                $file_tmp = $_FILES['event_image']['tmp_name'];
                $file_size = $_FILES['event_image']['size'];
                $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed_mime = ['image/jpeg', 'image/png', 'image/webp'];
                $imgInfo = @getimagesize($file_tmp);

                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $error = "Only JPG, JPEG, PNG, and WebP files are allowed.";
                } elseif ($file_size > 3 * 1024 * 1024) {
                    $error = "Image size must not exceed 3 MB.";
                } elseif ($imgInfo === false || !in_array($imgInfo['mime'] ?? '', $allowed_mime, true)) {
                    $error = "Uploaded file is not a valid JPG, PNG, or WebP image.";
                } else {
                    if (!is_dir("../uploads")) {
                        mkdir("../uploads", 0755, true);
                    }
                    $new_name = uniqid("event_", true) . "." . $ext;
                    $candidate_path = "uploads/" . $new_name;
                    if (move_uploaded_file($file_tmp, "../" . $candidate_path)) {
                        $new_image_path = $candidate_path;
                        $uploaded_new_image = true;
                    } else {
                        $error = "Failed to save uploaded image.";
                    }
                }
            }
        }

        if ($error === "" && !$uploaded_new_image && $remove_current_image) {
            $new_image_path = null;
        }

        if ($error === "") {
            mysqli_begin_transaction($conn);
            try {
                $lock_stmt = mysqli_prepare($conn, "SELECT total_tickets, remaining_tickets, event_image FROM events WHERE event_id = ? AND host_email = ? FOR UPDATE");
                mysqli_stmt_bind_param($lock_stmt, "is", $event_id, $host_email);
                mysqli_stmt_execute($lock_stmt);
                $locked = mysqli_fetch_assoc(mysqli_stmt_get_result($lock_stmt));
                if (!$locked) {
                    throw new Exception('Event not found.');
                }

                $live_booked = max(0, (int) $locked['total_tickets'] - (int) $locked['remaining_tickets']);
                if ($total_tickets < $live_booked) {
                    mysqli_rollback($conn);
                    if ($uploaded_new_image && file_exists("../" . $new_image_path)) {
                        @unlink("../" . $new_image_path);
                    }
                    $error = "You already have {$live_booked} booked participant(s). Total tickets cannot be less than {$live_booked}.";
                } else {
                    $new_remaining = $total_tickets - $live_booked;
                    $update_sql = "UPDATE events
                                   SET event_name = ?, event_date = ?, event_time = ?, location = ?, description = ?, total_tickets = ?, remaining_tickets = ?, event_image = ?
                                   WHERE event_id = ? AND host_email = ?";
                    $update_stmt = mysqli_prepare($conn, $update_sql);
                    if (!$update_stmt) {
                        throw new Exception('Update prepare failed');
                    }
                    mysqli_stmt_bind_param(
                        $update_stmt,
                        "sssssiisis",
                        $event_name,
                        $event_date,
                        $event_time,
                        $location,
                        $description,
                        $total_tickets,
                        $new_remaining,
                        $new_image_path,
                        $event_id,
                        $host_email
                    );

                    if (!mysqli_stmt_execute($update_stmt)) {
                        throw new Exception('Execute failed');
                    }

                    mysqli_commit($conn);
                    if (($uploaded_new_image || $remove_current_image) && !empty($locked['event_image']) && $locked['event_image'] !== $new_image_path && file_exists("../" . $locked['event_image'])) {
                        @unlink("../" . $locked['event_image']);
                    }
                    $_SESSION['mm_flash'] = ['type' => 'success', 'message' => 'Event updated successfully.'];
                    header("Location: edit_event.php?id=" . $event_id);
                    exit();
                }
            } catch (Throwable $e) {
                mysqli_rollback($conn);
                if ($uploaded_new_image && file_exists("../" . $new_image_path)) {
                    @unlink("../" . $new_image_path);
                }
                $error = "Failed to update event. Please try again.";
            }
        }
    }
    }
}

// Soft Delete Event Logic (keeps data & cover image in DB/disk, hides from frontend)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_event'])) {
    if (!mm_verify_csrf()) {
        $error = "Your session expired. Please refresh and try again.";
    } else {
        $conn->begin_transaction();
        try {
            $lock_sql = $conn->prepare("SELECT event_code, event_name FROM events WHERE event_id = ? AND host_email = ? AND is_deleted = 0 FOR UPDATE");
            $lock_sql->bind_param("is", $event_id, $host_email);
            $lock_sql->execute();
            $lock_row = $lock_sql->get_result()->fetch_assoc();

            if (!$lock_row) {
                $conn->rollback();
                $error = "Event not found or already deleted.";
            } else {
                $del_participants = $conn->prepare("UPDATE event_participants SET is_deleted = 1, deleted_at = NOW() WHERE event_code = ? AND is_deleted = 0");
                $del_participants->bind_param("s", $lock_row['event_code']);
                $del_participants->execute();

                $del_event = $conn->prepare("UPDATE events SET is_deleted = 1, deleted_at = NOW() WHERE event_id = ? AND host_email = ? AND is_deleted = 0");
                $del_event->bind_param("is", $event_id, $host_email);
                $del_event->execute();

                if ($del_event->affected_rows !== 1) {
                    throw new Exception('Failed to delete event');
                }

                $conn->commit();
                $_SESSION['mm_flash'] = ['type' => 'success', 'message' => 'Deleted "' . $lock_row['event_name'] . '" successfully.'];
                header("Location: ../events/my_events.php");
                exit();
            }
        } catch (Throwable $e) {
            $conn->rollback();
            $error = "Failed to delete event. Please try again.";
        }
    }
}

include '../includes/header.php';
?>
<head>
    <title>MajamaMeet | Edit Event</title>
    <link rel="stylesheet" href="../frontend/SajavatSheet/edit_event.css?v=5">
</head>

<div class="ee-page">
    <div class="ee-container">
        <div class="ee-header">
            <a href="../events/my_events.php" class="ee-back-link">
                <i class="fa-solid fa-arrow-left"></i> Back to Created Events
            </a>
            <div class="ee-title-row">
                <h1>Edit Event</h1>
            </div>
            <p class="ee-subtitle">Update event details, schedule, venue, and ticket capacity.</p>
        </div>

        <?php if (!empty($success)): ?>
            <div class="ee-alert success" id="eeAlertOk" role="status">
                <div class="ee-alert-main">
                    <i class="fa-solid fa-circle-check"></i>
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
                <button type="button" class="ee-alert-close" aria-label="Dismiss"
                    onclick="document.getElementById('eeAlertOk').remove()">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="ee-alert error" id="eeAlertErr" role="alert">
                <div class="ee-alert-main">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
                <button type="button" class="ee-alert-close" aria-label="Dismiss"
                    onclick="document.getElementById('eeAlertErr').remove()">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        <?php endif; ?>

        <div class="ee-grid">
            <!-- Left: Edit Form -->
            <section class="ee-card">
                <h2 class="ee-card-title"><i class="fa-solid fa-pen-to-square"></i> Event Details</h2>
                <form class="ee-form" method="POST" id="editEventForm" enctype="multipart/form-data" data-mm-pending="Saving Changes...">
                    <?php echo mm_csrf_field(); ?>
                    <div class="ee-field">
                        <label for="eventName">Event Name</label>
                        <input type="text" id="eventName" name="event_name" class="ee-input" maxlength="100"
                            value="<?php echo htmlspecialchars($event['event_name']); ?>" required>
                    </div>

                    <div class="ee-form-row">
                        <div class="ee-field">
                            <label for="eventDate">Event Date</label>
                            <input type="date" id="eventDate" name="event_date" class="ee-input"
                                value="<?php echo htmlspecialchars($event['event_date']); ?>" required>
                        </div>
                        <div class="ee-field">
                            <label for="eventTime">Event Time</label>
                            <input type="time" id="eventTime" name="event_time" class="ee-input"
                                value="<?php echo htmlspecialchars($event['event_time']); ?>" required>
                        </div>
                    </div>

                    <div class="ee-field">
                        <label for="eventLocation">Location / Venue</label>
                        <input type="text" id="eventLocation" name="location" class="ee-input"
                            value="<?php echo htmlspecialchars($event['location']); ?>" required>
                    </div>

                    <div class="ee-field">
                        <label for="eventDescription">Description</label>
                        <textarea id="eventDescription" name="description" class="ee-textarea" rows="4" maxlength="300" required><?php echo htmlspecialchars($event['description']); ?></textarea>
                    </div>

                    <div class="ee-field">
                        <label for="totalTicketsInput">Total Tickets</label>
                        <input type="number" id="totalTicketsInput" name="total_tickets" class="ee-input"
                            value="<?php echo (int) $event['total_tickets']; ?>" min="<?php echo max(1, $booked_tickets); ?>" required>
                        <p class="ee-hint">Booked participants: <strong><?php echo $booked_tickets; ?></strong>. Total capacity cannot be set below <?php echo $booked_tickets; ?>.</p>
                    </div>

                    <div class="ee-field">
                        <label for="eventImageInput">Event Cover Photo</label>
                        <?php
                            $hasCurrentImg = !empty($event['event_image']) && file_exists("../" . $event['event_image']);
                            $currentImgSrc = $hasCurrentImg ? ("../" . $event['event_image']) : "";
                        ?>
                        <div class="ee-photo-box">
                            <input type="hidden" name="remove_image" id="removeImageFlag" value="0">
                            <div class="ee-photo-preview <?php echo $hasCurrentImg ? '' : 'empty'; ?>" id="eePhotoPreview">
                                <?php if ($hasCurrentImg): ?>
                                    <img src="<?php echo htmlspecialchars($currentImgSrc); ?>" alt="Current event cover" id="eePhotoImg" decoding="async" fetchpriority="high">
                                <?php else: ?>
                                    <div class="ee-photo-placeholder" id="eePhotoPlaceholder">
                                        <i class="fa-regular fa-image"></i>
                                        <span>No cover photo uploaded</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="ee-photo-actions">
                                <label for="eventImageInput" class="ee-upload-btn" id="eeUploadLabel">
                                    <i class="fa-solid fa-camera"></i> <?php echo $hasCurrentImg ? 'Change Cover Photo' : 'Upload Cover Photo'; ?>
                                </label>
                                <button type="button" class="ee-remove-photo-btn" id="eeRemovePhotoBtn"
                                    style="<?php echo $hasCurrentImg ? '' : 'display:none;'; ?>">
                                    <i class="fa-regular fa-trash-can"></i> Remove Photo
                                </button>
                            </div>
                            <input type="file" id="eventImageInput" name="event_image"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="ee-file-hidden">
                            <p class="ee-hint">Optional. JPG, JPEG, PNG, or WebP up to 3 MB.</p>
                        </div>
                    </div>

                    <div class="ee-actions">
                        <button type="submit" name="update_event" class="ee-btn ee-btn-primary">
                            <i class="fa-solid fa-floppy-disk"></i> Save Changes
                        </button>
                    </div>
                </form>
            </section>

            <!-- Right: Summary & Danger Zone -->
            <div class="ee-side">
                <section class="ee-card">
                    <h2 class="ee-card-title"><i class="fa-solid fa-ticket"></i> Capacity Summary</h2>
                    <div class="ee-summary-list">
                        <div class="ee-summary-row">
                            <span class="ee-summary-label">Event Code</span>
                            <span class="ee-summary-val"><?php echo htmlspecialchars($event['event_code']); ?></span>
                        </div>
                        <div class="ee-summary-row">
                            <span class="ee-summary-label">Booked Tickets</span>
                            <span class="ee-summary-val"><?php echo $booked_tickets; ?></span>
                        </div>
                        <div class="ee-summary-row">
                            <span class="ee-summary-label">Remaining Tickets</span>
                            <span class="ee-summary-val"><?php echo (int) $event['remaining_tickets']; ?></span>
                        </div>
                        <div class="ee-summary-row">
                            <span class="ee-summary-label">Total Capacity</span>
                            <span class="ee-summary-val"><?php echo (int) $event['total_tickets']; ?></span>
                        </div>
                    </div>
                    <a href="../events/view_participants.php?event_code=<?php echo urlencode($event['event_code']); ?>" class="ee-btn ee-btn-secondary">
                        <i class="fa-solid fa-users"></i> View Participants
                    </a>
                </section>

                <section class="ee-danger-card">
                    <h2><i class="fa-solid fa-triangle-exclamation"></i> Danger Zone</h2>
                    <p>Deleting this event will permanently remove the event, its cover image, and all participant registrations.</p>
                    <div class="ee-actions">
                        <button type="button" class="ee-btn ee-btn-danger" id="openDeleteEventModalBtn">
                            <i class="fa-solid fa-trash-can"></i> Delete Event
                        </button>
                    </div>
                </section>
            </div>
        </div>
    </div>
</div>

<!-- Delete Event Confirmation Modal -->
<div class="ee-modal-backdrop" id="deleteEventModal" role="dialog" aria-modal="true" aria-labelledby="deleteEventTitle">
    <div class="ee-modal">
        <h3 id="deleteEventTitle">Delete this event?</h3>
        <p>This will permanently delete <strong><?php echo htmlspecialchars($event['event_name']); ?></strong> and remove all <?php echo $booked_tickets; ?> participant registration(s).</p>
        <form method="POST" style="margin: 0;" data-mm-pending="Deleting...">
            <?php echo mm_csrf_field(); ?>
            <div class="ee-modal-actions">
                <button type="button" class="ee-btn ee-btn-secondary" id="cancelDeleteEventBtn">Cancel</button>
                <button type="submit" name="delete_event" class="ee-btn ee-btn-danger">
                    <i class="fa-solid fa-trash-can"></i> Yes, Delete Event
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const form = document.getElementById('editEventForm');
    const bookedTickets = <?php echo $booked_tickets; ?>;

    if (form) {
        form.addEventListener('submit', function (e) {
            const totalTickets = parseInt(document.getElementById('totalTicketsInput').value, 10);
            if (isNaN(totalTickets) || totalTickets < bookedTickets) {
                e.preventDefault();
                if (window.mmNotify) {
                    window.mmNotify('You already have ' + bookedTickets + ' booked participant(s). Total tickets cannot be less than ' + bookedTickets + '.', 'error');
                }
            }
        });
    }

    const modal = document.getElementById('deleteEventModal');
    const openBtn = document.getElementById('openDeleteEventModalBtn');
    const cancelBtn = document.getElementById('cancelDeleteEventBtn');
    const imgInput = document.getElementById('eventImageInput');
    const photoPreview = document.getElementById('eePhotoPreview');
    const removeFlag = document.getElementById('removeImageFlag');
    const removePhotoBtn = document.getElementById('eeRemovePhotoBtn');
    const uploadLabel = document.getElementById('eeUploadLabel');

    if (imgInput && photoPreview) {
        imgInput.addEventListener('change', function () {
            const file = imgInput.files && imgInput.files[0];
            if (!file) return;
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                if (window.mmNotify) window.mmNotify('Only JPG, JPEG, PNG, and WebP files are allowed.', 'error');
                imgInput.value = '';
                return;
            }
            if (file.size > 3 * 1024 * 1024) {
                if (window.mmNotify) window.mmNotify('Image size must not exceed 3 MB.', 'error');
                imgInput.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = function (ev) {
                photoPreview.classList.remove('empty');
                photoPreview.innerHTML = '<img src="' + ev.target.result + '" alt="New event cover">';
                if (removeFlag) removeFlag.value = '0';
                if (removePhotoBtn) removePhotoBtn.style.display = 'inline-flex';
                if (uploadLabel) uploadLabel.innerHTML = '<i class="fa-solid fa-camera"></i> Change Cover Photo';
            };
            reader.readAsDataURL(file);
        });
    }

    if (removePhotoBtn && photoPreview) {
        removePhotoBtn.addEventListener('click', function () {
            if (imgInput) imgInput.value = '';
            if (removeFlag) removeFlag.value = '1';
            photoPreview.classList.add('empty');
            photoPreview.innerHTML = '<div class="ee-photo-placeholder"><i class="fa-regular fa-image"></i><span>No cover photo uploaded</span></div>';
            removePhotoBtn.style.display = 'none';
            if (uploadLabel) uploadLabel.innerHTML = '<i class="fa-solid fa-camera"></i> Upload Cover Photo';
        });
    }

    if (openBtn && modal) {
        openBtn.addEventListener('click', function () { modal.classList.add('open'); });
    }
    if (cancelBtn && modal) {
        cancelBtn.addEventListener('click', function () { modal.classList.remove('open'); });
    }
    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) modal.classList.remove('open');
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.classList.contains('open')) {
                modal.classList.remove('open');
            }
        });
    }
})();
</script>

<?php include '../includes/footer.php'; ?>
