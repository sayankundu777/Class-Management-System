<?php
session_start();
require_once "../teacher_db.php";

/* =========================================
   AUTHENTICATION
========================================= */

if (!isset($_SESSION["teacher_id"])) {
    header("Location: teacher_login.html");
    exit;
}

$teacher_id = (int)$_SESSION["teacher_id"];


/* =========================================
   HELPER FUNCTIONS
========================================= */

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function setMessage($message, $type = "success") {
    $_SESSION["an_message"] = $message;
    $_SESSION["an_message_type"] = $type;
}

function redirectPage() {
    header("Location: assignments_notes.php");
    exit;
}

function normalizeSemester($semester) {

    $semester = strtolower(trim((string)$semester));
    $semester = str_replace(" semester", "", $semester);

    $map = [
        "1" => "1", "1st" => "1", "first" => "1",
        "2" => "2", "2nd" => "2", "second" => "2",
        "3" => "3", "3rd" => "3", "third" => "3",
        "4" => "4", "4th" => "4", "fourth" => "4",
        "5" => "5", "5th" => "5", "fifth" => "5",
        "6" => "6", "6th" => "6", "sixth" => "6",
        "7" => "7", "7th" => "7", "seventh" => "7",
        "8" => "8", "8th" => "8", "eighth" => "8"
    ];

    return $map[$semester] ?? "";
}

function semesterLabel($number) {

    $suffix = "th";

    if ($number == 1) $suffix = "st";
    if ($number == 2) $suffix = "nd";
    if ($number == 3) $suffix = "rd";

    return $number . $suffix . " Semester";
}


