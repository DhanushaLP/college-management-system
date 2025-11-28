<?php
require_once __DIR__ . '/../includes/session.php';
require_login('student');
require_once __DIR__ . '/../includes/functions.php';

$csrf = generate_csrf_token();
$student = get_student_by_user($_SESSION['user_id']);
$studentName = $student['name'] ?? 'Student';
$errors = [];
$success = get_flash('success');

// Handle ticket submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "Invalid CSRF token.";
    } else {
        $subject = trim($_POST['subject'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($subject === '') $errors[] = 'Subject is required.';
        if ($description === '') $errors[] = 'Description is required.';

        if (empty($errors)) {
            list($ok, $msg) = create_ticket($student['student_id'], $subject, $description);
            if ($ok) {
                set_flash('success', 'Ticket submitted successfully! Our team will review it soon.');
                header("Location: /college_management/student/raise_ticket.php");
                exit;
            } else {
                $errors[] = $msg;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Raise a Ticket</title>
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
        .sidebar a:hover {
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
        .ticket-form {
            margin-top: 30px;
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 6px 20px rgba(15,23,42,0.08);
            max-width: 700px;
        }
        .form-row {
            display: flex;
            flex-direction: column;
            margin-bottom: 20px;
        }
        .form-row label {
            font-size: 13px;
            letter-spacing: 0.05em;
            color: #475569;
            text-transform: uppercase;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .form-row select,
        .form-row textarea {
            padding: 12px;
            border-radius: 10px;
            border: 1px solid #cbd5f5;
            font-size: 15px;
            background: #f8fafc;
            font-family: 'Inter', sans-serif;
        }
        .form-row textarea {
            min-height: 150px;
            resize: vertical;
        }
        .btn-primary {
            border: none;
            border-radius: 10px;
            padding: 14px 28px;
            font-weight: 600;
            cursor: pointer;
            color: white;
            background: #1d4ed8;
            font-size: 16px;
            transition: all 0.2s ease;
        }
        .btn-primary:hover {
            background: #1e40af;
            transform: translateY(-1px);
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
        <a href="profile.php">Profile</a>
        <a class="logout" href="../logout.php">Logout</a>
    </div>

    <div class="content">
        <h1>🎫 Raise a Ticket</h1>
        <p class="lead">Having an issue? Submit a ticket and our team will assist you.</p>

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

        <div class="ticket-form">
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= esc($csrf) ?>">

                <div class="form-row">
                    <label>Subject / Issue Type</label>
                    <select name="subject" required>
                        <option value="">-- Select Issue Type --</option>
                        <option value="Fees Issue">Fees Issue</option>
                        <option value="Academic Issue">Academic Issue</option>
                        <option value="Technical Issue">Technical Issue</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-row">
                    <label>Description</label>
                    <textarea name="description" required placeholder="Please describe your issue in detail..."></textarea>
                </div>

                <button class="btn-primary" type="submit">Submit Ticket</button>
            </form>
        </div>
    </div>
</div>

</body>
</html>
