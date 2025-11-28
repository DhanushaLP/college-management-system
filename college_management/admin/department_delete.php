<?php
require_once __DIR__ . '/../includes/session.php';
require_login('admin');
require_once __DIR__ . '/../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'Invalid department.');
    header('Location: departments.php'); exit;
}

list($ok, $msg) = delete_department_safe($id);
if ($ok) set_flash('success', 'Department deleted.');
else set_flash('error', $msg);

header('Location: departments.php'); exit;
