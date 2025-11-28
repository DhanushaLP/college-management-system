-- SQL Script to Add Dhanusha as a Student
-- Run this in phpMyAdmin or MySQL command line

-- Step 1: Insert user account for Dhanusha
INSERT INTO users (username, password, role) 
VALUES ('dhanusha', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student');
-- Default password: password (hashed)
-- Student should change this after first login

-- Step 2: Get the user_id that was just created
SET @user_id = LAST_INSERT_ID();

-- Step 3: Insert student record
INSERT INTO students (user_id, name, roll_no, email, dob, gender, department_id, year) 
VALUES (
    @user_id,
    'Dhanusha',
    'MCA001',
    'student@example.com',
    '2002-05-12',
    'Female',
    (SELECT department_id FROM departments WHERE department_name = 'Computer Applications' LIMIT 1),
    '1'
);

-- Step 4: Get the student_id
SET @student_id = LAST_INSERT_ID();

-- Step 5: Enroll Dhanusha in MCA course
INSERT INTO enrollments (student_id, course_id)
SELECT @student_id, course_id 
FROM courses 
WHERE course_name LIKE '%Computer Applications%' OR course_code LIKE '%MCA%'
LIMIT 1;

-- Verification Query
SELECT 
    u.username,
    s.student_id,
    s.name,
    s.roll_no,
    s.email,
    d.department_name,
    s.year
FROM users u
JOIN students s ON u.user_id = s.user_id
LEFT JOIN departments d ON s.department_id = d.department_id
WHERE u.username = 'dhanusha';
