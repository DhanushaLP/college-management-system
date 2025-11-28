<?php
require_once __DIR__ . '/../includes/session.php';
require_login('admin');
require_once __DIR__ . '/../includes/functions.php';

$csrf = generate_csrf_token();

$errors = [];
$editing = false;
$announcement = null;

// Check if editing
if (!empty($_GET['id'])) {
    $editing = true;
    $id = intval($_GET['id']);
    $announcement = get_announcement_by_id($id);

    if (!$announcement) {
        set_flash('error', 'Announcement not found');
        header("Location: announcements.php");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "Invalid CSRF token.";
    }

    // Collect POST data
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $user_id = $_SESSION['user']['user_id'];  // admin who is creating

    // Validation
    if ($title === '') $errors[] = "Title is required.";
    if ($content === '') $errors[] = "Message content is required.";

    // Save to database
    if (empty($errors)) {
        if ($editing) {
            list($ok, $msg) = update_announcement($id, $title, $content);

            if ($ok) {
                set_flash('success', 'Announcement updated');
                header("Location: announcements.php");
                exit;
            } else {
                $errors[] = $msg;
            }

        } else {
            list($ok, $msg) = create_announcement($title, $content, $user_id);

            if ($ok) {
                set_flash('success', 'Announcement created');
                header("Location: announcements.php");
                exit;
            } else {
                $errors[] = $msg;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title><?= $editing ? 'Edit' : 'Add' ?> Announcement</title>
<link rel="stylesheet" href="/college_management/assets/css/style.css">
</head>
<body>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container">
    <h1><?= $editing ? 'Edit' : 'Add' ?> Announcement</h1>

    <?php if ($errors): ?>
    <div class="error">
        <ul>
            <?php foreach ($errors as $e): ?>
                <li><?= esc($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= esc($csrf) ?>">

        <label>Title</label>
        <input type="text" name="title" required
            value="<?= esc($_POST['title'] ?? $announcement['title'] ?? '') ?>">

        <label>Message</label>
        <textarea name="content" rows="5" required><?= esc($_POST['content'] ?? $announcement['content'] ?? '') ?></textarea>

        <br><br>
        <button type="submit"><?= $editing ? 'Update' : 'Create' ?></button>
        <a href="announcements.php">Cancel</a>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
