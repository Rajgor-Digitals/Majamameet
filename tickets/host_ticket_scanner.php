<?php
session_start();
require '../DataBaseConn/db.php';

// ✅ Check login
if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_email = $_SESSION['email'];

// ✅ Verify if user is a host of at least one event
$sql = "SELECT COUNT(*) FROM events WHERE host_email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $user_email);
$stmt->execute();
$stmt->bind_result($event_count);
$stmt->fetch();
$stmt->close();

if ($event_count == 0) {
    echo "<script>alert('❌ You are not the host of any event!'); window.location.href='../user/dashboard.php';</script>";
    exit();
}

// ✅ Load ../includes/header.php
include '../includes/header.php';
?>

<head>
<!-- Link external CSS -->
<link rel="stylesheet" href="../frontend/SajavatSheet/host_ticket_scanner.css">
<title> MajamaMeet | Ticket Scanner </title>
</head>

<!-- ✅ Page Content -->
<div class="scanner-container">
    <div class="scanner-card">
        <h1>🎫 Host Ticket Scanner</h1>

        <!-- ✅ QR Scanner Area -->
        <div id="reader"></div>

        <!-- Back Button -->
        <button class="back-btn" onclick="window.location.href='../user/dashboard.php'">
            ⬅ Back to Dashboard
        </button>

        <p class="footer-note">
            ✅ Allow camera access & scan a MajamaMeet ticket QR code
        </p>
    </div>
</div>

<!-- ✅ QR Code Scanner Library -->
<script src="https://unpkg.com/html5-qrcode"></script>
<script>
    function onScanSuccess(decodedText) {
        console.log(`✅ QR Code scanned: ${decodedText}`);

        if (decodedText.startsWith("http")) {
            window.location.href = decodedText;
        } else {
            window.location.href = "../tickets/ticket_validate.php?ticket_id=" + encodeURIComponent(decodedText);
        }
    }

    function onScanFailure(error) {
        console.warn(`Scan error: ${error}`);
    }

    let html5QrcodeScanner = new Html5QrcodeScanner(
        "reader",
        { fps: 10, qrbox: 250 },
        false
    );

    html5QrcodeScanner.render(onScanSuccess, onScanFailure);
</script>

<?php include'../includes/footer.php'?>
