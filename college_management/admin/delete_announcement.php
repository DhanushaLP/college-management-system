<?php
require_once __DIR__ . '/../includes/session.php';
require_login('admin');
require_once __DIR__ . '/../includes/functions.php';

if (empty($_GET['id']) || empty($_GET['csrf']) || !verify_csrf_token($_GET['csrf'])) {
    set_flash('error', 'Invalid request');
    header("Location: announcements.php");
    exit;
}

$id = intval($_GET['id']);

if (delete_announcement($id)) {
    set_flash('success', 'Announcement deleted successfully');
} else {
    set_flash('error', 'Failed to delete announcement');
}

header("Location: announcements.php");
exit;
