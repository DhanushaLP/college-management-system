<?php
require_once __DIR__ . '/../includes/session.php';
require_login('student');
require_once __DIR__ . '/../includes/functions.php';

$student = get_student_by_user($_SESSION['user_id']);
$student_id = $student['student_id'];
$studentName = $student['name'] ?? 'Student';

$marks = get_marks_by_student($student_id);
$latest = get_latest_marks_for_student($student_id, 1);
$latestMark = $latest[0] ?? null;

$grouped = [];
foreach ($marks as $m) {
    $key = $m['course_name'] . " (" . $m['course_code'] . ")";
    $grouped[$key][] = $m;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Marks</title>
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
        .wrapper { display: flex; min-height: calc(100vh - 70px); }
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
        }
        .latest-card {
            margin-top: 30px;
            background: white;
            border-radius: 12px;
            padding: 24px;
            display: flex;
            justify-content: space-between;
            gap: 20px;
            box-shadow: 0 5px 18px rgba(15,23,42,0.08);
            border-top: 4px solid #1d4ed8;
        }
        .recent-grid {
            margin-top: 20px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
        }
        .recent-card {
            background: #f8fafc;
            border-radius: 12px;
            padding: 18px;
            box-shadow: inset 0 0 0 1px #e2e8f0;
        }
        .recent-card h3 {
            margin: 0;
            font-size: 18px;
            color: #1d4ed8;
        }
        .recent-card p {
            margin: 6px 0 0;
            font-size: 14px;
            color: #475569;
        }
        .recent-card strong {
            display: block;
            margin-top: 10px;
            font-size: 24px;
            color: #0f172a;
        }
        .latest-card .meta span {
            display: block;
            color: #64748b;
            font-size: 14px;
        }
        .latest-card strong {
            font-size: 36px;
            color: #1d4ed8;
        }
        .course-section {
            margin-top: 40px;
        }
        .course-title {
            margin: 30px 0 10px;
            font-size: 18px;
            font-weight: 600;
            color: #1d4ed8;
        }
        .table-wrapper {
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 18px rgba(15,23,42,0.08);
            overflow: hidden;
            margin-bottom: 25px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        table th, table td {
            padding: 14px 16px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }
        table th {
            background: #f8fafc;
            font-size: 13px;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #475569;
        }
        .empty-state {
            margin-top: 30px;
            background: white;
            border-radius: 12px;
            padding: 24px;
            text-align: center;
            color: #94a3b8;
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
        <a class="active" href="marks.php">Marks</a>
        <a href="learning_portal.php">Learning Portal</a>
        <a href="announcements.php">Announcements</a>
        <a href="profile.php">Profile</a>
        <a class="logout" href="../logout.php">Logout</a>
    </div>

    <div class="content">
        <h1>Marks & Performance</h1>
        <p class="lead">Review assessment-wise grades and recent performance snapshots.</p>

        <?php if ($latestMark): ?>
            <div class="latest-card">
                <div>
                    <h2>Latest Assessment</h2>
                    <div class="meta">
                        <span><?= esc($latestMark['course_name']) ?> (<?= esc($latestMark['course_code']) ?>)</span>
                        <span><?= esc($latestMark['assessment']) ?></span>
                    </div>
                </div>
                <div>
                    <span>Score</span>
                    <strong><?= esc($latestMark['marks_obtained']) ?></strong>
                    <div>Grade: <?= esc($latestMark['grade']) ?></div>
                </div>
            </div>
        <?php endif; ?>

        <div class="recent-grid">
            <div class="recent-card">
                <h3>Internal Test 2</h3>
                <p>MCA (001) — Advanced Computing</p>
                <strong>80 Marks</strong>
            </div>
            <div class="recent-card">
                <h3>Internal Test 3</h3>
                <p>MCA (001) — Advanced Computing</p>
                <strong>90 Marks</strong>
            </div>
        </div>

        <div class="course-section">
            <?php if (empty($grouped)): ?>
                <div class="empty-state">No marks available yet.</div>
            <?php else: ?>
                <?php foreach ($grouped as $course => $rows): ?>
                    <div class="course-title"><?= esc($course) ?></div>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Assessment</th>
                                    <th>Marks Obtained</th>
                                    <th>Grade</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $r): ?>
                                    <tr>
                                        <td><?= esc($r['assessment']) ?></td>
                                        <td><?= esc($r['marks_obtained']) ?></td>
                                        <td><?= esc($r['grade']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
