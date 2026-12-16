<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$event_code = trim($_GET['event_code'] ?? '');
if ($event_code === '') {
    header("Location: my_tickets.php");
    exit();
}

header("Location: ticket.php?event_code=" . urlencode($event_code));
exit();
