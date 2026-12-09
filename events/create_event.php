<link rel="stylesheet" href="../frontend/SajavatSheet/create_event.css">

<?php
include '../includes/header.php';
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$success = "";
$error = "";

// Event Creation Logic
if (isset($_POST['create_event'])) {
    $event_name = mysqli_real_escape_string($conn, $_POST['event_name']);
    $event_date = mysqli_real_escape_string($conn, $_POST['event_date']);
    $event_time = mysqli_real_escape_string($conn, $_POST['event_time']);
    $location = mysqli_real_escape_string($conn, $_POST['location']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $total_tickets = intval($_POST['total_tickets']);
    // ✅ Handle is_private
    $is_private = isset($_POST['is_private']) ? 1 : 0;
    $approval_required = $is_private; // Logic: Private events require approval

    $host_email = $_SESSION['email'];

    $today = date('Y-m-d');
    $three_years_later = date('Y-m-d', strtotime('+3 years'));
    $selected_datetime = strtotime("$event_date $event_time");
    $current_time = time();

    // Validate date/time and tickets
    if ($selected_datetime < $current_time) {
        $error = "Event date/time cannot be in the past.";
    } elseif ($event_date > $three_years_later) {
        $error = "Event date cannot be more than 3 years from today.";
    } elseif ($total_tickets < 1) {
        $error = "Total tickets must be at least 1.";
    } else {

        // Handle file upload
        $image_path = null;
        if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] == 0) {
            $file_name = $_FILES['event_image']['name'];
            $file_tmp = $_FILES['event_image']['tmp_name'];
            $file_size = $_FILES['event_image']['size'];

            $allowed_ext = ['jpg', 'jpeg', 'png'];
            $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed_ext)) {
                $error = "❌ Only JPG, JPEG, PNG files are allowed.";
            } elseif ($file_size > 3 * 1024 * 1024) {
                $error = "❌ File size must not exceed 3 MB.";
            } else {
                if (!is_dir("../uploads")) {
                    mkdir("../uploads", 0777, true);
                }
                $new_name = uniqid("event_", true) . "." . $ext;
                $image_path = "uploads/" . $new_name;

                if (!move_uploaded_file($file_tmp, "../" . $image_path)) {
                    $error = "❌ Failed to upload image.";
                }
            }
        }

        if (empty($error)) {
            // Generate event code
            $event_code = strtoupper(substr(str_shuffle("0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 12));

            // Insert into DB including event_image, is_private, approval_required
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
                $success = "🎉 Event created successfully!<br>Your Event Code is: <b>$event_code</b>. You can find it in the <i>Created Event</i> section.";
            } else {
                $error = "❌ Failed to create event. Please try again.";
            }
        }
    }
}
?>

<?php if (!empty($success)): ?>
    <div id="toast" class="toast"><?php echo strip_tags($success); ?></div>
    <script>
        document.getElementById("toast").classList.add("show");
        setTimeout(function () { document.getElementById("toast").classList.remove("show"); }, 7500);
    </script>
<?php endif; ?>

<head>
    <title> MajamaMeet | Create Event </title>
</head>

<div class="form-container">
    <form class="create-form" method="POST" enctype="multipart/form-data">
        <h2>Create New Event</h2>

        <?php if (!empty($error))
            echo "<div class='error'>$error</div>"; ?>

        <input type="text" name="event_name" placeholder="Enter Event Name" required>

        <input type="file" name="event_image" id="event_image" accept="image/*">
        <div class="date-hint">* Upload an event picture (Max 3MB, JPG/PNG).</div>

        <!-- Image preview -->
        <img id="imagePreview" src="" alt="Event Image Preview"
            style="display:none; max-width:200px; margin-top:10px; margin-bottom:10px; border-radius:8px; border:1px solid #ccc;">

        <?php
        $today = date('Y-m-d');
        $max_date = date('Y-m-d', strtotime('+3 years'));
        ?>
        <input type="date" name="event_date" id="event_date" required min="<?php echo $today; ?>"
            max="<?php echo $max_date; ?>">
        <div class="date-hint">* Select a date between today and <?php echo date('d M Y', strtotime('+3 years')); ?>.
        </div>

        <input type="time" name="event_time" id="event_time" required disabled>
        <div class="date-hint">* Select appropriate time according to 24-hour format.</div>

        <input type="text" name="location" placeholder="Location" required>
        <textarea name="description" placeholder="Event Description" rows="4" required></textarea>

        <input type="number" name="total_tickets" placeholder="Total Tickets" required min="1">

        <div style="margin: 15px 0; display: flex; align-items: center; gap: 10px;">
            <input type="checkbox" name="is_private" id="is_private" value="1" style="width: auto; margin: 0;">
            <label for="is_private" style="cursor: pointer; font-size: 1rem; color: var(--text-color);">🔒 Make this
                event Private (Approval Required)</label>
        </div>

        <button type="submit" name="create_event">Create Event</button>
    </form>

    <a href="../user/dashboard.php" class="back-btn">&larr; Back to Dashboard</a>

</div>

<?php include '../includes/footer.php'; ?>

<script>
    // Restrict past dates
    document.getElementById('event_date').setAttribute('min', new Date().toISOString().split('T')[0]);

    const dateInput = document.getElementById('event_date');
    const timeInput = document.getElementById('event_time');

    dateInput.addEventListener('change', function () {
        timeInput.disabled = false;

        let selectedDate = new Date(this.value);
        let today = new Date();

        if (selectedDate.toDateString() === today.toDateString()) {
            let currentHours = today.getHours();
            let currentMinutes = today.getMinutes();
            let minTime = currentHours.toString().padStart(2, '0') + ":" + currentMinutes.toString().padStart(2, '0');
            timeInput.setAttribute('min', minTime);
        } else {
            timeInput.removeAttribute('min');
        }
    });

    document.getElementById('event_image').addEventListener('change', function (event) {
        const file = event.target.files[0];
        const preview = document.getElementById('imagePreview');

        if (file) {
            // Validate size (max 3MB)
            if (file.size > 3 * 1024 * 1024) {
                alert("❌ File size must not exceed 3 MB.");
                event.target.value = ""; // clear the file input
                preview.style.display = "none";
                return;
            }

            // Show preview
            const reader = new FileReader();
            reader.onload = function (e) {
                preview.src = e.target.result;
                preview.style.display = "block";
            }
            reader.readAsDataURL(file);
        } else {
            preview.src = "";
            preview.style.display = "none";
        }
    });

</script>