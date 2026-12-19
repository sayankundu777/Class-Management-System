<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

require_once __DIR__ . '/admin_db.php';

$adminName = $_SESSION['admin_name'] ?? 'Admin';

function attEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function attDateValid($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

function attRedirect($message, $type = 'success') {
    header("Location: manage_attendance.php?msg=" . urlencode($message) . "&type=" . urlencode($type));
    exit;
}

if (empty($_SESSION['attendance_csrf'])) {
    $_SESSION['attendance_csrf'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['attendance_csrf'];
$today = date('Y-m-d');
$errorMessage = '';

/* =====================================================
   POST ACTIONS: MARK / EDIT / REMOVE
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($csrf, $_POST['csrf_token'] ?? '')) {
        attRedirect('Security token invalid. Please try again.', 'error');
    }

    $action = $_POST['action'] ?? '';
    $type = $_POST['type'] ?? '';

    /* STUDENT: MARK ATTENDANCE */
    if ($action === 'mark_student' && $type === 'student') {

        $studentId = (int)($_POST['student_id'] ?? 0);
        $classId = (int)($_POST['class_id'] ?? 0);
        $date = $_POST['attendance_date'] ?? $today;
        $status = $_POST['status'] ?? '';

        if ($studentId < 1 || $classId < 1 || !attDateValid($date) ||
            !in_array($status, ['Present', 'Absent', 'Late'], true)) {
            attRedirect('Student attendance information is invalid.', 'error');
        }

        // Confirm student and class enrollment exists.
        $check = $studentConn->prepare(
            "SELECT e.id
             FROM enrollments e
             INNER JOIN students s ON s.id = e.student_id
             INNER JOIN classes c ON c.id = e.class_id
             WHERE e.student_id = ? AND e.class_id = ?
             LIMIT 1"
        );

        if (!$check) {
            attRedirect('Unable to verify student enrollment.', 'error');
        }

        $check->bind_param("ii", $studentId, $classId);
        $check->execute();
        $validEnrollment = $check->get_result()->num_rows > 0;
        $check->close();

        if (!$validEnrollment) {
            attRedirect('This student is not enrolled in the selected class.', 'error');
        }

        $stmt = $studentConn->prepare(
            "INSERT INTO attendance (student_id, class_id, attendance_date, status)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status)"
        );

        if (!$stmt) {
            attRedirect('Unable to save student attendance.', 'error');
        }

        $stmt->bind_param("iiss", $studentId, $classId, $date, $status);
        $ok = $stmt->execute();
        $stmt->close();

        attRedirect($ok ? 'Student attendance saved successfully.' : 'Could not save student attendance.', $ok ? 'success' : 'error');
    }

    /* TEACHER: MARK ATTENDANCE */
    if ($action === 'mark_teacher' && $type === 'teacher') {

        $teacherId = (int)($_POST['teacher_id'] ?? 0);
        $date = $_POST['attendance_date'] ?? $today;
        $status = $_POST['status'] ?? '';
        $remarks = trim($_POST['remarks'] ?? '');

        if ($teacherId < 1 || !attDateValid($date) ||
            !in_array($status, ['Present', 'Absent', 'Late'], true)) {
            attRedirect('Teacher attendance information is invalid.', 'error');
        }

        $check = $teacherConn->prepare("SELECT id FROM teachers WHERE id = ? LIMIT 1");
        $check->bind_param("i", $teacherId);
        $check->execute();
        $teacherExists = $check->get_result()->num_rows > 0;
        $check->close();

        if (!$teacherExists) {
            attRedirect('Teacher not found.', 'error');
        }

        $stmt = $teacherConn->prepare(
            "INSERT INTO teacher_attendance
                (teacher_id, attendance_date, status, remarks, is_sample)
             VALUES (?, ?, ?, ?, 0)
             ON DUPLICATE KEY UPDATE
                status = VALUES(status),
                remarks = VALUES(remarks),
                is_sample = 0"
        );

        if (!$stmt) {
            attRedirect('Unable to save teacher attendance.', 'error');
        }

        $stmt->bind_param("isss", $teacherId, $date, $status, $remarks);
        $ok = $stmt->execute();
        $stmt->close();

        attRedirect($ok ? 'Teacher attendance saved successfully.' : 'Could not save teacher attendance.', $ok ? 'success' : 'error');
    }

    /* EDIT EXISTING ATTENDANCE */
    if ($action === 'edit' && in_array($type, ['student', 'teacher'], true)) {

        $recordId = (int)($_POST['record_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        $date = $_POST['attendance_date'] ?? $today;

        if ($recordId < 1 || !attDateValid($date) ||
            !in_array($status, ['Present', 'Absent', 'Late'], true)) {
            attRedirect('Edit information is invalid.', 'error');
        }

        if ($type === 'student') {
            $stmt = $studentConn->prepare(
                "UPDATE attendance SET status = ?, attendance_date = ? WHERE id = ?"
            );
        } else {
            $stmt = $teacherConn->prepare(
                "UPDATE teacher_attendance
                 SET status = ?, attendance_date = ?, is_sample = 0
                 WHERE id = ? AND is_sample = 0"
            );
        }

        if (!$stmt) {
            attRedirect('Unable to update attendance.', 'error');
        }

        $stmt->bind_param("ssi", $status, $date, $recordId);
        $ok = $stmt->execute();
        $stmt->close();

        attRedirect($ok ? ucfirst($type) . ' attendance updated.' : 'Attendance update failed.', $ok ? 'success' : 'error');
    }

    /* REMOVE ATTENDANCE RECORD */
    if ($action === 'remove' && in_array($type, ['student', 'teacher'], true)) {

        $recordId = (int)($_POST['record_id'] ?? 0);

        if ($recordId < 1) {
            attRedirect('Invalid attendance record.', 'error');
        }

        if ($type === 'student') {
            $stmt = $studentConn->prepare("DELETE FROM attendance WHERE id = ?");
        } else {
            $stmt = $teacherConn->prepare(
                "DELETE FROM teacher_attendance WHERE id = ? AND is_sample = 0"
            );
        }

        if (!$stmt) {
            attRedirect('Unable to remove attendance record.', 'error');
        }

        $stmt->bind_param("i", $recordId);
        $ok = $stmt->execute();
        $stmt->close();

        attRedirect($ok ? ucfirst($type) . ' attendance removed.' : 'Could not remove attendance.', $ok ? 'success' : 'error');
    }
}

/* =====================================================
   STUDENT DATABASE: class_management
===================================================== */

$studentRows = [];
$studentHistory = [];
$studentClasses = [];
$studentStats = ['total' => 0, 'present' => 0, 'absent' => 0, 'late' => 0];
$studentChart = [];

if (isset($studentConn) && $studentConn instanceof mysqli) {

    // Total students from the actual student management roster.
    $r = $studentConn->query("SELECT COUNT(*) AS total FROM students");
    if ($r) {
        $studentStats['total'] = (int)$r->fetch_assoc()['total'];
        $r->free();
    }

    // Full roster, including students with no attendance yet.
    // One row per enrollment/class so subject filters remain accurate.
    $rosterSql = "
        SELECT
            s.id AS student_id,
            s.student_name,
            s.roll_no,
            s.semester AS student_semester,
            s.section AS student_section,
            e.class_id,
            c.class_name,
            c.subject,
            c.semester AS class_semester,
            c.section AS class_section,
            a.id AS attendance_id,
            a.attendance_date,
            a.status
        FROM students s
        LEFT JOIN enrollments e ON e.student_id = s.id
        LEFT JOIN classes c ON c.id = e.class_id
        LEFT JOIN attendance a
            ON a.student_id = s.id
            AND a.class_id = e.class_id
            AND a.attendance_date = ?
        ORDER BY s.student_name ASC, c.subject ASC
    ";

    $stmt = $studentConn->prepare($rosterSql);
    if ($stmt) {
        $stmt->bind_param("s", $today);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $studentRows[] = $row;
        }
        $stmt->close();
    }

    // Attendance history belonging only to students in Manage Students.
    $historySql = "
        SELECT
            a.id,
            a.student_id,
            s.student_name,
            s.roll_no,
            a.class_id,
            c.class_name,
            c.subject,
            c.section,
            a.attendance_date,
            a.status
        FROM attendance a
        INNER JOIN students s ON s.id = a.student_id
        LEFT JOIN classes c ON c.id = a.class_id
        ORDER BY a.attendance_date DESC, a.id DESC
    ";

    $res = $studentConn->query($historySql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $studentHistory[] = $row;

            if ($row['status'] === 'Present') $studentStats['present']++;
            if ($row['status'] === 'Absent') $studentStats['absent']++;
            if ($row['status'] === 'Late') $studentStats['late']++;
        }
        $res->free();
    }

    $res = $studentConn->query(
        "SELECT DISTINCT class_name, subject, section
         FROM classes ORDER BY class_name, subject"
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) $studentClasses[] = $row;
        $res->free();
    }

    $res = $studentConn->query(
        "SELECT attendance_date,
                COUNT(*) AS total,
                SUM(status = 'Present' OR status = 'Late') AS attended
         FROM attendance
         GROUP BY attendance_date
         ORDER BY attendance_date DESC
         LIMIT 14"
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) $studentChart[] = $row;
        $res->free();
    }
}

