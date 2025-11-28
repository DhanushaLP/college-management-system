<?php
require_once __DIR__ . '/../includes/session.php';
require_login('student');
require_once __DIR__ . '/../includes/functions.php';

$student = get_student_by_user($_SESSION['user_id']);
$courses = get_student_courses($student['student_id']);
$allSummary = get_attendance_summary_for_student($student['student_id']);
$studentName = $student['name'] ?? 'Student';

$course_id = (int)($_GET['course_id'] ?? 0);
$month = $_GET['month'] ?? ''; // format YYYY-MM
$errors = [];

$valid_course_ids = array_column($courses, 'course_id');
if ($course_id && !in_array($course_id, $valid_course_ids, true)) {
    $errors[] = "Invalid course selection.";
    $course_id = 0;
}

$details = [];
$summaryRow = null;
if ($course_id) {
    $details = get_attendance_details_for_student_course($student['student_id'], $course_id, $month ?: null);
    $present = 0;
    $total = count($details);
    foreach ($details as $d) {
        if (strtolower($d['status']) === 'present') {
            $present++;
        }
    }
    $pct = $total ? round($present / $total * 100, 2) : 0;
    $summaryRow = ['present' => $present, 'total' => $total, 'pct' => $pct];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendance</title>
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
        }
        .summary-section {
            margin-top: 30px;
        }
        .summary-section h2 {
            margin: 0 0 12px;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }
        .summary-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 5px 18px rgba(15,23,42,0.08);
            border-top: 4px solid #1d4ed8;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .summary-card .badge {
            align-self: flex-start;
            background: #dbeafe;
            color: #1d4ed8;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }
        .summary-card h3 {
            margin: 0;
            font-size: 18px;
        }
        .summary-card strong {
            font-size: 26px;
            color: #1d4ed8;
            margin-top: 8px;
        }
        .empty-state {
            background: white;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            color: #94a3b8;
        }
        .filter-card {
            margin-top: 40px;
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 5px 18px rgba(15,23,42,0.08);
        }
        .filter-card form {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            align-items: flex-end;
        }
        .filter-card label {
            display: flex;
            flex-direction: column;
            font-size: 14px;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .filter-card select,
        .filter-card input {
            margin-top: 6px;
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid #cbd5f5;
            min-width: 200px;
            font-size: 15px;
        }
        .filter-card button {
            padding: 12px 24px;
            border-radius: 10px;
            border: none;
            background: #1d4ed8;
            color: white;
            font-weight: 600;
            cursor: pointer;
        }
        .details-table {
            margin-top: 25px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 18px rgba(15,23,42,0.08);
            overflow: hidden;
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
            background: #f1f5f9;
            font-size: 13px;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #475569;
        }
        .status-present { color: #16a34a; font-weight: 600; }
        .status-absent { color: #dc2626; font-weight: 600; }
        .error-list {
            margin-top: 20px;
            background: #fee2e2;
            border-radius: 10px;
            padding: 15px;
            color: #b91c1c;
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
        <a class="active" href="attendance.php">Attendance</a>
        <a href="marks.php">Marks</a>
        <a href="learning_portal.php">Learning Portal</a>
        <a href="announcements.php">Announcements</a>
        <a href="profile.php">Profile</a>
        <a class="logout" href="../logout.php">Logout</a>
    </div>

    <div class="content">
        <h1>Attendance Tracker</h1>
        <p class="lead">Monitor your participation across every enrolled MCA course.</p>

        <section class="summary-section">
            <h2>Attendance Summary</h2>
            <?php if (empty($allSummary)): ?>
                <div class="empty-state">No attendance records yet.</div>
            <?php else: ?>
                <div class="summary-grid">
                    <?php foreach ($allSummary as $summary): ?>
                        <div class="summary-card">
                            <span class="badge"><?= esc($summary['course_code']) ?></span>
                            <h3><?= esc($summary['course_name']) ?></h3>
                            <p><?= esc($summary['present_count']) ?>/<?= esc($summary['total_count']) ?> sessions present</p>
                            <strong><?= esc($summary['percentage']) ?>%</strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="detail-section">
            <div class="filter-card">
                <h2>Course-wise Details</h2>
                <?php if ($errors): ?>
                    <div class="error-list">
                        <ul>
                            <?php foreach ($errors as $e): ?>
                                <li><?= esc($e) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="get">
                    <label>Course
                        <select name="course_id" required>
                            <option value="">-- Select --</option>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?= $c['course_id'] ?>" <?= $course_id == $c['course_id'] ? 'selected' : '' ?>>
                                    <?= esc($c['course_name']) ?> (<?= esc($c['course_code']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Month
                        <input type="month" name="month" value="<?= esc($month) ?>">
                    </label>
                    <button type="submit">Load Records</button>
                </form>
            </div>

            <?php if ($course_id): ?>
                <div class="details-table">
                    <?php if ($summaryRow): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th colspan="3">Summary</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>Present</strong><br><?= esc($summaryRow['present']) ?></td>
                                    <td><strong>Total</strong><br><?= esc($summaryRow['total']) ?></td>
                                    <td><strong>Percentage</strong><br><?= esc($summaryRow['pct']) ?>%</td>
                                </tr>
                            </tbody>
                        </table>
                    <?php endif; ?>

                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($details)): ?>
                                <tr><td colspan="2">No records for the selected filters.</td></tr>
                            <?php else: ?>
                                <?php foreach ($details as $d): ?>
                                    <tr>
                                        <td><?= esc($d['date']) ?></td>
                                        <td class="<?= strtolower($d['status']) === 'present' ? 'status-present' : 'status-absent' ?>">
                                            <?= esc($d['status']) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

</body>
</html>
