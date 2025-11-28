<?php
require_once __DIR__ . '/../includes/session.php';
require_login('admin');
require_once __DIR__ . '/../includes/functions.php';

$csrf = generate_csrf_token();
$departments = get_all_departments();
$faculty = get_faculty(1000, 0);

$errors = [];
$editing = false;
$course = null;

if (!empty($_GET['id'])) {
    $editing = true;
    $id = intval($_GET['id']);
    $course = get_course_by_id($id);

    if (!$course) {
        set_flash('error', 'Course not found');
        header("Location: manage_courses.php");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "Invalid CSRF token.";
    }

    $data = [
        'course_name' => trim($_POST['course_name']),
        'course_code' => trim($_POST['course_code']),
        'department_id' => intval($_POST['department_id']),
        'faculty_id' => intval($_POST['faculty_id']),
        'semester' => intval($_POST['semester'])
    ];

    if ($data['course_name'] === '') $errors[] = "Course name required";
    if ($data['course_code'] === '') $errors[] = "Course code required";
    if ($data['department_id'] <= 0) $errors[] = "Select department";
    if ($data['faculty_id'] <= 0) $errors[] = "Select faculty";
    if ($data['semester'] <= 0) $errors[] = "Select semester";

    if (empty($errors)) {
        if ($editing) {
            list($ok, $msg) = update_course($id, $data);
            if ($ok) {
                set_flash('success', 'Course updated');
                header("Location: manage_courses.php");
                exit;
            } else $errors[] = $msg;

        } else {
            list($ok, $msg) = create_course($data);
            if ($ok) {
                set_flash('success', 'Course created');
                header("Location: manage_courses.php");
                exit;
            } else $errors[] = $msg;
        }
    }
}

?>
<!DOCTYPE html>
<html>
<head>
<title><?= $editing ? 'Edit' : 'Add' ?> Course</title>
<link rel="stylesheet" href="/college_management/assets/css/style.css">
</head>
<body>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container">

<h1><?= $editing ? 'Edit' : 'Add' ?> Course</h1>

<?php if ($errors): ?>
<div class="error">
    <ul><?php foreach($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<form method="post">
    <input type="hidden" name="csrf_token" value="<?= esc($csrf) ?>">

    <label>Course Name</label>
    <input type="text" name="course_name" required
           value="<?= esc($_POST['course_name'] ?? $course['course_name'] ?? '') ?>">

    <label>Course Code</label>
    <input type="text" name="course_code" required
           value="<?= esc($_POST['course_code'] ?? $course['course_code'] ?? '') ?>">

    <label>Department</label>
    <select name="department_id" required>
        <option value="">-- select department --</option>
        <?php
        $selectedDep = $_POST['department_id'] ?? $course['department_id'] ?? '';
        foreach ($departments as $d):
        ?>
        <option value="<?= $d['department_id'] ?>"
            <?= ($selectedDep == $d['department_id']) ? 'selected' : '' ?>>
            <?= esc($d['name']) ?>
        </option>
        <?php endforeach; ?>
    </select>

    <label>Faculty</label>
    <select name="faculty_id" required>
        <option value="">-- select faculty --</option>
        <?php
        $selectedFac = $_POST['faculty_id'] ?? $course['faculty_id'] ?? '';
        foreach ($faculty as $f):
        ?>
        <option value="<?= $f['faculty_id'] ?>"
            <?= ($selectedFac == $f['faculty_id']) ? 'selected' : '' ?>>
            <?= esc($f['name']) ?>
        </option>
        <?php endforeach; ?>
    </select>

    <label>Semester</label>
    <input type="number" name="semester" min="1" max="12" required
           value="<?= esc($_POST['semester'] ?? $course['semester'] ?? '') ?>">

    <br><br>
    <button type="submit">Save</button>
    <a href="manage_courses.php">Cancel</a>
</form>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
