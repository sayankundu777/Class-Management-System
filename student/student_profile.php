<?php
session_start();
require_once "../db.php";

if (!isset($_SESSION["student_id"])) {
    header("Location: ../student_login.html");
    exit();
}

$studentId = (int) $_SESSION["student_id"];
$message = "";
$message_type = "";

// Fetch student details
function getStudent($conn, $studentId)
{
    $stmt = $conn->prepare(
        "SELECT id, student_name, roll_no, email, semester, section,
                phone, date_of_birth, gender, address,
                guardian_name, guardian_phone, emergency_contact,
               profile_picture, signature_image, created_at
         FROM students WHERE id = ?"
    );

    $stmt->bind_param("i", $studentId);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $student;
}

$student = getStudent($conn, $studentId);

if (!$student) {
    session_destroy();
    header("Location: ../student_login.html");
    exit();
}

// Update profile
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_profile"])) {

    $name = trim($_POST["student_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $dob = trim($_POST["date_of_birth"] ?? "");
    $gender = trim($_POST["gender"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $guardian = trim($_POST["guardian_name"] ?? "");
    $guardianPhone = trim($_POST["guardian_phone"] ?? "");
    $emergency = trim($_POST["emergency_contact"] ?? "");

    if ($name === "" || $email === "") {
        $message = "Name and email are required.";
        $message_type = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $message_type = "error";

    } else {

        $check = $conn->prepare(
            "SELECT id FROM students WHERE email = ? AND id != ?"
        );

        $check->bind_param("si", $email, $studentId);
        $check->execute();

        $duplicate = $check->get_result()->num_rows > 0;
        $check->close();

        if ($duplicate) {
            $message = "This email is already used by another student.";
            $message_type = "error";

        } else {

            $update = $conn->prepare(
                "UPDATE students
                 SET student_name = ?, email = ?, phone = ?,
                     date_of_birth = NULLIF(?, ''),
                     gender = ?, address = ?, guardian_name = ?,
                     guardian_phone = ?, emergency_contact = ?
                 WHERE id = ?"
            );

            $update->bind_param(
                "sssssssssi",
                $name,
                $email,
                $phone,
                $dob,
                $gender,
                $address,
                $guardian,
                $guardianPhone,
                $emergency,
                $studentId
            );

            if ($update->execute()) {
                $message = "Profile updated successfully!";
                $message_type = "success";
            } else {
                $message = "Unable to update profile. Please try again.";
                $message_type = "error";
            }

            $update->close();
            $student = getStudent($conn, $studentId);
        }
    }
}

function e($value)
{
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");
}

// PROFILE PICTURE UPLOAD
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["upload_picture"])) {

    if (
        isset($_FILES["profile_picture"]) &&
        $_FILES["profile_picture"]["error"] === UPLOAD_ERR_OK
    ) {

        $file = $_FILES["profile_picture"];

        // Maximum size: 2 MB
        if ($file["size"] > 2 * 1024 * 1024) {

            $message = "Image size must be less than 2 MB.";
            $message_type = "error";

        } else {

            // Verify actual image type
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file["tmp_name"]);

            $allowed = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/webp" => "webp"
            ];

            if (!isset($allowed[$mime])) {

                $message = "Only JPG, PNG and WEBP images are allowed.";
                $message_type = "error";

            } else {

                $uploadDir = "../upload/student_profiles/";

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $fileName = "student_" . $studentId . "_" .
                    bin2hex(random_bytes(8)) . "." . $allowed[$mime];

                $targetPath = $uploadDir . $fileName;

                if (move_uploaded_file($file["tmp_name"], $targetPath)) {

                    // Remove previous profile picture
                    $oldPicture = $student["profile_picture"] ?? "";

                    if (
                        strpos($oldPicture, "upload/student_profiles/") === 0
                    ) {
                        $oldFile = "../" . $oldPicture;

                        if (is_file($oldFile)) {
                            unlink($oldFile);
                        }
                    }

                    $dbPath = "upload/student_profiles/" . $fileName;

                    $updatePicture = $conn->prepare(
                        "UPDATE students SET profile_picture = ? WHERE id = ?"
                    );

                    $updatePicture->bind_param("si", $dbPath, $studentId);
                    $updatePicture->execute();
                    $updatePicture->close();

                    $message = "Profile picture uploaded successfully!";
                    $message_type = "success";

                    $student = getStudent($conn, $studentId);

                } else {

                    $message = "Unable to upload image. Please try again.";
                    $message_type = "error";
                }
            }

        }

    } elseif (
        isset($_FILES["profile_picture"]) &&
        $_FILES["profile_picture"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {

        $message = "Image upload failed. Please try again.";
        $message_type = "error";
    }
}


// REMOVE PROFILE PICTURE
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["remove_picture"])) {

    $oldPicture = $student["profile_picture"] ?? "";

    if (strpos($oldPicture, "upload/student_profiles/") === 0) {

        $oldFile = "../" . $oldPicture;

        if (is_file($oldFile)) {
            unlink($oldFile);
        }
    }

    $removePicture = $conn->prepare(
        "UPDATE students SET profile_picture = NULL WHERE id = ?"
    );

    $removePicture->bind_param("i", $studentId);
    $removePicture->execute();
    $removePicture->close();

    $student = getStudent($conn, $studentId);

    $message = "Profile picture removed successfully.";
    $message_type = "success";
}
// =====================================
// STUDENT SIGNATURE UPLOAD / REMOVE
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["upload_signature"])) {

    if (
        isset($_FILES["signature_image"]) &&
        $_FILES["signature_image"]["error"] === UPLOAD_ERR_OK
    ) {

        $file = $_FILES["signature_image"];

        if ($file["size"] > 2 * 1024 * 1024) {
            $errorMessage = "Signature must be below 2 MB.";
        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file["tmp_name"]);

            $allowedTypes = [
                "image/jpeg" => "jpg",
                "image/png" => "png"
            ];

            if (!isset($allowedTypes[$mime])) {
                $message = "Only JPG and PNG signatures are allowed.";
                $message_type = "error";
            } else {

                $uploadDir = "../upload/student_signatures/";

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $fileName = "signature_" . $_SESSION["student_id"] .
                    "_" . bin2hex(random_bytes(8)) .
                    "." . $allowedTypes[$mime];

                $targetPath = $uploadDir . $fileName;
                $databasePath = "upload/student_signatures/" . $fileName;

                if (move_uploaded_file($file["tmp_name"], $targetPath)) {

                    $oldSignature = $student["signature_image"] ?? "";

                    $stmt = $conn->prepare(
                        "UPDATE students SET signature_image = ? WHERE id = ?"
                    );

                    $stmt->bind_param("si", $databasePath, $_SESSION["student_id"]);

                    if ($stmt->execute()) {

                        if (
                            !empty($oldSignature) &&
                            strpos($oldSignature, "upload/student_signatures/") === 0
                        ) {
                            $oldPath = "../" . $oldSignature;

                            if (is_file($oldPath)) {
                                unlink($oldPath);
                            }
                        }

                        $message = "Signature uploaded successfully.";
                        $message_type = "success";

                    } else {
                        unlink($targetPath);
                        $errorMessage = "Unable to save signature.";
                    }

                    $stmt->close();

                } else {
                    $errorMessage = "Signature upload failed.";
                }
            }
        }
    } else {
        $errorMessage = "Please select a signature image.";
    }

    $student = getStudent($conn, $_SESSION["student_id"]);
}


