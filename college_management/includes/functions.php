<?php
// includes/functions.php
require_once __DIR__ . '/config.php';

// --- Utility helpers ---
function esc($str) {
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// --- Flash messaging (simple) ---
function set_flash($key, $message) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'][$key] = $message;
}
function get_flash($key) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $val = $_SESSION['flash'][$key] ?? null;
    if ($val) unset($_SESSION['flash'][$key]);
    return $val;
}

// --- CSRF token helpers ---
function generate_csrf_token() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function verify_csrf_token($token) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// --- Database helper functions (students) ---
function get_students($limit = 1000, $offset = 0) {
    global $conn;
    $sql = "SELECT s.student_id, s.roll_no, s.name, s.email, s.year, d.name AS department_name, u.username
            FROM students s
            LEFT JOIN departments d ON s.department_id = d.department_id
            LEFT JOIN users u ON s.user_id = u.user_id
            ORDER BY s.student_id DESC
            LIMIT ? OFFSET ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $limit, $offset);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}

function get_student_by_id($student_id) {
    global $conn;
    $sql = "SELECT * FROM students WHERE student_id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $student_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
    return $row;
}

// ===== DEPARTMENT HELPERS =====

function get_departments() {
    global $conn;
    $sql = "SELECT department_id, name FROM departments ORDER BY name";
    $res = mysqli_query($conn, $sql);
    return mysqli_fetch_all($res, MYSQLI_ASSOC);
}

function get_department_by_id($id) {
    global $conn;
    $sql = "SELECT department_id, name FROM departments WHERE department_id = ? LIMIT 1";
    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "i", $id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($st);
    return $row;
}

function create_department($name) {
    global $conn;
    $sql = "INSERT INTO departments (name) VALUES (?)";
    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "s", $name);
    if (!mysqli_stmt_execute($st)) {
        $err = mysqli_error($conn);
        mysqli_stmt_close($st);
        return [false, "Could not create: $err"];
    }
    mysqli_stmt_close($st);
    return [true];
}

function update_department($id, $name) {
    global $conn;
    $sql = "UPDATE departments SET name = ? WHERE department_id = ?";
    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "si", $name, $id);
    if (!mysqli_stmt_execute($st)) {
        $err = mysqli_error($conn);
        mysqli_stmt_close($st);
        return [false, "Could not update: $err"];
    }
    mysqli_stmt_close($st);
    return [true];
}

function delete_department_safe($id) {
    global $conn;
    // Prevent delete if used by courses or students
    $q1 = mysqli_prepare($conn, "SELECT COUNT(*) FROM courses WHERE department_id = ?");
    mysqli_stmt_bind_param($q1, "i", $id);
    mysqli_stmt_execute($q1);
    mysqli_stmt_bind_result($q1, $cntCourses);
    mysqli_stmt_fetch($q1); mysqli_stmt_close($q1);

    $q2 = mysqli_prepare($conn, "SELECT COUNT(*) FROM students WHERE department_id = ?");
    mysqli_stmt_bind_param($q2, "i", $id);
    mysqli_stmt_execute($q2);
    mysqli_stmt_bind_result($q2, $cntStudents);
    mysqli_stmt_fetch($q2); mysqli_stmt_close($q2);

    if ($cntCourses > 0 || $cntStudents > 0) {
        return [false, "Cannot delete: linked to $cntCourses course(s) / $cntStudents student(s)."];
    }

    $del = mysqli_prepare($conn, "DELETE FROM departments WHERE department_id = ?");
    mysqli_stmt_bind_param($del, "i", $id);
    if (!mysqli_stmt_execute($del)) {
        $err = mysqli_error($conn);
        mysqli_stmt_close($del);
        return [false, "Delete failed: $err"];
    }
    mysqli_stmt_close($del);
    return [true];
}


/**
 * Creates a new user and student in a transaction.
 * Returns [true, student_id] on success or [false, error_message] on failure.
 */
