
<?php
// Load all three database connections ($adminConn, $studentConn, $teacherConn).
require_once __DIR__ . '/admin_db.php';
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

/* ================= DATABASE CONNECTION ================= */

$conn = new mysqli("localhost", "root", "", "teacher_classs_management");

if ($conn->connect_error) {
    die("Database connection failed: " . htmlspecialchars($conn->connect_error));
}

$conn->set_charset("utf8mb4");
$subjectCatalogConn = new mysqli("localhost", "root", "", "admin_class_management");
if ($subjectCatalogConn->connect_error) { die("Subject catalog connection failed."); }
$subjectCatalogConn->set_charset("utf8mb4");
$subjectCatalog = [];
$catalogSeen = [];
// Read directly from the existing Teacher subject catalogue first. This avoids
// depending on a previous sync into admin_class_management.
$teacherCatalogResult = $teacherConn->query("SELECT subject_name, subject_code, stream, semester FROM subjects WHERE status='active' AND TRIM(COALESCE(stream,''))<>'' AND TRIM(COALESCE(semester,''))<>'' ORDER BY stream, semester, subject_name");
if ($teacherCatalogResult) {
    while ($catalogRow = $teacherCatalogResult->fetch_assoc()) {
        $key = strtolower(trim($catalogRow['subject_name'])) . '|' . strtolower(trim($catalogRow['stream'])) . '|' . strtolower(trim($catalogRow['semester']));
        if (!isset($catalogSeen[$key])) { $subjectCatalog[] = $catalogRow; $catalogSeen[$key] = true; }
    }
}
// Include Admin-only subjects too, without duplicating Teacher catalogue rows.
$adminCatalogResult = $subjectCatalogConn->query("SELECT subject_name, subject_code, stream, semester FROM subjects WHERE status='active' AND TRIM(COALESCE(stream,''))<>'' AND TRIM(COALESCE(semester,''))<>'' ORDER BY stream, semester, subject_name");
if ($adminCatalogResult) {
    while ($catalogRow = $adminCatalogResult->fetch_assoc()) {
        $key = strtolower(trim($catalogRow['subject_name'])) . '|' . strtolower(trim($catalogRow['stream'])) . '|' . strtolower(trim($catalogRow['semester']));
        if (!isset($catalogSeen[$key])) { $subjectCatalog[] = $catalogRow; $catalogSeen[$key] = true; }
    }
}


$adminName = $_SESSION["admin_name"] ?? "Admin";

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

/* ================= CSRF ================= */

