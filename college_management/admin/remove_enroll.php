<?php
require_once __DIR__ . '/../includes/session.php';
require_login('admin');
require_once __DIR__ . '/../includes/functions.php';

$student_id = $_GET['student_id'];
$course_id  = $_GET['course_id'];

list($ok,$msg) = remove_enrollment($student_id, $course_id);

if (!$ok) {
    set_flash('error', $msg);
} else {
    set_flash('success', "Student removed from course");
}

header("Location: enrollments.php?course_id=$course_id");
exit;
