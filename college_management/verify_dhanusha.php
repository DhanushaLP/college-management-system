<?php
require_once 'includes/config.php';
$res = mysqli_query($conn, "SELECT name, email FROM students WHERE name = 'Dhanusha'");
if ($row = mysqli_fetch_assoc($res)) {
    print_r($row);
}
?>
