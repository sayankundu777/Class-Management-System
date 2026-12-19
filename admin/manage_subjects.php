
<?php

session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

require_once "admin_db.php";

/* Safely seed the Admin subject catalogue from existing Teacher records.
   Existing rows are matched by name + stream + semester; no table is dropped. */
$legacyTeacherSubjects = $teacherConn->query("SELECT subject_name, subject_code, stream, semester, status FROM subjects WHERE TRIM(COALESCE(stream,'')) <> '' AND TRIM(COALESCE(semester,'')) <> ''");
if ($legacyTeacherSubjects) {
    $findExisting = $adminConn->prepare("SELECT id FROM subjects WHERE LOWER(TRIM(subject_name)) = LOWER(TRIM(?)) AND LOWER(TRIM(stream)) = LOWER(TRIM(?)) AND LOWER(TRIM(semester)) = LOWER(TRIM(?)) LIMIT 1");
    $addExisting = $adminConn->prepare("INSERT INTO subjects (subject_name, subject_code, stream, semester, description, status) VALUES (?, ?, ?, ?, '', ?)");
    if ($findExisting && $addExisting) {
        while ($legacy = $legacyTeacherSubjects->fetch_assoc()) {
            $name = trim($legacy['subject_name'] ?? '');
            $stream = trim($legacy['stream'] ?? '');
            $semester = trim($legacy['semester'] ?? '');
            if ($name === '' || $stream === '' || $semester === '') continue;
            $findExisting->bind_param("sss", $name, $stream, $semester);
            $findExisting->execute();
            $found = $findExisting->get_result()->fetch_assoc();
            if (!$found) {
                $code = trim($legacy['subject_code'] ?? '');
                if ($code === '') $code = null;
                // Avoid violating the Admin catalogue's unique subject_code constraint.
                if ($code !== null) {
                    $codeCheck = $adminConn->prepare("SELECT id FROM subjects WHERE subject_code = ? LIMIT 1");
                    if ($codeCheck) { $codeCheck->bind_param("s", $code); $codeCheck->execute(); if ($codeCheck->get_result()->fetch_assoc()) $code = null; $codeCheck->close(); }
                }
                $status = (($legacy['status'] ?? 'active') === 'inactive') ? 'inactive' : 'active';
                $addExisting->bind_param("sssss", $name, $code, $stream, $semester, $status);
                $addExisting->execute();
            }
        }
        $findExisting->close();
        $addExisting->close();
    }
}

$adminName = $_SESSION["admin_name"] ?? "Admin";

