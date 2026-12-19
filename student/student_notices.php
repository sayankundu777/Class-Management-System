<?php
session_start();
require_once "../db.php";

if (!isset($_SESSION["student_id"])) {
    header("Location: student_login.html");
    exit();
}

$studentId = (int) $_SESSION["student_id"];

$studentStmt = $conn->prepare(
    "SELECT student_name, email, roll_no, semester, section, profile_picture
     FROM students WHERE id = ? LIMIT 1"
);

$studentStmt->bind_param("i", $studentId);
$studentStmt->execute();

$student = $studentStmt->get_result()->fetch_assoc();
$studentStmt->close();

if (!$student) {
    session_destroy();
    header("Location: student_login.html");
    exit();
}

$notices = [];
$noticeError = "";

$noticeSql = "
    SELECT
        n.id,
        n.title,
        n.description,
        n.created_at,
        COALESCE(t.full_name, 'Academic Administration') AS author_name
    FROM notices n
    LEFT JOIN teachers t ON t.id = n.teacher_id
    ORDER BY n.created_at DESC, n.id DESC
";

try {
    $noticeResult = $conn->query($noticeSql);

    if ($noticeResult) {
        while ($row = $noticeResult->fetch_assoc()) {
            $notices[] = $row;
        }

        $noticeResult->free();
    }

} catch (Throwable $e) {

    error_log("Student notices query failed: " . $e->getMessage());

    $noticeError = "Notices could not be loaded right now. Please try again later.";
}

// Admin-published notices for students (stored separately from teacher notices).
try {
    $adminNoticeResult = $conn->query("SELECT id, title, message AS description, created_at, 'Academic Administration' AS author_name FROM admin_student_notices WHERE status = 'Active' ORDER BY created_at DESC, id DESC");
    if ($adminNoticeResult) {
        while ($adminNotice = $adminNoticeResult->fetch_assoc()) {
            $notices[] = $adminNotice;
        }
        $adminNoticeResult->free();
    }
} catch (Throwable $e) {
    // Older databases may not have the admin notice table until Admin opens Manage Notices.
    error_log("Admin student notices query failed: " . $e->getMessage());
}

$totalNotices = count($notices);

$calendarNoticeDates = [];

foreach ($notices as $notice) {
    if (!empty($notice["created_at"])) {
        $calendarNoticeDates[] = date(
            "Y-m-d",
            strtotime($notice["created_at"])
        );
    }
}

$studentName = $student["student_name"] ?? "Student";
$pageTitle = "Notice";
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Notice | Class Management System</title>

    <link rel="stylesheet" href="../css/style.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

</head>

