<?php
require_once '../includes/security.php';
session_unset(); // clear session variables
session_destroy(); // destroy the session
mm_clear_session_cookie();
header("Location: ../auth/login.php"); // send user back to login
exit();
?>