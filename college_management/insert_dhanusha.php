<?php
require_once 'includes/config.php';

echo "Starting student creation...\n";

// 1. Create User Account
$username = 'dhanusha';
$password = password_hash('password', PASSWORD_DEFAULT);
$role = 'student';

$checkUser = mysqli_query($conn, "SELECT user_id FROM users WHERE username = '$username'");
if ($checkUser && mysqli_num_rows($checkUser) > 0) {
    echo "User 'dhanusha' already exists.\n";
    $row = mysqli_fetch_assoc($checkUser);
    $user_id = $row['user_id'];
} else {
    $sqlUser = "INSERT INTO users (username, password, role) VALUES ('$username', '$password', '$role')";
    if (mysqli_query($conn, $sqlUser)) {
        $user_id = mysqli_insert_id($conn);
        echo "User account created (ID: $user_id).\n";
    } else {
        die("Error creating user: " . mysqli_error($conn));
    }
}

// 2. Get Department ID
$deptName = 'Computer Applications';
// Correct column name is 'name'
$deptQuery = mysqli_query($conn, "SELECT department_id FROM departments WHERE name = '$deptName'");

if (!$deptQuery) {
    die("Error checking department: " . mysqli_error($conn));
}

if (mysqli_num_rows($deptQuery) > 0) {
    $deptRow = mysqli_fetch_assoc($deptQuery);
    $dept_id = $deptRow['department_id'];
    echo "Found department ID: $dept_id\n";
} else {
    // Create department if not exists
    // Correct column is 'name'
    $sqlDept = "INSERT INTO departments (name, description) VALUES ('$deptName', 'MCA Department')";
    if (mysqli_query($conn, $sqlDept)) {
        $dept_id = mysqli_insert_id($conn);
        echo "Created department '$deptName' (ID: $dept_id).\n";
    } else {
        die("Error creating department: " . mysqli_error($conn));
    }
}

// 3. Create Student Record
$name = 'Dhanusha';
$roll_no = 'MCA001';
$email = 'student@example.com';
$dob = '2002-05-12';
$gender = 'Female';
$year = '1';

// Check if student exists
$checkStudent = mysqli_query($conn, "SELECT student_id FROM students WHERE user_id = '$user_id'");
if ($checkStudent && mysqli_num_rows($checkStudent) > 0) {
    echo "Student record already exists.\n";
    $sRow = mysqli_fetch_assoc($checkStudent);
    $student_id = $sRow['student_id'];
} else {
    $sqlStudent = "INSERT INTO students (user_id, name, roll_no, email, dob, gender, department_id, year) 
                   VALUES ('$user_id', '$name', '$roll_no', '$email', '$dob', '$gender', '$dept_id', '$year')";
    if (mysqli_query($conn, $sqlStudent)) {
        $student_id = mysqli_insert_id($conn);
        echo "Student record created (ID: $student_id).\n";
    } else {
        die("Error creating student: " . mysqli_error($conn));
    }
}

// 4. Enroll in MCA Course
// Find an MCA course or create one
$courseQuery = mysqli_query($conn, "SELECT course_id FROM courses WHERE course_code LIKE '%MCA%' LIMIT 1");
if ($courseQuery && mysqli_num_rows($courseQuery) > 0) {
    $cRow = mysqli_fetch_assoc($courseQuery);
    $course_id = $cRow['course_id'];
    
    // Check enrollment
    $checkEnroll = mysqli_query($conn, "SELECT * FROM enrollments WHERE student_id = '$student_id' AND course_id = '$course_id'");
    if (mysqli_num_rows($checkEnroll) == 0) {
        mysqli_query($conn, "INSERT INTO enrollments (student_id, course_id) VALUES ('$student_id', '$course_id')");
        echo "Enrolled in course ID: $course_id\n";
    } else {
        echo "Already enrolled in course.\n";
    }
} else {
    echo "No MCA course found to enroll.\n";
}

echo "Done! Dhanusha has been added.\n";
?>