if (empty($_SESSION["classes_csrf"])) {
    $_SESSION["classes_csrf"] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION["classes_csrf"];
$successMessage = "";
$errorMessage = "";

/* ================= FORM VALUES ================= */

$formData = [
    "teacher_id" => "",
    "class_name" => "",
    "subject_name" => "",
    "class_code" => "",
    "semester" => "",
    "stream" => "",
    "section" => "",
    "academic_year" => "",
    "schedule_day" => "",
    "start_time" => "",
    "room_number" => ""
];

/* ================= ADD CLASS ================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "add") {

    if (!hash_equals($csrf, $_POST["csrf_token"] ?? "")) {
        $errorMessage = "Invalid request. Please refresh the page.";
    } else {

        foreach ($formData as $key => $value) {
            $formData[$key] = trim($_POST[$key] ?? "");
        }

        if (
            $formData["teacher_id"] === "" ||
            $formData["class_name"] === "" ||
            $formData["subject_name"] === "" ||
            $formData["class_code"] === "" ||
            $formData["semester"] === "" ||
            $formData["stream"] === "" ||
            $formData["section"] === "" ||
            $formData["academic_year"] === "" ||
            $formData["schedule_day"] === "" ||
            $formData["start_time"] === ""
        ) {
            $errorMessage = "Please fill all required fields.";
        } else {
            $subjectValid = false;
            $semesterRaw = trim($formData["semester"]);
            $semesterNum = preg_replace('/\D+/', '', $semesterRaw);
            $semesterOrdinal = $semesterNum . (in_array($semesterNum, ['1','2','3']) ? ['1'=>'st','2'=>'nd','3'=>'rd'][$semesterNum] : 'th');
            $semesterLabel = $semesterOrdinal . ' Semester';
            // Validate against the same combined catalog used to build the dropdown.
            foreach ($subjectCatalog as $catalogSubject) {
                $sameName = strcasecmp(trim($catalogSubject['subject_name']), trim($formData['subject_name'])) === 0;
                $sameStream = strcasecmp(trim($catalogSubject['stream']), trim($formData['stream'])) === 0;
                $catalogSem = trim($catalogSubject['semester']);
                $catalogSemNum = preg_replace('/\D+/', '', $catalogSem);
                if ($sameName && $sameStream && ($catalogSem === $semesterRaw || $catalogSem === $semesterNum || $catalogSem === $semesterLabel || ($semesterNum !== '' && $catalogSemNum === $semesterNum))) { $subjectValid = true; break; }
            }
            if (!$subjectValid) {
                $errorMessage = "Select a subject belonging to the selected Stream and Semester.";
            }

            $teacherId = (int)$formData["teacher_id"];

            $teacherCheck = $conn->prepare(
                "SELECT id FROM teachers WHERE id = ?"
            );

            $teacherCheck->bind_param("i", $teacherId);
            $teacherCheck->execute();
            $validTeacher = $teacherCheck->get_result()->fetch_assoc();
            $teacherCheck->close();

            if (!$validTeacher) {
                $errorMessage = "Please select a valid teacher.";
            } else {

                $duplicate = $conn->prepare(
                    "SELECT id FROM classes WHERE class_code = ? LIMIT 1"
                );

                $duplicate->bind_param("s", $formData["class_code"]);
                $duplicate->execute();
                $existingClass = $duplicate->get_result()->fetch_assoc();
                $duplicate->close();

                if ($existingClass) {
                    $errorMessage = "This Class Code already exists.";
                } else {

                    $roomNumber = $formData["room_number"] === ""
                        ? null
                        : $formData["room_number"];

                    $insert = $conn->prepare(
                        "INSERT INTO classes
                        (
                            teacher_id,
                            class_name,
                            subject_name,
                            class_code,
                            semester,
                            stream,
                            section,
                            academic_year,
                            schedule_day,
                            start_time,
                            room_number
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                    );

                    if (!$insert) {
                        $errorMessage = "Database error: " . $conn->error;
                    } else {

                        $insert->bind_param(
                            "issssssssss",
                            $teacherId,
                            $formData["class_name"],
                            $formData["subject_name"],
                            $formData["class_code"],
                            $formData["semester"],
                            $formData["stream"],
                            $formData["section"],
                            $formData["academic_year"],
                            $formData["schedule_day"],
                            $formData["start_time"],
                            $roomNumber
                        );

                        if ($insert->execute()) {
                            $insert->close();
                            header("Location: manage_classes.php?added=1");
                            exit;
                        } else {
                            $errorMessage = "Unable to add class: " . $insert->error;
                            $insert->close();
                        }
                    }
                }
            }
        }
    }
}

/* ================= EDIT CLASS ================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "edit") {

    if (!hash_equals($csrf, $_POST["csrf_token"] ?? "")) {
        $errorMessage = "Invalid edit request.";
    } else {

        $id = (int)($_POST["id"] ?? 0);

        foreach ($formData as $key => $value) {
            $formData[$key] = trim($_POST[$key] ?? "");
        }

        if (
            $id <= 0 ||
            $formData["teacher_id"] === "" ||
            $formData["class_name"] === "" ||
            $formData["subject_name"] === "" ||
            $formData["class_code"] === "" ||
            $formData["semester"] === "" ||
            $formData["stream"] === "" ||
            $formData["section"] === "" ||
            $formData["academic_year"] === "" ||
            $formData["schedule_day"] === "" ||
            $formData["start_time"] === ""
        ) {
            $errorMessage = "Please fill all required fields.";
        } else {

            $teacherId = (int)$formData["teacher_id"];

            $teacherCheck = $conn->prepare(
                "SELECT id FROM teachers WHERE id = ?"
            );

            $teacherCheck->bind_param("i", $teacherId);
            $teacherCheck->execute();
            $validTeacher = $teacherCheck->get_result()->fetch_assoc();
            $teacherCheck->close();

            $duplicate = $conn->prepare(
                "SELECT id FROM classes
                 WHERE class_code = ? AND id != ?
                 LIMIT 1"
            );

            $duplicate->bind_param(
                "si",
                $formData["class_code"],
                $id
            );

            $duplicate->execute();
            $existingClass = $duplicate->get_result()->fetch_assoc();
            $duplicate->close();

            if (!$validTeacher) {
                $errorMessage = "Please select a valid teacher.";
            } elseif ($existingClass) {
                $errorMessage = "This Class Code is already used by another class.";
            } else {

                $roomNumber = $formData["room_number"] === ""
                    ? null
                    : $formData["room_number"];

                $update = $conn->prepare(
                    "UPDATE classes SET
                        teacher_id = ?,
                        class_name = ?,
                        subject_name = ?,
                        class_code = ?,
                        semester = ?,
                        stream = ?,
                        section = ?,
                        academic_year = ?,
                        schedule_day = ?,
                        start_time = ?,
                        room_number = ?
                     WHERE id = ?"
                );

                if (!$update) {
                    $errorMessage = "Database error: " . $conn->error;
                } else {

                    $update->bind_param(
                        "issssssssssi",
                        $teacherId,
                        $formData["class_name"],
                        $formData["subject_name"],
                        $formData["class_code"],
                        $formData["semester"],
                        $formData["stream"],
                        $formData["section"],
                        $formData["academic_year"],
                        $formData["schedule_day"],
                        $formData["start_time"],
                        $roomNumber,
                        $id
                    );

                    if ($update->execute()) {
                        $update->close();
                        header("Location: manage_classes.php?updated=1");
                        exit;
                    } else {
                        $errorMessage = "Unable to update class: " . $update->error;
                        $update->close();
                    }
                }
            }
        }
    }
}

/* ================= DELETE CLASS ================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "delete") {

    if (!hash_equals($csrf, $_POST["csrf_token"] ?? "")) {
        $errorMessage = "Invalid delete request.";
    } else {

        $id = (int)($_POST["id"] ?? 0);

        if ($id > 0) {

            /*
             * Prevent deletion if the class is already
             * connected with academic records.
             */

            $relatedTables = [
                "assignments",
                "class_enrollments",
                "attendance",
                "study_materials"
            ];

            $relatedCount = 0;

            foreach ($relatedTables as $table) {

                $check = $conn->prepare(
                    "SELECT COUNT(*) AS total FROM `$table` WHERE class_id = ?"
                );

                if ($check) {
                    $check->bind_param("i", $id);
                    $check->execute();
                    $result = $check->get_result()->fetch_assoc();
                    $relatedCount += (int)$result["total"];
                    $check->close();
                }
            }

            if ($relatedCount > 0) {
                $errorMessage =
                    "This class has connected academic records. Remove those records before deleting the class.";
            } else {

                $delete = $conn->prepare(
                    "DELETE FROM classes WHERE id = ?"
                );

                $delete->bind_param("i", $id);

                if ($delete->execute() && $delete->affected_rows > 0) {
                    $delete->close();
                    header("Location: manage_classes.php?deleted=1");
                    exit;
                } else {
                    $errorMessage = "Class could not be deleted.";
                    $delete->close();
                }
            }
        }
    }
}

