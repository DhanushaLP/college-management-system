<?php
require_once 'includes/config.php';

echo "Updating Dhanusha's details...\n";

// 1. Update Email
$newEmail = 'dhanusha01@gmail.com';
$name = 'Dhanusha';

$updateSql = "UPDATE students SET email = '$newEmail' WHERE name = '$name'";
if (mysqli_query($conn, $updateSql)) {
    echo "Email updated to $newEmail.\n";
} else {
    echo "Error updating email: " . mysqli_error($conn) . "\n";
}

// 2. Debug Enrollment
// Get Student ID
$sRes = mysqli_query($conn, "SELECT student_id FROM students WHERE name = '$name'");
if ($sRow = mysqli_fetch_assoc($sRes)) {
    $student_id = $sRow['student_id'];
    echo "Student ID: $student_id\n";

    // Check Enrollments
    $eRes = mysqli_query($conn, "SELECT * FROM enrollments WHERE student_id = '$student_id'");
    if (mysqli_num_rows($eRes) > 0) {
        while ($eRow = mysqli_fetch_assoc($eRes)) {
            $course_id = $eRow['course_id'];
            echo "Found enrollment for Course ID: $course_id\n";
            
            // Check Course Name
            $cRes = mysqli_query($conn, "SELECT course_name FROM courses WHERE course_id = '$course_id'");
            if ($cRow = mysqli_fetch_assoc($cRes)) {
                echo "Course Name: " . $cRow['course_name'] . "\n";
            } else {
                echo "Course ID $course_id not found in courses table!\n";
            }
        }
    } else {
        echo "No enrollments found for Student ID $student_id.\n";
        
        // Fix Enrollment
        echo "Attempting to enroll in MCA...\n";
        $cRes = mysqli_query($conn, "SELECT course_id FROM courses WHERE course_name = 'MCA' OR course_code LIKE '%MCA%' LIMIT 1");
        if ($cRow = mysqli_fetch_assoc($cRes)) {
            $course_id = $cRow['course_id'];
            echo "Found MCA Course ID: $course_id\n";
            
            $insSql = "INSERT INTO enrollments (student_id, course_id) VALUES ('$student_id', '$course_id')";
            if (mysqli_query($conn, $insSql)) {
                echo "Successfully enrolled in Course ID $course_id.\n";
            } else {
                echo "Error enrolling: " . mysqli_error($conn) . "\n";
            }
        } else {
            echo "Could not find MCA course to enroll.\n";
        }
    }
} else {
    echo "Student '$name' not found.\n";
}

echo "Done.\n";
?>
