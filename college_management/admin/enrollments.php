<?php
require_once __DIR__ . '/../includes/session.php';
require_login('admin');
require_once __DIR__ . '/../includes/functions.php';

$course_id = $_GET['course_id'] ?? null;

// Load all courses
$courses = mysqli_query($conn, "SELECT course_id, course_name, course_code FROM courses ORDER BY course_name");

// Load enrolled students for selected course
$enrolled = [];
if ($course_id) {
    $enrolled = get_enrolled_students($course_id);
}

// Load all students for dropdown
$students = mysqli_query($conn, "SELECT student_id, roll_no, name FROM students ORDER BY roll_no");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Enrollments</title>
    <link rel="stylesheet" href="/college_management/assets/css/style.css">
</head>
<body>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container">
    <h1>Manage Enrollments</h1>

    <form method="get">
        <label>Select Course:</label>
        <select name="course_id">
            <?php while ($c = mysqli_fetch_assoc($courses)) { ?>
                <option value="<?= $c['course_id'] ?>" <?= ($course_id == $c['course_id']) ? 'selected' : '' ?>>
                    <?= esc($c['course_name']) ?> (<?= esc($c['course_code']) ?>)
                </option>
            <?php } ?>
        </select>
        <button type="submit">Load</button>
    </form>

    <hr>

    <?php if ($course_id): ?>

        <h2>Enrolled Students</h2>

        <table border="1" cellpadding="8" cellspacing="0">
            <tr>
                <th>#</th>
                <th>Roll No</th>
                <th>Name</th>
                <th>Action</th>
            </tr>

            <?php $i = 1; foreach ($enrolled as $stu): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= esc($stu['roll_no']) ?></td>
                    <td><?= esc($stu['name']) ?></td>
                    <td>
                        <a href="remove_enrollment.php?student_id=<?= $stu['student_id'] ?>&course_id=<?= $course_id ?>"
                           onclick="return confirm('Remove this student from course?')">Remove</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>

        <br>

        <h2>Add Student to Course</h2>

        <form method="post" action="enroll_student.php">
    <input type="hidden" name="course_id" value="<?= $course_id ?>">

    <select name="student_id" required>
        <?php while ($s = mysqli_fetch_assoc($students)) { ?>
            <option value="<?= $s['student_id'] ?>">
                <?= esc($s['roll_no']) ?> — <?= esc($s['name']) ?>
            </option>
        <?php } ?>
    </select>

    <button type="submit">Enroll</button>
</form>


    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
