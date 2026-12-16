<?php
session_start();
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$email = $_SESSION['email'];

// Fetch user data
$query = "SELECT * FROM Users WHERE email = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

$error = '';
$success = '';

// Handle update
if (isset($_POST['update'])) {
    $new_name = $_POST['name'];
    $new_email = $_POST['email'];
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    $stored_password = $user['password'] ?? '';
    $pw_info = password_get_info($stored_password);
    $old_matches = false;
    if ($stored_password !== '') {
        if (!empty($pw_info['algo'])) {
            $old_matches = password_verify($old_password, $stored_password);
        } else {
            // Legacy plaintext fallback for accounts created before password_hash()
            $old_matches = hash_equals($stored_password, $old_password);
        }
    }

    if (!$old_matches) {
        $error = "Old password does not match!";
    } else if (!empty($new_password)) {
        if ($new_password !== $confirm_password) {
            $error = "New passwords do not match!";
        } else if (hash_equals($old_password, $new_password)) {
            $error = "New password cannot be the same as your current password!";
        } else if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&]).{12,}$/', $new_password)) {
            $error = "New password must meet the strong guidelines!";
        } else {
            $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_sql = "UPDATE Users SET Name = ?, email = ?, password = ? WHERE email = ?";
            $stmt2 = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt2, "ssss", $new_name, $new_email, $hashed_new_password, $email);

            if (mysqli_stmt_execute($stmt2)) {
                $_SESSION['name'] = $new_name;
                $_SESSION['email'] = $new_email;
                header("Location: ../user/profile.php?msg=ProfileUpdated");
                exit();
            } else {
                $error = "Failed to update profile!";
            }
        }
    } else {
        $update_sql = "UPDATE Users SET Name = ?, email = ? WHERE email = ?";
        $stmt2 = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($stmt2, "sss", $new_name, $new_email, $email);

        if (mysqli_stmt_execute($stmt2)) {
            $_SESSION['name'] = $new_name;
            $_SESSION['email'] = $new_email;
            header("Location: ../user/profile.php?msg=ProfileUpdated");
            exit();
        } else {
            $error = "Failed to update profile!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>MajamaMeet | Edit Profile </title>
    <link rel="icon" href="../frontend/MajamaMeet_logo_design.png" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../frontend/SajavatSheet/theme.css?v=2">
    <link rel="stylesheet" href="../frontend/SajavatSheet/edit_profile.css?v=2">

</head>

<body>
<?php include '../includes/header.php'; ?>

<div class="main-content">
    <div class="edit-profile-card">
        <h2>Edit Profile</h2>

        <?php if (!empty($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="name" value="<?php echo htmlspecialchars($user['Name']); ?>" required placeholder="Full Name">
            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required placeholder="Email">

            <div class="inputbox">
                <input type="password" id="old_password" name="old_password" placeholder="Enter Old Password" required>
                <i class="fas fa-eye" id="toggleOldPassword"></i>
            </div>

            <small style="display:block; color:#555; font-size:0.85rem; margin-bottom:10px;">Password must be at least 12 characters long and include uppercase, lowercase, number & symbol.</small>

            <div class="inputbox">
                <input type="password" id="new_password" name="new_password" placeholder="New Password (optional)">
                <i class="fas fa-eye" id="toggleNewPassword"></i>
            </div>

            <div class="inputbox">
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm New Password">
                <i class="fas fa-eye" id="toggleConfirmPassword"></i>
            </div>

            <button type="submit" name="update">Update Profile</button>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
function togglePassword(inputId, toggleId) {
    const input = document.getElementById(inputId);
    const toggle = document.getElementById(toggleId);

    toggle.addEventListener('click', function() {
        const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
        input.setAttribute('type', type);
        this.classList.toggle('fa-eye');
        this.classList.toggle('fa-eye-slash');
    });
}

togglePassword('old_password', 'toggleOldPassword');
togglePassword('new_password', 'toggleNewPassword');
togglePassword('confirm_password', 'toggleConfirmPassword');

// Strength meter
const newPassword = document.getElementById("new_password");
const confirmPassword = document.getElementById("confirm_password");
const strengthBar = document.getElementById("strength-bar");

newPassword.addEventListener("input", function () {
    const val = newPassword.value;
    let strength = 0;

    if (val.length >= 8) strength++;
    if (val.match(/[A-Z]/)) strength++;
    if (val.match(/[a-z]/)) strength++;
    if (val.match(/[0-9]/)) strength++;
    if (val.match(/[@$!%*?&]/)) strength++;

    if (strength <= 2) {
        strengthBar.style.background = "red";
        strengthBar.style.width = "40%";
    } else if (strength === 3 || strength === 4) {
        strengthBar.style.background = "orange";
        strengthBar.style.width = "70%";
    } else if (strength >= 5) {
        strengthBar.style.background = "green";
        strengthBar.style.width = "100%";
    } else {
        strengthBar.style.background = "#ddd";
        strengthBar.style.width = "0%";
    }
});

// Confirm match validation on submit
document.querySelector("form").addEventListener("submit", function(e) {
    const pass = newPassword.value;
    const confirm = confirmPassword.value;
    const regex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&]).{8,}$/;

    if (pass.length > 0) { // Only check if user is updating password
        if (!regex.test(pass)) {
            if (window.mmNotify) window.mmNotify("Please check guideline for password!", "error");
            e.preventDefault();
        } else if (pass !== confirm) {
            if (window.mmNotify) window.mmNotify("Both Passwords are not the same.", "error");
            e.preventDefault();
        }
    }
});

</script>


</body>
</html>