/* ================= NOTIFICATIONS ================= */

if (isset($_GET["added"])) {
    $successMessage = "Class added successfully!";
} elseif (isset($_GET["updated"])) {
    $successMessage = "Class details updated successfully!";
} elseif (isset($_GET["deleted"])) {
    $successMessage = "Class deleted successfully!";
}

/* ================= TEACHER LIST ================= */

$teacherList = [];

$teacherQuery = $conn->query(
    "SELECT id, full_name, employee_id
     FROM teachers
     ORDER BY full_name ASC"
);

if ($teacherQuery) {
    while ($row = $teacherQuery->fetch_assoc()) {
        $teacherList[] = $row;
    }
}

/* ================= SEARCH AND FILTER ================= */

$search = trim($_GET["search"] ?? "");
$filterStream = trim($_GET["stream"] ?? "");
$filterSemester = trim($_GET["semester"] ?? "");

$page = max(1, (int)($_GET["page"] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$conditions = [];
$params = [];
$types = "";

if ($search !== "") {
    $conditions[] = "(
        c.class_name LIKE ?
        OR c.subject_name LIKE ?
        OR c.class_code LIKE ?
        OR c.section LIKE ?
        OR c.academic_year LIKE ?
        OR t.full_name LIKE ?
    )";

    $like = "%" . $search . "%";

    for ($i = 0; $i < 6; $i++) {
        $params[] = $like;
        $types .= "s";
    }
}

if ($filterStream !== "") {
    $conditions[] = "c.stream = ?";
    $params[] = $filterStream;
    $types .= "s";
}

if ($filterSemester !== "") {
    $conditions[] = "c.semester = ?";
    $params[] = $filterSemester;
    $types .= "s";
}

$where = count($conditions) > 0
    ? "WHERE " . implode(" AND ", $conditions)
    : "";

/* ================= TOTAL CLASSES ================= */

$countSql = "
    SELECT COUNT(*) AS total
    FROM classes c
    LEFT JOIN teachers t ON c.teacher_id = t.id
    $where
";

$countStmt = $conn->prepare($countSql);

if (!$countStmt) {
    die("Count query error: " . e($conn->error));
}

if ($types !== "") {
    $countStmt->bind_param($types, ...$params);
}

$countStmt->execute();
$totalClasses = (int)$countStmt->get_result()->fetch_assoc()["total"];
$countStmt->close();

$totalPages = max(1, (int)ceil($totalClasses / $limit));

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $limit;
}

/* ================= FETCH CLASSES ================= */

$sql = "
    SELECT
        c.*,
        t.full_name AS teacher_name,
        t.employee_id
    FROM classes c
    LEFT JOIN teachers t ON c.teacher_id = t.id
    $where
    ORDER BY c.id DESC
    LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Class query error: " . e($conn->error));
}

$finalParams = $params;
$finalParams[] = $limit;
$finalParams[] = $offset;

$finalTypes = $types . "ii";

$stmt->bind_param($finalTypes, ...$finalParams);
$stmt->execute();
$classes = $stmt->get_result();

/* ================= FETCH CLASS FOR EDIT ================= */

$editClass = null;

if (isset($_GET["edit"])) {

    $editId = (int)$_GET["edit"];

    if ($editId > 0) {

        $editStmt = $conn->prepare(
            "SELECT * FROM classes WHERE id = ?"
        );

        $editStmt->bind_param("i", $editId);
        $editStmt->execute();
        $editClass = $editStmt->get_result()->fetch_assoc();
        $editStmt->close();
    }
}

/* ================= VIEW CLASS ================= */

$viewClass = null;

if (isset($_GET["view"])) {

    $viewId = (int)$_GET["view"];

    if ($viewId > 0) {

        $viewStmt = $conn->prepare(
            "SELECT c.*, t.full_name AS teacher_name,
                    t.employee_id, t.email AS teacher_email
             FROM classes c
             LEFT JOIN teachers t ON c.teacher_id = t.id
             WHERE c.id = ?"
        );

        $viewStmt->bind_param("i", $viewId);
        $viewStmt->execute();
        $viewClass = $viewStmt->get_result()->fetch_assoc();
        $viewStmt->close();
    }
}

/* ================= FORM DEFAULTS ================= */

if ($editClass) {
    foreach ($formData as $key => $value) {
        $formData[$key] = $editClass[$key] ?? "";
    }
}

$streams = ["BCA", "BBA", "B.Tech", "MCA"];
$semesters = [
    "1st Semester",
    "2nd Semester",
    "3rd Semester",
    "4th Semester",
    "5th Semester",
    "6th Semester"
];

$days = [
    "Monday",
    "Tuesday",
    "Wednesday",
    "Thursday",
    "Friday",
    "Saturday",
    "Sunday"
];

?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Classes | Class Management System</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<link rel="stylesheet" href="../css/style.css">

<style>
* {
    box-sizing: border-box;
}

.teacher-content {
    width: 100%;
    padding: 24px;
    color: #263b53;
}

/* PAGE HEADING */

.teacher-page-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 30px;
}

.teacher-heading-left h1 {
    margin: 0 0 8px;
    color: #263f5c;
    font-size: 38px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 13px;
}

.teacher-heading-left p {
    margin: 0;
    color: #718096;
    font-size: 18px;
}

.back-dashboard-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 15px 22px;
    background: #eaf1fc;
    border: 1px solid #d0dced;
    color: #315d91;
    border-radius: 12px;
    text-decoration: none;
    font-size: 16px;
    font-weight: 600;
    white-space: nowrap;
}

