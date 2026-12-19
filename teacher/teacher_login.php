<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: teacher_login.html");
    exit;
}

$loginId = trim($_POST["loginId"] ?? "");
$password = $_POST["password"] ?? "";

if ($loginId === "" || $password === "") {
    header("Location: teacher_login.html?error=empty");
    exit;
}

// Keep both Teacher account sources active.
// New Admin-created accounts: teacher_classs_management.
// Older/legacy accounts: class_management.
$databases = [
    "teacher_classs_management",
    "class_management"
];

$matchedTeacher = null;
$matchedDatabase = null;

foreach ($databases as $databaseName) {
    $db = new mysqli("localhost", "root", "", $databaseName);
    if ($db->connect_error) {
        error_log("Teacher login DB connection failed ($databaseName): " . $db->connect_error);
        continue;
    }
    $db->set_charset("utf8mb4");

    $stmt = $db->prepare(
        "SELECT id, full_name, email, employee_id, password
         FROM teachers
         WHERE email = ? OR employee_id = ?
         LIMIT 1"
    );

    if (!$stmt) {
        error_log("Teacher login prepare failed ($databaseName): " . $db->error);
        $db->close();
        continue;
    }

    $stmt->bind_param("ss", $loginId, $loginId);
    $stmt->execute();
    $teacher = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($teacher) {
        $stored = (string)$teacher["password"];
        $valid = password_verify($password, $stored);

        // Upgrade any legacy plain-text password after a successful match.
        if (!$valid && $stored !== "" && hash_equals($stored, $password)) {
            $valid = true;
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $upgrade = $db->prepare("UPDATE teachers SET password=? WHERE id=?");
            if ($upgrade) {
                $upgrade->bind_param("si", $newHash, $teacher["id"]);
                $upgrade->execute();
                $upgrade->close();
            }
        }

        if ($valid) {
            $matchedTeacher = $teacher;
            $matchedDatabase = $databaseName;
            $db->close();
            break;
        }
    }

    $db->close();
}

if (!$matchedTeacher) {
    header("Location: teacher_login.html?error=invalid");
    exit;
}

session_regenerate_id(true);
$_SESSION["teacher_id"] = (int)$matchedTeacher["id"];
$_SESSION["teacher_name"] = $matchedTeacher["full_name"];
$_SESSION["teacher_email"] = $matchedTeacher["email"];
$_SESSION["teacher_db_source"] = $matchedDatabase;

header("Location: teacher_dashboard.php");
exit;
?>
