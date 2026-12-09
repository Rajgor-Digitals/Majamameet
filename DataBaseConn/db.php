<?php
$conn = mysqli_connect(
    "localhost",    // Local XAMPP MySQL host
    "root",         // Default XAMPP username
    "",             // Default XAMPP password (empty)
    "majamameet"    // Local database name
);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Global Site URL
$base_url = "http://localhost/Majamameet";
?>