/* SUMMARY */

.teacher-summary-card {
    width: min(550px, 100%);
    min-height: 190px;
    padding: 25px;
    background: #fff;
    border: 1px solid #c5d6ed;
    border-radius: 14px;
    margin-bottom: 32px;
}

.teacher-summary-icon {
    width: 65px;
    height: 65px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 16px;
    background: #eef2ff;
    color: #5145dc;
    font-size: 27px;
    margin-bottom: 16px;
}

.teacher-summary-label {
    color: #263f5c;
    font-size: 14px;
    font-weight: 700;
    letter-spacing: 1px;
    margin-bottom: 8px;
}

.teacher-summary-number {
    color: #263f5c;
    font-size: 35px;
    font-weight: 700;
}

/* RECORDS */

.teacher-records-card {
    width: 100%;
    background: #fff;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 4px 25px rgba(15, 23, 42, .055);
}

.teacher-records-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 25px;
}

.teacher-records-heading h2 {
    margin: 0;
    color: #263f5c;
    font-size: 29px;
}

.teacher-add-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 13px 18px;
    border: none;
    border-radius: 9px;
    background: #16845f;
    color: #fff;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
}

/* FORM */

.teacher-form-panel {
    padding: 24px;
    margin-bottom: 25px;
    background: #f8fbff;
    border: 1px solid #dbe6f4;
    border-radius: 12px;
}

.teacher-form-panel h3 {
    margin: 0 0 20px;
    color: #263f5c;
    font-size: 21px;
}

.teacher-form-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 17px;
}

.teacher-field label {
    display: block;
    margin-bottom: 7px;
    color: #334155;
    font-size: 14px;
    font-weight: 600;
}

.teacher-field input,
.teacher-field select {
    width: 100%;
    min-height: 44px;
    padding: 10px 12px;
    border: 1px solid #d4dce7;
    border-radius: 8px;
    background: #fff;
    color: #263b53;
    font-size: 14px;
    outline: none;
}

.teacher-field input:focus,
.teacher-field select:focus {
    border-color: #3974c8;
    box-shadow: 0 0 0 3px rgba(57, 116, 200, .10);
}

.teacher-required {
    color: #dc2626;
}

.teacher-submit {
    margin-top: 20px;
    padding: 12px 22px;
    border: none;
    border-radius: 8px;
    background: #16845f;
    color: #fff;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
}

.teacher-cancel-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-top: 20px;
    margin-left: 8px;
    padding: 12px 22px;
    border-radius: 8px;
    background: #64748b;
    color: #fff;
    text-decoration: none;
    font-size: 15px;
    font-weight: 600;
}

/* ALERTS */

.teacher-alert {
    padding: 13px 16px;
    border-radius: 9px;
    margin-bottom: 20px;
    font-size: 14px;
}

.teacher-success {
    background: #dcfce7;
    color: #166534;
}

.teacher-error {
    background: #fee2e2;
    color: #991b1b;
}

/* SEARCH AND FILTER */

.teacher-search {
    display: grid;
    grid-template-columns: minmax(200px, 1fr) 180px 180px auto auto;
    align-items: center;
    gap: 12px;
    margin-bottom: 23px;
}

.teacher-search input,
.teacher-search select {
    width: 100%;
    height: 48px;
    padding: 10px 13px;
    border: 1px solid #d5dce5;
    border-radius: 9px;
    background: #fff;
    font-size: 14px;
}

.teacher-search button {
    height: 48px;
    padding: 0 18px;
    border: none;
    border-radius: 9px;
    background: #285bc2;
    color: #fff;
    font-size: 14px;
    cursor: pointer;
}

.teacher-reset-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 48px;
    padding: 0 18px;
    border-radius: 9px;
    background: #6b7280;
    color: #fff;
    text-decoration: none;
}

/* TABLE */

.teacher-showing {
    color: #334e68;
    font-size: 15px;
    margin-bottom: 12px;
}

.teacher-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.teacher-table {
    width: 100%;
    min-width: 1050px;
    border-collapse: collapse;
}

.teacher-table th {
    padding: 15px 13px;
    background: #f0f4fa;
    color: #263f5c;
    text-align: left;
    font-size: 15px;
    font-weight: 700;
    white-space: nowrap;
}

.teacher-table td {
    padding: 15px 13px;
    border-bottom: 1px solid #e5eaf0;
    color: #334e68;
    font-size: 15px;
    vertical-align: middle;
}

.teacher-table tbody tr:hover {
    background: #f8fafc;
}

/* ACTION BUTTONS */

.teacher-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    white-space: nowrap;
}

.teacher-action-btn {
    width: 42px;
    height: 38px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: none;
    border-radius: 9px;
    text-decoration: none;
    cursor: pointer;
    font-size: 17px;
    color: #fff;
    padding: 0;
    margin: 0;
}

.teacher-view-btn {
    background: #16845b;
}

.teacher-edit-btn {
    background: #2857c5;
}

.teacher-delete-btn {
    background: #c43e50;
}

.teacher-action-btn:hover {
    opacity: .88;
    color: #fff;
}

.teacher-actions form {
    display: inline-flex;
    margin: 0;
}

/* PAGINATION */

.teacher-pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    margin-top: 24px;
}

.teacher-pagination a,
.teacher-pagination span {
    min-width: 38px;
    padding: 9px 13px;
    border: 1px solid #d5dce5;
    border-radius: 7px;
    text-align: center;
    text-decoration: none;
    color: #285bc2;
}

.teacher-pagination .current {
    background: #285bc2;
    border-color: #285bc2;
    color: #fff;
}

/* DETAILS */