/* =====================================================
   TEACHER DATABASE: teacher_classs_management
===================================================== */

$teacherRows = [];
$teacherHistory = [];
$teacherStats = ['total' => 0, 'present' => 0, 'absent' => 0, 'late' => 0];
$teacherDepartments = [];
$teacherChart = [];

if (isset($teacherConn) && $teacherConn instanceof mysqli) {

    $r = $teacherConn->query("SELECT COUNT(*) AS total FROM teachers");
    if ($r) {
        $teacherStats['total'] = (int)$r->fetch_assoc()['total'];
        $r->free();
    }

    // Full teacher roster, including teachers not marked yet.
    // Sample rows are deliberately excluded.
    $teacherRosterSql = "
        SELECT
            t.id AS teacher_id,
            t.full_name,
            t.employee_id,
            t.department,
            ta.id AS attendance_id,
            ta.attendance_date,
            ta.status,
            ta.remarks
        FROM teachers t
        LEFT JOIN teacher_attendance ta
            ON ta.teacher_id = t.id
            AND ta.attendance_date = ?
            AND ta.is_sample = 0
        ORDER BY t.full_name ASC
    ";

    $stmt = $teacherConn->prepare($teacherRosterSql);
    if ($stmt) {
        $stmt->bind_param("s", $today);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) $teacherRows[] = $row;
        $stmt->close();
    }

    $teacherHistorySql = "
        SELECT
            ta.id,
            ta.teacher_id,
            t.full_name,
            t.employee_id,
            t.department,
            ta.attendance_date,
            ta.status,
            ta.remarks
        FROM teacher_attendance ta
        INNER JOIN teachers t ON t.id = ta.teacher_id
        WHERE ta.is_sample = 0
        ORDER BY ta.attendance_date DESC, ta.id DESC
    ";

    $res = $teacherConn->query($teacherHistorySql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $teacherHistory[] = $row;

            if ($row['status'] === 'Present') $teacherStats['present']++;
            if ($row['status'] === 'Absent') $teacherStats['absent']++;
            if ($row['status'] === 'Late') $teacherStats['late']++;
        }
        $res->free();
    }

    $res = $teacherConn->query(
        "SELECT DISTINCT department FROM teachers
         WHERE department IS NOT NULL AND department <> ''
         ORDER BY department"
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) $teacherDepartments[] = $row['department'];
        $res->free();
    }

    $res = $teacherConn->query(
        "SELECT attendance_date,
                COUNT(*) AS total,
                SUM(status = 'Present' OR status = 'Late') AS attended
         FROM teacher_attendance
         WHERE is_sample = 0
         GROUP BY attendance_date
         ORDER BY attendance_date DESC
         LIMIT 14"
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) $teacherChart[] = $row;
        $res->free();
    }
}

function attRate($stats) {
    $total = $stats['present'] + $stats['absent'] + $stats['late'];
    return $total > 0
        ? round((($stats['present'] + $stats['late']) / $total) * 100, 1)
        : 0;
}

$studentChart = array_reverse($studentChart);
$teacherChart = array_reverse($teacherChart);

$studentLabels = [];
$studentValues = [];
foreach ($studentChart as $row) {
    $studentLabels[] = date('d M', strtotime($row['attendance_date']));
    $studentValues[] = $row['total'] > 0
        ? round(($row['attended'] / $row['total']) * 100, 1)
        : 0;
}

$teacherLabels = [];
$teacherValues = [];
foreach ($teacherChart as $row) {
    $teacherLabels[] = date('d M', strtotime($row['attendance_date']));
    $teacherValues[] = $row['total'] > 0
        ? round(($row['attended'] / $row['total']) * 100, 1)
        : 0;
}

$msg = $_GET['msg'] ?? '';
$msgType = $_GET['type'] ?? 'success';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Attendance Management | EduKernel</title>

