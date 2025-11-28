<?php
require_once 'includes/config.php';
$res = mysqli_query($conn, "SELECT * FROM courses LIMIT 1");
if ($row = mysqli_fetch_assoc($res)) {
    print_r($row);
} else {
    echo "No courses found.\n";
}
?>
