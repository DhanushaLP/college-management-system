<?php
if (session_status() === PHP_SESSION_NONE) session_start();
?>
<header style="background:#0b6fbf;color:#fff;padding:10px;">
  <div class="container" style="display:flex;justify-content:space-between;align-items:center;">
    <div><strong>College Management</strong></div>
    <nav>
      <?php if (isset($_SESSION['username'])): ?>
        <span><?= esc($_SESSION['username']) ?> (<?= esc($_SESSION['role']) ?>)</span>
        <a style="color:#fff;margin-left:12px;" href="/college_management/logout.php">Logout</a>
      <?php else: ?>
        <a style="color:#fff;margin-left:12px;" href="/college_management/login.php">Login</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<div style="height:12px;"></div>

<?php if (isset($_SESSION['role']) && $_SESSION['role']==='student'): ?>
  <a style="color:#666;margin-left:12px;" href="/college_management/student/dashboard.php">Dashboard</a>
  <a style="color:#666;margin-left:12px;" href="/college_management/student/attendance.php">Attendance</a>
  <a style="color:#666;margin-left:12px;" href="/college_management/student/marks.php">Marks</a>
  <a style="color:#666;margin-left:12px;" href="/college_management/student/profile.php">Profile</a>
<?php endif; ?>

