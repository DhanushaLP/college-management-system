<?php
// admin/delete_faculty.php
require_once __DIR__ . '/../includes/session.php';
require_login('admin');
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('error', 'Invalid request.');
    header('Location: /college_management/admin/manage_faculty.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Invalid CSRF token.');
    header('Location: /college_management/admin/manage_faculty.php');
    exit;
}

$faculty_id = intval($_POST['faculty_id'] ?? 0);
if ($faculty_id <= 0) {
    set_flash('error', 'Invalid faculty id.');
    header('Location: /college_management/admin/manage_faculty.php');
    exit;
}

list($ok, $msg) = delete_faculty($faculty_id);
if ($ok) set_flash('success', 'Faculty deleted successfully.');
else set_flash('error', 'Delete failed: ' . $msg);

header('Location: /college_management/admin/manage_faculty.php');
exit;
