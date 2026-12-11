<?php
include '../includes/header.php';
?>
<head>
    <title>MajamaMeet | Joined Events</title>
</head>
<?php
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_email = $_SESSION['email'];
$name = $_SESSION['name'];

$sql = "SELECT e.event_name, e.event_code, e.host_email, e.event_date, ep.status
        FROM event_participants ep
        JOIN events e ON ep.event_code = e.event_code
        WHERE ep.user_email = ?
        ORDER BY ep.requested_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $user_email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$events = [];
while ($row = mysqli_fetch_assoc($result)) {
    $events[] = $row;
}
?>

<link rel="stylesheet" href="../frontend/SajavatSheet/joined_events.css?v=2">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="main-content">
    <h2><i class="fa-solid fa-users"></i> Joined Events for <?php echo strtoupper($name); ?></h2>

    <?php if (!empty($events)): ?>
        <div class="event-grid">
            <?php foreach ($events as $index => $row): ?>
                <?php $st = $row['status'] ?? 'approved'; ?>
                <div class="event-card">
                    <div class="event-title"><i class="fa-solid fa-calendar-day"></i> <?php echo htmlspecialchars($row['event_name']); ?></div>
                    <div class="event-info"><i class="fa-solid fa-key"></i> <?php echo htmlspecialchars($row['event_code']); ?></div>
                    <div class="event-info"><i class="fa-solid fa-user-tie"></i> <?php echo htmlspecialchars($row['host_email']); ?></div>
                    <div class="event-info event-date"><i class="fa-solid fa-clock"></i> <?php echo date("d M Y", strtotime($row['event_date'])); ?></div>

                    <div>
                        <?php if ($st === 'approved'): ?>
                            <span class="status-badge approved">✅ Approved</span>
                        <?php elseif ($st === 'pending'): ?>
                            <span class="status-badge pending">⏳ Pending Approval</span>
                        <?php else: ?>
                            <span class="status-badge rejected">🚫 Request Declined</span>
                        <?php endif; ?>
                    </div>

                    <div class="countdown" id="countdown-<?php echo $index; ?>">Loading...</div>

                    <div class="card-actions">
                        <?php if ($st === 'approved'): ?>
                            <a href="../tickets/ticket.php?event_code=<?php echo urlencode($row['event_code']); ?>" class="ticket-btn">
                                <i class="fa-solid fa-ticket"></i> View Ticket
                            </a>
                        <?php elseif ($st === 'pending'): ?>
                            <form method="POST" action="../BackendFiles/cancel_request.php" onsubmit="return confirm('Cancel your join request?');">
                                <input type="hidden" name="event_code" value="<?php echo htmlspecialchars($row['event_code']); ?>">
                                <input type="hidden" name="redirect" value="joined">
                                <button type="submit" class="cancel-btn">Cancel Request</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="no-events">You haven't joined any events yet.</p>
    <?php endif; ?>

    <a class="back-link" href="../user/dashboard.php">← Back to Dashboard</a>
</div>

<script>
<?php foreach ($events as $index => $row):
    $eventDateTime = $row['event_date'] . " 00:00:00";
?>
(function() {
    let countdownDate = new Date("<?php echo $eventDateTime; ?>").getTime();
    let countdownElem = document.getElementById("countdown-<?php echo $index; ?>");

    let timer = setInterval(function () {
        let now = new Date().getTime();
        let distance = countdownDate - now;

        if (distance < 0) {
            countdownElem.textContent = "Event Started!";
            countdownElem.style.background = "#00BFA6";
            countdownElem.style.animation = "none";
            clearInterval(timer);
        } else {
            let days = Math.floor(distance / (1000 * 60 * 60 * 24));
            let hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            let minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            let seconds = Math.floor((distance % (1000 * 60)) / 1000);
            countdownElem.textContent = `${days}d ${hours}h ${minutes}m ${seconds}s`;
        }
    }, 1000);
})();
<?php endforeach; ?>
</script>

<?php include '../includes/footer.php'; ?>
