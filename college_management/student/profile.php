<?php
require_once __DIR__ . '/../includes/session.php';
require_login('student');
require_once __DIR__ . '/../includes/functions.php';

$csrf = generate_csrf_token();
$student = get_student_by_user($_SESSION['user_id']);
// Hardcoded details removed to use database values
// $student is already fetched via get_student_by_user()
$studentName = $student['name'] ?? 'Student';
$errors = [];
$success = get_flash('success');

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "Invalid CSRF token.";
    } else {
        $email = trim($_POST['email'] ?? '');
        $dob = $_POST['dob'] ?? null;
        $gender = $_POST['gender'] ?? 'Male';

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';

        if (empty($errors)) {
            list($ok, $msg) = update_student_profile($student['student_id'], $email, $dob, $gender);
            if ($ok) {
                set_flash('success', 'Profile updated.');
                header("Location: /college_management/student/profile.php");
                exit;
            } else $errors[] = $msg;
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "Invalid CSRF token.";
    } else {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (strlen($new) < 6) $errors[] = "New password must be at least 6 characters.";
        if ($new !== $confirm) $errors[] = "New password and confirm password do not match.";

        if (empty($errors)) {
            list($ok, $msg) = change_user_password($_SESSION['user_id'], $current, $new);
            if ($ok) {
                set_flash('success', 'Password changed successfully.');
                header("Location: /college_management/student/profile.php");
                exit;
            } else $errors[] = $msg;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>My Profile</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            background: #edf2fb;
            color: #1f2937;
        }
        .topbar {
            height: 70px;
            background: #ffffff;
            color: #1e40af;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 40px;
            font-size: 18px;
            box-shadow: 0 1px 4px rgba(15,23,42,0.08);
        }
        .topbar .brand {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .topbar .logo {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: #1d4ed8;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 18px;
        }
        .topbar .college-title {
            display: flex;
            flex-direction: column;
            font-weight: 600;
            line-height: 1.2;
        }
        .topbar .college-title span {
            font-size: 12px;
            color: #6b7280;
        }
        .topbar .user {
            font-size: 15px;
            color: #475569;
        }
        .wrapper {
            display: flex;
            min-height: calc(100vh - 70px);
        }
        .sidebar {
            width: 250px;
            background: #ffffff;
            border-right: 1px solid #e2e8f0;
            padding-top: 20px;
            display: flex;
            flex-direction: column;
        }
        .sidebar h2 {
            margin: 0 25px 25px;
            font-size: 18px;
            font-weight: 600;
            color: #1d4ed8;
        }
        .sidebar a {
            padding: 14px 22px;
            color: #475569;
            text-decoration: none;
            font-size: 15px;
            font-weight: 500;
            border-left: 4px solid transparent;
            border-radius: 8px;
            margin: 4px 15px;
            transition: all 0.2s ease;
        }
        .sidebar a:hover,
        .sidebar a.active {
            background: #e0edff;
            color: #1d4ed8;
            border-left: 4px solid #1d4ed8;
        }
        .sidebar .logout {
            color: #f87171 !important;
            font-weight: 600 !important;
        }
        .content {
            flex: 1;
            padding: 40px 60px;
            background: linear-gradient(180deg, rgba(255,255,255,0.95), rgba(237,242,251,0.9));
        }
        .content h1 {
            margin: 0;
            font-size: 30px;
            font-weight: 600;
        }
        .content p.lead {
            margin-top: 10px;
            color: #475569;
        }
        .alerts {
            margin-top: 20px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .alert {
            border-radius: 12px;
            padding: 12px 16px;
            font-weight: 500;
        }
        .alert.success {
            background: #ecfdf5;
            color: #047857;
        }
        .alert.error {
            background: #fef2f2;
            color: #b91c1c;
        }
        .profile-grid {
            margin-top: 30px;
            display: grid;
            gap: 25px;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        }
        .card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 6px 20px rgba(15,23,42,0.08);
        }
        .card-header {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 16px;
            color: #0f172a;
        }
        .profile-image-container {
            text-align: center;
            margin-bottom: 20px;
        }
        .profile-image {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #1d4ed8;
            box-shadow: 0 4px 12px rgba(29, 78, 216, 0.2);
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            border-bottom: 1px dashed #e2e8f0;
            padding-bottom: 8px;
        }
        .info-row span {
            color: #94a3b8;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .info-row strong {
            color: #0f172a;
        }
        form .form-row {
            display: flex;
            flex-direction: column;
            margin-bottom: 16px;
        }
        form label {
            font-size: 13px;
            letter-spacing: 0.05em;
            color: #475569;
            text-transform: uppercase;
            margin-bottom: 6px;
        }
        form input,
        form select {
            padding: 12px;
            border-radius: 10px;
            border: 1px solid #cbd5f5;
            font-size: 15px;
            background: #f8fafc;
        }
        .btn-primary,
        .btn-secondary {
            border: none;
            border-radius: 10px;
            padding: 12px 22px;
            font-weight: 600;
            cursor: pointer;
            color: white;
        }
        .btn-primary {
            background: #1d4ed8;
        }
        .btn-secondary {
            background: #0f172a;
        }
        .password-card {
            grid-column: 1 / -1;
        }
        ul.error-list {
            margin: 0;
            padding-left: 18px;
        }
    </style>
</head>
<body>

<div class="topbar">
    <div class="brand">
        <div class="logo">CM</div>
        <div class="college-title">
            College Management Portal
            <span>Student Portal</span>
        </div>
    </div>
    <div class="user">Logged in as: <?php echo esc($studentName); ?></div>
</div>

<div class="wrapper">
    <div class="sidebar">
        <h2>Student Panel</h2>
        <a href="dashboard.php">Dashboard</a>
        <a href="attendance.php">Attendance</a>
        <a href="marks.php">Marks</a>
        <a href="learning_portal.php">Learning Portal</a>
        <a href="announcements.php">Announcements</a>
        <a class="active" href="profile.php">Profile</a>
        <a class="logout" href="../logout.php">Logout</a>
    </div>

    <div class="content">
        <h1>Profile Center</h1>
        <p class="lead">Manage your personal information and account security in one place.</p>

        <?php if ($success || $errors): ?>
            <div class="alerts">
                <?php if ($success): ?>
                    <div class="alert success"><?= esc($success) ?></div>
                <?php endif; ?>
                <?php if ($errors): ?>
                    <div class="alert error">
                        <ul class="error-list">
                            <?php foreach ($errors as $e): ?>
                                <li><?= esc($e) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="profile-grid">
            <div class="card info-card">
                <div class="card-header">Profile Snapshot</div>
                <div class="profile-image-container">
                    <img src="../image.png" alt="Profile Picture" class="profile-image">
                </div>
                <div class="info-row">
                    <span>Name</span>
                    <strong><?= esc($student['name']) ?></strong>
                </div>
                <div class="info-row">
                    <span>Roll No</span>
                    <strong><?= esc($student['roll_no']) ?></strong>
                </div>
                <div class="info-row">
                    <span>Username</span>
                    <strong><?= esc($student['username']) ?></strong>
                </div>
                <div class="info-row">
                    <span>Department</span>
                    <strong><?= esc($student['department_name']) ?></strong>
                </div>
                <div class="info-row">
                    <span>Year</span>
                    <strong><?= esc($student['year']) ?></strong>
                </div>
            </div>

            <div class="card form-card">
                <div class="card-header">Edit Contact & Basic Info</div>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= esc($csrf) ?>">
                    <input type="hidden" name="action" value="update_profile">

                    <div class="form-row">
                        <label>Email</label>
                        <input name="email" value="<?= esc($student['email']) ?>" required>
                    </div>

                    <div class="form-row">
                        <label>Date of Birth</label>
                        <input type="date" name="dob" value="<?= esc($student['dob']) ?>">
                    </div>

                    <div class="form-row">
                        <label>Gender</label>
                        <?php $g = $student['gender'] ?? 'Male'; ?>
                        <select name="gender">
                            <option value="Male" <?= $g === 'Male' ? 'selected' : '' ?>>Male</option>
                            <option value="Female" <?= $g === 'Female' ? 'selected' : '' ?>>Female</option>
                            <option value="Other" <?= $g === 'Other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>

                    <button class="btn-primary" type="submit">Save Profile</button>
                </form>
            </div>

            <div class="card password-card">
                <div class="card-header">Change Password</div>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= esc($csrf) ?>">
                    <input type="hidden" name="action" value="change_password">

                    <div class="form-row">
                        <label>Current Password</label>
                        <input type="password" name="current_password" required>
                    </div>
                    <div class="form-row">
                        <label>New Password</label>
                        <input type="password" name="new_password" required minlength="6">
                    </div>
                    <div class="form-row">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" required minlength="6">
                    </div>

                    <button class="btn-secondary" type="submit">Update Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

</body>
</html>
