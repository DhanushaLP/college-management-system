<?php
session_start();
require_once "../includes/config.php";
require_once "../includes/functions.php";

// Redirect if not admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: /college_management/login.php");
    exit;
}

// Get all students with their enrolled courses
$sql = "SELECT s.student_id, s.roll_no, s.name, s.email, s.year, 
               d.name AS department_name,
               GROUP_CONCAT(c.course_name SEPARATOR ', ') AS enrolled_courses
        FROM students s
        LEFT JOIN departments d ON s.department_id = d.department_id
        LEFT JOIN enrollments e ON s.student_id = e.student_id
        LEFT JOIN courses c ON e.course_id = c.course_id
        GROUP BY s.student_id
        ORDER BY s.roll_no";

$result = mysqli_query($conn, $sql);
$students = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Students</title>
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
        .wrapper {
            display: flex;
            min-height: calc(100vh - 70px);
        }
        .sidebar {
            width: 250px;
            background: #ffffff;
            border-right: 1px solid #e2e8f0;
            padding-top: 20px;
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
        .content {
            flex: 1;
            padding: 40px 60px;
            background: linear-gradient(180deg, rgba(255,255,255,0.95), rgba(237,242,251,0.9));
        }
        .content h1 {
            margin: 0 0 10px;
            font-size: 32px;
            font-weight: 600;
        }
        .content p.lead {
            margin: 0 0 30px;
            color: #64748b;
        }
        .students-table {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 6px 20px rgba(15,23,42,0.08);
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #1d4ed8;
            color: white;
            padding: 16px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        td {
            padding: 16px;
            border-bottom: 1px solid #e2e8f0;
        }
        tr:hover {
            background: #f8fafc;
        }
        tr:last-child td {
            border-bottom: none;
        }
        .no-courses {
            color: #9ca3af;
            font-style: italic;
        }
        .add-btn {
            display: inline-block;
            padding: 12px 24px;
            background: #1d4ed8;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            margin-bottom: 20px;
            transition: all 0.2s ease;
        }
        .add-btn:hover {
            background: #1e40af;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>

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
    <div class="sidebar">
        <h2>Admin Panel</h2>
        <a href="dashboard.php">Dashboard</a>
        <a class="active" href="manage_students.php">Manage Students</a>
        <a href="manage_faculty.php">Manage Faculty</a>
        <a href="manage_courses.php">Manage Courses</a>
        <a href="manage_departments.php">Manage Departments</a>
        <a href="attendance.php">Attendance</a>
        <a href="tickets.php">Tickets</a>
        <a class="logout" href="/college_management/logout.php">Logout</a>
    </div>

    <div class="content">
        <h1>👩‍🎓 Manage Students</h1>
        <p class="lead">View all students and their enrolled courses</p>

        <a href="student_form.php" class="add-btn">+ Add New Student</a>

        <div class="students-table">
            <?php if (count($students) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Roll No</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Year</th>
                            <th>Enrolled Courses</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?= htmlspecialchars($student['roll_no']) ?></td>
                                <td><?= htmlspecialchars($student['name']) ?></td>
                                <td><?= htmlspecialchars($student['email']) ?></td>
                                <td><?= htmlspecialchars($student['department_name'] ?? 'N/A') ?></td>
                                <td>Year <?= htmlspecialchars($student['year']) ?></td>
                                <td>
                                    <?php if ($student['enrolled_courses']): ?>
                                        <?= htmlspecialchars($student['enrolled_courses']) ?>
                                    <?php else: ?>
                                        <span class="no-courses">No courses enrolled</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="padding: 40px; text-align: center; color: #6b7280;">
                    No students found. Click "Add New Student" to get started.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
