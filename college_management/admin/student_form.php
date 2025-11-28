<?php
// admin/student_form.php
require_once __DIR__ . '/../includes/session.php';
require_login('admin');
require_once __DIR__ . '/../includes/functions.php';

$errors = [];
$departments = get_departments();
$csrf = generate_csrf_token();

// If editing existing student
$editing = false;
$student = null;
if (!empty($_GET['id'])) {
    $editing = true;
    $id = intval($_GET['id']);
    $student = get_student_by_id($id);
    if (!$student) {
        set_flash('error', 'Student not found');
        header('Location: /college_management/admin/manage_students.php');
        exit;
    }
}

// Handle POST (create or update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token.';
    }

    // Gather inputs
    $roll_no = trim($_POST['roll_no'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $department_id = intval($_POST['department_id'] ?? 0);
    $dob = $_POST['dob'] ?? null;
    $gender = $_POST['gender'] ?? 'Male';
    $year = intval($_POST['year'] ?? 1);
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Validation
    if ($roll_no === '') $errors[] = 'Roll number required.';
    if ($name === '') $errors[] = 'Name required.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
    if ($department_id <= 0) $errors[] = 'Select a department.';
    if ($year <= 0) $errors[] = 'Select valid year.';
    if (!$editing) {
        if ($username === '') $errors[] = 'Username required for the student user.';
        if (strlen($password) < 6) $errors[] = 'Password required (min 6 chars).';
    }

    if (empty($errors)) {
        // Prepare student data array
        $student_data = [
            'roll_no' => $roll_no,
            'name' => $name,
            'email' => $email,
            'department_id' => $department_id,
            'dob' => $dob,
            'gender' => $gender,
            'year' => $year
        ];

        if ($editing) {
            // Update
            list($ok, $msg) = update_student($student['student_id'], $student_data, true, $username);
            if ($ok) {
                set_flash('success', 'Student updated successfully.');
                header('Location: /college_management/admin/manage_students.php');
                exit;
            } else {
                $errors[] = $msg;
            }
        } else {
            // Create new user+student. Role -> student
            list($ok, $resOrMsg) = create_student_with_user($username, $password, 'student', $student_data);
            if ($ok) {
                set_flash('success', 'Student added successfully.');
                header('Location: /college_management/admin/manage_students.php');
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
  <title><?= $editing ? 'Edit' : 'Add' ?> Student</title>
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
  <h1><?= $editing ? 'Edit' : 'Add' ?> Student</h1>

  <?php if (!empty($errors)): ?>
    <div class="error">
      <ul>
      <?php foreach ($errors as $e): ?>
        <li><?= esc($e) ?></li>
      <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" action="">
    <input type="hidden" name="csrf_token" value="<?= esc($csrf) ?>">

    <div class="form-row">
      <label>Roll No</label>
      <input name="roll_no" value="<?= esc($_POST['roll_no'] ?? $student['roll_no'] ?? '') ?>" required>
    </div>

    <div class="form-row">
      <label>Name</label>
      <input name="name" value="<?= esc($_POST['name'] ?? $student['name'] ?? '') ?>" required>
    </div>

    <div class="form-row">
      <label>Username (for login)</label>
      <input name="username" value="<?= esc($_POST['username'] ?? ($student ? '' : '')) ?>" <?= $editing ? 'placeholder="Leave blank to keep existing username"' : 'required' ?>>
      <?php if ($editing): ?>
        <small>Leave username blank to keep current.</small>
      <?php endif; ?>
    </div>

    <?php if (!$editing): ?>
    <div class="form-row">
      <label>Password</label>
      <input type="password" name="password" required>
    </div>
    <?php endif; ?>

    <div class="form-row">
      <label>Email</label>
      <input name="email" value="<?= esc($_POST['email'] ?? $student['email'] ?? '') ?>" required>
    </div>

    <div class="form-row">
      <label>Department</label>
      <select name="department_id" required>
        <option value="">-- select --</option>
        <?php foreach ($departments as $d): ?>
          <?php $selVal = $_POST['department_id'] ?? $student['department_id'] ?? ''; ?>
          <option value="<?= $d['department_id'] ?>" <?= ($d['department_id'] == $selVal) ? 'selected' : '' ?>><?= esc($d['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-row">
      <label>Date of Birth</label>
      <input type="date" name="dob" value="<?= esc($_POST['dob'] ?? $student['dob'] ?? '') ?>">
    </div>

    <div class="form-row">
      <label>Gender</label>
      <?php $genderVal = $_POST['gender'] ?? $student['gender'] ?? 'Male'; ?>
      <select name="gender">
        <option <?= $genderVal === 'Male' ? 'selected' : '' ?>>Male</option>
        <option <?= $genderVal === 'Female' ? 'selected' : '' ?>>Female</option>
        <option <?= $genderVal === 'Other' ? 'selected' : '' ?>>Other</option>
      </select>
    </div>

    <div class="form-row">
      <label>Year</label>
      <input type="number" name="year" min="1" max="8" value="<?= esc($_POST['year'] ?? $student['year'] ?? 1) ?>">
    </div>

    <div style="margin-top:12px;">
      <button type="submit" class="btn"><?= $editing ? 'Update' : 'Create' ?></button>
      <a class="btn" href="/college_management/admin/manage_students.php" style="background:#777; margin-left:8px;">Cancel</a>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
