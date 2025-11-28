<?php
require_once __DIR__ . '/../includes/session.php';
require_login('faculty');
require_once __DIR__ . '/../includes/functions.php';

$csrf = generate_csrf_token();
$user_id = $_SESSION['user_id'];

$courses = get_courses_by_faculty_user($user_id);

// Determine selected course & date
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = (int)($_POST['course_id'] ?? 0);
}

$today = date('Y-m-d');
$date = $_GET['date'] ?? ($_POST['date'] ?? $today);
$errors = [];
$success = get_flash('success');
$error = get_flash('error');

// Ensure the selected course belongs to this faculty
$valid_course_ids = array_column($courses, 'course_id');
if ($course_id && !in_array($course_id, $valid_course_ids, true)) {
    $errors[] = "You are not assigned to this course.";
    $course_id = 0;
}

// SAVE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $course_id = (int)$_POST['course_id'];
        $date = $_POST['date'];

        // Gather status map
        $status_map = [];
        foreach (($_POST['status'] ?? []) as $sid => $val) {
            $status_map[(int)$sid] = ($val === 'Present') ? 'Present' : 'Absent';
        }

        // Include unchecked students as Absent
        $all_students = get_students_by_course($course_id);
        foreach ($all_students as $s) {
            $sid = (int)$s['student_id'];
            if (!isset($status_map[$sid])) $status_map[$sid] = 'Absent';
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $attendance_map = $_POST['att'] ?? [];

            list($ok, $msg) = save_attendance_batch($course_id, $date, $attendance_map);

            if ($ok) {
                set_flash('success', 'Attendance saved successfully.');
            } else {
                set_flash('error', $msg);
            }

            header("Location: attendance.php?course_id=$course_id&date=$date");
            exit;
        }

        if ($ok) {
            set_flash('success', "Attendance saved for $date");
            header("Location: /college_management/faculty/attendance.php?course_id=$course_id&date=$date");
            exit;
        } else {
            $errors[] = $msg;
        }
    }
}

// Prepare UI data when course selected
$students = [];
$prefill = [];
if ($course_id) {
    $students = get_students_by_course($course_id);
    $prefill = get_attendance_map_for_date($course_id, $date); // pre-check if already marked
}

?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Attendance</title>
  <link rel="stylesheet" href="/college_management/assets/css/style.css">
  <style>
    .table { width:100%; border-collapse:collapse; margin-top:12px; }
    .table th, .table td { border:1px solid #e3e7ee; padding:8px; }
    .row-actions { display:flex; gap:8px; align-items:center; }
    .filters { display:flex; gap:8px; margin:10px 0; }
  </style>
</head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container">
  <h1>Mark Attendance</h1>

  <?php if ($success): ?><div class="success"><?= esc($success) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="error"><?= esc($error) ?></div><?php endif; ?>
  <?php if ($errors): ?>
    <div class="error"><ul><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <!-- Course & Date Filters -->
  <form method="get" class="filters">
    <label>
      Course
      <select name="course_id" required>
        <option value="">-- select --</option>
        <?php foreach ($courses as $c): ?>
          <option value="<?= $c['course_id'] ?>" <?= ($course_id == $c['course_id']) ? 'selected' : '' ?>>
            <?= esc($c['course_name']) ?> (<?= esc($c['course_code']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </label>

    <label>
      Date
      <input type="date" name="date" value="<?= esc($date) ?>">
    </label>

    <button type="submit">Load</button>
  </form>

  <?php if ($course_id): ?>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= esc($csrf) ?>">
      <input type="hidden" name="course_id" value="<?= esc($course_id) ?>">
      <input type="hidden" name="date" value="<?= esc($date) ?>">

      <div class="row-actions">
        <button type="button" id="markAllPresent">Mark all Present</button>
        <button type="button" id="markAllAbsent">Mark all Absent</button>
        <button type="submit">Save Attendance</button>
      </div>

      <table class="table">
        <thead>
          <tr>
            <th>#</th>
            <th>Roll No</th>
            <th>Name</th>
            <th>Present</th>
            <th>Absent</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($students)): ?>
            <tr><td colspan="5">No students enrolled in this course.</td></tr>
          <?php else: ?>
            <?php foreach ($students as $idx => $s): 
              $sid = (int)$s['student_id'];
              $st = $prefill[$sid] ?? 'Absent';
            ?>
              <tr>
                <td><?= $idx + 1 ?></td>
                <td><?= esc($s['roll_no']) ?></td>
                <td><?= esc($s['name']) ?></td>
                <td>
                  <input type="radio" name="status[<?= $sid ?>]" value="Present" id="p<?= $sid ?>" <?= $st==='Present'?'checked':'' ?>>
                </td>
                <td>
                  <input type="radio" name="status[<?= $sid ?>]" value="Absent" id="a<?= $sid ?>" <?= $st!=='Present'?'checked':'' ?>>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>

      <div class="row-actions" style="margin-top:10px;">
        <button type="submit">Save Attendance</button>
      </div>
    </form>

    <script>
      const markAllPresent = document.getElementById('markAllPresent');
      const markAllAbsent = document.getElementById('markAllAbsent');
      markAllPresent?.addEventListener('click', () => {
        document.querySelectorAll('input[type=radio][value="Present"]').forEach(el => el.checked = true);
      });
      markAllAbsent?.addEventListener('click', () => {
        document.querySelectorAll('input[type=radio][value="Absent"]').forEach(el => el.checked = true);
      });
    </script>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
