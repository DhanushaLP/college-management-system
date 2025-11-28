<?php
// admin/delete_student.php
require_once __DIR__ . '/../includes/session.php';
require_login('admin');
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('error', 'Invalid request method.');
    header('Location: /college_management/admin/manage_students.php');
    exit;
}

$csrf = $_POST['csrf_token'] ?? '';
if (!verify_csrf_token($csrf)) {
    set_flash('error', 'Invalid CSRF token.');
    header('Location: /college_management/admin/manage_students.php');
    exit;
}

$student_id = intval($_POST['student_id'] ?? 0);
if ($student_id <= 0) {
    set_flash('error', 'Invalid student id.');
    header('Location: /college_management/admin/manage_students.php');
    exit;
}

list($ok, $msg) = delete_student($student_id);
if ($ok) set_flash('success', 'Student deleted successfully.');
else set_flash('error', 'Delete failed: ' . $msg);

header('Location: /college_management/admin/manage_students.php');
exit;
