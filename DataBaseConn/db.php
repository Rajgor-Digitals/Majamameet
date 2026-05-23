<?php
$conn = mysqli_connect(
    "sql203.infinityfree.com",   // ✅ Host
    "if0_39345441",              // ✅ Username
    "Shrikant241006",            // ✅ Password
    "if0_39345441_newdb"        // ✅ Database name
);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Global Site URL
$base_url = "https://mjmt.xo.je";
?>