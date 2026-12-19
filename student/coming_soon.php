<?php
session_start();

if (!isset($_SESSION["student_id"])) {
    header("Location: student_login.html");
    exit();
}

$pages = [
    "my_classes.php" => "My Classes",
    "student_attendance.php" => "My Attendance",
    "assignments.php" => "My Assignments",
    "student_grades.php" => "Grades & Results",
    "student_notices.php" => "Notices & Updates",
    "student_profile.php" => "My Profile"
];

$currentFile = basename($_SERVER["PHP_SELF"]);
$pageTitle = $pages[$currentFile] ?? "Student Module";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coming Soon | <?= htmlspecialchars($pageTitle) ?></title>

    <link rel="stylesheet" href="/CMS2/css/style.css?v=3">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body class="student-portal coming-soon-page">

    <div class="coming-bubble bubble-one"></div>
    <div class="coming-bubble bubble-two"></div>
    <div class="coming-bubble bubble-three"></div>

    <main class="coming-soon-card">

        <div class="coming-icon">
            <i class="fa-solid fa-rocket"></i>
        </div>

        <span class="coming-label">SOMETHING EXCITING IS COMING</span>

        <h1>COMING <span>SOON!</span></h1>

        <div class="coming-divider"></div>

        <h2><?= htmlspecialchars($pageTitle) ?></h2>

        <p>
            We're working hard to bring you something amazing!
            This section is currently under development.
            Stay tuned for an exciting experience.
        </p>

        <div class="coming-features">
            <span><i class="fa-solid fa-code"></i> Under Development</span>
            <span><i class="fa-solid fa-star"></i> Coming Soon</span>
        </div>

        <a href="student_dashboard.php" class="coming-home-button">
            <i class="fa-solid fa-arrow-left"></i>
            Back to Dashboard
        </a>

        <div class="coming-footer">
            <i class="fa-solid fa-graduation-cap"></i>
            Class Management System
        </div>

    </main>

</body>

</html>