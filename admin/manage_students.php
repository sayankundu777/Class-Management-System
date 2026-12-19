
<?php
session_start();
require_once "admin_db.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit();
}

$studentDB = new mysqli("localhost", "root", "", "class_management");

if ($studentDB->connect_error) {
    die("Student database connection failed.");
}

$studentDB->set_charset("utf8mb4");

// Attendance grouping needs each student's stream. Safe additive migration; existing data is preserved.
$streamColumnCheck = $studentDB->query("SHOW COLUMNS FROM students LIKE 'stream'");
if ($streamColumnCheck && $streamColumnCheck->num_rows === 0) {
    $studentDB->query("ALTER TABLE students ADD COLUMN stream VARCHAR(50) NULL AFTER password");
}


if (empty($_SESSION["student_csrf"])) {
    $_SESSION["student_csrf"] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION["student_csrf"];
$error = "";

/* ================= HELPER ================= */

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function redirectStudents($message) {
    header("Location: manage_students.php?message=" . urlencode($message));
    exit();
}

/* ================= POST ACTIONS ================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($csrf, $_POST["csrf_token"] ?? "")) {
        die("Invalid request token. Please reload the page.");
    }

    $action = $_POST["action"] ?? "";

    $id = filter_var($_POST["id"] ?? 0, FILTER_VALIDATE_INT);
    $name = trim($_POST["student_name"] ?? "");
    $roll = trim($_POST["roll_no"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";
    $semester = trim($_POST["semester"] ?? "");
    $stream = trim($_POST["stream"] ?? "");
    $section = trim($_POST["section"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $dob = trim($_POST["date_of_birth"] ?? "");
    $gender = trim($_POST["gender"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $guardian = trim($_POST["guardian_name"] ?? "");
    $guardianPhone = trim($_POST["guardian_phone"] ?? "");
    $emergency = trim($_POST["emergency_contact"] ?? "");

    if ($action === "add" || $action === "edit") {

        if ($name === "" || $roll === "" || $email === "") {
            $error = "Name, Roll Number and Email are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Enter a valid email address.";
        } elseif ($action === "add" && strlen($password) < 8) {
            $error = "Password must contain at least 8 characters.";
        } elseif ($action === "add" && $password !== $confirmPassword) {
            $error = "Password and Confirm Password do not match.";
        } elseif ($action === "edit" && $password !== "" && strlen($password) < 8) {
            $error = "New password must contain at least 8 characters.";
        } else {

            // Duplicate email or roll check
            if ($action === "add") {
                $check = $studentDB->prepare(
                    "SELECT id FROM students WHERE email=? OR roll_no=? LIMIT 1"
                );
                $check->bind_param("ss", $email, $roll);
            } else {
                if (!$id || $id < 1) {
                    die("Invalid student ID.");
                }

                $check = $studentDB->prepare(
                    "SELECT id FROM students
                     WHERE (email=? OR roll_no=?) AND id<>? LIMIT 1"
                );
                $check->bind_param("ssi", $email, $roll, $id);
            }

            $check->execute();
            $duplicate = $check->get_result()->num_rows > 0;
            $check->close();

            if ($duplicate) {
                $error = "Email or Roll Number already exists.";
            } else {

                if ($action === "add") {

                    $hashed = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = $studentDB->prepare(
                        "INSERT INTO students
                        (student_name, roll_no, email, password, stream, semester,
                         section, phone, date_of_birth, gender, address,
                         guardian_name, guardian_phone, emergency_contact)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULLIF(?, ''),
                                 ?, ?, ?, ?, NULLIF(?, ''))"
                    );

                    $stmt->bind_param(
                        "ssssssssssssss",
                        $name, $roll, $email, $hashed, $stream, $semester,
                        $section, $phone, $dob, $gender, $address,
                        $guardian, $guardianPhone, $emergency
                    );

                    if ($stmt->execute()) {
                        $stmt->close();
                        redirectStudents("Student added successfully.");
                    }

                    $error = "Could not add student.";
                    $stmt->close();

                } else {

                    if ($password !== "") {
                        $hashed = password_hash($password, PASSWORD_DEFAULT);

                        $stmt = $studentDB->prepare(
                            "UPDATE students SET
                            student_name=?, roll_no=?, email=?, password=?,
                            stream=?, semester=?, section=?, phone=?,
                            date_of_birth=NULLIF(?, ''), gender=?, address=?,
                            guardian_name=?, guardian_phone=?,
                            emergency_contact=NULLIF(?, '')
                            WHERE id=?"
                        );

                        $stmt->bind_param(
                            "ssssssssssssssi",
                            $name, $roll, $email, $hashed, $stream, $semester,
                            $section, $phone, $dob, $gender, $address,
                            $guardian, $guardianPhone, $emergency, $id
                        );

                    } else {
                        $stmt = $studentDB->prepare(
                            "UPDATE students SET
                            student_name=?, roll_no=?, email=?,
                            stream=?, semester=?, section=?, phone=?,
                            date_of_birth=NULLIF(?, ''), gender=?, address=?,
                            guardian_name=?, guardian_phone=?,
                            emergency_contact=NULLIF(?, '')
                            WHERE id=?"
                        );

                        $stmt->bind_param(
                            "sssssssssssssi",
                            $name, $roll, $email, $stream, $semester,
                            $section, $phone, $dob, $gender, $address,
                            $guardian, $guardianPhone, $emergency, $id
                        );
                    }

                    if ($stmt->execute()) {
                        $stmt->close();
                        redirectStudents("Student updated successfully.");
                    }

                    $error = "Could not update student.";
                    $stmt->close();
                }
            }
        }
    }

    /* ================= DELETE ================= */

    if ($action === "delete") {

        if (!$id || $id < 1) {
            die("Invalid student ID.");
        }

        // Find tables having a student_id column.
        // Do not delete if related records exist.
        $references = $studentDB->query(
            "SELECT TABLE_NAME
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
             AND COLUMN_NAME = 'student_id'
             AND TABLE_NAME <> 'students'"
        );

        $hasRelatedRecords = false;

        while ($ref = $references->fetch_assoc()) {
            $table = str_replace("`", "``", $ref["TABLE_NAME"]);

            $related = $studentDB->prepare(
                "SELECT COUNT(*) AS total FROM `$table` WHERE student_id=?"
            );

            $related->bind_param("i", $id);
            $related->execute();

            if ((int)$related->get_result()->fetch_assoc()["total"] > 0) {
                $hasRelatedRecords = true;
            }

            $related->close();

            if ($hasRelatedRecords) {
                break;
            }
        }

        if ($hasRelatedRecords) {
            redirectStudents(
                "Cannot delete: this student has linked records. Remove or transfer those records first."
            );
        }

        $delete = $studentDB->prepare("DELETE FROM students WHERE id=?");
        $delete->bind_param("i", $id);

        if ($delete->execute() && $delete->affected_rows > 0) {
            $delete->close();
            redirectStudents("Student deleted successfully.");
        }

        $delete->close();
        redirectStudents("Student not found or could not be deleted.");
    }
}

