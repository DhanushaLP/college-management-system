<?php
session_start();
require_once "../includes/config.php";

// Redirect if not admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: /college_management/login.php");
    exit;
}

// Fetch counts for display
$students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM students"));
$faculty = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM faculty"));
$courses = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM courses"));
$departments = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM departments"));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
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

        /* ------------ CONTENT ---------- */
        .content {
            flex: 1;
            padding: 40px 60px;
            overflow-y: auto;
            background: linear-gradient(180deg, rgba(255,255,255,0.95), rgba(237,242,251,0.9));
        }

        .content h1 {
            margin: 0 0 10px;
            font-size: 32px;
            font-weight: 600;
        }

        .content p.lead {
            margin: 0 0 30px;
            font-size: 16px;
            color: #64748b;
        }

        /* ------------ STATS CARDS ---------- */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.08);
            border-top: 4px solid #1d4ed8;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.12);
        }

        .stat-card .icon {
            font-size: 36px;
            margin-bottom: 12px;
        }

        .stat-card .label {
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .stat-card .value {
            font-size: 32px;
            font-weight: 700;
            color: #0f172a;
        }

        /* ------------ QUICK ACTIONS ---------- */
        .quick-actions {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.08);
        }

        .quick-actions h2 {
            margin: 0 0 20px;
            font-size: 20px;
            font-weight: 600;
            color: #0f172a;
        }

        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .action-btn {
            padding: 16px 20px;
            background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            text-align: center;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(29, 78, 216, 0.2);
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(29, 78, 216, 0.3);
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
            <span>Admin Portal</span>
        </div>
    </div>
    <div class="user">Logged in as: Admin</div>
</div>

<div class="wrapper">

    <!-- SIDEBAR -->
    <div class="sidebar">
        <h2>Admin Panel</h2>
        <a class="active" href="dashboard.php">Dashboard</a>
        <a href="manage_students.php">Manage Students</a>
        <a href="manage_faculty.php">Manage Faculty</a>
        <a href="manage_courses.php">Manage Courses</a>
        <a href="manage_departments.php">Manage Departments</a>
        <a href="tickets.php">Tickets</a>
        <a class="logout" href="/college_management/logout.php">Logout</a>
    </div>

    <!-- MAIN CONTENT -->
    <div class="content">
        <h1>Welcome, Admin 👋</h1>
        <p class="lead">Here's your college data overview</p>

        <!-- STATS GRID -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="icon">👩‍🎓</div>
                <div class="label">Total Students</div>
                <div class="value"><?php echo $students['total']; ?></div>
            </div>

            <div class="stat-card">
                <div class="icon">👨‍🏫</div>
                <div class="label">Total Faculty</div>
                <div class="value"><?php echo $faculty['total']; ?></div>
            </div>

            <div class="stat-card">
                <div class="icon">📚</div>
                <div class="label">Total Courses</div>
                <div class="value"><?php echo $courses['total']; ?></div>
            </div>

            <div class="stat-card">
                <div class="icon">🏫</div>
                <div class="label">Departments</div>
                <div class="value"><?php echo $departments['total']; ?></div>
            </div>
        </div>

        <!-- QUICK ACTIONS -->
        <div class="quick-actions">
            <h2>⚡ Quick Actions</h2>
            <div class="action-grid">
                <a href="manage_students.php" class="action-btn">Add Student</a>
                <a href="manage_faculty.php" class="action-btn">Add Faculty</a>
                <a href="manage_courses.php" class="action-btn">Add Course</a>
                <a href="tickets.php" class="action-btn">View Tickets</a>
            </div>
        </div>

    </div>
</div>

</body>
</html>