function create_student_with_user($username, $password_plain, $role, $student_data) {
    global $conn;
    try {
        mysqli_begin_transaction($conn);

        // 1) create user
        $hash = password_hash($password_plain, PASSWORD_DEFAULT);
        $sqlUser = "INSERT INTO users (username, password, role) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sqlUser);
        mysqli_stmt_bind_param($stmt, "sss", $username, $hash, $role);
        if (!mysqli_stmt_execute($stmt)) throw new Exception('Could not create user: ' . mysqli_error($conn));
        $user_id = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        // 2) create student record
        $sqlStudent = "INSERT INTO students (user_id, roll_no, name, email, department_id, dob, gender, year) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sqlStudent);
        mysqli_stmt_bind_param(
            $stmt, "isssissi",
            $user_id,
            $student_data['roll_no'],
            $student_data['name'],
            $student_data['email'],
            $student_data['department_id'],
            $student_data['dob'],
            $student_data['gender'],
            $student_data['year']
        );
        if (!mysqli_stmt_execute($stmt)) throw new Exception('Could not create student: ' . mysqli_error($conn));
        $student_id = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);
        return [true, $student_id];
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return [false, $e->getMessage()];
    }
}

/**
 * Updates student record. If $update_email_username is true, caller can also update users.username
 * Returns [true] or [false, message].
 */
function update_student($student_id, $student_data, $update_username = false, $new_username = null) {
    global $conn;
    try {
        mysqli_begin_transaction($conn);

        // optional update username in users table
        if ($update_username && $new_username !== null) {
            // find user_id for student
            $sql = "SELECT user_id FROM students WHERE student_id = ? LIMIT 1";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "i", $student_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $user_id);
            if (!mysqli_stmt_fetch($stmt)) throw new Exception("Student not found");
            mysqli_stmt_close($stmt);

            $sqlu = "UPDATE users SET username = ? WHERE user_id = ?";
            $stmtu = mysqli_prepare($conn, $sqlu);
            mysqli_stmt_bind_param($stmtu, "si", $new_username, $user_id);
            if (!mysqli_stmt_execute($stmtu)) throw new Exception('Could not update username: ' . mysqli_error($conn));
            mysqli_stmt_close($stmtu);
        }

        // update students
        $sql = "UPDATE students SET roll_no = ?, name = ?, email = ?, department_id = ?, dob = ?, gender = ?, year = ? WHERE student_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param(
            $stmt, "sssissii",
            $student_data['roll_no'],
            $student_data['name'],
            $student_data['email'],
            $student_data['department_id'],
            $student_data['dob'],
            $student_data['gender'],
            $student_data['year'],
            $student_id
        );
        if (!mysqli_stmt_execute($stmt)) throw new Exception('Could not update student: ' . mysqli_error($conn));
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);
        return [true];
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return [false, $e->getMessage()];
    }
}

/**
 * Deletes a student and corresponding user. Returns [true] or [false, message].
 */
function delete_student($student_id) {
    global $conn;
    try {
        mysqli_begin_transaction($conn);

        // get user_id
        $sql = "SELECT user_id FROM students WHERE student_id = ? LIMIT 1";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $student_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $user_id);
        if (!mysqli_stmt_fetch($stmt)) {
            mysqli_stmt_close($stmt);
            throw new Exception("Student not found.");
        }
        mysqli_stmt_close($stmt);

        // delete student
        $sqldel = "DELETE FROM students WHERE student_id = ?";
        $stmt = mysqli_prepare($conn, $sqldel);
        mysqli_stmt_bind_param($stmt, "i", $student_id);
        if (!mysqli_stmt_execute($stmt)) throw new Exception('Could not delete student: ' . mysqli_error($conn));
        mysqli_stmt_close($stmt);

        // delete user
        $sqldel2 = "DELETE FROM users WHERE user_id = ?";
        $stmt = mysqli_prepare($conn, $sqldel2);
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        if (!mysqli_stmt_execute($stmt)) throw new Exception('Could not delete user: ' . mysqli_error($conn));
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);
        return [true];
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return [false, $e->getMessage()];
    }
}

// --- FACULTY DB HELPERS ---

