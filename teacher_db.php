<?php
// Teacher account source is selected by teacher_login.php and kept in session.
// New accounts use teacher_classs_management; legacy accounts use class_management.
$teacherDatabase = $_SESSION["teacher_db_source"] ?? "teacher_classs_management";

$allowedTeacherDatabases = ["teacher_classs_management", "class_management"];
if (!in_array($teacherDatabase, $allowedTeacherDatabases, true)) {
    $teacherDatabase = "teacher_classs_management";
}

$conn = new mysqli("localhost", "root", "", $teacherDatabase);

if ($conn->connect_error) {
    error_log("Teacher database connection failed: " . $conn->connect_error);
    die("Teacher database connection failed. Please contact the administrator.");
}

$conn->set_charset("utf8mb4");
?>
