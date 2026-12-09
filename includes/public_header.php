<?php
// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$base = (realpath(dirname($_SERVER['SCRIPT_FILENAME'])) === realpath(__DIR__ . '/..')) ? '' : '../';
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <link rel="icon" href="<?= $base ?>frontend/MajamaMeet_logo_design.png" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=0.7">
    <link href="https://fonts.googleapis.com/css2?family=Baloo+2&family=Montserrat&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background: #FEF8F0;
            background-image: radial-gradient(circle at top left, #FFD93D 10%, transparent 30%),
                radial-gradient(circle at bottom right, #FF6B6B 10%, transparent 30%);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            transition: 0.4s ease;
        }

        .navbar {
            background: linear-gradient(to right, #ff6b6b, #ffd93d);
            padding: 15px 30px;
            display: flex;
            align-items: center;
            position: relative;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            z-index: 20;
        }

        #toggleBtn {
            background: none;
            border: none;
            font-size: 24px;
            color: white;
            cursor: pointer;
            position: absolute;
            left: 20px;
        }

        .center-content {
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .center-content img {
            height: 40px;
        }

        .brand-text {
            font-family: 'Baloo 2', cursive;
            font-size: 1.8rem;
            color: white;
            font-weight: bold;
        }

        .user-icon {
            margin-left: auto;
            margin-right: 20px;
        }

        .user-icon a {
            color: white;
            font-size: 2rem;
            text-decoration: none;
        }

        .user-icon a:hover {
            opacity: 0.8;
        }

        .mode-toggle {
            margin-left: 10px;
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }

        .switch input {
            display: none;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            background-color: #ccc;
            border-radius: 24px;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            transition: 0.4s;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            border-radius: 50%;
            transition: 0.4s;
        }

        input:checked+.slider {
            background-color: #00BFA6;
        }

        input:checked+.slider:before {
            transform: translateX(26px);
        }

        .main {
            display: flex;
            flex: 1;
        }

        .sidebar {
            width: 250px;
            background-color: #fff;
            padding-top: 30px;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
            min-height: 100vh;
            transition: 0.3s;
            z-index: 11;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            text-decoration: none;
            color: #333;
            font-weight: bold;
            transition: background 0.3s, color 0.3s;
            gap: 15px;
        }

        .sidebar a:hover {
            background-color: #FF6B6B;
            color: white;
            border-radius: 10px;
        }

        .sidebar a.active {
            background-color: #FF6B6B;
            color: white;
            border-radius: 10px;
        }

        /* Dark Mode */
        body.dark-mode {
            background-color: #121212;
            color: white;
        }

        body.dark-mode .navbar {
            background: linear-gradient(to right, #333, #555);
        }

        body.dark-mode .sidebar {
            background-color: #1e1e1e;
        }

        body.dark-mode .sidebar a {
            color: white;
        }

        body.dark-mode .sidebar a:hover,
        body.dark-mode .sidebar a.active {
            background-color: #555;
        }

        /* Overlay for mobile */
        #overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            backdrop-filter: blur(5px);
            background-color: rgba(0, 0, 0, 0.3);
            z-index: 10;
        }

        #overlay.active {
            display: block;
        }

        @media (min-width: 769px) {
            .sidebar.collapsed {
                width: 0;
                padding: 0;
                overflow: hidden;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                position: fixed;
                left: 0;
                top: 70px;
                height: calc(100% - 70px);
            }

            .sidebar.collapsed {
                transform: translateX(0);
            }
        }
    </style>
</head>

<body>

    <!-- Blur Overlay -->
    <div id="overlay"></div>

    <!-- Navbar -->
    <div class="navbar">
        <button id="toggleBtn" aria-label="Toggle Sidebar"><i class="fas fa-bars"></i></button>
        <div class="center-content">
            <a href="<?= $base ?>user/dashboard.php">
                <img src="<?= $base ?>frontend/MajamaMeet_logo_design.png" alt="MajamaMeet Logo">
            </a>
            <span class="brand-text">MajamaMeet</span>
        </div>
        <div class="user-icon">
            <a href="<?= $base ?>BackendFiles/logout.php" style="color: #ff6b6b;"><i class="fa-solid fa-right-from-bracket"></i>
                Logout</a>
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
            <a href="<?= $base ?>user/profile.php" class="<?= ($current_page == 'profile.php') ? 'active' : ''; ?>">
                <i class="fas fa-user"></i> <span>Profile</span>
            </a>
            <a href="<?= $base ?>BackendFiles/logout.php" class="<?= ($current_page == 'logout.php') ? 'active' : ''; ?>">
                <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
            </a>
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