
<?php
$databases = [
    "Admin" => "admin_class_management",
    "Student" => "class_management",
    "Teacher" => "teacher_classs_management"
];

foreach ($databases as $role => $database) {
    $conn = new mysqli("localhost", "root", "", $database);

    if ($conn->connect_error) {
        echo "$role Database: CONNECTION FAILED<br>";
    } else {
        echo "$role Database: CONNECTION SUCCESSFUL<br>";
        $conn->close();
    }
}
?>
