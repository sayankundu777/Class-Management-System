
<?php
// Admin Database Connection
$adminConn = new mysqli(
    "localhost",
    "root",
    "",
    "admin_class_management"
);

if ($adminConn->connect_error) {
    die("Admin Database Connection Failed: " . $adminConn->connect_error);
}

$adminConn->set_charset("utf8mb4");


// Student Database Connection
$studentConn = new mysqli(
    "localhost",
    "root",
    "",
    "class_management"
);

if ($studentConn->connect_error) {
    die("Student Database Connection Failed: " . $studentConn->connect_error);
}

$studentConn->set_charset("utf8mb4");


// Teacher Database Connection
$teacherConn = new mysqli(
    "localhost",
    "root",
    "",
    "teacher_classs_management"
);

if ($teacherConn->connect_error) {
    die("Teacher Database Connection Failed: " . $teacherConn->connect_error);
}

$teacherConn->set_charset("utf8mb4");
?>