<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
.attendance-page .attendance-main {padding:30px;min-width:0}
.attendance-heading{display:flex;justify-content:space-between;align-items:flex-end;gap:20px;flex-wrap:wrap;margin-bottom:22px}
.attendance-heading h1{margin:7px 0}
.attendance-eyebrow{font-size:11px;letter-spacing:1.5px;color:#64748b;font-weight:700}
.attendance-heading p{color:#64748b;margin:6px 0 0}
.attendance-heading-actions{display:flex;gap:10px;flex-wrap:wrap}
.att-btn{border:0;border-radius:9px;padding:10px 15px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:8px;text-decoration:none}
.att-btn-primary{background:#2563eb;color:#fff}
.att-btn-light{background:#f1f5f9;color:#334155}
.att-btn-danger{background:#fee2e2;color:#b91c1c}
.att-btn-small{padding:7px 10px;font-size:12px}
.att-alert{padding:12px 15px;border-radius:9px;margin:14px 0;background:#ecfdf5;color:#166534}
.att-alert.error{background:#fef2f2;color:#991b1b}
.att-section-title{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin:30px 0 14px}
.att-section-title h2{margin:0;font-size:21px}
.att-section-title p{margin:5px 0 0;color:#64748b;font-size:13px}
.att-stats-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:14px;margin:16px 0 22px}
.att-stat-card{background:#fff;border:1px solid #e8edf4;border-radius:13px;padding:17px;display:flex;align-items:center;gap:13px;min-width:0}
.att-stat-icon{width:42px;height:42px;border-radius:12px;display:grid;place-items:center;flex-shrink:0}
.att-stat-icon.blue{background:#dbeafe;color:#2563eb}
.att-stat-icon.green{background:#dcfce7;color:#15803d}
.att-stat-icon.red{background:#fee2e2;color:#dc2626}
.att-stat-icon.amber{background:#fef3c7;color:#b45309}
.att-stat-icon.violet{background:#ede9fe;color:#7c3aed}
.att-stat-card span{display:block;color:#64748b;font-size:12px}
.att-stat-card strong{display:block;font-size:23px;margin:3px 0;color:#0f172a}
.att-stat-card small{font-size:11px;color:#94a3b8}
.att-charts-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin:18px 0}
.att-panel{background:#fff;border:1px solid #e8edf4;border-radius:14px;padding:19px;margin:16px 0;min-width:0}
.att-panel-head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:15px}
.att-panel-head h2{font-size:17px;margin:0}
.att-panel-head p{font-size:12px;color:#64748b;margin:5px 0 0}
.att-panel-tag{font-size:10px;font-weight:800;letter-spacing:1px;padding:6px 9px;border-radius:20px}
.blue-tag{background:#dbeafe;color:#1d4ed8}
.green-tag{background:#dcfce7;color:#15803d}
.att-dot{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:7px}
.blue-dot{background:#3b82f6}.green-dot{background:#22c55e}
.att-chart-wrap{height:245px;position:relative}
.att-filters{display:flex;gap:9px;flex-wrap:wrap;margin:15px 0}
.att-filters input,.att-filters select,.att-inline-form select,.att-inline-form input,.att-edit-form select,.att-edit-form input{border:1px solid #dbe2ea;border-radius:8px;padding:9px 10px;background:#fff;max-width:100%;color:#334155}
.att-search{display:flex;align-items:center;gap:8px;border:1px solid #dbe2ea;border-radius:8px;padding:0 10px;min-width:220px;flex:1}
.att-search input{border:0;outline:0;width:100%;padding:10px 0}
.att-table-scroll{overflow-x:auto;width:100%}
.att-table{width:100%;border-collapse:collapse;min-width:850px}
.att-table th,.att-table td{padding:12px 11px;text-align:left;border-bottom:1px solid #edf1f5;font-size:13px;white-space:nowrap}
.att-table th{background:#f8fafc;color:#64748b;font-size:11px;text-transform:uppercase;letter-spacing:.4px}
.att-status{display:inline-block;padding:5px 9px;border-radius:20px;font-size:11px;font-weight:700}
.att-status.present{background:#dcfce7;color:#15803d}
.att-status.absent{background:#fee2e2;color:#b91c1c}
.att-status.late{background:#fef3c7;color:#b45309}
.att-status.not-marked{background:#f1f5f9;color:#64748b}
.att-student-cell{display:flex;align-items:center;gap:9px}
.att-student-avatar{width:30px;height:30px;border-radius:50%;background:#dbeafe;color:#1d4ed8;display:grid;place-items:center;font-weight:700}
.att-inline-form{display:flex;gap:6px;align-items:center}
.att-inline-form select{padding:7px;font-size:12px}
.att-table-footer{display:flex;justify-content:space-between;gap:10px;padding-top:13px;color:#64748b;font-size:12px}
.att-actions{display:flex;gap:5px;align-items:center}
.att-actions button{border:0;border-radius:7px;padding:7px 9px;cursor:pointer}
.att-empty{text-align:center;padding:30px;color:#64748b}
.att-empty i{font-size:24px;display:block;margin-bottom:10px}
.att-edit-form{display:none;background:#f8fafc;padding:10px;border-radius:8px;margin-top:8px}
.att-edit-form.active{display:flex;gap:7px;align-items:center}
.att-edit-form input{width:145px}
.att-edit-form select{width:110px}
.att-toolbar{display:flex;gap:8px;flex-wrap:wrap}
.att-toolbar .att-btn{font-size:12px}


/* Compact Student and Teacher Attendance Overviews */
.att-section-title {
    margin: 19px 0 9px;
}

.att-section-title h2 {
    font-size: 18px;
}

.att-section-title p {
    font-size: 12px;
}

.att-stats-grid {
    gap: 10px;
    margin: 10px 0 15px;
}

.att-stat-card {
    padding: 11px 12px;
    gap: 9px;
    border-radius: 11px;
}

.att-stat-icon {
    width: 34px;
    height: 34px;
    border-radius: 9px;
}

.att-stat-card strong {
    font-size: 19px;
    margin: 2px 0;
}

.att-stat-card span {
    font-size: 11px;
}

.att-stat-card small {
    font-size: 10px;
}

.att-charts-grid {
    grid-template-columns: 1fr;
    gap: 12px;
    margin: 12px 0;
}

.att-panel {
    padding: 15px;
    margin: 12px 0;
}

.att-chart-wrap {
    height: 205px;
}

/* Attendance Records: collapsed by default */
.attendance-list-toggle {
    width: 100%;
    justify-content: space-between;
    margin: 8px 0 12px;
    padding: 11px 14px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #334155;
}

.attendance-list-toggle span {
    display: flex;
    align-items: center;
    gap: 9px;
}

.attendance-list-toggle i {
    transition: transform .2s ease;
}

.attendance-list-toggle.active i {
    transform: rotate(180deg);
}

.attendance-records-collapse {
    display: none;
}

.attendance-records-collapse.open {
    display: block;
}

@media(max-width:1100px){.att-stats-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:700px){.attendance-page .attendance-main{padding:16px}.att-stats-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.att-charts-grid{grid-template-columns:1fr}.att-stat-card{padding:12px}.att-stat-card strong{font-size:20px}}
@media print{
    .dashboard-header,.dashboard-sidebar,.attendance-heading-actions,.att-filters,.att-toolbar,.no-print,.att-actions,.att-inline-form,.att-edit-form{display:none!important}
    .dashboard-main{padding:0!important}.att-panel{box-shadow:none;break-inside:avoid}
    body{background:#fff!important}.att-table{min-width:0}.att-table th,.att-table td{font-size:9px;padding:6px}
}

</style>
</head>

<body class="admin-portal teacher-dashboard-page attendance-page">
<div class="teacher-dashboard">

<header class="dashboard-header">
    <div class="dashboard-brand">
        <i class="fa-solid fa-graduation-cap"></i>
        <span>Class Management System</span>
    </div>

    <div class="dashboard-page-title">Attendance Management</div>

    <div class="dashboard-header-right">
        <button class="dashboard-icon-button" id="notificationButton" type="button">
            <i class="fa-regular fa-bell"></i>
            <span class="notification-dot"></span>
        </button>

        <button class="teacher-profile-button" id="teacherProfileButton" type="button">
            <span class="teacher-avatar"><i class="fa-solid fa-user-shield"></i></span>
            <span class="teacher-profile-text">
                <strong><?= attEscape($adminName) ?></strong>
                <small>Administrator</small>
            </span>
            <i class="fa-solid fa-chevron-down profile-chevron"></i>
        </button>

        <div class="teacher-profile-dropdown" id="teacherProfileDropdown">
            <a href="profile.php"><i class="fa-regular fa-user"></i> My Profile</a>
            <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </div>
</header>

<div class="dashboard-layout">

<aside class="dashboard-sidebar">
    <nav class="dashboard-navigation">
        <a href="admin_dashboard.php" class="dashboard-nav-link"><i class="fa-solid fa-house"></i><span>Dashboard</span></a>
        <a href="manage_students.php" class="dashboard-nav-link"><i class="fa-solid fa-users"></i><span>Students</span></a>
        <a href="manage_teachers.php" class="dashboard-nav-link"><i class="fa-solid fa-chalkboard-teacher"></i><span>Teachers</span></a>
        <a href="manage_classes.php" class="dashboard-nav-link"><i class="fa-solid fa-book-open"></i><span>Classes</span></a>
        <a href="manage_subjects.php" class="dashboard-nav-link"><i class="fa-solid fa-book"></i><span>Subjects</span></a>
        <a href="manage_attendance.php" class="dashboard-nav-link active"><i class="fa-regular fa-calendar-check"></i><span>Attendance</span></a>
<a href="settings.php" class="dashboard-nav-link"><i class="fa-solid fa-gear"></i><span>Settings</span></a>
    </nav>

    <a href="logout.php" class="dashboard-nav-link dashboard-logout">
        <i class="fa-solid fa-right-from-bracket"></i><span>Logout</span>
    </a>
</aside>

<main class="dashboard-main attendance-main">

<section class="attendance-heading">
    <div>
        <span class="attendance-eyebrow">EDUKERNEL / ADMINISTRATION</span>
        <h1>Attendance Management</h1>
        <p>Manage student and teacher attendance independently.</p>
    </div>

    <div class="attendance-heading-actions">
        <button class="att-btn att-btn-light" onclick="window.print()">
            <i class="fa-solid fa-print"></i> Print Page
        </button>
    </div>
</section>



<?php if ($msg): ?>
    <div class="att-alert <?= $msgType === 'error' ? 'error' : '' ?>">
        <?= attEscape($msg) ?>
    </div>
<?php endif; ?>

<!-- =================================================
     STUDENT OVERVIEW
================================================== -->

<div class="att-section-title">
    <div>
        <h2><i class="fa-solid fa-user-graduate" style="color:#2563eb"></i> Student Attendance Overview</h2>
        <p>শুধুমাত্র Student Management-এর student এবং student attendance data.</p>
    </div>
    <span class="att-panel-tag blue-tag">STUDENT MODULE</span>
</div>

<section class="att-stats-grid">
    <div class="att-stat-card">
        <div class="att-stat-icon blue"><i class="fa-solid fa-users"></i></div>
        <div><span>Total Students</span><strong><?= number_format($studentStats['total']) ?></strong><small>Student Management roster</small></div>
    </div>
    <div class="att-stat-card">
        <div class="att-stat-icon green"><i class="fa-solid fa-user-check"></i></div>
        <div><span>Present</span><strong><?= number_format($studentStats['present']) ?></strong><small>Student records</small></div>
    </div>
    <div class="att-stat-card">
        <div class="att-stat-icon red"><i class="fa-solid fa-user-xmark"></i></div>
        <div><span>Absent</span><strong><?= number_format($studentStats['absent']) ?></strong><small>Student records</small></div>
    </div>
    <div class="att-stat-card">
        <div class="att-stat-icon amber"><i class="fa-solid fa-clock"></i></div>
        <div><span>Late</span><strong><?= number_format($studentStats['late']) ?></strong><small>Student records</small></div>
    </div>
    <div class="att-stat-card">
        <div class="att-stat-icon violet"><i class="fa-solid fa-chart-pie"></i></div>
        <div><span>Attendance Rate</span><strong><?= attRate($studentStats) ?>%</strong><small>Present + Late</small></div>
    </div>
</section>

<section class="att-charts-grid">
    <div class="att-panel">
        <div class="att-panel-head">
            <div>
                <h2><span class="att-dot blue-dot"></span>Student Attendance Trend</h2>
                <p>Daily student attendance percentage</p>
            </div>
            <span class="att-panel-tag blue-tag">STUDENT</span>
        </div>
        <div class="att-chart-wrap">
            <canvas id="studentAttendanceChart"></canvas>
        </div>
        <div class="att-toolbar no-print">
            <a href="#student-history" class="att-btn att-btn-light">See Student Attendance <i class="fa-solid fa-arrow-down"></i></a>
        </div>
    </div>

    <!-- Teacher graph is separate below -->
    
</section>

<!-- =================================================
     STUDENT FULL ROSTER / MARKING
================================================== -->

<section class="att-panel" id="student-roster">
    <div class="att-panel-head">
        <div>
            <h2>Student Attendance Roster</h2>
            <p>Manage Students-এর সব student এখানে দেখাবে। নির্বাচিত দিনের attendance mark/update করতে পারবে।</p>
        </div>
        <span class="att-panel-tag blue-tag"><?= count($studentRows) ?> ROSTER ROWS</span>
    </div>

    <div class="att-filters no-print">
        <label class="att-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" id="studentRosterSearch" placeholder="Search student name or roll number...">
        </label>
        <input type="date" id="studentRosterDate" value="<?= attEscape($today) ?>">
        <select id="studentRosterClass">
            <option value="">All Classes</option>
            <?php
            $classNames = [];
            foreach ($studentClasses as $cl) $classNames[$cl['class_name']] = true;
            foreach (array_keys($classNames) as $className):
            ?>
                <option value="<?= attEscape($className) ?>"><?= attEscape($className) ?></option>
            <?php endforeach; ?>
        </select>
        <select id="studentRosterSection">
            <option value="">All Sections</option>
            <?php
            $sections = array_unique(array_filter(array_column($studentClasses, 'section')));
            sort($sections);
            foreach ($sections as $section):
            ?>
                <option value="<?= attEscape($section) ?>"><?= attEscape($section) ?></option>
            <?php endforeach; ?>
        </select>
        <select id="studentRosterSubject">
            <option value="">All Subjects</option>
            <?php
            $subjects = array_unique(array_filter(array_column($studentClasses, 'subject')));
            sort($subjects);
            foreach ($subjects as $subject):
            ?>
                <option value="<?= attEscape($subject) ?>"><?= attEscape($subject) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="att-table-scroll">
        <table class="att-table" id="studentRosterTable">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Roll No.</th>
                    <th>Class</th>
                    <th>Section</th>
                    <th>Subject</th>
                    <th>Selected Date Status</th>
                    <th class="no-print">Mark / Update</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($studentRows): foreach ($studentRows as $row): ?>
                <?php
                    $rosterSearch = strtolower($row['student_name'] . ' ' . $row['roll_no']);
                    $rosterClass = $row['class_name'] ?? '';
                    $rosterSection = $row['class_section'] ?? $row['student_section'] ?? '';
                    $rosterSubject = $row['subject'] ?? '';
                ?>
                <tr
                    data-search="<?= attEscape($rosterSearch) ?>"
                    data-class="<?= attEscape($rosterClass) ?>"
                    data-section="<?= attEscape($rosterSection) ?>"
                    data-subject="<?= attEscape($rosterSubject) ?>"
                >
                    <td>
                        <div class="att-student-cell">
                            <span class="att-student-avatar"><?= attEscape(mb_strtoupper(mb_substr($row['student_name'], 0, 1))) ?></span>
                            <strong><?= attEscape($row['student_name']) ?></strong>
                        </div>
                    </td>
                    <td><?= attEscape($row['roll_no']) ?></td>
                    <td><?= attEscape($rosterClass ?: 'Not Assigned') ?></td>
                    <td><?= attEscape($rosterSection ?: '—') ?></td>
                    <td><?= attEscape($rosterSubject ?: '—') ?></td>
                    <td>
                        <?php if ($row['status']): ?>
                            <span class="att-status <?= strtolower($row['status']) ?>"><?= attEscape($row['status']) ?></span>
                        <?php else: ?>
                            <span class="att-status not-marked">Not Marked</span>
                        <?php endif; ?>
                    </td>
                    <td class="no-print">
                        <?php if ($row['class_id']): ?>
                            <form method="POST" class="att-inline-form">
                                <input type="hidden" name="csrf_token" value="<?= attEscape($csrf) ?>">
                                <input type="hidden" name="action" value="mark_student">
                                <input type="hidden" name="type" value="student">
                                <input type="hidden" name="student_id" value="<?= (int)$row['student_id'] ?>">
                                <input type="hidden" name="class_id" value="<?= (int)$row['class_id'] ?>">
                                <input type="hidden" name="attendance_date" class="student-date-field" value="<?= attEscape($today) ?>">
                                <select name="status" required>
                                    <option value="Present" <?= $row['status'] === 'Present' ? 'selected' : '' ?>>Present</option>
                                    <option value="Absent" <?= $row['status'] === 'Absent' ? 'selected' : '' ?>>Absent</option>
                                    <option value="Late" <?= $row['status'] === 'Late' ? 'selected' : '' ?>>Late</option>
                                </select>
                                <button class="att-btn att-btn-primary att-btn-small" type="submit">Save</button>
                            </form>
                        <?php else: ?>
                            <span style="color:#94a3b8;font-size:12px">Class not assigned</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="7" class="att-empty">No students found in Student Management.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="att-table-footer">
        <span id="studentRosterCount"><?= count($studentRows) ?> roster rows</span>
        <span>Source: class_management.students</span>
    </div>
</section>

<!-- =================================================
     STUDENT HISTORY
================================================== -->

<section class="att-panel att-table-panel" id="student-history">
    <div class="att-panel-head">
        <div>
            <h2>Student Attendance Records</h2>
            <p>Historical records from class_management.attendance</p>
        </div>
        <div class="att-toolbar no-print">
            <button class="att-btn att-btn-light" onclick="printTable('student-history')"><i class="fa-solid fa-print"></i> Print Student</button>
            <button class="att-btn att-btn-primary" onclick="exportTableCSV('studentHistoryTable','student_attendance.csv')"><i class="fa-solid fa-file-csv"></i> Export Student CSV</button>
        </div>
    </div>

    <button class="att-btn att-btn-light attendance-list-toggle no-print"
            type="button"
            aria-expanded="false"
            aria-controls="studentAttendanceRecords"
            onclick="toggleAttendanceList('studentAttendanceRecords', this)">
        <span><i class="fa-solid fa-chevron-down"></i> Show Attendance List</span>
    </button>

    <div class="attendance-records-collapse" id="studentAttendanceRecords">
        <div class="att-filters no-print">
        <label class="att-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" id="studentHistorySearch" placeholder="Search student name or roll number..."></label>
        <select id="studentHistoryStatus">
            <option value="">All Status</option><option>Present</option><option>Absent</option><option>Late</option>
        </select>
        <select id="studentHistoryClass">
            <option value="">All Classes</option>
            <?php foreach (array_keys($classNames ?? []) as $name): ?>
                <option value="<?= attEscape($name) ?>"><?= attEscape($name) ?></option>
            <?php endforeach; ?>
        </select>
        <select id="studentHistorySection">
            <option value="">All Sections</option>
            <?php foreach ($sections ?? [] as $section): ?>
                <option value="<?= attEscape($section) ?>"><?= attEscape($section) ?></option>
            <?php endforeach; ?>
        </select>
        <select id="studentHistorySubject">
            <option value="">All Subjects</option>
            <?php foreach ($subjects ?? [] as $subject): ?>
                <option value="<?= attEscape($subject) ?>"><?= attEscape($subject) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" id="studentHistoryFrom" aria-label="From date">
        <input type="date" id="studentHistoryTo" aria-label="To date">
        <button class="att-btn att-btn-light" type="button" onclick="resetStudentHistory()">Reset</button>
    </div>

    <div class="att-table-scroll">
        <table class="att-table" id="studentHistoryTable">
            <thead><tr>
                <th>Student</th><th>Roll No.</th><th>Class</th><th>Section</th><th>Subject</th><th>Date</th><th>Status</th><th class="no-print">Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach ($studentHistory as $row): ?>
                <?php
                $sSearch = strtolower($row['student_name'] . ' ' . $row['roll_no']);
                ?>
                <tr
                    data-search="<?= attEscape($sSearch) ?>"
                    data-status="<?= attEscape($row['status']) ?>"
                    data-class="<?= attEscape($row['class_name'] ?? '') ?>"
                    data-section="<?= attEscape($row['section'] ?? '') ?>"
                    data-subject="<?= attEscape($row['subject'] ?? '') ?>"
                    data-date="<?= attEscape($row['attendance_date']) ?>"
                >
                    <td><strong><?= attEscape($row['student_name']) ?></strong></td>
                    <td><?= attEscape($row['roll_no']) ?></td>
                    <td><?= attEscape($row['class_name'] ?? '—') ?></td>
                    <td><?= attEscape($row['section'] ?? '—') ?></td>
                    <td><?= attEscape($row['subject'] ?? '—') ?></td>
                    <td><?= date('d M Y', strtotime($row['attendance_date'])) ?></td>
                    <td><span class="att-status <?= strtolower($row['status']) ?>"><?= attEscape($row['status']) ?></span></td>
                    <td class="no-print">
                        <div class="att-actions">
                            <button type="button" title="View" onclick='viewAttendance(<?= json_encode([
                                'name' => $row['student_name'],
                                'roll' => $row['roll_no'],
                                'class' => $row['class_name'],
                                'subject' => $row['subject'],
                                'date' => $row['attendance_date'],
                                'status' => $row['status']
                            ], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>)'><i class="fa-solid fa-eye"></i></button>
                            <button type="button" title="Edit" onclick="toggleEdit('student-edit-<?= (int)$row['id'] ?>')"><i class="fa-solid fa-pen"></i></button>
                            <form method="POST" onsubmit="return confirm('এই student attendance record মুছে ফেলবে?')">
                                <input type="hidden" name="csrf_token" value="<?= attEscape($csrf) ?>">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="type" value="student">
                                <input type="hidden" name="record_id" value="<?= (int)$row['id'] ?>">
                                <button class="att-btn-danger" type="submit" title="Remove"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </div>
                        <form method="POST" class="att-edit-form" id="student-edit-<?= (int)$row['id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= attEscape($csrf) ?>">
                            <input type="hidden" name="action" value="edit">
                            <input type="hidden" name="type" value="student">
                            <input type="hidden" name="record_id" value="<?= (int)$row['id'] ?>">
                            <input type="date" name="attendance_date" value="<?= attEscape($row['attendance_date']) ?>" required>
                            <select name="status">
                                <option <?= $row['status']==='Present'?'selected':'' ?>>Present</option>
                                <option <?= $row['status']==='Absent'?'selected':'' ?>>Absent</option>
                                <option <?= $row['status']==='Late'?'selected':'' ?>>Late</option>
                            </select>
                            <button class="att-btn att-btn-primary att-btn-small">Update</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="att-table-footer"><span id="studentHistoryCount"><?= count($studentHistory) ?> records</span><span>Student records only</span></div>
    </div>
</section>

<!-- =================================================
     TEACHER OVERVIEW
================================================== -->

<div class="att-section-title">
    <div>
        <h2><i class="fa-solid fa-chalkboard-user" style="color:#16a34a"></i> Teacher Attendance Overview</h2>
        <p>শুধুমাত্র Teacher Management-এর teacher এবং teacher attendance data.</p>
    </div>
    <span class="att-panel-tag green-tag">TEACHER MODULE</span>
</div>

<section class="att-stats-grid">
    <div class="att-stat-card">
        <div class="att-stat-icon green"><i class="fa-solid fa-chalkboard-user"></i></div>
        <div><span>Total Teachers</span><strong><?= number_format($teacherStats['total']) ?></strong><small>Teacher Management roster</small></div>
    </div>
    <div class="att-stat-card">
        <div class="att-stat-icon green"><i class="fa-solid fa-user-check"></i></div>
        <div><span>Present</span><strong><?= number_format($teacherStats['present']) ?></strong><small>Teacher records</small></div>
    </div>
    <div class="att-stat-card">
        <div class="att-stat-icon red"><i class="fa-solid fa-user-xmark"></i></div>
        <div><span>Absent</span><strong><?= number_format($teacherStats['absent']) ?></strong><small>Teacher records</small></div>
    </div>
    <div class="att-stat-card">
        <div class="att-stat-icon amber"><i class="fa-solid fa-clock"></i></div>
        <div><span>Late</span><strong><?= number_format($teacherStats['late']) ?></strong><small>Teacher records</small></div>
    </div>
    <div class="att-stat-card">
        <div class="att-stat-icon violet"><i class="fa-solid fa-chart-pie"></i></div>
        <div><span>Attendance Rate</span><strong><?= attRate($teacherStats) ?>%</strong><small>Present + Late</small></div>
    </div>
</section>

<section class="att-charts-grid">
    <div class="att-panel">
        <div class="att-panel-head">
            <div><h2><span class="att-dot green-dot"></span>Teacher Attendance Trend</h2><p>Daily teacher attendance percentage</p></div>
            <span class="att-panel-tag green-tag">TEACHER</span>
        </div>
        <div class="att-chart-wrap"><canvas id="teacherAttendanceChart"></canvas></div>
        <div class="att-toolbar no-print">
            <a href="#teacher-history" class="att-btn att-btn-light">See Teacher Attendance <i class="fa-solid fa-arrow-down"></i></a>
        </div>
    </div>

    
</section>

<!-- =================================================
     TEACHER FULL ROSTER / MARKING
================================================== -->

<section class="att-panel" id="teacher-roster">
    <div class="att-panel-head">
        <div>
            <h2>Teacher Attendance Roster</h2>
            <p>Manage Teachers-এর সব teacher এখানে দেখাবে। Admin নির্বাচিত তারিখে attendance mark/update করতে পারবে।</p>
        </div>
        <span class="att-panel-tag green-tag"><?= count($teacherRows) ?> TEACHERS</span>
    </div>

    <div class="att-filters no-print">
        <label class="att-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" id="teacherRosterSearch" placeholder="Search teacher name or Employee ID..."></label>
        <input type="date" id="teacherRosterDate" value="<?= attEscape($today) ?>">
        <select id="teacherRosterDepartment">
            <option value="">All Departments</option>
            <?php foreach ($teacherDepartments as $department): ?>
                <option value="<?= attEscape($department) ?>"><?= attEscape($department) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="att-table-scroll">
        <table class="att-table" id="teacherRosterTable">
            <thead><tr><th>Teacher</th><th>Employee ID</th><th>Department</th><th>Selected Date Status</th><th class="no-print">Mark / Update Attendance</th></tr></thead>
            <tbody>
            <?php if ($teacherRows): foreach ($teacherRows as $row): ?>
                <tr
                    data-search="<?= attEscape(strtolower($row['full_name'] . ' ' . $row['employee_id'])) ?>"
                    data-department="<?= attEscape($row['department']) ?>"
                >
                    <td>
                        <div class="att-student-cell">
                            <span class="att-student-avatar" style="background:#dcfce7;color:#15803d"><?= attEscape(mb_strtoupper(mb_substr($row['full_name'], 0, 1))) ?></span>
                            <strong><?= attEscape($row['full_name']) ?></strong>
                        </div>
                    </td>
                    <td><?= attEscape($row['employee_id']) ?></td>
                    <td><?= attEscape($row['department']) ?></td>
                    <td>
                        <?php if ($row['status']): ?>
                            <span class="att-status <?= strtolower($row['status']) ?>"><?= attEscape($row['status']) ?></span>
                        <?php else: ?>
                            <span class="att-status not-marked">Not Marked</span>
                        <?php endif; ?>
                    </td>
                    <td class="no-print">
                        <form method="POST" class="att-inline-form">
                            <input type="hidden" name="csrf_token" value="<?= attEscape($csrf) ?>">
                            <input type="hidden" name="action" value="mark_teacher">
                            <input type="hidden" name="type" value="teacher">
                            <input type="hidden" name="teacher_id" value="<?= (int)$row['teacher_id'] ?>">
                            <input type="hidden" name="attendance_date" class="teacher-date-field" value="<?= attEscape($today) ?>">
                            <select name="status" required>
                                <option value="Present" <?= $row['status']==='Present'?'selected':'' ?>>Present</option>
                                <option value="Absent" <?= $row['status']==='Absent'?'selected':'' ?>>Absent</option>
                                <option value="Late" <?= $row['status']==='Late'?'selected':'' ?>>Late</option>
                            </select>
                            <button class="att-btn att-btn-primary att-btn-small" type="submit">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="5" class="att-empty">No teachers found in Teacher Management.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="att-table-footer"><span id="teacherRosterCount"><?= count($teacherRows) ?> teachers</span><span>Source: teacher_classs_management.teachers</span></div>
</section>

<!-- =================================================
     TEACHER HISTORY
================================================== -->

<section class="att-panel att-table-panel" id="teacher-history">
    <div class="att-panel-head">
        <div><h2>Teacher Attendance Records</h2><p>Historical records from teacher_classs_management.teacher_attendance</p></div>
        <div class="att-toolbar no-print">
            <button class="att-btn att-btn-light" onclick="printTable('teacher-history')"><i class="fa-solid fa-print"></i> Print Teacher</button>
            <button class="att-btn att-btn-primary" onclick="exportTableCSV('teacherHistoryTable','teacher_attendance.csv')"><i class="fa-solid fa-file-csv"></i> Export Teacher CSV</button>
        </div>
    </div>

    <button class="att-btn att-btn-light attendance-list-toggle no-print"
            type="button"
            aria-expanded="false"
            aria-controls="teacherAttendanceRecords"
            onclick="toggleAttendanceList('teacherAttendanceRecords', this)">
        <span><i class="fa-solid fa-chevron-down"></i> Show Attendance List</span>
    </button>

    <div class="attendance-records-collapse" id="teacherAttendanceRecords">
        <div class="att-filters no-print">
        <label class="att-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" id="teacherHistorySearch" placeholder="Search teacher name or Employee ID..."></label>
        <select id="teacherHistoryStatus"><option value="">All Status</option><option>Present</option><option>Absent</option><option>Late</option></select>
        <select id="teacherHistoryDepartment">
            <option value="">All Departments</option>
            <?php foreach ($teacherDepartments as $department): ?>
                <option value="<?= attEscape($department) ?>"><?= attEscape($department) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" id="teacherHistoryFrom" aria-label="From date">
        <input type="date" id="teacherHistoryTo" aria-label="To date">
        <button class="att-btn att-btn-light" type="button" onclick="resetTeacherHistory()">Reset</button>
    </div>

    <div class="att-table-scroll">
        <table class="att-table" id="teacherHistoryTable">
            <thead><tr><th>Teacher</th><th>Employee ID</th><th>Department</th><th>Date</th><th>Status</th><th>Remarks</th><th class="no-print">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($teacherHistory as $row): ?>
                <tr
                    data-search="<?= attEscape(strtolower($row['full_name'] . ' ' . $row['employee_id'])) ?>"
                    data-status="<?= attEscape($row['status']) ?>"
                    data-department="<?= attEscape($row['department']) ?>"
                    data-date="<?= attEscape($row['attendance_date']) ?>"
                >
                    <td><strong><?= attEscape($row['full_name']) ?></strong></td>
                    <td><?= attEscape($row['employee_id']) ?></td>
                    <td><?= attEscape($row['department']) ?></td>
                    <td><?= date('d M Y', strtotime($row['attendance_date'])) ?></td>
                    <td><span class="att-status <?= strtolower($row['status']) ?>"><?= attEscape($row['status']) ?></span></td>
                    <td><?= attEscape($row['remarks'] ?: '—') ?></td>
                    <td class="no-print">
                        <div class="att-actions">
                            <button type="button" title="View" onclick='viewAttendance(<?= json_encode([
                                'name' => $row['full_name'],
                                'employee_id' => $row['employee_id'],
                                'department' => $row['department'],
                                'date' => $row['attendance_date'],
                                'status' => $row['status'],
                                'remarks' => $row['remarks']
                            ], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>)'><i class="fa-solid fa-eye"></i></button>
                            <button type="button" title="Edit" onclick="toggleEdit('teacher-edit-<?= (int)$row['id'] ?>')"><i class="fa-solid fa-pen"></i></button>
                            <form method="POST" onsubmit="return confirm('এই teacher attendance record মুছে ফেলবে?')">
                                <input type="hidden" name="csrf_token" value="<?= attEscape($csrf) ?>">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="type" value="teacher">
                                <input type="hidden" name="record_id" value="<?= (int)$row['id'] ?>">
                                <button class="att-btn-danger" type="submit" title="Remove"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </div>
                        <form method="POST" class="att-edit-form" id="teacher-edit-<?= (int)$row['id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= attEscape($csrf) ?>">
                            <input type="hidden" name="action" value="edit">
                            <input type="hidden" name="type" value="teacher">
                            <input type="hidden" name="record_id" value="<?= (int)$row['id'] ?>">
                            <input type="date" name="attendance_date" value="<?= attEscape($row['attendance_date']) ?>" required>
                            <select name="status">
                                <option <?= $row['status']==='Present'?'selected':'' ?>>Present</option>
                                <option <?= $row['status']==='Absent'?'selected':'' ?>>Absent</option>
                                <option <?= $row['status']==='Late'?'selected':'' ?>>Late</option>
                            </select>
                            <button class="att-btn att-btn-primary att-btn-small">Update</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="att-table-footer"><span id="teacherHistoryCount"><?= count($teacherHistory) ?> records</span><span>Sample records excluded</span></div>
    </div>
</section>

</main>
</div>
</div>

<script>
/* Profile dropdown */
const profileButton = document.getElementById('teacherProfileButton');
const profileDropdown = document.getElementById('teacherProfileDropdown');

if (profileButton && profileDropdown) {
    profileButton.addEventListener('click', () => {
        profileDropdown.classList.toggle('show');
    });
}

/* View record */
function viewAttendance(data) {
    const lines = Object.entries(data)
        .filter(([key, value]) => value !== null && value !== '')
        .map(([key, value]) => key.replaceAll('_', ' ').toUpperCase() + ': ' + value);
    alert(lines.join('\n'));
}

/* Toggle inline edit */
function toggleEdit(id) {
    const el = document.getElementById(id);
    if (el) el.classList.toggle('active');
}

/* CSV export: exports only visible rows */
function exportTableCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;

    const rows = [...table.querySelectorAll('tr')].filter(row => {
        return row.offsetParent !== null && !row.classList.contains('filtered-out');
    });

    const csv = rows.map(row => {
        const cells = [...row.querySelectorAll('th,td')].filter(cell => !cell.classList.contains('no-print'));
        return cells.map(cell => {
            let text = cell.innerText.replace(/\s+/g, ' ').trim();
            return '"' + text.replace(/"/g, '""') + '"';
        }).join(',');
    }).join('\r\n');

    const blob = new Blob(['\uFEFF' + csv], {type:'text/csv;charset=utf-8;'});
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    link.click();
    URL.revokeObjectURL(link.href);
}

/* Separate print */
function printTable(sectionId) {
    const section = document.getElementById(sectionId);
    if (!section) return;

    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <!doctype html><html><head><title>Attendance Report</title>
        <style>
        body{font-family:Arial,sans-serif;padding:20px;color:#111}
        h2{margin-bottom:5px}
        table{width:100%;border-collapse:collapse;margin-top:15px}
        th,td{border:1px solid #ccc;padding:8px;text-align:left;font-size:12px}
        th{background:#f1f5f9}
        button,form,.no-print{display:none!important}
        </style></head><body class="admin-portal">
        <h2>${section.querySelector('h2')?.innerText || 'Attendance Report'}</h2>
        ${section.querySelector('table')?.outerHTML || ''}
        </body></html>
    `);
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
    printWindow.close();
}

/* Generic filter helper */
function filterRows(tableId, filters, countId) {
    const table = document.getElementById(tableId);
    if (!table) return;

    const rows = [...table.querySelectorAll('tbody tr')];
    let visible = 0;

    rows.forEach(row => {
        const d = row.dataset;
        let show = true;

        if (filters.search && !(d.search || '').includes(filters.search.toLowerCase())) show = false;
        if (filters.status && d.status !== filters.status) show = false;
        if (filters.className && d.class !== filters.className) show = false;
        if (filters.section && d.section !== filters.section) show = false;
        if (filters.subject && d.subject !== filters.subject) show = false;
        if (filters.department && d.department !== filters.department) show = false;
        if (filters.from && d.date && d.date < filters.from) show = false;
        if (filters.to && d.date && d.date > filters.to) show = false;

        row.style.display = show ? '' : 'none';
        row.classList.toggle('filtered-out', !show);
        if (show) visible++;
    });

    if (countId) document.getElementById(countId).textContent = visible + ' records shown';
}

/* Student roster filters */
function filterStudentRoster() {
    const search = document.getElementById('studentRosterSearch').value.toLowerCase();
    const className = document.getElementById('studentRosterClass').value;
    const section = document.getElementById('studentRosterSection').value;
    const subject = document.getElementById('studentRosterSubject').value;

    const rows = [...document.querySelectorAll('#studentRosterTable tbody tr')];
    let count = 0;

    rows.forEach(row => {
        const show =
            (!search || row.dataset.search.includes(search)) &&
            (!className || row.dataset.class === className) &&
            (!section || row.dataset.section === section) &&
            (!subject || row.dataset.subject === subject);

        row.style.display = show ? '' : 'none';
        if (show) count++;
    });

    document.getElementById('studentRosterCount').textContent = count + ' roster rows';
}

['studentRosterSearch','studentRosterClass','studentRosterSection','studentRosterSubject'].forEach(id => {
    document.getElementById(id)?.addEventListener('input', filterStudentRoster);
    document.getElementById(id)?.addEventListener('change', filterStudentRoster);
});

/* Selected roster date is applied to every mark form */
document.getElementById('studentRosterDate')?.addEventListener('change', function() {
    document.querySelectorAll('.student-date-field').forEach(input => input.value = this.value);
});
document.getElementById('teacherRosterDate')?.addEventListener('change', function() {
    document.querySelectorAll('.teacher-date-field').forEach(input => input.value = this.value);
});

/* Teacher roster filters */
function filterTeacherRoster() {
    const search = document.getElementById('teacherRosterSearch').value.toLowerCase();
    const department = document.getElementById('teacherRosterDepartment').value;
    const rows = [...document.querySelectorAll('#teacherRosterTable tbody tr')];
    let count = 0;

    rows.forEach(row => {
        const show =
            (!search || row.dataset.search.includes(search)) &&
            (!department || row.dataset.department === department);

        row.style.display = show ? '' : 'none';
        if (show) count++;
    });

    document.getElementById('teacherRosterCount').textContent = count + ' teachers shown';
}

['teacherRosterSearch','teacherRosterDepartment'].forEach(id => {
    document.getElementById(id)?.addEventListener('input', filterTeacherRoster);
    document.getElementById(id)?.addEventListener('change', filterTeacherRoster);
});

/* Student history filters */
function filterStudentHistory() {
    filterRows('studentHistoryTable', {
        search: document.getElementById('studentHistorySearch').value,
        status: document.getElementById('studentHistoryStatus').value,
        className: document.getElementById('studentHistoryClass').value,
        section: document.getElementById('studentHistorySection').value,
        subject: document.getElementById('studentHistorySubject').value,
        from: document.getElementById('studentHistoryFrom').value,
        to: document.getElementById('studentHistoryTo').value
    }, 'studentHistoryCount');
}

[
    'studentHistorySearch','studentHistoryStatus','studentHistoryClass',
    'studentHistorySection','studentHistorySubject','studentHistoryFrom','studentHistoryTo'
].forEach(id => {
    document.getElementById(id)?.addEventListener('input', filterStudentHistory);
    document.getElementById(id)?.addEventListener('change', filterStudentHistory);
});

function resetStudentHistory() {
    [
        'studentHistorySearch','studentHistoryStatus','studentHistoryClass',
        'studentHistorySection','studentHistorySubject','studentHistoryFrom','studentHistoryTo'
    ].forEach(id => document.getElementById(id).value = '');
    filterStudentHistory();
}

/* Teacher history filters */
function filterTeacherHistory() {
    filterRows('teacherHistoryTable', {
        search: document.getElementById('teacherHistorySearch').value,
        status: document.getElementById('teacherHistoryStatus').value,
        department: document.getElementById('teacherHistoryDepartment').value,
        from: document.getElementById('teacherHistoryFrom').value,
        to: document.getElementById('teacherHistoryTo').value
    }, 'teacherHistoryCount');
}

[
    'teacherHistorySearch','teacherHistoryStatus','teacherHistoryDepartment',
    'teacherHistoryFrom','teacherHistoryTo'
].forEach(id => {
    document.getElementById(id)?.addEventListener('input', filterTeacherHistory);
    document.getElementById(id)?.addEventListener('change', filterTeacherHistory);
});

function resetTeacherHistory() {
    [
        'teacherHistorySearch','teacherHistoryStatus','teacherHistoryDepartment',
        'teacherHistoryFrom','teacherHistoryTo'
    ].forEach(id => document.getElementById(id).value = '');
    filterTeacherHistory();
}

/* Charts: student and teacher datasets are independent */
const studentLabels = <?= json_encode($studentLabels) ?>;
const studentValues = <?= json_encode($studentValues) ?>;
const teacherLabels = <?= json_encode($teacherLabels) ?>;
const teacherValues = <?= json_encode($teacherValues) ?>;

function makeTrendChart(id, labels, values, color) {
    const canvas = document.getElementById(id);
    if (!canvas) return;

    new Chart(canvas, {
        type: 'line',
        data: {
            labels,
            datasets: [{
                label: 'Attendance Rate',
                data: values,
                borderColor: color,
                backgroundColor: color + '22',
                fill: true,
                tension: .35,
                pointRadius: 3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {beginAtZero:true, max:100, ticks:{callback:value => value + '%'}},
                x: {grid:{display:false}}
            },
            plugins: {legend:{display:false}}
        }
    });
}

makeTrendChart('studentAttendanceChart', studentLabels, studentValues, '#2563eb');
makeTrendChart('teacherAttendanceChart', teacherLabels, teacherValues, '#16a34a');



/* Show / Hide Student and Teacher Attendance Lists */
function toggleAttendanceList(id, button) {
    const records = document.getElementById(id);
    if (!records || !button) return;

    const isOpen = records.classList.toggle('open');

    button.classList.toggle('active', isOpen);
    button.setAttribute('aria-expanded', isOpen ? 'true' : 'false');

    button.innerHTML = isOpen
        ? '<span><i class="fa-solid fa-chevron-up"></i> Hide Attendance List</span>'
        : '<span><i class="fa-solid fa-chevron-down"></i> Show Attendance List</span>';
}

</script>

</body>
</html>