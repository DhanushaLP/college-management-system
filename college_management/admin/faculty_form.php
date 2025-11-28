<?php
// admin/faculty_form.php
require_once __DIR__ . '/../includes/session.php';
require_login('admin');
require_once __DIR__ . '/../includes/functions.php';

$errors = [];
$departments = get_departments();
$csrf = generate_csrf_token();

$editing = false;
$faculty = null;
if (!empty($_GET['id'])) {
    $editing = true;
    $id = intval($_GET['id']);
    $faculty = get_faculty_by_id($id);
    if (!$faculty) {
        set_flash('error', 'Faculty not found');
        header('Location: /college_management/admin/manage_faculty.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token.';
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $department_id = intval($_POST['department_id'] ?? 0);
    $designation = trim($_POST['designation'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($name === '') $errors[] = 'Name is required.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if ($department_id <= 0) $errors[] = 'Select a department.';
    if ($designation === '') $errors[] = 'Designation is required.';
    if (!$editing) {
        if ($username === '') $errors[] = 'Username is required.';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    }

    if (empty($errors)) {
        $faculty_data = [
            'name' => $name,
            'email' => $email,
            'department_id' => $department_id,
            'designation' => $designation
        ];

        if ($editing) {
            // optional username update if provided
            $update_username = ($username !== '');
            list($ok, $msg) = update_faculty($faculty['faculty_id'], $faculty_data, $update_username, $username ?: null);
            if ($ok) {
                set_flash('success', 'Faculty updated successfully.');
                header('Location: /college_management/admin/manage_faculty.php');
                exit;
            } else {
                $errors[] = $msg;
            }
        } else {
            list($ok, $resOrMsg) = create_faculty_with_user($username, $password, 'faculty', $faculty_data);
            if ($ok) {
                set_flash('success', 'Faculty added successfully.');
                header('Location: /college_management/admin/manage_faculty.php');
                exit;
            } else {
                $errors[] = $resOrMsg;
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?= $editing ? 'Edit' : 'Add' ?> Faculty</title>
  <link rel="stylesheet" href="/college_management/assets/css/style.css">
  <style>
    .form-row { margin-bottom:10px; }
    .form-row label { display:block; margin-bottom:4px; font-weight:600; }
    .form-row input, .form-row select { padding:8px; width:100%; border-radius:6px; border:1px solid #dfe6f0; }
    .btn { padding:8px 12px; border-radius:6px; text-decoration:none; background:#0b6fbf; color:#fff; }
  </style>
</head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>
<div class="container">
  <h1><?= $editing ? 'Edit' : 'Add' ?> Faculty</h1>

  <?php if (!empty($errors)): ?>
    <div class="error">
      <ul><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <form method="post" action="">
    <input type="hidden" name="csrf_token" value="<?= esc($csrf) ?>">

    <div class="form-row">
      <label>Name</label>
      <input name="name" value="<?= esc($_POST['name'] ?? $faculty['name'] ?? '') ?>" required>
    </div>

    <div class="form-row">
      <label>Email</label>
      <input name="email" value="<?= esc($_POST['email'] ?? $faculty['email'] ?? '') ?>" required>
    </div>

    <div class="form-row">
      <label>Department</label>
      <select name="department_id" required>
        <option value="">-- select --</option>
        <?php $selVal = $_POST['department_id'] ?? $faculty['department_id'] ?? ''; ?>
        <?php foreach ($departments as $d): ?>
          <option value="<?= $d['department_id'] ?>" <?= ($d['department_id'] == $selVal) ? 'selected' : '' ?>>
            <?= esc($d['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-row">
      <label>Designation</label>
      <input name="designation" value="<?= esc($_POST['designation'] ?? $faculty['designation'] ?? '') ?>" required placeholder="Assistant Professor / HOD / Lecturer">
    </div>

    <div class="form-row">
      <label>Username (for login)</label>
      <input name="username" value="<?= esc($_POST['username'] ?? ($editing ? '' : '')) ?>" <?= $editing ? 'placeholder="Leave blank to keep existing username"' : 'required' ?>>
    </div>

    <?php if (!$editing): ?>
    <div class="form-row">
      <label>Password</label>
      <input type="password" name="password" required>
    </div>
    <?php endif; ?>

    <div style="margin-top:12px;">
      <button type="submit" class="btn"><?= $editing ? 'Update' : 'Create' ?></button>
      <a class="btn" href="/college_management/admin/manage_faculty.php" style="background:#777;margin-left:8px;">Cancel</a>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
