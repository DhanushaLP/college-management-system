<?php
require_once __DIR__ . '/../includes/session.php';
require_login('admin');
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('error', 'Invalid request.');
    header("Location: manage_departments.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'])) {
    set_flash('error', 'Invalid CSRF token.');
    header("Location: manage_departments.php");
    exit;
}

$id = intval($_POST['id']);

list($ok, $msg) = delete_department_safe($id);

if ($ok) set_flash('success', 'Deleted successfully');
else set_flash('error', $msg);

header("Location: manage_departments.php");
exit;
