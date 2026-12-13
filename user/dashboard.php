<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$name = isset($_SESSION['name']) ? $_SESSION['name'] : '';
$current_page = basename($_SERVER['PHP_SELF']);
$mustSetPassword = isset($_SESSION['must_set_password']) ? true : false;
?>

<head>
    <title> MajamaMeet | Dashboard </title>
</head>
<link rel="stylesheet" href="../frontend/SajavatSheet/dashboard.css?v=3">
<link rel="stylesheet" href="../frontend/SajavatSheet/event_carousel.css?v=2">

<?php include '../includes/header.php'; ?>

<!-- Main Content Area -->
<div class="content <?php echo $mustSetPassword ? 'blurred' : ''; ?>">
    <h2>Welcome, <?php echo strtoupper($name); ?> 👋</h2>
    <div class="card-container">
        <div class="card">
            <h3>Create Event</h3>
            <p>Host amazing events with MajamaMeet.</p>
            <a href="../events/create_event.php"><button class="btn">Create</button></a>
        </div>
        <div class="card">
            <h3>Join Event</h3>
            <p>Find and join your favorite events easily.</p>
            <a href="../events/event_search.php"><button class="btn">Join</button></a>
        </div>
    </div>

    <?php include '../includes/event_carousel.php'; ?>
</div>

<!-- ✅ Close the .main div opened in ../includes/header.php -->
</div> <!-- end of .main -->

