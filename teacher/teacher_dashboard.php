<?php
session_start();
require_once "../teacher_db.php";
if (!isset($_SESSION["teacher_id"])) {
    header("Location: teacher/teacher_login.html");
    exit;
}

$teacherId = (int) $_SESSION["teacher_id"];

/* Fetch teacher details */
$stmt = $conn->prepare(
    "SELECT full_name, email, employee_id, department
     FROM teachers
     WHERE id = ?"
);

$stmt->bind_param("i", $teacherId);
$stmt->execute();

$result = $stmt->get_result();
$teacher = $result->fetch_assoc();
$stmt->close();

if (!$teacher) {
    session_destroy();
    header("Location: teacher/teacher_login.html");
    exit;
}

$teacherName = $teacher["full_name"];

/*
$myClasses = 5;
$attendance = 3;
$grades = 2;
$notices = 4;8*/
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Teacher Dashboard | Class Management System</title>

    <link rel="stylesheet" href="../css/style.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body class="teacher-dashboard-page">

<div class="teacher-dashboard">

    <!-- HEADER -->
    <header class="dashboard-header">

        <div class="dashboard-brand">
            <i class="fa-solid fa-graduation-cap"></i>
            <span>Class Management System</span>
        </div>

        <div class="dashboard-page-title">
            Teacher Dashboard
        </div>

        <div class="dashboard-header-right">

            <button class="dashboard-icon-button"
                    id="notificationButton"
                    type="button"
                    aria-label="Notifications">

                <i class="fa-regular fa-bell"></i>
                <span class="notification-dot"></span>
            </button>

            <button class="teacher-profile-button"
                    id="teacherProfileButton"
                    type="button">

              <span class="teacher-avatar">

    <?php if (!empty($teacher["profile_picture"])): ?>

        <img src="../<?= e($teacher["profile_picture"]) ?>"
            alt="Teacher Profile"
            class="header-student-picture">

    <?php else: ?>

        <i class="fa-solid fa-user"></i>

    <?php endif; ?>

</span>

                <span class="teacher-profile-text">
                    <strong>
                        <?= htmlspecialchars($teacherName) ?>
                    </strong>

                    <small>Teacher</small>
                </span>

                <i class="fa-solid fa-chevron-down profile-chevron"></i>
            </button>

            <div class="teacher-profile-dropdown"
                 id="teacherProfileDropdown">

                <a href="teacher_profile.php">
                    <i class="fa-regular fa-user"></i>
                    My Profile
                </a>

                <a href="logout.php">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Logout
                </a>

            </div>

        </div>

    </header>


    <!-- MAIN LAYOUT -->
    <div class="dashboard-layout">

        <!-- SIDEBAR -->
        <aside class="dashboard-sidebar">

            <nav class="dashboard-navigation">

                <a href="teacher_dashboard.php"
                   class="dashboard-nav-link active">

                    <i class="fa-solid fa-house"></i>
                    <span>Dashboard</span>
                </a>

                <a href="my_classes.php"
                   class="dashboard-nav-link">

                    <i class="fa-solid fa-book-open"></i>
                    <span>My Classes</span>
                </a>

                <a href="students.php"
                   class="dashboard-nav-link">

                    <i class="fa-solid fa-users"></i>
                    <span>Students</span>
                </a>
                <a href="assignments_notes.php" class="dashboard-nav-link">

                <i class="fa-solid fa-file-lines"></i>
                <span>Assignments & Notes</span>
</a>
                <a href="attendance.php"
                   class="dashboard-nav-link">

                    <i class="fa-regular fa-calendar-check"></i>
                    <span>Attendance</span>
                </a>

                <a href="grades.php"
                   class="dashboard-nav-link">

                    <i class="fa-solid fa-chart-column"></i>
                    <span>Grades</span>
                </a>

                <a href="notice.php"
                   class="dashboard-nav-link">

                    <i class="fa-regular fa-bell"></i>
                    <span>Notice</span>
                </a>

                <a href="teacher_profile.php"
                   class="dashboard-nav-link">

                    <i class="fa-regular fa-user"></i>
                    <span>Profile</span>
                </a>

            </nav>

            <a href="logout.php"
               class="dashboard-nav-link dashboard-logout">

                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>

        </aside>


        <!-- DASHBOARD CONTENT -->
        <main class="dashboard-main">

            <section class="dashboard-welcome">

                <div class="welcome-text">
                    <h1>
                        Welcome Back,
                        <?= htmlspecialchars($teacherName) ?>!
                    </h1>

                    <p>
                        Here's what's happening with your classes today.
                    </p>
                </div>

            </section>


            <!-- SUMMARY CARDS -->
            <section class="dashboard-cards">

                <a href="my_classes.php"
                   class="dashboard-summary-card card-classes">

                    <div class="summary-icon">
                        <i class="fa-solid fa-book-open"></i>
                    </div>

                    <h3>MY CLASSES</h3>

                   <!-- <div class="summary-value">
                        <?= $myClasses ?>

                        <i class="fa-solid fa-arrow-right"></i>
                    </div>-->

                    <p>View and manage your classes</p>

                </a>


                <a href="attendance.php"
                   class="dashboard-summary-card card-attendance">

                    <div class="summary-icon">
                        <i class="fa-regular fa-calendar-check"></i>
                    </div>

                    <h3>ATTENDANCE</h3>
                <!--
                    <div class="summary-value">
                        <?= $attendance ?>

                        <i class="fa-solid fa-arrow-right"></i>
                    </div>-->

                    <p>Take attendance for your classes</p>

                </a>


                <a href="grades.php"
                   class="dashboard-summary-card card-grades">

                    <div class="summary-icon">
                        <i class="fa-solid fa-chart-column"></i>
                    </div>

                    <h3>GRADES</h3>
                <!--
                    <div class="summary-value">
                        <?= $grades ?>

                        <i class="fa-solid fa-arrow-right"></i>
                    </div>
                -->
                    <p>Manage and update grades</p>

                </a>


                <a href="notice.php"
                   class="dashboard-summary-card card-notice">

                    <div class="summary-icon">
                        <i class="fa-regular fa-bell"></i>
                    </div>

                    <h3>NOTICE</h3>
                    <!--
                    <div class="summary-value">
                        <?= $notices ?>

                        <i class="fa-solid fa-arrow-right"></i>
                    </div>
-->
                    <p>View latest notices</p>

                </a>

            </section>

        </main>


        <!-- TEACHER ILLUSTRATION -->
        <aside class="dashboard-illustration">

            <div class="teacher-illustration-background"></div>

            <img
                src="https://cdn-icons-png.flaticon.com/512/1995/1995574.png"
                alt="Teacher illustration">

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