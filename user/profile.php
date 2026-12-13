<?php
session_start();
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$name = $_SESSION['name'];
$email = $_SESSION['email'];

// --- Fetch Real Stats ---
// 1. Events Created
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM events WHERE host_email = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$events_created = mysqli_fetch_assoc($res)['count'] ?? 0;

// 2. Events Joined
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM event_participants WHERE user_email = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$events_joined = mysqli_fetch_assoc($res)['count'] ?? 0;

// 3. Recent Activity (Latest 3 events)
$stmt = mysqli_prepare($conn, "
    (SELECT event_name, event_date, 'created' as type FROM events WHERE host_email = ?)
    UNION
    (SELECT e.event_name, e.event_date, 'joined' as type FROM event_participants ep JOIN events e ON ep.event_code = e.event_code WHERE ep.user_email = ?)
    ORDER BY event_date DESC LIMIT 3
");
mysqli_stmt_bind_param($stmt, "ss", $email, $email);
mysqli_stmt_execute($stmt);
$recent_activity = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MajamaMeet | User Profile</title>

    <!-- Modern Stack -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Outfit', 'sans-serif'] },
                    animation: {
                        'float': 'float 6s ease-in-out infinite',
                        'fade-in': 'fadeIn 0.8s ease-out forwards',
                        'slide-up': 'slideUp 0.6s ease-out forwards',
                    },
                    keyframes: {
                        float: { '0%, 100%': { transform: 'translateY(0)' }, '50%': { transform: 'translateY(-20px)' } },
                        fadeIn: { 'from': { opacity: '0' }, 'to': { opacity: '1' } },
                        slideUp: { 'from': { opacity: '0', transform: 'translateY(20px)' }, 'to': { opacity: '1', transform: 'translateY(0)' } }
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="../frontend/SajavatSheet/profile.css">
</head>

<body class="font-sans transition-colors duration-500">

    <?php include '../includes/header.php'; ?>

    <div class="main-content">
        <div class="max-w-6xl mx-auto">
            <!-- Header Section -->
            <header class="mb-10 animate-fade-in">
                <h1 class="text-3xl font-extrabold text-slate-800 dark:text-white">Profile Dashboard</h1>
                <p class="text-slate-500 dark:text-slate-400 font-medium">Manage your identity and track your event
                    journey.</p>
            </header>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                <!-- Left Side: Profile & Stats -->
                <div class="lg:col-span-8 space-y-8">
                    <!-- Profile Glass Card -->
                    <div
                        class="glass-card rounded-[2.5rem] p-8 md:p-10 relative overflow-hidden animate-slide-up stagger-1">
                        <div class="flex flex-col md:flex-row items-center gap-8 relative z-10">
                            <!-- Floating Avatar -->
                            <div class="relative group">
                                <div
                                    class="w-28 h-28 md:w-36 md:h-36 rounded-full border-4 border-white dark:border-slate-700 shadow-2xl overflow-hidden animate-float">
                                    <img src="https://api.dicebear.com/7.x/avataaars/svg?seed=<?php echo urlencode($name); ?>"
                                        alt="Avatar" class="w-full h-full object-cover">
                                </div>
                                <a href="../user/edit_profile.php"
                                    class="absolute bottom-1 right-1 p-2.5 bg-red-500 text-white rounded-full shadow-lg hover:scale-110 transition-transform cursor-pointer"
                                    title="Edit Avatar">
                                    <i class="fas fa-camera text-sm"></i>
                                </a>
                            </div>

                            <div class="text-center md:text-left flex-1">
                                <h2 class="text-3xl font-extrabold dark:text-white capitalize leading-tight">
                                    <?php echo htmlspecialchars($name); ?>
                                </h2>
                                <p class="text-slate-500 dark:text-slate-400 font-medium mb-6">
                                    <?php echo htmlspecialchars($email); ?>
                                </p>

                                <div class="flex flex-wrap gap-4 justify-center md:justify-start">
                                    <a href="../user/edit_profile.php"
                                        class="px-6 py-2.5 bg-slate-900 dark:bg-slate-100 dark:text-slate-900 text-white rounded-xl flex items-center gap-2.5 font-bold hover:shadow-lg hover:-translate-y-0.5 transition-all text-sm">
                                        <i class="fas fa-edit text-xs"></i> Edit Profile
                                    </a>
                                    <a href="../BackendFiles/logout.php"
                                        class="px-6 py-2.5 bg-white dark:bg-slate-800 dark:text-white border border-slate-200 dark:border-slate-700 rounded-xl flex items-center gap-2.5 font-bold hover:bg-slate-50 dark:hover:bg-slate-700 transition-all text-sm shadow-sm">
                                        <i class="fas fa-sign-out-alt text-xs"></i> Logout
                                    </a>
                                    <form action="../BackendFiles/delete_account.php" method="POST"
                                        onsubmit="return confirm('⚠️ Permanently delete account?');" class="inline">
                                        <button name="delete"
                                            class="px-6 py-2.5 bg-red-50 dark:bg-red-900/20 text-red-500 rounded-xl flex items-center gap-2.5 font-bold hover:bg-red-100 dark:hover:bg-red-900/40 transition-all text-sm">
                                            <i class="fas fa-trash-alt text-xs"></i> Delete Account
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Stats Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 animate-slide-up stagger-2">
                        <div class="glass-card p-6 rounded-3xl group hover:border-red-500/50 transition-colors">
                            <div
                                class="w-11 h-11 bg-red-100 dark:bg-red-500/10 rounded-xl flex items-center justify-center text-red-500 mb-4 group-hover:scale-110 transition-transform">
                                <i class="fas fa-calendar-plus text-lg"></i>
                            </div>
                            <div class="text-2xl font-bold dark:text-white leading-none mb-1">
                                <?php echo $events_created; ?>
                            </div>
                            <div class="text-slate-500 dark:text-slate-400 text-xs font-bold uppercase tracking-wider">
                                Events Created</div>
                        </div>
                        <div class="glass-card p-6 rounded-3xl group hover:border-blue-500/50 transition-colors">
                            <div
                                class="w-11 h-11 bg-blue-100 dark:bg-blue-500/10 rounded-xl flex items-center justify-center text-blue-500 mb-4 group-hover:scale-110 transition-transform">
                                <i class="fas fa-users text-lg"></i>
                            </div>
                            <div class="text-2xl font-bold dark:text-white leading-none mb-1">
                                <?php echo $events_joined; ?>
                            </div>
                            <div class="text-slate-500 dark:text-slate-400 text-xs font-bold uppercase tracking-wider">
                                Events Joined</div>
                        </div>
                        <div class="glass-card p-6 rounded-3xl group hover:border-orange-500/50 transition-colors">
                            <div
                                class="w-11 h-11 bg-orange-100 dark:bg-orange-500/10 rounded-xl flex items-center justify-center text-orange-500 mb-4 group-hover:scale-110 transition-transform">
                                <i class="fas fa-ticket-alt text-lg"></i>
                            </div>
                            <div class="text-2xl font-bold dark:text-white leading-none mb-1">
                                <?php echo $events_joined; ?>
                            </div>
                            <div class="text-slate-500 dark:text-slate-400 text-xs font-bold uppercase tracking-wider">
                                Active Tickets</div>
                        </div>
                    </div>
                </div>

                <!-- Right Activity Panel -->
                <div class="lg:col-span-4 gap-8">
                    <div class="glass-card rounded-[2rem] p-8 animate-slide-up stagger-3 h-full">
                        <div class="flex items-center justify-between mb-8">
                            <h3 class="text-lg font-bold dark:text-white ring-offset-2">Recent Activity</h3>
                            <div
                                class="w-8 h-8 bg-yellow-400 rounded-full flex items-center justify-center text-white text-xs animate-pulse">
                                <i class="fas fa-bolt"></i>
                            </div>
                        </div>

                        <div class="space-y-6">
                            <?php if (mysqli_num_rows($recent_activity) > 0): ?>
                                <?php while ($act = mysqli_fetch_assoc($recent_activity)): ?>
                                    <div class="flex items-center gap-4 group">
                                        <div
                                            class="w-2.5 h-2.5 rounded-full <?php echo $act['type'] == 'created' ? 'bg-red-500 shadow-lg shadow-red-200' : 'bg-blue-500 shadow-lg shadow-blue-200'; ?> group-hover:scale-150 transition-transform duration-300">
                                        </div>
                                        <div class="flex-1">
                                            <div
                                                class="font-bold text-sm dark:text-slate-200 capitalize truncate w-full max-w-[120px]">
                                                <?php echo htmlspecialchars($act['event_name']); ?>
                                            </div>
                                            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-tighter">
                                                <?php echo $act['type'] == 'created' ? 'Host' : 'Participant'; ?>
                                            </div>
                                        </div>
                                        <div
                                            class="text-[10px] font-black text-slate-400 dark:text-slate-500 whitespace-nowrap">
                                            <?php echo date('d/m/Y', strtotime($act['event_date'])); ?>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="text-center py-12">
                                    <div class="text-slate-200 dark:text-slate-700 mb-4"><i
                                            class="fas fa-calendar-times text-5xl"></i></div>
                                    <p class="text-slate-400 text-xs font-bold italic uppercase">No recent activity</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Pro Promo -->
                        <div
                            class="mt-12 p-6 bg-gradient-to-br from-red-500 via-red-600 to-orange-500 rounded-3xl text-white shadow-xl shadow-red-200 dark:shadow-none border border-white/20">
                            <div class="flex items-center gap-3 mb-3">
                                <div class="p-2 bg-white/20 rounded-lg backdrop-blur-md">
                                    <i class="fas fa-star text-white"></i>
                                </div>
                                <h4 class="font-bold text-sm">Majama Pro ✨</h4>
                            </div>
                            <p class="text-[11px] leading-relaxed opacity-90 mb-6">Unlock priority event listing,
                                premium analytics, and custom ticket designs.</p>
                            <button
                                class="w-full py-2.5 bg-white text-red-600 rounded-xl text-[11px] font-black uppercase tracking-widest hover:bg-slate-50 transition-all shadow-md">Upgrade
                                Profile</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <!-- Animation Logic -->
    <script>
        window.addEventListener('load', () => {
            document.querySelector('.main-content').classList.add('opacity-100');
        });
    </script>
</body>

</html>