
<?php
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

$adminName = $_SESSION["admin_name"] ?? "Admin";

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

/* ================= CSRF TOKEN ================= */

if (empty($_SESSION["teacher_csrf"])) {
    $_SESSION["teacher_csrf"] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION["teacher_csrf"];

$successMessage = "";
$errorMessage = "";

/* ================= ADD TEACHER ================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "add") {

    if (!hash_equals($csrf, $_POST["csrf_token"] ?? "")) {
        $errorMessage = "Invalid request. Please refresh the page.";
    } else {

        $fullName = trim($_POST["full_name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $employeeId = trim($_POST["employee_id"] ?? "");
        $department = trim($_POST["department"] ?? "");
        $password = $_POST["password"] ?? "";
        $confirmPassword = $_POST["confirm_password"] ?? "";
        $phone = trim($_POST["phone"] ?? "");
        $dateOfBirth = trim($_POST["date_of_birth"] ?? "");
        $gender = trim($_POST["gender"] ?? "");
        $address = trim($_POST["address"] ?? "");

        if ($fullName === "" || $email === "" || $employeeId === "" ||
            $department === "" || $password === "" || $confirmPassword === "") {

            $errorMessage = "Please fill all required fields.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = "Please enter a valid email address.";

        } elseif (strlen($password) < 8) {
            $errorMessage = "Password must contain at least 8 characters.";
        } elseif ($password !== $confirmPassword) {
            $errorMessage = "Password and Confirm Password do not match.";

        } else {

            $check = $conn->prepare(
                "SELECT id, email, employee_id
                 FROM teachers
                 WHERE email = ? OR employee_id = ?
                 LIMIT 1"
            );

            if (!$check) {
                $errorMessage = "Database error: " . $conn->error;
            } else {

                $check->bind_param("ss", $email, $employeeId);
                $check->execute();
                $duplicate = $check->get_result()->fetch_assoc();
                $check->close();

                if ($duplicate) {
                    if (strcasecmp($duplicate["email"], $email) === 0) {
                        $errorMessage = "This email is already registered.";
                    } else {
                        $errorMessage = "This Employee ID is already registered.";
                    }
                } else {

                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                    $phone = ($phone === "") ? null : $phone;
                    $dateOfBirth = ($dateOfBirth === "") ? null : $dateOfBirth;
                    $gender = ($gender === "") ? null : $gender;
                    $address = ($address === "") ? null : $address;

                    $insert = $conn->prepare(
                        "INSERT INTO teachers
                        (full_name, email, employee_id, department, password,
                         phone, date_of_birth, gender, address)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                    );

                    if (!$insert) {
                        $errorMessage = "Database error: " . $conn->error;
                    } else {

                        $insert->bind_param(
                            "sssssssss",
                            $fullName,
                            $email,
                            $employeeId,
                            $department,
                            $hashedPassword,
                            $phone,
                            $dateOfBirth,
                            $gender,
                            $address
                        );

                        if ($insert->execute()) {
                            $insert->close();
                            header("Location: manage_teachers.php?added=1");
                            exit;
                        } else {
                            $errorMessage = "Unable to add teacher: " . $insert->error;
                            $insert->close();
                        }
                    }
                }
            }
        }
    }
}

/* ================= EDIT TEACHER ================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "edit") {

    if (!hash_equals($csrf, $_POST["csrf_token"] ?? "")) {
        $errorMessage = "Invalid edit request.";
    } else {

        $id = (int)($_POST["id"] ?? 0);

        $fullName = trim($_POST["full_name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $employeeId = trim($_POST["employee_id"] ?? "");
        $department = trim($_POST["department"] ?? "");
        $password = $_POST["password"] ?? "";
        $phone = trim($_POST["phone"] ?? "");
        $dateOfBirth = trim($_POST["date_of_birth"] ?? "");
        $gender = trim($_POST["gender"] ?? "");
        $address = trim($_POST["address"] ?? "");

        if ($id <= 0 || $fullName === "" || $email === "" ||
            $employeeId === "" || $department === "") {

            $errorMessage = "Please fill all required fields.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = "Please enter a valid email address.";

        } elseif ($password !== "" && strlen($password) < 6) {
            $errorMessage = "Password must contain at least 6 characters.";

        } else {

            $check = $conn->prepare(
                "SELECT id FROM teachers
                 WHERE (email = ? OR employee_id = ?)
                 AND id != ?
                 LIMIT 1"
            );

            if (!$check) {
                $errorMessage = "Database error: " . $conn->error;
            } else {

                $check->bind_param("ssi", $email, $employeeId, $id);
                $check->execute();
                $duplicate = $check->get_result()->fetch_assoc();
                $check->close();

                if ($duplicate) {
                    $errorMessage = "Email or Employee ID is already registered.";
                } else {

                    $phone = ($phone === "") ? null : $phone;
                    $dateOfBirth = ($dateOfBirth === "") ? null : $dateOfBirth;
                    $gender = ($gender === "") ? null : $gender;
                    $address = ($address === "") ? null : $address;

                    if ($password !== "") {

                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                        $update = $conn->prepare(
                            "UPDATE teachers SET
                                full_name = ?,
                                email = ?,
                                employee_id = ?,
                                department = ?,
                                password = ?,
                                phone = ?,
                                date_of_birth = ?,
                                gender = ?,
                                address = ?
                             WHERE id = ?"
                        );

                        if ($update) {
                            $update->bind_param(
                                "sssssssssi",
                                $fullName,
                                $email,
                                $employeeId,
                                $department,
                                $hashedPassword,
                                $phone,
                                $dateOfBirth,
                                $gender,
                                $address,
                                $id
                            );
                        }

                    } else {

                        $update = $conn->prepare(
                            "UPDATE teachers SET
                                full_name = ?,
                                email = ?,
                                employee_id = ?,
                                department = ?,
                                phone = ?,
                                date_of_birth = ?,
                                gender = ?,
                                address = ?
                             WHERE id = ?"
                        );

                        if ($update) {
                            $update->bind_param(
                                "ssssssssi",
                                $fullName,
                                $email,
                                $employeeId,
                                $department,
                                $phone,
                                $dateOfBirth,
                                $gender,
                                $address,
                                $id
                            );
                        }
                    }

                    if (!$update) {
                        $errorMessage = "Update query error: " . $conn->error;
                    } else {

                        if ($update->execute()) {
                            $update->close();
                            header("Location: manage_teachers.php?updated=1");
                            exit;
                        } else {
                            $errorMessage = "Unable to update teacher: " . $update->error;
                            $update->close();
                        }
                    }
                }
            }
        }
    }
}

/* ================= DELETE TEACHER ================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "delete") {

    if (!hash_equals($csrf, $_POST["csrf_token"] ?? "")) {
        $errorMessage = "Invalid delete request.";
    } else {

        $id = (int)($_POST["id"] ?? 0);

        if ($id > 0) {

            $delete = $conn->prepare("DELETE FROM teachers WHERE id = ?");

            if (!$delete) {
                $errorMessage = "Database error: " . $conn->error;
            } else {

                $delete->bind_param("i", $id);

                if ($delete->execute() && $delete->affected_rows > 0) {
                    $delete->close();
                    header("Location: manage_teachers.php?deleted=1");
                    exit;
                } else {
                    $errorMessage = "Teacher could not be deleted.";
                    $delete->close();
                }
            }
        }
    }
}

/* ================= NOTIFICATIONS ================= */

if (isset($_GET["added"])) {
    $successMessage = "Teacher added successfully!";
} elseif (isset($_GET["updated"])) {
    $successMessage = "Teacher details updated successfully!";
} elseif (isset($_GET["deleted"])) {
    $successMessage = "Teacher deleted successfully!";
}

/* ================= SEARCH & PAGINATION ================= */

$search = trim($_GET["search"] ?? "");

$page = max(1, (int)($_GET["page"] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$where = "";
$params = [];
$types = "";

if ($search !== "") {

    $where = "WHERE full_name LIKE ?
              OR email LIKE ?
              OR employee_id LIKE ?
              OR department LIKE ?
              OR phone LIKE ?";

    $like = "%" . $search . "%";

    $params = [$like, $like, $like, $like, $like];
    $types = "sssss";
}

/* ================= TOTAL TEACHERS ================= */

$countSql = "SELECT COUNT(*) AS total FROM teachers $where";
$countStmt = $conn->prepare($countSql);

if (!$countStmt) {
    die("Count query error: " . e($conn->error));
}

if ($search !== "") {
    $countStmt->bind_param($types, ...$params);
}

$countStmt->execute();
$totalTeachers = (int)$countStmt->get_result()->fetch_assoc()["total"];
$countStmt->close();

$totalPages = max(1, (int)ceil($totalTeachers / $limit));

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $limit;
}

/* ================= FETCH TEACHERS ================= */

$sql = "SELECT id, full_name, email, employee_id, department,
               phone, date_of_birth, gender, address, created_at
        FROM teachers
        $where
        ORDER BY id DESC
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Teacher query error: " . e($conn->error));
}

if ($search !== "") {
    $typesWithLimit = $types . "ii";
    $paramsWithLimit = array_merge($params, [$limit, $offset]);
    $stmt->bind_param($typesWithLimit, ...$paramsWithLimit);
} else {
    $stmt->bind_param("ii", $limit, $offset);
}

$stmt->execute();
$teachers = $stmt->get_result();

/* ================= VIEW TEACHER ================= */

$viewTeacher = null;

if (isset($_GET["view"])) {

    $viewId = (int)$_GET["view"];

    if ($viewId > 0) {

        $viewStmt = $conn->prepare(
            "SELECT id, full_name, email, employee_id, department,
                    phone, date_of_birth, gender, address, created_at
             FROM teachers
             WHERE id = ?"
        );

        if ($viewStmt) {
            $viewStmt->bind_param("i", $viewId);
            $viewStmt->execute();
            $viewTeacher = $viewStmt->get_result()->fetch_assoc();
            $viewStmt->close();
        }
    }
}

/* ================= FETCH TEACHER FOR EDIT ================= */

$editTeacher = null;

if (isset($_GET["edit"])) {

    $editId = (int)$_GET["edit"];

    if ($editId > 0) {

        $editStmt = $conn->prepare(
            "SELECT id, full_name, email, employee_id, department,
                    phone, date_of_birth, gender, address
             FROM teachers
             WHERE id = ?"
        );

        if ($editStmt) {
            $editStmt->bind_param("i", $editId);
            $editStmt->execute();
            $editTeacher = $editStmt->get_result()->fetch_assoc();
            $editStmt->close();
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Teachers | Class Management System</title>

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

.teacher-heading-left h1 i {
    font-size: 39px;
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

.back-dashboard-btn:hover {
    background: #dce9fb;
    color: #244c7e;
}

/* SUMMARY CARD */

.teacher-summary-card {
    width: min(550px, 100%);
    min-height: 200px;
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
    line-height: 1.2;
    font-weight: 700;
}

/* RECORDS CARD */

.teacher-records-card {
    width: 100%;
    background: #fff;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 4px 25px rgba(15, 23, 42, .055);
    margin-bottom: 24px;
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
    font-weight: 700;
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

.teacher-add-btn:hover {
    background: #116b4b;
    color: #fff;
}

/* FORM */

.teacher-add-panel {
    display: none;
    padding: 24px;
    margin-bottom: 25px;
    background: #f8fbff;
    border: 1px solid #dbe6f4;
    border-radius: 12px;
}

.teacher-add-panel.open {
    display: block;
}

.teacher-add-panel h3,
.teacher-edit-heading h3 {
    margin: 0;
    color: #263f5c;
    font-size: 21px;
}

.teacher-edit-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}

.teacher-form-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 17px;
    margin-top: 20px;
}

.teacher-field label {
    display: block;
    margin-bottom: 7px;
    color: #334155;
    font-size: 14px;
    font-weight: 600;
}

.teacher-field input,
.teacher-field select,
.teacher-field textarea {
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
.teacher-field select:focus,
.teacher-field textarea:focus {
    border-color: #3974c8;
    box-shadow: 0 0 0 3px rgba(57, 116, 200, .10);
}

.teacher-field textarea {
    resize: vertical;
    min-height: 44px;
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

.teacher-submit:hover {
    background: #116b4b;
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

/* SEARCH */

.teacher-search {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 23px;
    flex-wrap: wrap;
}

.teacher-search input {
    flex: 1;
    min-width: 220px;
    height: 52px;
    padding: 12px 15px;
    border: 1px solid #d5dce5;
    border-radius: 10px;
    font-size: 15px;
    outline: none;
}

.teacher-search input:focus {
    border-color: #3974c8;
}

.teacher-search button {
    height: 52px;
    padding: 0 20px;
    border: none;
    border-radius: 9px;
    background: #285bc2;
    color: #fff;
    font-size: 15px;
    cursor: pointer;
}

.teacher-search button:hover {
    background: #1e4da9;
}

.teacher-reset-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 52px;
    padding: 0 20px;
    border-radius: 9px;
    background: #6b7280;
    color: #fff;
    text-decoration: none;
    font-size: 15px;
}

.teacher-reset-btn:hover {
    background: #555d69;
    color: #fff;
}

.teacher-showing {
    color: #334e68;
    font-size: 17px;
    margin-bottom: 12px;
}

/* TABLE */

.teacher-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.teacher-table {
    width: 100%;
    min-width: 850px;
    border-collapse: collapse;
}

.teacher-table th {
    padding: 15px 14px;
    background: #f0f4fa;
    color: #263f5c;
    text-align: left;
    font-size: 16px;
    font-weight: 700;
    white-space: nowrap;
}

.teacher-table td {
    padding: 15px 14px;
    border-bottom: 1px solid #e5eaf0;
    color: #334e68;
    font-size: 16px;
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

.teacher-actions form {
    display: inline-flex;
    margin: 0;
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
    margin: 0;
    padding: 0;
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

.teacher-view-btn:hover {
    background: #116b4b;
    color: #fff;
}

.teacher-edit-btn:hover {
    background: #1e4da9;
    color: #fff;
}

.teacher-delete-btn:hover {
    background: #a92e40;
    color: #fff;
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

/* VIEW DETAILS */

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
        align-items: stretch;
    }

    .teacher-search input {
        flex-basis: 100%;
    }

    .teacher-search button,
    .teacher-reset-btn {
        flex: 1;
    }
}
</style>

</head>

<body class="admin-portal teacher-dashboard-page">

<div class="teacher-dashboard">

    <!-- HEADER -->

    <header class="dashboard-header">

        <div class="dashboard-brand">
            <i class="fa-solid fa-graduation-cap"></i>
            <span>Class Management System</span>
        </div>

        <div class="dashboard-header-right">

            <h2 class="dashboard-page-title">Manage Teachers</h2>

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
                    <i class="fa-regular fa-user"></i> My Profile
                </a>

                <a href="logout.php">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </a>

            </div>

        </div>

    </header>

    <!-- DASHBOARD LAYOUT -->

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

                <a href="manage_teachers.php" class="dashboard-nav-link active">
                    <i class="fa-solid fa-chalkboard-user"></i>
                    <span>Teachers</span>
                </a>

                <a href="manage_classes.php" class="dashboard-nav-link">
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

        <!-- MAIN CONTENT -->

        <main class="dashboard-main">

            <div class="teacher-content">

                <!-- PAGE HEADING -->

                <div class="teacher-page-heading">

                    <div class="teacher-heading-left">

                        <h1>
                            <i class="fa-solid fa-chalkboard-user"></i>
                            Manage Teachers
                        </h1>

                        <p>Add, view and manage registered teachers.</p>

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
                        <i class="fa-solid fa-chalkboard-user"></i>
                    </div>

                    <div class="teacher-summary-label">
                        Total Matching Teachers
                    </div>

                    <div class="teacher-summary-number">
                        <?php echo $totalTeachers; ?>
                    </div>

                </div>

                <!-- EDIT FORM -->

                <?php if ($editTeacher): ?>

                    <section class="teacher-records-card" id="editTeacherForm">

                        <div class="teacher-edit-heading">

                            <h3>
                                <i class="fa-solid fa-user-pen"></i>
                                Edit Teacher Details
                            </h3>

                            <a href="manage_teachers.php" class="back-dashboard-btn">
                                <i class="fa-solid fa-arrow-left"></i>
                                Cancel
                            </a>

                        </div>

                        <form method="POST" action="manage_teachers.php" autocomplete="off">

                            <input type="hidden" name="action" value="edit">

                            <input type="hidden" name="csrf_token"
                                   value="<?php echo e($csrf); ?>">

                            <input type="hidden" name="id"
                                   value="<?php echo (int)$editTeacher["id"]; ?>">

                            <div class="teacher-form-grid">

                                <div class="teacher-field">
                                    <label>Full Name <span class="teacher-required">*</span></label>
                                    <input type="text" name="full_name"
                                           value="<?php echo e($editTeacher["full_name"]); ?>"
                                           maxlength="100" required>
                                </div>

                                <div class="teacher-field">
                                    <label>Email <span class="teacher-required">*</span></label>
                                    <input type="email" name="email"
                                           value="<?php echo e($editTeacher["email"]); ?>"
                                           maxlength="100" required>
                                </div>

                                <div class="teacher-field">
                                    <label>Employee ID <span class="teacher-required">*</span></label>
                                    <input type="text" name="employee_id"
                                           value="<?php echo e($editTeacher["employee_id"]); ?>"
                                           maxlength="50" required>
                                </div>

                                <div class="teacher-field">
                                    <label>Department <span class="teacher-required">*</span></label>
                                    <select name="department" required>
                                        <option value="">Select Department</option>

                                        <?php
                                        $departments = ["BCA", "BBA", "B.Tech", "MCA", "Other"];
                                        foreach ($departments as $departmentOption):
                                        ?>
                                            <option value="<?php echo e($departmentOption); ?>"
                                                <?php echo ($editTeacher["department"] === $departmentOption) ? "selected" : ""; ?>>
                                                <?php echo e($departmentOption); ?>
                                            </option>
                                        <?php endforeach; ?>

                                    </select>
                                </div>

                                <div class="teacher-field">
                                    <label>New Password</label>
                                    <input type="password" name="password"
                                           placeholder="Leave blank to keep current password"
                                           minlength="6">
                                </div>

                                <div class="teacher-field">
                                    <label>Phone</label>
                                    <input type="tel" name="phone"
                                           value="<?php echo e($editTeacher["phone"]); ?>"
                                           maxlength="20">
                                </div>

                                <div class="teacher-field">
                                    <label>Date of Birth</label>
                                    <input type="date" name="date_of_birth"
                                           value="<?php echo e($editTeacher["date_of_birth"]); ?>">
                                </div>

                                <div class="teacher-field">
                                    <label>Gender</label>
                                    <select name="gender">
                                        <option value="">Select Gender</option>

                                        <?php foreach (["Male", "Female", "Other"] as $genderOption): ?>
                                            <option value="<?php echo e($genderOption); ?>"
                                                <?php echo ($editTeacher["gender"] === $genderOption) ? "selected" : ""; ?>>
                                                <?php echo e($genderOption); ?>
                                            </option>
                                        <?php endforeach; ?>

                                    </select>
                                </div>

                                <div class="teacher-field">
                                    <label>Address</label>
                                    <textarea name="address"
                                              placeholder="Enter address"><?php echo e($editTeacher["address"]); ?></textarea>
                                </div>

                            </div>

                            <button type="submit" class="teacher-submit">
                                <i class="fa-solid fa-floppy-disk"></i>
                                Update Teacher
                            </button>

                        </form>

                    </section>

                <?php endif; ?>

                <!-- TEACHER RECORDS -->

                <section class="teacher-records-card">

                    <div class="teacher-records-heading">

                        <h2>Teacher Records</h2>

                        <button type="button"
                                class="teacher-add-btn"
                                id="toggleAddTeacher">

                            <i class="fa-solid fa-user-plus"></i>
                            Add New Teacher

                        </button>

                    </div>

                    <!-- ADD FORM -->

                    <section class="teacher-add-panel <?php echo $errorMessage !== "" ? "open" : ""; ?>"
                             id="addTeacherForm">

                        <h3>
                            <i class="fa-solid fa-user-plus"></i>
                            Add New Teacher
                        </h3>

                        <form method="POST" action="manage_teachers.php" autocomplete="off">

                            <input type="hidden" name="action" value="add">

                            <input type="hidden" name="csrf_token"
                                   value="<?php echo e($csrf); ?>">

                            <div class="teacher-form-grid">

                                <div class="teacher-field">
                                    <label>Full Name <span class="teacher-required">*</span></label>
                                    <input type="text" name="full_name"
                                           placeholder="Enter full name"
                                           maxlength="100" required>
                                </div>

                                <div class="teacher-field">
                                    <label>Email <span class="teacher-required">*</span></label>
                                    <input type="email" name="email"
                                           placeholder="Enter email address"
                                           maxlength="100" required>
                                </div>

                                <div class="teacher-field">
                                    <label>Employee ID <span class="teacher-required">*</span></label>
                                    <input type="text" name="employee_id"
                                           placeholder="Enter employee ID"
                                           maxlength="50" required>
                                </div>

                                <div class="teacher-field">
                                    <label>Department <span class="teacher-required">*</span></label>
                                    <select name="department" required>
                                        <option value="">Select Department</option>
                                        <option value="BCA">BCA</option>
                                        <option value="BBA">BBA</option>
                                        <option value="B.Tech">B.Tech</option>
                                        <option value="MCA">MCA</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>

                                <div class="teacher-field">
                                    <label>Set Login Password <span class="teacher-required">*</span></label>
                                    <input type="password" name="password"
                                           placeholder="Minimum 8 characters"
                                           minlength="8" autocomplete="new-password" required>
                                </div>

                                <div class="teacher-field">
                                    <label>Confirm Password <span class="teacher-required">*</span></label>
                                    <input type="password" name="confirm_password"
                                           placeholder="Re-enter password"
                                           minlength="8" autocomplete="new-password" required>
                                </div>

                                <div class="teacher-field">
                                    <label>Phone</label>
                                    <input type="tel" name="phone"
                                           placeholder="Enter phone number"
                                           maxlength="20">
                                </div>

                                <div class="teacher-field">
                                    <label>Date of Birth</label>
                                    <input type="date" name="date_of_birth">
                                </div>

                                <div class="teacher-field">
                                    <label>Gender</label>
                                    <select name="gender">
                                        <option value="">Select Gender</option>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>

                                <div class="teacher-field">
                                    <label>Address</label>
                                    <textarea name="address"
                                              placeholder="Enter address"></textarea>
                                </div>

                            </div>

                            <button type="submit" class="teacher-submit">
                                <i class="fa-solid fa-plus"></i>
                                Add Teacher
                            </button>

                        </form>

                    </section>

                    <!-- SEARCH -->

                    <form method="GET" class="teacher-search">

                        <input type="text"
                               name="search"
                               value="<?php echo e($search); ?>"
                               placeholder="Search name, employee ID, email, phone...">

                        <button type="submit">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            Search
                        </button>

                        <?php if ($search !== ""): ?>
                            <a href="manage_teachers.php" class="teacher-reset-btn">
                                Reset
                            </a>
                        <?php endif; ?>

                    </form>

                    <div class="teacher-showing">
                        Showing <?php echo $teachers->num_rows; ?>
                        of <?php echo $totalTeachers; ?> teachers.
                    </div>

                    <!-- TABLE -->

                    <div class="teacher-table-wrap">

                        <table class="teacher-table">

                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Employee ID</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Department</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php if ($teachers->num_rows > 0): ?>

                                <?php while ($teacher = $teachers->fetch_assoc()): ?>

                                    <tr>

                                        <td><?php echo e($teacher["id"]); ?></td>
                                        <td><?php echo e($teacher["full_name"]); ?></td>
                                        <td><?php echo e($teacher["employee_id"]); ?></td>
                                        <td><?php echo e($teacher["email"]); ?></td>
                                        <td><?php echo e($teacher["phone"] ?: "-"); ?></td>
                                        <td><?php echo e($teacher["department"]); ?></td>

                                        <td>

                                            <div class="teacher-actions">

                                                <!-- VIEW -->
                                                <a class="teacher-action-btn teacher-view-btn"
                                                   title="View"
                                                   href="manage_teachers.php?view=<?php echo (int)$teacher["id"]; ?>">

                                                    <i class="fa-solid fa-eye"></i>

                                                </a>

                                                <!-- EDIT -->
                                                <a class="teacher-action-btn teacher-edit-btn"
                                                   title="Edit"
                                                   href="manage_teachers.php?edit=<?php echo (int)$teacher["id"]; ?>">

                                                    <i class="fa-solid fa-pen-to-square"></i>

                                                </a>

                                                <!-- DELETE -->
                                                <form method="POST"
                                                      action="manage_teachers.php"
                                                      onsubmit="return confirm('Are you sure you want to delete this teacher?');">

                                                    <input type="hidden" name="action" value="delete">

                                                    <input type="hidden" name="csrf_token"
                                                           value="<?php echo e($csrf); ?>">

                                                    <input type="hidden" name="id"
                                                           value="<?php echo (int)$teacher["id"]; ?>">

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
                                    <td colspan="7" style="text-align:center;padding:25px;">
                                        No teachers found.
                                    </td>
                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                    <!-- PAGINATION -->

                    <?php if ($totalPages > 1): ?>

                        <div class="teacher-pagination">

                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">
                                    Previous
                                </a>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                                <?php if ($i === $page): ?>
                                    <span class="current"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endif; ?>

                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                                <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">
                                    Next
                                </a>
                            <?php endif; ?>

                        </div>

                    <?php endif; ?>

                </section>

                <!-- VIEW TEACHER DETAILS -->

                <?php if ($viewTeacher): ?>

                    <section class="teacher-details-card">

                        <h3>
                            <i class="fa-solid fa-id-card"></i>
                            Teacher Details
                        </h3>

                        <div class="teacher-details">

                            <div class="teacher-detail-item">
                                <strong>Teacher ID</strong>
                                <?php echo e($viewTeacher["id"]); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Full Name</strong>
                                <?php echo e($viewTeacher["full_name"]); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Email</strong>
                                <?php echo e($viewTeacher["email"]); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Employee ID</strong>
                                <?php echo e($viewTeacher["employee_id"]); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Department</strong>
                                <?php echo e($viewTeacher["department"]); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Phone</strong>
                                <?php echo e($viewTeacher["phone"] ?: "-"); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Date of Birth</strong>
                                <?php echo e($viewTeacher["date_of_birth"] ?: "-"); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Gender</strong>
                                <?php echo e($viewTeacher["gender"] ?: "-"); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Address</strong>
                                <?php echo e($viewTeacher["address"] ?: "-"); ?>
                            </div>

                            <div class="teacher-detail-item">
                                <strong>Created At</strong>
                                <?php echo e($viewTeacher["created_at"] ?: "-"); ?>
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

    /* ADD TEACHER FORM */

    const addButton = document.getElementById("toggleAddTeacher");
    const addForm = document.getElementById("addTeacherForm");

    if (addButton && addForm) {

        addButton.addEventListener("click", function () {

            addForm.classList.toggle("open");

            if (addForm.classList.contains("open")) {
                addForm.scrollIntoView({
                    behavior: "smooth",
                    block: "start"
                });
            }

        });
    }

});
</script>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
