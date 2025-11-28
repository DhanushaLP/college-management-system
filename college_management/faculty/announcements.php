<?php
require_once __DIR__ . '/../includes/session.php';
require_login('faculty');
require_once __DIR__ . '/../includes/functions.php';

$data = get_all_announcements_for_users();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Announcements</title>
    <link rel="stylesheet" href="/college_management/assets/css/style.css">
    <style>
        .card {
            border:1px solid #ddd;
            padding:15px;
            margin-bottom:15px;
            border-radius:8px;
            background:#fafafa;
        }
        .title { font-size:18px; font-weight:bold; }
        .meta { color:#666; font-size:14px; margin-bottom:10px; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container">
    <h1>Announcements</h1>

    <?php if (empty($data)): ?>
        <p>No announcements yet.</p>
    <?php else: ?>
        <?php foreach ($data as $a): ?>
            <div class="card">
                <div class="title"><?= esc($a['title']) ?></div>
                <div class="meta">
                    Posted by <?= esc($a['username']) ?> on <?= esc($a['created_at']) ?>
                </div>
                <div><?= nl2br(esc($a['content'])) ?></div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
