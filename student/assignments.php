<?php
session_start();
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/academic_db.php';

if (empty($_SESSION['student_id'])) {
    header('Location: student_login.html');
    exit();
}

function e($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
function semesterNumber($value): int { return (int)preg_replace('/\D+/', '', (string)$value); }

$studentId = (int)$_SESSION['student_id'];
$stmt = $conn->prepare('SELECT student_name, roll_no, stream, semester, section, profile_picture FROM students WHERE id=? LIMIT 1');
$stmt->bind_param('i', $studentId);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$student) { session_destroy(); header('Location: student_login.html'); exit(); }

$stream = trim((string)($student['stream'] ?? ''));
$semester = semesterNumber($student['semester'] ?? '');
$section = trim((string)($student['section'] ?? ''));
$semesterExpr = "CAST(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(c.semester)),'semester',''),'st',''),'nd',''),'rd',''),'th','') AS UNSIGNED)";
$assignments = [];
$notes = [];
$loadError = '';
try {
    $sql = "SELECT a.id, a.title, a.description, a.due_date, a.created_at, a.file_path, a.original_name,
                   c.subject_name AS subject, c.class_name, t.full_name AS teacher_name
            FROM assignments a
            INNER JOIN classes c ON c.id=a.class_id
            LEFT JOIN teachers t ON t.id=a.teacher_id
            WHERE a.status='Active'
              AND LOWER(TRIM(c.stream))=LOWER(?)
              AND $semesterExpr=?
              AND LOWER(TRIM(c.section))=LOWER(?)
            ORDER BY a.due_date IS NULL, a.due_date ASC, a.id DESC";
    $stmt = $academicConn->prepare($sql);
    $stmt->bind_param('sis', $stream, $semester, $section);
    $stmt->execute();
    $assignments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (Throwable $ex) {
    error_log('Student read-only assignments load failed: '.$ex->getMessage());
    $loadError = 'Assignments could not be loaded right now. Please contact your teacher or administrator.';
}
try {
    $sql = "SELECT n.id, n.title, n.description, n.file_path, n.original_name, n.created_at,
                   c.subject_name AS subject, c.class_name, t.full_name AS teacher_name
            FROM study_materials n
            INNER JOIN classes c ON c.id=n.class_id
            LEFT JOIN teachers t ON t.id=n.teacher_id
            WHERE LOWER(TRIM(c.stream))=LOWER(?)
              AND $semesterExpr=?
              AND LOWER(TRIM(c.section))=LOWER(?)
            ORDER BY n.created_at DESC, n.id DESC";
    $stmt = $academicConn->prepare($sql);
    $stmt->bind_param('sis', $stream, $semester, $section);
    $stmt->execute();
    $notes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (Throwable $ex) {
    error_log('Student read-only notes load failed: '.$ex->getMessage());
}
$pageTitle = 'Assignments & Notes';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Assignments & Notes | Class Management System</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
/* Keep this page in the same two-column dashboard layout as the other student pages. */
.assignments-page .teacher-dashboard{width:100%;min-width:0;}
.assignments-page .dashboard-layout{display:grid!important;grid-template-columns:250px minmax(0,1fr)!important;align-items:start!important;gap:0!important;width:100%;min-width:0;}
.assignments-page .dashboard-sidebar{grid-column:1;grid-row:1;position:relative;align-self:stretch;min-width:0;width:250px;}
.assignments-page .dashboard-main{grid-column:2;grid-row:1;min-width:0;width:100%;max-width:none;padding:28px 30px;box-sizing:border-box;}
.assignments-page .resource-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:18px;margin-top:18px;}
.assignments-page .resource-card{background:#fff;border:1px solid #e3eaf3;border-radius:14px;padding:20px;box-shadow:0 5px 18px rgba(20,45,80,.05);min-width:0;}
.assignments-page .resource-card h3{margin:0 0 9px;color:#18365d;font-size:17px;overflow-wrap:anywhere;}
.assignments-page .resource-meta{color:#64748b;font-size:13px;line-height:1.7;margin:5px 0;}
.assignments-page .resource-description{color:#475569;line-height:1.6;margin:12px 0;overflow-wrap:anywhere;}
.assignments-page .assignments-page .resource-section{margin:0 0 30px;}
.assignments-page .resource-section-heading{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;border-bottom:1px solid #e5eaf1;padding-bottom:12px;}
.assignments-page .resource-section-heading h2{margin:0;color:#18365d;font-size:22px;}
.assignments-page .resource-section-heading p{margin:6px 0 0;color:#64748b;}
.assignments-page .resource-count{background:#eaf1fb;color:#1f4f87;padding:6px 11px;border-radius:20px;font-weight:700;font-size:13px;}
.assignments-page .resource-empty,.assignments-page .resource-error{padding:18px;border-radius:10px;background:#f8fafc;color:#64748b;margin-top:16px;}
.assignments-page .resource-error{background:#fff1f2;color:#9f1239;}
@media(max-width:900px){.assignments-page .dashboard-layout{grid-template-columns:1fr!important}.assignments-page .dashboard-sidebar{grid-column:1;grid-row:1;width:100%;}.assignments-page .dashboard-main{grid-column:1;grid-row:2;padding:22px 15px;}}
</style>
</head>
<body class="student-portal teacher-dashboard-page assignments-page">
<div class="teacher-dashboard">
<?php include __DIR__.'/student_header.php'; ?>
<div class="dashboard-layout">
<aside class="dashboard-sidebar"><nav class="dashboard-navigation">
<a href="student_dashboard.php" class="dashboard-nav-link"><i class="fa-solid fa-house"></i><span>Dashboard</span></a>
<a href="my_classes.php" class="dashboard-nav-link"><i class="fa-solid fa-book-open"></i><span>My Classes</span></a>
<a href="student_attendance.php" class="dashboard-nav-link"><i class="fa-regular fa-calendar-check"></i><span>Attendance</span></a>
<a href="assignments.php" class="dashboard-nav-link active" aria-current="page"><i class="fa-solid fa-file-lines"></i><span>Assignments &amp; Notes</span></a>
<a href="student_grades.php" class="dashboard-nav-link"><i class="fa-solid fa-chart-column"></i><span>Grades</span></a>
<a href="student_notices.php" class="dashboard-nav-link"><i class="fa-regular fa-bell"></i><span>Notice</span></a>
<a href="student_profile.php" class="dashboard-nav-link"><i class="fa-regular fa-user"></i><span>Profile</span></a>
</nav><a href="logout.php" class="dashboard-nav-link dashboard-logout"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a></aside>
<main class="dashboard-main">
<section class="resource-section">
<div class="resource-section-heading"><div><h1 style="margin:0;color:#18365d;">Assignments &amp; Notes</h1><p>Read assignment instructions and study-note details shared by your teachers. No file download or submission is required.</p><p class="resource-meta">Roll: <?=e($student['roll_no'])?> &nbsp; | &nbsp; Stream: <?=e($stream)?> &nbsp; | &nbsp; Semester: <?=e($student['semester'])?> &nbsp; | &nbsp; Section: <?=e($section)?></p></div></div>
<?php if ($loadError !== ''): ?><div class="resource-error"><?=e($loadError)?></div><?php endif; ?>
</section>
<section class="resource-section">
<div class="resource-section-heading"><div><h2><i class="fa-solid fa-file-lines"></i> Assignments</h2><p>Assignments shared by your teachers for your class.</p></div><span class="resource-count"><?=count($assignments)?> Assignments</span></div>
<?php if (!$assignments): ?><div class="resource-empty">No assignments have been uploaded for your class yet.</div><?php else: ?><div class="resource-grid">
<?php foreach($assignments as $item): ?><article class="resource-card"><h3><?=e($item['title'])?></h3><p class="resource-meta"><strong>Subject:</strong> <?=e($item['subject'])?> &nbsp;·&nbsp; <strong>Teacher:</strong> <?=e($item['teacher_name'] ?? 'Teacher')?></p><p class="resource-meta"><strong>Due:</strong> <?=!empty($item['due_date'])?e(date('d M Y',strtotime($item['due_date']))):'No deadline'?></p><?php if(!empty($item['description'])):?><p class="resource-description"><?=nl2br(e($item['description']))?></p><?php endif;?></article><?php endforeach;?>
</div><?php endif;?>
</section>
<section class="resource-section">
<div class="resource-section-heading"><div><h2><i class="fa-solid fa-book-open"></i> Study Notes</h2><p>Notes and study materials uploaded by your teachers.</p></div><span class="resource-count"><?=count($notes)?> Notes</span></div>
<?php if (!$notes): ?><div class="resource-empty">No study notes have been uploaded for your class yet.</div><?php else: ?><div class="resource-grid">
<?php foreach($notes as $item): ?><article class="resource-card"><h3><?=e($item['title'])?></h3><p class="resource-meta"><strong>Subject:</strong> <?=e($item['subject'])?> &nbsp;·&nbsp; <strong>Teacher:</strong> <?=e($item['teacher_name'] ?? 'Teacher')?></p><p class="resource-meta"><strong>Uploaded:</strong> <?=!empty($item['created_at'])?e(date('d M Y',strtotime($item['created_at']))):'—'?></p><?php if(!empty($item['description'])):?><p class="resource-description"><?=nl2br(e($item['description']))?></p><?php endif;?></article><?php endforeach;?>
</div><?php endif;?>
</section>
</main></div></div>
<script src="../js/script.js"></script>
</body></html>
