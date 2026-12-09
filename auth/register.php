<?php
session_start();
require '../DataBaseConn/db.php';

// Redirect if already logged in
if (isset($_SESSION['email'])) {
    header("Location: ../user/dashboard.php");
    exit();
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST["name"] ?? '');
    $email = trim($_POST["email"] ?? '');
    $password = $_POST["password"] ?? '';
    $confirm_password = $_POST["confirm_password"] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif (!preg_match("/[A-Z]/", $password)) {
        $error = "Password must contain at least one uppercase letter.";
    } elseif (!preg_match("/[0-9]/", $password)) {
        $error = "Password must contain at least one number.";
    } elseif (!preg_match("/[^A-Za-z0-9]/", $password)) {
        $error = "Password must contain at least one special character.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Check if email already exists
        $check_sql = "SELECT email FROM Users WHERE email = ?";
        $check_stmt = mysqli_prepare($conn, $check_sql);
        mysqli_stmt_bind_param($check_stmt, "s", $email);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);

        if (mysqli_num_rows($check_result) > 0) {
            $error = "An account with this email already exists.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert_sql = "INSERT INTO Users (Name, email, password) VALUES (?, ?, ?)";
            $insert_stmt = mysqli_prepare($conn, $insert_sql);
            mysqli_stmt_bind_param($insert_stmt, "sss", $name, $email, $hashed_password);

            if (mysqli_stmt_execute($insert_stmt)) {
                session_regenerate_id(true);
                $_SESSION['email'] = $email;
                $_SESSION['name'] = $name;
                header("Location: ../user/dashboard.php");
                exit();
            } else {
                $error = "Could not create account. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>MajamaMeet | Sign Up</title>
    <meta name="viewport" content="width=device-width, initial-scale=0.7">
    <link rel="icon" href="../frontend/MajamaMeet_logo_design.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../frontend/SajavatSheet/login.css">
</head>

<body>
    <div class="wrappers <?php echo !empty($error) ? 'shake' : ''; ?>">
        <h2 style="font-family: 'Baloo 2', cursive; color: #ff6b6b; margin-bottom: 16px;">Join MajamaMeet!</h2>
        <img src="../frontend/MajamaMeet_logo_design.png" alt="MajamaMeet Logo">

        <form method="POST">
            <h1>Sign Up</h1>

            <?php if (!empty($error)): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="inputbox">
                <input type="text" name="name" placeholder="Full Name"
                    value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
            </div>

            <div class="inputbox">
                <input type="email" name="email" placeholder="Enter your email"
                    value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
            </div>

            <div class="inputbox">
                <input type="password" id="password" name="password" placeholder="Create password (8+ chars, A-Z, 0-9, symbol)" required>
                <i class="fa-regular fa-eye" id="togglePassword"></i>
            </div>

            <div class="inputbox">
                <input type="password" name="confirm_password" placeholder="Confirm password" required>
            </div>

            <div class="btw">
                <button type="submit">Create Account</button>
            </div>

            <p style="margin-top: 14px;">
                Already have an account? <a href="login.php" class="acc" style="margin-top: 0;">Login</a>
            </p>
            <p style="margin-top: 8px;">
                <a href="../index.php" class="acc" style="margin-top: 0; color: #00BFA6;">&larr; Back to Home</a>
            </p>
        </form>
    </div>

    <script>
        const togglePassword = document.querySelector("#togglePassword");
        const password = document.querySelector("#password");
        togglePassword.addEventListener("click", function () {
            const type = password.getAttribute("type") === "password" ? "text" : "password";
            password.setAttribute("type", type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    </script>
</body>

</html>
