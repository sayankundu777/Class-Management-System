
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

require_once __DIR__ . '/admin_db.php';

$adminName = $_SESSION['admin_name'] ?? 'Admin';

function resEscape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function resRedirect($message) {
    header("Location: manage_results.php?msg=" . urlencode($message));
    exit;
}

if (empty($_SESSION['result_csrf'])) {
    $_SESSION['result_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['result_csrf'];

function resGrade($percentage) {
    if ($percentage >= 90) return 'A+';
    if ($percentage >= 80) return 'A';
    if ($percentage >= 70) return 'B';
    if ($percentage >= 60) return 'C';
    if ($percentage >= 40) return 'D';
    return 'F';
}

/* =========================================
   LOAD ONE COMPLETE RESULT CARD
========================================= */

function resLoadCard($adminConn, $cardId) {
    $stmt = $adminConn->prepare(
        "SELECT * FROM result_cards WHERE id=? LIMIT 1"
    );

    if (!$stmt) return null;

    $stmt->bind_param("i", $cardId);
    $stmt->execute();
    $card = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$card) return null;

    $stmt = $adminConn->prepare(
        "SELECT * FROM result_card_items
         WHERE result_card_id=?
         ORDER BY id ASC"
    );

    if (!$stmt) return null;

    $stmt->bind_param("i", $cardId);
    $stmt->execute();
    $res = $stmt->get_result();

    $card['items'] = [];

    while ($row = $res->fetch_assoc()) {
        $card['items'][] = $row;
    }

    $stmt->close();

    return $card;
}

/* =========================================
   POST ACTIONS
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        die('Invalid security token. Please reload the page.');
    }

    $action = $_POST['action'] ?? '';
    $cardId = (int)($_POST['card_id'] ?? 0);

    if ($cardId < 1) {
        resRedirect('Invalid Result Card.');
    }

    $card = resLoadCard($adminConn, $cardId);

    if (!$card) {
        resRedirect('Result Card not found.');
    }

    /* -------------------------------------
       EDIT COMPLETE RESULT CARD
    ------------------------------------- */

    if ($action === 'edit') {

        if ($card['status'] === 'Approved') {
            resRedirect('Published Result cannot be edited directly. Contact the admin workflow.');
        }

        $remarks = trim($_POST['card_remarks'] ?? '');
        $items = $_POST['items'] ?? [];

        if (!is_array($items) || count($items) !== count($card['items'])) {
            resRedirect('Subject list is invalid.');
        }

        $stmt = $adminConn->prepare(
            "UPDATE result_cards
             SET status='Pending', published_at=NULL
             WHERE id=?"
        );

        $stmt->bind_param("i", $cardId);
        $stmt->execute();
        $stmt->close();

        foreach ($card['items'] as $oldItem) {

            $itemId = (int)$oldItem['id'];

            if (!isset($items[$itemId]) || !is_array($items[$itemId])) {
                resRedirect('A subject mark is missing.');
            }

            $total = (float)($items[$itemId]['total'] ?? 0);
            $obtained = (float)($items[$itemId]['obtained'] ?? -1);
            $pass = (float)($items[$itemId]['pass'] ?? 0);
            $itemRemarks = trim($items[$itemId]['remarks'] ?? '');

            if (
                $total <= 0 ||
                $obtained < 0 ||
                $obtained > $total ||
                $pass < 0 ||
                $pass > $total
            ) {
                resRedirect('Invalid marks for ' . $oldItem['subject_name']);
            }

            $percentage = ($obtained / $total) * 100;
            $grade = resGrade($percentage);

            $stmt = $adminConn->prepare(
                "UPDATE result_card_items
                 SET total_marks=?, obtained_marks=?,
                     pass_marks=?, grade=?, remarks=?
                 WHERE id=? AND result_card_id=?"
            );

            if (!$stmt) {
                resRedirect('Unable to prepare subject update.');
            }

            $stmt->bind_param(
                "dddssii",
                $total,
                $obtained,
                $pass,
                $grade,
                $itemRemarks,
                $itemId,
                $cardId
            );

            if (!$stmt->execute()) {
                $stmt->close();
                resRedirect('Unable to update subject marks.');
            }

            $stmt->close();
        }

        $stmt = $adminConn->prepare(
            "UPDATE result_cards
             SET status='Pending', published_at=NULL
             WHERE id=?"
        );
        $stmt->bind_param("i", $cardId);
        $stmt->execute();
        $stmt->close();

        resRedirect('Complete Result Card updated successfully.');
    }

    /* -------------------------------------
       REJECT RESULT CARD
    ------------------------------------- */

    if ($action === 'reject') {

        if ($card['status'] === 'Approved') {
            resRedirect('Published Result cannot be rejected here.');
        }

        $stmt = $adminConn->prepare(
            "UPDATE result_cards SET status='Rejected'
             WHERE id=?"
        );

        $stmt->bind_param("i", $cardId);
        $stmt->execute();
        $stmt->close();

        resRedirect('Result Card rejected.');
    }

    /* -------------------------------------
       PUBLISH RESULT TO STUDENT MODULE
    ------------------------------------- */

    if ($action === 'publish') {

        if ($card['status'] === 'Approved') {
            resRedirect('This Result Card is already published.');
        }

        if (empty($card['items'])) {
            resRedirect('This Result Card has no subject marks.');
        }

        $rollNo = $card['student_roll_no'];

        /* Find the real Student in Student Management */
        $stmt = $studentConn->prepare(
            "SELECT id, student_name, roll_no, email
             FROM students
             WHERE roll_no=?
             LIMIT 1"
        );

        if (!$stmt) {
            resRedirect('Unable to check Student database.');
        }

        $stmt->bind_param("s", $rollNo);
        $stmt->execute();
        $student = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$student) {
            resRedirect('Student was not found in Manage Students.');
        }

        if (
            !empty($card['student_email']) &&
            !empty($student['email']) &&
            strcasecmp($card['student_email'], $student['email']) !== 0
        ) {
            resRedirect('Student email verification failed.');
        }

        $studentId = (int)$student['id'];
        $className = $card['class_name'];
        $semester = $card['semester'] ?? '';
        $section = $card['section'] ?? '';

        /* Validate every subject before writing any grade */
        $publishRows = [];

        foreach ($card['items'] as $item) {

            $subject = $item['subject_name'];

            $stmt = $studentConn->prepare(
                "SELECT c.id
                 FROM classes c
                 INNER JOIN enrollments e ON e.class_id=c.id
                 WHERE e.student_id=?
                   AND c.class_name=?
                   AND c.subject=?
                   AND COALESCE(c.semester,'')=?
                   AND COALESCE(c.section,'')=?
                 LIMIT 1"
            );

            if (!$stmt) {
                resRedirect('Unable to verify Student class enrollment.');
            }

            $stmt->bind_param(
                "issss",
                $studentId,
                $className,
                $subject,
                $semester,
                $section
            );

            $stmt->execute();
            $class = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$class) {
                resRedirect(
                    'Student enrollment or subject class not found: ' . $subject .
                    '. No marks were published.'
                );
            }

            $publishRows[] = [
                'class_id' => (int)$class['id'],
                'marks' => (float)$item['obtained_marks'],
                'total' => (float)$item['total_marks'],
                'pass' => (float)$item['pass_marks'],
                'remarks' => (string)($item['remarks'] ?? '')
            ];
        }

        /*
         * All subjects and enrollments are validated.
         * Now update an existing grade for the exact student/class,
         * or insert one if no grade exists.
         */

        foreach ($publishRows as $row) {

            $classId = $row['class_id'];

            $stmt = $studentConn->prepare(
                "SELECT id FROM grades
                 WHERE student_id=? AND class_id=?
                 LIMIT 1"
            );

            if (!$stmt) {
                resRedirect('Unable to check existing Student grade.');
            }

            $stmt->bind_param("ii", $studentId, $classId);
            $stmt->execute();
            $existing = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($existing) {

                $gradeId = (int)$existing['id'];

                $stmt = $studentConn->prepare(
                    "UPDATE grades
                     SET marks=?, total_marks=?, pass_marks=?, remarks=?
                     WHERE id=? AND student_id=? AND class_id=?"
                );

                $stmt->bind_param(
                    "dddsi ii",
                    $row['marks'],
                    $row['total'],
                    $row['pass'],
                    $row['remarks'],
                    $gradeId,
                    $studentId,
                    $classId
                );

            } else {

                $stmt = $studentConn->prepare(
                    "INSERT INTO grades
                     (student_id, class_id, marks, total_marks, pass_marks, remarks)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "iiddds",
                    $studentId,
                    $classId,
                    $row['marks'],
                    $row['total'],
                    $row['pass'],
                    $row['remarks']
                );
            }

            if (!$stmt || !$stmt->execute()) {
                if ($stmt) $stmt->close();
                resRedirect('A Student grade could not be saved.');
            }

            $stmt->close();
        }

        /* Mark card published only after grade records are saved */
        $stmt = $adminConn->prepare(
            "UPDATE result_cards
             SET status='Approved', published_at=NOW()
             WHERE id=?"
        );

        $stmt->bind_param("i", $cardId);
        $stmt->execute();
        $stmt->close();

        resRedirect('Complete Result Card published to Student Module.');
    }
}