<body class="student-portal teacher-dashboard-page notice-page">

    <div class="teacher-dashboard">

        <?php include "student_header.php"; ?>

        <div class="dashboard-layout notice-dashboard-layout">

            <!-- SIDEBAR -->

            <aside class="dashboard-sidebar">

                <nav class="dashboard-navigation">

                    <a href="student_dashboard.php" class="dashboard-nav-link">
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
                        <span>Assignments</span>
                    </a>

                    <a href="student_grades.php" class="dashboard-nav-link">
                        <i class="fa-solid fa-chart-column"></i>
                        <span>Grades</span>
                    </a>

                    <a href="student_notices.php" class="dashboard-nav-link active" aria-current="page">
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

            <!-- MAIN CONTENT -->

            <main class="dashboard-main notice-main">

                <section class="dashboard-welcome notice-welcome">

                    <div>
                        <h1>Notice &amp; Announcements</h1>

                        <p>
                            Stay updated with the latest academic announcements.
                        </p>
                    </div>

                    <label class="notice-search" for="searchInput">

                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>

                        <input type="search" id="searchInput" placeholder="Search notices..." autocomplete="off">

                    </label>

                </section>

                <?php if ($noticeError !== ""): ?>

                    <div class="notice-alert" role="alert">

                        <?= htmlspecialchars(
                            $noticeError,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>

                    </div>

                <?php endif; ?>

                <!-- NOTICE STATISTICS -->

                <section class="notice-stats" aria-label="Notice summary">

                    <article class="notice-stat-card">

                        <span class="notice-stat-icon notice-stat-blue">
                            <i class="fa-solid fa-bullhorn"></i>
                        </span>

                        <div>
                            <strong id="totalNoticeCount">
                                <?= $totalNotices ?>
                            </strong>

                            <small>Total Notices</small>
                        </div>

                    </article>

                    <article class="notice-stat-card">

                        <span class="notice-stat-icon notice-stat-orange">
                            <i class="fa-regular fa-envelope"></i>
                        </span>

                        <div>
                            <strong id="unreadNoticeCount">
                                <?= $totalNotices ?>
                            </strong>

                            <small>Unread Notices</small>
                        </div>

                    </article>

                </section>

                <!-- NOTICE CONTENT -->

                <div class="notice-content-grid">

                    <!-- CALENDAR -->

                    <section class="notice-panel notice-calendar-panel">

                        <div class="notice-panel-heading">

                            <div>
                                <h2>Notice Calendar</h2>

                                <p>
                                    Dates with published notices are marked
                                </p>
                            </div>

                            <div class="notice-month-controls">

                                <button type="button" id="prevNoticeMonth" aria-label="Previous month">
                                    <i class="fa-solid fa-chevron-left"></i>
                                </button>

                                <button type="button" id="nextNoticeMonth" aria-label="Next month">
                                    <i class="fa-solid fa-chevron-right"></i>
                                </button>

                            </div>

                        </div>

                        <h3 class="notice-month-title" id="noticeMonthTitle"></h3>

                        <div class="notice-calendar-grid" id="noticeCalendarGrid" aria-label="Calendar"></div>

                        <div class="notice-calendar-legend">

                            <span>
                                <i></i>
                                Notice published
                            </span>

                            <button type="button" id="clearDateFilter">
                                Clear date
                            </button>

                        </div>

                        <div class="notice-upcoming-heading">
                            Published this month
                        </div>

                        <div id="noticeMonthEvents" class="notice-month-events"></div>

                    </section>

                    <!-- NOTICE LIST -->

                    <section class="notice-panel notice-feed-panel">

                        <div class="notice-panel-heading notice-feed-heading">

                            <div>
                                <h2>Latest Notices</h2>

                                <p>
                                    Official updates from your institution
                                </p>
                            </div>

                            <div class="notice-filter-tabs" role="group" aria-label="Filter notices">

                                <button type="button" class="active" data-notice-filter="all" aria-pressed="true">
                                    All
                                </button>

                                <button type="button" data-notice-filter="unread" aria-pressed="false">
                                    Unread
                                </button>

                                <button type="button" data-notice-filter="read" aria-pressed="false">
                                    Read
                                </button>

                            </div>

                        </div>

                        <p class="notice-date-filter-status" id="noticeDateFilterStatus" aria-live="polite">
                            Showing all notices
                        </p>

                        <div class="notice-list" id="noticeList">

                            <?php foreach ($notices as $notice):

                                $noticeDate = !empty($notice["created_at"])
                                    ? strtotime($notice["created_at"])
                                    : false;

                                $dateKey = $noticeDate
                                    ? date("Y-m-d", $noticeDate)
                                    : "";

                                ?>

                                <article class="notice-item" data-notice-id="<?= (int) $notice["id"] ?>" data-notice-date="<?= htmlspecialchars(
                                       $dateKey,
                                       ENT_QUOTES,
                                       "UTF-8"
                                   ) ?>">

                                    <div class="notice-item-top">

                                        <span class="notice-general-tag">
                                            GENERAL
                                        </span>

                                        <time datetime="<?= htmlspecialchars(
                                            $dateKey,
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>">

                                            <?= $noticeDate
                                                ? date("d M Y", $noticeDate)
                                                : "Date unavailable" ?>

                                        </time>

                                    </div>

                                    <h3>
                                        <?= htmlspecialchars(
                                            $notice["title"] ?? "Untitled notice",
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>
                                    </h3>

                                    <p class="notice-item-description">

                                        <?= nl2br(
                                            htmlspecialchars(
                                                $notice["description"] ?? "",
                                                ENT_QUOTES,
                                                "UTF-8"
                                            )
                                        ) ?>

                                    </p>

                                    <div class="notice-item-footer">

                                        <span>
                                            <i class="fa-regular fa-user"></i>

                                            <?= htmlspecialchars(
                                                $notice["author_name"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </span>

                                        <button type="button" class="notice-read-button" data-read-toggle>
                                            Mark as read
                                        </button>

                                    </div>

                                </article>

                            <?php endforeach; ?>

                            <?php if (!$notices && $noticeError === ""): ?>

                                <div class="notice-empty-state notice-empty-server">

                                    <i class="fa-regular fa-folder-open"></i>

                                    <strong>No notices yet</strong>

                                    <span>
                                        New announcements will appear here
                                        when they are published.
                                    </span>

                                </div>

                            <?php endif; ?>

                        </div>

                        <div class="notice-empty-state" id="noticeEmptyState" hidden>

                            <i class="fa-solid fa-magnifying-glass"></i>

                            <strong>No matching notices</strong>

                            <span>
                                Try another search or clear the selected
                                date/filter.
                            </span>

                        </div>

                    </section>

                </div>

            </main>

        </div>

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

    <script>

        window.studentNoticeConfig = {

            dates: <?= json_encode(
                array_values(array_unique($calendarNoticeDates)),
                JSON_HEX_TAG |
                JSON_HEX_APOS |
                JSON_HEX_AMP |
                JSON_HEX_QUOT
            ) ?>,

            storageKey: "cms_student_read_notices_<?= $studentId ?>"

        };

    </script>

    <script src="../js/script.js"></script>

</body>

</html>