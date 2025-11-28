<?php
// create_admin.php  -- RUN ONCE and DELETE after use!
require_once __DIR__ . '/includes/config.php';

$username = 'admin';       // change if you want
$password_plain = 'admin123'; // change to a stronger password
$role = 'admin';

// check if user exists
$sql = "SELECT user_id FROM users WHERE username = ? LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
$exists = mysqli_stmt_num_rows($stmt) > 0;
mysqli_stmt_close($stmt);

if ($exists) {
    echo "User already exists. Delete this file after use.";
    exit;
}

$hash = password_hash($password_plain, PASSWORD_DEFAULT);

$sql = "INSERT INTO users (username, password, role) VALUES (?, ?, ?)";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "sss", $username, $hash, $role);
$ok = mysqli_stmt_execute($stmt);
if ($ok) {
    echo "Admin user created. Username: {$username}, Password: {$password_plain}. Delete this file now.";
} else {
    echo "Insert failed: " . mysqli_error($conn);
}
mysqli_stmt_close($stmt);
