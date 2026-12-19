
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

require_once 'admin_db.php';

$adminName = $_SESSION["admin_name"] ?? "Admin";

function getCountSafe($db, $table) {
    $allowed = ["users", "students", "teachers", "classes", "assignments", "subjects"];
    if (!in_array($table, $allowed, true) || !($db instanceof mysqli)) {
        return 0;
    }
    try {
        $result = $db->query("SELECT COUNT(*) AS total FROM `$table`");
        return $result ? (int)$result->fetch_assoc()["total"] : 0;
    } catch (Throwable $e) {
        error_log("Admin dashboard count ($table): " . $e->getMessage());
        return 0;
    }
}

/* Count each module from the database that owns its records. */
$totalUsers = getCountSafe($adminConn, "users");
$totalStudents = getCountSafe($studentConn, "students");
$totalTeachers = getCountSafe($teacherConn, "teachers");
$totalClasses = getCountSafe($teacherConn, "classes");
$totalSubjects = getCountSafe($teacherConn, "subjects");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | EduKernel</title>

    <link rel="stylesheet" href="../css/style.css">

    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body class="admin-portal teacher-dashboard-page">

<div class="teacher-dashboard">

    <!-- HEADER -->
    <header class="dashboard-header">

        <div class="dashboard-brand">
            <i class="fa-solid fa-graduation-cap"></i>
            <span>Class Management System</span>
        </div>

        <div class="dashboard-page-title">
            Admin Dashboard
        </div>

        <div class="dashboard-header-right">

            <button class="dashboard-icon-button"
                    id="notificationButton"
                    type="button">
                <i class="fa-regular fa-bell"></i>
                <span class="notification-dot"></span>
            </button>

            <button class="teacher-profile-button"
                    id="teacherProfileButton"
                    type="button">

                <span class="teacher-avatar">
                    <i class="fa-solid fa-user-shield"></i>
                </span>

                <span class="teacher-profile-text">
                    <strong><?= htmlspecialchars($adminName) ?></strong>
                    <small>Administrator</small>
                </span>

                <i class="fa-solid fa-chevron-down profile-chevron"></i>
            </button>

            <div class="teacher-profile-dropdown"
                 id="teacherProfileDropdown">

                <a href="profile.php">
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

                <a href="admin_dashboard.php"
                   class="dashboard-nav-link active">
                    <i class="fa-solid fa-house"></i>
                    <span>Dashboard</span>
                </a>

                <a href="manage_students.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-users"></i>
                    <span>Students</span>
                </a>

                <a href="manage_teachers.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-chalkboard-teacher"></i>
                    <span>Teachers</span>
                </a>

                <a href="manage_login_credentials.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-key"></i>
                    <span>Login Credentials</span>
                </a>

                <a href="manage_notices.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-bullhorn"></i>
                    <span>Notices</span>
                </a>

                <a href="manage_classes.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-book-open"></i>
                    <span>Classes</span>
                </a>

                <a href="manage_subjects.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-book"></i>
                    <span>Subjects</span>
                </a>

                <a href="manage_attendance.php" class="dashboard-nav-link">
                    <i class="fa-regular fa-calendar-check"></i>
                    <span>Attendance</span>
                </a>

                <a href="settings.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-gear"></i>
                    <span>Settings</span>
                </a>

            </nav>

            <a href="logout.php"
               class="dashboard-nav-link dashboard-logout">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>

        </aside>


        <!-- MAIN CONTENT -->
        <main class="dashboard-main">

            <section class="dashboard-welcome">

                <h1>
                    Welcome Back, <?= htmlspecialchars($adminName) ?>!
                </h1>

                <p>
                    Manage students, teachers and academic activities
                    from one place.
                </p>

            </section>


            <!-- SUMMARY CARDS -->
            <section class="dashboard-cards">

                <div class="dashboard-summary-card card-classes">
                    <div class="summary-icon">
                        <i class="fa-solid fa-users"></i>
                    </div>

                    <h3>TOTAL STUDENTS</h3>

                    <div class="summary-value">
                        <?= $totalStudents ?>
                        <i class="fa-solid fa-arrow-right"></i>
                    </div>

                    <p>Registered students</p>
                </div>


                <div class="dashboard-summary-card card-attendance">
                    <div class="summary-icon">
                        <i class="fa-solid fa-chalkboard-teacher"></i>
                    </div>

                    <h3>TOTAL TEACHERS</h3>

                    <div class="summary-value">
                        <?= $totalTeachers ?>
                        <i class="fa-solid fa-arrow-right"></i>
                    </div>

                    <p>Registered teachers</p>
                </div>


                <div class="dashboard-summary-card card-grades">
                    <div class="summary-icon">
                        <i class="fa-solid fa-school"></i>
                    </div>

                    <h3>TOTAL CLASSES</h3>

                    <div class="summary-value">
                        <?= $totalClasses ?>
                        <i class="fa-solid fa-arrow-right"></i>
                    </div>

                    <p>Available classes</p>
                </div>


                <div class="dashboard-summary-card card-classes">
                    <div class="summary-icon">
                        <i class="fa-solid fa-book-open"></i>
                    </div>

                    <h3>TOTAL SUBJECTS</h3>

                    <div class="summary-value">
                        <?= $totalSubjects ?>
                        <i class="fa-solid fa-arrow-right"></i>
                    </div>

                    <p>Available subjects</p>
                </div>


                <div class="dashboard-summary-card card-attendance">
                    <div class="summary-icon">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>

                    <h3>ADMIN DB USERS</h3>

                    <div class="summary-value">
                        <?= $totalUsers ?>
                        <i class="fa-solid fa-arrow-right"></i>
                    </div>

                    <p>Admin database users</p>
                </div>

            </section>

        </main>


        <!-- RIGHT SIDE ILLUSTRATION -->
        <aside class="dashboard-illustration">

            <div class="teacher-illustration-background"></div>

            <img src="../student/image-removebg-preview.png"
                 alt="Dashboard Illustration">

        </aside>

    </div>


    <!-- FOOTER -->
    <footer class="dashboard-footer">

        <span>© 2026 EduKernel Class Management System</span>

        <span class="dashboard-online-status">
            <span class="online-dot"></span>
            System Online
        </span>

    </footer>

</div>

<script src="../js/script.js"></script>

</body>
</html>
