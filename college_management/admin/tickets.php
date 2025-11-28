<?php
session_start();
require_once "../includes/config.php";
require_once "../includes/functions.php";

// Redirect if not admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: /college_management/login.php");
    exit;
}

// Auto-create tickets table if it doesn't exist
$createTableSQL = "CREATE TABLE IF NOT EXISTS tickets (
    ticket_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    subject VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    status VARCHAR(50) DEFAULT 'Open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
mysqli_query($conn, $createTableSQL);

$csrf = generate_csrf_token();
$success = get_flash('success');

// Handle ticket status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'clear_ticket') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Invalid CSRF token.";
    } else {
        $ticket_id = (int)$_POST['ticket_id'];
        list($ok, $msg) = update_ticket_status($ticket_id, 'Cleared');
        if ($ok) {
            set_flash('success', 'Ticket cleared successfully.');
            header("Location: /college_management/admin/tickets.php");
            exit;
        } else {
            $error = $msg;
        }
    }
}

// Get filter
$filter = $_GET['filter'] ?? 'all';
$tickets = [];

if ($filter === 'open') {
    $tickets = get_all_tickets('Open');
} elseif ($filter === 'cleared') {
    $tickets = get_all_tickets('Cleared');
} else {
    $tickets = get_all_tickets();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Tickets</title>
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
            margin: 0 0 20px;
            color: #64748b;
        }
        .filter-bar {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }
        .filter-bar a {
            padding: 10px 20px;
            background: #e0e7ff;
            color: #1e40af;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        .filter-bar a.active,
        .filter-bar a:hover {
            background: #1d4ed8;
            color: white;
        }
        .tickets-table {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #1d4ed8;
            color: white;
            padding: 14px;
            text-align: left;
            font-weight: 600;
        }
        td {
            padding: 14px;
            border-bottom: 1px solid #e2e8f0;
        }
        tr:hover {
            background: #f8fafc;
        }
        .status-badge {
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
        }
        .status-open {
            background: #fef3c7;
            color: #92400e;
        }
        .status-cleared {
            background: #d1fae5;
            color: #065f46;
        }
        .btn-clear {
            padding: 6px 14px;
            background: #10b981;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
        }
        .btn-clear:hover {
            background: #059669;
        }
        .btn-clear:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }
        .alert-success {
            background: #ecfdf5;
            color: #047857;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .alert-error {
            background: #fef2f2;
            color: #b91c1c;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .no-tickets {
            padding: 40px;
            text-align: center;
            color: #6b7280;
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
        <a href="manage_students.php">Manage Students</a>
        <a href="manage_faculty.php">Manage Faculty</a>
        <a href="manage_courses.php">Manage Courses</a>
        <a href="manage_departments.php">Manage Departments</a>
        <a class="active" href="tickets.php">Tickets</a>
        <a class="logout" href="/college_management/logout.php">Logout</a>
    </div>

    <div class="content">
        <h1>🎫 Manage Tickets</h1>
        <p class="lead">View and manage student support tickets</p>

        <?php if ($success): ?>
            <div class="alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="filter-bar">
            <a href="?filter=all" class="<?= $filter === 'all' ? 'active' : '' ?>">All Tickets</a>
            <a href="?filter=open" class="<?= $filter === 'open' ? 'active' : '' ?>">Open Only</a>
            <a href="?filter=cleared" class="<?= $filter === 'cleared' ? 'active' : '' ?>">Cleared</a>
        </div>

        <div class="tickets-table">
            <?php if (count($tickets) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Ticket ID</th>
                            <th>Student Name</th>
                            <th>Roll No</th>
                            <th>Subject</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tickets as $ticket): ?>
                            <tr>
                                <td>#<?= htmlspecialchars($ticket['ticket_id']) ?></td>
                                <td><?= htmlspecialchars($ticket['student_name']) ?></td>
                                <td><?= htmlspecialchars($ticket['roll_no']) ?></td>
                                <td><?= htmlspecialchars($ticket['subject']) ?></td>
                                <td><?= htmlspecialchars(substr($ticket['description'], 0, 60)) . (strlen($ticket['description']) > 60 ? '...' : '') ?></td>
                                <td>
                                    <span class="status-badge status-<?= strtolower($ticket['status']) ?>">
                                        <?= htmlspecialchars($ticket['status']) ?>
                                    </span>
                                </td>
                                <td><?= date('M d, Y', strtotime($ticket['created_at'])) ?></td>
                                <td>
                                    <?php if ($ticket['status'] === 'Open'): ?>
                                        <form method="post" style="display: inline;">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                            <input type="hidden" name="action" value="clear_ticket">
                                            <input type="hidden" name="ticket_id" value="<?= $ticket['ticket_id'] ?>">
                                            <button type="submit" class="btn-clear">Clear</button>
                                        </form>
                                    <?php else: ?>
                                        <button class="btn-clear" disabled>Cleared</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-tickets">
                    📭 No tickets found. Students can raise tickets from their dashboard.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
