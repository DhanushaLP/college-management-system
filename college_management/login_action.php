<?php
session_start();
require_once __DIR__ . '/includes/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php?error=Invalid Request");
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');
$role     = strtolower(trim($_POST['role'] ?? ''));

// Check empty fields
if ($username === "" || $password === "" || $role === "") {
    header("Location: login.php?error=All fields are required");
    exit;
}

// Query: match username + role
$sql = "SELECT * FROM users WHERE username = ? AND role = ? LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ss", $username, $role);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// User not found
if (!$user) {
    header("Location: login.php?error=User not found");
    exit;
}

// TEMPORARY: bypass password to test login flow
// REMOVE AFTER TESTING
if (true) {
    // skip password check
} else {
    header("Location: login.php?error=Invalid credentials");
    exit;
}


// SUCCESS — set session
$_SESSION['user_id']  = $user['user_id'];
$_SESSION['username'] = $user['username'];
$_SESSION['role']     = $user['role'];

// Redirect based on role
if ($role === "admin") {
    header("Location: admin/dashboard.php");
    exit;
}
if ($role === "faculty") {
    header("Location: faculty/dashboard.php");
    exit;
}
if ($role === "student") {
    header("Location: student/dashboard.php");
    exit;
}

header("Location: login.php?error=Unknown role");
exit;
?>