<?php if ($mustSetPassword): ?>
    <!-- Modern Tailwind & Fonts -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">



    <div id="modernModalContainer" class="fixed inset-0 z-[9999] flex items-center justify-center p-4">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity duration-300"></div>

        <!-- Modal Card -->
        <div id="modalCard"
            class="glass w-full max-w-md rounded-3xl shadow-2xl p-8 transform scale-95 opacity-0 transition-all duration-300 relative z-[10000]">

            <!-- Success Content -->
            <div id="successContent" class="hidden text-center py-8">
                <div class="checkmark-wrapper mb-6">
                    <svg class="checkmark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
                        <circle class="checkmark-circle" cx="26" cy="26" r="25" fill="none" />
                        <path class="checkmark-check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8" />
                    </svg>
                </div>
                <h2 class="text-2xl font-bold text-slate-800 mb-2">Password Set!</h2>
                <p class="text-slate-500 mb-8">Your account is now secure. Reloading dashboard...</p>
            </div>

            <!-- Form Content -->
            <div id="formContent">
                <div class="text-center mb-8">
                    <div
                        class="inline-flex items-center justify-center w-16 h-16 bg-[#EDFFE5] rounded-2xl mb-4 text-[#0B462B] animate-float">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </div>
                    <h2 class="text-2xl font-bold text-slate-800">Set New Password</h2>
                    <p class="text-slate-500 mt-1">Create a secure password for your account.</p>
                </div>

                <form id="passwordForm" class="space-y-6">
                    <div class="space-y-2">
                        <div class="floating-label-group">
                            <input type="password" id="password" name="password" placeholder=" " required
                                class="w-full px-4 py-3.5 bg-white border border-slate-200 rounded-xl outline-none focus:border-[#0B462B] focus:ring-4 focus:ring-emerald-50/50 transition-all">
                            <label for="password">New Password</label>
                            <button type="button" onclick="togglePassword('password', this)"
                                class="absolute right-3 top-3.5 text-slate-400 hover:text-slate-600">
                                <svg id="eye-off" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg id="eye-on" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 hidden" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                </svg>
                            </button>
                        </div>
                        <div class="space-y-1.5 px-1">
                            <div class="flex items-center justify-between text-xs font-semibold uppercase tracking-wider">
                                <span class="text-slate-400">Security Strength</span>
                                <span id="strengthLabel" class="text-slate-400">Very Weak</span>
                            </div>
                            <div class="h-1.5 w-full bg-slate-100 rounded-full overflow-hidden">
                                <div id="strengthBar" class="strength-bar h-full w-0 bg-slate-300"></div>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2 mt-4 pt-2">
                            <div id="rule-length"
                                class="flex items-center space-x-2 text-sm text-slate-400 transition-colors">
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                        clip-rule="evenodd"></path>
                                </svg>
                                <span>8+ Characters</span>
                            </div>
                            <div id="rule-upper"
                                class="flex items-center space-x-2 text-sm text-slate-400 transition-colors">
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                        clip-rule="evenodd"></path>
                                </svg>
                                <span>Uppercase</span>
                            </div>
                            <div id="rule-number"
                                class="flex items-center space-x-2 text-sm text-slate-400 transition-colors">
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                        clip-rule="evenodd"></path>
                                </svg>
                                <span>Number</span>
                            </div>
                            <div id="rule-symbol"
                                class="flex items-center space-x-2 text-sm text-slate-400 transition-colors">
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                        clip-rule="evenodd"></path>
                                </svg>
                                <span>Symbol</span>
                            </div>
                        </div>
                    </div>

                    <div class="floating-label-group">
                        <input type="password" id="confirmPassword" name="confirm_password" placeholder=" " required
                            class="w-full px-4 py-3.5 bg-white border border-slate-200 rounded-xl outline-none focus:border-[#0B462B] focus:ring-4 focus:ring-emerald-50/50 transition-all">
                        <label for="confirmPassword">Confirm Password</label>

                        <!-- Toggle and Match Indicator Container -->
                        <div class="absolute right-3 top-3.5 flex items-center space-x-2">
                            <!-- Toggle Eye -->
                            <button type="button" onclick="togglePassword('confirmPassword', this)"
                                class="text-slate-400 hover:text-slate-600 transition-colors">
                                <svg id="eye-off" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg id="eye-on" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 hidden" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                </svg>
                            </button>

                            <!-- Match Indicator Icon -->
                            <div id="matchIndicator" class="hidden">
                                <span id="matchSuccess" class="hidden text-green-500"><svg
                                        xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg></span>
                                <span id="matchError" class="hidden text-red-400"><svg xmlns="http://www.w3.org/2000/svg"
                                        class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg></span>
                            </div>
                        </div>
                    </div>

                    <button type="submit" id="submitBtn" disabled
                        class="w-full py-4 bg-[#181A18] disabled:bg-slate-300 disabled:cursor-not-allowed hover:bg-[#0B462B] text-white rounded-xl font-bold shadow-lg shadow-emerald-100 transition-all active:scale-[0.98] group relative overflow-hidden">
                        <span id="btnText">Save Password</span>
                        <div id="btnLoader" class="hidden absolute inset-0 flex items-center justify-center bg-[#181A18]">
                            <svg class="animate-spin h-6 w-6 text-white" stroke="currentColor" fill="none"
                                viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                        </div>
                    </button>
                    <p id="passwordMsg" class="text-center text-sm font-medium"></p>
                </form>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('load', () => {
            const card = document.getElementById('modalCard');
            setTimeout(() => { card.classList.remove('scale-95', 'opacity-0'); card.classList.add('animate-scale-in'); }, 100);
        });

        function togglePassword(id, btn) {
            const input = document.getElementById(id), on = btn.querySelector('#eye-on'), off = btn.querySelector('#eye-off');
            input.type = input.type === 'password' ? 'text' : 'password';
            on.classList.toggle('hidden'); off.classList.toggle('hidden');
        }

        const pInput = document.getElementById('password'), cInput = document.getElementById('confirmPassword');
        [pInput, cInput].forEach(inp => inp.addEventListener('input', () => {
            const pwd = pInput.value, conf = cInput.value;
            const checks = { length: pwd.length >= 8, upper: /[A-Z]/.test(pwd), number: /[0-9]/.test(pwd), symbol: /[^A-Za-z0-9]/.test(pwd) };
            Object.keys(checks).forEach(r => {
                const el = document.getElementById(`rule-${r}`);
                el.className = `flex items-center space-x-2 text-sm transition-colors ${checks[r] ? 'text-green-500' : 'text-slate-400'}`;
            });
            const passCount = Object.values(checks).filter(Boolean).length;
            const bar = document.getElementById('strengthBar'), lbl = document.getElementById('strengthLabel');
            const cols = ['bg-slate-300', 'bg-red-300', 'bg-orange-300', '#FFB300', 'bg-green-500'];
            const txts = ['Very Weak', 'Weak', 'Medium', 'Strong', 'Secure'];
            bar.style.width = (passCount / 4 * 100) + '%'; bar.className = 'strength-bar h-full ' + (passCount === 3 ? 'bg-[#FFB300]' : cols[passCount]);
            lbl.innerText = txts[passCount]; lbl.className = passCount > 2 ? 'text-green-500 font-bold' : 'text-slate-400';

            const matchInd = document.getElementById('matchIndicator'), mS = document.getElementById('matchSuccess'), mE = document.getElementById('matchError');
            if (conf.length > 0) {
                matchInd.classList.remove('hidden');
                const matched = pwd === conf;
                mS.classList.toggle('hidden', !matched); mE.classList.toggle('hidden', matched);
                cInput.className = `w-full px-4 py-3.5 bg-white border rounded-xl outline-none focus:ring-4 transition-all ${matched ? 'border-green-500 focus:border-green-500 focus:ring-green-50/50' : 'border-red-300 focus:border-red-500 focus:ring-red-50/50'}`;
            } else { matchInd.classList.add('hidden'); cInput.className = "w-full px-4 py-3.5 bg-white border border-slate-200 rounded-xl outline-none focus:border-[#0B462B] focus:ring-4 focus:ring-emerald-50/50 transition-all"; }
            document.getElementById('submitBtn').disabled = !(passCount === 4 && pwd === conf);
        }));

        document.getElementById('passwordForm').addEventListener('submit', function (e) {
            e.preventDefault();
            const btn = document.getElementById('submitBtn'), txt = document.getElementById('btnText'), load = document.getElementById('btnLoader');
            btn.disabled = true; txt.classList.add('opacity-0'); load.classList.remove('hidden');

            fetch("../BackendFiles/save_password.php", { method: "POST", body: new FormData(this) })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('formContent').classList.add('animate-fade-out');
                        setTimeout(() => {
                            document.getElementById('formContent').classList.add('hidden');
                            const sC = document.getElementById('successContent');
                            sC.classList.remove('hidden'); sC.classList.add('animate-fade-in');
                            setTimeout(() => location.reload(), 2000);
                        }, 300);
                    } else {
                        const msg = document.getElementById('passwordMsg');
                        msg.innerText = data.message; msg.style.color = "red";
                        document.getElementById('modalCard').classList.add('shake');
                        setTimeout(() => document.getElementById('modalCard').classList.remove('shake'), 400);
                        btn.disabled = false; txt.classList.remove('opacity-0'); load.classList.add('hidden');
                    }
                })
                .catch(() => {
                    btn.disabled = false; txt.classList.remove('opacity-0'); load.classList.add('hidden');
                });
        });
    </script>
<?php endif; ?>

<script>
    const toggleBtn = document.getElementById("toggleBtn");
    if (toggleBtn) {
        toggleBtn.onclick = () => {
            document.getElementById("sidebar").classList.toggle("collapsed");
        };
    }

    const modeSwitch = document.getElementById("modeSwitch");
    if (modeSwitch) {
        modeSwitch.onchange = () => {
            document.body.classList.toggle("dark-mode");
        };
    }
</script>

<?php include '../includes/footer.php'; ?>