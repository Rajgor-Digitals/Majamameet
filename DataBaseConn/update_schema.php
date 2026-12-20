<?php
require __DIR__ . '/db.php';

function run_query($conn, $sql)
{
    try {
        if (mysqli_query($conn, $sql)) {
            echo "✅ Success: " . substr($sql, 0, 50) . "...\n";
        }
    } catch (mysqli_sql_exception $e) {
        echo "⚠️ Skipped (might already exist): " . $e->getMessage() . "\n";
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
run_query($conn, "ALTER TABLE event_participants ADD COLUMN guest_count INT NOT NULL DEFAULT 1");
run_query($conn, "ALTER TABLE event_participants ADD COLUMN family_members TEXT NULL");
run_query($conn, "ALTER TABLE event_participants ADD COLUMN requested_at DATETIME DEFAULT CURRENT_TIMESTAMP");
run_query($conn, "ALTER TABLE event_participants ADD COLUMN approved_at DATETIME NULL");

// Add unique constraint
run_query($conn, "ALTER TABLE event_participants ADD UNIQUE KEY unique_participant (user_email, event_code)");

// 3. Update Users table for Email verification & 7-day change cooldowns
echo "Updating Users table...\n";
run_query($conn, "ALTER TABLE Users ADD COLUMN is_verified TINYINT(1) NOT NULL DEFAULT 0");
run_query($conn, "ALTER TABLE Users ADD COLUMN name_changed_at DATETIME NULL");
run_query($conn, "ALTER TABLE Users ADD COLUMN password_changed_at DATETIME NULL");
run_query($conn, "ALTER TABLE Users DROP COLUMN otp_code");
run_query($conn, "ALTER TABLE Users DROP COLUMN otp_expires_at");

// 4. Add Soft Delete columns across Users, events, and event_participants
echo "Adding soft delete columns...\n";
run_query($conn, "ALTER TABLE Users ADD COLUMN is_deleted TINYINT(1) NOT NULL DEFAULT 0");
run_query($conn, "ALTER TABLE Users ADD COLUMN deleted_at DATETIME NULL");
run_query($conn, "ALTER TABLE events ADD COLUMN is_deleted TINYINT(1) NOT NULL DEFAULT 0");
run_query($conn, "ALTER TABLE events ADD COLUMN deleted_at DATETIME NULL");
run_query($conn, "ALTER TABLE event_participants ADD COLUMN is_deleted TINYINT(1) NOT NULL DEFAULT 0");
run_query($conn, "ALTER TABLE event_participants ADD COLUMN deleted_at DATETIME NULL");

echo "Database update completed.\n";
?>