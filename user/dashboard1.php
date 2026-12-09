<?php
session_start();

$name = isset($_SESSION['name']) ? $_SESSION['name'] : '';
$current_page = basename($_SERVER['PHP_SELF']);
$mustSetPassword = isset($_SESSION['must_set_password']) ? true : false;
?>

<head>
    <title> MajamaMeet | Dashboard </title>
</head>
<link rel="stylesheet" href="../frontend/SajavatSheet/dashboard.css">

<?php include '../includes/public_header.php'; ?>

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
</div>

<!-- ✅ Close the .main div opened in ../includes/header.php -->
</div> <!-- end of .main -->

<?php if ($mustSetPassword): ?>
    <!-- Overlay + Modal -->
    <div class="overlay"></div>
    <div id="setPasswordModal">
        <div class="modal-container">
            <h3>Set Your Password 🔑</h3>
            <p class="modal-subtitle">Create a strong password to secure your account.</p>
            <form id="setPasswordForm">
                <input type="password" name="password" placeholder="Enter password" required>
                <input type="password" name="confirm_password" placeholder="Confirm password" required>
                <button type="submit" class="modal-btn">Save Password</button>
            </form>
            <p id="passwordMsg"></p>
        </div>
    </div>

    <style>
    </style>

    <script>
        document.getElementById("setPasswordForm").addEventListener("submit", function (e) {
            e.preventDefault();

            let formData = new FormData(this);

            fetch("../BackendFiles/save_password.php", {
                method: "POST",
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    const msgEl = document.getElementById("passwordMsg");
                    if (data.success) {
                        msgEl.style.color = "green";
                        msgEl.innerText = data.message;
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        msgEl.style.color = "red";
                        msgEl.innerText = data.message;
                    }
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