.teacher-details-card {
    margin-top: 24px;
    padding: 25px;
    background: #fff;
    border-radius: 13px;
    box-shadow: 0 4px 25px rgba(15, 23, 42, .055);
}

.teacher-details-card h3 {
    margin: 0 0 20px;
    color: #263f5c;
}

.teacher-details {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.teacher-detail-item {
    padding: 14px;
    background: #f5f8fc;
    border-radius: 8px;
    overflow-wrap: anywhere;
}

.teacher-detail-item strong {
    display: block;
    margin-bottom: 6px;
    color: #64748b;
    font-size: 12px;
}

/* RESPONSIVE */

@media(max-width: 1100px) {
    .teacher-search {
        grid-template-columns: 1fr 1fr;
    }

    .teacher-search input {
        grid-column: 1 / -1;
    }
}

@media(max-width: 900px) {
    .teacher-form-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .teacher-content {
        padding: 18px;
    }

    .teacher-records-card {
        padding: 22px;
    }
}

@media(max-width: 600px) {
    .teacher-page-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .teacher-heading-left h1 {
        font-size: 29px;
    }

    .teacher-heading-left p {
        font-size: 15px;
    }

    .teacher-form-grid,
    .teacher-details {
        grid-template-columns: 1fr;
    }

    .teacher-records-heading h2 {
        font-size: 23px;
    }

    .teacher-records-card {
        padding: 16px;
    }

    .teacher-search {
        grid-template-columns: 1fr;
    }

    .teacher-search input {
        grid-column: auto;
    }
}
</style>

</head>

<body class="admin-portal teacher-dashboard-page">

<div class="teacher-dashboard">

    <!-- ================= HEADER ================= -->

    <header class="dashboard-header">

        <div class="dashboard-brand">
            <i class="fa-solid fa-graduation-cap"></i>
            <span>Class Management System</span>
        </div>

        <div class="dashboard-header-right">

            <h2 class="dashboard-page-title">Manage Classes</h2>

            <button type="button"
                    class="teacher-profile-button"
                    id="teacherProfileButton">

                <span class="teacher-avatar">
                    <i class="fa-solid fa-user"></i>
                </span>

                <span class="teacher-admin-info">
                    <strong><?php echo e($adminName); ?></strong>
                    <small>Administrator</small>
                </span>

                <i class="fa-solid fa-chevron-down"></i>

            </button>

            <div class="teacher-profile-dropdown" id="teacherProfileDropdown">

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

    <!-- ================= DASHBOARD LAYOUT ================= -->

    <div class="dashboard-layout">

        <!-- SIDEBAR -->

        <aside class="dashboard-sidebar">

            <nav class="dashboard-navigation">

                <a href="admin_dashboard.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-house"></i>
                    <span>Dashboard</span>
                </a>

                <a href="manage_students.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-user-graduate"></i>
                    <span>Students</span>
                </a>

                <a href="manage_teachers.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-chalkboard-user"></i>
                    <span>Teachers</span>
                </a>

                <a href="manage_classes.php" class="dashboard-nav-link active">
                    <i class="fa-solid fa-school"></i>
                    <span>Classes</span>
                </a>

                <a href="manage_subjects.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-book"></i>
                    <span>Subjects</span>
                </a>

                <a href="manage_attendance.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>Attendance</span>
                </a>
<a href="settings.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-gear"></i>
                    <span>Settings</span>
                </a>

                <a href="logout.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Logout</span>
                </a>

            </nav>

        </aside>

        <!-- ================= MAIN CONTENT ================= -->

        <main class="dashboard-main">

            <div class="teacher-content">

                <!-- PAGE HEADING -->

                <div class="teacher-page-heading">

                    <div class="teacher-heading-left">

                        <h1>
                            <i class="fa-solid fa-school"></i>
                            Manage Classes
                        </h1>

                        <p>
                            Add, view and manage academic classes.
                        </p>

                    </div>

                    <a href="admin_dashboard.php" class="back-dashboard-btn">
                        <i class="fa-solid fa-arrow-left"></i>
                        Back to Dashboard
                    </a>

                </div>

                <!-- ALERTS -->

                <?php if ($successMessage !== ""): ?>
                    <div class="teacher-alert teacher-success">
                        <i class="fa-solid fa-circle-check"></i>
                        <?php echo e($successMessage); ?>
                    </div>
                <?php endif; ?>

                <?php if ($errorMessage !== ""): ?>
                    <div class="teacher-alert teacher-error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <?php echo e($errorMessage); ?>
                    </div>
                <?php endif; ?>

                <!-- SUMMARY -->

                <div class="teacher-summary-card">

                    <div class="teacher-summary-icon">
                        <i class="fa-solid fa-school"></i>
                    </div>

                    <div class="teacher-summary-label">
                        TOTAL MATCHING CLASSES
                    </div>

                    <div class="teacher-summary-number">
                        <?php echo $totalClasses; ?>
                    </div>

                </div>

                <!-- EDIT FORM -->

                <?php if ($editClass): ?>

                    <section class="teacher-form-panel" id="editClassForm">

                        <h3>
                            <i class="fa-solid fa-pen-to-square"></i>
                            Edit Class Details
                        </h3>

                        <form method="POST" action="manage_classes.php">

                            <input type="hidden" name="action" value="edit">

                            <input type="hidden" name="csrf_token"
                                   value="<?php echo e($csrf); ?>">

                            <input type="hidden" name="id"
                                   value="<?php echo (int)$editClass["id"]; ?>">

                            
<div class="teacher-form-grid">

    <div class="teacher-field">
        <label>Class Name *</label>
        <input type="text" name="class_name"
               value="<?php echo e($formData["class_name"]); ?>" required>
    </div>

    <div class="teacher-field">
        <label>Subject Name *</label>
        <select name="subject_name" class="stream-subject-select" required data-selected="<?php echo e($formData["subject_name"]); ?>">
            <option value="">Select Stream and Semester first</option>
            <?php foreach ($subjectCatalog as $sub): ?>
                <option value="<?= e($sub['subject_name']) ?>" data-stream="<?= e($sub['stream']) ?>" data-semester="<?= e($sub['semester']) ?>" <?= $formData['subject_name']===$sub['subject_name']?'selected':'' ?>><?= e($sub['subject_name']) ?><?= $sub['subject_code']?' ('.e($sub['subject_code']).')':'' ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="teacher-field">
        <label>Class Code *</label>
        <input type="text" name="class_code"
               value="<?php echo e($formData["class_code"]); ?>" required>
    </div>

    <div class="teacher-field">
        <label>Teacher *</label>
        <select name="teacher_id" required>
            <option value="">Select Teacher</option>
            <?php foreach ($teacherList as $teacher): ?>
                <option value="<?php echo (int)$teacher["id"]; ?>"
                    <?php echo ((string)$formData["teacher_id"] === (string)$teacher["id"]) ? "selected" : ""; ?>>
                    <?php echo e($teacher["full_name"]); ?>
                    (<?php echo e($teacher["employee_id"]); ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="teacher-field">
        <label>Stream *</label>
        <select name="stream" required>
            <option value="">Select Stream</option>
            <?php foreach ($streams as $stream): ?>
                <option value="<?php echo e($stream); ?>"
                    <?php echo ($formData["stream"] === $stream) ? "selected" : ""; ?>>
                    <?php echo e($stream); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="teacher-field">
        <label>Semester *</label>
        <select name="semester" required>
            <option value="">Select Semester</option>
            <?php foreach ($semesters as $semester): ?>
                <option value="<?php echo e($semester); ?>"
                    <?php echo ($formData["semester"] === $semester) ? "selected" : ""; ?>>
                    <?php echo e($semester); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="teacher-field">
        <label>Section *</label>
        <input type="text" name="section"
               value="<?php echo e($formData["section"]); ?>" required>
    </div>

    <div class="teacher-field">
        <label>Academic Year *</label>
        <input type="text" name="academic_year"
               value="<?php echo e($formData["academic_year"]); ?>" required>
    </div>

    <div class="teacher-field">
        <label>Schedule Day *</label>
        <select name="schedule_day" required>
            <option value="">Select Day</option>
            <?php foreach ($days as $day): ?>
                <option value="<?php echo e($day); ?>"
                    <?php echo ($formData["schedule_day"] === $day) ? "selected" : ""; ?>>
                    <?php echo e($day); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="teacher-field">
        <label>Start Time *</label>
        <input type="time" name="start_time"
               value="<?php echo e($formData["start_time"]); ?>" required>
    </div>

    <div class="teacher-field">
        <label>Room Number</label>
        <input type="text" name="room_number"
               value="<?php echo e($formData["room_number"]); ?>">
    </div>

</div>

<button type="submit" class="teacher-submit">
    <i class="fa-solid fa-floppy-disk"></i>
    Update Class
</button>

<a href="manage_classes.php" class="teacher-cancel-btn">
    Cancel
</a>

                        </form>

                    </section>

                <?php endif; ?>

                <!-- CLASS RECORDS -->

                <section class="teacher-records-card">

                    <div class="teacher-records-heading">

                        <h2>Class Records</h2>

                        <button type="button"
                                class="teacher-add-btn"
                                id="toggleAddClass">

                            <i class="fa-solid fa-plus"></i>
                            Add New Class

                        </button>

                    </div>

                    <!-- ADD FORM -->

                    <section class="teacher-form-panel"
                             id="addClassForm"
                             style="display:<?php echo ($errorMessage !== "" && !$editClass) ? "block" : "none"; ?>;">

                        <h3>
                            <i class="fa-solid fa-plus-circle"></i>
                            Add New Class
                        </h3>

                        <form method="POST" action="manage_classes.php">

                            <input type="hidden" name="action" value="add">

                            <input type="hidden" name="csrf_token"
                                   value="<?php echo e($csrf); ?>">

                            <div class="teacher-form-grid">

                                <div class="teacher-field">
                                    <label>Class Name <span class="teacher-required">*</span></label>
                                    <input type="text" name="class_name"
                                           placeholder="Example: BCA 1st Year"
                                           maxlength="100" required>
                                </div>

                                <div class="teacher-field">
                                    <label>Subject Name <span class="teacher-required">*</span></label>
                                    <select name="subject_name" class="stream-subject-select" required>
                                        <option value="">Select Stream and Semester first</option>
                                        <?php foreach ($subjectCatalog as $sub): ?>
                                            <option value="<?= e($sub['subject_name']) ?>" data-stream="<?= e($sub['stream']) ?>" data-semester="<?= e($sub['semester']) ?>"><?= e($sub['subject_name']) ?><?= $sub['subject_code']?' ('.e($sub['subject_code']).')':'' ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="teacher-field">
                                    <label>Class Code <span class="teacher-required">*</span></label>
                                    <input type="text" name="class_code"
                                           placeholder="Example: BCAC101"
                                           maxlength="50" required>
                                </div>

                                <div class="teacher-field">
                                    <label>Teacher <span class="teacher-required">*</span></label>
                                    <select name="teacher_id" required>
                                        <option value="">Select Teacher</option>

                                        <?php foreach ($teacherList as $teacher): ?>
                                            <option value="<?php echo (int)$teacher["id"]; ?>">
                                                <?php echo e($teacher["full_name"]); ?>
                                                (<?php echo e($teacher["employee_id"]); ?>)
                                            </option>
                                        <?php endforeach; ?>

                                    </select>
                                </div>

                                <div class="teacher-field">
                                    <label>Stream <span class="teacher-required">*</span></label>
                                    <select name="stream" required>
                                        <option value="">Select Stream</option>
                                        <?php foreach ($streams as $stream): ?>
                                            <option value="<?php echo e($stream); ?>">
                                                <?php echo e($stream); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="teacher-field">
                                    <label>Semester <span class="teacher-required">*</span></label>
                                    <select name="semester" required>
                                        <option value="">Select Semester</option>
                                        <?php foreach ($semesters as $semester): ?>
                                            <option value="<?php echo e($semester); ?>">
                                                <?php echo e($semester); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="teacher-field">
                                    <label>Section <span class="teacher-required">*</span></label>
                                    <input type="text" name="section"
                                           placeholder="Example: K1"
                                           maxlength="20" required>
                                </div>

                                <div class="teacher-field">
                                    <label>Academic Year <span class="teacher-required">*</span></label>
                                    <input type="text" name="academic_year"
                                           placeholder="Example: 2026-2027"
                                           maxlength="20" required>
                                </div>

                                <div class="teacher-field">
                                    <label>Schedule Day <span class="teacher-required">*</span></label>
                                    <select name="schedule_day" required>
                                        <option value="">Select Day</option>
                                        <?php foreach ($days as $day): ?>
                                            <option value="<?php echo e($day); ?>">
                                                <?php echo e($day); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="teacher-field">
                                    <label>Start Time <span class="teacher-required">*</span></label>
                                    <input type="time" name="start_time" required>
                                </div>

                                <div class="teacher-field">
                                    <label>Room Number</label>
                                    <input type="text" name="room_number"
                                           placeholder="Example: 407"
                                           maxlength="50">
                                </div>

                            </div>

                            <button type="submit" class="teacher-submit">
                                <i class="fa-solid fa-plus"></i>
                                Add Class
                            </button>

                        </form>

                    </section>

                    <!-- SEARCH AND FILTER -->

                    <form method="GET" class="teacher-search">

                        <input type="text"
                               name="search"
                               value="<?php echo e($search); ?>"
                               placeholder="Search class, subject, code, teacher...">

                        <select name="stream">
                            <option value="">All Streams</option>
                            <?php foreach ($streams as $stream): ?>
                                <option value="<?php echo e($stream); ?>"
                                    <?php echo ($filterStream === $stream) ? "selected" : ""; ?>>
                                    <?php echo e($stream); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <select name="semester">
                            <option value="">All Semesters</option>
                            <?php foreach ($semesters as $semester): ?>
                                <option value="<?php echo e($semester); ?>"
                                    <?php echo ($filterSemester === $semester) ? "selected" : ""; ?>>
                                    <?php echo e($semester); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <button type="submit">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            Search
                        </button>

                        <?php if ($search !== "" || $filterStream !== "" || $filterSemester !== ""): ?>
                            <a href="manage_classes.php" class="teacher-reset-btn">
                                Reset
                            </a>
                        <?php endif; ?>

                    </form>

                    <div class="teacher-showing">
                        Showing <?php echo $classes->num_rows; ?>
                        of <?php echo $totalClasses; ?> classes.
                    </div>

                    <!-- TABLE -->

                    <div class="teacher-table-wrap">

                        <table class="teacher-table">

                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Class Name</th>
                                    <th>Class Code</th>
                                    <th>Subject</th>
                                    <th>Stream</th>
                                    <th>Semester</th>
                                    <th>Section</th>
                                    <th>Teacher</th>
                                    <th>Schedule</th>
                                    <th>Room</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php if ($classes->num_rows > 0): ?>

                                <?php while ($class = $classes->fetch_assoc()): ?>

                                    <tr>

                                        <td><?php echo (int)$class["id"]; ?></td>

                                        <td><?php echo e($class["class_name"]); ?></td>

                                        <td><?php echo e($class["class_code"]); ?></td>

                                        <td><?php echo e($class["subject_name"]); ?></td>

                                        <td><?php echo e($class["stream"]); ?></td>

                                        <td><?php echo e($class["semester"]); ?></td>

                                        <td><?php echo e($class["section"]); ?></td>

                                        <td><?php echo e($class["teacher_name"] ?: "Not assigned"); ?></td>

                                        <td>
                                            <?php echo e($class["schedule_day"]); ?>
                                            <br>
                                            <small><?php echo e(substr($class["start_time"], 0, 5)); ?></small>
                                        </td>

                                        <td><?php echo e($class["room_number"] ?: "-"); ?></td>

                                        <td>

                                            <div class="teacher-actions">

                                                <!-- VIEW -->

                                                <a class="teacher-action-btn teacher-view-btn"
                                                   title="View"
                                                   href="manage_classes.php?view=<?php echo (int)$class["id"]; ?>">

                                                    <i class="fa-solid fa-eye"></i>

                                                </a>

                                                <!-- EDIT -->

                                                <a class="teacher-action-btn teacher-edit-btn"
                                                   title="Edit"
                                                   href="manage_classes.php?edit=<?php echo (int)$class["id"]; ?>">

                                                    <i class="fa-solid fa-pen-to-square"></i>

                                                </a>

                                                <!-- DELETE -->

                                                <form method="POST"
                                                      action="manage_classes.php"
                                                      onsubmit="return confirm('Are you sure you want to delete this class?');">

                                                    <input type="hidden" name="action" value="delete">

                                                    <input type="hidden" name="csrf_token"
                                                           value="<?php echo e($csrf); ?>">

                                                    <input type="hidden" name="id"
                                                           value="<?php echo (int)$class["id"]; ?>">

                                                    <button type="submit"
                                                            class="teacher-action-btn teacher-delete-btn"
                                                            title="Delete">

                                                        <i class="fa-solid fa-trash"></i>

                                                    </button>

                                                </form>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="11" style="text-align:center;padding:25px;">
                                        No classes found.
                                    </td>
                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                    <!-- PAGINATION -->

                    <?php if ($totalPages > 1): ?>

                        <div class="teacher-pagination">

                            <?php
                            $queryParams = [
                                "search" => $search,
                                "stream" => $filterStream,
                                "semester" => $filterSemester
                            ];
                            ?>

                            <?php if ($page > 1): ?>
                                <?php $queryParams["page"] = $page - 1; ?>
                                <a href="?<?php echo e(http_build_query($queryParams)); ?>">
                                    Previous
                                </a>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                                <?php $queryParams["page"] = $i; ?>

                                <?php if ($i === $page): ?>
                                    <span class="current"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?<?php echo e(http_build_query($queryParams)); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endif; ?>

                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                                <?php $queryParams["page"] = $page + 1; ?>
                                <a href="?<?php echo e(http_build_query($queryParams)); ?>">
                                    Next
                                </a>
                            <?php endif; ?>

                        </div>

                    <?php endif; ?>

                </section>

                <!-- VIEW CLASS DETAILS -->

                <?php if ($viewClass): ?>

                    <section class="teacher-details-card">

                        <h3>
                            <i class="fa-solid fa-circle-info"></i>
                            Class Details
                        </h3>

                        <div class="teacher-details">

                            <div class="teacher-detail-item">
                                <strong>Class ID</strong>
                                <?php echo e($viewClass["id"]); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Class Name</strong>
                                <?php echo e($viewClass["class_name"]); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Class Code</strong>
                                <?php echo e($viewClass["class_code"]); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Subject</strong>
                                <?php echo e($viewClass["subject_name"]); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Teacher</strong>
                                <?php echo e($viewClass["teacher_name"] ?: "Not assigned"); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Teacher Employee ID</strong>
                                <?php echo e($viewClass["employee_id"] ?: "-"); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Teacher Email</strong>
                                <?php echo e($viewClass["teacher_email"] ?: "-"); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Stream</strong>
                                <?php echo e($viewClass["stream"]); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Semester</strong>
                                <?php echo e($viewClass["semester"]); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Section</strong>
                                <?php echo e($viewClass["section"]); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Academic Year</strong>
                                <?php echo e($viewClass["academic_year"]); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Schedule</strong>
                                <?php echo e($viewClass["schedule_day"]); ?>
                                at <?php echo e($viewClass["start_time"]); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Room Number</strong>
                                <?php echo e($viewClass["room_number"] ?: "-"); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Created At</strong>
                                <?php echo e($viewClass["created_at"]); ?>
                            </div>

                        </div>

                    </section>

                <?php endif; ?>

            </div>

        </main>

    </div>

</div>

<!-- SHARED JAVASCRIPT -->

<script src="../js/script.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {

    /* PROFILE DROPDOWN */

    const profileButton = document.getElementById("teacherProfileButton");
    const profileDropdown = document.getElementById("teacherProfileDropdown");

    if (profileButton && profileDropdown) {

        profileButton.addEventListener("click", function (event) {
            event.stopPropagation();
            profileDropdown.classList.toggle("show");
        });

        document.addEventListener("click", function (event) {

            if (
                !profileButton.contains(event.target) &&
                !profileDropdown.contains(event.target)
            ) {
                profileDropdown.classList.remove("show");
            }

        });
    }

    /* ADD CLASS FORM */

    const addButton = document.getElementById("toggleAddClass");
    const addForm = document.getElementById("addClassForm");

    if (addButton && addForm) {

        addButton.addEventListener("click", function () {

            addForm.style.display =
                addForm.style.display === "none" ? "block" : "none";

            if (addForm.style.display === "block") {
                addForm.scrollIntoView({
                    behavior: "smooth",
                    block: "start"
                });
            }

        });
    }

});
</script>

