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
<title>Student Learning Portal</title>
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

.wrapper {
    display: flex;
    min-height: calc(100vh - 70px);
}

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

.content {
    flex: 1;
    padding: 40px 60px;
    overflow-y: auto;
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
    font-size: 16px;
}

.courses {
    margin-top: 30px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 5px 18px rgba(15,23,42,0.08);
    padding: 24px;
    border-top: 4px solid #1d4ed8;
}

.courses h2 {
    margin-top: 0;
    font-size: 22px;
}

.courses-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 20px;
    margin-top: 24px;
}

.course-card {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 20px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    background: #f8fafc;
}

.course-card h3 {
    margin: 0;
    font-size: 18px;
    color: #1d4ed8;
}

.course-card p {
    margin: 0;
    color: #475569;
    font-size: 14px;
    line-height: 1.5;
}

.course-card .badge {
    align-self: flex-start;
    background: #dbeafe;
    color: #1d4ed8;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 600;
}

.course-card ul {
    padding-left: 18px;
    margin: 0;
    color: #475569;
    font-size: 14px;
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
    <div class="user">Logged in as: <?php echo $studentName; ?></div>
</div>

<div class="wrapper">
    <div class="sidebar">
        <h2>Student Panel</h2>
        <a href="dashboard.php">Dashboard</a>
        <a href="attendance.php">Attendance</a>
        <a href="marks.php">Marks</a>
        <a class="active" href="learning_portal.php">Learning Portal</a>
        <a href="announcements.php">Announcements</a>
        <a href="profile.php">Profile</a>
        <a class="logout" href="../logout.php">Logout</a>
    </div>

    <div class="content">
        <h1>Learning Portal</h1>
        <p class="lead">Curated MCA learning paths, labs, and resources tailored for <?php echo $studentName; ?>.</p>

        <div class="courses">
            <h2>Recommended MCA Tracks</h2>
            <div class="courses-grid">
                <div class="course-card">
                    <span class="badge">Core</span>
                    <h3>Advanced Data Structures</h3>
                    <p>Master trees, tries, heaps, and graph algorithms using Java/Python walkthroughs and visual drills.</p>
                    <ul>
                        <li>12 modules + 6 lab assignments</li>
                        <li>Interactive visualizations</li>
                    </ul>
                </div>
                <div class="course-card">
                    <span class="badge">Systems</span>
                    <h3>Distributed Computing Essentials</h3>
                    <p>Design scalable services with message queues, consensus patterns, and container orchestration.</p>
                    <ul>
                        <li>8 real-world architecture case studies</li>
                        <li>Kubernetes + Docker labs</li>
                    </ul>
                </div>
                <div class="course-card">
                    <span class="badge">Applied</span>
                    <h3>AI for Enterprise Applications</h3>
                    <p>Build AI-driven modules integrating TensorFlow, Flask APIs, and Power BI dashboards.</p>
                    <ul>
                        <li>Capstone on intelligent helpdesk</li>
                        <li>Pre-built dataset sandbox</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>

