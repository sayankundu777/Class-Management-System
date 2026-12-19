<?php
session_start();
require_once "../teacher_db.php";
function semester_num($value) { return preg_replace('/\D+/', '', (string)$value); }
function sql_sem($column) { return "CAST(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(COALESCE($column,''))),'semester',''),'st',''),'nd',''),'rd',''),'th','') AS UNSIGNED)"; }

$studentConn = new mysqli("localhost", "root", "", "class_management");
if ($studentConn->connect_error) { die("Student database connection failed."); }
$studentConn->set_charset("utf8mb4");

// Grades and subject catalogue are stored centrally in teacher_classs_management,
// independent of whether this teacher account is legacy or modern.
$gradeConn = new mysqli("localhost", "root", "", "teacher_classs_management");
if ($gradeConn->connect_error) { die("Grades database connection failed."); }
$gradeConn->set_charset("utf8mb4");

// Teacher login check
if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.html");
    exit();
}

// Only POST request allowed
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: grades.php");
    exit();
}


// Receive form data
$semester = $_POST['semester'] ?? "";
$stream = $_POST['stream'] ?? "";
$section = $_POST['section'] ?? "";
$subject_name = trim($_POST['subject_name'] ?? "");
$exam_type = $_POST['exam_type'] ?? "";
$marks = $_POST['marks'] ?? [];


// Validate CSRF token
if (
    !isset($_POST['csrf_token']) ||
    !hash_equals(
        $_SESSION['grades_csrf'] ?? '',
        $_POST['csrf_token']
    )
) {
    header("Location: grades.php?error=invalid");
    exit();
}


// Validate form data
$valid_semesters = [
    "1st Semester",
    "2nd Semester",
    "3rd Semester",
    "4th Semester",
    "5th Semester",
    "6th Semester"
];

$valid_streams = ["BCA", "BBA", "B.Tech"];

$valid_sections = [];
$sectionResult = $studentConn->query("SELECT DISTINCT section FROM students WHERE TRIM(COALESCE(section,'')) <> ''");
if ($sectionResult) { while ($sectionRow = $sectionResult->fetch_assoc()) { $valid_sections[] = trim($sectionRow["section"]); } }

if (
    !in_array($semester, $valid_semesters, true) ||
    !in_array($stream, $valid_streams, true) ||
    !in_array($section, $valid_sections, true) ||
    !in_array($exam_type, ["Internal", "External"], true) ||
    $subject_name === "" ||
    !is_array($marks)
) {
    header("Location: grades.php?error=invalid");
    exit();
}


// Automatically set total marks
$total_marks = ($exam_type === "Internal") ? 50 : 100;


// Check subject exists
$subject_check = $gradeConn->prepare(
    "SELECT id FROM subjects
     WHERE subject_name = ?
     AND LOWER(TRIM(stream)) = LOWER(TRIM(?))
     AND ".sql_sem("semester")." = ?
     LIMIT 1"
);

$semesterNumber = (int)semester_num($semester);
$subject_check->bind_param(
    "ssi",
    $subject_name,
    $stream,
    $semesterNumber
);

$subject_check->execute();

if ($subject_check->get_result()->num_rows === 0) {
    header("Location: grades.php?error=invalid");
    exit();
}

$subject_check->close();


// Prepare student verification query
$student_check = $studentConn->prepare(
    "SELECT id FROM students
     WHERE id = ?
     AND ".sql_sem("semester")." = ?
     AND LOWER(TRIM(stream)) = LOWER(TRIM(?))
     AND LOWER(TRIM(section)) = LOWER(TRIM(?))
     LIMIT 1"
);


// Insert or update grades
$save = $gradeConn->prepare(
    "INSERT INTO grades
    (
        student_id,
        semester,
        stream,
        section,
        subject_name,
        exam_type,
        total_marks,
        obtained_marks,
        grade
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)

    ON DUPLICATE KEY UPDATE
        total_marks = VALUES(total_marks),
        obtained_marks = VALUES(obtained_marks),
        grade = VALUES(grade)"
);


// Start transaction
$gradeConn->begin_transaction();

try {

    foreach ($marks as $student_id => $obtained_marks) {

        $student_id = filter_var(
            $student_id,
            FILTER_VALIDATE_INT
        );

        if (!$student_id || $student_id < 1) {
            throw new Exception("Invalid student ID.");
        }

        // Skip blank marks
        if ($obtained_marks === "") {
            continue;
        }

        // Validate numeric marks
        if (!is_numeric($obtained_marks)) {
            throw new Exception("Invalid marks.");
        }

        $obtained_marks = (float)$obtained_marks;

        // Check marks range
        if (
            $obtained_marks < 0 ||
            $obtained_marks > $total_marks
        ) {
            throw new Exception("Marks out of range.");
        }


        // Verify student belongs to selected group
        $student_check->bind_param(
            "iiss",
            $student_id,
            $semesterNumber,
            $stream,
            $section
        );

        $student_check->execute();

        if ($student_check->get_result()->num_rows === 0) {
            throw new Exception("Student not found.");
        }


        // Calculate percentage
        $percentage = ($obtained_marks / $total_marks) * 100;


        // Calculate grade
        if ($percentage >= 90) {
            $grade = "A+";
        } elseif ($percentage >= 80) {
            $grade = "A";
        } elseif ($percentage >= 70) {
            $grade = "B";
        } elseif ($percentage >= 60) {
            $grade = "C";
        } elseif ($percentage >= 50) {
            $grade = "D";
        } else {
            $grade = "F";
        }


        // Save grades
        $save->bind_param(
            "isssssdds",
            $student_id,
            $semester,
            $stream,
            $section,
            $subject_name,
            $exam_type,
            $total_marks,
            $obtained_marks,
            $grade
        );

        if (!$save->execute()) {
            throw new Exception("Unable to save grades.");
        }

    }


    // Commit transaction
    $gradeConn->commit();

    $student_check->close();
    $save->close();


    // Redirect after successful save
    header(
        "Location: grades.php?" .
        "semester=" . urlencode($semester) .
        "&stream=" . urlencode($stream) .
        "&section=" . urlencode($section) .
        "&subject_name=" . urlencode($subject_name) .
        "&exam_type=" . urlencode($exam_type) .
        "&saved=1"
    );

    exit();


} catch (Exception $e) {

    // Rollback if any error occurs
    $gradeConn->rollback();

    $student_check->close();
    $save->close();

    header(
        "Location: grades.php?" .
        "semester=" . urlencode($semester) .
        "&stream=" . urlencode($stream) .
        "&section=" . urlencode($section) .
        "&subject_name=" . urlencode($subject_name) .
        "&exam_type=" . urlencode($exam_type) .
        "&error=save_failed"
    );

    exit();

}
?>