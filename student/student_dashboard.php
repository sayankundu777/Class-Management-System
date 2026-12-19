<?php
session_start();
require_once "../db.php";

// Check whether student is logged in
if (!isset($_SESSION["student_id"])) {
    header("Location: student_login.html");
    exit();
}

$studentId = (int) $_SESSION["student_id"];

// Fetch student details
$stmt = $conn->prepare(
    "SELECT student_name, email, roll_no, semester, section, profile_picture
     FROM students
     WHERE id = ?"
);
$stmt->bind_param("i", $studentId);
$stmt->execute();

$result = $stmt->get_result();
$student = $result->fetch_assoc();
$stmt->close();

// If student does not exist
if (!$student) {
    session_destroy();
    header("Location: student_login.html");
    exit();
}

$studentName = $student["student_name"];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard | Class Management System</title>

    <!-- Shared CSS -->
    <link rel="stylesheet" href="../css/style.css">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body class="student-portal teacher-dashboard-page">

    <div class="teacher-dashboard">

        <?php
        $pageTitle = "Student Dashboard";
        include "student_header.php";
        ?>


        <!-- MAIN LAYOUT -->
        <div class="dashboard-layout">

            <!-- SIDEBAR -->
            <aside class="dashboard-sidebar">

                <nav class="dashboard-navigation">

                    <a href="student_dashboard.php" class="dashboard-nav-link active">

                        <i class="fa-solid fa-house"></i>
                        <span>Dashboard</span>
                    </a>

                    <a href="my_classes.php" class="dashboard-nav-link">

                        <i class="fa-solid fa-book-open"></i>
                        <span>My Classes</span>
                    </a>

                    <a href="student_attendance.php" class="dashboard-nav-link">

                        <i class="fa-regular fa-calendar-check"></i>
                        <span>Attendance</span>
                    </a>

                    <a href="assignments.php" class="dashboard-nav-link">

                        <i class="fa-solid fa-file-lines"></i>
                        <span>Assignments &amp; Notes</span>
                    </a>

                    <a href="student_grades.php" class="dashboard-nav-link">

                        <i class="fa-solid fa-chart-column"></i>
                        <span>Grades</span>
                    </a>

                    <a href="student_notices.php" class="dashboard-nav-link">

                        <i class="fa-regular fa-bell"></i>
                        <span>Notice</span>
                    </a>

                    <a href="student_profile.php" class="dashboard-nav-link">

                        <i class="fa-regular fa-user"></i>
                        <span>Profile</span>
                    </a>

                </nav>

                <a href="logout.php" class="dashboard-nav-link dashboard-logout">

                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Logout</span>
                </a>

            </aside>


            <!-- DASHBOARD CONTENT -->
            <main class="dashboard-main">

                <!-- WELCOME SECTION -->
                <section class="dashboard-welcome">

                    <div class="welcome-text">

                        <h1>
                            Welcome Back,
                            <?= htmlspecialchars($studentName) ?>!
                        </h1>

                        <p>
                            Here's what's happening with your studies today.
                        </p>

                        <p>
                            Roll No:
                            <?= htmlspecialchars($student["roll_no"]) ?>

                            &nbsp; | &nbsp;

                            Semester:
                            <?= htmlspecialchars($student["semester"]) ?>

                            &nbsp; | &nbsp;

                            Section:
                            <?= htmlspecialchars($student["section"]) ?>
                        </p>

                    </div>

                </section>


                <!-- SUMMARY CARDS -->
                <section class="dashboard-cards">

                    <a href="my_classes.php" class="dashboard-summary-card card-classes">

                        <div class="summary-icon">
                            <i class="fa-solid fa-book-open"></i>
                        </div>

                        <h3>MY CLASSES</h3>

                        <p>View your enrolled classes and subjects</p>

                    </a>


                    <a href="student_attendance.php" class="dashboard-summary-card card-attendance">

                        <div class="summary-icon">
                            <i class="fa-regular fa-calendar-check"></i>
                        </div>

                        <h3>ATTENDANCE</h3>

                        <p>Check your attendance records</p>

                    </a>


                    <a href="assignments.php" class="dashboard-summary-card card-grades">

                        <div class="summary-icon">
                            <i class="fa-solid fa-file-lines"></i>
                        </div>

                        <h3>ASSIGNMENTS &amp; NOTES</h3>

                        <p>Read assignment instructions and study-note details</p>

                    </a>


                    <a href="student_notices.php" class="dashboard-summary-card card-notice">

                        <div class="summary-icon">
                            <i class="fa-regular fa-bell"></i>
                        </div>

                        <h3>NOTICE</h3>

                        <p>View latest notices and updates</p>

                    </a>

                </section>

            </main>


            <!-- STUDENT ILLUSTRATION -->
            <aside class="dashboard-illustration">

                <div class="teacher-illustration-background"></div>

                <img src="image-removebg-preview.png" alt="Student illustration" height="100px" width="100px">

            </aside>

        </div>


        <!-- FOOTER -->
        <footer class="dashboard-footer">

            <span>
                © <?= date("Y") ?> Class Management System
            </span>

            <span class="dashboard-online-status">
                <span class="online-dot"></span>
                Online
            </span>

        </footer>

    </div>

    <script src="../js/script.js"></script>

</body>

</html>