/* =========================================
   CSRF TOKEN
========================================= */

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function verifyCSRF() {

    if (
        !isset($_POST["csrf_token"]) ||
        !isset($_SESSION["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        throw new Exception("Invalid request. Please try again.");
    }
}


/* =========================================
   UPLOAD CONFIGURATION
========================================= */

$assignmentUploadDir = "../uploads/assignments/";
$notesUploadDir = "../uploads/notes/";

$allowedExtensions = [
    "pdf", "doc", "docx",
    "ppt", "pptx", "txt", "zip"
];

$maxFileSize = 10 * 1024 * 1024;

foreach ([$assignmentUploadDir, $notesUploadDir] as $dir) {

    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}


/* =========================================
   UPLOAD FUNCTION
========================================= */

function uploadResourceFile(
    $file,
    $uploadDir,
    $relativeFolder,
    $allowedExtensions,
    $maxFileSize
) {

    if (!isset($file) || !isset($file["error"])) {
        throw new Exception("File was not received by PHP.");
    }

    if ($file["error"] !== UPLOAD_ERR_OK) {

        $errors = [
            UPLOAD_ERR_INI_SIZE => "File exceeds PHP upload limit.",
            UPLOAD_ERR_FORM_SIZE => "File exceeds the allowed form size.",
            UPLOAD_ERR_PARTIAL => "File was partially uploaded.",
            UPLOAD_ERR_NO_FILE => "Please select a file.",
            UPLOAD_ERR_NO_TMP_DIR => "PHP temporary folder is missing.",
            UPLOAD_ERR_CANT_WRITE => "Unable to write uploaded file.",
            UPLOAD_ERR_EXTENSION => "A PHP extension stopped the upload."
        ];

        throw new Exception(
            $errors[$file["error"]] ?? "Unknown upload error."
        );
    }

    if ($file["size"] > $maxFileSize) {
        throw new Exception("Maximum file size is 10 MB.");
    }

    $originalName = basename($file["name"]);

    $extension = strtolower(
        pathinfo($originalName, PATHINFO_EXTENSION)
    );

    if (!in_array($extension, $allowedExtensions, true)) {
        throw new Exception("Unsupported file type.");
    }

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $newFileName = bin2hex(random_bytes(16)) . "." . $extension;

    $destination = $uploadDir . $newFileName;

    if (!move_uploaded_file($file["tmp_name"], $destination)) {
        throw new Exception("Unable to save uploaded file.");
    }

    return [
        "path" => "uploads/" . $relativeFolder . $newFileName,
        "original_name" => $originalName,
        "physical_path" => $destination
    ];
}


/* =========================================
   GET OR CREATE CLASS ID

   IMPORTANT:
   classes table has class_code column.
========================================= */

function getSelectedClassId(
    $conn,
    $teacher_id,
    $stream,
    $semester,
    $subject,
    $section
) {

    $stream = trim($stream);
    $semester = trim($semester);
    $subject = trim($subject);
    $section = trim($section);

    if (
        $stream === "" ||
        $semester === "" ||
        $subject === "" ||
        !in_array($section, ["K1", "K2", "K3"], true)
    ) {
        throw new Exception("Please select all class details.");
    }

    $semesterNumber = normalizeSemester($semester);

    if ($semesterNumber === "") {
        throw new Exception("Invalid semester selected.");
    }


    /* FIND SUBJECT AND SUBJECT CODE */

    $subjectStmt = $conn->prepare("
        SELECT subject_name, subject_code, semester
        FROM subjects
        WHERE LOWER(TRIM(stream)) = LOWER(?)
          AND LOWER(TRIM(subject_name)) = LOWER(?)
    ");

    $subjectStmt->bind_param("ss", $stream, $subject);

    $subjectStmt->execute();

    $subjectResult = $subjectStmt->get_result();

    $subjectCode = "";
    $subjectExists = false;

    while ($row = $subjectResult->fetch_assoc()) {

        if (
            normalizeSemester($row["semester"]) === $semesterNumber
        ) {

            $subjectCode = trim($row["subject_code"]);
            $subjectExists = true;
            break;
        }
    }

    $subjectStmt->close();

    if (!$subjectExists) {
        throw new Exception(
            "Subject not found for the selected stream and semester."
        );
    }

    if ($subjectCode === "") {
        throw new Exception(
            "Subject code is missing in the subjects table."
        );
    }


    /* CHECK EXISTING CLASS */

    $classStmt = $conn->prepare("
        SELECT id, semester
        FROM classes
        WHERE teacher_id = ?
          AND LOWER(TRIM(stream)) = LOWER(?)
          AND LOWER(TRIM(subject_name)) = LOWER(?)
          AND UPPER(TRIM(section)) = UPPER(?)
    ");

    $classStmt->bind_param(
        "isss",
        $teacher_id,
        $stream,
        $subject,
        $section
    );

    $classStmt->execute();

    $classResult = $classStmt->get_result();

    while ($classRow = $classResult->fetch_assoc()) {

        if (
            normalizeSemester($classRow["semester"]) === $semesterNumber
        ) {

            $classId = (int)$classRow["id"];

            $classStmt->close();

            return $classId;
        }
    }

    $classStmt->close();


    /* GENERATE UNIQUE CLASS CODE */

    $classCode = $subjectCode;

    $counter = 1;

    while (true) {

        $checkStmt = $conn->prepare("
            SELECT id
            FROM classes
            WHERE class_code = ?
            LIMIT 1
        ");

        $checkStmt->bind_param("s", $classCode);

        $checkStmt->execute();

        $exists = $checkStmt->get_result()->num_rows > 0;

        $checkStmt->close();

        if (!$exists) {
            break;
        }

        $counter++;

        $classCode = $subjectCode . "-" . $section . "-" . $counter;
    }


    /* CREATE NEW CLASS */

    $semesterValue = semesterLabel($semesterNumber);

    $className = $stream . " " . $semesterValue;

    $insertStmt = $conn->prepare("
        INSERT INTO classes
        (
            teacher_id,
            class_name,
            subject_name,
            class_code,
            semester,
            stream,
            section
        )
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $insertStmt->bind_param(
        "issssss",
        $teacher_id,
        $className,
        $subject,
        $classCode,
        $semesterValue,
        $stream,
        $section
    );

    $insertStmt->execute();

    $newClassId = (int)$conn->insert_id;

    $insertStmt->close();

    return $newClassId;
}


/* =========================================
   DELETE RESOURCE
========================================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["delete_resource"])
) {

    try {

        verifyCSRF();

        $resourceId = (int)($_POST["resource_id"] ?? 0);
        $resourceType = $_POST["resource_type"] ?? "";

        if ($resourceId <= 0) {
            throw new Exception("Invalid resource.");
        }

        if ($resourceType === "assignment") {

            $table = "assignments";

        } elseif ($resourceType === "note") {

            $table = "study_materials";

        } else {

            throw new Exception("Invalid resource type.");
        }

        $stmt = $conn->prepare("
            SELECT file_path
            FROM $table
            WHERE id = ? AND teacher_id = ?
        ");

        $stmt->bind_param("ii", $resourceId, $teacher_id);

        $stmt->execute();

        $resource = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        if (!$resource) {
            throw new Exception("Resource not found.");
        }

        $deleteStmt = $conn->prepare("
            DELETE FROM $table
            WHERE id = ? AND teacher_id = ?
        ");

        $deleteStmt->bind_param("ii", $resourceId, $teacher_id);

        $deleteStmt->execute();

        $deleteStmt->close();

        $filePath = "../" . $resource["file_path"];

        if (is_file($filePath)) {
            unlink($filePath);
        }

        setMessage("Resource deleted successfully.");

    } catch (Throwable $ex) {

        setMessage($ex->getMessage(), "error");
    }

    redirectPage();
}


/* =========================================
   UPLOAD ASSIGNMENT
========================================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["upload_assignment"])
) {

    $uploadedFile = null;

    try {

        verifyCSRF();

        $stream = trim($_POST["stream"] ?? "");
        $semester = trim($_POST["semester"] ?? "");
        $subject = trim($_POST["subject_name"] ?? "");
        $section = trim($_POST["section"] ?? "");

        $title = trim($_POST["title"] ?? "");
        $description = trim($_POST["description"] ?? "");
        $dueDate = trim($_POST["due_date"] ?? "");

        if ($title === "") {
            throw new Exception("Please enter assignment title.");
        }

        if ($dueDate !== "") {

            $dateObject = DateTime::createFromFormat("Y-m-d", $dueDate);

            if (
                !$dateObject ||
                $dateObject->format("Y-m-d") !== $dueDate
            ) {
                throw new Exception("Invalid deadline date.");
            }
        }

        $class_id = getSelectedClassId(
            $conn,
            $teacher_id,
            $stream,
            $semester,
            $subject,
            $section
        );

        $uploadedFile = uploadResourceFile(
            $_FILES["resource_file"] ?? null,
            $assignmentUploadDir,
            "assignments/",
            $allowedExtensions,
            $maxFileSize
        );

        $stmt = $conn->prepare("
            INSERT INTO assignments
            (
                class_id,
                teacher_id,
                title,
                description,
                due_date,
                file_path,
                original_name
            )
            VALUES (?, ?, ?, ?, NULLIF(?, ''), ?, ?)
        ");

        $stmt->bind_param(
            "iisssss",
            $class_id,
            $teacher_id,
            $title,
            $description,
            $dueDate,
            $uploadedFile["path"],
            $uploadedFile["original_name"]
        );

        $stmt->execute();

        $stmt->close();

        setMessage("Assignment uploaded successfully.");

    } catch (Throwable $ex) {

        if ($uploadedFile && is_file($uploadedFile["physical_path"])) {
            unlink($uploadedFile["physical_path"]);
        }

        setMessage($ex->getMessage(), "error");
    }

    redirectPage();
}


/* =========================================
   UPLOAD NOTES
========================================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["upload_notes"])
) {

    $uploadedFile = null;

    try {

        verifyCSRF();

        $stream = trim($_POST["stream"] ?? "");
        $semester = trim($_POST["semester"] ?? "");
        $subject = trim($_POST["subject_name"] ?? "");
        $section = trim($_POST["section"] ?? "");

        $title = trim($_POST["title"] ?? "");
        $description = trim($_POST["description"] ?? "");

        if ($title === "") {
            throw new Exception("Please enter notes title.");
        }

        $class_id = getSelectedClassId(
            $conn,
            $teacher_id,
            $stream,
            $semester,
            $subject,
            $section
        );

        $uploadedFile = uploadResourceFile(
            $_FILES["resource_file"] ?? null,
            $notesUploadDir,
            "notes/",
            $allowedExtensions,
            $maxFileSize
        );

        $stmt = $conn->prepare("
            INSERT INTO study_materials
            (
                class_id,
                teacher_id,
                title,
                description,
                file_path,
                original_name
            )
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "iissss",
            $class_id,
            $teacher_id,
            $title,
            $description,
            $uploadedFile["path"],
            $uploadedFile["original_name"]
        );

        $stmt->execute();

        $stmt->close();

        setMessage("Notes uploaded successfully.");

    } catch (Throwable $ex) {

        if ($uploadedFile && is_file($uploadedFile["physical_path"])) {
            unlink($uploadedFile["physical_path"]);
        }

        setMessage($ex->getMessage(), "error");
    }

    redirectPage();
}


/* =========================================
   FETCH STREAMS
========================================= */

$streams = [];

$streamResult = $conn->query("
    SELECT DISTINCT stream
    FROM subjects
    WHERE stream IS NOT NULL
      AND TRIM(stream) != ''
    ORDER BY stream
");

while ($row = $streamResult->fetch_assoc()) {
    $streams[] = $row["stream"];
}


/* =========================================
   FETCH SUBJECTS
========================================= */

$subjects = [];

$subjectResult = $conn->query("
    SELECT subject_name, subject_code, stream, semester
    FROM subjects
    ORDER BY stream, semester, subject_name
");

while ($row = $subjectResult->fetch_assoc()) {
    $subjects[] = $row;
}


/* =========================================
   SEMESTER OPTIONS
========================================= */

$semesterNames = [];

for ($i = 1; $i <= 8; $i++) {
    $semesterNames[] = semesterLabel($i);
}


/* =========================================
   FETCH ASSIGNMENTS
========================================= */

$assignmentStmt = $conn->prepare("
    SELECT
        a.id,
        a.title,
        a.description,
        a.due_date,
        a.file_path,
        a.original_name,
        a.created_at,
        c.class_name,
        c.stream,
        c.semester,
        c.section,
        c.subject_name
    FROM assignments a
    INNER JOIN classes c ON a.class_id = c.id
    WHERE a.teacher_id = ?
    ORDER BY a.created_at DESC
");

$assignmentStmt->bind_param("i", $teacher_id);
$assignmentStmt->execute();

$assignments = $assignmentStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$assignmentStmt->close();


/* =========================================
   FETCH NOTES
========================================= */

$notesStmt = $conn->prepare("
    SELECT
        n.id,
        n.title,
        n.description,
        n.file_path,
        n.original_name,
        n.created_at,
        c.class_name,
        c.stream,
        c.semester,
        c.section,
        c.subject_name
    FROM study_materials n
    INNER JOIN classes c ON n.class_id = c.id
    WHERE n.teacher_id = ?
    ORDER BY n.created_at DESC
");

$notesStmt->bind_param("i", $teacher_id);
$notesStmt->execute();

$notes = $notesStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$notesStmt->close();


/* =========================================
   COMBINE RESOURCES
========================================= */

$resources = [];

foreach ($assignments as $row) {
    $row["resource_type"] = "assignment";
    $resources[] = $row;
}

foreach ($notes as $row) {
    $row["resource_type"] = "note";
    $resources[] = $row;
}

usort($resources, function ($a, $b) {
    return strtotime($b["created_at"]) - strtotime($a["created_at"]);
});


/* =========================================
   FLASH MESSAGE
========================================= */

$message = $_SESSION["an_message"] ?? "";
$messageType = $_SESSION["an_message_type"] ?? "";

unset($_SESSION["an_message"], $_SESSION["an_message_type"]);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Assignments & Notes | Teacher Dashboard</title>

    <link rel="stylesheet" href="../css/style.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

</head>

<body class="teacher-dashboard-page assignments-notes-page">

<div class="teacher-dashboard">

    <!-- HEADER -->

    <header class="dashboard-header">

        <div class="dashboard-brand">

            <div class="dashboard-brand-icon">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>

            <div>
                <h2>Class Management System</h2>
                <p>Teacher Portal</p>
            </div>

        </div>

        <div class="dashboard-header-right">

            <div class="dashboard-page-title">
                <i class="fa-solid fa-book-open"></i>
                Assignments & Notes
            </div>

            <a href="teacher_dashboard.php" class="an-back-button">
                <i class="fa-solid fa-arrow-left"></i>
                Back to Dashboard
            </a>

        </div>

    </header>


    <!-- MAIN -->

    <main class="an-main">

        <div class="an-page-heading">

            <div>
                <h1>Assignments & Notes</h1>
                <p>Upload and manage learning materials for your students.</p>
            </div>

            <div class="an-heading-icon">
                <i class="fa-solid fa-folder-open"></i>
            </div>

        </div>


        <!-- MESSAGE -->

        <?php if ($message): ?>

            <div class="an-message <?php echo $messageType === "error" ? "error" : "success"; ?>">

                <i class="fa-solid <?php echo $messageType === "error" ? "fa-circle-exclamation" : "fa-circle-check"; ?>"></i>

                <?php echo e($message); ?>

            </div>

        <?php endif; ?>


        <!-- STATISTICS -->

        <section class="an-stats">

            <div class="an-stat-card">

                <div class="an-stat-icon assignment-icon">
                    <i class="fa-solid fa-file-circle-check"></i>
                </div>

                <div>
                    <h3><?php echo count($assignments); ?></h3>
                    <p>Total Assignments</p>
                </div>

            </div>

            <div class="an-stat-card">

                <div class="an-stat-icon notes-icon">
                    <i class="fa-solid fa-book"></i>
                </div>

                <div>
                    <h3><?php echo count($notes); ?></h3>
                    <p>Total Notes</p>
                </div>

            </div>

            <div class="an-stat-card">

                <div class="an-stat-icon resource-icon">
                    <i class="fa-solid fa-folder"></i>
                </div>

                <div>
                    <h3><?php echo count($resources); ?></h3>
                    <p>Total Resources</p>
                </div>

            </div>

        </section>


        <!-- UPLOAD FORMS -->

        <section class="an-upload-grid">


            <!-- ASSIGNMENT FORM -->

            <div class="an-panel">

                <div class="an-panel-heading">

                    <div class="an-panel-icon assignment-icon">
                        <i class="fa-solid fa-file-circle-plus"></i>
                    </div>

                    <div>
                        <h2>Upload Assignment</h2>
                        <p>Share assignments with your students.</p>
                    </div>

                </div>


                <form method="POST"
                      enctype="multipart/form-data"
                      class="an-form">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?php echo e($_SESSION["csrf_token"]); ?>">

                    <div class="an-form-grid">

                        <div class="an-form-group">

                            <label>Stream <span>*</span></label>

                            <select name="stream" class="an-stream-select" required>

                                <option value="">Select Stream</option>

                                <?php foreach ($streams as $stream): ?>

                                    <option value="<?php echo e($stream); ?>">
                                        <?php echo e($stream); ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="an-form-group">

                            <label>Semester <span>*</span></label>

                            <select name="semester" class="an-semester-select" required>

                                <option value="">Select Semester</option>

                                <?php foreach ($semesterNames as $semester): ?>

                                    <option value="<?php echo e($semester); ?>">
                                        <?php echo e($semester); ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="an-form-group">

                            <label>Subject <span>*</span></label>

                            <select name="subject_name" class="an-subject-select" required>

                                <option value="">Select Subject</option>

                                <?php foreach ($subjects as $subject): ?>

                                    <option
                                        value="<?php echo e($subject["subject_name"]); ?>"
                                        data-stream="<?php echo e($subject["stream"]); ?>"
                                        data-semester="<?php echo e(normalizeSemester($subject["semester"])); ?>">

                                        <?php echo e($subject["subject_name"]); ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="an-form-group">

                            <label>Section <span>*</span></label>

                            <select name="section" required>

                                <option value="">Select Section</option>
                                <option value="K1">K1</option>
                                <option value="K2">K2</option>
                                <option value="K3">K3</option>

                            </select>

                        </div>

                    </div>


                    <div class="an-form-group">

                        <label>Assignment Title <span>*</span></label>

                        <input type="text"
                               name="title"
                               maxlength="255"
                               placeholder="Enter assignment title"
                               required>

                    </div>


                    <div class="an-form-group">

                        <label>Description</label>

                        <textarea name="description"
                                  rows="3"
                                  placeholder="Write assignment details..."></textarea>

                    </div>


                    <div class="an-form-group">

                        <label>Deadline</label>

                        <input type="date" name="due_date">

                    </div>


                    <div class="an-form-group">

                        <label>Upload File <span>*</span></label>

                        <input type="file"
                               name="resource_file"
                               accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip"
                               required>

                        <small>
                            PDF, DOC, DOCX, PPT, PPTX, TXT, ZIP · Maximum 10 MB
                        </small>

                    </div>


                    <button type="submit"
                            name="upload_assignment"
                            class="an-submit-button">

                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        Upload Assignment

                    </button>

                </form>

            </div>


            <!-- NOTES FORM -->

            <div class="an-panel">

                <div class="an-panel-heading">

                    <div class="an-panel-icon notes-icon">
                        <i class="fa-solid fa-book-open"></i>
                    </div>

                    <div>
                        <h2>Upload Notes</h2>
                        <p>Share study materials with your students.</p>
                    </div>

                </div>


                <form method="POST"
                      enctype="multipart/form-data"
                      class="an-form">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?php echo e($_SESSION["csrf_token"]); ?>">

                    <div class="an-form-grid">

                        <div class="an-form-group">

                            <label>Stream <span>*</span></label>

                            <select name="stream" class="an-stream-select" required>

                                <option value="">Select Stream</option>

                                <?php foreach ($streams as $stream): ?>

                                    <option value="<?php echo e($stream); ?>">
                                        <?php echo e($stream); ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="an-form-group">

                            <label>Semester <span>*</span></label>

                            <select name="semester" class="an-semester-select" required>

                                <option value="">Select Semester</option>

                                <?php foreach ($semesterNames as $semester): ?>

                                    <option value="<?php echo e($semester); ?>">
                                        <?php echo e($semester); ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="an-form-group">

                            <label>Subject <span>*</span></label>

                            <select name="subject_name" class="an-subject-select" required>

                                <option value="">Select Subject</option>

                                <?php foreach ($subjects as $subject): ?>

                                    <option
                                        value="<?php echo e($subject["subject_name"]); ?>"
                                        data-stream="<?php echo e($subject["stream"]); ?>"
                                        data-semester="<?php echo e(normalizeSemester($subject["semester"])); ?>">

                                        <?php echo e($subject["subject_name"]); ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="an-form-group">

                            <label>Section <span>*</span></label>

                            <select name="section" required>

                                <option value="">Select Section</option>
                                <option value="K1">K1</option>
                                <option value="K2">K2</option>
                                <option value="K3">K3</option>

                            </select>

                        </div>

                    </div>


                    <div class="an-form-group">

                        <label>Notes Title <span>*</span></label>

                        <input type="text"
                               name="title"
                               maxlength="255"
                               placeholder="Enter notes title"
                               required>

                    </div>


                    <div class="an-form-group">

                        <label>Description</label>

                        <textarea name="description"
                                  rows="3"
                                  placeholder="Write notes details..."></textarea>

                    </div>


                    <div class="an-form-group">

                        <label>Upload File <span>*</span></label>

                        <input type="file"
                               name="resource_file"
                               accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip"
                               required>

                        <small>
                            PDF, DOC, DOCX, PPT, PPTX, TXT, ZIP · Maximum 10 MB
                        </small>

                    </div>


                    <button type="submit"
                            name="upload_notes"
                            class="an-submit-button">

                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        Upload Notes

                    </button>

                </form>

            </div>

        </section>


        <!-- RESOURCE LIST -->

        <section class="an-resource-section">

            <div class="an-resource-heading">

                <div>
                    <h2>Uploaded Resources</h2>
                    <p>Manage your assignments and study materials.</p>
                </div>

                <div class="an-resource-controls">

                    <div class="an-search-box">

                        <i class="fa-solid fa-search"></i>

                        <input type="text"
                               id="resourceSearch"
                               placeholder="Search resources...">

                    </div>

                    <select id="resourceTypeFilter">
                        <option value="all">All Resources</option>
                        <option value="assignment">Assignments</option>
                        <option value="note">Notes</option>
                    </select>

                </div>

            </div>


            <div class="an-resource-list" id="resourceList">

                <?php if (count($resources) > 0): ?>

                    <?php foreach ($resources as $resource): ?>

                        <?php

                        $type = $resource["resource_type"];

                        $typeLabel = $type === "assignment"
                            ? "Assignment"
                            : "Notes";

                        $fileName = $resource["original_name"]
                            ?: basename($resource["file_path"]);

                        $searchText = strtolower(
                            $resource["title"] . " " .
                            $resource["subject_name"] . " " .
                            $resource["stream"] . " " .
                            $resource["section"] . " " .
                            $typeLabel
                        );

                        ?>

                        <article class="an-resource-card"
                                 data-type="<?php echo e($type); ?>"
                                 data-search="<?php echo e($searchText); ?>">

                            <div class="an-resource-icon <?php echo $type === "assignment" ? "assignment-icon" : "notes-icon"; ?>">

                                <i class="fa-solid <?php echo $type === "assignment" ? "fa-file-lines" : "fa-book-open"; ?>"></i>

                            </div>


                            <div class="an-resource-details">

                                <div class="an-resource-title-row">

                                    <h3><?php echo e($resource["title"]); ?></h3>

                                    <span class="an-resource-badge <?php echo e($type); ?>">
                                        <?php echo e($typeLabel); ?>
                                    </span>

                                </div>


                                <p class="an-resource-description">
                                    <?php echo e($resource["description"] ?: "No description available."); ?>
                                </p>


                                <div class="an-resource-meta">

                                    <span>
                                        <i class="fa-solid fa-graduation-cap"></i>
                                        <?php echo e($resource["stream"]); ?>
                                    </span>

                                    <span>
                                        <i class="fa-solid fa-layer-group"></i>
                                        <?php echo e($resource["semester"]); ?>
                                    </span>

                                    <span>
                                        <i class="fa-solid fa-book"></i>
                                        <?php echo e($resource["subject_name"]); ?>
                                    </span>

                                    <span>
                                        <i class="fa-solid fa-users"></i>
                                        <?php echo e($resource["section"]); ?>
                                    </span>

                                </div>


                                <div class="an-resource-file">

                                    <i class="fa-solid fa-paperclip"></i>

                                    <?php echo e($fileName); ?>

                                </div>


                                <div class="an-resource-date">

                                    <i class="fa-regular fa-calendar"></i>

                                    Uploaded:
                                    <?php echo date("d M Y", strtotime($resource["created_at"])); ?>


                                    <?php if ($type === "assignment" && !empty($resource["due_date"])): ?>

                                        <span class="an-deadline">

                                            <i class="fa-regular fa-clock"></i>

                                            Deadline:
                                            <?php echo date("d M Y", strtotime($resource["due_date"])); ?>

                                        </span>

                                    <?php endif; ?>

                                </div>

                            </div>


                            <div class="an-resource-actions">

                                <form method="POST"
                                      onsubmit="return confirm('Are you sure you want to delete this resource?');">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?php echo e($_SESSION["csrf_token"]); ?>">

                                    <input type="hidden"
                                           name="resource_id"
                                           value="<?php echo (int)$resource["id"]; ?>">

                                    <input type="hidden"
                                           name="resource_type"
                                           value="<?php echo e($type); ?>">

                                    <button type="submit"
                                            name="delete_resource"
                                            class="an-delete-button">

                                        <i class="fa-solid fa-trash"></i>
                                        Delete

                                    </button>

                                </form>

                            </div>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="an-empty-state">

                        <i class="fa-solid fa-folder-open"></i>

                        <h3>No Resources Uploaded Yet</h3>

                        <p>
                            Your uploaded assignments and notes will appear here.
                        </p>

                    </div>

                <?php endif; ?>


                <div class="an-empty-state"
                     id="noResourceResults"
                     hidden>

                    <i class="fa-solid fa-magnifying-glass"></i>

                    <h3>No Matching Resources</h3>

                    <p>Try searching with a different keyword.</p>

                </div>

            </div>

        </section>

    </main>


    <!-- FOOTER -->

    <footer class="dashboard-footer">

        <p>
            © <?php echo date("Y"); ?> Class Management System
        </p>

        <div class="dashboard-online-status">
            <span></span>
            Teacher Portal Active
        </div>

    </footer>

</div>

<script src="../js/script.js"></script>

</body>
</html>