function get_faculty($limit = 1000, $offset = 0) {
    global $conn;
    $sql = "SELECT f.faculty_id, f.name, f.email, f.designation,
                   d.name AS department_name, u.username
            FROM faculty f
            LEFT JOIN departments d ON f.department_id = d.department_id
            LEFT JOIN users u ON f.user_id = u.user_id
            ORDER BY f.faculty_id DESC
            LIMIT ? OFFSET ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $limit, $offset);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}

function get_faculty_by_id($faculty_id) {
    global $conn;
    $sql = "SELECT * FROM faculty WHERE faculty_id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $faculty_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
    return $row;
}

/**
 * Creates a user (role=faculty) and a faculty record in a transaction.
 * $faculty_data = [name,email,department_id,designation]
 * Returns [true, faculty_id] or [false, message]
 */
function create_faculty_with_user($username, $password_plain, $role, $faculty_data) {
    global $conn;
    try {
        mysqli_begin_transaction($conn);

        // 1) user
        $hash = password_hash($password_plain, PASSWORD_DEFAULT);
        $sqlUser = "INSERT INTO users (username, password, role) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sqlUser);
        mysqli_stmt_bind_param($stmt, "sss", $username, $hash, $role); // role = 'faculty'
        if (!mysqli_stmt_execute($stmt)) throw new Exception('Create user failed: ' . mysqli_error($conn));
        $user_id = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        // 2) faculty
        $sqlF = "INSERT INTO faculty (user_id, name, email, department_id, designation)
                 VALUES (?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sqlF);
        mysqli_stmt_bind_param(
            $stmt, "issis",
            $user_id,
            $faculty_data['name'],
            $faculty_data['email'],
            $faculty_data['department_id'],
            $faculty_data['designation']
        );
        if (!mysqli_stmt_execute($stmt)) throw new Exception('Create faculty failed: ' . mysqli_error($conn));
        $faculty_id = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);
        return [true, $faculty_id];
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return [false, $e->getMessage()];
    }
}

/**
 * Updates faculty record; optionally updates users.username
 * Returns [true] or [false, message]
 */
function update_faculty($faculty_id, $faculty_data, $update_username = false, $new_username = null) {
    global $conn;
    try {
        mysqli_begin_transaction($conn);

        if ($update_username && $new_username !== null && $new_username !== '') {
            $q = "SELECT user_id FROM faculty WHERE faculty_id = ? LIMIT 1";
            $st = mysqli_prepare($conn, $q);
            mysqli_stmt_bind_param($st, "i", $faculty_id);
            mysqli_stmt_execute($st);
            mysqli_stmt_bind_result($st, $user_id);
            if (!mysqli_stmt_fetch($st)) {
                mysqli_stmt_close($st);
                throw new Exception("Faculty not found");
            }
            mysqli_stmt_close($st);

            $qu = "UPDATE users SET username = ? WHERE user_id = ?";
            $stu = mysqli_prepare($conn, $qu);
            mysqli_stmt_bind_param($stu, "si", $new_username, $user_id);
            if (!mysqli_stmt_execute($stu)) throw new Exception("Username update failed: " . mysqli_error($conn));
            mysqli_stmt_close($stu);
        }

        $sql = "UPDATE faculty
                SET name = ?, email = ?, department_id = ?, designation = ?
                WHERE faculty_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param(
            $stmt, "ssisi",
            $faculty_data['name'],
            $faculty_data['email'],
            $faculty_data['department_id'],
            $faculty_data['designation'],
            $faculty_id
        );
        if (!mysqli_stmt_execute($stmt)) throw new Exception("Faculty update failed: " . mysqli_error($conn));
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);
        return [true];
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return [false, $e->getMessage()];
    }
}

/**
 * Deletes faculty + its user in a transaction.
 * Protect against deleting faculty assigned to courses.
 * Returns [true] or [false, message]
 */