// REMOVE SIGNATURE

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["remove_signature"])) {

    $oldSignature = $student["signature_image"] ?? "";

    $stmt = $conn->prepare(
        "UPDATE students SET signature_image = NULL WHERE id = ?"
    );

    $stmt->bind_param("i", $_SESSION["student_id"]);

    if ($stmt->execute()) {

        if (
            !empty($oldSignature) &&
            strpos($oldSignature, "upload/student_signatures/") === 0
        ) {
            $oldPath = "../" . $oldSignature;

            if (is_file($oldPath)) {
                unlink($oldPath);
            }
        }

        $successMessage = "Signature removed successfully.";

    } else {
        $errorMessage = "Unable to remove signature.";
    }

    $stmt->close();

    $student = getStudent($conn, $_SESSION["student_id"]);
}
// Profile completion
$fields = [
    $student["student_name"],
    $student["email"],
    $student["phone"],
    $student["date_of_birth"],
    $student["gender"],
    $student["address"],
    $student["guardian_name"],
    $student["guardian_phone"],
    $student["emergency_contact"]
];

$completed = 0;

foreach ($fields as $field) {
    if (!empty($field)) {
        $completed++;
    }
}

$completion = round(($completed / count($fields)) * 100);

$studentName = $student["student_name"];
$initial = strtoupper(substr($studentName, 0, 1));
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | Class Management System</title>

    <link rel="stylesheet" href="../css/style.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body class="student-portal teacher-dashboard-page">

    <div class="teacher-dashboard">

        <!-- HEADER -->
        <header class="dashboard-header">

            <div class="dashboard-brand">
                <i class="fa-solid fa-graduation-cap"></i>
                <span>Class Management System</span>
            </div>

            <div class="dashboard-page-title">
                My Profile
            </div>

            <div class="dashboard-header-right">

                <button class="dashboard-icon-button" id="notificationButton" type="button" aria-label="Notifications">

                    <i class="fa-regular fa-bell"></i>
                    <span class="notification-dot"></span>
                </button>

                <button class="teacher-profile-button" id="studentProfileButton" type="button">

                    <span class="teacher-avatar">
                        <?php if (!empty($student["profile_picture"])): ?>
                            <img src="../<?= e($student["profile_picture"]) ?>" alt="Student Profile"
                                class="header-student-picture">
                        <?php else: ?>
                            <i class="fa-solid fa-user"></i>
                        <?php endif; ?>
                    </span>

                    <span class="teacher-profile-text">
                        <strong><?= e($studentName) ?></strong>
                        <small>Student</small>
                    </span>

                    <i class="fa-solid fa-chevron-down profile-chevron"></i>
                </button>

                <div class="teacher-profile-dropdown" id="studentProfileDropdown">

                    <a href="student_profile.php">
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


        <!-- MAIN LAYOUT -->
        <div class="dashboard-layout">

            <!-- SIDEBAR -->
            <aside class="dashboard-sidebar">

                <nav class="dashboard-navigation">

                    <a href="student_dashboard.php" class="dashboard-nav-link">
                        <i class="fa-solid fa-house"></i>
                        <span>Dashboard</span>
                    </a>

                    <a href="my_classes.php" class="dashboard-nav-link">
                        <i class="fa-solid fa-book-open"></i>
                        <span>My Classes</span>
                    </a>

                    <a href="student_attendance.php" class="dashboard-nav-link">
                        <i class="fa-regular fa-calendar-check"></i>
                        <span>Attendance</span>
                    </a>

                    <a href="assignments.php" class="dashboard-nav-link">
                        <i class="fa-solid fa-file-lines"></i>
                        <span>Assignments</span>
                    </a>

                    <a href="student_grades.php" class="dashboard-nav-link">
                        <i class="fa-solid fa-chart-column"></i>
                        <span>Grades</span>
                    </a>

                    <a href="student_notices.php" class="dashboard-nav-link">
                        <i class="fa-regular fa-bell"></i>
                        <span>Notice</span>
                    </a>

                    <a href="student_profile.php" class="dashboard-nav-link active">
                        <i class="fa-regular fa-user"></i>
                        <span>Profile</span>
                    </a>

                </nav>

                <a href="logout.php" class="dashboard-nav-link dashboard-logout">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Logout</span>
                </a>

            </aside>


            <!-- PROFILE MAIN CONTENT -->
            <main class="dashboard-main">

                <div class="sp-page">

                    <!-- PAGE HEADER -->
                    <div class="sp-header">

                        <div>
                            <h1>My Profile</h1>
                            <p>View and manage your personal information.</p>
                        </div>

                    </div>


                    <!-- MESSAGE -->
                    <?php if ($message !== ""): ?>
                        <div class="sp-alert sp-alert-<?= e($message_type) ?>">
                            <?= e($message) ?>
                        </div>
                    <?php endif; ?>


                    <!-- PROFILE OVERVIEW -->
                    <div class="sp-card">

                        <div class="sp-profile-top">

                            <div class="sp-avatar" id="profileAvatar">

                                <?php if (!empty($student["profile_picture"])): ?>

                                    <img src="../<?= e($student["profile_picture"]) ?>" alt="Profile Picture"
                                        id="currentProfilePicture">

                                <?php else: ?>

                                    <span id="profileInitial"><?= e($initial) ?></span>

                                <?php endif; ?>

                            </div>

                            <div class="sp-picture-actions">

                                <form method="POST" action="student_profile.php" enctype="multipart/form-data"
                                    id="pictureUploadForm">

                                    <label for="profilePictureInput" class="sp-btn">
                                        <i class="fa-solid fa-camera"></i>
                                        Choose Picture
                                    </label>

                                    <input type="file" name="profile_picture" id="profilePictureInput"
                                        accept="image/jpeg,image/png,image/webp" hidden required>

                                    <button type="submit" name="upload_picture" class="sp-btn" id="uploadPictureButton"
                                        disabled>
                                        <i class="fa-solid fa-upload"></i>
                                        Upload Picture
                                    </button>

                                </form>

                                <?php if (!empty($student["profile_picture"])): ?>

                                    <form method="POST" action="student_profile.php"
                                        onsubmit="return confirm('Are you sure you want to remove your profile picture?');">

                                        <button type="submit" name="remove_picture" class="sp-btn sp-btn-secondary">

                                            <i class="fa-solid fa-trash"></i>
                                            Remove Picture

                                        </button>

                                    </form>

                                <?php endif; ?>

                            </div>

                            <div class="sp-profile-info">

                                <h2><?= e($student["student_name"]) ?></h2>

                                <p>
                                    <i class="fa-solid fa-envelope"></i>
                                    <?= e($student["email"]) ?>
                                </p>

                                <p>
                                    <i class="fa-solid fa-id-card"></i>
                                    Roll: <?= e($student["roll_no"]) ?>
                                </p>

                                <p>
                                    Semester <?= e($student["semester"]) ?>
                                    &nbsp; | &nbsp;
                                    Section <?= e($student["section"]) ?>
                                </p>

                                <span class="sp-tag">STUDENT ACCOUNT</span>

                            </div>

                        </div>

                    </div>

                    <!-- STUDENT SIGNATURE -->

                    <div class="sp-card">

                        <h3 class="sp-card-title">
                            <i class="fa-solid fa-signature"></i>
                            Student Signature
                        </h3>

                        <div class="sp-signature-preview" id="signaturePreview">

                            <?php if (!empty($student["signature_image"])): ?>

                                <img src="../<?= e($student["signature_image"]) ?>" alt="Student Signature"
                                    id="signatureImage">

                            <?php else: ?>

                                <span id="signaturePlaceholder">
                                    No signature uploaded
                                </span>

                            <?php endif; ?>

                        </div>

                        <form method="POST" enctype="multipart/form-data">

                            <div class="sp-picture-actions">

                                <label for="signatureInput" class="sp-btn">
                                    <i class="fa-solid fa-pen"></i>
                                    Choose Signature
                                </label>

                                <input type="file" name="signature_image" id="signatureInput"
                                    accept="image/jpeg,image/png" hidden required>

                                <button type="submit" name="upload_signature" id="uploadSignatureButton" class="sp-btn"
                                    disabled>
                                    <i class="fa-solid fa-upload"></i>
                                    Upload Signature
                                </button>

                            </div>

                        </form>

                        <?php if (!empty($student["signature_image"])): ?>

                            <form method="POST" onsubmit="return confirm('Remove your signature?');">

                                <button type="submit" name="remove_signature" class="sp-btn sp-btn-secondary">
                                    <i class="fa-solid fa-trash"></i>
                                    Remove Signature
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>
                    <!-- PROFILE COMPLETION -->
                    <div class="sp-card">

                        <h3 class="sp-card-title">
                            <i class="fa-solid fa-chart-line"></i>
                            Profile Completion
                        </h3>

                        <div class="sp-progress-label">

                            <span>Your profile progress</span>

                            <strong><?= $completion ?>%</strong>

                        </div>

                        <div class="sp-progress-track">

                            <div class="sp-progress-fill" style="width: <?= $completion ?>%;">
                            </div>

                        </div>

                        <small style="color:#7890aa;">
                            Complete your personal information to improve your profile.
                        </small>

                    </div>


                    <!-- PERSONAL INFORMATION -->
                    <div class="sp-card">

                        <div class="sp-section-heading">

                            <h3>
                                <i class="fa-solid fa-user"></i>
                                Personal Information
                            </h3>

                        </div>

                        <div class="sp-info-grid">

                            <div class="sp-info-item">
                                <span>Full Name</span>
                                <strong><?= e($student["student_name"]) ?></strong>
                            </div>

                            <div class="sp-info-item">
                                <span>Email Address</span>
                                <strong><?= e($student["email"]) ?></strong>
                            </div>

                            <div class="sp-info-item">
                                <span>Roll Number</span>
                                <strong><?= e($student["roll_no"]) ?></strong>
                            </div>

                            <div class="sp-info-item">
                                <span>Phone Number</span>
                                <strong><?= e($student["phone"] ?: "Not added") ?></strong>
                            </div>

                            <div class="sp-info-item">
                                <span>Date of Birth</span>
                                <strong><?= e($student["date_of_birth"] ?: "Not added") ?></strong>
                            </div>

                            <div class="sp-info-item">
                                <span>Gender</span>
                                <strong><?= e($student["gender"] ?: "Not added") ?></strong>
                            </div>

                            <div class="sp-info-item">
                                <span>Semester</span>
                                <strong><?= e($student["semester"]) ?></strong>
                            </div>

                            <div class="sp-info-item">
                                <span>Section</span>
                                <strong><?= e($student["section"]) ?></strong>
                            </div>

                            <div class="sp-info-item">
                                <span>Guardian Name</span>
                                <strong><?= e($student["guardian_name"] ?: "Not added") ?></strong>
                            </div>

                            <div class="sp-info-item">
                                <span>Guardian Phone</span>
                                <strong><?= e($student["guardian_phone"] ?: "Not added") ?></strong>
                            </div>

                            <div class="sp-info-item">
                                <span>Emergency Contact</span>
                                <strong><?= e($student["emergency_contact"] ?: "Not added") ?></strong>
                            </div>

                            <div class="sp-info-item">
                                <span>Address</span>
                                <strong><?= e($student["address"] ?: "Not added") ?></strong>
                            </div>

                        </div>

                    </div>


                    <!-- EDIT PROFILE -->
                    <div class="sp-card" id="edit-profile">

                        <h3 class="sp-card-title">
                            <i class="fa-solid fa-pen-to-square"></i>
                            Edit Personal Information
                        </h3>

                        <form method="POST" action="student_profile.php">

                            <div class="sp-form-grid">

                                <div class="sp-form-group">
                                    <label>Full Name *</label>
                                    <input type="text" name="student_name" value="<?= e($student["student_name"]) ?>"
                                        maxlength="100" required>
                                </div>

                                <div class="sp-form-group">
                                    <label>Email Address *</label>
                                    <input type="email" name="email" value="<?= e($student["email"]) ?>" maxlength="150"
                                        required>
                                </div>

                                <div class="sp-form-group">
                                    <label>Phone Number</label>
                                    <input type="tel" name="phone" value="<?= e($student["phone"]) ?>" maxlength="20">
                                </div>

                                <div class="sp-form-group">
                                    <label>Date of Birth</label>
                                    <input type="date" name="date_of_birth" value="<?= e($student["date_of_birth"]) ?>">
                                </div>

                                <div class="sp-form-group">
                                    <label>Gender</label>

                                    <select name="gender">
                                        <option value="">Select Gender</option>

                                        <?php
                                        $genders = ["Male", "Female", "Other", "Prefer not to say"];

                                        foreach ($genders as $g): ?>
                                            <option value="<?= e($g) ?>" <?= $student["gender"] === $g ? "selected" : "" ?>>
                                                <?= e($g) ?>
                                            </option>
                                        <?php endforeach; ?>

                                    </select>
                                </div>

                                <div class="sp-form-group">
                                    <label>Guardian Name</label>
                                    <input type="text" name="guardian_name" value="<?= e($student["guardian_name"]) ?>"
                                        maxlength="100">
                                </div>

                                <div class="sp-form-group">
                                    <label>Guardian Phone</label>
                                    <input type="tel" name="guardian_phone" value="<?= e($student["guardian_phone"]) ?>"
                                        maxlength="20">
                                </div>

                                <div class="sp-form-group">
                                    <label>Emergency Contact</label>
                                    <input type="tel" name="emergency_contact"
                                        value="<?= e($student["emergency_contact"]) ?>" maxlength="20">
                                </div>

                                <div class="sp-form-group full">
                                    <label>Address</label>
                                    <textarea name="address" maxlength="2000"><?= e($student["address"]) ?></textarea>
                                </div>

                            </div>

                            <div style="margin-top:22px;">

                                <button type="submit" name="update_profile" class="sp-btn">

                                    <i class="fa-solid fa-floppy-disk"></i>
                                    Save Changes

                                </button>

                            </div>

                        </form>

                    </div>

                </div>

            </main>


            <!-- RIGHT SIDE ILLUSTRATION -->
            <aside class="dashboard-illustration">

                <div class="teacher-illustration-background"></div>

                <img src="image-removebg-preview.png" alt="Student illustration" height="100px" width="100px">

            </aside>

        </div>


        <!-- FOOTER -->
        <footer class="dashboard-footer">

            <span>
                © <?= date("Y") ?> Class Management System
            </span>

            <span class="dashboard-online-status">
                <span class="online-dot"></span>
                Online
            </span>

        </footer>

    </div>

    <script src="../js/script.js"></script>

</body>

</html>