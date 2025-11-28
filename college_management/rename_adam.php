<?php
require_once 'includes/config.php';

echo "Renaming Adam to Dhanusha...\n";

$sql = "UPDATE students SET name = 'Dhanusha', email = 'dhanusha01@gmail.com' WHERE name = 'Adam'";
if (mysqli_query($conn, $sql)) {
    echo "Updated " . mysqli_affected_rows($conn) . " rows.\n";
} else {
    echo "Error: " . mysqli_error($conn) . "\n";
}

// Also update the user 'adam' if exists to 'dhanusha' (optional but good)
// But 'dhanusha' username might already exist.
// So I'll just update the student record as requested.

echo "Done.\n";
?>