if (empty($_SESSION["subjects_csrf"])) {
    $_SESSION["subjects_csrf"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["subjects_csrf"];
$message = "";
$messageType = "success";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function redirectWithMessage($message, $type = "success") {
    $_SESSION["subjects_message"] = $message;
    $_SESSION["subjects_message_type"] = $type;
    header("Location: manage_subjects.php");
    exit;
}

if (isset($_SESSION["subjects_message"])) {
    $message = $_SESSION["subjects_message"];
    $messageType = $_SESSION["subjects_message_type"] ?? "success";
    unset($_SESSION["subjects_message"], $_SESSION["subjects_message_type"]);
}

/* ---------------- HANDLE FORM ACTIONS ---------------- */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["subjects_csrf"], $_POST["csrf_token"])
    ) {
        redirectWithMessage("Invalid request. Please try again.", "error");
    }

    $action = $_POST["action"] ?? "";

    if ($action === "save") {
        $id = (int)($_POST["subject_id"] ?? 0);
        $subjectName = trim($_POST["subject_name"] ?? "");
        $subjectCode = trim($_POST["subject_code"] ?? "");
        $description = trim($_POST["description"] ?? "");
        $stream = trim($_POST["stream"] ?? "");
        $semester = trim($_POST["semester"] ?? "");

        if ($subjectName === "" || $stream === "" || $semester === "") {
            redirectWithMessage("Subject name is required.", "error");
        }

        if (mb_strlen($subjectName) > 100 || mb_strlen($subjectCode) > 50) {
            redirectWithMessage("Subject name or code is too long.", "error");
        }

        $subjectCodeValue = ($subjectCode === "") ? null : $subjectCode;

        if ($id > 0) {
            $stmt = $adminConn->prepare(
                "UPDATE subjects
                 SET subject_name = ?, subject_code = ?, description = ?, stream = ?, semester = ?
                 WHERE id = ?"
            );
            $stmt->bind_param("sssssi", $subjectName, $subjectCodeValue, $description, $stream, $semester, $id);
        } else {
            $stmt = $adminConn->prepare(
                "INSERT INTO subjects (subject_name, subject_code, description, stream, semester, status)
                 VALUES (?, ?, ?, ?, ?, 'active')"
            );
            $stmt->bind_param("sssss", $subjectName, $subjectCodeValue, $description, $stream, $semester);
        }

        if ($stmt->execute()) {
            $savedSubjectId = $id > 0 ? $id : (int)$adminConn->insert_id;
            $stmt->close();

            // Keep the shared subject catalog aligned across the existing databases.
            $teacherSync = @new mysqli("localhost", "root", "", "teacher_classs_management");
            if (!$teacherSync->connect_error) {
                $teacherSync->set_charset("utf8mb4");
                $sync = $teacherSync->prepare("INSERT INTO subjects (subject_name, subject_code, stream, semester, status, admin_subject_id) VALUES (?, ?, ?, ?, 'active', ?) ON DUPLICATE KEY UPDATE subject_name=VALUES(subject_name), subject_code=VALUES(subject_code), stream=VALUES(stream), semester=VALUES(semester), status='active'");
                if ($sync) { $sync->bind_param("ssssi", $subjectName, $subjectCodeValue, $stream, $semester, $savedSubjectId); $sync->execute(); $sync->close(); }
                $teacherSync->close();
            }
            $studentSync = @new mysqli("localhost", "root", "", "class_management");
            if (!$studentSync->connect_error) {
                $studentSync->set_charset("utf8mb4");
                $sync = $studentSync->prepare("INSERT INTO subjects (subject_name, subject_code, stream, semester, description, status, admin_subject_id) VALUES (?, ?, ?, ?, ?, 'active', ?) ON DUPLICATE KEY UPDATE subject_name=VALUES(subject_name), subject_code=VALUES(subject_code), stream=VALUES(stream), semester=VALUES(semester), description=VALUES(description), status='active'");
                if ($sync) { $sync->bind_param("sssssi", $subjectName, $subjectCodeValue, $stream, $semester, $description, $savedSubjectId); $sync->execute(); $sync->close(); }
                $studentSync->close();
            }
            redirectWithMessage($id > 0 ? "Subject updated successfully." : "Subject added successfully.");
        }

        $error = $stmt->errno;
        $stmt->close();

        if ($error === 1062) {
            redirectWithMessage("This subject code already exists. Use a different code.", "error");
        }

        redirectWithMessage("Unable to save subject. Please check the database.", "error");
    }

    if ($action === "status") {
        $id = (int)($_POST["subject_id"] ?? 0);
        $newStatus = $_POST["new_status"] ?? "";

        if ($id <= 0 || !in_array($newStatus, ["active", "inactive"], true)) {
            redirectWithMessage("Invalid subject status.", "error");
        }

        $stmt = $adminConn->prepare("UPDATE subjects SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $newStatus, $id);

        if ($stmt->execute() && $stmt->affected_rows >= 0) {
            $stmt->close();
            foreach (["teacher_classs_management", "class_management"] as $dbName) {
                $syncDb = @new mysqli("localhost", "root", "", $dbName);
                if (!$syncDb->connect_error) {
                    $syncDb->set_charset("utf8mb4");
                    $syncStatus = $syncDb->prepare("UPDATE subjects SET status=? WHERE admin_subject_id=?");
                    if ($syncStatus) { $syncStatus->bind_param("si", $newStatus, $id); $syncStatus->execute(); $syncStatus->close(); }
                    $syncDb->close();
                }
            }
            redirectWithMessage("Subject status updated successfully.");
        }

        $stmt->close();
        redirectWithMessage("Unable to update subject status.", "error");
    }

    if ($action === "delete") {
        $id = (int)($_POST["subject_id"] ?? 0);

        if ($id <= 0) {
            redirectWithMessage("Invalid subject.", "error");
        }

        /*
         * Do not delete a subject that is already used
         * by classes, teacher assignments, results or resources.
         */
        $referenceTables = [
            ["classes", "subject_id"],
            ["teacher_assignments", "subject_id"],
            ["results", "subject_id"],
            ["study_resources", "subject_id"]
        ];

        $isUsed = false;

        foreach ($referenceTables as $reference) {
            $table = $reference[0];
            $column = $reference[1];

            $check = $adminConn->prepare(
                "SELECT COUNT(*) AS total FROM `$table` WHERE `$column` = ?"
            );

            if (!$check) {
                $isUsed = true;
                break;
            }

            $check->bind_param("i", $id);
            $check->execute();
            $result = $check->get_result();
            $count = (int)($result->fetch_assoc()["total"] ?? 0);
            $check->close();

            if ($count > 0) {
                $isUsed = true;
                break;
            }
        }

        if ($isUsed) {
            redirectWithMessage(
                "This subject is already assigned or used in academic records. Deactivate it instead of deleting.",
                "error"
            );
        }

        $stmt = $adminConn->prepare("DELETE FROM subjects WHERE id = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            $stmt->close();
            redirectWithMessage("Subject deleted successfully.");
        }

        $stmt->close();
        redirectWithMessage("Unable to delete subject.", "error");
    }
}

