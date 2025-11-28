<?php
require_once __DIR__ . '/../includes/session.php';
require_login('admin');
require_once __DIR__ . '/../includes/functions.php';

$csrf = generate_csrf_token();
$errors = [];
$editing = false;
$department = null;

if (!empty($_GET['id'])) {
    $editing = true;
    $id = intval($_GET['id']);
    $department = get_department_by_id($id);
    if (!$department) {
        set_flash('error', 'Department not found');
        header("Location: manage_departments.php");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "Invalid CSRF token.";
    }

    $name = trim($_POST['name']);
    $desc = trim($_POST['description']);

    if ($name === "") $errors[] = "Name required";

    if (empty($errors)) {
        if ($editing) {
            list($ok, $msg) = update_department($id, $name, $desc);
            if ($ok) {
                set_flash('success', 'Department updated');
                header("Location: manage_departments.php");
                exit;
            } else $errors[] = $msg;
        } else {
            list($ok, $msg) = create_department($name, $desc);
            if ($ok) {
                set_flash('success', 'Department created');
                header("Location: manage_departments.php");
                exit;
            } else $errors[] = $msg;
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title><?= $editing ? 'Edit' : 'Add' ?> Department</title>
<link rel="stylesheet" href="/college_management/assets/css/style.css">
</head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container">
<h1><?= $editing ? 'Edit' : 'Add' ?> Department</h1>

<?php if ($errors): ?>
<div class="error">
    <ul>
    <?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form method="post">
    <input type="hidden" name="csrf_token" value="<?= esc($csrf) ?>">

    <label>Name</label>
    <input type="text" name="name" required 
           value="<?= esc($_POST['name'] ?? $department['name'] ?? '') ?>">

    <label>Description</label>
    <textarea name="description"><?= esc($_POST['description'] ?? $department['description'] ?? '') ?></textarea>

    <br><br>
    <button type="submit">Save</button>
    <a href="manage_departments.php">Cancel</a>
</form>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
