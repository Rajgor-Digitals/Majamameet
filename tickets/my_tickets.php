<?php
include '../includes/header.php';
?>
<head>
    <title>MajamaMeet | My Tickets</title>
</head>
<?php
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_email = $_SESSION['email'];

// Fetch all tickets for this user
$sql = "SELECT e.event_name, e.event_date, e.event_time, e.event_code, e.host_email 
        FROM event_participants ep
        JOIN events e ON ep.event_code = e.event_code
        WHERE ep.user_email = '$user_email'";
$result = mysqli_query($conn, $sql);
?>

<div class="main-content full-width-center">
    <div class="tickets-page">
        <h2 class="page-title">🎟️ My Tickets</h2>

        <?php if (mysqli_num_rows($result) > 0) { ?>
            <div class="tickets-container">
                <?php while($row = mysqli_fetch_assoc($result)) { ?>
                    <div class="ticket-card">
                        <h3 class="ticket-title"><?php echo htmlspecialchars($row['event_name']); ?></h3>
                        <span class="ticket-badge">Active</span>

                        <div class="ticket-info">
                            <p><strong>Date:</strong> <?php echo date('d/m/Y', strtotime($row['event_date'])); ?></p>
                            <p><strong>Time:</strong> <?php echo $row['event_time']; ?></p>
                            <p><strong>Ticket Code:</strong> <?php echo strtoupper($row['event_code']); ?></p>
                            <p><strong>Host:</strong> <?php echo $row['host_email']; ?></p>
                        </div>

                        <a href="../tickets/ticket.php?event_code=<?php echo urlencode($row['event_code']); ?>" class="btn-view">
                            🎟 View & Download
                        </a>
                    </div>
                <?php } ?>
            </div>
        <?php } else { ?>
            <div class="empty-state">
                <p>You haven’t joined any events yet.</p>
                <a href="join_event.php" class="btn-join">+ Join an Event</a>
            </div>
        <?php } ?>
    </div>
</div>

<style>
</style>
<link rel="stylesheet" href="../frontend/SajavatSheet/my_ticket.css"

<?php include'../includes/footer.php'?>