/* ---------------- SEARCH AND FILTER ---------------- */

$search = trim($_GET["search"] ?? "");
$statusFilter = $_GET["status"] ?? "all";

$allowedStatuses = ["all", "active", "inactive"];
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = "all";
}

$where = [];
$params = [];
$types = "";

if ($search !== "") {
    $where[] = "(subject_name LIKE ? OR subject_code LIKE ? OR description LIKE ?)";
    $term = "%" . $search . "%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $types .= "sss";
}

if ($statusFilter !== "all") {
    $where[] = "status = ?";
    $params[] = $statusFilter;
    $types .= "s";
}

$whereSQL = $where ? "WHERE " . implode(" AND ", $where) : "";

/* ---------------- PAGINATION ---------------- */

$perPage = 8;
$page = max(1, (int)($_GET["page"] ?? 1));

$countSQL = "SELECT COUNT(*) AS total FROM subjects $whereSQL";
$countStmt = $adminConn->prepare($countSQL);

if ($types !== "") {
    $countStmt->bind_param($types, ...$params);
}

$countStmt->execute();
$totalSubjects = (int)($countStmt->get_result()->fetch_assoc()["total"] ?? 0);
$countStmt->close();

$totalPages = max(1, (int)ceil($totalSubjects / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

/* ---------------- FETCH SUBJECTS ---------------- */

$listSQL = "SELECT id, subject_name, subject_code, stream, semester, description, status
            FROM subjects
            $whereSQL
            ORDER BY id DESC
            LIMIT ? OFFSET ?";

$listStmt = $adminConn->prepare($listSQL);

$listTypes = $types . "ii";
$listParams = $params;
$listParams[] = $perPage;
$listParams[] = $offset;

$listStmt->bind_param($listTypes, ...$listParams);
$listStmt->execute();
$subjectsResult = $listStmt->get_result();

$subjects = [];
while ($row = $subjectsResult->fetch_assoc()) {
    $subjects[] = $row;
}
$listStmt->close();

/* ---------------- DASHBOARD COUNTS ---------------- */

$totalActive = 0;
$totalInactive = 0;

$countResult = $adminConn->query(
    "SELECT status, COUNT(*) AS total FROM subjects GROUP BY status"
);

if ($countResult) {
    while ($countRow = $countResult->fetch_assoc()) {
        if ($countRow["status"] === "active") {
            $totalActive = (int)$countRow["total"];
        } elseif ($countRow["status"] === "inactive") {
            $totalInactive = (int)$countRow["total"];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Subjects | Class Management System</title>

    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="admin-portal teacher-dashboard-page">
<div class="teacher-dashboard">

    <header class="dashboard-header">
        <div class="dashboard-brand">
            <i class="fa-solid fa-graduation-cap"></i>
            <span>Class Management System</span>
        </div>

        <div class="dashboard-page-title">Manage Subjects</div>

        <div class="dashboard-header-right">
            <button class="dashboard-icon-button" id="notificationButton" type="button">
                <i class="fa-regular fa-bell"></i>
                <span class="notification-dot"></span>
            </button>

            <button class="teacher-profile-button" id="teacherProfileButton" type="button">
                <span class="teacher-avatar">
                    <i class="fa-solid fa-user-shield"></i>
                </span>
                <span class="teacher-profile-text">
                    <strong><?= e($adminName) ?></strong>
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
                <a href="admin_dashboard.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-house"></i><span>Dashboard</span>
                </a>
                <a href="manage_students.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-user-graduate"></i><span>Students</span>
                </a>
                <a href="manage_teachers.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-chalkboard-user"></i><span>Teachers</span>
                </a>
                <a href="manage_classes.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-school"></i><span>Classes</span>
                </a>
                <a href="manage_subjects.php" class="dashboard-nav-link active">
                    <i class="fa-solid fa-book-open"></i><span>Subjects</span>
                </a>
                <a href="manage_attendance.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-calendar-check"></i><span>Attendance</span>
                </a>
<a href="settings.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-gear"></i><span>Settings</span>
                </a>
            </nav>

            <div class="dashboard-footer">
                <a href="logout.php" class="dashboard-nav-link">
                    <i class="fa-solid fa-right-from-bracket"></i><span>Logout</span>
                </a>
            </div>
        </aside>

        <main class="dashboard-main subjects-main">

            <div class="subjects-page-heading">
                <div>
                    <h1>Subject Management</h1>
                    <p>Add, organize and manage academic subjects.</p>
                </div>

                <button type="button" class="subjects-primary-btn" id="openSubjectModal">
                    <i class="fa-solid fa-plus"></i> Add Subject
                </button>
            </div>

            <?php if ($message !== ""): ?>
                <div class="subjects-alert <?= $messageType === "error" ? "error" : "success" ?>">
                    <i class="fa-solid <?= $messageType === "error" ? "fa-circle-exclamation" : "fa-circle-check" ?>"></i>
                    <?= e($message) ?>
                </div>
            <?php endif; ?>

            <section class="subjects-stat-grid">
                <div class="subjects-stat-card">
                    <div class="subjects-stat-icon blue"><i class="fa-solid fa-book"></i></div>
                    <div><span>Total Subjects</span><strong><?= $totalActive + $totalInactive ?></strong></div>
                </div>
                <div class="subjects-stat-card">
                    <div class="subjects-stat-icon green"><i class="fa-solid fa-circle-check"></i></div>
                    <div><span>Active Subjects</span><strong><?= $totalActive ?></strong></div>
                </div>
                <div class="subjects-stat-card">
                    <div class="subjects-stat-icon orange"><i class="fa-solid fa-circle-pause"></i></div>
                    <div><span>Inactive Subjects</span><strong><?= $totalInactive ?></strong></div>
                </div>
            </section>

            <section class="subjects-panel">

                <div class="subjects-toolbar">
                    <form method="GET" class="subjects-search-form">
                        <div class="subjects-search-box">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input
                                type="search"
                                name="search"
                                placeholder="Search subject name, code..."
                                value="<?= e($search) ?>"
                            >
                        </div>

                        <select name="status" class="subjects-filter">
                            <option value="all" <?= $statusFilter === "all" ? "selected" : "" ?>>All Status</option>
                            <option value="active" <?= $statusFilter === "active" ? "selected" : "" ?>>Active</option>
                            <option value="inactive" <?= $statusFilter === "inactive" ? "selected" : "" ?>>Inactive</option>
                        </select>

                        <button type="submit" class="subjects-filter-btn">Apply</button>
                        <a href="manage_subjects.php" class="subjects-reset-btn">Reset</a>
                    </form>
                </div>

                <div class="subjects-table-wrap">
                    <table class="subjects-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Subject Name</th>
                                <th>Subject Code</th>
                                <th>Description</th>
                                <th>Stream</th>
                                <th>Semester</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>

                        <?php if (empty($subjects)): ?>
                            <tr>
                                <td colspan="8" class="subjects-empty">
                                    <i class="fa-regular fa-folder-open"></i>
                                    <strong>No subjects found</strong>
                                    <span>Try another search or add a new subject.</span>
                                </td>
                            </tr>
                        <?php else: ?>

                            <?php foreach ($subjects as $subject): ?>
                                <tr>
                                    <td>#<?= (int)$subject["id"] ?></td>
                                    <td>
                                        <div class="subjects-name-cell">
                                            <span class="subjects-book-icon"><i class="fa-solid fa-book-open"></i></span>
                                            <strong><?= e($subject["subject_name"]) ?></strong>
                                        </div>
                                    </td>
                                    <td><?= $subject["subject_code"] ? e($subject["subject_code"]) : "—" ?></td>
                                    <td><?= e($subject["stream"] ?? "Unassigned") ?></td>
                                    <td><?= e($subject["semester"] ?? "Unassigned") ?></td>
                                    <td class="subjects-description">
                                        <?= e($subject["description"] ?: "No description") ?>
                                    </td>
                                    <td>
                                        <span class="subjects-status <?= e($subject["status"]) ?>">
                                            <?= ucfirst(e($subject["status"])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="subjects-actions">
                                            <button
                                                type="button"
                                                class="subjects-action-btn view"
                                                title="View"
                                                data-view-subject
                                                data-name="<?= e($subject["subject_name"]) ?>"
                                                data-code="<?= e($subject["subject_code"]) ?>"
                                                data-stream="<?= e($subject["stream"] ?? "") ?>"
                                                data-semester="<?= e($subject["semester"] ?? "") ?>"
                                                data-description="<?= e($subject["description"]) ?>"
                                                data-status="<?= e($subject["status"]) ?>"
                                            ><i class="fa-regular fa-eye"></i></button>

                                            <button
                                                type="button"
                                                class="subjects-action-btn edit"
                                                title="Edit"
                                                data-edit-subject
                                                data-id="<?= (int)$subject["id"] ?>"
                                                data-name="<?= e($subject["subject_name"]) ?>"
                                                data-code="<?= e($subject["subject_code"]) ?>"
                                                data-stream="<?= e($subject["stream"] ?? "") ?>"
                                                data-semester="<?= e($subject["semester"] ?? "") ?>"
                                                data-description="<?= e($subject["description"]) ?>"
                                            ><i class="fa-regular fa-pen-to-square"></i></button>

                                            <form method="POST" class="subjects-inline-form">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="action" value="status">
                                                <input type="hidden" name="subject_id" value="<?= (int)$subject["id"] ?>">
                                                <input type="hidden" name="new_status" value="<?= $subject["status"] === "active" ? "inactive" : "active" ?>">

                                                <button
                                                    type="submit"
                                                    class="subjects-action-btn toggle"
                                                    title="<?= $subject["status"] === "active" ? "Deactivate" : "Activate" ?>"
                                                    data-confirm-status
                                                ><i class="fa-solid <?= $subject["status"] === "active" ? "fa-toggle-on" : "fa-toggle-off" ?>"></i></button>
                                            </form>

                                            <form method="POST" class="subjects-inline-form">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="subject_id" value="<?= (int)$subject["id"] ?>">

                                                <button
                                                    type="submit"
                                                    class="subjects-action-btn delete"
                                                    title="Delete"
                                                    data-confirm-delete
                                                ><i class="fa-regular fa-trash-can"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>
                    </table>
                </div>

                <div class="subjects-table-footer">
                    <span>
                        Showing <?= $totalSubjects > 0 ? $offset + 1 : 0 ?>
                        to <?= min($offset + $perPage, $totalSubjects) ?>
                        of <?= $totalSubjects ?> subjects
                    </span>

                    <?php if ($totalPages > 1): ?>
                        <div class="subjects-pagination">
                            <?php
                            $queryBase = [
                                "search" => $search,
                                "status" => $statusFilter
                            ];
                            ?>

                            <?php if ($page > 1): ?>
                                <a href="?<?= e(http_build_query($queryBase + ["page" => $page - 1])) ?>">
                                    <i class="fa-solid fa-chevron-left"></i>
                                </a>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <a
                                    href="?<?= e(http_build_query($queryBase + ["page" => $i])) ?>"
                                    class="<?= $i === $page ? "current" : "" ?>"
                                ><?= $i ?></a>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                                <a href="?<?= e(http_build_query($queryBase + ["page" => $page + 1])) ?>">
                                    <i class="fa-solid fa-chevron-right"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

            </section>
        </main>
    </div>
</div>

<!-- ADD / EDIT SUBJECT MODAL -->
<div class="subjects-modal" id="subjectModal">
    <div class="subjects-modal-content">
        <div class="subjects-modal-header">
            <div>
                <h2 id="subjectModalTitle">Add New Subject</h2>
                <p>Enter the subject information below.</p>
            </div>
            <button type="button" class="subjects-modal-close" data-close-subject-modal>
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" id="subjectForm">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="subject_id" id="subjectId" value="0">

            <div class="subjects-form-group">
                <label for="subjectName">Subject Name <span>*</span></label>
                <input type="text" name="subject_name" id="subjectName" maxlength="100" required placeholder="Enter subject name">
            </div>

            <div class="subjects-form-group">
                <label for="subjectCode">Subject Code</label>
                <input type="text" name="subject_code" id="subjectCode" maxlength="50" placeholder="Example: BCA101">
            </div>

            <div class="subjects-form-group">
                <label for="subjectStream">Stream <span>*</span></label>
                <select name="stream" id="subjectStream" required>
                    <option value="">Select Stream</option>
                    <option value="BCA">BCA</option><option value="BBA">BBA</option>
                    <option value="B.Tech">B.Tech</option><option value="MCA">MCA</option>
                </select>
            </div>
            <div class="subjects-form-group">
                <label for="subjectSemester">Semester <span>*</span></label>
                <select name="semester" id="subjectSemester" required>
                    <option value="">Select Semester</option>
                    <?php for ($i=1; $i<=8; $i++): ?>
                        <option value="<?= $i ?>"><?= $i ?><?= $i===1?'st':($i===2?'nd':($i===3?'rd':'th')) ?> Semester</option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="subjects-form-group">
                <label for="subjectDescription">Description</label>
                <textarea name="description" id="subjectDescription" rows="4" placeholder="Write a short description..."></textarea>
            </div>

            <div class="subjects-modal-actions">
                <button type="button" class="subjects-cancel-btn" data-close-subject-modal>Cancel</button>
                <button type="submit" class="subjects-primary-btn">
                    <i class="fa-solid fa-floppy-disk"></i> Save Subject
                </button>
            </div>
        </form>
    </div>
</div>

<!-- VIEW SUBJECT MODAL -->
<div class="subjects-modal" id="subjectViewModal">
    <div class="subjects-modal-content subjects-view-content">
        <div class="subjects-modal-header">
            <div>
                <h2>Subject Details</h2>
                <p>Information about this subject.</p>
            </div>
            <button type="button" class="subjects-modal-close" data-close-subject-modal>
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="subjects-view-details">
            <div><span>Subject Name</span><strong id="viewSubjectName">—</strong></div>
            <div><span>Subject Code</span><strong id="viewSubjectCode">—</strong></div>
            <div><span>Status</span><strong id="viewSubjectStatus">—</strong></div>
            <div class="full"><span>Description</span><p id="viewSubjectDescription">—</p></div>
        </div>
    </div>
</div>

<script src="../js/script.js"></script>
</body>
</html>
