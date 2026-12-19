<?php
session_start();
require_once "../teacher_db.php";

// Student login/admin records live in class_management. Attendance records and
// the synchronized subject catalog live in teacher_classs_management.
$studentConn = new mysqli("localhost", "root", "", "class_management");
if ($studentConn->connect_error) { die("Student database connection failed."); }
$studentConn->set_charset("utf8mb4");
$attendanceConn = new mysqli("localhost", "root", "", "teacher_classs_management");
if ($attendanceConn->connect_error) { die("Attendance database connection failed."); }
$attendanceConn->set_charset("utf8mb4");

// Older installations may not yet have a stream column; add it without dropping data.
$streamColumnCheck = $studentConn->query("SHOW COLUMNS FROM students LIKE 'stream'");
if ($streamColumnCheck && $streamColumnCheck->num_rows === 0) {
    $studentConn->query("ALTER TABLE students ADD COLUMN stream VARCHAR(50) NULL AFTER password");
}

/* AUTHENTICATION */
if (!isset($_SESSION["teacher_id"])) {
    header("Location: teacher_login.html");
    exit;
}

$teacher_id = (int)$_SESSION["teacher_id"];

/* HELPER */
function attendanceSubjectSemester($value) {
    $value = trim((string)$value);
    if (preg_match('/^(\d+)(?:st|nd|rd|th)?(?:\s*Semester)?$/i', $value, $m)) {
        $n = (int)$m[1];
        $suffix = ($n % 100 >= 11 && $n % 100 <= 13) ? 'th' : (($n % 10 === 1) ? 'st' : (($n % 10 === 2) ? 'nd' : (($n % 10 === 3) ? 'rd' : 'th')));
        return $n . $suffix . ' Semester';
    }
    return $value;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirectAttendance($params = []) {
    header("Location: attendance.php?" . http_build_query($params));
    exit;
}

/* CSRF */
if (empty($_SESSION["attendance_csrf"])) {
    $_SESSION["attendance_csrf"] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION["attendance_csrf"];

/* FLASH MESSAGE */
$success = $_SESSION["attendance_success"] ?? "";
$error = $_SESSION["attendance_error"] ?? "";

unset($_SESSION["attendance_success"], $_SESSION["attendance_error"]);

/* SELECTED FILTERS */
$selectedStream = trim($_GET["stream"] ?? "");
$selectedSemester = trim($_GET["semester"] ?? "");
$selectedSection = trim($_GET["section"] ?? "");
$selectedSubject = (int)($_GET["subject_id"] ?? 0);
$selectedDate = $_GET["attendance_date"] ?? date("Y-m-d");

/* VALIDATE DATE */
$dateObject = DateTime::createFromFormat("Y-m-d", $selectedDate);

if (!$dateObject || $dateObject->format("Y-m-d") !== $selectedDate) {
    $selectedDate = date("Y-m-d");
}

/* FETCH STREAMS */
$streams = [];

$result = $studentConn->query("
    SELECT DISTINCT stream
    FROM students
    WHERE stream IS NOT NULL AND TRIM(stream) != ''
    ORDER BY stream
");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $streams[] = $row["stream"];
    }
}

/* FETCH SEMESTERS */
$semesters = [];

if ($selectedStream !== "") {

    $stmt = $studentConn->prepare("
        SELECT DISTINCT semester
        FROM students
        WHERE stream = ?
        AND semester IS NOT NULL
        AND TRIM(semester) != ''
        ORDER BY semester
    ");

    $stmt->bind_param("s", $selectedStream);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $semesters[] = $row["semester"];
    }

    $stmt->close();
}

/* SECTIONS: derive the available section labels from the actual student records.
   Do not hard-code K1/K2/K3: existing records may use A/B/C or other labels. */
$sections = [];
if ($selectedStream !== "" && $selectedSemester !== "") {
    $sectionStmt = $studentConn->prepare("
        SELECT DISTINCT section
        FROM students
        WHERE stream = ?
          AND semester = ?
          AND section IS NOT NULL
          AND TRIM(section) <> ''
        ORDER BY section
    ");
    if ($sectionStmt) {
        $sectionStmt->bind_param("ss", $selectedStream, $selectedSemester);
        $sectionStmt->execute();
        $sectionResult = $sectionStmt->get_result();
        while ($sectionRow = $sectionResult->fetch_assoc()) {
            $sections[] = trim($sectionRow["section"]);
        }
        $sectionStmt->close();
    }
}

/* FETCH SUBJECTS */
$subjects = [];

if ($selectedStream !== "" && $selectedSemester !== "") {

    $subjectSemester = attendanceSubjectSemester($selectedSemester);
    $stmt = $attendanceConn->prepare("
        SELECT id, subject_name, subject_code
        FROM subjects
        WHERE stream = ?
        AND semester = ?
        ORDER BY subject_name
    ");

    $stmt->bind_param("ss", $selectedStream, $subjectSemester);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;
    }

    $stmt->close();
}

/* FETCH STUDENTS DIRECTLY */
$students = [];
$studentFetchMessage = "";
if ($selectedStream === "" && empty($streams)) {
    $studentFetchMessage = "No Stream is assigned to any student yet. Go to Admin > Manage Students, edit each student, and assign Stream, Semester and Section.";
} elseif ($selectedStream !== "" && $selectedSemester !== "" && empty($sections)) {
    $studentFetchMessage = "No Section is assigned for this Stream and Semester. Check the student's Section in Admin > Manage Students.";
}

if ($selectedStream !== "" && $selectedSemester !== "" && $selectedSection !== "") {

    $stmt = $studentConn->prepare("
        SELECT id, student_name, roll_no, email
        FROM students
        WHERE stream = ?
        AND semester = ?
        AND section = ?
        ORDER BY roll_no ASC
    ");

    $stmt->bind_param("sss", $selectedStream, $selectedSemester, $selectedSection);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }

    $stmt->close();
}

/* SAVE ATTENDANCE */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_attendance"])) {

    $postStream = trim($_POST["stream"] ?? "");
    $postSemester = trim($_POST["semester"] ?? "");
    $postSection = trim($_POST["section"] ?? "");
    $postSubject = (int)($_POST["subject_id"] ?? 0);
    $postDate = $_POST["attendance_date"] ?? "";

    $postDateObject = DateTime::createFromFormat("Y-m-d", $postDate);

    $redirectParams = [
        "stream" => $postStream,
        "semester" => $postSemester,
        "section" => $postSection,
        "subject_id" => $postSubject,
        "attendance_date" => $postDate
    ];

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($csrf_token, $_POST["csrf_token"])
    ) {
        $_SESSION["attendance_error"] = "Invalid security token.";
        redirectAttendance($redirectParams);
    }

    if (
        $postStream === "" ||
        $postSemester === "" ||
        $postSection === "" ||
        $postSubject <= 0 ||
        !$postDateObject ||
        $postDateObject->format("Y-m-d") !== $postDate
    ) {
        $_SESSION["attendance_error"] = "Please select all details correctly.";
        redirectAttendance($redirectParams);
    }

    /* VERIFY SUBJECT */
    $subjectCheck = $attendanceConn->prepare("
        SELECT id FROM subjects
        WHERE id = ? AND stream = ? AND semester = ?
        LIMIT 1
    ");

    $subjectSemester = attendanceSubjectSemester($postSemester);
    $subjectCheck->bind_param("iss", $postSubject, $postStream, $subjectSemester);
    $subjectCheck->execute();

    $validSubject = $subjectCheck->get_result()->num_rows > 0;
    $subjectCheck->close();

    if (!$validSubject) {
        $_SESSION["attendance_error"] = "Invalid subject selected.";
        redirectAttendance($redirectParams);
    }

    /* FETCH VALID STUDENTS */
    $validStudents = [];

    $studentCheck = $studentConn->prepare("
        SELECT id FROM students
        WHERE stream = ? AND semester = ? AND section = ?
    ");

    $studentCheck->bind_param("sss", $postStream, $postSemester, $postSection);
    $studentCheck->execute();

    $result = $studentCheck->get_result();

    while ($row = $result->fetch_assoc()) {
        $validStudents[] = (int)$row["id"];
    }

    $studentCheck->close();

    if (empty($validStudents)) {
        $_SESSION["attendance_error"] = "No students found.";
        redirectAttendance($redirectParams);
    }

    /* SAVE RECORDS */
    $attendanceConn->begin_transaction();

    try {

        $savedCount = 0;

        foreach ($validStudents as $studentId) {

            $status = $_POST["attendance"][$studentId] ?? "";

            if (!in_array($status, ["Present", "Absent", "Late"], true)) {
                continue;
            }

            /* CHECK EXISTING RECORD */
            $check = $attendanceConn->prepare("
                SELECT id FROM attendance
                WHERE student_id = ?
                AND subject_id = ?
                AND attendance_date = ?
                LIMIT 1
            ");

            $check->bind_param("iis", $studentId, $postSubject, $postDate);
            $check->execute();

            $existing = $check->get_result()->fetch_assoc();
            $check->close();

            if ($existing) {

                $attendanceId = (int)$existing["id"];

                $update = $attendanceConn->prepare("
                    UPDATE attendance
                    SET status = ?,
                        semester = ?,
                        stream = ?,
                        section = ?,
                        marked_by = ?,
                        updated_at = NOW()
                    WHERE id = ?
                ");

                $update->bind_param(
                    "ssssii",
                    $status,
                    $postSemester,
                    $postStream,
                    $postSection,
                    $teacher_id,
                    $attendanceId
                );

                $update->execute();
                $update->close();

            } else {

                $insert = $attendanceConn->prepare("
                    INSERT INTO attendance
                    (
                        student_id,
                        subject_id,
                        attendance_date,
                        semester,
                        stream,
                        section,
                        status,
                        marked_by
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $insert->bind_param(
                    "iisssssi",
                    $studentId,
                    $postSubject,
                    $postDate,
                    $postSemester,
                    $postStream,
                    $postSection,
                    $status,
                    $teacher_id
                );

                $insert->execute();
                $insert->close();
            }

            $savedCount++;
        }

        $attendanceConn->commit();

        $_SESSION["attendance_success"] =
            "Attendance saved successfully! Total students: " . $savedCount;

    } catch (Exception $ex) {

        $attendanceConn->rollback();

        $_SESSION["attendance_error"] =
            "Attendance could not be saved: " . $ex->getMessage();
    }

    redirectAttendance($redirectParams);
}

/* FETCH EXISTING ATTENDANCE */
$existingAttendance = [];

if ($selectedSubject > 0 && !empty($students)) {

    $stmt = $attendanceConn->prepare("
        SELECT student_id, status
        FROM attendance
        WHERE subject_id = ?
        AND attendance_date = ?
        AND stream = ?
        AND semester = ?
        AND section = ?
    ");

    $stmt->bind_param(
        "issss",
        $selectedSubject,
        $selectedDate,
        $selectedStream,
        $selectedSemester,
        $selectedSection
    );

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $existingAttendance[(int)$row["student_id"]] = $row["status"];
    }

    $stmt->close();
}

/* SUMMARY */
$totalPresent = 0;
$totalAbsent = 0;
$totalLate = 0;

foreach ($existingAttendance as $status) {
    if ($status === "Present") $totalPresent++;
    if ($status === "Absent") $totalAbsent++;
    if ($status === "Late") $totalLate++;
}

/* ATTENDANCE HISTORY */
$history = [];

if ($selectedStream !== "" && $selectedSemester !== "" && $selectedSection !== "") {

    $stmt = $attendanceConn->prepare("
        SELECT
            a.id,
            a.attendance_date,
            a.status,
            s.student_name,
            s.roll_no,
            sub.subject_name
        FROM attendance a
        INNER JOIN class_management.students s ON s.id = a.student_id
        LEFT JOIN subjects sub ON sub.id = a.subject_id
        WHERE a.stream = ?
        AND a.semester = ?
        AND a.section = ?
        ORDER BY a.attendance_date DESC, a.id DESC
        LIMIT 100
    ");

    $stmt->bind_param("sss", $selectedStream, $selectedSemester, $selectedSection);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $history[] = $row;
    }

    $stmt->close();
}

/* STUDENT WARNING */
$studentWarnings = [];

if (
    $selectedStream !== "" &&
    $selectedSemester !== "" &&
    $selectedSection !== "" &&
    $selectedSubject > 0
) {

    $stmt = $attendanceConn->prepare("
        SELECT
            s.id,
            s.student_name,
            s.roll_no,
            COUNT(a.id) AS total_classes,
            SUM(
                CASE
                    WHEN a.status IN ('Present', 'Late') THEN 1
                    ELSE 0
                END
            ) AS attended_classes
        FROM class_management.students s
        LEFT JOIN teacher_classs_management.attendance a
            ON a.student_id = s.id
            AND a.subject_id = ?
            AND a.stream = s.stream
            AND a.semester = s.semester
            AND a.section = s.section
        WHERE s.stream = ?
        AND s.semester = ?
        AND s.section = ?
        GROUP BY s.id, s.student_name, s.roll_no
        ORDER BY s.roll_no ASC
    ");

    $stmt->bind_param(
        "isss",
        $selectedSubject,
        $selectedStream,
        $selectedSemester,
        $selectedSection
    );

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $total = (int)$row["total_classes"];
        $attended = (int)$row["attended_classes"];

        $percentage = $total > 0
            ? ($attended / $total) * 100
            : 0;

        if ($total === 0) {
            $status = "Not Marked";
            $statusClass = "not-marked";
        } elseif ($percentage > 75) {
            $status = "Safe";
            $statusClass = "safe";
        } elseif ($percentage >= 40) {
            $status = "Warning";
            $statusClass = "warning";
        } else {
            $status = "Defaulter";
            $statusClass = "defaulter";
        }

        $row["percentage"] = round($percentage, 2);
        $row["attendance_status"] = $status;
        $row["status_class"] = $statusClass;

        $studentWarnings[] = $row;
    }

    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Attendance Management</title>

<link rel="stylesheet" href="../css/style.css">

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

.attendance-container {
    max-width: 1300px;
    margin: 30px auto;
    padding: 20px;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 15px;
}

.page-header h1 {
    color: #183b66;
    margin: 0;
}

.back-btn {
    background: #183b66;
    color: white;
    text-decoration: none;
    padding: 10px 18px;
    border-radius: 8px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.08);
}

.card h2 {
    color: #183b66;
    margin-top: 0;
    margin-bottom: 20px;
}

.filter-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 15px;
}

.form-group label {
    display: block;
    font-weight: 600;
    margin-bottom: 8px;
    color: #34495e;
}

.form-group select,
.form-group input {
    width: 100%;
    padding: 11px;
    border: 1px solid #ccd6e0;
    border-radius: 7px;
    background: white;
    box-sizing: border-box;
}

.btn {
    border: none;
    padding: 11px 18px;
    border-radius: 7px;
    cursor: pointer;
    font-weight: 600;
}

.primary-btn {
    background: #1769aa;
    color: white;
}

.present-btn {
    background: #198754;
    color: white;
}

.absent-btn {
    background: #dc3545;
    color: white;
}

.summary-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
}

.summary-box {
    padding: 20px;
    border-radius: 10px;
    text-align: center;
    background: #f3f7fc;
}

.summary-box h3 {
    margin: 0 0 8px;
    color: #183b66;
}

.summary-box p {
    font-size: 25px;
    font-weight: bold;
    margin: 0;
}

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

th, td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #e5eaf0;
}

th {
    background: #edf4fb;
    color: #183b66;
}

.status-options {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.status-options label {
    cursor: pointer;
    font-size: 14px;
}

.status-options input {
    margin-right: 4px;
}

.alert {
    padding: 13px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.alert-success {
    background: #d1e7dd;
    color: #0f5132;
}

.alert-error {
    background: #f8d7da;
    color: #842029;
}

.empty-message {
    padding: 20px;
    text-align: center;
    background: #f5f7fa;
    border-radius: 8px;
    color: #666;
}

.action-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}

.save-area {
    margin-top: 20px;
    text-align: right;
}

/* HISTORY AND WARNING SIDE BY SIDE */

.history-warning-grid {
    display: grid;
    grid-template-columns: 1.4fr 1fr;
    gap: 20px;
    align-items: start;
}

.history-warning-grid .card {
    min-width: 0;
}

/* COMPACT WARNING TABLE */

.warning-table {
    min-width: 420px;
}

.warning-table th,
.warning-table td {
    padding: 9px 8px;
    font-size: 13px;
    white-space: nowrap;
}

.warning-status {
    font-weight: bold;
}

.warning-status.safe {
    color: #198754;
}

.warning-status.warning {
    color: #d18a00;
}

.warning-status.defaulter {
    color: #dc3545;
}

.warning-status.not-marked {
    color: #777;
}

@media(max-width: 1000px) {
    .filter-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .history-warning-grid {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 600px) {
    .filter-grid {
        grid-template-columns: 1fr;
    }

    .summary-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

</style>

</head>

<body>

<div class="attendance-container">

    <!-- HEADER -->

    <div class="page-header">

        <h1>
            <i class="fas fa-calendar-check"></i>
            Attendance Management
        </h1>

        <a href="teacher_dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i>
            Dashboard
        </a>

    </div>


    <!-- MESSAGES -->

    <?php if ($success !== ""): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?= e($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?= e($error) ?>
        </div>
    <?php endif; ?>


    <?php if ($studentFetchMessage !== ""): ?>
        <div class="alert alert-error"><?= e($studentFetchMessage) ?></div>
    <?php endif; ?>

    <!-- FILTERS -->

    <div class="card">

        <h2><i class="fas fa-filter"></i> Select Class Details</h2>

        <form method="GET" action="attendance.php">

            <div class="filter-grid">

                <div class="form-group">
                    <label>Stream</label>

                    <select name="stream" onchange="this.form.submit()" required>
                        <option value="">Select Stream</option>

                        <?php foreach ($streams as $stream): ?>
                            <option value="<?= e($stream) ?>"
                                <?= $selectedStream === $stream ? "selected" : "" ?>>
                                <?= e($stream) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>


                <div class="form-group">
                    <label>Semester</label>

                    <select name="semester" onchange="this.form.submit()" required>
                        <option value="">Select Semester</option>

                        <?php foreach ($semesters as $semester): ?>
                            <option value="<?= e($semester) ?>"
                                <?= $selectedSemester === $semester ? "selected" : "" ?>>
                                <?= e($semester) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>


                <div class="form-group">
                    <label>Section</label>

                    <select name="section" onchange="this.form.submit()" required>
                        <option value="">Select Section</option>

                        <?php foreach ($sections as $section): ?>
                            <option value="<?= e($section) ?>"
                                <?= $selectedSection === $section ? "selected" : "" ?>>
                                <?= e($section) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>


                <div class="form-group">
                    <label>Subject</label>

                    <select name="subject_id" onchange="this.form.submit()" required>
                        <option value="">Select Subject</option>

                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?= (int)$subject["id"] ?>"
                                <?= $selectedSubject === (int)$subject["id"] ? "selected" : "" ?>>
                                <?= e($subject["subject_name"]) ?>
                                (<?= e($subject["subject_code"]) ?>)
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>


                <div class="form-group">
                    <label>Attendance Date</label>

                    <input type="date"
                        name="attendance_date"
                        value="<?= e($selectedDate) ?>"
                        onchange="this.form.submit()"
                        required>
                </div>

            </div>

        </form>

    </div>


    <!-- SUMMARY -->

    <div class="card">

        <h2><i class="fas fa-chart-pie"></i> Attendance Summary</h2>

        <div class="summary-grid">

            <div class="summary-box">
                <h3>Total Students</h3>
                <p><?= count($students) ?></p>
            </div>

            <div class="summary-box">
                <h3>Present</h3>
                <p><?= $totalPresent ?></p>
            </div>

            <div class="summary-box">
                <h3>Absent</h3>
                <p><?= $totalAbsent ?></p>
            </div>

            <div class="summary-box">
                <h3>Late</h3>
                <p><?= $totalLate ?></p>
            </div>

        </div>

    </div>


    <!-- MARK ATTENDANCE -->

    <div class="card">

        <h2><i class="fas fa-user-check"></i> Mark Attendance</h2>

        <?php if (
            $selectedStream === "" ||
            $selectedSemester === "" ||
            $selectedSection === "" ||
            $selectedSubject <= 0
        ): ?>

            <div class="empty-message">
                Please select Stream, Semester, Section and Subject first.
            </div>

        <?php elseif (empty($students)): ?>

            <div class="empty-message">
                <h3>No Students Found</h3>
                No students are registered for this selection.
            </div>

        <?php else: ?>

            <form method="POST" action="attendance.php">

                <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                <input type="hidden" name="stream" value="<?= e($selectedStream) ?>">
                <input type="hidden" name="semester" value="<?= e($selectedSemester) ?>">
                <input type="hidden" name="section" value="<?= e($selectedSection) ?>">
                <input type="hidden" name="subject_id" value="<?= $selectedSubject ?>">
                <input type="hidden" name="attendance_date" value="<?= e($selectedDate) ?>">

                <div class="action-buttons">

                    <button type="button" class="btn present-btn"
                        onclick="setAllAttendance('Present')">
                        <i class="fas fa-check"></i> All Present
                    </button>

                    <button type="button" class="btn absent-btn"
                        onclick="setAllAttendance('Absent')">
                        <i class="fas fa-times"></i> All Absent
                    </button>

                </div>


                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>Sl No.</th>
                                <th>Roll No.</th>
                                <th>Student Name</th>
                                <th>Attendance Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php $i = 1; ?>

                            <?php foreach ($students as $student): ?>

                                <?php
                                $studentId = (int)$student["id"];
                                $currentStatus = $existingAttendance[$studentId] ?? "Present";
                                ?>

                                <tr>

                                    <td><?= $i++ ?></td>

                                    <td><?= e($student["roll_no"]) ?></td>

                                    <td><?= e($student["student_name"]) ?></td>

                                    <td>

                                        <div class="status-options">

                                            <label>
                                                <input type="radio"
                                                    name="attendance[<?= $studentId ?>]"
                                                    value="Present"
                                                    <?= $currentStatus === "Present" ? "checked" : "" ?>>
                                                Present
                                            </label>

                                            <label>
                                                <input type="radio"
                                                    name="attendance[<?= $studentId ?>]"
                                                    value="Absent"
                                                    <?= $currentStatus === "Absent" ? "checked" : "" ?>>
                                                Absent
                                            </label>

                                            <label>
                                                <input type="radio"
                                                    name="attendance[<?= $studentId ?>]"
                                                    value="Late"
                                                    <?= $currentStatus === "Late" ? "checked" : "" ?>>
                                                Late
                                            </label>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>


                <div class="save-area">

                    <button type="submit" name="save_attendance"
                        class="btn primary-btn">
                        <i class="fas fa-save"></i> Save Attendance
                    </button>

                </div>

            </form>

        <?php endif; ?>

    </div>


    <!-- HISTORY AND WARNING -->

    <div class="history-warning-grid">


        <!-- ATTENDANCE HISTORY -->

        <div class="card">

            <h2><i class="fas fa-history"></i> Attendance History</h2>

            <?php if (empty($history)): ?>

                <div class="empty-message">
                    No attendance history found.
                </div>

            <?php else: ?>

                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Roll No.</th>
                                <th>Student Name</th>
                                <th>Subject</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($history as $record): ?>

                                <tr>

                                    <td>
                                        <?= e(date("d-m-Y", strtotime($record["attendance_date"]))) ?>
                                    </td>

                                    <td><?= e($record["roll_no"]) ?></td>

                                    <td><?= e($record["student_name"]) ?></td>

                                    <td><?= e($record["subject_name"] ?? "N/A") ?></td>

                                    <td><?= e($record["status"]) ?></td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>


        <!-- COMPACT STUDENT WARNING -->

        <div class="card">

            <h2>
                <i class="fas fa-exclamation-triangle"></i>
                Student Warning
            </h2>

            <?php if (empty($studentWarnings)): ?>

                <div class="empty-message">
                    Select all filters to view warnings.
                </div>

            <?php else: ?>

                <div class="table-wrapper">

                    <table class="warning-table">

                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Classes</th>
                                <th>%</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($studentWarnings as $student): ?>

                                <tr>

                                    <td><?= e($student["student_name"]) ?></td>

                                    <td>
                                        <?= (int)$student["attended_classes"] ?>
                                        /<?= (int)$student["total_classes"] ?>
                                    </td>

                                    <td>
                                        <?= $student["total_classes"] > 0
                                            ? e($student["percentage"]) . "%"
                                            : "N/A" ?>
                                    </td>

                                    <td>

                                        <span class="warning-status <?= e($student["status_class"]) ?>">
                                            <?= e($student["attendance_status"]) ?>
                                        </span>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>


    </div>

</div>


<script src="../js/script.js"></script>

<script>

function setAllAttendance(status) {

    const radios = document.querySelectorAll(
        'input[type="radio"][value="' + status + '"]'
    );

    radios.forEach(function(radio) {
        radio.checked = true;
    });

}

</script>

</body>
</html>