<script>
(function(){
 function norm(v){return String(v||'').toLowerCase().replace(/\s+/g,' ').trim();}
 document.querySelectorAll('form').forEach(function(form){
  const stream=form.querySelector('select[name="stream"]');
  const semester=form.querySelector('select[name="semester"]');
  const subject=form.querySelector('.stream-subject-select');
  if(!stream||!semester||!subject)return;
  const options=Array.from(subject.options).slice(1).map(o=>({value:o.value,text:o.text,stream:o.dataset.stream,semester:o.dataset.semester}));
  const selected=subject.dataset.selected||subject.value;
  function update(){
   const st=norm(stream.value), sem=norm(semester.value), old=subject.value||selected;
   subject.innerHTML='<option value="">Select Subject</option>';
   let count=0;
   options.forEach(o=>{
    const os=norm(o.stream), om=norm(o.semester);
    const semNum=sem.replace(/\D/g,''); const optNum=om.replace(/\D/g,'');
    if(st && sem && os===st && (om===sem || (semNum && optNum===semNum))){
     const el=document.createElement('option');el.value=o.value;el.textContent=o.text;if(o.value===old)el.selected=true;subject.appendChild(el);count++;
    }
   });
   if(!count){const el=document.createElement('option');el.value='';el.textContent=st&&sem?'No subjects for this Stream/Semester':'Select Stream and Semester first';subject.appendChild(el);}
   if(!Array.from(subject.options).some(o=>o.value===old))subject.value='';
  }
  stream.addEventListener('change',update);semester.addEventListener('change',update);update();
 });
})();
</script>
</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
