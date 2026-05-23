<?php
require 'DataBaseConn/db.php';

function run_query($conn, $sql)
{
    if (mysqli_query($conn, $sql)) {
        echo "✅ Success: " . substr($sql, 0, 50) . "...\n";
    } else {
        echo "⚠️ Error (might already exist): " . mysqli_error($conn) . "\n";
    }
}

// 1. Update events table
echo "Updating events table...\n";
run_query($conn, "ALTER TABLE events ADD COLUMN is_private TINYINT(1) DEFAULT 0");
run_query($conn, "ALTER TABLE events ADD COLUMN approval_required TINYINT(1) DEFAULT 0");

// 2. Update event_participants table
echo "Updating event_participants table...\n";
// Modify ticket_id to be nullable
run_query($conn, "ALTER TABLE event_participants MODIFY ticket_id VARCHAR(50) NULL");

// Add new columns
run_query($conn, "ALTER TABLE event_participants ADD COLUMN status ENUM('pending','approved','rejected') DEFAULT 'pending'");
run_query($conn, "ALTER TABLE event_participants ADD COLUMN ticket_status ENUM('unused','used') DEFAULT 'unused'");
run_query($conn, "ALTER TABLE event_participants ADD COLUMN requested_at DATETIME DEFAULT CURRENT_TIMESTAMP");
run_query($conn, "ALTER TABLE event_participants ADD COLUMN approved_at DATETIME NULL");

// Add unique constraint
run_query($conn, "ALTER TABLE event_participants ADD UNIQUE KEY unique_participant (user_email, event_code)");

echo "Database update completed.\n";
?>