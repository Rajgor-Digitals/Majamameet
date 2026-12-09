<?php
include '../includes/header.php'; 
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

// Fetch event details
$sql = "SELECT * FROM events WHERE event_id = ? AND host_email = ?";
$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    die("Prepare failed: " . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmt, "is", $event_id, $host_email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) !== 1) {
    header("Location: ../events/my_events.php");
    exit();
}

$event = mysqli_fetch_assoc($result);

$success = "";
$error = "";

/* =====================
   Update Event Logic
===================== */
if (isset($_POST['update_event'])) {
    $event_name = mysqli_real_escape_string($conn, $_POST['event_name']);
    $event_date = mysqli_real_escape_string($conn, $_POST['event_date']);
    $event_time = mysqli_real_escape_string($conn, $_POST['event_time']);
    $location = mysqli_real_escape_string($conn, $_POST['location']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $total_tickets = intval($_POST['total_tickets']);

    // Calculate booked tickets
    $booked_tickets = $event['total_tickets'] - $event['remaining_tickets'];

    if ($total_tickets < $booked_tickets) {
        $error = "⚠️ You already have $booked_tickets participants. 
                  Total tickets cannot be set less than booked participants.";
    } else {
        $new_remaining = $total_tickets - $booked_tickets;

        $update_sql = "UPDATE events 
                       SET event_name=?, event_date=?, event_time=?, location=?, description=?, total_tickets=?, remaining_tickets=? 
                       WHERE event_id=? AND host_email=?";
        $update_stmt = mysqli_prepare($conn, $update_sql);
        if (!$update_stmt) {
            die("Update prepare failed: " . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($update_stmt, "sssssiiis", 
            $event_name, $event_date, $event_time, $location, $description, 
            $total_tickets, $new_remaining, $event_id, $host_email
        );

        if (mysqli_stmt_execute($update_stmt)) {
            $success = "✅ Event updated successfully!";
            $event['event_name'] = $event_name;
            $event['event_date'] = $event_date;
            $event['event_time'] = $event_time;
            $event['location'] = $location;
            $event['description'] = $description;
            $event['total_tickets'] = $total_tickets;
            $event['remaining_tickets'] = $new_remaining;
        } else {
            $error = "❌ Failed to update event. Try again.";
        }
    }
}

/* =====================
   Delete Event Logic
===================== */
if (isset($_POST['delete_event'])) {
    // Fetch image path before deleting event
    $img_sql = $conn->prepare("SELECT event_image FROM events WHERE event_id = ? AND host_email = ?");
    $img_sql->bind_param("is", $event_id, $host_email);
    $img_sql->execute();
    $img_result = $img_sql->get_result();
    if ($img_result && $img_result->num_rows > 0) {
        $img_row = $img_result->fetch_assoc();
        $event_image = $img_row['event_image'];

        // Delete the image file if it exists
        if (!empty($event_image) && file_exists("../" . $event_image)) {
            unlink("../" . $event_image);
        }
    }

    // Delete participants first
    $del_participants = $conn->prepare("DELETE FROM event_participants WHERE event_code = ?");
    $del_participants->bind_param("s", $event['event_code']);
    $del_participants->execute();

    // Delete event itself
    $del_event = $conn->prepare("DELETE FROM events WHERE event_id = ? AND host_email = ?");
    $del_event->bind_param("is", $event_id, $host_email);

    if ($del_event->execute()) {
        echo "<script>alert('✅ Event, participants, and event image deleted successfully!'); window.location='../events/my_events.php';</script>";
        exit();
    } else {
        $error = "❌ Failed to delete event. Try again.";
    }
}

?>
<head>
    <title> MajamaMeet | Edit Event </title>
</head>
<link rel="stylesheet" href="../frontend/SajavatSheet/edit_event.css">

<div class="form-container">
    <form class="edit-form" method="POST" id="editEventForm">
        <h2>Edit Your Event</h2>

        <?php if (!empty($success)) echo "<div class='success'>$success</div>"; ?>
        <?php if (!empty($error)) echo "<div class='error'>$error</div>"; ?>

        <input type="text" name="event_name" value="<?php echo htmlspecialchars($event['event_name']); ?>" required>
        <input type="date" name="event_date" value="<?php echo htmlspecialchars($event['event_date']); ?>" required>
        <input type="time" name="event_time" value="<?php echo htmlspecialchars($event['event_time']); ?>" required>
        <input type="text" name="location" value="<?php echo htmlspecialchars($event['location']); ?>" required>
        <textarea name="description" rows="4" required><?php echo htmlspecialchars($event['description']); ?></textarea>

        <input type="number" id="totalTicketsInput" name="total_tickets" value="<?php echo htmlspecialchars($event['total_tickets']); ?>" min="0" required>

        <button type="submit" name="update_event">Update Event</button>

        <!-- ✅ Delete Event Button -->
    <form method="POST" onsubmit="return confirm('⚠️ Are you sure you want to delete this event and remove all participants?');">
        <button type="submit" name="delete_event" class="delete-btn" style="background: linear-gradient(to right, #ff4b2b, #ff416c); color: white; margin-top: 15px; padding: 12px 25px; border: none; border-radius: 25px; cursor: pointer;">
            Delete Event
        </button>
    </form>
    
    </form>


    <a href="../user/dashboard.php" class="back-btn">&larr; Back to Dashboard</a>
</div>

<script>
document.getElementById("editEventForm").addEventListener("submit", function(e) {
    const totalTickets = parseInt(document.getElementById("totalTicketsInput").value);
    const bookedTickets = <?php echo $event['total_tickets'] - $event['remaining_tickets']; ?>;

    if (totalTickets < bookedTickets) {
        e.preventDefault();
        alert("⚠️ You already have " + bookedTickets + " participants. Total tickets cannot be less than booked participants.");
    }
});
</script>

<?php include '../includes/footer.php' ?>
