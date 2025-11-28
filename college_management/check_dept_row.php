<?php
require_once 'includes/config.php';
$res = mysqli_query($conn, "SELECT * FROM departments LIMIT 1");
if ($row = mysqli_fetch_assoc($res)) {
    print_r($row);
} else {
    echo "No departments found.\n";
}
?>
