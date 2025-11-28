<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Setup Tickets Table</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #edf2fb;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            max-width: 500px;
            text-align: center;
        }
        h1 {
            color: #1d4ed8;
            margin-bottom: 20px;
        }
        .message {
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }
        .success {
            background: #ecfdf5;
            color: #047857;
            border: 2px solid #10b981;
        }
        .error {
            background: #fef2f2;
            color: #b91c1c;
            border: 2px solid #ef4444;
        }
        .links {
            margin-top: 30px;
        }
        .links a {
            display: inline-block;
            margin: 10px;
            padding: 12px 24px;
            background: #1d4ed8;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
        }
        .links a:hover {
            background: #1e40af;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎫 Tickets Table Setup</h1>
        
        <?php
        require_once __DIR__ . '/includes/config.php';
        
        $sql = "CREATE TABLE IF NOT EXISTS tickets (
            ticket_id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            subject VARCHAR(255) NOT NULL,
            description TEXT NOT NULL,
            status VARCHAR(50) DEFAULT 'Open',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        if (mysqli_query($conn, $sql)) {
            echo '<div class="message success">';
            echo '<h2>✅ Success!</h2>';
            echo '<p>Tickets table created successfully!</p>';
            echo '</div>';
            echo '<div class="links">';
            echo '<a href="/college_management/student/dashboard.php">Student Dashboard</a>';
            echo '<a href="/college_management/admin/tickets.php">Admin Tickets</a>';
            echo '</div>';
        } else {
            echo '<div class="message error">';
            echo '<h2>❌ Error</h2>';
            echo '<p>' . mysqli_error($conn) . '</p>';
            echo '</div>';
        }
        
        mysqli_close($conn);
        ?>
    </div>
</body>
</html>
