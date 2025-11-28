<?php
require_once __DIR__ . '/../includes/session.php';
require_login('faculty');
require_once __DIR__ . '/../includes/functions.php';

$csrf = generate_csrf_token();
$user_id = $_SESSION['user_id'];

$courses = get_courses_by_faculty_user($user_id);

$course_id = $_GET['course_id'] ?? $_POST['course_id'] ?? 0;
$assessment = $_GET['assessment'] ?? $_POST['assessment'] ?? '';
$errors = [];
$success = get_flash('success');

$students = [];
$prefill = [];

if ($course_id) {
    // Validate faculty-course access
    $valid_course_ids = array_column($courses, 'course_id');
    if (!in_array($course_id, $valid_course_ids)) {
        $errors[] = "You are not assigned to this course.";
        $course_id = 0;
    } else {
        $students = get_students_by_course($course_id);
        if ($assessment) {
            $prefill = get_marks_for_course_assessment($course_id, $assessment);
        }
    }
}

// SAVE MARKS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "Invalid CSRF token.";
    } else {
        $marks_map = [];
        foreach ($_POST['marks'] as $sid => $m) {
            $m = floatval($m);
            if ($m < 0 || $m > 100) {
                $errors[] = "Marks must be between 0 and 100.";
                break;
            }
            $marks_map[$sid] = $m;
        }

        if (empty($errors)) {
            list($ok, $msg) = save_marks_batch($course_id, $assessment, $marks_map);
            if ($ok) {
                set_flash('success', "Marks saved successfully.");
                header("Location: marks.php?course_id=$course_id&assessment=$assessment");
                exit;
            } else {
                $errors[] = $msg;
            }
        }
    }
}
?>
<!doctype html>
<html>
<head>
<title>Enter Marks</title>
<link rel="stylesheet" href="/college_management/assets/css/style.css">
<style>
.table { width:100%; border-collapse:collapse; margin-top:12px; }
.table th, .table td { padding:8px; border:1px solid #dce0e3; }
</style>
</head>
<body>

<?php include __DIR__ . '/../includes/header.php'; ?>
<div class="container">

<h1>Enter Marks</h1>

<?php if ($success): ?><div class="success"><?= esc($success) ?></div><?php endif; ?>
<?php if ($errors): ?>
<div class="error"><ul><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<!-- Course + Assessment Selection -->
<form method="get">
    <label>Course:</label>
    <select name="course_id" required>
        <option value="">-- select --</option>
        <?php foreach ($courses as $c): ?>
        <option value="<?= $c['course_id'] ?>" <?= ($course_id == $c['course_id'])?'selected':'' ?>>
            <?= esc($c['course_name']) ?> (<?= esc($c['course_code']) ?>)
        </option>
        <?php endforeach; ?>
    </select>

    <label>Assessment:</label>
    <select name="assessment" required>
        <option value="">-- choose --</option>
        <option value="Internal Test 1" <?= $assessment=='Internal Test 1'?'selected':'' ?>>Internal Test 1</option>
        <option value="Internal Test 2" <?= $assessment=='Internal Test 2'?'selected':'' ?>>Internal Test 2</option>
        <option value="Assignment" <?= $assessment=='Assignment'?'selected':'' ?>>Assignment</option>
        <option value="Final Exam" <?= $assessment=='Final Exam'?'selected':'' ?>>Final Exam</option>
    </select>

    <button type="submit">Load</button>
</form>

<?php if ($course_id && $assessment): ?>
<form method="post">
    <input type="hidden" name="csrf_token" value="<?= esc($csrf) ?>">
    <input type="hidden" name="course_id" value="<?= esc($course_id) ?>">
    <input type="hidden" name="assessment" value="<?= esc($assessment) ?>">

    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th>Roll No</th>
                <th>Name</th>
                <th>Marks (0–100)</th>
                <th>Grade</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($students as $i => $s):
                $sid = $s['student_id'];
                $m = $prefill[$sid]['marks_obtained'] ?? '';
                $g = $prefill[$sid]['grade'] ?? '-';
            ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><?= esc($s['roll_no']) ?></td>
                <td><?= esc($s['name']) ?></td>
                <td><input type="number" name="marks[<?= $sid ?>]" min="0" max="100" step="0.01"
                           value="<?= esc($m) ?>" required></td>
                <td><?= esc($g) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <button type="submit">Save Marks</button>
</form>
<?php endif; ?>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
