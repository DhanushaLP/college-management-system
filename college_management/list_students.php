<?php
require_once 'includes/config.php';
$res = mysqli_query($conn, "SELECT student_id, name, email FROM students");
while ($row = mysqli_fetch_assoc($res)) {
    echo "ID: " . $row['student_id'] . " | Name: " . $row['name'] . " | Email: " . $row['email'] . "\n";
}
?>
