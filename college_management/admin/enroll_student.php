<?php
require_once __DIR__ . '/../includes/session.php';
require_login('admin');
require_once __DIR__ . '/../includes/functions.php';

$student_id = $_POST['student_id'] ?? null;
$course_id  = $_POST['course_id'] ?? null;

if (!$student_id || !$course_id) {
    set_flash('error', "Missing student or course ID.");
    header("Location: enrollments.php?course_id=$course_id");
    exit;
}

list($ok, $msg) = enroll_student_to_course($student_id, $course_id);

if (!$ok) {
    set_flash('error', $msg);
} else {
    set_flash('success', "Student enrolled successfully.");
}

header("Location: enrollments.php?course_id=$course_id");
exit;
