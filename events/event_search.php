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

$event_details = null;
$host_name = "";
$error = "";

if (isset($_POST['search'])) {
    $event_code = mysqli_real_escape_string($conn, $_POST['event_code']);

    $sql = "SELECT * FROM events WHERE event_code = ?";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        die("Prepare failed (event): " . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt, "s", $event_code);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $event_details = mysqli_fetch_assoc($result);

        // Get host name
        $host_email = $event_details['host_email'];
        $user_sql = "SELECT name FROM Users WHERE email = ?";
        $user_stmt = mysqli_prepare($conn, $user_sql);
        if (!$user_stmt) {
            die("Prepare failed (user): " . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($user_stmt, "s", $host_email);
        mysqli_stmt_execute($user_stmt);
        $user_result = mysqli_stmt_get_result($user_stmt);
        if (mysqli_num_rows($user_result) > 0) {
            $user = mysqli_fetch_assoc($user_result);
            $host_name = $user['name'];
        } else {
            $host_name = $host_email;
        }
    } else {
        $error = "❌ No event found with that code!";
    }
}
?>


<link rel="stylesheet" href="../frontend/SajavatSheet/event_search.css">


<div class="main-content">
    <div class="search-form">
        <h2>🔎 Find Your Event</h2>
        <form method="POST">
            <input type="text" name="event_code" placeholder="Enter 12-digit Event Code" required maxlength="12"
                minlength="12">
            <button type="submit" name="search">Search</button>
        </form>

        <?php if (!empty($error)): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
    </div>

    <?php if ($event_details): ?>
        <div class="event-card">
            <?php if (!empty($event_details['event_image'])): ?>
                <div class="event-image">
                    <img src="../<?php echo $event_details['event_image']; ?>" alt="Event Image">
                </div>
            <?php endif; ?>

            <h3><?php echo htmlspecialchars($event_details['event_name']); ?></h3>
            <p><strong>Date:</strong> <?php echo htmlspecialchars($event_details['event_date']); ?></p>
            <p><strong>Location:</strong> <?php echo htmlspecialchars($event_details['location']); ?></p>
            <p><strong>Description:</strong> <?php echo htmlspecialchars($event_details['description']); ?></p>
            <p><strong>Host:</strong> <?php echo htmlspecialchars($host_name); ?></p>
            <p><strong>Tickets Left:</strong> <?php echo (int) $event_details['remaining_tickets']; ?></p>


            <?php if ((int) $event_details['remaining_tickets'] > 0): ?>
                <form method="POST" action="../BackendFiles/join_handler.php">
                    <input type="hidden" name="event_code"
                        value="<?php echo htmlspecialchars($event_details['event_code']); ?>">
                    <button class="join-btn" type="submit">Join Now</button>
                </form>
            <?php else: ?>
                <p style="color: red; font-weight: bold; margin-top: 15px;">❌ Tickets are sold out!</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php' ?>