function delete_faculty($faculty_id) {
    global $conn;
    try {
        mysqli_begin_transaction($conn);

        // block if assigned to courses
        $chk = "SELECT COUNT(*) FROM courses WHERE faculty_id = ?";
        $stc = mysqli_prepare($conn, $chk);
        mysqli_stmt_bind_param($stc, "i", $faculty_id);
        mysqli_stmt_execute($stc);
        mysqli_stmt_bind_result($stc, $count);
        mysqli_stmt_fetch($stc);
        mysqli_stmt_close($stc);

        if ($count > 0) {
            throw new Exception("Cannot delete: faculty is assigned to {$count} course(s). Reassign courses first.");
        }

        // get user_id
        $q = "SELECT user_id FROM faculty WHERE faculty_id = ? LIMIT 1";
        $st = mysqli_prepare($conn, $q);
        mysqli_stmt_bind_param($st, "i", $faculty_id);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $user_id);
        if (!mysqli_stmt_fetch($st)) {
            mysqli_stmt_close($st);
            throw new Exception("Faculty not found.");
        }
        mysqli_stmt_close($st);

        // delete faculty
        $df = "DELETE FROM faculty WHERE faculty_id = ?";
        $stf = mysqli_prepare($conn, $df);
        mysqli_stmt_bind_param($stf, "i", $faculty_id);
        if (!mysqli_stmt_execute($stf)) throw new Exception("Delete faculty failed: " . mysqli_error($conn));
        mysqli_stmt_close($stf);

        // delete user
        $du = "DELETE FROM users WHERE user_id = ?";
        $stu = mysqli_prepare($conn, $du);
        mysqli_stmt_bind_param($stu, "i", $user_id);
        if (!mysqli_stmt_execute($stu)) throw new Exception("Delete user failed: " . mysqli_error($conn));
        mysqli_stmt_close($stu);

        mysqli_commit($conn);
        return [true];
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return [false, $e->getMessage()];
    }
}

// --- DEPARTMENT HELPERS ---

function get_all_departments() {
    global $conn;
    $sql = "SELECT * FROM departments ORDER BY name ASC";
    $res = mysqli_query($conn, $sql);
    return mysqli_fetch_all($res, MYSQLI_ASSOC);
}

// --- COURSE HELPERS ---

function get_all_courses() {
    global $conn;
    $sql = "SELECT c.*, d.name AS department_name, f.name AS faculty_name
            FROM courses c
            LEFT JOIN departments d ON c.department_id = d.department_id
            LEFT JOIN faculty f ON c.faculty_id = f.faculty_id
            ORDER BY c.course_name";
    $result = mysqli_query($conn, $sql);
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

function get_course_by_id($id) {
    global $conn;
    $sql = "SELECT * FROM courses WHERE course_id = ?";
    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "i", $id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($st);
    return $row;
}

function create_course($data) {
    global $conn;

    $name = $data['course_name'];
    $code = $data['course_code'];
    $department_id = $data['department_id'];
    $faculty_id = $data['faculty_id'];
    $semester = $data['semester'];

    $sql = "INSERT INTO courses (course_name, course_code, department_id, faculty_id, semester)
            VALUES (?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return [false, mysqli_error($conn)];

    mysqli_stmt_bind_param($stmt, "ssiis",
        $name, $code, $department_id, $faculty_id, $semester
    );

    if (!mysqli_stmt_execute($stmt)) {
        return [false, mysqli_error($conn)];
    }

    mysqli_stmt_close($stmt);
    return [true];
}



function update_course($id, $code, $name, $dept, $faculty, $semester, $description) {
    global $conn;
    $sql = "UPDATE courses 
            SET course_code=?, course_name=?, department_id=?, faculty_id=?, semester=?, description=?
            WHERE course_id=?";

    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "ssiissi",
        $code, $name, $dept, $faculty, $semester, $description, $id
    );

    if (!mysqli_stmt_execute($st)) {
        return [false, mysqli_error($conn)];
    }
    mysqli_stmt_close($st);
    return [true];
}


function delete_course($id) {
    global $conn;
    $sql = "DELETE FROM courses WHERE course_id = ?";
    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "i", $id);
    mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
}


function get_courses_by_faculty_user($user_id) {
    global $conn;
    $sql = "SELECT c.course_id, c.course_name, c.course_code, c.semester
            FROM courses c
            INNER JOIN faculty f ON c.faculty_id = f.faculty_id
            WHERE f.user_id = ?
            ORDER BY c.course_name";
    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "i", $user_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($st);
    return $rows;
}

