<?php
require_once __DIR__ . '/../includes/session.php';
require_login('faculty');
require_once __DIR__ . '/../includes/functions.php';

$courses = get_courses_by_faculty_user($_SESSION['user_id']);
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Faculty Dashboard</title>
  <link rel="stylesheet" href="/college_management/assets/css/style.css">
</head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container">
  <h1>Faculty Dashboard</h1>
  <p>Select a course to take attendance:</p>
  <ul>
    <?php foreach ($courses as $c): ?>
      <li>
        <?= esc($c['course_name']) ?> (<?= esc($c['course_code']) ?>)
        — <a href="/college_management/faculty/attendance.php?course_id=<?= esc($c['course_id']) ?>">Attendance</a>
      </li>
    <?php endforeach; ?>
  </ul>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
