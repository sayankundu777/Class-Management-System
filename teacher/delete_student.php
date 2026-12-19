<?php
session_start();
if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.html");
    exit();
}
// Teachers may view assigned students but cannot delete Admin-managed records.
header("Location: students.php?restricted=1");
exit();
?>
