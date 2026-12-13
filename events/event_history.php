<?php
include '../includes/header.php';
?>
<head>
    <title>MajamaMeet | Event History</title>
</head>

<?php
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$email = $_SESSION['email'];

// Fetch events the user created
$created_events_sql = "SELECT * FROM events WHERE host_email = ? ORDER BY event_date DESC";
$created_stmt = mysqli_prepare($conn, $created_events_sql);
mysqli_stmt_bind_param($created_stmt, "s", $email);
mysqli_stmt_execute($created_stmt);
$created_events_result = mysqli_stmt_get_result($created_stmt);

// Fetch events the user joined
$joined_events_sql = "SELECT e.* FROM events e 
                      JOIN event_participants ep ON e.event_code = ep.event_code 
                      WHERE ep.user_email = ? ORDER BY e.event_date DESC";
$joined_stmt = mysqli_prepare($conn, $joined_events_sql);
mysqli_stmt_bind_param($joined_stmt, "s", $email);
mysqli_stmt_execute($joined_stmt);
$joined_events_result = mysqli_stmt_get_result($joined_stmt);
?>

    <link rel="stylesheet" href="../frontend/SajavatSheet/event_history.css">

<div class="main-content">
    <h2 class="section-title">📝 Your Created Events</h2>
    <?php if (mysqli_num_rows($created_events_result) > 0): ?>
        <?php while ($row = mysqli_fetch_assoc($created_events_result)): ?>
            <div class="event-card">
                <h3><?php echo htmlspecialchars($row['event_name']); ?></h3>
                <p><strong>Date:</strong> <?php echo date('d/m/Y', strtotime($row['event_date'])); ?></p>
                <p><strong>Location:</strong> <?php echo htmlspecialchars($row['location']); ?></p>
                <p><strong>Description:</strong> <?php echo htmlspecialchars($row['description']); ?></p>
                <p><strong>Status:</strong> Created</p>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>No created events found.</p>
    <?php endif; ?>



    <h2 class="section-title">✅ Events You've Joined</h2>
    <?php if (mysqli_num_rows($joined_events_result) > 0): ?>
        <?php while ($row = mysqli_fetch_assoc($joined_events_result)): ?>
            <div class="event-card">
                <h3><?php echo htmlspecialchars($row['event_name']); ?></h3>
                <p><strong>Date:</strong> <?php echo date('d/m/Y', strtotime($row['event_date'])); ?></p>
                <p><strong>Location:</strong> <?php echo htmlspecialchars($row['location']); ?></p>
                <p><strong>Description:</strong> <?php echo htmlspecialchars($row['description']); ?></p>
                <p><strong>Status:</strong> Joined</p>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>No joined events found.</p>
    <?php endif; ?>
</div>

<?php include'../includes/footer.php'?>