/* =========================================
   LOAD PREVIEW / EDIT CARD
========================================= */

$viewId = (int)($_GET['view'] ?? 0);
$editId = (int)($_GET['edit'] ?? 0);

$viewCard = $viewId ? resLoadCard($adminConn, $viewId) : null;
$editCard = $editId ? resLoadCard($adminConn, $editId) : null;

if ($viewId && !$viewCard) {
    resRedirect('Result Card not found.');
}

if ($editId && !$editCard) {
    resRedirect('Result Card not found.');
}

/* =========================================
   LOAD STUDENT / TEACHER DETAILS
========================================= */

function resStudent($studentConn, $rollNo) {
    $stmt = $studentConn->prepare(
        "SELECT id, student_name, roll_no, email, semester, section
         FROM students WHERE roll_no=? LIMIT 1"
    );

    if (!$stmt) return null;

    $stmt->bind_param("s", $rollNo);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row;
}

function resTeacher($teacherConn, $teacherId) {
    $stmt = $teacherConn->prepare(
        "SELECT full_name, email, employee_id
         FROM teachers WHERE id=? LIMIT 1"
    );

    if (!$stmt) return 'Teacher';

    $stmt->bind_param("i", $teacherId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row['full_name'] ?? 'Teacher';
}

/* =========================================
   REPORT CARD PREVIEW
========================================= */

if ($viewCard) {

    $student = resStudent($studentConn, $viewCard['student_roll_no']);
    $teacherName = resTeacher($teacherConn, (int)$viewCard['teacher_id']);

    $totalMarks = 0;
    $obtainedMarks = 0;
    $totalPassMarks = 0;

    foreach ($viewCard['items'] as $item) {
        $totalMarks += (float)$item['total_marks'];
        $obtainedMarks += (float)$item['obtained_marks'];
        $totalPassMarks += (float)$item['pass_marks'];
    }

    $percentage = $totalMarks > 0
        ? ($obtainedMarks / $totalMarks) * 100
        : 0;

    $overallGrade = resGrade($percentage);
    $passed = true;

    foreach ($viewCard['items'] as $item) {
        if ((float)$item['obtained_marks'] < (float)$item['pass_marks']) {
            $passed = false;
            break;
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Report Card | EduKernel</title>
        <link rel="stylesheet" href="../css/style.css">
        <link rel="stylesheet"
              href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
        <style>
            body{background:#edf4f8;padding:24px;font-family:Arial,sans-serif}
            .report-card{
                max-width:900px;margin:10px auto;background:#fff;
                border:6px double #327da3;padding:34px;
                box-shadow:0 10px 30px rgba(20,50,80,.09);
                position:relative;
            }
            .report-card:before,.report-card:after{
                content:"";position:absolute;width:75px;height:75px;
                border:2px solid #8bb9d0;border-radius:50%;
                opacity:.45;pointer-events:none
            }
            .report-card:before{top:12px;left:12px}
            .report-card:after{bottom:12px;right:12px}
            .report-head{text-align:center;margin-bottom:26px}
            .report-head h1{font-size:34px;margin:0;color:#173d5d;letter-spacing:1px}
            .report-head h2{font-size:19px;margin:7px 0;color:#367da5}
            .report-head p{font-size:12px;color:#64748b;margin:5px}
            .report-info{
                display:grid;grid-template-columns:1fr 1fr;
                gap:14px 25px;margin:25px 0 30px;font-size:13px
            }
            .report-info div{border-bottom:1px solid #cbd5e1;padding:7px 0}
            .report-info strong{color:#29465f}
            .report-table{width:100%;border-collapse:collapse;font-size:12px}
            .report-table th{background:#173e60;color:#fff;padding:11px 8px}
            .report-table td{border:1px solid #9db4c5;padding:10px 8px;text-align:center}
            .report-table td:first-child{text-align:left}
            .report-summary{
                display:grid;grid-template-columns:repeat(4,1fr);
                gap:10px;margin:22px 0
            }
            .report-summary div{background:#eaf4fa;padding:13px;text-align:center}
            .report-summary span{font-size:11px;color:#61788c}
            .report-summary strong{display:block;font-size:20px;color:#173e60;margin-top:7px}
            .report-comments{border-bottom:1px solid #8296a6;padding:12px 0;min-height:45px}
            .report-bottom{display:flex;justify-content:space-between;margin-top:35px;font-size:12px}
            .report-actions{text-align:center;margin:20px}
            .report-actions button{
                border:0;border-radius:7px;padding:11px 20px;
                background:#216b9d;color:#fff;cursor:pointer;margin:4px
            }
            @media(max-width:600px){
                .report-card{padding:18px}
                .report-summary{grid-template-columns:repeat(2,1fr)}
                .report-info{grid-template-columns:1fr}
                .report-table{font-size:10px}
            }
            @media print{
                body{background:#fff;padding:0}
                .report-card{max-width:none;margin:0;box-shadow:none;min-height:270mm}
                .report-actions{display:none}
                @page{size:A4 portrait;margin:10mm}
            }
        </style>
    </head>
    <body class="admin-portal">

    <div class="report-card">

        <div class="report-head">
            <h1>REPORT CARD</h1>
            <h2>EDUKERNEL SCHOOL</h2>
            <p><?= resEscape($viewCard['academic_year']) ?> ·
               <?= resEscape($viewCard['exam_type']) ?></p>
        </div>

        <div class="report-info">
            <div><strong>Student Name:</strong>
                <?= resEscape($student['student_name'] ?? 'Student') ?></div>
            <div><strong>Roll Number:</strong>
                <?= resEscape($viewCard['student_roll_no']) ?></div>
            <div><strong>Class:</strong>
                <?= resEscape($viewCard['class_name']) ?></div>
            <div><strong>Section:</strong>
                <?= resEscape($viewCard['section']) ?></div>
            <div><strong>Semester:</strong>
                <?= resEscape($viewCard['semester']) ?></div>
            <div><strong>Teacher Name:</strong>
                <?= resEscape($teacherName) ?></div>
        </div>

        <h3 style="color:#173e60;font-size:15px">SUBJECT-WISE MARKS</h3>

        <table class="report-table">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Total Marks</th>
                    <th>Obtained</th>
                    <th>Grade</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($viewCard['items'] as $item): ?>
                <tr>
                    <td><?= resEscape($item['subject_name']) ?></td>
                    <td><?= resEscape($item['total_marks']) ?></td>
                    <td><?= resEscape($item['obtained_marks']) ?></td>
                    <td><?= resEscape($item['grade']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="report-summary">
            <div><span>Total Marks</span>
                <strong><?= number_format($totalMarks, 2) ?></strong></div>
            <div><span>Obtained Marks</span>
                <strong><?= number_format($obtainedMarks, 2) ?></strong></div>
            <div><span>Percentage</span>
                <strong><?= number_format($percentage, 2) ?>%</strong></div>
            <div><span>Overall Grade</span>
                <strong><?= resEscape($overallGrade) ?></strong></div>
        </div>

        <p><strong>Result:</strong>
            <?= $passed ? 'PASS' : 'NEEDS IMPROVEMENT' ?></p>

        <h3 style="font-size:14px;color:#173e60">TEACHER'S COMMENTS</h3>

        <?php foreach ($viewCard['items'] as $item): ?>
            <?php if (!empty($item['remarks'])): ?>
                <p class="report-comments">
                    <strong><?= resEscape($item['subject_name']) ?>:</strong>
                    <?= resEscape($item['remarks']) ?>
                </p>
            <?php endif; ?>
        <?php endforeach; ?>

        <div class="report-bottom">
            <div>
                <strong>Result Status:</strong>
                <?= resEscape($viewCard['status']) ?>
            </div>
            <div>
                <strong>Teacher:</strong>
                <?= resEscape($teacherName) ?>
            </div>
        </div>

    </div>

    <div class="report-actions">
        <button onclick="window.print()">
            <i class="fa-solid fa-print"></i> Print Report Card
        </button>
        <button onclick="window.close()">Close</button>
    </div>

    </body>
    </html>
    <?php
    exit;
}

/* =========================================
   LOAD ALL RESULT CARDS
========================================= */

$cards = [];
$pendingCount = 0;
$publishedCount = 0;
$rejectedCount = 0;

$result = $adminConn->query(
    "SELECT * FROM result_cards ORDER BY submitted_at DESC, id DESC"
);

if ($result) {
    while ($row = $result->fetch_assoc()) {

        $row['items'] = [];

        $stmt = $adminConn->prepare(
            "SELECT subject_name, total_marks, obtained_marks, grade
             FROM result_card_items
             WHERE result_card_id=? ORDER BY id ASC"
        );

        if ($stmt) {
            $stmt->bind_param("i", $row['id']);
            $stmt->execute();
            $itemsResult = $stmt->get_result();

            while ($item = $itemsResult->fetch_assoc()) {
                $row['items'][] = $item;
            }

            $stmt->close();
        }

        $row['teacher_name'] = resTeacher(
            $teacherConn,
            (int)$row['teacher_id']
        );

        $row['student'] = resStudent(
            $studentConn,
            $row['student_roll_no']
        );

        $row['total_marks'] = 0;
        $row['obtained_marks'] = 0;

        foreach ($row['items'] as $item) {
            $row['total_marks'] += (float)$item['total_marks'];
            $row['obtained_marks'] += (float)$item['obtained_marks'];
        }

        if ($row['status'] === 'Pending') $pendingCount++;
        if ($row['status'] === 'Approved') $publishedCount++;
        if ($row['status'] === 'Rejected') $rejectedCount++;

        $cards[] = $row;
    }
    $result->free();
}

$message = $_GET['msg'] ?? '';

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Results Management | EduKernel</title>

<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet"
 href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body class="admin-portal teacher-dashboard-page results-page">

<div class="teacher-dashboard">

<header class="dashboard-header">
    <div class="dashboard-brand">
        <i class="fa-solid fa-graduation-cap"></i>
        <span>Class Management System</span>
    </div>

    <div class="dashboard-page-title">Results Management</div>

    <div class="dashboard-header-right">
        <button class="dashboard-icon-button" type="button"
                id="notificationButton">
            <i class="fa-regular fa-bell"></i>
            <span class="notification-dot"></span>
        </button>

        <button class="teacher-profile-button"
                id="teacherProfileButton" type="button">
            <span class="teacher-avatar">
                <i class="fa-solid fa-user-shield"></i>
            </span>
            <span class="teacher-profile-text">
                <strong><?= resEscape($adminName) ?></strong>
                <small>Administrator</small>
            </span>
            <i class="fa-solid fa-chevron-down profile-chevron"></i>
        </button>

        <div class="teacher-profile-dropdown"
             id="teacherProfileDropdown">
            <a href="profile.php">My Profile</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>
</header>

<div class="dashboard-layout">

<aside class="dashboard-sidebar">
<nav class="dashboard-navigation">

    <a href="admin_dashboard.php" class="dashboard-nav-link">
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

    <a href="manage_results.php"
       class="dashboard-nav-link active">
        <i class="fa-solid fa-chart-column"></i>
        <span>Results</span>
    </a>

    <a href="settings.php" class="dashboard-nav-link">
        <i class="fa-solid fa-gear"></i>
        <span>Settings</span>
    </a>

</nav>

<a href="logout.php" class="dashboard-nav-link dashboard-logout">
    <i class="fa-solid fa-right-from-bracket"></i>
    <span>Logout</span>
</a>
</aside>

<main class="dashboard-main results-main">

<section class="results-heading">
    <div>
        <span class="results-eyebrow">EDUKERNEL / ACADEMICS</span>
        <h1>Results Management</h1>
        <p>Review, edit, approve and publish complete student report cards.</p>
    </div>
</section>

<?php if ($message): ?>
<div class="results-alert">
    <i class="fa-solid fa-circle-info"></i>
    <?= resEscape($message) ?>
</div>
<?php endif; ?>

<section class="results-stats">
    <div class="results-stat">
        <span><i class="fa-solid fa-hourglass-half"></i> Pending</span>
        <strong><?= $pendingCount ?></strong>
    </div>
    <div class="results-stat">
        <span><i class="fa-solid fa-circle-check"></i> Published</span>
        <strong><?= $publishedCount ?></strong>
    </div>
    <div class="results-stat">
        <span><i class="fa-solid fa-file-lines"></i> Total Result Cards</span>
        <strong><?= count($cards) ?></strong>
    </div>
</section>

<?php if ($editCard): ?>

<section class="results-panel">
    <div class="results-panel-heading">
        <div>
            <h2>Edit Complete Result Card</h2>
            <p>
                <?= resEscape($editCard['student_roll_no']) ?> ·
                <?= resEscape($editCard['class_name']) ?>
            </p>
        </div>
        <a href="manage_results.php">Cancel</a>
    </div>

    <?php if ($editCard['status'] === 'Approved'): ?>
        <div class="results-alert">
            This card is already published. It cannot be edited here.
        </div>
    <?php else: ?>

    <form method="post">
        <input type="hidden" name="csrf" value="<?= resEscape($csrf) ?>">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="card_id" value="<?= (int)$editCard['id'] ?>">

        <div class="results-table-wrap">
        <table class="results-table">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Total Marks</th>
                    <th>Obtained Marks</th>
                    <th>Pass Marks</th>
                    <th>Comments</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($editCard['items'] as $item): ?>
                <tr>
                    <td>
                        <strong><?= resEscape($item['subject_name']) ?></strong>
                        <input type="hidden"
                               name="items[<?= (int)$item['id'] ?>][subject]"
                               value="<?= resEscape($item['subject_name']) ?>">
                    </td>
                    <td>
                        <input type="number" min="1" step="0.01"
                               name="items[<?= (int)$item['id'] ?>][total]"
                               value="<?= resEscape($item['total_marks']) ?>"
                               required>
                    </td>
                    <td>
                        <input type="number" min="0" step="0.01"
                               name="items[<?= (int)$item['id'] ?>][obtained]"
                               value="<?= resEscape($item['obtained_marks']) ?>"
                               required>
                    </td>
                    <td>
                        <input type="number" min="0" step="0.01"
                               name="items[<?= (int)$item['id'] ?>][pass]"
                               value="<?= resEscape($item['pass_marks']) ?>"
                               required>
                    </td>
                    <td>
                        <input type="text"
                               name="items[<?= (int)$item['id'] ?>][remarks]"
                               value="<?= resEscape($item['remarks']) ?>">
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <button class="results-btn primary" type="submit">
            <i class="fa-solid fa-save"></i> Save Complete Result
        </button>
    </form>
    <?php endif; ?>
</section>

<?php endif; ?>

<section class="results-panel">

    <div class="results-panel-heading">
        <div>
            <h2>Student Result Cards</h2>
            <p>One student, one complete result card per examination.</p>
        </div>
    </div>

    <div class="results-table-wrap">
    <table class="results-table">
        <thead>
            <tr>
                <th>Student</th>
                <th>Roll No.</th>
                <th>Class / Section</th>
                <th>Teacher</th>
                <th>Subjects</th>
                <th>Total Obtained</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

        <?php if (!$cards): ?>
            <tr>
                <td colspan="8" class="results-empty">
                    No Result Cards found.
                </td>
            </tr>
        <?php endif; ?>

        <?php foreach ($cards as $card): ?>
            <tr>
                <td>
                    <strong>
                        <?= resEscape($card['student']['student_name'] ?? 'Student') ?>
                    </strong>
                </td>

                <td><?= resEscape($card['student_roll_no']) ?></td>

                <td>
                    <?= resEscape($card['class_name']) ?>
                    <small>/ <?= resEscape($card['section']) ?></small>
                </td>

                <td><?= resEscape($card['teacher_name']) ?></td>

                <td><?= count($card['items']) ?> Subjects</td>

                <td>
                    <?= number_format($card['obtained_marks'], 2) ?>
                    /
                    <?= number_format($card['total_marks'], 2) ?>
                </td>

                <td>
                    <span class="results-status <?= strtolower($card['status']) ?>">
                        <?= resEscape($card['status']) ?>
                    </span>
                </td>

                <td>
                    <div class="results-actions">

                        <a class="results-icon-btn view"
                           title="View Report Card"
                           target="_blank"
                           href="manage_results.php?view=<?= (int)$card['id'] ?>">
                            <i class="fa-solid fa-eye"></i>
                        </a>

                        <?php if ($card['status'] !== 'Approved'): ?>

                        <a class="results-icon-btn edit"
                           title="Edit Complete Result"
                           href="manage_results.php?edit=<?= (int)$card['id'] ?>">
                            <i class="fa-solid fa-pen"></i>
                        </a>

                        <form method="post"
                              onsubmit="return confirm('Publish this complete Result Card to the Student Module?')">
                            <input type="hidden" name="csrf"
                                   value="<?= resEscape($csrf) ?>">
                            <input type="hidden" name="card_id"
                                   value="<?= (int)$card['id'] ?>">
                            <input type="hidden" name="action" value="publish">

                            <button class="results-icon-btn publish"
                                    title="Approve and Publish">
                                <i class="fa-solid fa-paper-plane"></i>
                            </button>
                        </form>

                        <form method="post"
                              onsubmit="return confirm('Reject this complete Result Card?')">
                            <input type="hidden" name="csrf"
                                   value="<?= resEscape($csrf) ?>">
                            <input type="hidden" name="card_id"
                                   value="<?= (int)$card['id'] ?>">
                            <input type="hidden" name="action" value="reject">

                            <button class="results-icon-btn reject"
                                    title="Reject Result">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </form>

                        <?php endif; ?>

                    </div>
                </td>
            </tr>
        <?php endforeach; ?>

        </tbody>
    </table>
    </div>

</section>

<footer class="results-footer">
    EduKernel · Results Management
</footer>

</main>
</div>
</div>

<script src="../js/script.js"></script>
</body>
</html>
