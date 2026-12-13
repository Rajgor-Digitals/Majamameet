<?php
session_start();
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_email = $_SESSION['email'];
$event_code = $_GET['event_code'] ?? '';

if (empty($event_code)) {
    die("❌ Event code not provided.");
}

// ✅ Fetch event + participant details including the REAL stored ticket_id
$sql = "SELECT 
            e.event_name, 
            e.event_date, 
            e.event_time, 
            s.Name AS host_name, 
            ep.name AS participant_name, 
            ep.ticket_id
        FROM events e
        JOIN Users s ON e.host_email = s.email
        JOIN event_participants ep ON ep.event_code = e.event_code
        WHERE e.event_code = ? AND ep.user_email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $event_code, $user_email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("❌ No ticket found for this event.");
}

$row = $result->fetch_assoc();
$event_name = strtoupper($row['event_name']);
$event_date = date('d/m/Y', strtotime($row['event_date']));
$event_time = $row['event_time'];
$host_name = strtoupper($row['host_name']);
$participant_name = strtoupper($row['participant_name']);
$ticket_id = $row['ticket_id']; // ✅ Fetch from DB, don’t regenerate

// ✅ Generate QR Code pointing to validation page with stored ticket_id
$ticket_url = $base_url . "/tickets/ticket_validate.php?ticket_id=" . urlencode($ticket_id);
$qr_url = "https://api.qrserver.com/v1/create-qr-code/?data=" . urlencode($ticket_url) . "&size=100x100";
$qr_image = base64_encode(file_get_contents($qr_url));
$qr_src = 'data:image/png;base64,' . $qr_image;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>MajamaMeet | Event Ticket</title>
    <link rel="stylesheet" href="../frontend/SajavatSheet/ticket.css" </head>

<body>

    <div class="ticket-container">
        <div class="ticket" id="ticket">
            <div class="left">
                <div class="title"><?= htmlspecialchars($event_name) ?></div>

                <div class="info">
                    <div class="box">
                        <h5>DATE</h5>
                        <p><?= $event_date ?></p>
                    </div>
                    <div class="box">
                        <h5>TIME</h5>
                        <p><?= $event_time ?></p>
                    </div>
                    <div class="box">
                        <h5>HOST</h5>
                        <p><?= $host_name ?></p>
                    </div>
                    <div class="box">
                        <h5>PARTICIPANT</h5>
                        <p><?= $participant_name ?></p>
                    </div>
                </div>

                <div class="code">
                    <small>Ticket ID</small>
                    <strong><?= $ticket_id ?></strong>
                    <small>Event Code: <?= htmlspecialchars($event_code) ?></small>
                </div>
            </div>
            <div class="right">
                <img src="<?= $qr_src ?>" alt="QR Code" class="qr-code">
                <div class="right-text">MAJAMAMEET</div>
                <div class="right-text">TICKET</div>
            </div>
        </div>
    </div>

    <button id="downloadBtn">⬇ Download Ticket</button>

    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <script>
        document.getElementById('downloadBtn').addEventListener('click', function () {
            html2canvas(document.getElementById('ticket')).then(function (canvas) {
                const link = document.createElement('a');
                link.download = 'event_ticket_<?= $ticket_id ?>.png';
                link.href = canvas.toDataURL();
                link.click();
            });
        });
    </script>

</body>

</html>