/* ================= SEARCH AND FILTER ================= */

$search = trim($_GET["search"] ?? "");
$semester = trim($_GET["semester"] ?? "");
$section = trim($_GET["section"] ?? "");

$page = max(1, (int)($_GET["page"] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$where = [];
$params = [];
$types = "";

if ($search !== "") {
    $where[] = "(student_name LIKE ? OR roll_no LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $term = "%".$search."%";
    array_push($params, $term, $term, $term, $term);
    $types .= "ssss";
}

if ($semester !== "") {
    $where[] = "semester = ?";
    $params[] = $semester;
    $types .= "s";
}

if ($section !== "") {
    $where[] = "section = ?";
    $params[] = $section;
    $types .= "s";
}

$whereSQL = count($where) ? "WHERE " . implode(" AND ", $where) : "";

/* ================= TOTAL COUNT ================= */

$countStmt = $studentDB->prepare(
    "SELECT COUNT(*) AS total FROM students $whereSQL"
);

if ($types !== "") {
    $countStmt->bind_param($types, ...$params);
}

$countStmt->execute();
$totalStudents = (int)$countStmt->get_result()->fetch_assoc()["total"];
$countStmt->close();

$totalPages = max(1, (int)ceil($totalStudents / $limit));

/* ================= FETCH STUDENTS ================= */

$sql = "SELECT id, student_name, roll_no, email, stream, semester, section,
        created_at, phone, date_of_birth, gender, address,
        guardian_name, guardian_phone, emergency_contact,
        profile_picture, signature_image
        FROM students
        $whereSQL
        ORDER BY id DESC LIMIT ? OFFSET ?";

$stmt = $studentDB->prepare($sql);

$finalParams = $params;
$finalParams[] = $limit;
$finalParams[] = $offset;

$stmt->bind_param($types . "ii", ...$finalParams);
$stmt->execute();

$result = $stmt->get_result();
$students = [];

while ($row = $result->fetch_assoc()) {
    $students[] = $row;
}

/* ================= FILTER OPTIONS ================= */

$semesters = $studentDB->query(
    "SELECT DISTINCT semester FROM students
     WHERE semester IS NOT NULL AND semester<>''
     ORDER BY semester"
);

$sections = $studentDB->query(
    "SELECT DISTINCT section FROM students
     WHERE section IS NOT NULL AND section<>''
     ORDER BY section"
);

$message = $_GET["message"] ?? "";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Students | Admin</title>

<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>
.management-box {
    background:#fff;
    padding:24px;
    border-radius:14px;
    margin-top:25px;
    box-shadow:0 3px 15px rgba(0,0,0,.06);
}

.toolbar {
    display:flex;
    flex-wrap:wrap;
    gap:10px;
    margin:20px 0;
}

.toolbar input,.toolbar select,.form-grid input,
.form-grid select,.form-grid textarea {
    padding:11px;
    border:1px solid #d8deea;
    border-radius:8px;
    box-sizing:border-box;
}

.toolbar input { flex:1; min-width:200px; }

.btn {
    padding:10px 15px;
    border:0;
    border-radius:7px;
    background:#2457c5;
    color:#fff;
    cursor:pointer;
    text-decoration:none;
    display:inline-block;
}

.btn.gray { background:#687386; }
.btn.green { background:#16845b; }
.btn.red { background:#c83e4d; }

.table-wrap { overflow-x:auto; }

.student-table {
    width:100%;
    min-width:850px;
    border-collapse:collapse;
}

.student-table th,.student-table td {
    padding:12px;
    border-bottom:1px solid #e8ebf1;
    text-align:left;
}

.student-table th { background:#f3f6fb; }

.student-table tr:hover { background:#f8faff; }

.actions { display:flex; gap:6px; }

.small-btn {
    padding:7px 10px;
    border:0;
    border-radius:6px;
    color:#fff;
    cursor:pointer;
}

.pagination {
    display:flex;
    gap:8px;
    flex-wrap:wrap;
    margin-top:20px;
}

.pagination a,.pagination span {
    padding:8px 12px;
    border:1px solid #d8deea;
    border-radius:6px;
    text-decoration:none;
    color:#2457c5;
}

.pagination .active { background:#2457c5; color:#fff; }

.notice {
    padding:13px;
    margin:15px 0;
    background:#eaf7ef;
    color:#17663c;
    border-radius:8px;
}

.error {
    padding:13px;
    margin:15px 0;
    background:#fff0f0;
    color:#b42318;
    border-radius:8px;
}

/* Popup */

.modal {
    display:none;
    position:fixed;
    inset:0;
    z-index:9999;
    background:rgba(15,25,45,.60);
    padding:20px;
    overflow-y:auto;
}

.modal-content {
    background:#fff;
    width:100%;
    max-width:750px;
    margin:35px auto;
    padding:25px;
    border-radius:14px;
    position:relative;
}

.modal-close {
    position:absolute;
    right:18px;
    top:15px;
    font-size:24px;
    border:0;
    background:none;
    cursor:pointer;
}

.form-grid {
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:15px;
    margin-top:20px;
}

.form-group label {
    display:block;
    font-weight:600;
    margin-bottom:7px;
}

.form-group input,.form-group select,.form-group textarea {
    width:100%;
}

.form-group.full { grid-column:1/-1; }

.detail-grid {
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:12px;
    margin-top:20px;
}

.detail {
    padding:13px;
    background:#f4f6fa;
    border-radius:8px;
    overflow-wrap:anywhere;
}

.detail strong {
    display:block;
    font-size:12px;
    color:#64748b;
    margin-bottom:5px;
}

.detail.full { grid-column:1/-1; }

@media(max-width:650px) {
    .form-grid,.detail-grid { grid-template-columns:1fr; }
    .form-group.full,.detail.full { grid-column:auto; }
    .modal-content { padding:18px; }
}
</style>
</head>


<body class="admin-portal teacher-dashboard-page">

<div class="teacher-dashboard">

<header class="dashboard-header">

    <div class="dashboard-brand">
        <i class="fa-solid fa-graduation-cap"></i>
        <span>Class Management System</span>
    </div>

    <div class="dashboard-page-title">Manage Students</div>

    <div class="dashboard-header-right">

        <button class="dashboard-icon-button" id="notificationButton" type="button">
            <i class="fa-regular fa-bell"></i>
        </button>

        <button class="teacher-profile-button" id="teacherProfileButton" type="button">
            <span class="teacher-avatar">
                <i class="fa-solid fa-user-shield"></i>
            </span>

            <span class="teacher-profile-text">
                <strong><?= e($_SESSION["admin_name"] ?? "Admin") ?></strong>
                <small>Administrator</small>
            </span>

            <i class="fa-solid fa-chevron-down profile-chevron"></i>
        </button>

        <div class="teacher-profile-dropdown" id="teacherProfileDropdown">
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

        <a href="manage_students.php" class="dashboard-nav-link active">
            <i class="fa-solid fa-users"></i>
            <span>Students</span>
        </a>

        <a href="manage_teachers.php" class="dashboard-nav-link">
            <i class="fa-solid fa-chalkboard-user"></i>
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

<main class="dashboard-main">


<section class="student-page-heading">
    <div>
        <h1>
            <i class="fa-solid fa-user-graduate"></i>
            Manage Students
        </h1>
        <p>Add, view, update and manage registered students.</p>
    </div>

    <a href="admin_dashboard.php" class="admin-back-dashboard">
        <i class="fa-solid fa-arrow-left"></i>
        Back to Dashboard
    </a>
</section>

<section class="dashboard-cards">
    <div class="dashboard-summary-card student-summary-card">
        <div class="summary-icon">
            <i class="fas fa-user-graduate"></i>
        </div>
        <h3>Total Matching Students</h3>
        <div class="summary-value"><?php echo $totalStudents; ?></div>
    </div>
</section>

<section class="management-box">

<div class="student-records-heading">
    <h2>Student Records</h2>

    <button type="button" class="btn green" onclick="openAddModal()">
        <i class="fas fa-user-plus"></i>
        Add New Student
    </button>
</div>

<?php if ($message !== ""): ?>
    <div class="notice"><?php echo e($message); ?></div>
<?php endif; ?>

<?php if ($error !== ""): ?>
    <div class="error"><?php echo e($error); ?></div>
<?php endif; ?>

<form method="GET" class="toolbar">

    <input type="text" name="search"
           placeholder="Search name, roll, email, phone..."
           value="<?php echo e($search); ?>">

    <select name="semester">
        <option value="">All Semesters</option>
        <?php while ($sem = $semesters->fetch_assoc()): ?>
            <option value="<?php echo e($sem["semester"]); ?>"
                <?php echo $semester === $sem["semester"] ? "selected" : ""; ?>>
                <?php echo e($sem["semester"]); ?>
            </option>
        <?php endwhile; ?>
    </select>

    <select name="section">
        <option value="">All Sections</option>
        <?php while ($sec = $sections->fetch_assoc()): ?>
            <option value="<?php echo e($sec["section"]); ?>"
                <?php echo $section === $sec["section"] ? "selected" : ""; ?>>
                <?php echo e($sec["section"]); ?>
            </option>
        <?php endwhile; ?>
    </select>

    <button class="btn" type="submit">
        <i class="fas fa-search"></i> Search
    </button>

    <a class="btn gray" href="manage_students.php">Reset</a>
</form>

<p>Showing <?php echo count($students); ?> of <?php echo $totalStudents; ?> students.</p>

<div class="table-wrap">
<table class="student-table">

<thead>
<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Roll No</th>
    <th>Email</th>
    <th>Phone</th>
    <th>Stream</th>
    <th>Semester</th>
    <th>Section</th>
    <th>Actions</th>
</tr>
</thead>

<tbody>

<?php if (count($students) > 0): ?>

<?php foreach ($students as $student): ?>

<tr>
    <td><?php echo e($student["id"]); ?></td>
    <td><?php echo e($student["student_name"]); ?></td>
    <td><?php echo e($student["roll_no"]); ?></td>
    <td><?php echo e($student["email"]); ?></td>
    <td><?php echo e($student["phone"]); ?></td>
    <td><?php echo e($student["stream"]); ?></td>
    <td><?php echo e($student["semester"]); ?></td>
    <td><?php echo e($student["section"]); ?></td>

    <td>
        <div class="actions">

            <button type="button" class="small-btn"
                    style="background:#16845b"
                    onclick='viewStudent(<?php echo e(json_encode($student, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)); ?>)'>
                <i class="fas fa-eye"></i>
            </button>

            <button type="button" class="small-btn"
                    style="background:#2457c5"
                    onclick='editStudent(<?php echo e(json_encode($student, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)); ?>)'>
                <i class="fas fa-edit"></i>
            </button>

            <form method="POST" onsubmit="return confirm('Are you sure you want to delete this student?');">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?php echo (int)$student["id"]; ?>">
                <button type="submit" class="small-btn" style="background:#c83e4d">
                    <i class="fas fa-trash"></i>
                </button>
            </form>

        </div>
    </td>
</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>
    <td colspan="9" style="text-align:center;padding:25px;">
        No student records found.
    </td>
</tr>

<?php endif; ?>

</tbody>
</table>
</div>

<?php if ($totalPages > 1): ?>
<div class="pagination">

    <?php
    $queryParams = [
        "search" => $search,
        "semester" => $semester,
        "section" => $section
    ];
    ?>

    <?php if ($page > 1): ?>
        <a href="?<?php echo e(http_build_query($queryParams + ["page" => $page - 1])); ?>">Previous</a>
    <?php endif; ?>

    <?php for ($i=1; $i<=$totalPages; $i++): ?>
        <?php if ($i === $page): ?>
            <span class="active"><?php echo $i; ?></span>
        <?php else: ?>
            <a href="?<?php echo e(http_build_query($queryParams + ["page" => $i])); ?>">
                <?php echo $i; ?>
            </a>
        <?php endif; ?>
    <?php endfor; ?>

    <?php if ($page < $totalPages): ?>
        <a href="?<?php echo e(http_build_query($queryParams + ["page" => $page + 1])); ?>">Next</a>
    <?php endif; ?>

</div>
<?php endif; ?>

</section>
</main>
</div>

<footer class="dashboard-footer">
    <span>© 2026 EduKernel Class Management System</span>
    <span class="dashboard-online-status">
        <span class="online-dot"></span> System Online
    </span>
</footer>

</div>

<!-- ADD / EDIT MODAL -->

<div class="modal" id="studentFormModal">
<div class="modal-content">

<button class="modal-close" onclick="closeModal('studentFormModal')">&times;</button>

<h2 id="formTitle">Add New Student</h2>

<form method="POST">
<input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">
<input type="hidden" name="action" id="formAction" value="add">
<input type="hidden" name="id" id="formId">

<div class="form-grid">

    <div class="form-group">
        <label>Student Name *</label>
        <input type="text" name="student_name" id="f_name" required>
    </div>

    <div class="form-group">
        <label>Roll Number *</label>
        <input type="text" name="roll_no" id="f_roll" required>
    </div>

    <div class="form-group">
        <label>Email *</label>
        <input type="email" name="email" id="f_email" required>
    </div>

    <div class="form-group">
        <label id="passwordLabel">Password *</label>
        <input type="password" name="password" id="f_password"
               minlength="8" autocomplete="new-password">
    </div>

    <div class="form-group" id="confirmPasswordGroup">
        <label>Confirm Password *</label>
        <input type="password" name="confirm_password" id="f_confirm_password"
               minlength="8" autocomplete="new-password">

    </div>

    <div class="form-group">
        <label>Stream *</label>
        <select name="stream" id="f_stream" required>
            <option value="">Select Stream</option>
            <option value="BCA">BCA</option>
            <option value="BBA">BBA</option>
            <option value="B.Tech">B.Tech</option>
        </select>
    </div>

    <div class="form-group">
        <label>Semester</label>
        <select name="semester" id="f_semester">
            <option value="">Select Semester</option>
            <?php for ($i=1; $i<=8; $i++): ?>
                <option value="<?php echo $i; ?>">Semester <?php echo $i; ?></option>
            <?php endfor; ?>
        </select>
    </div>

    <div class="form-group">
        <label>Section</label>
        <input type="text" name="section" id="f_section">
    </div>

    <div class="form-group">
        <label>Phone</label>
        <input type="tel" name="phone" id="f_phone">
    </div>

    <div class="form-group">
        <label>Date of Birth</label>
        <input type="date" name="date_of_birth" id="f_dob">
    </div>

    <div class="form-group">
        <label>Gender</label>
        <select name="gender" id="f_gender">
            <option value="">Select Gender</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
            <option value="Other">Other</option>
        </select>
    </div>

    <div class="form-group">
        <label>Guardian Name</label>
        <input type="text" name="guardian_name" id="f_guardian">
    </div>

    <div class="form-group">
        <label>Guardian Phone</label>
        <input type="tel" name="guardian_phone" id="f_guardian_phone">
    </div>

    <div class="form-group">
        <label>Emergency Contact</label>
        <input type="tel" name="emergency_contact" id="f_emergency">
    </div>

    <div class="form-group full">
        <label>Address</label>
        <textarea name="address" id="f_address" rows="3"></textarea>
    </div>

</div>

<button type="submit" class="btn green" style="margin-top:20px;">
    <i class="fas fa-save"></i> Save Student
</button>

<button type="button" class="btn gray" onclick="closeModal('studentFormModal')">
    Cancel
</button>

</form>
</div>
</div>

<!-- VIEW MODAL -->

<div class="modal" id="studentViewModal">
<div class="modal-content">

<button class="modal-close" onclick="closeModal('studentViewModal')">&times;</button>

<h2 id="v_name">Student Details</h2>
<p id="v_roll"></p>

<div class="detail-grid" id="studentDetails"></div>

<button class="btn gray" style="margin-top:20px;"
        onclick="closeModal('studentViewModal')">Close</button>

</div>
</div>

<script src="../js/script.js"></script>

<script>
function openAddModal() {
    document.getElementById("formTitle").textContent = "Add New Student";
    document.getElementById("formAction").value = "add";
    document.getElementById("formId").value = "";

    document.querySelector("#studentFormModal form").reset();

    document.getElementById("f_password").required = true;
    document.getElementById("f_confirm_password").required = true;
    document.getElementById("f_confirm_password").value = "";
    document.getElementById("confirmPasswordGroup").style.display = "block";
    document.getElementById("passwordLabel").textContent = "Set Login Password *";

    document.getElementById("studentFormModal").style.display = "block";
}

function editStudent(s) {
    document.getElementById("formTitle").textContent = "Edit Student";
    document.getElementById("formAction").value = "edit";
    document.getElementById("formId").value = s.id;

    const fields = {
        f_name: "student_name",
        f_roll: "roll_no",
        f_email: "email",
        f_stream: "stream",
        f_semester: "semester",
        f_section: "section",
        f_phone: "phone",
        f_dob: "date_of_birth",
        f_gender: "gender",
        f_address: "address",
        f_guardian: "guardian_name",
        f_guardian_phone: "guardian_phone",
        f_emergency: "emergency_contact"
    };

    Object.keys(fields).forEach(id => {
        document.getElementById(id).value = s[fields[id]] || "";
    });

    document.getElementById("f_password").value = "";
    document.getElementById("f_password").required = false;
    document.getElementById("f_confirm_password").value = "";
    document.getElementById("f_confirm_password").required = false;
    document.getElementById("confirmPasswordGroup").style.display = "none";
    document.getElementById("passwordLabel").textContent =
        "New Password (leave blank to keep current)";

    document.getElementById("studentFormModal").style.display = "block";
}

function viewStudent(s) {
    document.getElementById("v_name").textContent = s.student_name || "Student Details";
    document.getElementById("v_roll").textContent = "Roll Number: " + (s.roll_no || "");

    const labels = {
        email: "Email",
        phone: "Phone",
        semester: "Semester",
        section: "Section",
        date_of_birth: "Date of Birth",
        gender: "Gender",
        address: "Address",
        guardian_name: "Guardian Name",
        guardian_phone: "Guardian Phone",
        emergency_contact: "Emergency Contact",
        created_at: "Registration Date",
        profile_picture: "Profile Picture",
        signature_image: "Signature Image"
    };

    const container = document.getElementById("studentDetails");
    container.replaceChildren();

    Object.entries(labels).forEach(([key, label]) => {
        const box = document.createElement("div");
        box.className = "detail" + (key === "address" ? " full" : "");

        const strong = document.createElement("strong");
        strong.textContent = label;

        const span = document.createElement("span");

        if (key === "profile_picture" || key === "signature_image") {
            span.textContent = s[key] ? "Uploaded" : "Not uploaded";
        } else {
            span.textContent = s[key] || "Not provided";
        }

        box.append(strong, span);
        container.appendChild(box);
    });

    document.getElementById("studentViewModal").style.display = "block";
}

function closeModal(id) {
    document.getElementById(id).style.display = "none";
}

window.addEventListener("click", function(event) {
    if (event.target.classList.contains("modal")) {
        event.target.style.display = "none";
    }
});

window.addEventListener("keydown", function(event) {
    if (event.key === "Escape") {
        document.querySelectorAll(".modal").forEach(modal => {
            modal.style.display = "none";
        });
    }
});
</script>

</body>
</html>

<?php
$stmt->close();
$studentDB->close();
?>
