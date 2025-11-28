<?php
require_once 'includes/config.php';

echo "Updating email for Dhanusha...\n";

$newEmail = 'dhanush01@gmail.com';
$sql = "UPDATE students SET email = '$newEmail' WHERE name = 'Dhanusha'";

if (mysqli_query($conn, $sql)) {
    echo "Updated " . mysqli_affected_rows($conn) . " rows to $newEmail.\n";
} else {
    echo "Error: " . mysqli_error($conn) . "\n";
}

echo "Done.\n";
?>
