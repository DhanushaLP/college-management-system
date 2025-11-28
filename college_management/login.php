<?php
// login.php
session_start();
if (isset($_SESSION['user_id'])) {
    // Already logged in -> redirect according to role
    $role = $_SESSION['role'] ?? '';
    if ($role === 'admin') header('Location: /college_management/admin/dashboard.php');
    elseif ($role === 'faculty') header('Location: /college_management/faculty/dashboard.php');
    elseif ($role === 'student') header('Location: /college_management/student/dashboard.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Login — College Management</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/college_management/assets/css/style.css">
</head>
<body class="login-page">
  <div class="login-card">
    <h1>College Management — Login</h1>
    <?php if (isset($_GET['error'])): ?>
      <div class="error"><?= htmlspecialchars($_GET['error']) ?></div>
    <?php endif; ?>

    <form id="loginForm" action="/college_management/login_action.php" method="post">
      <label for="username">Username</label>
      <input type="text" id="username" name="username" required />

      <label for="password">Password</label>
      <input type="password" id="password" name="password" required />

      <label for="role">Login As</label>
      <select id="role" name="role" required>
        <option value="admin">Admin</option>
        <option value="faculty">Faculty</option>
        <option value="student">Student</option>
      </select>

      <button type="submit">Login</button>
    </form>
  </div>

  <script>
    // basic client-side validation (optional)
    document.getElementById('loginForm').addEventListener('submit', function(e){
      const u = document.getElementById('username').value.trim();
      const p = document.getElementById('password').value.trim();
      if (!u || !p) {
        e.preventDefault();
        alert('Enter username and password');
      }
    });
  </script>
</body>
</html>
