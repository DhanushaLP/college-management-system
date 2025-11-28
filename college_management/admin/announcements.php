<?php
require_once __DIR__ . '/../includes/session.php';
require_login('admin');
require_once __DIR__ . '/../includes/functions.php';

$announcements = get_all_announcements();
$csrf = generate_csrf_token();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Announcements</title>
    <link rel="stylesheet" href="/college_management/assets/css/style.css">
</head>
<body>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container">
    <h1>Announcements</h1>

    <?php if ($msg = get_flash('success')): ?>
        <div class="success"><?= esc($msg) ?></div>
    <?php endif; ?>

    <?php if ($msg = get_flash('error')): ?>
        <div class="error"><?= esc($msg) ?></div>
    <?php endif; ?>

    <a href="announcement_form.php" class="btn">+ Add Announcement</a>
    <br><br>

    <table class="table">
        <tr>
            <th>#</th>
            <th>Title</th>
            <th>Message</th>
            <th>Created By</th>
            <th>Date</th>
            <th>Action</th>
        </tr>

        <?php foreach ($announcements as $i => $a): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= esc($a['title']) ?></td>
            <td><?= esc(substr($a['message'], 0, 50)) ?>...</td>
            <td><?= esc($a['username']) ?></td>
            <td><?= esc($a['created_at']) ?></td>
            <td>
                <a href="announcement_form.php?id=<?= $a['announcement_id'] ?>">Edit</a>
                |
                <a href="delete_announcement.php?id=<?= $a['announcement_id'] ?>&csrf=<?= $csrf ?>"
                   onclick="return confirm('Delete this announcement?')">
                    Delete
                </a>
            </td>
        </tr>
        <?php endforeach; ?>

        <?php if (count($announcements) === 0): ?>
        <tr><td colspan="6">No announcements found.</td></tr>
        <?php endif; ?>

    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