// --- MARKS HELPERS ---

function calculate_grade($marks) {
    if ($marks >= 90) return "A+";
    if ($marks >= 80) return "A";
    if ($marks >= 70) return "B";
    if ($marks >= 60) return "C";
    if ($marks >= 50) return "D";
    return "F";
}

function get_marks_for_course_assessment($course_id, $assessment) {
    global $conn;
    $sql = "SELECT student_id, marks_obtained, grade 
            FROM marks 
            WHERE course_id = ? AND assessment = ?";
    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "is", $course_id, $assessment);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);

    $data = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $data[(int)$row['student_id']] = $row;
    }
    mysqli_stmt_close($st);
    return $data;
}

function save_marks_batch($course_id, $assessment, $marks_map) {
    global $conn;
    try {
        mysqli_begin_transaction($conn);

        $sql = "INSERT INTO marks (student_id, course_id, assessment, marks_obtained, grade)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    marks_obtained = VALUES(marks_obtained),
                    grade = VALUES(grade)";
        $st = mysqli_prepare($conn, $sql);

        foreach ($marks_map as $student_id => $marks) {
            $grade = calculate_grade($marks);
            mysqli_stmt_bind_param($st, "iisds",
                $student_id, $course_id, $assessment, $marks, $grade
            );
            if (!mysqli_stmt_execute($st)) {
                throw new Exception("Error saving marks: " . mysqli_error($conn));
            }
        }

        mysqli_stmt_close($st);
        mysqli_commit($conn);
        return [true];

    } catch (Exception $e) {
        mysqli_rollback($conn);
        return [false, $e->getMessage()];
    }
}

// =============================================
// SAVE ATTENDANCE (INSERT OR UPDATE)
// =============================================
function save_attendance_batch($course_id, $date, $attendance_map) {
    global $conn;

    try {
        mysqli_begin_transaction($conn);

        // Query to insert or update attendance
        $sql = "INSERT INTO attendance (student_id, course_id, date, status)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE status = VALUES(status)";

        $st = mysqli_prepare($conn, $sql);

        foreach ($attendance_map as $student_id => $status) {
            mysqli_stmt_bind_param($st, "iiss", 
                $student_id,
                $course_id,
                $date,
                $status
            );
            mysqli_stmt_execute($st);
        }

        mysqli_stmt_close($st);
        mysqli_commit($conn);
        return [true];

    } catch (Exception $e) {
        mysqli_rollback($conn);
        return [false, $e->getMessage()];
    }
}

// Returns all students enrolled in a course (used by attendance & marks)
function get_students_by_course($course_id) {
    global $conn;
    $sql = "SELECT s.student_id, s.roll_no, s.name, s.email
            FROM enrollments e
            INNER JOIN students s ON e.student_id = s.student_id
            WHERE e.course_id = ?
            ORDER BY s.roll_no";
    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "i", $course_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($st);
    return $rows;
}


// --- STUDENT PORTAL HELPERS ---

function get_student_by_user($user_id) {
    global $conn;
    $sql = "SELECT s.*, d.name AS department_name, u.username
            FROM students s
            LEFT JOIN departments d ON s.department_id = d.department_id
            LEFT JOIN users u ON s.user_id = u.user_id
            WHERE s.user_id = ? LIMIT 1";
    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "i", $user_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($st);
    return $row;
}

function get_student_courses($student_id) {
    global $conn;
    $sql = "SELECT c.course_id, c.course_name, c.course_code, c.semester, d.name AS department_name
            FROM enrollments e
            INNER JOIN courses c ON e.course_id = c.course_id
            LEFT JOIN departments d ON c.department_id = d.department_id
            WHERE e.student_id = ?
            ORDER BY c.course_name";
    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "i", $student_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($st);
    return $rows;
}

