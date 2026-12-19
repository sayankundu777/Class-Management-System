<?php
// Student profile data remains in class_management; older installations may lack stream.
if (isset($conn) && $conn instanceof mysqli) {
    $streamCheck = $conn->query("SHOW COLUMNS FROM students LIKE 'stream'");
    if ($streamCheck && $streamCheck->num_rows === 0) {
        $conn->query("ALTER TABLE students ADD COLUMN stream VARCHAR(50) NULL AFTER password");
    }
}
// Academic records created by Teacher/Admin modules are centralized here.
$academicConn = new mysqli("localhost", "root", "", "teacher_classs_management");
if ($academicConn->connect_error) {
    error_log("Student academic database connection failed: " . $academicConn->connect_error);
    die("Academic records are temporarily unavailable. Please contact the administrator.");
}
$academicConn->set_charset("utf8mb4");
