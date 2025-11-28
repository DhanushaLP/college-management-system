<?php
require_once __DIR__ . '/../includes/session.php';
require_login('admin');
require_once __DIR__ . '/../includes/functions.php';

$csrf = generate_csrf_token();
$success = get_flash('success');
$error = get_flash('error');
$errors = [];

// Handle Create / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "Invalid CSRF token.";
    } else {
        $name = trim($_POST['name'] ?? '');
        if ($name === '') $errors[] = "Department name is required.";

        if (empty($errors)) {
            if (!empty($_POST['department_id'])) {
                // update
                $id = (int)$_POST['department_id'];
                list($ok, $msg) = update_department($id, $name);
                if ($ok) { set_flash('success', "Department updated."); header("Location: departments.php"); exit; }
                else $errors[] = $msg;
            } else {
                // create
                list($ok, $msg) = create_department($name);
                if ($ok) { set_flash('success', "Department created."); header("Location: departments.php"); exit; }
                else $errors[] = $msg;
            }
        }
    }
}

// If editing
$edit = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $edit = get_department_by_id($editId);
    if (!$edit) $error = "Department not found.";
}

$rows = get_departments();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Manage Departments</title>
  <link rel="stylesheet" href="/college_management/assets/css/style.css">
  <style>
    .table{width:100%;border-collapse:collapse}
    .table th,.table td{border:1px solid #e5e9f2;padding:8px}
    .grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
    @media(max-width:900px){.grid{grid-template-columns:1fr}}
    .card{background:#fff;border:1px solid #e5e9f2;border-radius:10px;padding:14px}
  </style>
</head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>
<div class="container">
  <h1>Departments</h1>

  <?php if ($success): ?><div class="success"><?= esc($success) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="error"><?= esc($error) ?></div><?php endif; ?>
  <?php if ($errors): ?><div class="error"><ul><?php foreach($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

  <div class="grid">
    <div class="card">
      <h3><?= $edit ? 'Edit Department' : 'Add Department' ?></h3>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= esc($csrf) ?>">
        <?php if ($edit): ?>
          <input type="hidden" name="department_id" value="<?= esc($edit['department_id']) ?>">
        <?php endif; ?>
        <label>
          Name
          <input type="text" name="name" value="<?= esc($edit['name'] ?? '') ?>" required>
        </label>
        <div style="margin-top:10px">
          <button type="submit"><?= $edit ? 'Update' : 'Create' ?></button>
          <?php if ($edit): ?><a href="departments.php" style="margin-left:8px;">Cancel</a><?php endif; ?>
        </div>
      </form>
    </div>

    <div class="card">
      <h3>All Departments</h3>
      <table class="table">
        <thead><tr><th>#</th><th>Name</th><th>Actions</th></tr></thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="3">No departments yet.</td></tr>
          <?php else: foreach($rows as $i => $d): ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td><?= esc($d['name']) ?></td>
              <td>
                <a href="departments.php?edit=<?= $d['department_id'] ?>">Edit</a>
                &nbsp;|&nbsp;
                <a href="department_delete.php?id=<?= $d['department_id'] ?>" 
                   onclick="return confirm('Delete this department?')">Delete</a>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
