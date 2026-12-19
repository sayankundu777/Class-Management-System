<?php
session_start();
if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.html");
    exit();
}
// Student accounts can only be created by Admin.
header("Location: students.php?restricted=1");
exit();
?>
