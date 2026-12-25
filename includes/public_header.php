<?php
// Start session safely via centralized security bootstrap
require_once __DIR__ . '/security.php';
$base = (realpath(dirname($_SERVER['SCRIPT_FILENAME'])) === realpath(__DIR__ . '/..')) ? '' : '../';
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <link rel="icon" href="<?= $base ?>frontend/favicon.svg?v=3" type="image/svg+xml">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #F6FFF2;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            color: #1B1B1B;
            transition: 0.3s ease;
        }

        .navbar {
            background: #FFFFFF;
            border-bottom: 1px solid #D9EBD3;
            padding: 18px 28px;
            min-height: 68px;
            display: flex;
            align-items: center;
            position: relative;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
            z-index: 20;
        }

        #toggleBtn {
            background: #F3F4F6;
            border: 1px solid #D9EBD3;
            border-radius: 10px;
            width: 42px;
            height: 42px;
            font-size: 18px;
            color: #1B1B1B;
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
            height: 36px;
        }

        .brand-wordmark-link {
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }

        .brand-text {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 1.5rem;
            color: #00875A;
            font-weight: 800;
            letter-spacing: -0.03em;
        }

        .user-icon {
            margin-left: auto;
            margin-right: 16px;
        }

        .user-icon a {
            color: #0B462B;
            font-size: 1rem;
            font-weight: 700;
            text-decoration: none;
        }

        .user-icon a:hover {
            opacity: 0.8;
        }

        .main {
            display: flex;
            flex: 1;
        }

        .sidebar {
            width: 250px;
            flex-shrink: 0;
            background-color: #FFFFFF;
            border-right: 1px solid #D9EBD3;
            padding: 22px 12px;
            min-height: 100vh;
            transition: 0.3s;
            z-index: 11;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            padding: 11px 16px;
            margin-bottom: 4px;
            text-decoration: none;
            color: #4B5563;
            font-weight: 600;
            font-size: 0.92rem;
            border-radius: 10px;
            transition: background 0.2s, color 0.2s;
            gap: 13px;
        }

        .sidebar a:hover {
            background-color: #F3F4F6;
            color: #1B1B1B;
        }

        .sidebar a.active {
            background-color: #EDFFE5;
            color: #0B462B;
            font-weight: 700;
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
                overflow-y: auto;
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
            <a href="<?= $base ?>user/dashboard.php" class="brand-wordmark-link">
                <span class="brand-text">MajamaMeet</span>
            </a>
        </div>
        <div class="user-icon">
            <?php if (isset($_SESSION['email'])): ?>
                <a href="<?= $base ?>BackendFiles/logout.php" style="color: #DC2626;"><i class="fa-solid fa-right-from-bracket"></i>
                    Logout</a>
            <?php else: ?>
                <a href="<?= $base ?>auth/login.php" style="color: #16A34A;"><i class="fa-solid fa-right-to-bracket"></i>
                    Log in</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="main">
        <div id="sidebar" class="sidebar">
            <?php if (isset($_SESSION['email'])): ?>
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
                    <i class="fas fa-user-friends"></i> <span>My Events</span>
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
            <?php else: ?>
                <a href="<?= $base ?>index.php" class="<?= ($current_page == 'index.php') ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i> <span>Home</span>
                </a>
                <a href="<?= $base ?>events/event_search.php" class="<?= ($current_page == 'event_search.php') ? 'active' : ''; ?>">
                    <i class="fas fa-search"></i> <span>Join Event</span>
                </a>
                <a href="<?= $base ?>pages/FAQ.php" class="<?= ($current_page == 'FAQ.php') ? 'active' : ''; ?>">
                    <i class="fas fa-circle-question"></i> <span>FAQ</span>
                </a>
                <a href="<?= $base ?>pages/contact.php" class="<?= ($current_page == 'contact.php') ? 'active' : ''; ?>">
                    <i class="fas fa-envelope"></i> <span>Contact Us</span>
                </a>
                <a href="<?= $base ?>auth/login.php">
                    <i class="fas fa-right-to-bracket"></i> <span>Log in</span>
                </a>
                <a href="<?= $base ?>auth/register.php">
                    <i class="fas fa-user-plus"></i> <span>Sign up free</span>
                </a>
            <?php endif; ?>
        </div>

        <script>
            const toggleBtn = document.getElementById("toggleBtn");
            const sidebar = document.getElementById("sidebar");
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

            // Prevent stuck overlay when resizing
            window.onresize = () => {
                if (window.innerWidth > 768) overlay.classList.remove("active");
            };
        </script>