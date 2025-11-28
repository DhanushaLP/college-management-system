<?php
require_once __DIR__ . '/../includes/session.php';
require_login('student');
require_once __DIR__ . '/../includes/functions.php';

$student = get_student_by_user($_SESSION['user_id']);
$studentName = $student['name'] ?? 'Student';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Dashboard</title>

<!-- GOOGLE FONTS -->
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
/* ------------ GLOBAL STYLE ---------- */
body {
    margin: 0;
    font-family: 'Inter', sans-serif;
    background: #edf2fb;
    color: #1f2937;
}

/* ------------ TOP NAVBAR ---------- */
.topbar {
    height: 70px;
    background: #ffffff;
    color: #1e40af;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 40px;
    font-size: 18px;
    letter-spacing: 0.3px;
    box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
}

.topbar .brand {
    display: flex;
    align-items: center;
    gap: 15px;
}

.topbar .brand .logo {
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

.topbar .brand .college-title {
    display: flex;
    flex-direction: column;
    font-weight: 600;
    font-size: 18px;
    line-height: 1.2;
}

.topbar .brand .college-title span {
    font-size: 12px;
    font-weight: 500;
    color: #6b7280;
}

.topbar .user {
    font-size: 15px;
    color: #475569;
}

/* ------------ PAGE WRAPPER ---------- */
.wrapper {
    display: flex;
    min-height: calc(100vh - 70px);
}

/* ------------ SIDEBAR ---------- */
.sidebar {
    width: 250px;
    background: #ffffff;
    color: #1f2a37;
    padding-top: 20px;
    display: flex;
    flex-direction: column;
    border-right: 1px solid #e2e8f0;
}

.sidebar h2 {
    text-align: left;
    margin: 0 25px 25px;
    font-size: 18px;
    font-weight: 600;
    color: #1d4ed8;
}

.sidebar a {
    padding: 14px 22px;
    color: #475569;
    text-decoration: none;
    display: block;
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

/* ------------ CONTENT ---------- */
.content {
    flex: 1;
    padding: 40px 60px;
    overflow-y: auto;
    background: linear-gradient(180deg, rgba(255,255,255,0.95), rgba(237,242,251,0.9));
}

.content h1 {
    margin: 0 0 20px;
    font-size: 28px;
    font-weight: 600;
}

/* ------------ PROFILE SECTION ---------- */
.profile-section {
    display: flex;
    gap: 25px;
    align-items: stretch;
}

.profile-card {
    flex: 2;
    background: white;
    border-radius: 12px;
    box-shadow: 0 6px 20px rgba(15, 23, 42, 0.08);
    overflow: hidden;
}

.profile-card .card-header {
    background: #1d62d8;
    color: white;
    padding: 18px 24px;
    font-size: 18px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
}

.profile-card .card-body {
    padding: 24px;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.profile-field {
    display: flex;
    flex-direction: column;
    font-size: 14px;
    color: #64748b;
}

.profile-field span {
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 6px;
}

.profile-field strong {
    font-size: 16px;
    color: #0f172a;
}

.status-card {
    flex: 1;
    background: white;
    border-radius: 12px;
    box-shadow: 0 6px 20px rgba(15, 23, 42, 0.08);
    padding: 24px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: space-between;
}

.status-card img {
    width: 140px;
    height: 140px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #cfe2ff;
    margin-bottom: 10px;
}

.status-pill {
    background: #e0f2fe;
    color: #0284c7;
    padding: 6px 16px;
    border-radius: 999px;
    font-weight: 600;
    font-size: 13px;
}

.action-buttons {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-top: 20px;
}

.action-buttons button,
.action-buttons a {
    padding: 12px;
    border: none;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    color: white;
    box-shadow: inset 0 -2px 0 rgba(0,0,0,0.1);
    text-align: center;
    text-decoration: none;
    display: block;
}

.action-buttons .primary {
    background: #1d4ed8;
}

.action-buttons .secondary {
    background: #2563eb;
}

.action-buttons .alert {
    background: #f97316;
}

.action-buttons .outline {
    background: #0f172a;
}

/* ------------ CARDS ---------- */
.card-container {
    display: flex;
    gap: 25px;
    margin-top: 35px;
}

.card {
    flex: 1;
    padding: 22px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 5px 18px rgba(15,23,42,0.08);
    border-top: 4px solid #1d4ed8;
}

.card h3 {
    margin-top: 0;
    font-size: 18px;
    font-weight: 600;
}

/* ------------ ANNOUNCEMENTS ---------- */
.announcements {
    margin-top: 30px;
    padding: 22px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 5px 18px rgba(15,23,42,0.08);
    border-top: 4px solid #1d4ed8;
}

.announcements h2 {
    font-size: 20px;
    font-weight: 600;
}

</style>
</head>

<body>

<!-- TOP NAVBAR -->
<div class="topbar">
    <div class="brand">
        <div class="logo">CM</div>
        <div class="college-title">
            College Management Portal
            <span>Student Portal</span>
        </div>
    </div>
    <div class="user">Logged in as: <?php echo $studentName; ?></div>
</div>

<div class="wrapper">

    <!-- SIDEBAR -->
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

    <!-- MAIN CONTENT -->
    <div class="content">

        <h1>Welcome back, <?php echo $studentName; ?> 👋</h1>

        <div class="profile-section">
            <div class="profile-card">
                <div class="card-header">🎓 Student Profile</div>
                <div class="card-body">
                    <div class="profile-field">
                        <span>Student Name</span>
                        <strong><?php echo $studentName; ?></strong>
                    </div>
                    <div class="profile-field">
                        <span>Student ID</span>
                        <strong>5001</strong>
                    </div>
                    <div class="profile-field">
                        <span>Register No</span>
                        <strong>MCA001</strong>
                    </div>
                    <div class="profile-field">
                        <span>Email</span>
                        <strong>student@example.com</strong>
                    </div>
                    <div class="profile-field">
                        <span>Institution</span>
                        <strong>NextGen</strong>
                    </div>
                    <div class="profile-field">
                        <span>Program</span>
                        <strong>M.C.A - Computer Applications (PG)</strong>
                    </div>
                </div>
            </div>

            <div class="status-card">
                <img src="../image.png" alt="Student Photo">
                <div class="status-pill">Current Status: Active</div>
                <div class="action-buttons">
                    <a class="primary" href="learning_portal.php">Student Learning Portal</a>
                    <a class="secondary" href="raise_ticket.php">Raise a Ticket</a>
                </div>
            </div>
        </div>

    </div>
</div>

</body>
</html>
