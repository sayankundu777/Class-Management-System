<?php
session_start();
require_once __DIR__ . "/../db.php";

// Student accounts created by Admin are stored in class_management.students.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: student_login.html");
    exit;
}

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

if ($email === "" || $password === "") {
    header("Location: student_login.html?error=empty");
    exit;
}

$stmt = $conn->prepare(
    "SELECT id, student_name, email, password
     FROM students
     WHERE email = ?
     LIMIT 1"
);

if (!$stmt) {
    error_log("Student login prepare failed: " . $conn->error);
    http_response_code(500);
    exit("Login service is temporarily unavailable. Please contact the administrator.");
}

$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();

if (!$student) {
    $stmt->close();
    $conn->close();
    header("Location: student_login.html?error=invalid");
    exit;
}

$stored = (string)$student["password"];
$valid = password_verify($password, $stored);

// Support older accounts that may still contain a plain-text password.
// Upgrade the stored value to a secure hash immediately after successful login.
if (!$valid && $stored !== "" && hash_equals($stored, $password)) {
    $valid = true;
    $newHash = password_hash($password, PASSWORD_DEFAULT);
    $upgrade = $conn->prepare("UPDATE students SET password=? WHERE id=?");
    if ($upgrade) {
        $upgrade->bind_param("si", $newHash, $student["id"]);
        $upgrade->execute();
        $upgrade->close();
    }
}

$stmt->close();

if (!$valid) {
    $conn->close();
    header("Location: student_login.html?error=invalid");
    exit;
}

session_regenerate_id(true);
$_SESSION["student_id"] = (int)$student["id"];
$_SESSION["student_name"] = $student["student_name"];
$_SESSION["student_email"] = $student["email"];

$conn->close();
header("Location: student_dashboard.php");
exit;
?>
