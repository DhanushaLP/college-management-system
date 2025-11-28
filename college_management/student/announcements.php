<?php
require_once __DIR__ . '/../includes/session.php';
require_login('student');
require_once __DIR__ . '/../includes/functions.php';

$student = get_student_by_user($_SESSION['user_id']);
$studentName = $student['name'] ?? 'Student';

// Get all announcements
$announcements = get_all_announcements();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Announcements</title>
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
            margin: 0 0 10px;
            font-size: 32px;
            font-weight: 600;
        }
        .content p.lead {
            margin: 0 0 30px;
            color: #64748b;
            font-size: 16px;
        }
        .announcements-container {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .announcement-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            border-left: 4px solid #1d4ed8;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .announcement-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0,0,0,0.12);
        }
        .announcement-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }
        .announcement-title {
            font-size: 20px;
            font-weight: 600;
            color: #0f172a;
            margin: 0;
        }
        .announcement-date {
            font-size: 13px;
            color: #94a3b8;
            white-space: nowrap;
        }
        .announcement-content {
            color: #475569;
            line-height: 1.6;
            margin-bottom: 12px;
        }
        .announcement-meta {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: #64748b;
            padding-top: 12px;
            border-top: 1px solid #e2e8f0;
        }
        .announcement-icon {
            font-size: 24px;
        }
        .no-announcements {
            text-align: center;
            padding: 60px 20px;
            color: #94a3b8;
        }
        .no-announcements-icon {
            font-size: 64px;
            margin-bottom: 16px;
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
        <a class="active" href="announcements.php">Announcements</a>
        <a href="profile.php">Profile</a>
        <a class="logout" href="../logout.php">Logout</a>
    </div>

    <div class="content">
        <h1>📢 Announcements</h1>
        <p class="lead">Stay updated with the latest college news, events, and important notices</p>

        <div class="announcements-container">
            <?php if (count($announcements) > 0): ?>
                <?php foreach ($announcements as $announcement): ?>
                    <div class="announcement-card">
                        <div class="announcement-header">
                            <h2 class="announcement-title">
                                <?php 
                                $title = $announcement['title'];
                                $icon = '📌';
                                if (stripos($title, 'exam') !== false) $icon = '📝';
                                elseif (stripos($title, 'event') !== false || stripos($title, 'cultural') !== false) $icon = '🎉';
                                elseif (stripos($title, 'holiday') !== false) $icon = '🏖️';
                                elseif (stripos($title, 'sports') !== false) $icon = '⚽';
                                elseif (stripos($title, 'result') !== false) $icon = '🎓';
                                echo $icon . ' ' . esc($title);
                                ?>
                            </h2>
                            <span class="announcement-date">
                                <?= date('M d, Y', strtotime($announcement['created_at'])) ?>
                            </span>
                        </div>
                        <div class="announcement-content">
                            <?= nl2br(esc($announcement['content'])) ?>
                        </div>
                        <div class="announcement-meta">
                            <span>👤 Posted by: <?= esc($announcement['username']) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-announcements">
                    <div class="no-announcements-icon">📭</div>
                    <h3>No Announcements Yet</h3>
                    <p>Check back later for updates on events, exams, and college activities.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