// Attendance summary per course (percentage)
function get_attendance_summary_for_student($student_id) {
    global $conn;
    $sql = "SELECT c.course_id, c.course_name, c.course_code,
                   SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) AS present_count,
                   COUNT(*) AS total_count
            FROM attendance a
            INNER JOIN courses c ON a.course_id = c.course_id
            WHERE a.student_id = ?
            GROUP BY c.course_id, c.course_name, c.course_code
            ORDER BY c.course_name";
    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "i", $student_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows = [];
    while ($r = mysqli_fetch_assoc($res)) {
        $pct = ($r['total_count'] > 0) ? round(($r['present_count'] / $r['total_count']) * 100, 2) : 0.0;
        $r['percentage'] = $pct;
        $rows[] = $r;
    }
    mysqli_stmt_close($st);
    return $rows;
}

// Attendance detail for a course and optional YYYY-MM filter
function get_attendance_details_for_student_course($student_id, $course_id, $month_yyyy_mm = null) {
    global $conn;
    if ($month_yyyy_mm) {
        $sql = "SELECT date, status FROM attendance
                WHERE student_id = ? AND course_id = ? AND DATE_FORMAT(date,'%Y-%m') = ?
                ORDER BY date DESC";
        $st = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($st, "iis", $student_id, $course_id, $month_yyyy_mm);
    } else {
        $sql = "SELECT date, status FROM attendance
                WHERE student_id = ? AND course_id = ?
                ORDER BY date DESC";
        $st = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($st, "ii", $student_id, $course_id);
    }
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($st);
    return $rows;
}

// Latest marks (for dashboard)
function get_latest_marks_for_student($student_id, $limit = 5) {
    global $conn;
    $sql = "SELECT m.assessment, m.marks_obtained, m.grade, c.course_name, c.course_code, m.date_recorded
            FROM marks m
            INNER JOIN courses c ON m.course_id = c.course_id
            WHERE m.student_id = ?
            ORDER BY m.date_recorded DESC
            LIMIT ?";
    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "ii", $student_id, $limit);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($st);
    return $rows;
}

// All marks grouped
function get_all_marks_for_student($student_id) {
    global $conn;
    $sql = "SELECT c.course_name, c.course_code, m.assessment, m.marks_obtained, m.grade, m.date_recorded
            FROM marks m
            INNER JOIN courses c ON m.course_id = c.course_id
            WHERE m.student_id = ?
            ORDER BY c.course_name, m.assessment";
    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "i", $student_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($st);
    return $rows;
}

// Announcements (latest)
function get_recent_announcements($limit = 5) {
    global $conn;
    $sql = "SELECT a.title, a.content, a.created_at, u.username AS author
            FROM announcements a
            LEFT JOIN users u ON a.created_by = u.user_id
            ORDER BY a.created_at DESC
            LIMIT ?";
    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "i", $limit);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($st);
    return $rows;
}

// Update profile fields (email, dob, gender)
function update_student_profile($student_id, $email, $dob, $gender) {
    global $conn;
    $sql = "UPDATE students SET email = ?, dob = ?, gender = ? WHERE student_id = ?";
    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "sssi", $email, $dob, $gender, $student_id);
    if (!mysqli_stmt_execute($st)) {
        $err = mysqli_error($conn);
        mysqli_stmt_close($st);
        return [false, "Profile update failed: $err"];
    }
    mysqli_stmt_close($st);
    return [true];
}

// Change password securely
function change_user_password($user_id, $current_plain, $new_plain) {
    global $conn;
    $q = "SELECT password FROM users WHERE user_id = ? LIMIT 1";
    $st = mysqli_prepare($conn, $q);
    mysqli_stmt_bind_param($st, "i", $user_id);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st, $hash);
    if (!mysqli_stmt_fetch($st)) {
        mysqli_stmt_close($st);
        return [false, "User not found"];
    }
    mysqli_stmt_close($st);

    if (!password_verify($current_plain, $hash)) {
        return [false, "Current password is incorrect"];
    }
    $new_hash = password_hash($new_plain, PASSWORD_DEFAULT);
    $u = "UPDATE users SET password = ? WHERE user_id = ?";
    $stu = mysqli_prepare($conn, $u);
    mysqli_stmt_bind_param($stu, "si", $new_hash, $user_id);
    if (!mysqli_stmt_execute($stu)) {
        $err = mysqli_error($conn);
        mysqli_stmt_close($stu);
        return [false, "Password update failed: $err"];
    }
    mysqli_stmt_close($stu);
    return [true];
}

