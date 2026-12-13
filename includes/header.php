<?php
// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Base path relative to project root
$base = (realpath(dirname($_SERVER['SCRIPT_FILENAME'])) === realpath(__DIR__ . '/..')) ? '' : '../';

// Redirect to login if not logged in
if (!isset($_SESSION['email'])) {
    header("Location: {$base}auth/login.php");
    exit();
}

$name = $_SESSION['name'];
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <link rel="icon" href="<?= $base ?>frontend/MajamaMeet_logo_design.png" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= $base ?>frontend/SajavatSheet/theme.css?v=2">
    <link rel="stylesheet" href="<?= $base ?>frontend/SajavatSheet/header.css?v=13">
</head>

<body>

    <!-- Blur Overlay -->
    <div id="overlay"></div>

    <!-- Navbar -->
    <div class="navbar">
        <button id="toggleBtn" aria-label="Toggle Sidebar"><i class="fas fa-bars"></i></button>
        <div class="center-content">
            <a href="<?= $base ?>user/dashboard.php" class="brand-wordmark-link">
                <span class="brand-text">MajamaMeet</span>
            </a>
        </div>
        <div class="user-icon">
            <a href="<?= $base ?>user/profile.php"><i class="fas fa-user-circle"></i></a>
        </div>
        <div class="mode-toggle">
            <label class="switch">
                <input type="checkbox" id="modeSwitch">
                <span class="slider"></span>
            </label>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="main">
        <div id="sidebar" class="sidebar">
            <div class="sidebar-top">
                <a href="<?= $base ?>user/dashboard.php" class="<?= ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i> <span>Dashboard</span>
                </a>
                <a href="<?= $base ?>events/create_event.php" class="<?= ($current_page == 'create_event.php') ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-plus"></i> <span>Create Event</span>
                </a>
                <a href="<?= $base ?>events/my_events.php" class="<?= ($current_page == 'my_events.php') ? 'active' : ''; ?>">
                    <i class="fas fa-list"></i> <span>Created Events</span>
                </a>
                <a href="<?= $base ?>events/view_participants.php" class="<?= ($current_page == 'view_participants.php') ? 'active' : ''; ?>">
                    <i class="fas fa-address-book"></i> <span>View Participants</span>
                </a>
                <a href="<?= $base ?>events/event_history.php" class="<?= ($current_page == 'event_history.php') ? 'active' : ''; ?>">
                    <i class="fas fa-history"></i> <span>Event History</span>
                </a>
                <a href="<?= $base ?>events/event_search.php" class="<?= ($current_page == 'event_search.php') ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i> <span>Join Event</span>
                </a>
                <a href="<?= $base ?>events/joined_events.php" class="<?= ($current_page == 'joined_events.php') ? 'active' : ''; ?>">
                    <i class="fas fa-user-friends"></i> <span>Joined Events</span>
                </a>
                <a href="<?= $base ?>tickets/my_tickets.php" class="<?= ($current_page == 'my_tickets.php') ? 'active' : ''; ?>">
                    <i class="fas fa-ticket-alt"></i> <span>My Tickets</span>
                </a>
                <a href="<?= $base ?>tickets/host_ticket_scanner.php"
                    class="<?= ($current_page == 'host_ticket_scanner.php') ? 'active' : ''; ?>">
                    <i class="fas fa-qrcode"></i> <span>Scan Tickets</span>
                </a>
                <a href="<?= $base ?>BackendFiles/logout.php"
                    class="logout-btn <?= ($current_page == 'logout.php') ? 'active' : ''; ?>">
                    <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
                </a>
            </div>

            <div class="sidebar-bottom">
                <?php
                    $nameParts = preg_split('/\s+/', trim($name));
                    $initials = '';
                    foreach ($nameParts as $part) {
                        if ($part !== '') {
                            $initials .= strtoupper(substr($part, 0, 1));
                        }
                        if (strlen($initials) >= 2) break;
                    }
                    if ($initials === '') $initials = 'MM';
                ?>
                <a href="<?= $base ?>user/profile.php" class="sidebar-user <?= ($current_page == 'profile.php') ? 'active' : ''; ?>">
                    <span class="sidebar-avatar"><?= htmlspecialchars($initials) ?></span>
                    <span class="sidebar-username"><?= htmlspecialchars($name) ?></span>
                </a>
            </div>
        </div>

        <script>
            const toggleBtn = document.getElementById("toggleBtn");
            const sidebar = document.getElementById("sidebar");
            const modeSwitch = document.getElementById("modeSwitch");
            const overlay = document.getElementById("overlay");

            toggleBtn.onclick = () => {
                const isMobile = window.innerWidth <= 768;
                if (isMobile) {
                    sidebar.classList.toggle("collapsed");
                    overlay.classList.toggle("active");
                } else {
                    sidebar.classList.toggle("collapsed");
                }
            };

            overlay.onclick = () => {
                sidebar.classList.remove("collapsed");
                overlay.classList.remove("active");
            };

            // Dark mode toggle with persistence
            modeSwitch.onchange = () => {
                document.body.classList.toggle("dark-mode");
                localStorage.setItem("dark-mode", document.body.classList.contains("dark-mode"));
            };

            window.onload = () => {
                if (localStorage.getItem("dark-mode") === "true") {
                    document.body.classList.add("dark-mode");
                    modeSwitch.checked = true;
                }
            };

            // Prevent stuck overlay when resizing
            window.onresize = () => {
                if (window.innerWidth > 768) overlay.classList.remove("active");
            };
        </script>