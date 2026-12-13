<?php
include '../includes/header.php';
?>

<head>
    <title>MajamaMeet | Search Event</title>
</head>
<?php
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_email = $_SESSION['email'];
$event_details = null;
$participant_status = null;
$host_name = "";
$error = "";
$searched_code = "";

if (isset($_POST['search'])) {
    $searched_code = strtoupper(trim($_POST['event_code'] ?? ''));
} elseif (isset($_GET['code'])) {
    $searched_code = strtoupper(trim($_GET['code'] ?? ''));
}

if ($searched_code !== '') {
    $sql = "SELECT * FROM events WHERE event_code = ?";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        die("Prepare failed (event): " . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt, "s", $searched_code);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $event_details = mysqli_fetch_assoc($result);

        // Get host name
        $host_email = $event_details['host_email'];
        $user_sql = "SELECT name FROM Users WHERE email = ?";
        $user_stmt = mysqli_prepare($conn, $user_sql);
        mysqli_stmt_bind_param($user_stmt, "s", $host_email);
        mysqli_stmt_execute($user_stmt);
        $user_result = mysqli_stmt_get_result($user_stmt);
        if ($user = mysqli_fetch_assoc($user_result)) {
            $host_name = $user['name'];
        } else {
            $host_name = $host_email;
        }

        // Check current user's participation status
        $part_stmt = mysqli_prepare($conn, "SELECT status FROM event_participants WHERE event_code = ? AND user_email = ?");
        mysqli_stmt_bind_param($part_stmt, "ss", $searched_code, $user_email);
        mysqli_stmt_execute($part_stmt);
        $part_row = mysqli_fetch_assoc(mysqli_stmt_get_result($part_stmt));
        if ($part_row) {
            $participant_status = $part_row['status'];
        }
    } else {
        $error = "❌ No event found with that code!";
    }
}
?>

<link rel="stylesheet" href="../frontend/SajavatSheet/event_search.css?v=4">

<div class="main-content">
    <div class="search-form">
        <h2>🔎 Find Your Event</h2>
        <form method="POST">
            <input type="text" name="event_code" placeholder="Enter 12-digit Event Code" required maxlength="12"
                minlength="12" value="<?php echo htmlspecialchars($searched_code); ?>">
            <button type="submit" name="search">Search</button>
        </form>

        <?php if (!empty($error)): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
    </div>

    <?php if ($event_details): ?>
        <?php $is_private = !empty($event_details['is_private']); ?>
        <div class="event-card">
            <?php if (!empty($event_details['event_image'])): ?>
                <div class="event-image">
                    <img src="../<?php echo htmlspecialchars($event_details['event_image']); ?>" alt="Event Image">
                </div>
            <?php endif; ?>

            <div class="event-badge <?php echo $is_private ? 'private' : 'public'; ?>">
                <?php echo $is_private ? '🔒 Private Event &bull; Approval Required' : '🌐 Public Event &bull; Instant Ticket'; ?>
            </div>

            <h3><?php echo htmlspecialchars($event_details['event_name']); ?></h3>
            <p><strong>Date:</strong> <?php echo date("d/m/Y", strtotime($event_details['event_date'])); ?> at
                <?php echo htmlspecialchars(date("g:i A", strtotime($event_details['event_time']))); ?>
            </p>
            <p><strong>Location:</strong> <?php echo htmlspecialchars($event_details['location']); ?></p>
            <p><strong>Description:</strong> <?php echo htmlspecialchars($event_details['description']); ?></p>
            <p><strong>Host:</strong> <?php echo htmlspecialchars($host_name); ?></p>
            <p><strong>Tickets Left:</strong> <?php echo (int) $event_details['remaining_tickets']; ?></p>

            <?php if ($event_details['host_email'] === $user_email): ?>
                <div class="status-box host">
                    <span>👑 You are the host of this event.</span>
                    <a href="view_participants.php?event_code=<?php echo urlencode($event_details['event_code']); ?>"
                        class="ticket-link-btn">Manage Participants</a>
                </div>
            <?php elseif ($participant_status === 'approved'): ?>
                <div class="status-box approved">
                    <span>✅ Approved &mdash; You're going!</span>
                    <a href="../tickets/ticket.php?event_code=<?php echo urlencode($event_details['event_code']); ?>"
                        class="ticket-link-btn">
                        <i class="fas fa-ticket-alt"></i> View Ticket
                    </a>
                </div>
            <?php elseif ($participant_status === 'pending'): ?>
                <div class="status-box pending">
                    <span>⏳ Request Pending Approval</span>
                    <form method="POST" action="../BackendFiles/cancel_request.php"
                        onsubmit="return confirm('Cancel your join request?');">
                        <input type="hidden" name="event_code"
                            value="<?php echo htmlspecialchars($event_details['event_code']); ?>">
                        <button type="submit" class="cancel-req-btn">Cancel Request</button>
                    </form>
                </div>
            <?php elseif ($participant_status === 'rejected'): ?>
                <div class="status-box rejected">
                    <span>🚫 Your join request was declined by the host.</span>
                </div>
            <?php elseif ((int) $event_details['remaining_tickets'] > 0): ?>
                <form method="POST" action="../BackendFiles/join_handler.php">
                    <input type="hidden" name="event_code"
                        value="<?php echo htmlspecialchars($event_details['event_code']); ?>">
                    <button class="join-btn" type="submit">
                        <?php echo $is_private ? '🔒 Request to Join' : 'Join Now'; ?>
                    </button>
                </form>
            <?php else: ?>
                <p style="color: red; font-weight: bold; margin-top: 15px;">❌ Tickets are sold out!</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php' ?>