/**
 * Returns a mapping of student_id => status ('Present' or 'Absent')
 * for a given course and date.
 */
function get_attendance_map_for_date($course_id, $date) {
    global $conn;

    $sql = "SELECT student_id, status 
            FROM attendance 
            WHERE course_id = ? AND date = ?";
    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "is", $course_id, $date);
    mysqli_stmt_execute($st);

    $res = mysqli_stmt_get_result($st);
    $map = [];

    while ($row = mysqli_fetch_assoc($res)) {
        $map[(int)$row['student_id']] = $row['status'];  
    }

    mysqli_stmt_close($st);
    return $map; // Example: [1=>'Present', 2=>'Absent', 5=>'Present']
}

// =========================
// ENROLLMENT HELPERS
// =========================

// Get all students enrolled in a course
function get_enrolled_students($course_id) {
    global $conn;

    $sql = "SELECT s.student_id, s.roll_no, s.name, s.email
            FROM enrollments e
            INNER JOIN students s ON e.student_id = s.student_id
            WHERE e.course_id = ?
            ORDER BY s.roll_no";

    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "i", $course_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($st);

    return $rows;
}

// Enroll a student into a course
function enroll_student_to_course($student_id, $course_id) {
    global $conn;

    // Avoid duplicate enrollments
    $sqlCheck = "SELECT id FROM enrollments WHERE student_id = ? AND course_id = ?";
    $check = mysqli_prepare($conn, $sqlCheck);
    mysqli_stmt_bind_param($check, "ii", $student_id, $course_id);
    mysqli_stmt_execute($check);
    $res = mysqli_stmt_get_result($check);
    
    if (mysqli_num_rows($res) > 0) {
        return [false, "Student already enrolled"];
    }
    mysqli_stmt_close($check);

    // Insert enrollment
    $sql = "INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)";
    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "ii", $student_id, $course_id);

    if (!mysqli_stmt_execute($st)) {
        return [false, "Error: " . mysqli_error($conn)];
    }

    mysqli_stmt_close($st);
    return [true];
}

// Remove student from a course
function remove_enrollment($student_id, $course_id) {
    global $conn;

    $sql = "DELETE FROM enrollments WHERE student_id = ? AND course_id = ?";
    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "ii", $student_id, $course_id);

    if (!mysqli_stmt_execute($st)) {
        return [false, "Remove failed: " . mysqli_error($conn)];
    }

    mysqli_stmt_close($st);
    return [true];
}

function get_all_announcements() {
    global $conn;
    $sql = "SELECT a.*, u.username 
            FROM announcements a
            JOIN users u ON a.created_by = u.user_id
            ORDER BY a.created_at DESC";

    $result = mysqli_query($conn, $sql);
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

function get_announcement_by_id($id) {
    global $conn;
    $sql = "SELECT * FROM announcements WHERE announcement_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($res);
}

function create_announcement($title, $content, $created_by) {
    global $conn;

    $sql = "INSERT INTO announcements (title, content, created_by)
            VALUES (?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ssi", $title, $content, $created_by);

    if (!mysqli_stmt_execute($stmt)) {
        return [false, "Error inserting: " . mysqli_error($conn)];
    }

    mysqli_stmt_close($stmt);
    return [true];
}



function update_announcement($id, $title, $content) {
    global $conn;

    $sql = "UPDATE announcements 
            SET title = ?, content = ? 
            WHERE announcement_id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ssi", $title, $content, $id);

    if (!mysqli_stmt_execute($stmt)) {
        return [false, "Error updating: " . mysqli_error($conn)];
    }

    mysqli_stmt_close($stmt);
    return [true];
}



function delete_announcement($id) {
    global $conn;
    $sql = "DELETE FROM announcements WHERE announcement_id=?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    return mysqli_stmt_execute($stmt);
}


// =======================
// STUDENT ATTENDANCE SUMMARY
// =======================
function get_attendance_summary_by_student($student_id) {
    global $conn;

    $sql = "SELECT 
                c.course_id,
                c.course_name,
                COUNT(a.attendance_id) AS total_classes,
                SUM(CASE WHEN LOWER(a.status) = 'present' THEN 1 ELSE 0 END) AS present_count,
                SUM(CASE WHEN LOWER(a.status) = 'absent'  THEN 1 ELSE 0 END) AS absent_count
            FROM enrollments e
            INNER JOIN courses c ON e.course_id = c.course_id
            LEFT JOIN attendance a 
                   ON a.course_id = e.course_id
                  AND a.student_id = e.student_id
            WHERE e.student_id = ?
            GROUP BY c.course_id, c.course_name
            ORDER BY c.course_name ASC";

    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "i", $student_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($st);
    return $rows;
}

// ==========================
// STUDENT MARKS SUMMARY
// ==========================
function get_marks_by_student($student_id) {
    global $conn;

    $sql = "SELECT 
                c.course_name,
                c.course_code,
                m.assessment,
                m.marks_obtained,
                m.grade
            FROM marks m
            INNER JOIN courses c ON m.course_id = c.course_id
            WHERE m.student_id = ?
            ORDER BY c.course_name, m.assessment";

    $st = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($st, "i", $student_id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($st);
    return $rows;
}

function get_all_announcements_for_users() {
    global $conn;

    $sql = "SELECT a.*, u.username 
            FROM announcements a
            JOIN users u ON a.created_by = u.user_id
            ORDER BY a.created_at DESC";

    $res = mysqli_query($conn, $sql);
    return mysqli_fetch_all($res, MYSQLI_ASSOC);
}


// ==========================
// TICKET MANAGEMENT FUNCTIONS
// ==========================

/**
 * Get all tickets with student information
 * @param string|null $status Filter by status ('Open', 'Cleared', or null for all)
 * @return array Array of tickets with student details
 */
function get_all_tickets($status = null) {
    global $conn;
    
    if ($status === null) {
        $sql = "SELECT t.*, s.name as student_name, s.roll_no 
                FROM tickets t
                INNER JOIN students s ON t.student_id = s.student_id
                ORDER BY t.created_at DESC";
        $result = mysqli_query($conn, $sql);
        return mysqli_fetch_all($result, MYSQLI_ASSOC);
    } else {
        $sql = "SELECT t.*, s.name as student_name, s.roll_no 
                FROM tickets t
                INNER JOIN students s ON t.student_id = s.student_id
                WHERE t.status = ?
                ORDER BY t.created_at DESC";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $status);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
        mysqli_stmt_close($stmt);
        return $rows;
    }
}

/**
 * Update ticket status
 * @param int $ticket_id The ticket ID
 * @param string $status New status ('Open' or 'Cleared')
 * @return array [success, message]
 */
function update_ticket_status($ticket_id, $status) {
    global $conn;
    
    $sql = "UPDATE tickets SET status = ? WHERE ticket_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "si", $status, $ticket_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        $err = mysqli_error($conn);
        mysqli_stmt_close($stmt);
        return [false, "Failed to update ticket: $err"];
    }
    
    mysqli_stmt_close($stmt);
    return [true, "Ticket updated successfully"];
}

/**
 * Create a new ticket
 * @param int $student_id Student ID
 * @param string $subject Ticket subject
 * @param string $description Ticket description
 * @return array [success, message]
 */
function create_ticket($student_id, $subject, $description) {
    global $conn;
    
    $sql = "INSERT INTO tickets (student_id, subject, description, status) 
            VALUES (?, ?, ?, 'Open')";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "iss", $student_id, $subject, $description);
    
    if (!mysqli_stmt_execute($stmt)) {
        $err = mysqli_error($conn);
        mysqli_stmt_close($stmt);
        return [false, "Failed to create ticket: $err"];
    }
    
    mysqli_stmt_close($stmt);
    return [true, "Ticket created successfully"];
}

